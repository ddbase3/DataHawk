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

use Base3\DataHawk\Api\IReportQueryValidator;
use Base3\ResourceFoundation\Exception\QueryValidationException;

/**
 * Validator for ALTER TABLE queries.
 */
class AlterQueryValidator implements IReportQueryValidator {

	public function validate(array $query): void {
		if (($query['type'] ?? null) !== 'alter') {
			throw new QueryValidationException("Invalid query type for ALTER.");
		}

		if (empty($query['table']) || !is_string($query['table'])) {
			throw new QueryValidationException("ALTER query must include a 'table' name.");
		}

		if (empty($query['actions']) || !is_array($query['actions'])) {
			throw new QueryValidationException("ALTER query must include a non-empty 'actions' array.");
		}

		foreach ($query['actions'] as $i => $action) {
			if (!is_array($action) || empty($action['action'])) {
				throw new QueryValidationException("Action #$i must contain an 'action' field.");
			}

			$act = strtolower($action['action']);

			switch ($act) {
				case 'add_index':
				case 'add_unique_index':
					if (empty($action['name']) || empty($action['columns']) || !is_array($action['columns'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'name' and non-empty 'columns'.");
					}
					break;

				case 'drop_index':
					if (empty($action['name'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'name'.");
					}
					break;

				case 'add_column':
				case 'modify_column':
					if (empty($action['name']) || empty($action['type'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'name' and 'type'.");
					}
					break;

				case 'drop_column':
					if (empty($action['name'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'name'.");
					}
					break;

				case 'rename_column':
					if (empty($action['from']) || empty($action['to'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'from' and 'to'.");
					}
					break;

				case 'change_column':
					if (empty($action['from']) || empty($action['to']) || empty($action['type'])) {
						throw new QueryValidationException("Action #$i ($act) requires 'from', 'to', and 'type'.");
					}
					break;

				default:
					throw new QueryValidationException("Unsupported ALTER action: '{$action['action']}' in action #$i.");
			}
		}
	}
}
