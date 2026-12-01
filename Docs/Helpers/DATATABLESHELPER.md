# DataTablesHelper

`WikiPress\Includes\Functions\Helpers\DataTablesHelper` creates Bootstrap 5 tables with DataTables core and the free DataTables extensions installed in WikiPress.

The helper owns table markup and configuration, provides secure WordPress Ajax registration, supports DataTables server-side processing, and centralizes the DataTables assets.

## Files

- PHP: `src/Includes/Functions/Helpers/DataTablesHelper.php`
- JavaScript: `src/Assets/js/admin.datatables.js`
- Styles: `src/Assets/scss/admin.datatables.scss`
- Asset bundle: `src/Assets/dist/css/admin.datatables.css`
- Asset bundle: `src/Assets/dist/js/admin.datatables.js`

## Quick start

```php
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;

$table = DataTablesHelper::table(
    "wikipress-example",
    [
        [
            "field" => "id",
            "title" => "ID",
            "width" => "70px",
            "orderable" => true,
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

echo $table;
```

Each table receives:

- A unique or caller-provided HTML ID.
- Bootstrap 5 DataTables markup.
- A JSON configuration in `data-wikipress-datatable-options`.
- Automatic initialization by `admin.datatables.js`.

## Column definitions

A column may be a field name:

```php
["id", "name", "status"];
```

Or a complete definition:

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

Use `field` for a database field and `data` for the JSON property exposed to DataTables. They may be different in server-side table configurations.

## Table options

```php
$options = [
    "class" => "table table-striped table-hover align-middle",
    "caption" => "Mods",
    "footer" => true,
    "pageLength" => 25,
    "lengthMenu" => [10, 25, 50, 100],
    "ordering" => true,
    "searching" => true,
    "paging" => true,
    "info" => true,
    "processing" => true,
    "responsive" => true,
    "select" => true,
    "stateSave" => true,
    "checkboxSelection" => true,
];
```

Helper-specific keys are `class`, `caption`, `footer`, `attributes`, `rows`, `server`, `nonce`, `nonce_action`, `nonce_name`, and `capability`. Helper-specific keys are not passed directly to DataTables.

Set `checkboxSelection => true` to enable DataTables Select with a checkbox first column and the WikiPress selection event API. Add a column with `field => 'checkbox'` and return a checkbox input for that field in `row_callback`.

Use `attributes` to add markup attributes:

```php
'attributes' => array(
	'aria-label' => 'Mods table',
)
```

## Ajax data source

```php
$options = [
    "ajax" => DataTablesHelper::ajax(
        admin_url("admin-ajax.php?action=wikipress_mods_table"),
        [
            "nonce" => wp_create_nonce("wikipress_mods_table"),
        ],
        "POST",
        "data",
    ),
    "serverSide" => true,
    "processing" => true,
];
```

The returned configuration sends WordPress requests and a DataTables data source to the browser.

Register the endpoint with WordPress authorization and nonce validation:

```php
DataTablesHelper::register_ajax(
    "wikipress_mods_table",
    static function (array $request): array {
        return DataTablesHelper::server_response(
            [
                "table" => $wpdb->prefix . "wikipress_mods",
                "primary_key" => "id",
                "nonce_action" => "wikipress_mods_table",
                "nonce_name" => "nonce",
                "capability" => "manage_options",
                "columns" => [["field" => "id", "title" => "ID"], ["field" => "name", "title" => "Name"]],
            ],
            $request,
        );
    },
    [
        "nonce_action" => "wikipress_mods_table",
        "nonce_name" => "nonce",
        "nonce" => true,
        "capability" => "manage_options",
    ],
);
```

`nonce_action`, `nonce_name`, and `capability` must match the rendered page and server response configuration.

## Server-side processing

`server_response()` uses the installed `datatables.net/editor-php` read-only `DataTable` API.

