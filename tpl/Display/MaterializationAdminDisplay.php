<?php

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

$title = (string)$this->_['title'];
$viewName = (string)$this->_['viewName'];
$serviceUrl = (string)$this->_['service'];
$modularGridCssUrl = (string)$this->_['modularGridCssUrl'];
$modularGridJsUrl = (string)$this->_['modularGridJsUrl'];
$translations = is_array($this->_['translations'] ?? null) ? $this->_['translations'] : [];
$modularGridStrings = $this->getBricks('clientstack_modulargrid');
$modularGridStrings = is_array($modularGridStrings) ? $modularGridStrings : [];
$t = static function(string $key, string $fallback) use ($translations): string {
	$text = trim((string)($translations[$key] ?? ''));
	return $text !== '' ? $text : $fallback;
};
?>
<link rel="stylesheet" href="<?php echo htmlspecialchars($modularGridCssUrl, ENT_QUOTES); ?>" />

<style>
	.datahawk-materialization-shell {
		max-width: 1700px;
	}

	.datahawk-materialization-shell h1 {
		margin: 0 0 8px 0;
		font-size: 24px;
		line-height: 1.2;
		font-weight: 600;
	}

	.datahawk-materialization-shell h2 {
		margin: 0;
		font-size: 18px;
		line-height: 1.25;
		font-weight: 600;
	}

	.datahawk-materialization-shell p {
		margin: 0 0 12px 0;
		max-width: 1200px;
		color: #555;
		line-height: 1.45;
	}



	.datahawk-materialization-cards {
		display: grid;
		min-width: 0;
		grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
		gap: 10px;
		margin: 12px 0;
	}

	.datahawk-materialization-card {
		padding: 10px 12px;
		border: 1px solid #e2e2e2;
		border-radius: 8px;
		background: #fff;
	}

	.datahawk-materialization-card-label {
		font-size: 12px;
		color: #666;
		line-height: 1.35;
	}

	.datahawk-materialization-card-value {
		margin-top: 4px;
		font-size: 22px;
		line-height: 1.2;
		font-weight: 600;
		color: #222;
	}

	.datahawk-materialization-button {
		appearance: none;
		border: 1px solid #cfcfcf;
		border-radius: 4px;
		background: #fff;
		color: #222;
		cursor: pointer;
		font: inherit;
		font-size: 13px;
		line-height: 1.3;
		min-height: 28px;
		padding: 4px 10px;
		white-space: nowrap;
	}

	.datahawk-materialization-button:hover {
		background: #f5f5f5;
	}

	.datahawk-materialization-button-primary,
	.mg-zone .mg-button.datahawk-materialization-button-primary {
		background: #2f5d91;
		border-color: #2f5d91;
		color: #fff;
	}

	.datahawk-materialization-button-primary:hover,
	.mg-zone .mg-button.datahawk-materialization-button-primary:hover {
		background: #284f7c;
	}

	.datahawk-materialization-button-small {
		min-height: 24px;
		padding: 3px 8px;
		font-size: 12px;
	}


	.datahawk-materialization-grid .datahawk-materialization-grid-root {
		min-width: 0;
		width: 100%;
	}








	.datahawk-materialization-code {
		font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
		font-size: 12px;
		word-break: break-word;
	}






	.datahawk-materialization-output {
		font-size: 13px;
		color: #555;
	}

	.datahawk-materialization-output strong {
		color: #222;
	}

	.datahawk-materialization-empty {
		padding: 16px;
		border: 1px solid #e2e2e2;
		border-radius: 8px;
		background: #fff;
		color: #666;
	}
</style>

