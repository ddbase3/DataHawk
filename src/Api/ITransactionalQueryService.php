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

namespace Base3\DataHawk\Api;

use Base3\ResourceFoundation\Api\IQueryService;

/**
 * Server-side transaction scope of the existing DataHawk query executor.
 */
interface ITransactionalQueryService extends IQueryService {

	/**
	 * Executes native queries and dependent PHP preparation on the same connection.
	 * Nested scopes join the enclosing transaction; a nested failure marks it rollback-only.
	 * @param callable():mixed $operation Work executed synchronously, never model-provided code.
	 * @return mixed The work result after successful commit (or within an enclosing scope).
	 * @throws \Throwable On work or transaction failure.
	 */
	public function runInTransaction(callable $operation): mixed;

	/**
	 * @param callable():void $operation Observer to execute only after outer commit, or immediately outside a transaction.
	 * @return void
	 */
	public function afterCommit(callable $operation): void;

	/**
	 * @param callable():void $operation Restore an external resource on rollback, in reverse registration order.
	 * @return void
	 * @throws \LogicException Outside an active transaction.
	 */
	public function afterRollback(callable $operation): void;
}