```php
$response = DataTablesHelper::server_response(
    [
        "table" => $wpdb->prefix . "wikipress_mods",
        "primary_key" => "id",
        "nonce_action" => "wikipress_mods_table",
        "nonce_name" => "nonce",
        "capability" => "manage_options",
        "columns" => [
            ["field" => "id", "name" => "id", "title" => "ID"],
            ["field" => "name", "name" => "name", "title" => "Name"],
            ["field" => "type_slug", "name" => "type", "title" => "Type"],
        ],
        "where" => [
            [
                "field" => "status",
                "operator" => "=",
                "value" => "active",
            ],
        ],
        "joins" => [
            [
                "table" => $wpdb->prefix . "wikipress_types",
                "field1" => "mods.type_id",
                "operator" => "=",
                "field2" => "types.id",
            ],
        ],
    ],
    $_REQUEST,
);
```

Supported simple `where` operators are `=`, `!=`, `<`, `<=`, `>`, `>=`, `LIKE`, and `NOT LIKE`. Column and table names are validated before SQL processing. Join conditions may use named field operators only; do not interpolate request values into join strings.

For dynamic conditions, use `where_callback`:

```php
'where_callback' => static function ( $table_instance, array $request ): void {
	if ( ! empty( $request['owner_id'] ) ) {
		$table_instance->where(
			'owner_id',
			absint( $request['owner_id'] ),
			'='
		);
	}
},
```

## Database connection

By default, `server_response()` reuses a WordPress PDO connection when `$wpdb->dbh` provides one, otherwise it creates a PDO MySQL connection from WordPress database constants.

Supply a custom DataTables `Database` instance:

```php
use DataTables\Database;

$database = new Database(
	array(
		'type' => 'Mysql',
		'pdo' => $pdo,
	)
);

'database' => $database,
```

Or supply a custom PDO:

```php
'database' => array(
	'type' => 'Mysql',
	'pdo' => $pdo,
),
```

Server-side length is bounded to 1-1000 rows per request. Invalid nonce or capability checks return a zero-result DataTables envelope.

## WordPress post and taxonomy sources

Use `source => 'post'` to retrieve posts or custom post types through `WP_Query`. Use `source => 'taxonomy'` to retrieve terms through `WP_Term_Query`. These sources support core fields, taxonomy fields on posts, and post or term metadata.

### Post type table

```php
$response = DataTablesHelper::server_response(
    [
        "source" => "post",
        "post_type" => "wikipress_mod",
        "post_status" => ["publish", "draft"],
        "nonce_action" => "wikipress_mods_table",
        "nonce_name" => "nonce",
        "capability" => "manage_options",
        "meta_search_keys" => ["_wikipress_version", "_wikipress_download_url"],
        "query_args" => [
            "tax_query" => [
                [
                    "taxonomy" => "wikipress_mod_type",
                    "field" => "slug",
                    "terms" => ["resource-pack"],
                ],
            ],
        ],
        "columns" => [
            ["field" => "ID", "title" => "ID"],
            ["field" => "post_title", "title" => "Title"],
            ["field" => "post_status", "title" => "Status"],
            ["field" => "taxonomy:wikipress_mod_type", "title" => "Type"],
            [
                "field" => "_wikipress_version",
                "title" => "Version",
                "meta_key" => "_wikipress_version",
                "meta_type" => "CHAR",
            ],
            ["field" => "permalink", "title" => "URL"],
        ],
    ],
    $_REQUEST,
);
```

Supported post core fields are `ID`, `post_title`, `post_name`, `post_status`, `post_date`, `post_modified`, `post_author`, `post_type`, `post_excerpt`, `menu_order`, and `permalink`.

For taxonomy values on a post, use `taxonomy:<taxonomy-slug>` or the taxonomy slug directly. The returned value is an array of term names.

