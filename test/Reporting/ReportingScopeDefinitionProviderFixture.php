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

namespace Base3\DataHawk\Test\Reporting;

use Base3\ResourceFoundation\Api\IReportingScopeDefinitionProvider;
use Base3\ResourceFoundation\Dto\ReportingScopeDefinition;

final class ReportingScopeDefinitionProviderFixture implements IReportingScopeDefinitionProvider {

	public function __construct(private readonly ReportingScopeDefinition $definition) {}

	public static function getName(): string {
		return 'datahawkreportingscopedefinitionproviderfixture';
	}

	public function getReportingScopeDefinition(): ReportingScopeDefinition {
		return $this->definition;
	}
}
