# DataTablesHelper

`WikiPress\Includes\Functions\Helpers\DataTablesHelper` creates Bootstrap 5 DataTables and owns their WordPress server-side Ajax integration.

The public-facing PHP API is:

- `DataTablesHelper::table()` renders and configures a table.
- `DataTablesHelper::register_ajax_endpoint()` registers the generic `wikipress_datatables` Ajax action.
- `DataTablesHelper::register_assets()` registers the DataTables CSS and JavaScript bundle.
- `DataTablesHelper::supported_extensions()` lists bundled DataTables extensions.
- `DataTablesHelper::is_extension_supported()` checks one extension key.

Ajax registration and server response processing are internal. Callers normally need only `table()` and `register_assets()`.

## Files

- PHP helper: `src/Includes/Functions/Helpers/DataTablesHelper.php`
- JavaScript initializer: `src/Assets/js/admin.datatables.js`
- Styles: `src/Assets/scss/admin.datatables.scss`
- Generated CSS: `src/Assets/dist/css/admin.datatables.css`
- Generated JavaScript: `src/Assets/dist/js/admin.datatables.js`

## Quick start

```php
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;

echo DataTablesHelper::table(
    "wikipress-example",
    [
        [
            "field" => "id",
            "title" => "ID",
            "width" => "70px",
        ],
        [
            "field" => "name",
            "title" => "Name",
        ],
    ],
    [
        [
            "id" => 1,
            "name" => "Example",
        ],
    ],
    [
        "pageLength" => 25,
        "responsive" => true,
    ],
);
```

Each rendered table receives:

- A caller-provided or generated HTML ID.
- Bootstrap 5 table markup.
- `data-wikipress-datatable="true"`.
- JSON DataTables options in `data-wikipress-datatable-options`.
- Automatic browser initialization through `admin.datatables.js`.

## Public methods

### `table()`

```php
DataTablesHelper::table(
	string $id,
	array $columns,
	array $rows = array(),
	array $options = array()
): string
```

Use `table()` for client-side and server-side tables. It is the only table rendering entry point.

For client-side tables, pass rows as the third argument.

For server-side tables, pass source configuration in the fourth argument. The helper will:

- Add the generic `wikipress_datatables` Ajax URL.
- Generate the configured nonce.
- Register the generic endpoint when needed.
- Send table ID, source, columns, nonce, capability, and source-specific fields in the Ajax payload.
- Render the table markup.

### `register_ajax_endpoint()`

Registers the private generic Ajax handler for `wikipress_datatables`.

Call this during bootstrap for managers that render server-side tables:

```php
DataTablesHelper::register_ajax_endpoint();
```

The endpoint verifies the nonce and capability supplied by the table configuration, then dispatches to the requested WordPress post, taxonomy, or database source.

### `register_assets()`

```php
DataTablesHelper::register_assets(
	Assets $assets,
	string $scope = 'page',
	string $key = 'wikipress'
): void
```

Supported scopes:

| Scope   | Registry           |
| ------- | ------------------ |
| `page`  | `register_page()`  |
| `group` | `register_group()` |
| `tab`   | `register_tab()`   |

Example:

```php
DataTablesHelper::register_assets($assets, "group", "wiki-manager");
```

The bundle contains:

- `wikipress-admin-datatables.css`
- `wikipress-admin-datatables.js`

Register assets through the central `Assets` service. Do not call `wp_enqueue_style()` or `wp_enqueue_script()` directly.

### `supported_extensions()`

Returns the DataTables extensions included in the WikiPress asset bundle:

```php
$extensions = DataTablesHelper::supported_extensions();
```

Supported keys:

- `autofill`
- `buttons`
- `colreorder`
- `columncontrol`
- `datetime`
- `fixedcolumns`
- `fixedheader`
- `keytable`
- `responsive`
- `rowgroup`
- `rowreorder`
- `scroller`
- `searchbuilder`
- `select`

### `is_extension_supported()`

```php
$enabled = DataTablesHelper::is_extension_supported("responsive");
```

The extension name is normalized with `SanitizationHelper::key()`.

## Column definitions

A column may be supplied as a field name:

```php
["id", "name", "status"];
```

Or as a complete definition:

```php
[
    "field" => "created_at",
    "data" => "created_at",
    "title" => "Created",
    "name" => "created_at",
    "className" => "text-nowrap",
    "width" => "140px",
    "visible" => true,
    "searchable" => true,
    "orderable" => true,
    "responsivePriority" => 1,
    "orderSequence" => ["desc", "asc"],
    "defaultContent" => "Not set",
    "escape" => true,
    "columnControl" => [],
];
```

