# DataHawk Plugin for BASE3 Framework

The **DataHawk** plugin extends the BASE3 framework with a schema-driven query engine for reporting and data access. Queries are defined as structured JSON arrays, compiled to SQL, and executed through the BASE3 `IDatabase` abstraction.

---

## Features

### Schema-driven query system

* JSON query format compiled by `MysqlReportQueryCompiler`
* Supported element/expression types via `ElementCompiler`:

  * `fld` (field reference, optional `tablealias`)
  * `fn` (functions, incl. special handling for `GROUP_CONCAT`, plus `CAST`, `CONVERT`)
  * `windowfn` (window functions with `OVER`, optional `partition_by` / `order_by`)
  * `op` (operations like `=`, `AND`, `OR`, `IN`, `NOT IN`, `BETWEEN`, `IS NULL`, `IS NOT NULL`, …)
  * `case` (CASE WHEN … THEN … ELSE … END)
  * `subquery` (nested queries)
  * Scalars are allowed directly (`"text"`, `42`, `true`, `null`)
* Automatic join planning (schema join graph + `variant` hints like `required`/`optional`)
* Aliasing support for stable column names in results

### Sensitivity and data protection

* Tables/fields can be marked as `sensitive` in schema metadata
* Compilation marks sensitivity in compiled statements
* `QueryResult` includes per-column sensitivity flags (plus result-level `sensitive`)

### Schema management

* Runtime schema access is provided centrally by `IQuerySchemaProvider`.
* DataHawk aggregates independent schema scopes contributed through ResourceFoundation `IQuerySchemaDefinitionProvider` implementations.
* Materialization definition scopes contributed through `IMaterializationDefinitionProvider` participate in the same query-schema namespace.
* `IScopedQuerySchemaProvider` exposes scope enumeration and scope-specific schema access for administration and diagnostics.
* `IReportingScopeRegistry` maps those technical scopes to user-facing reporting areas contributed through ResourceFoundation `IReportingScopeDefinitionProvider`.
* `FileQuerySchemaProvider` remains available for direct file-backed use, but project plugins no longer need to compose the central provider manually.
* Table metadata includes joins, tags, categories, domains, default filters.

### Query execution

* Execution via `IQueryService` (default: `Base3\DataHawk\Service\DefaultReportQueryService`)
* Uses BASE3 `IDatabase` for execution
* Integrity validation for select results (unless wildcard mode is enabled)

### Write queries: affected rows and insert id

`QueryResult` now also provides write metadata:

* `affectedRows`: affected rows for INSERT/UPDATE/DELETE (if known)
* `insertId`: last insert id for `type: "insert"` (backend-dependent)

### Transactions

DataHawk supports atomic multi-step operations using a **transaction query type**:

* `type: "transaction"` executes multiple subqueries within a DB transaction.
* On any failure, the transaction is rolled back.
* Errors are propagated as **exceptions**.

---

## QueryResult

`Base3\ResourceFoundation\Dto\QueryResult` provides:

* `columns`: column metadata (name/type/field/alias/table/sensitive)
* `rows`: result rows
* `debugSql`: optional debug SQL
* `sensitive`: whether the result contains sensitive data
* `affectedRows`: affected row count for write queries (nullable)
* `insertId`: insert id for insert queries (nullable)

---

## Query syntax

### Base structure

```json
{ "type": "...", ... }
```

### SELECT

```json
{
  "type": "select",
  "fields": [
    {
      "element": { "type": "fld", "table": "git_repository", "field": "name" },
      "alias": "repository_name"
    },
    {
      "element": {
        "type": "fn",
        "function": "GROUP_CONCAT",
        "params": [
          { "type": "fld", "table": "git_topic", "field": "topic" },
          ", "
        ]
      },
      "alias": "topics"
    }
  ],
  "from": "git_repository",
  "where": {
    "type": "op",
    "operator": "=",
    "params": [
      { "type": "fld", "table": "git_repository", "field": "id" },
      42
    ]
  },
  "order_by": [
    { "expression": { "type": "fld", "table": "git_repository", "field": "name" }, "direction": "ASC" }
  ],
  "limit": 50
}
```

### INSERT

The current insert compiler supports:

* `INSERT INTO ... VALUES (...)` via `values`
* optional explicit `columns`
* `INSERT INTO ... SELECT ...` via `from`
* optional `on_duplicate` (MySQL `ON DUPLICATE KEY UPDATE`)

**INSERT ... VALUES**

```json
{
  "type": "insert",
  "table": "git_repository",
  "values": [
    { "name": "TestRepo", "description": "demo" }
  ]
}
```

**INSERT ... VALUES with explicit columns and expressions**

```json
{
  "type": "insert",
  "table": "base3system_sysentry",
  "columns": ["type_id", "uuid"],
  "values": [
    {
      "type_id": 12,
      "uuid": { "type": "fn", "function": "UNHEX", "params": ["5c9fb997cd1f470dda5ed6da129b83d7"] }
    }
  ]
}
```

**INSERT ... SELECT**

```json
{
  "type": "insert",
  "table": "target_table",
  "columns": ["col_a", "col_b"],
  "from": {
    "type": "select",
    "fields": [
      { "element": { "type": "fld", "table": "source_table", "field": "a" }, "alias": "col_a" },
      { "element": { "type": "fld", "table": "source_table", "field": "b" }, "alias": "col_b" }
    ],
    "from": "source_table"
  }
}
```

**ON DUPLICATE KEY UPDATE**

