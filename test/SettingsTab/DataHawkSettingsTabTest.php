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

namespace Base3\DataHawk\Test\SettingsTab;

use Base3\DataHawk\SettingsTab\DataHawkSettingsTab;
use PHPUnit\Framework\TestCase;
use Base3\CoreFoundation\Translation\Api\ITranslation;

final class DataHawkSettingsTabTest extends TestCase {

	public function testRootSettingsTabKeepsStableIdentityAndNavigation(): void {
		$translation = $this->createStub(ITranslation::class);
		$translation->method('translate')->willReturn('Settings');
		$tab = new DataHawkSettingsTab($translation);

		self::assertSame('datahawksettingstab', $tab::getName());
		self::assertSame(100, $tab->getOrder());
		self::assertNull($tab->getParentTabName());
		self::assertNull($tab->getDisplayName());
		self::assertNull($tab->getDisplayData());
		self::assertTrue($tab->isVisible());
		self::assertSame('Settings', $tab->getLabel());
		self::assertSame('Settings', $tab->getDescription());
	}

	public function testReportingLabelsAreTranslatedInEverySettingsCatalog(): void {
		$files = glob(dirname(__DIR__, 2) . '/lang/Settings/*.ini');
		self::assertNotEmpty($files);
		foreach ($files as $file) {
			$catalog = parse_ini_file($file, true, INI_SCANNER_RAW);
			self::assertIsArray($catalog);
			$section = $catalog['datahawksettingstab'];
			self::assertNotSame('', trim($section['label']));
			self::assertNotSame('', trim($section['description']));
			self::assertStringNotContainsString('DataHawk', $section['label']);
			self::assertStringNotContainsString('DataHawk', $section['description']);
			$language = basename($file, '.ini');
			if ($language === 'en') self::assertSame('Reporting', $section['label']);
			if ($language === 'de') self::assertSame('Berichte', $section['label']);
			$translation = $this->createStub(ITranslation::class);
			$translation->method('translate')->willReturnCallback(
				static fn(string $set, string $name, string $key): string => $catalog[$name][$key]
			);
			$tab = new DataHawkSettingsTab($translation);
			self::assertSame($section['label'], $tab->getLabel());
			self::assertSame($section['description'], $tab->getDescription());
		}
	}
}