<div class="datahawk-materialization-shell">
	<h1><?php echo htmlspecialchars($title, ENT_QUOTES); ?></h1>
	<p>
		<?php echo htmlspecialchars(
			$t(
				'intro',
				'DataHawk materialization status based on configured manifests, the registry, recent runs and generated physical tables.'
			),
			ENT_QUOTES
		); ?>
	</p>

	<div id="datahawk-materialization-cards" class="datahawk-materialization-cards"></div>
	<div class="mg-inline-buttons" id="datahawk-materialization-toolbar">
		<select id="datahawk-materialization-scope" class="mg-select" aria-label="<?php echo htmlspecialchars(
			$t(
				'reporting_scope',
				'Reporting'
			),
			ENT_QUOTES
		); ?>"></select>
		<button type="button" class="mg-button" id="datahawk-materialization-reload"><?php echo htmlspecialchars(
			$t(
				'reload',
				'Reload'
			),
			ENT_QUOTES
		); ?></button>
		<button type="button" class="mg-button datahawk-materialization-button-primary" id="datahawk-materialization-refresh-due"><?php echo htmlspecialchars(
			$t(
				'refresh_due',
				'Refresh due'
			),
			ENT_QUOTES
		); ?></button>
		<button type="button" class="mg-button" id="datahawk-materialization-refresh-all"><?php echo htmlspecialchars(
			$t(
				'refresh_all',
				'Refresh all'
			),
			ENT_QUOTES
		); ?></button>
	</div>

	<div id="datahawk-materialization-content" class="datahawk-materialization-grid"></div>
	<div id="datahawk-materialization-output" class="datahawk-materialization-output mg-action-status" role="status"></div>
</div>