```json
{
  "type": "insert",
  "table": "git_repository",
  "values": [
    { "id": 42, "name": "TestRepo" }
  ],
  "on_duplicate": {
    "name": "TestRepo"
  }
}
```

### DELETE

```json
{
  "type": "delete",
  "table": "git_repository",
  "where": {
    "type": "op",
    "operator": "LIKE",
    "params": [
      { "type": "fld", "table": "git_repository", "field": "name" },
      "%Archived%"
    ]
  },
  "limit": 1
}
```

### TRANSACTION

```json
{
  "type": "transaction",
  "queries": [
    { "type": "insert", "table": "a", "values": [ { "x": 1 } ] },
    { "type": "insert", "table": "b", "values": [ { "y": 2 } ] }
  ]
}
```

Notes:

* Subqueries are executed in order.
* On any error, the transaction is rolled back.
* Errors are propagated as exceptions.

---

## Export boundary

DataHawk is the query layer. It compiles and executes structured queries and returns `Base3\ResourceFoundation\Dto\QueryResult`. It does not own report exporters.

Result transformation is defined by `Base3\ResourceFoundation\Api\IReportExporter` and implemented by output/reporting plugins such as Vizion. This keeps DataHawk usable as a standalone query service without a UI plugin. Consumers that need an export execute their query through `IQueryService` and pass the resulting `QueryResult` to a discoverable `IReportExporter`.

## Roadmap / ideas

* Export filtering/masking based on sensitivity
* UI-driven schema visualizations (graph-based joins)
* Caching and pagination strategies
* Parameterized statements for write queries (reducing literal quoting)

---

## License

GPL 3.0. See BASE3 license for framework details.


## Documentation

- [Frequently Asked Questions](docs/faq.md)
- [Privacy and data processing](PRIVACY.md)

## Optional equality predicates on joins

A structured field reference may contain an optional `joinOn` map. Each entry is a target-side column name and a scalar or null literal. The join planner validates column names and values, groups references by the existing table alias, and compiles extra equality predicates inside the target join's `ON` clause. The schema remains the sole owner of relation keys and join types. Conflicting predicates for one alias are rejected.

Example: `{"type":"fld","table":"attributes","tablealias":"department","field":"value","variant":"OPTIONAL","joinOn":{"attribute_id":"42"}}` joins only one attribute ID without changing the count of base rows when the attribute is absent. A second field may use a second alias of the same table and a different attribute ID. Previous field references and schema joins require no changes.

## Discoverable Settings entries

The DataHawk-owned settings group is labeled Reporting (German: Berichte).
Its technical identifier `datahawksettingstab` and existing child tabs remain
unchanged. DataHawk owns its materialization settings tabs and their feature definitions
under `src/SettingsTab/`, and all labels and descriptions under
`DataHawk/lang/Settings/`. `IClassMap` discovers the entries and the existing
`IAuthorizationService` determines availability. Materialization displays
check the corresponding tab feature before HTML/JSON operations.


### Administration UI layout

Materialization overview, manifests, registry, runs and tables share the same template and standard ModularGrid table viewport. KPI cards precede the grid; the scope and refresh actions are contributed to its full-width top zone. Each tab has one grid, one heading and one status zone. The materialization overview shows only due materializations; manifests and runs remain in their dedicated tabs. All five tabs configure the existing FiltersPlugin for supported server-side filter fields. Filters are passed through the existing grid request and reset through the shared command; no independent filter state or new persistence is introduced.

Database SELECT errors reported by the database adapter are detected even when the driver returns an empty row list. They use the existing query diagnostic result, not a successful empty result.

## Recursive SELECT compilation

The existing SELECT compiler preserves the enclosing query context during recursive subquery compilation. Alias resolution is scoped to the current SELECT with access to its enclosing aliases; inner aliases do not change the outer selection, ordering or later siblings. This is used by Memora's nested native entry/relationship predicates. No additional compiler, query endpoint or SQL execution path is introduced. The XRM read integration fixture checks nested correlated selections and their results.

## Server-side native write transactions

`ITransactionalQueryService` extends the existing query service with synchronous `runInTransaction`, `afterCommit` and `afterRollback`. `DefaultReportQueryService` remains the single executor. Nested native query transactions join the outer scope; a failed nested transaction marks it rollback-only. Post-commit observers run after commit, and resource rollback observers run in reverse registration order after rollback. The `for_update` SELECT option is for use inside an active server-side transaction. It is not a new externally callable write service. Do not expose server callbacks or arbitrary query ASTs to agents. Existing query result formats remain unchanged. A custom Memora query adapter must support this transaction contract. Native storage must support transactions and row locks. An uncertain database commit or process termination is not a distributed database/filesystem transaction guarantee.

## Shared native locking reads

Within an active `ITransactionalQueryService` scope, SELECT may specify `for_share: true` to compile MySQL/MariaDB `LOCK IN SHARE MODE`, or `for_update: true` for the existing exclusive locking read. The two options are mutually exclusive. Grouped, HAVING and distinct locking selections are rejected. The executor rejects locking reads outside a transaction or on a non-SELECT operation. This extends the existing transaction executor; no lock registry, new endpoint, revision store or independent transaction manager is introduced. Actual lock behavior depends on the native engine, isolation, indexes and all participating writers. The XRM synthetic SQL fixture verifies compilation and transaction usage, not InnoDB lock behavior.

## Administration grid conventions

The ordinary list Reload caption uses the common localized BASE3 vocabulary. Refreshing materializations remains a distinct domain operation.
