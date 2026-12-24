<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of DataHawk for BASE3 Framework.
 *
 * DataHawk extends the BASE3 framework with a schema-driven query
 * engine for reporting and data access. Queries are defined as
 * structured JSON arrays, compiled into SQL, and executed through
 * the BASE3 IDatabase abstraction.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0-or-later
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de/v/datahawk
 * https://github.com/ddbase3/DataHawk
 **********************************************************************/

namespace Base3\DataHawk\Service;

use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Database\Api\IDatabase;
use Base3\ResourceFoundation\Api\IQueryCompiler;
use Base3\ResourceFoundation\Api\IQuerySchemaProvider;
use Base3\DataHawk\Api\ITransactionalQueryService;
use Base3\ResourceFoundation\Dto\QueryResult;
use Base3\ResourceFoundation\Dto\TableMetadata;
use Base3\ResourceFoundation\Exception\AccessDeniedException;
use Base3\ResourceFoundation\Exception\QueryValidationException;

class DefaultReportQueryService implements ITransactionalQueryService {

	private IDatabase $database;
	private bool $transactionActive = false;
	private bool $rollbackOnly = false;
	private array $commitObservers = [];
	private array $rollbackObservers = [];

	public function __construct(
		private IQuerySchemaProvider $schemaProvider,
		private IQueryCompiler $querycompiler,
		private IContainer $container
	) {
		$this->database = $container->get('database');
	}

	/**
	 * @return TableMetadata[]
	 */
	public function listTables(): array {
		return $this->schemaProvider->getSchema();
	}

	public function getTable(string $tableName): ?TableMetadata {
		return $this->schemaProvider->getTable($tableName);
	}

	/**
	 * @throws AccessDeniedException
	 * @throws QueryValidationException
	 */
	public function executeQuery(array $queryJson): QueryResult {
		if (($queryJson['type'] ?? null) === 'transaction') {
			return $this->executeTransaction($queryJson);
		}

		if (array_key_exists('for_update', $queryJson) || array_key_exists('for_share', $queryJson)) {
			if (($queryJson['type'] ?? 'select') !== 'select' || !$this->transactionActive) throw new QueryValidationException('Locking reads require an active select transaction.');
		}
		$sqlQuery = $this->querycompiler->compile($queryJson);

		$type = (string)($queryJson['type'] ?? 'select');
		$isWrite = $this->isWriteQueryType($type);

		$affectedRows = null;
		$insertId = null;

		try {
			$this->database->connect();

			if ($isWrite) {
				$this->database->nonQuery($sqlQuery->sql);

				if ($this->database->isError()) {
					throw new \RuntimeException($this->database->errorMessage());
				}

				$affectedRows = $this->database->affectedRows();
				if ($type === 'insert') {
					$insertId = $this->database->insertId();
				}

				return new QueryResult([], [], $sqlQuery->sql, false, $affectedRows, $insertId);
			}

			$rows = $this->database->multiQuery($sqlQuery->sql);
			if ($this->database->isError()) {
				throw new \RuntimeException($this->database->errorMessage());
			}
			$affectedRows = $this->database->affectedRows();

		} catch (\Throwable $e) {
			if ($this->transactionActive) $this->rollbackOnly = true;
			return new QueryResult(
				[],
				[],
				$sqlQuery->sql . "\n\n❌ DB Error: " . $e->getMessage(),
				false,
				$affectedRows,
				$insertId
			);
		}

		// Integrity check (only for non-wildcard SELECT)
		if (count($rows) && empty($sqlQuery->isWildcardQuery)) {
			$compiledFields = $sqlQuery->fields;
			$firstRow = $rows[0] ?? [];
			$expectedKeys = array_map(fn($f) => $f['alias'] ?? $f['name'], $compiledFields);
			$actualKeys = array_keys($firstRow);

			if (count($expectedKeys) !== count($actualKeys) || array_diff($expectedKeys, $actualKeys)) {
				throw new \RuntimeException(
					"Query result column mismatch: expected [" . implode(', ', $expectedKeys) .
					"], got [" . implode(', ', $actualKeys) . "]"
				);
			}
		}

		$columns = [];
		$firstRow = $rows[0] ?? [];
		$compiledFields = $sqlQuery->fields;

		foreach (array_keys($firstRow) as $i => $colName) {
			$field = $compiledFields[$i] ?? null;
			$name = $field['alias'] ?? $field['name'] ?? $colName;
			$phpType = gettype($firstRow[$colName]);

			$columns[] = [
				'name' => $name,
				'type' => $phpType,
				'field' => $field['name'] ?? null,
				'alias' => $field['alias'] ?? null,
				'table' => $field['table'] ?? null,
				'sensitive' => $field['sensitive'] ?? false,
			];
		}

		$isSensitive = in_array(true, array_column($columns, 'sensitive'), true);

		return new QueryResult($columns, $rows, $sqlQuery->sql, $isSensitive, $affectedRows, $insertId);
	}

