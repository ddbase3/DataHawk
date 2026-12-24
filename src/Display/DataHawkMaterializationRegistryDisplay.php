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

namespace Base3\DataHawk\Display;

final class DataHawkMaterializationRegistryDisplay extends AbstractDataHawkMaterializationDisplay {

	public static function getName(): string {
		return 'datahawkmaterializationregistrydisplay';
	}

	protected function settingsTabFeatureName(): string {
		return \Base3\DataHawk\SettingsTab\DatahawkmaterializationregistrySettingsTab::getName();
	}

	public function getHelp(): string {
		$this->loadTranslations();

		return $this->t('help_registry', 'Shows the DataHawk materialization registry.');
	}

	protected function getTitle(): string {
		return $this->t('title_registry', 'Materialization registry');
	}

	protected function getViewName(): string {
		return 'registry';
	}
}
