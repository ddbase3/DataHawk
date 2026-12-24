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

namespace Base3\DataHawk\Test\Materialization;

use Base3\DataHawk\Materialization\DefaultMaterializationDefinitionProvider;
use PHPUnit\Framework\TestCase;

final class DefaultMaterializationDefinitionProviderTest extends TestCase {

	public function testDeclaresStableDiscoverableNameAndScope(): void {
		$provider = new DefaultMaterializationDefinitionProvider();
		self::assertSame('datahawkdefaultmaterializationdefinitionprovider', $provider::getName());
		self::assertSame('datahawk_materialized', $provider->getScope());
	}

	public function testLocalDefinitionsAreReadableWithoutMutatingProjectState(): void {
		$definitions = (new DefaultMaterializationDefinitionProvider())->getDefinitions();
		self::assertIsArray($definitions);
		foreach($definitions as $name => $dataset) {
			self::assertTrue(is_string($name) || is_int($name));
			self::assertTrue($dataset['enabled']);
			self::assertIsArray($dataset['definition']);
		}
	}

}
