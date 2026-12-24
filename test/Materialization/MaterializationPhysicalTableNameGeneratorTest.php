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

use Base3\DataHawk\Materialization\MaterializationPhysicalTableNameGenerator;
use PHPUnit\Framework\TestCase;
use Base3\ResourceFoundation\Dto\MaterializationManifest;

final class MaterializationPhysicalTableNameGeneratorTest extends TestCase {

	public function testUsesExplicitPhysicalPrefixAndNormalizesIt(): void {
		$manifest = new MaterializationManifest('orders', physicalPrefix: '  Custom--Orders___ ');
		$generator = new MaterializationPhysicalTableNameGenerator();

		self::assertSame('custom_orders', $generator->getPhysicalPrefix($manifest));
		self::assertSame('custom_orders_20261104', $generator->getGenerationTableName($manifest, '20261104'));
	}

	public function testBuildsPrefixFromTargetSchemaAndLogicalTable(): void {
		$manifest = new MaterializationManifest(
			'ignored',
			targetSchema: ' Reports-West ',
			logicalTable: 'Monthly Revenue'
		);
		self::assertSame(
			'base3_mat_reports_west_monthly_revenue',
			(new MaterializationPhysicalTableNameGenerator())->getPhysicalPrefix($manifest)
		);
	}

	public function testFallsBackToManifestIdWithoutLogicalTable(): void {
		self::assertSame(
			'base3_mat_orders',
			(new MaterializationPhysicalTableNameGenerator())->getPhysicalPrefix(new MaterializationManifest('Orders'))
		);
	}

	public function testRespectsCustomDefaultPrefix(): void {
		$generator = new MaterializationPhysicalTableNameGenerator('Custom--');
		self::assertSame('custom_orders', $generator->getPhysicalPrefix(new MaterializationManifest('orders')));
	}

	public function testGenerationIdentifiersAreNormalized(): void {
		$generator = new MaterializationPhysicalTableNameGenerator();
		self::assertSame(
			'base3_mat_orders_x_y_z',
			$generator->getGenerationTableName(
				new MaterializationManifest('orders'),
				' X---Y Z '
			)
		);
	}

	public function testAutomaticallyGeneratedNameHasTimestampSuffix(): void {
		$name = (new MaterializationPhysicalTableNameGenerator())->getGenerationTableName(new MaterializationManifest('orders'));
		self::assertMatchesRegularExpression('/^base3_mat_orders_\d{14}$/', $name);
	}

	public function testRejectsEmptyExplicitPrefixAfterNormalization(): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('must not be empty');
		(new MaterializationPhysicalTableNameGenerator())->getPhysicalPrefix(
			new MaterializationManifest(
				'orders',
				physicalPrefix: '---'
			)
		);
	}

	public function testRejectsEmptyGenerationAfterNormalization(): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('must not be empty');
		(new MaterializationPhysicalTableNameGenerator())->getGenerationTableName(
			new MaterializationManifest('orders'),
			'---'
		);
	}

	public function testRejectsEmptyFallbackIdentifier(): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('must not be empty');
		(new MaterializationPhysicalTableNameGenerator('---'))->getPhysicalPrefix(new MaterializationManifest(''));
	}
}
