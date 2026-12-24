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

namespace Base3\DataHawk\Test\Compiler;

use Base3\DataHawk\Compiler\DefaultTableNameResolver;
use PHPUnit\Framework\TestCase;
use Base3\ResourceFoundation\Dto\TableNameResolutionContext;

final class DefaultTableNameResolverTest extends TestCase {

	public function testReturnsLogicalNameWithoutPhysicalRewriting(): void {
		$resolver = new DefaultTableNameResolver();
		self::assertSame('reporting_orders', $resolver->resolveTableName('reporting_orders'));
		self::assertSame('scoped.orders', $resolver->resolveTableName('scoped.orders'));
	}

	public function testContextDoesNotChangeDefaultResolution(): void {
		$context = new TableNameResolutionContext(
			schema: 'reports',
			alias: 'o',
			operation: 'select',
			mode: 'physical'
		);
		$resolver = new DefaultTableNameResolver();
		self::assertSame('orders', $resolver->resolveTableName('orders', $context));
	}

	public function testEmptyNameRemainsEmptyWithoutImplicitFallback(): void {
		self::assertSame('', (new DefaultTableNameResolver())->resolveTableName(''));
	}
}
