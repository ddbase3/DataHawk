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

namespace Base3\DataHawk\Compiler;

use Base3\DataHawk\Api\IReportQueryTypeCompiler;
use Base3\DataHawk\Util\Graph;
use Base3\ResourceFoundation\Api\IQuerySchemaProvider;
use Base3\ResourceFoundation\Dto\QueryStatement;
use Base3\ResourceFoundation\Exception\QueryValidationException;

/**
 * Compiles 'update' type queries into SQL.
 */
class UpdateQueryCompiler implements IReportQueryTypeCompiler {

	private ElementCompiler $elementCompiler;
	private AliasResolver $aliasResolver;
	private JoinPlanner $joinPlanner;
	private Graph $joinGraph;
	private IQuerySchemaProvider $schemaProvider;

	public function __construct(IQuerySchemaProvider $schemaProvider) {
		$this->schemaProvider = $schemaProvider;

		$this->aliasResolver = new AliasResolver();
		$this->elementCompiler = new ElementCompiler($this->aliasResolver, $this);

		$this->joinGraph = new Graph();
		foreach ($schemaProvider->getSchema() as $table) {
			$this->joinGraph->addNode($table->name);
			foreach ($table->joins as $join) {
				$meta = $join->meta;
				$meta['on'] = $join->on;
				$meta['type'] = $join->type;
				$label = !empty($meta['default']) ? 'default' : uniqid('join_', true);
				$this->joinGraph->addEdge($table->name, $join->targetTable, $label, $meta);
			}
		}

		$this->joinPlanner = new JoinPlanner($this->aliasResolver, $this->elementCompiler, $this->joinGraph);
	}

	public function compile(array $query): QueryStatement {
		$this->aliasResolver->scan($query);

		$table = $query['table'] ?? null;
		if (!$table || !is_string($table)) {
			throw new QueryValidationException("UPDATE query must contain 'table'.");
		}

		$set = $query['set'] ?? [];
		if (empty($set)) {
			throw new QueryValidationException("UPDATE query must contain non-empty 'set' definition.");
		}

		// Sammle alle referenzierten Elemente (SET + WHERE)
		$joinSources = array_merge(
			array_values($set),
			isset($query['where']) ? [$query['where']] : []
		);
		$joinRequests = $this->joinPlanner->collectJoinDependencies($joinSources);

		// Beginne SQL
		$sql = 'UPDATE ' . $this->elementCompiler->quoteIdentifier($table);
		$sql .= $this->joinPlanner->compileJoins($table, $joinRequests);

		// SET
		$setParts = [];
		foreach ($set as $field => $value) {
			$fieldSql = $this->elementCompiler->quoteIdentifier($field);
			$exprSql = is_array($value) && isset($value['type'])
				? $this->elementCompiler->compileElement($value)
				: $this->elementCompiler->quoteLiteral($value);
			$setParts[] = $fieldSql . ' = ' . $exprSql;
		}
		$sql .= ' SET ' . implode(', ', $setParts);

		// WHERE (optional)
		if (isset($query['where'])) {
			$sql .= ' WHERE ' . $this->elementCompiler->compileElement($query['where']);
		}

		// LIMIT (optional)
		if (isset($query['limit'])) {
			$sql .= ' LIMIT ' . (int)$query['limit'];
		}

		return new QueryStatement($sql, [], [], false);
	}
}