	private function isWriteQueryType(string $type): bool {
		return in_array(
			$type,
			[
				'insert',
				'update',
				'delete',
				'create',
				'alter',
				'drop',
				'rename',
				'truncate'
			],
			true
		);
	}

	public function runInTransaction(callable $operation): mixed {
		if ($this->transactionActive) {
			try {
				return $operation();
			} catch (\Throwable $e) {
				$this->rollbackOnly = true;
				throw $e;
			}
		}
		$this->database->connect();
		$this->database->beginTransaction();
		$this->transactionActive = true;
		$this->rollbackOnly = false;
		try {
			$result = $operation();
			if ($this->rollbackOnly) throw new \RuntimeException('Transaction marked rollback-only.');
			$this->database->commit();
		} catch (\Throwable $e) {
			$failure = null;
			try {
				$this->database->rollback();
			} catch (\Throwable $rollbackError) {
				$failure = $rollbackError;
			}
			$observers = array_reverse($this->rollbackObservers);
			$this->resetTransaction();
			foreach ($observers as $observer) {
				try { $observer(); } catch (\Throwable $restoreError) { $failure ??= $restoreError; }
			}
			if ($failure !== null) throw new \RuntimeException(
				'Transaction rollback or resource restoration failed.',
				0,
				$failure
			);
			throw $e;
		}
		$observers = $this->commitObservers;
		$this->resetTransaction();
		foreach ($observers as $observer) {
			try { $observer(); } catch (\Throwable $e) { error_log('DataHawk post-commit observer failed: ' . $e::class); }
		}
		return $result;
	}

	public function afterCommit(callable $operation): void {
		if ($this->transactionActive) $this->commitObservers[] = $operation;
		else $operation();
	}

	public function afterRollback(callable $operation): void {
		if (!$this->transactionActive) throw new \LogicException('No active transaction.');
		$this->rollbackObservers[] = $operation;
	}

	private function resetTransaction(): void {
		$this->transactionActive = false;
		$this->rollbackOnly = false;
		$this->commitObservers = [];
		$this->rollbackObservers = [];
	}

	private function executeTransaction(array $queryJson): QueryResult {
		$queries = $queryJson['queries'] ?? null;
		if (!is_array($queries) || empty($queries)) throw new QueryValidationException("Transaction query requires a non-empty 'queries' array.");
		return $this->runInTransaction(
			function() use ($queries): QueryResult {
			$lastResult = null;
			$totalAffected = 0;
			$lastInsertId = null;
			foreach ($queries as $subQuery) {
				if (!is_array($subQuery) || empty($subQuery['type'])) throw new QueryValidationException("Each transaction subquery must be a query array with a 'type'.");
				$result = $this->executeQuery($subQuery);
				$debugSql = $result->debugSql ?? '';
				if ($debugSql !== '' && str_contains(
					$debugSql,
					'❌ DB Error:'
				)) throw new \RuntimeException("Transaction subquery failed:\n" . $debugSql);
				$lastResult = $result;
				if (is_int($result->affectedRows)) $totalAffected += $result->affectedRows;
				if (($subQuery['type'] ?? null) === 'insert' && $result->insertId !== null) $lastInsertId = $result->insertId;
			}
			if ($lastResult === null) return new QueryResult([], [], null, false, 0, null);
			$lastResult->affectedRows = $totalAffected;
			$lastResult->insertId = $lastInsertId;
			return $lastResult;
		}
		);
	}

	public function listDomains(): array {
		$tables = $this->schemaProvider->getSchema();
		$domains = array_map(fn(TableMetadata $t) => $t->domain ?? '', $tables);
		return array_values(array_unique(array_filter($domains)));
	}

	public function listCategories(): array {
		$tables = $this->schemaProvider->getSchema();
		$categories = array_map(fn(TableMetadata $t) => $t->category ?? '', $tables);
		return array_values(array_unique(array_filter($categories)));
	}

	public function listTags(): array {
		$tables = $this->schemaProvider->getSchema();
		$allTags = [];

		foreach ($tables as $table) {
			$allTags = array_merge($allTags, $table->tags);
			foreach ($table->fields as $field) {
				$allTags = array_merge($allTags, $field->tags ?? []);
			}
		}

		return array_values(array_unique(array_filter($allTags)));
	}
}
