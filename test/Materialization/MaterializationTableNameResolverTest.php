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

use Base3\DataHawk\Materialization\MaterializationTableNameResolver;
use PHPUnit\Framework\TestCase;
use Base3\ResourceFoundation\Api\IMaterializationRegistry;
use Base3\ResourceFoundation\Dto\MaterializationGeneration;
use Base3\ResourceFoundation\Dto\TableNameResolutionContext;

final class MaterializationTableNameResolverTest extends TestCase {

	public function testReturnsPhysicalTableUnchangedWithoutConsultingRegistry(): void {
		$registry = $this->createMock(IMaterializationRegistry::class);
		$registry->expects($this->never())->method('getCurrentGeneration');

		self::assertSame(
			'orders',
			(new MaterializationTableNameResolver($registry))->resolveTableName(
				'orders',
				new TableNameResolutionContext(mode: 'physical')
			)
		);
	}

	public function testPreservesAlreadyMaterializedTableNames(): void {
		$registry = $this->createMock(IMaterializationRegistry::class);
		$registry->expects($this->never())->method('getCurrentGeneration');

		self::assertSame(
			'base3_mat_orders_20260101',
			(new MaterializationTableNameResolver($registry))->resolveTableName('base3_mat_orders_20260101')
		);
	}

	public function testResolvesCurrentGenerationUsingSchemaContext(): void {
		$registry = $this->createMock(IMaterializationRegistry::class);
		$registry->expects($this->once())->method('getCurrentGeneration')->with(
			'analytics',
			'orders'
		)->willReturn(
			new MaterializationGeneration('analytics', 'orders', 'base3_mat_orders_1', '1')
		);

		self::assertSame(
			'base3_mat_orders_1',
			(new MaterializationTableNameResolver($registry))->resolveTableName(
				'orders',
				new TableNameResolutionContext(schema: 'analytics')
			)
		);
	}

	public function testDefaultsToUnscopedRegistryLookup(): void {
		$registry = $this->createMock(IMaterializationRegistry::class);
		$registry->expects($this->once())->method('getCurrentGeneration')->with('', 'orders')->willReturn(null);

		self::assertSame(
			'orders',
			(new MaterializationTableNameResolver($registry))->resolveTableName('orders')
		);
	}

	public function testReturnsOriginalNameWhenRegistryHasNoGeneration(): void {
		$registry = $this->createStub(IMaterializationRegistry::class);
		$registry->method('getCurrentGeneration')->willReturn(null);

		self::assertSame(
			'orders',
			(new MaterializationTableNameResolver($registry))->resolveTableName(
				'orders',
				new TableNameResolutionContext(schema: 'missing')
			)
		);
	}

	public function testReturnsOriginalNameWhenGenerationHasNoPhysicalTable(): void {
		$registry = $this->createStub(IMaterializationRegistry::class);
		$registry->method('getCurrentGeneration')->willReturn(
			new MaterializationGeneration(
				'',
				'orders',
				'',
				'1'
			)
		);

		self::assertSame(
			'orders',
			(new MaterializationTableNameResolver($registry))->resolveTableName('orders')
		);
	}
}