`field` identifies the source field or database column. `data` identifies the JSON property returned to DataTables. `name` is the column name sent to server-side processing.

Use `checkbox` for a checkbox selection column:

```php
[
    "field" => "checkbox",
    "title" => "",
    "className" => "text-center",
    "searchable" => false,
    "orderable" => false,
];
```

The helper creates the table header checkbox automatically.

## Table options

Options are a combination of DataTables options and WikiPress helper options.

```php
[
    "class" => "table table-striped table-hover align-middle",
    "caption" => "Mods",
    "footer" => true,
    "attributes" => [
        "aria-label" => "Mods table",
    ],
    "pageLength" => 25,
    "lengthMenu" => [10, 25, 50, 100],
    "ordering" => true,
    "searching" => true,
    "paging" => true,
    "info" => true,
    "processing" => true,
    "responsive" => true,
    "stateSave" => true,
    "checkboxSelection" => true,
];
```

Helper-only keys are removed from the JSON DataTables configuration:

- `class`
- `caption`
- `footer`
- `attributes`
- `rows`
- `server`
- `nonce`
- `nonce_action`
- `nonce_name`
- `capability`
- `checkboxSelection`

Set `checkboxSelection => true` to enable checkbox selection support and bind the table checkbox events.

## Client-side tables

Pass rows in the third argument:

```php
echo DataTablesHelper::table(
    "wikipress-example",
    [["field" => "id", "title" => "ID"], ["field" => "name", "title" => "Name"]],
    [["id" => 1, "name" => "Example"], ["id" => 2, "name" => "Second"]],
    [
        "pageLength" => 10,
    ],
);
```

The helper adds the rows to the DataTables `data` option.

## Server-side WordPress post table example

```php
echo DataTablesHelper::table(
    "wikipress-mods-table",
    [
        ["field" => "checkbox", "title" => "", "searchable" => false, "orderable" => false],
        ["field" => "name", "title" => "Name"],
        ["field" => "status", "title" => "Status"],
        ["field" => "version", "title" => "Version"],
        ["field" => "actions", "title" => "Actions", "searchable" => false, "orderable" => false],
    ],
    [],
    [
        "class" => "table align-middle mb-0",
        "source" => "post",
        "post_type" => "wikipress_mod",
        "post_status" => "any",
        "nonce_action" => "wikipress_mods_table",
        "nonce_name" => "nonce",
        "capability" => "wikipress_manager_mods_view",
        "meta_search_keys" => ["_wikipress_version"],
        "query_args" => [
            "orderby" => "title",
            "order" => "ASC",
        ],
        "serverSide" => true,
        "processing" => true,
        "pageLength" => 25,
        "checkboxSelection" => true,
    ],
);
```

Supported post core fields:

- `ID`
- `post_title`
- `post_name`
- `post_status`
- `post_date`
- `post_modified`
- `post_author`
- `post_type`
- `post_excerpt`
- `menu_order`
- `permalink`

Post taxonomy values use `taxonomy:<taxonomy-slug>` or a direct taxonomy slug. The returned value is an array of term names.

This example is suitable for a custom post type, a normal WordPress post type, or `wikipress_mod`.

## Server-side WordPress taxonomy table example

```php
echo DataTablesHelper::table(
    "wikipress-group-table-wikipress_assets",
    [
        ["field" => "checkbox", "title" => "", "searchable" => false, "orderable" => false],
        ["field" => "image", "title" => "Image", "searchable" => false, "orderable" => false],
        ["field" => "name", "title" => "Name"],
        ["field" => "slug", "title" => "Slug"],
        ["field" => "actions", "title" => "Actions", "searchable" => false, "orderable" => false],
    ],
    [],
    [
        "class" => "table table-hover align-middle mb-0",
        "source" => "taxonomy",
        "taxonomy" => "wikipress_assets",
        "hide_empty" => false,
        "nonce_action" => "wikipress_group_terms_table",
        "nonce_name" => "nonce",
        "capability" => "wikipress_manager_groups_view",
        "meta_search_keys" => ["asset_url", "asset_icon"],
        "serverSide" => true,
        "pageLength" => 10,
        "checkboxSelection" => true,
    ],
);
```

Supported term fields:

- `term_id`
- `name`
- `slug`
- `term_group`
- `term_taxonomy_id`
- `taxonomy`
- `description`
- `parent`
- `count`
- `permalink`