<script>
	(function() {
		const ENDPOINT_URL = <?php echo json_encode(
			$serviceUrl,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); ?>;
		const VIEW_NAME = <?php echo json_encode(
			$viewName,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); ?>;
		const MODULAR_GRID_URL = <?php echo json_encode(
			$modularGridJsUrl,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); ?>;
		const TRANSLATIONS = <?php echo json_encode(
			$translations,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); ?>;
		const MODULAR_GRID_STRINGS = <?php echo json_encode(
			$modularGridStrings,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); ?>;

		function tr(key, fallback) {
			const value = String(TRANSLATIONS[key] || '').trim();
			return value !== '' ? value : fallback;
		}
		const contentElement = document.getElementById('datahawk-materialization-content');
		const cardsElement = document.getElementById('datahawk-materialization-cards');
		const outputElement = document.getElementById('datahawk-materialization-output');
		const scopeElement = document.getElementById('datahawk-materialization-scope');
		const toolbar = document.getElementById('datahawk-materialization-toolbar');
		const toolbarControls = Array.from(toolbar.children);
		let gridInstance = null;

		let currentPage = null;
		let activeScope = '';
		let modularGridModulePromise = null;
		let cellPresentation;

		function getText(value, placeholder = '-') {
			if(value === null || value === undefined || value === '') {
				return placeholder;
			}

			if(Array.isArray(value)) {
				return value.length ? value.join(', ') : placeholder;
			}

			return String(value);
		}

		function setOutput(message) {
			if(!outputElement) {
				return;
			}

			outputElement.replaceChildren();

			const strong = document.createElement('strong');
			strong.textContent = tr('last_action', 'Last action:');
			outputElement.appendChild(strong);
			outputElement.appendChild(document.createTextNode(' ' + getText(message, tr('value_none', 'None'))));
		}

		function createElement(tagName, className = '', text = null) {
			const element = document.createElement(tagName);

			if(className !== '') {
				element.className = className;
			}

			if(text !== null && text !== undefined) {
				element.textContent = String(text);
			}

			return element;
		}

		function createButton(label, className = '') {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = ('datahawk-materialization-button ' + className).trim();
			button.textContent = label;

			return button;
		}

		function createPill(value, status) {
			return cellPresentation.createStatusPill(getText(value), status);
		}

		function code(value, icon = false) {
			const label = cellPresentation.createCellLabel(getText(value), { icon });
			label.classList.add('datahawk-materialization-code');
			return label;
		}

		function createStatusPill(status) {
			const value = getText(status, 'unknown');
			return createPill(tr('status_' + value, value), value);
		}

		function createCurrentPill(isCurrent) {
			return isCurrent ? createPill(tr('status_current', 'current'), 'current') : createPill(tr('status_old', 'old'), 'old');
		}

		function createRegisteredPill(isRegistered) {
			return isRegistered ? createPill(tr('value_yes', 'yes'), 'success') : createPill(tr('value_no', 'no'), 'failed');
		}

		function createDuePill(row) {
			if(!row.enabled) {
				return createPill(tr('status_disabled', 'disabled'), 'disabled');
			}

			return row.is_due ? createPill(tr('status_due', 'due'), 'due') : createPill(tr('status_ok', 'ok'), 'success');
		}

		function actionButton(row) {
			const button = cellPresentation.addControlIcon(createButton(tr('refresh', 'Refresh'), 'datahawk-materialization-button-small'), 'arrow-clockwise');
			button.addEventListener('click', () => {
				refreshManifest(getText(row.scope, ''), getText(row.id, '')).catch((error) => setOutput(tr('refresh_failed', 'Refresh failed:') + ' ' + getText(error && error.message, String(error))));
			});

			return button;
		}

		async function postJson(payload) {
			const response = await fetch(ENDPOINT_URL, {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify(payload)
			});

			if(!response.ok) {
				throw new Error(tr('request_failed_status', 'Request failed with status %s').replace('%s', String(response.status)));
			}

			return await response.json();
		}

		function loadModularGridModule() {
			if(!modularGridModulePromise) {
				modularGridModulePromise = import(MODULAR_GRID_URL);
			}

			return modularGridModulePromise;
		}

		async function loadPage(message = '') {
			if(message !== '') {
				setOutput(message);
			}

			const response = await postJson({mode: 'page', reportingScope: activeScope});

			if(!response || response.ok !== true) {
				throw new Error(getText(response && response.error, tr('load_failed_data', 'Failed to load materialization data.')));
			}

			currentPage = response;
			activeScope = getText(response.reportingScope, '');
			renderScopeSelector(response.reportingScopes || [], activeScope);
			renderPage(response);
			await initGridForPage();
			setOutput(tr('loaded_at', 'Loaded materialization data at %s').replace('%s', getText(new Date().toLocaleString())));
		}

		async function refreshManifest(scope, manifestId) {
			setOutput(tr('refreshing_manifest', 'Refreshing %s ...').replace('%s', manifestId));
			const response = await postJson({mode: 'refresh_manifest', reportingScope: activeScope, scope, manifestId, buildMode: 'refresh'});

			if(!response) {
				throw new Error(tr('no_response', 'No response.'));
			}

			const page = response.page || null;

			if(page) {
				currentPage = page;
				activeScope = getText(page.reportingScope, '');
				renderScopeSelector(page.reportingScopes || [], activeScope);
				renderPage(page);
				await initGridForPage();
			}
			else {
				await loadPage();
			}

			const result = response.result || {};
			setOutput(tr('refresh_result', 'Refresh %s: %s').replace('%s', manifestId).replace('%s', getText(result.message, response.ok ? tr('status_done', 'done') : tr('status_failed', 'failed'))));
		}

		async function refreshDue(force) {
			setOutput(force ? tr('refreshing_all', 'Refreshing all materializations ...') : tr('refreshing_due', 'Refreshing due materializations ...'));
			const response = await postJson({mode: force ? 'refresh_all' : 'refresh_due', reportingScope: activeScope});

			if(!response) {
				throw new Error(tr('no_response', 'No response.'));
			}

			const page = response.page || null;

			if(page) {
				currentPage = page;
				activeScope = getText(page.reportingScope, '');
				renderScopeSelector(page.reportingScopes || [], activeScope);
				renderPage(page);
				await initGridForPage();
			}
			else {
				await loadPage();
			}

			const ids = response.manifestIds || [];
			setOutput(tr('refresh_finished', '%s finished: %s').replace('%s', force ? tr('refresh_all', 'Refresh all') : tr('refresh_due', 'Refresh due')).replace('%s', ids.length ? ids.join(', ') : tr('no_materializations_due', 'no materializations due')));
		}

		function renderScopeSelector(scopes, selectedScope) {
			if(!scopeElement) {
				return;
			}

			const options = [];
			(scopes || []).forEach((scope) => {
				const value = getText(scope && scope.id, '');
				if(value === '') {
					return;
				}

				const option = createElement('option', '', tr('reporting_scope', 'Reporting') + ': ' + getText(scope && scope.label, value));
				option.value = value;
				options.push(option);
			});

			scopeElement.replaceChildren(...options);
			scopeElement.value = selectedScope || (options[0] ? options[0].value : '');
		}

		function renderPage(page) {
			renderCards(page.overview || {});
			toolbar.append(...toolbarControls);
			contentElement.before(toolbar);
			if (gridInstance) gridInstance.destroy();
			gridInstance = null;

			const definition = getGridDefinition();
			const root = createElement('div', 'datahawk-materialization-grid-root');
			root.id = definition.rootId;
			contentElement.replaceChildren(root);
		}

		function renderCards(overview) {
			if(!cardsElement) {
				return;
			}

			const cards = [
				[tr('manifests', 'Manifests'), overview.manifest_count],
				[tr('enabled', 'Enabled'), overview.enabled_manifest_count],
				[tr('due', 'Due'), overview.due_manifest_count],
				[tr('current_generations', 'Current generations'), overview.current_generation_count],
				[tr('tables', 'Tables'), overview.materialized_table_count],
				[tr('failures', 'Failures'), overview.failed_recent_run_count]
			];

			cardsElement.replaceChildren();

			cards.forEach(([label, value]) => {
				const card = createElement('div', 'datahawk-materialization-card');
				card.appendChild(createElement('div', 'datahawk-materialization-card-label', label));
				card.appendChild(createElement('div', 'datahawk-materialization-card-value', getText(value, '0')));
				cardsElement.appendChild(card);
			});
		}

		function getGridDefinition() {
			if(VIEW_NAME === 'registry') {
				return registryGridDefinition('registry');
			}

			if(VIEW_NAME === 'runs') {
				return runGridDefinition('runs');
			}

			if(VIEW_NAME === 'tables') {
				return tableGridDefinition('tables');
			}

			if(VIEW_NAME === 'manifests') {
				return manifestGridDefinition('manifests', true);
			}

			return manifestGridDefinition('overview_due', false);
		}

		function textFilter(key, label, placeholder = label) {
			return { key, label, type: 'text', placeholder };
		}

		function selectFilter(key, label, choices) {
			return {
				key, label, type: 'select',
				options: [
					{ value: '', label: label + ': ' + tr('filter_any_value', 'Any') },
					...choices.map(([value, caption]) => ({ value, label: label + ': ' + caption }))
				]
			};
		}

		function booleanFilter(key, label) {
			return selectFilter(key, label, [['1', tr('value_yes', 'yes')], ['0', tr('value_no', 'no')]]);
		}

		function statusFilter(key, values) {
			return selectFilter(key, tr('status', 'Status'), values.map(value => [value, tr('status_' + value, value)]));
		}

		function manifestGridDefinition(gridView, detailed = true, title = tr('manifests', 'Manifests'), description = '') {
			const columns = [
				{
					key: 'reporting_scope_label',
					label: tr('reporting_scope', 'Reporting'),
					width: 180,
					sortType: 'string',
					render(value) {
						return code(value);
					}
				},
				{
					key: 'due_text',
					label: tr('due', 'Due'),
					width: 90,
					sortType: 'string',
					render(value, row) {
						return createDuePill(row);
					}
				},
				{
					key: 'id',
					label: tr('manifest', 'Manifest'),
					width: 230,
					sortType: 'string',
					render(value) {
						return code(value, 'file-earmark-text');
					}
				},
				{
					key: 'logical_table',
					label: tr('target', 'Target'),
					width: 260,
					sortType: 'string',
					render(value, row) {
						return code(getText(row.target_schema, '') + '.' + getText(row.logical_table, ''));
					}
				},
				{
					key: 'schedule_text',
					label: tr('schedule', 'Schedule'),
					width: 160,
					sortType: 'string'
				},
				{
					key: 'current_row_count',
					label: tr('rows', 'Rows'),
					width: 100,
					sortType: 'number'
				},
				{
					key: 'last_success_text',
					label: tr('last_success', 'Last success'),
					width: 170,
					sortType: 'string'
				},
				{
					key: 'actions',
					label: tr('action', 'Action'),
					width: 110,
					sortable: false,
					render(value, row) {
						return actionButton(row);
					}
				}
			];

			if(detailed) {
				columns.splice(4, 0,
					{
						key: 'dependency_refresh',
						label: tr('dependency_mode', 'Dependency mode'),
						width: 150,
						sortType: 'string'
					},
					{
						key: 'depends_on',
						label: tr('depends_on', 'Depends on'),
						width: 260,
						sortType: 'string',
						render(value) {
							return getText(value);
						}
					}
				);
			}

			return {
				gridView,
				rootId: 'datahawk-materialization-grid-' + gridView,
				title,
				description,
				columns,
				defaultSortKey: 'priority',
				defaultSortDirection: 'asc',
				searchPlaceholder: tr('search_manifests', 'Search manifests, tables or schedule'),
				filters: [
					textFilter('id', tr('manifest', 'Manifest')),
					textFilter('logical_table', tr('logical_table', 'Logical table')),
					...(detailed ? [booleanFilter('enabled', tr('enabled', 'Enabled')), booleanFilter('is_due', tr('due', 'Due'))] : [])
				],
				pageSize: 50
			};
		}

		function registryGridDefinition(gridView, title = tr('registry', 'Registry'), description = '') {
			return {
				gridView,
				rootId: 'datahawk-materialization-grid-' + gridView,
				title,
				description,
				defaultSortKey: 'logical_table',
				defaultSortDirection: 'asc',
				searchPlaceholder: tr('search_registry', 'Search registry'),
				filters: [textFilter('logical_table', tr('logical_table', 'Logical table')), textFilter('physical_table', tr('physical_table', 'Physical table')), booleanFilter('is_current', tr('current', 'Current')), textFilter('status', tr('status', 'Status'))],
				pageSize: 50,
				columns: [
					{
						key: 'reporting_scope_label',
						label: tr('reporting_scope', 'Reporting'),
						width: 180,
						sortType: 'string',
						render(value) {
							return code(value);
						}
					},
					{
						key: 'is_current',
						label: tr('current', 'Current'),
						width: 100,
						sortType: 'number',
						render(value, row) {
							return createCurrentPill(Number(row.is_current) === 1);
						}
					},
					{
						key: 'logical_table',
						label: tr('logical_table', 'Logical table'),
						width: 260,
						sortType: 'string',
						render(value, row) {
							return code(value);
						}
					},
					{
						key: 'physical_table',
						label: tr('physical_table', 'Physical table'),
						width: 420,
						sortType: 'string',
						render(value) {
							return code(value, 'table');
						}
					},
					{
						key: 'row_count',
						label: tr('rows', 'Rows'),
						width: 100,
						sortType: 'number'
					},
					{
						key: 'published_text',
						label: tr('published', 'Published'),
						width: 170,
						sortType: 'string'
					},
					{
						key: 'status',
						label: tr('status', 'Status'),
						width: 120,
						sortType: 'string',
						render(value) {
							return createPill(tr('status_' + getText(value, 'unknown'), getText(value)), value);
						}
					}
				]
			};
		}

		function runGridDefinition(gridView, title = tr('runs', 'Runs'), description = '') {
			return {
				gridView,
				rootId: 'datahawk-materialization-grid-' + gridView,
				title,
				description,
				defaultSortKey: 'id',
				defaultSortDirection: 'desc',
				searchPlaceholder: tr('search_runs', 'Search runs, messages or manifests'),
				filters: [textFilter('manifest_id', tr('manifest', 'Manifest')), statusFilter('status', ['running', 'success', 'failed', 'skipped']), textFilter('message', tr('message', 'Message'))],
				pageSize: 50,
				columns: [
					{
						key: 'reporting_scope_label',
						label: tr('reporting_scope', 'Reporting'),
						width: 180,
						sortType: 'string',
						render(value) {
							return code(value);
						}
					},
					{
						key: 'status',
						label: tr('status', 'Status'),
						width: 110,
						sortType: 'string',
						render(value) {
							return createStatusPill(value);
						}
					},
					{
						key: 'manifest_id',
						label: tr('manifest', 'Manifest'),
						width: 220,
						sortType: 'string',
						render(value) {
							return code(value, 'file-earmark-text');
						}
					},
					{
						key: 'row_count',
						label: tr('rows', 'Rows'),
						width: 100,
						sortType: 'number'
					},
					{
						key: 'started_text',
						label: tr('started', 'Started'),
						width: 170,
						sortType: 'string'
					},
					{
						key: 'finished_text',
						label: tr('finished', 'Finished'),
						width: 170,
						sortType: 'string'
					},
					{
						key: 'duration',
						label: tr('duration', 'Duration'),
						width: 110,
						sortType: 'number',
						render(value) {
							return value === null || value === undefined ? '-' : String(value) + ' ' + tr('seconds_short', 'sec');
						}
					},
					{
						key: 'message',
						label: tr('message', 'Message'),
						width: 420,
						sortType: 'string'
					}
				]
			};
		}

		function tableGridDefinition(gridView, title = tr('tables', 'Tables'), description = '') {
			return {
				gridView,
				rootId: 'datahawk-materialization-grid-' + gridView,
				title,
				description,
				defaultSortKey: 'table_name',
				defaultSortDirection: 'asc',
				searchPlaceholder: tr('search_tables', 'Search materialized tables'),
				filters: [textFilter('table_name', tr('table', 'Table')), textFilter('logical_table', tr('logical_table', 'Logical table')), booleanFilter('is_current', tr('current', 'Current'))],
				pageSize: 50,
				columns: [
					{
						key: 'reporting_scope_label',
						label: tr('reporting_scope', 'Reporting'),
						width: 180,
						sortType: 'string',
						render(value) {
							return code(value);
						}
					},
					{
						key: 'is_current',
						label: tr('current', 'Current'),
						width: 100,
						sortType: 'number',
						render(value, row) {
							return createCurrentPill(row.is_current === true);
						}
					},
					{
						key: 'table_name',
						label: tr('table', 'Table'),
						width: 420,
						sortType: 'string',
						render(value) {
							return code(value, 'table');
						}
					},
					{
						key: 'logical_table',
						label: tr('logical_table', 'Logical table'),
						width: 230,
						sortType: 'string',
						render(value) {
							return code(value);
						}
					},
					{
						key: 'row_count',
						label: tr('rows', 'Rows'),
						width: 100,
						sortType: 'number'
					},
					{
						key: 'published_text',
						label: tr('published', 'Published'),
						width: 170,
						sortType: 'string'
					},
					{
						key: 'is_registered',
						label: tr('registered', 'Registered'),
						width: 120,
						sortType: 'number',
						render(value, row) {
							return createRegisteredPill(row.is_registered === true);
						}
					}
				]
			};
		}

		async function initGridForPage() {
			const definition = getGridDefinition();
			const module = await loadModularGridModule();
			cellPresentation = module;
			if (toolbarControls[0] === scopeElement) {
				toolbarControls[0] = module.createIconControl(scopeElement, 'folder');
				module.addControlIcon(toolbarControls[1], 'arrow-clockwise');
				module.addControlIcon(toolbarControls[2], 'arrow-repeat');
				module.addControlIcon(toolbarControls[3], 'arrow-repeat');
			}

			await initGrid(module, definition);
		}

		async function initGrid(module, definition) {
			const root = document.querySelector('#' + definition.rootId);

			if(!root || root.dataset.initialized === '1') {
				return;
			}

			root.dataset.initialized = '1';

			const {
				AjaxAdapter,
				ColumnVisibilityPlugin,
				HeaderMenuPlugin,
				InfoPlugin,
				ActionStatusPlugin,
				ModularGrid,
				ResetPlugin,
				RowActionsPlugin,
				SearchPlugin,
				FiltersPlugin,
				SessionStoragePlugin,
				InfiniteScrollPlugin
			} = module;

			const sortTypes = buildSortTypes(definition.columns);
			let grid = null;

			const adapter = new AjaxAdapter({
				url: ENDPOINT_URL,
				method: 'POST',
				rowsPath: 'data',
				totalPath: 'total',
				mapRequest(request) {
					const sortKey = request.sortKey || definition.defaultSortKey || 'id';
					const sortDirection = request.sortDirection || definition.defaultSortDirection || 'asc';

					return {
						mode: 'grid',
						reportingScope: activeScope,
						gridView: definition.gridView,
						page: request.page || 1,
						pageSize: request.pageSize || definition.pageSize || 50,
						search: request.search || '',
						sort: [
							{
								key: sortKey,
								dir: sortDirection,
								type: sortTypes[sortKey] || 'string'
							}
						],
						filters: grid ? grid.getState().filters : {}
					};
				}
			});

			const toolbarPlugin = {
				name: 'materializationActions',
				layoutContributions: toolbarControls.map((control, index) => ({
					zone: 'topLine1', order: 5 + index,
					render() {
						return control;
					}
				}))
			};
			grid = new ModularGrid('#' + definition.rootId, {
				strings: MODULAR_GRID_STRINGS,
				layout: buildGridLayout(),
				adapter,
				dataMode: 'server',
				server: {
					searchDebounceMs: 220,
					watchStateKeys: ['query', 'filters']
				},
				features: {
					paging: false
				},
				pageSize: definition.pageSize || 50,
				sort: {
					key: definition.defaultSortKey || 'id',
					direction: definition.defaultSortDirection || 'asc'
				},
				plugins: [
					toolbarPlugin,
					ActionStatusPlugin,
					SearchPlugin,
					FiltersPlugin,
					HeaderMenuPlugin,
					InfoPlugin,
					ColumnVisibilityPlugin,
					RowActionsPlugin,
					ResetPlugin,
					SessionStoragePlugin,
					InfiniteScrollPlugin
				],
				pluginOptions: {
					search: {
						zone: 'topLine1',
						order: 10,
						label: tr('search', 'Search'),
						placeholder: definition.searchPlaceholder || tr('search', 'Search')
					},
					filters: { zone: 'filters', order: 10, fields: definition.filters, showClearButton: false },
					headerMenu: {
						showSortActions: true,
						showClearSortAction: true,
						showHideColumnAction: true
					},
					columnVisibility: { zone: '' },
					rowActions: { headerMenu: { enabled: true, items: [{ type: 'columnVisibility', label: MODULAR_GRID_STRINGS.columns, showReset: true, resetLabel: MODULAR_GRID_STRINGS.resetColumns }] } },
					reset: {
						zone: 'topLine1',
						order: 30,
						label: tr('reset', 'Reset'),
						sections: ['query', 'filters', 'columns']
					},
					sessionStorage: {
						key: 'datahawk-materialization-grid-' + definition.gridView + '-v2',
						sections: ['query', 'columns']
					},
					actionStatus: { zone: 'statusZone', order: 20, element: outputElement },
					info: {
						zone: 'statusZone',
						order: 10,
						displayMode: 'loaded'
					},
					infiniteScroll: {
						threshold: 180,
						pageSize: definition.pageSize || 50,
						containerSelector: '.mg-table-scroll'
					}
				},
				columns: normalizeColumns(definition.columns)
			});

			gridInstance = grid;

			await grid.init();
			toolbar.remove();
		}

		function buildGridLayout() {
			return {
				type: 'stack',
				className: 'mg-layout-root',
				children: [
					{
						type: 'zone',
						key: 'topLine1'
					},
					{ type: 'zone', key: 'filters' },
					{
						type: 'view',
						key: 'main',
						className: 'mg-admin-table-view'
					},
					{
						type: 'zone',
						key: 'statusZone'
					}
				]
			};
		}

		function buildSortTypes(columns) {
			const sortTypes = {};

			columns.forEach((column) => {
				if(column.key) {
					sortTypes[column.key] = column.sortType || 'string';
				}
			});

			return sortTypes;
		}

		function normalizeColumns(columns) {
			return columns.map((column) => {
				const normalized = {
					key: column.key,
					label: column.label,
					width: column.width || 160,
					headerMenu: {
						defaultSortKey: column.key,
						defaultSortDirection: 'asc',
						sortOptions: column.sortable === false ? [] : [
							{
								key: column.key,
								label: column.label
							}
						]
					}
				};

				if(column.render) {
					normalized.render = column.render;
				}

				return normalized;
			});
		}

		if(scopeElement) {
			scopeElement.addEventListener('change', () => {
				activeScope = scopeElement.value || '';
				loadPage(tr('loading', 'Loading ...')).catch((error) => setOutput(tr('loading_failed', 'Loading failed:') + ' ' + getText(error && error.message, String(error))));
			});
		}

		document.getElementById('datahawk-materialization-reload').addEventListener('click', () => {
			loadPage(tr('reloading', 'Reloading ...')).catch((error) => setOutput(tr('reload_failed', 'Reload failed:') + ' ' + getText(error && error.message, String(error))));
		});

		document.getElementById('datahawk-materialization-refresh-due').addEventListener('click', () => {
			refreshDue(false).catch((error) => setOutput(tr('refresh_due_failed', 'Refresh due failed:') + ' ' + getText(error && error.message, String(error))));
		});

		document.getElementById('datahawk-materialization-refresh-all').addEventListener('click', () => {
			if(!window.confirm(tr('confirm_refresh_all', 'Refresh all enabled materializations now?'))) {
				return;
			}

			refreshDue(true).catch((error) => setOutput(tr('refresh_all_failed', 'Refresh all failed:') + ' ' + getText(error && error.message, String(error))));
		});

		loadPage(tr('loading', 'Loading ...')).catch((error) => setOutput(tr('loading_failed', 'Loading failed:') + ' ' + getText(error && error.message, String(error))));
	})();
</script>