For post metadata, set `meta_key` on a column. The meta key is used for row data and, when requested in the DataTables sort column, for `meta_value` or `meta_value_num` ordering. Set `meta_type` to `NUMERIC`, `DECIMAL`, `DATE`, `DATETIME`, `TIME`, or `CHAR`.

`meta_search_keys` optionally adds metadata keys to DataTables global search. Fixed WordPress conditions can be supplied with `query_args`, including `tax_query`, `meta_query`, and `post__not_in`. Fixed query arguments remain owned by the calling plugin.

### Taxonomy table

```php
$response = DataTablesHelper::server_response(
    [
        "source" => "taxonomy",
        "taxonomy" => "wikipress_mod_type",
        "hide_empty" => false,
        "nonce_action" => "wikipress_mod_types_table",
        "nonce_name" => "nonce",
        "capability" => "manage_options",
        "meta_search_keys" => ["color", "icon", "url"],
        "columns" => [
            ["field" => "term_id", "title" => "ID"],
            ["field" => "name", "title" => "Name"],
            ["field" => "slug", "title" => "Slug"],
            ["field" => "count", "title" => "Objects"],
            [
                "field" => "color",
                "title" => "Color",
                "meta_key" => "color",
                "meta_type" => "CHAR",
            ],
            ["field" => "permalink", "title" => "URL"],
        ],
    ],
    $_REQUEST,
);
```

Supported taxonomy term fields are `term_id`, `name`, `slug`, `term_group`, `term_taxonomy_id`, `taxonomy`, `description`, `parent`, `count`, and `permalink`.

Post and term metadata is returned as a scalar string or as JSON for arrays and objects. Metadata keys must be explicitly configured through `meta_key` or `meta_search_keys`; request values are never used as metadata keys.

Use `row_callback` to add rendered values or feature-specific action markup after a post or term row is assembled:

```php
'row_callback' => static function ( array $row, $object, array $request ): array {
	if ( $object instanceof \WP_Post ) {
		$row['actions'] = '<div class="btn-group">...</div>';
	}
	return $row;
},
```

Return action markup and only non-sensitive HTML owned by the current feature. Escape the values passed into `row_callback` for their HTML, attribute, URL, or JavaScript context.

## Security

Every privileged endpoint must:

1. Verify a nonce when `nonce_action` is configured.
2. Check `current_user_can()` with a named capability.
3. Use `DataTablesHelper::register_ajax()` or equivalent WordPress authorization.
4. Whitelist database table, join, and where fields.
5. Bound page length.
6. Never trust `draw`, `start`, `length`, search text, or column indexes as SQL identifiers.

The helper validates table and field identifiers and casts draw and length values. Search values and fixed where values are passed through the DataTables PHP library parameter binding behavior.

## Core JavaScript API

After DOM changes or tab activation, initialize dynamically inserted tables:

```js
window.WikiPressDataTables.initializeAll();
```

Initialize one table:

```js
const instance = window.WikiPressDataTables.initializeTable(document.querySelector("#wikipress-mods"));
```

Retrieve an existing instance:

```js
const instance = window.WikiPressDataTables.getInstance(tableElement);
```

For checkbox-enabled tables, retrieve all selected row IDs and clear the selection:

```js
const ids = window.WikiPressDataTables.getSelectedIds(tableElement);
window.WikiPressDataTables.clearSelection(tableElement);
```

Checkbox selections also dispatch `wikipress:datatables:selectionchange`:

```js
tableElement.addEventListener("wikipress:datatables:selectionchange", (event) => {
    console.log(event.detail.ids);
});
```

The initialization event is:

```js
tableElement.addEventListener("wikipress:datatables:initialized", (event) => {
    console.log(event.detail.instance);
});
```

Initialization failures are written to `console.error` and add `wikipress-datatables-error` to the table.

## Extensions

Use `supported_extensions()` to discover the installed extensions:

```php
$extensions = DataTablesHelper::supported_extensions();
$enabled = DataTablesHelper::is_extension_supported("buttons");
```