The table remains feature-owned: feature-specific term markup can be added with `wikipress_datatables_taxonomy_row`.

## Post and taxonomy metadata columns

Set `meta_key` on a column:

```php
[
    "field" => "_wikipress_version",
    "title" => "Version",
    "meta_key" => "_wikipress_version",
    "meta_type" => "CHAR",
];
```

Scalar metadata is returned directly. Arrays and objects are converted to JSON.

Use `meta_search_keys` for keys that participate in global DataTables search:

```php
'meta_search_keys' => array(
	'_wikipress_version',
	'_wikipress_download_url',
)
```

Metadata keys must be configured explicitly. Request values are never used as metadata keys.

## Feature-owned row markup

Because closures cannot be safely reused across a separate `admin-ajax.php` request, feature-specific server row markup is registered as WordPress filters:

```php
add_filter("wikipress_datatables_post_row", "your_feature_format_post_row", 10, 4);
```

Callback signature:

```php
function your_feature_format_post_row(array $row, \WP_Post $post, array $request, array $config): array
{
    $row["name"] = esc_html(get_the_title($post));
    $row["actions"] = "<!-- feature-owned escaped action markup -->";
    return $row;
}
```

For taxonomy rows:

```php
add_filter("wikipress_datatables_taxonomy_row", "your_feature_format_taxonomy_row", 10, 4);
```

Callback signature:

```php
function your_feature_format_taxonomy_row(array $row, \WP_Term $term, array $request, array $config): array
{
    $row["name"] = esc_html($term->name);
    $row["actions"] = "<!-- feature-owned escaped action markup -->";
    return $row;
}
```

The helper passes the resolved table configuration as the fourth argument. Feature plugins should filter only their own table IDs, taxonomy keys, or post types and leave unrelated tables unchanged.

## Generic Ajax endpoint

The generic server-side action is:

```text
wikipress_datatables
```

Each table sends:

- `table_id`
- `nonce`
- `wikipress_datatables_nonce_action`
- `wikipress_datatables_nonce_name`
- `wikipress_datatables_capability`
- `wikipress_datatables_source`
- `wikipress_datatables_columns`
- `wikipress_datatables_meta_search_keys`
- `wikipress_datatables_query_args`
- `wikipress_datatables_table`
- `wikipress_datatables_primary_key`
- `wikipress_datatables_joins`
- `wikipress_datatables_where`
- Source-specific fields such as `taxonomy`, `post_type`, `post_status`, and `hide_empty`

Register the endpoint during plugin/admin bootstrap:

```php
DataTablesHelper::register_ajax_endpoint();
```

Nonce and capability values are resolved from the Ajax payload and checked before the private server response is dispatched.

## Server-side custom database table example

Use `table()` for a custom WikiPress or plugin database table. The source is inferred from `table`; no `source` key is needed.

The full table name should use the WordPress/WikiPress table prefix where applicable:

```php
echo DataTablesHelper::table(
    "wikipress-records-table",
    [
        ["field" => "id", "title" => "ID", "width" => "70px"],
        ["field" => "name", "title" => "Name"],
        ["field" => "status", "title" => "Status"],
        ["field" => "created_at", "title" => "Created", "meta_type" => "DATETIME"],
        ["field" => "actions", "title" => "Actions", "searchable" => false, "orderable" => false],
    ],
    [],
    [
        "class" => "table table-striped table-hover align-middle",
        "table" => "wikipress_records",
        "primary_key" => "id",
        "nonce_action" => "wikipress_records_table",
        "nonce_name" => "nonce",
        "capability" => "manage_options",
        "columns" => [
            ["field" => "id", "title" => "ID"],
            ["field" => "name", "title" => "Name"],
            ["field" => "status", "title" => "Status"],
            ["field" => "created_at", "title" => "Created"],
            ["field" => "actions", "title" => "Actions", "searchable" => false, "orderable" => false],
        ],
        "joins" => [
            [
                "table" => "wikipress_groups",
                "field1" => "wikipress_records.group_id",
                "field2" => "wikipress_groups.id",
                "operator" => "=",
            ],
        ],
        "where" => [
            [
                "field" => "wikipress_records.status",
                "operator" => "=",
                "value" => "active",
            ],
        ],
        "serverSide" => true,
        "processing" => true,
        "pageLength" => 25,
    ],
);
```

The generic Ajax endpoint serializes `table`, `primary_key`, `joins`, and `where` with the table request. The server response uses the DataTables PHP library to process paging, search, ordering, joins, and fixed conditions.

