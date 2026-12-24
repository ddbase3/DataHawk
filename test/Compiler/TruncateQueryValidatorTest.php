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

use Base3\DataHawk\Compiler\TruncateQueryValidator;

use PHPUnit\Framework\TestCase;
use Base3\ResourceFoundation\Exception\QueryValidationException;

class TruncateQueryValidatorTest extends TestCase {

	private TruncateQueryValidator $validator;

	protected function setUp(): void {
		$this->validator = new TruncateQueryValidator();
	}

	public function testThrowsWhenTypeIsNotTruncate(): void {
		$query = [
			'type' => 'delete',
			'table' => 'users'
		];

		$this->expectException(QueryValidationException::class);
		$this->expectExceptionMessage("Unsupported query type: delete");

		$this->validator->validate($query);
	}

	public function testThrowsWhenTypeMissing(): void {
		$query = [
			'table' => 'users'
		];

		$this->expectException(QueryValidationException::class);
		$this->expectExceptionMessage("Unsupported query type: [not defined]");

		$this->validator->validate($query);
	}

	public function testThrowsWhenTableMissing(): void {
		$query = [
			'type' => 'truncate'
		];

		$this->expectException(QueryValidationException::class);
		$this->expectExceptionMessage("TRUNCATE query must define a non-empty 'table' as string.");

		$this->validator->validate($query);
	}

	public function testThrowsWhenTableIsEmptyString(): void {
		$query = [
			'type' => 'truncate',
			'table' => ''
		];

		$this->expectException(QueryValidationException::class);
		$this->expectExceptionMessage("TRUNCATE query must define a non-empty 'table' as string.");

		$this->validator->validate($query);
	}

	public function testThrowsWhenTableIsNotString(): void {
		$query = [
			'type' => 'truncate',
			'table' => ['invalid']
		];

		$this->expectException(QueryValidationException::class);
		$this->expectExceptionMessage("TRUNCATE query must define a non-empty 'table' as string.");

		$this->validator->validate($query);
	}

	public function testThrowsWhenUnsupportedFieldsPresent(): void {
		$fields = ['where', 'order_by', 'limit', 'fields', 'group_by', 'having'];

		foreach ($fields as $field) {
			$query = [
				'type' => 'truncate',
				'table' => 'users',
				$field => 'something'
			];

			try {
				$this->validator->validate($query);
				$this->fail("Expected exception for unsupported field '$field'");
			} catch (QueryValidationException $e) {
				$this->assertSame(
					"TRUNCATE query must not contain '$field'.",
					$e->getMessage(),
					"Wrong exception message for field '$field'"
				);
			}
		}
	}

	public function testPassesForValidQuery(): void {
		$query = [
			'type' => 'truncate',
			'table' => 'users'
		];

		$this->validator->validate($query);

		$this->assertTrue(true);
	}
}