| Key             | Extension     | Common configuration                            |
| --------------- | ------------- | ----------------------------------------------- |
| `autofill`      | AutoFill      | `autoFill: true`                                |
| `buttons`       | Buttons       | `layout.buttons` or `buttons`                   |
| `colreorder`    | ColReorder    | `colReorder: true`                              |
| `columncontrol` | ColumnControl | `columnControl: true` or column `columnControl` |
| `datetime`      | DateTime      | Use for date/date-time cells and filters        |
| `fixedcolumns`  | FixedColumns  | `fixedColumns: { left: 1 }`                     |
| `fixedheader`   | FixedHeader   | `fixedHeader: true`                             |
| `keytable`      | KeyTable      | `keys: true`                                    |
| `responsive`    | Responsive    | `responsive: true`                              |
| `rowgroup`      | RowGroup      | `rowGroup: { dataSrc: 'type' }`                 |
| `rowreorder`    | RowReorder    | `rowReorder: true`                              |
| `scroller`      | Scroller      | `scrollY: '400px'`, `scroller: true`            |
| `searchbuilder` | SearchBuilder | `searchBuilder: true`                           |
| `select`        | Select        | `select: true` or `select: { style: 'multi' }`  |

## Buttons

```php
'layout' => array(
	'topStart' => array(
		'buttons' => array(
			'copy',
			'csv',
			'print',
			'colvis',
		),
	),
),
```

Excel and PDF button types require dependencies outside this installed free package set. Do not enable those button types unless the required third-party libraries are installed and added to the asset bundle.

## Responsive tables

```php
'responsive' => array(
	'details' => array(
		'type' => 'column',
		'target' => 'tr',
	),
),
'columns' => array(
	array(
		'field' => 'name',
		'title' => 'Name',
		'responsivePriority' => 1,
	),
),
```

## Fixed headers and columns

```php
'fixedHeader' => true,
'fixedColumns' => array(
	'left' => 1,
),
'scrollX' => true,
```

Fixed columns require enough horizontal width and should only be enabled for wide table layouts.

## Row selection

```php
'select' => array(
	'style' => 'multi',
	'selector' => 'td:first-child',
),
```

JavaScript can read the selected row data:

```js
table.on("select", () => {
    const selected = table.rows({ selected: true }).data().toArray();
    console.log(selected);
});
```

## Row grouping

```php
'rowGroup' => array(
	'dataSrc' => 'type',
),
```

The `dataSrc` property must exist in the row data returned to DataTables.

## Server-side formatters

Format a value before returning it to DataTables:

```php
'columns' => array(
	array(
		'field' => 'created_at',
		'title' => 'Created',
		'formatter' => static function ( $value, array $row ): string {
			return esc_html(
				get_date_from_gmt( $value, get_option( 'date_format' ) )
			);
		},
	),
),
```

Formatter support uses the DataTables PHP `Column::getFormatter()` API.

## Asset registration

Most plugin pages should register the helper assets through the central asset service:

```php
use WikiPress\Assets\Assets;
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;

DataTablesHelper::register_assets($assets, "page", "mods");
DataTablesHelper::register_assets($assets, "group", "tools");
DataTablesHelper::register_assets($assets, "tab", "integrations");
```

The `assets` bundle includes only `wikipress-admin-datatables.css` and `wikipress-admin-datatables.js`. Do not call `wp_enqueue_script()` or `wp_enqueue_style()` directly for DataTables assets.

## Browser initialization

The JavaScript initializer:

- Finds `table[data-wikipress-datatable="true"]`.
- Parses the table JSON option block.
- Creates one DataTable instance per table.
- Prevents duplicate initialization with a `WeakMap`.
- Dispatches `wikipress:datatables:initialized`.
- Reports initialization errors through `console.error`.

Tabs and dynamically inserted markup should call `window.WikiPressDataTables.initializeAll()` after the markup becomes visible.