Supported simple `where` operators:

- `=`
- `!=`
- `<`
- `<=`
- `>`
- `>=`
- `LIKE`
- `NOT LIKE`

Table, join, field, and operator values are validated. Do not build SQL strings from request values.

### Custom database connection

Supply a DataTables `Database` instance:

```php
use DataTables\Database;

'database' => new Database(
	array(
		'type' => 'Mysql',
		'pdo' => $pdo,
	)
),
```

Or supply a PDO connection:

```php
'database' => array(
	'type' => 'Mysql',
	'pdo' => $pdo,
),
```

By default, the helper uses `$wpdb->dbh` when it is a PDO instance and otherwise creates a PDO connection from WordPress database constants.

## Security

Every server-side table should configure:

```php
'nonce_action' => 'unique_nonce_action',
'nonce_name' => 'nonce',
'capability' => 'required_wikipress_capability',
```

The generic endpoint:

1. Resolves the nonce action and nonce field name.
2. Verifies `wp_verify_nonce()`.
3. Checks `current_user_can()` when a capability is configured.
4. Binds DataTables values through the server implementation.
5. Bounds length to `1-1000`.
6. Returns a zero-result DataTables envelope on authorization failure.

Database table names and fields are identifier-validated. Search text and fixed request values are not inserted as identifiers.

## Core JavaScript API

The browser initializer is available through:

```js
window.WikiPressDataTables;
```

Initialize all tables:

```js
window.WikiPressDataTables.initializeAll();
```

Initialize one table:

```js
const instance = window.WikiPressDataTables.initializeTable(document.querySelector("#wikipress-mods-table"));
```

Retrieve an existing instance:

```js
const instance = window.WikiPressDataTables.getInstance(tableElement);
```

Get selected checkbox IDs:

```js
const ids = window.WikiPressDataTables.getSelectedIds(tableElement);
```

Clear checkbox selection:

```js
window.WikiPressDataTables.clearSelection(tableElement);
```

Selection changes dispatch:

```js
tableElement.addEventListener("wikipress:datatables:selectionchange", (event) => {
    console.log(event.detail.ids);
});
```

Initialization dispatches:

```js
tableElement.addEventListener("wikipress:datatables:initialized", (event) => {
    console.log(event.detail.instance);
});
```

Initialization errors are logged and add `wikipress-datatables-error` to the table.

## Extensions

| Key             | Extension     | Example option                                                          |
| --------------- | ------------- | ----------------------------------------------------------------------- |
| `autofill`      | AutoFill      | `autoFill: true`                                                        |
| `buttons`       | Buttons       | `layout: { topStart: { buttons: ['copy', 'csv', 'print', 'colvis'] } }` |
| `colreorder`    | ColReorder    | `colReorder: true`                                                      |
| `columncontrol` | ColumnControl | `columnControl: true`                                                   |
| `datetime`      | DateTime      | Use with date/date-time columns                                         |
| `fixedcolumns`  | FixedColumns  | `fixedColumns: { left: 1 }`                                             |
| `fixedheader`   | FixedHeader   | `fixedHeader: true`                                                     |
| `keytable`      | KeyTable      | `keys: true`                                                            |
| `responsive`    | Responsive    | `responsive: true`                                                      |
| `rowgroup`      | RowGroup      | `rowGroup: { dataSrc: 'type' }`                                         |
| `rowreorder`    | RowReorder    | `rowReorder: true`                                                      |
| `scroller`      | Scroller      | `scrollY: '400px', scroller: true`                                      |
| `searchbuilder` | SearchBuilder | `searchBuilder: true`                                                   |
| `select`        | Select        | `select: { style: 'multi' }`                                            |

Excel and PDF button types require dependencies outside the installed free package set. Do not enable those types unless those dependencies are installed and included in the asset pipeline.

## Responsive tables

```php
'responsive' => array(
	'details' => array(
		'type' => 'column',
		'target' => 'tr',
	),
),
```

Use `responsivePriority` on important columns:

```php
[
    "field" => "name",
    "title" => "Name",
    "responsivePriority" => 1,
];
```

## Fixed headers and columns

```php
'fixedHeader' => true,
'fixedColumns' => array(
	'left' => 1,
),
'scrollX' => true,
```

Enable fixed columns only for sufficiently wide layouts.

## Row grouping

```php
'rowGroup' => array(
	'dataSrc' => 'type',
)
```

The `dataSrc` field must exist in each returned row.
