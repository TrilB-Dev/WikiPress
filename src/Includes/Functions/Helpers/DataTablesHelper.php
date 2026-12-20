<?php
/**
 * Shared DataTables table, Ajax, and server-side processing helper.
 *
 * @package WikiPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */
//prettier-ignore
namespace WikiPress\Includes\Functions\Helpers;

use DataTables\Database;
use DataTables\DataTable;
use DataTables\DataTable\Column;
use WikiPress\Assets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create and configure Bootstrap 5 DataTables.
 */
final class DataTablesHelper {
	/**
	 * Ajax actions already registered during the current PHP request.
	 *
	 * @var array<string,bool>
	 */
	private static array $registered_actions = array();
	/**
	 * Registered table configurations for the generic Ajax endpoint.
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private static array $table_configs = array();
	/**
	 * Supported installed DataTables extensions.
	 *
	 * @since 1.0.0
	 * @return array<string,string>
	 */
	public static function supported_extensions(): array {
		return array(
			'autofill'      => 'AutoFill',
			'buttons'       => 'Buttons',
			'colreorder'    => 'ColReorder',
			'columncontrol' => 'ColumnControl',
			'datetime'      => 'DateTime',
			'fixedcolumns'  => 'FixedColumns',
			'fixedheader'   => 'FixedHeader',
			'keytable'      => 'KeyTable',
			'responsive'    => 'Responsive',
			'rowgroup'      => 'RowGroup',
			'rowreorder'    => 'RowReorder',
			'scroller'      => 'Scroller',
			'searchbuilder' => 'SearchBuilder',
			'select'        => 'Select',
		);
	}

	/**
	 * Check whether an extension is supported by the installed asset bundle.
	 *
	 * @since 1.0.0
	 * @param string $extension Extension key.
	 * @return bool
	 */
	public static function is_extension_supported( string $extension ): bool {
		return array_key_exists( SanitizationHelper::key( $extension ), self::supported_extensions() );
	}

	/**
	 * Register the generic server-side DataTables Ajax endpoint.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_ajax_endpoint(): void {
		self::register_ajax(
			'wikipress_datatables',
			static function ( array $request ): array {
				$resolved_config = array(
					'source' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_source'] ?? '' ) ),
					'taxonomy' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_taxonomy'] ?? '' ) ),
					'post_type' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_post_type'] ?? '' ), 'post' ),
					'post_status' => isset( $request['wikipress_datatables_post_status'] ) && is_array( $request['wikipress_datatables_post_status'] )
						? array_values( array_filter( array_map( static function ( $status ): string {
							return SanitizationHelper::key( $status );
						}, $request['wikipress_datatables_post_status'] ) ) )
						: SanitizationHelper::key( (string) ( $request['wikipress_datatables_post_status'] ?? '' ), 'publish' ),
					'hide_empty' => ( '1' === (string) ( $request['wikipress_datatables_hide_empty'] ?? '' ) ),
					'meta_search_keys' => isset( $request['wikipress_datatables_meta_search_keys'] ) && is_array( $request['wikipress_datatables_meta_search_keys'] )
						? array_values( array_filter( array_map( 'sanitize_key', $request['wikipress_datatables_meta_search_keys'] ) ) )
						: array(),
					'query_args' => isset( $request['wikipress_datatables_query_args'] ) && is_array( $request['wikipress_datatables_query_args'] )
						? $request['wikipress_datatables_query_args']
						: array(),
					'table' => SanitizationHelper::text( (string) ( $request['wikipress_datatables_table'] ?? '' ) ),
					'primary_key' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_primary_key'] ?? 'id' ), 'id' ),
					'joins' => isset( $request['wikipress_datatables_joins'] ) && is_array( $request['wikipress_datatables_joins'] )
						? array_values( $request['wikipress_datatables_joins'] )
						: array(),
					'where' => isset( $request['wikipress_datatables_where'] ) && is_array( $request['wikipress_datatables_where'] )
						? array_values( $request['wikipress_datatables_where'] )
						: array(),
					'columns' => isset( $request['wikipress_datatables_columns'] ) && is_array( $request['wikipress_datatables_columns'] )
						? array_values( $request['wikipress_datatables_columns'] )
						: array(),
					'child_rows' => isset( $request['wikipress_datatables_child_rows'] ) && is_array( $request['wikipress_datatables_child_rows'] )
						? $request['wikipress_datatables_child_rows']
						: array(),
					'row_group' => isset( $request['wikipress_datatables_row_group'] ) && is_array( $request['wikipress_datatables_row_group'] )
						? $request['wikipress_datatables_row_group']
						: array(),
					'nonce_action' => (string) ( $request['wikipress_datatables_nonce_action'] ?? '' ),
					'nonce_name' => (string) ( $request['wikipress_datatables_nonce_name'] ?? 'nonce' ),
					'capability' => (string) ( $request['wikipress_datatables_capability'] ?? '' ),
					'table_id' => sanitize_html_class( (string) ( $request['table_id'] ?? '' ) ),
				);
				return self::server_response( $resolved_config, $request );
			},
			array(
				'nonce_action' => 'wikipress_datatables',
				'nonce_name' => 'nonce',
				'nonce' => true,
			)
		);
	}

	/**
	 * Normalize a column definition.
	 *
	 * Accepted forms:
	 * - 'name'
	 * - [ 'field' => 'name', 'title' => 'Name', 'data' => 'name' ]
	 *
	 * @since 1.0.0
	 * @param array|string $column Column definition.
	 * @param int          $index  Column index.
	 * @return array<string,mixed>
	 */
	private static function column( $column, int $index = 0 ): array {
		if ( is_string( $column ) ) {
			$column = array( 'field' => $column );
		}
		if ( ! is_array( $column ) ) {
			$column = array( 'field' => 'column_' . $index );
		}

		$field_candidate = (string) ( $column['field'] ?? $column['data'] ?? 'column_' . $index );
		$field = preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?(?:\s+as\s+[A-Za-z_][A-Za-z0-9_]*)?$/i', $field_candidate )
			? $field_candidate
			: 'column_' . $index;
		$data = (string) ( $column['data'] ?? $field );
		$title = (string) ( $column['title'] ?? self::humanize( $data ) );
		$name_candidate = (string) ( $column['name'] ?? $field );
		$name = preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?(?:\s+as\s+[A-Za-z_][A-Za-z0-9_]*)?$/i', $name_candidate )
			? $name_candidate
			: $field;

		return array(
			'field'              => $field,
			'data'               => $data,
			'title'              => $title,
			'name'               => $name,
			'className'          => (string) ( $column['className'] ?? $column['class_name'] ?? '' ),
			'width'              => (string) ( $column['width'] ?? '' ),
			'visible'            => array_key_exists( 'visible', $column ) ? (bool) $column['visible'] : true,
			'searchable'         => array_key_exists( 'searchable', $column ) ? (bool) $column['searchable'] : true,
			'orderable'          => array_key_exists( 'orderable', $column ) ? (bool) $column['orderable'] : true,
			'responsivePriority' => isset( $column['responsivePriority'] ) ? absint( $column['responsivePriority'] ) : null,
			'orderSequence'      => isset( $column['orderSequence'] ) && is_array( $column['orderSequence'] ) ? array_values( $column['orderSequence'] ) : null,
			'defaultContent'     => (string) ( $column['defaultContent'] ?? '' ),
			'escape'             => array_key_exists( 'escape', $column ) ? (bool) $column['escape'] : true,
			'columnControl'      => isset( $column['columnControl'] ) && is_array( $column['columnControl'] ) ? $column['columnControl'] : null,
			'formatter'          => isset( $column['formatter'] ) && is_callable( $column['formatter'] ) ? $column['formatter'] : null,
			'meta_key'           => isset( $column['meta_key'] ) ? (string) $column['meta_key'] : ( ! empty( $column['meta'] ) ? $field : '' ),
			'meta_type'          => SanitizationHelper::key( (string) ( $column['meta_type'] ?? 'CHAR' ), 'CHAR' ),
		);
	}

	/**
	 * Normalize multiple column definitions.
	 *
	 * @since 1.0.0
	 * @param array $columns Column definitions.
	 * @return array<int,array<string,mixed>>
	 */
	private static function columns( array $columns ): array {
		$normalized = array();
		foreach ( array_values( $columns ) as $index => $column ) {
			$normalized[] = self::column( $column, $index );
		}
		return $normalized;
	}

	/**
	 * Render a Bootstrap 5 DataTable.
	 *
	 * @since 1.0.0
	 * @param string $id       Table ID.
	 * @param array  $columns  Column definitions.
	 * @param array  $rows     Optional client-side rows.
	 * @param array  $options  DataTables options and helper options.
	 * @return string
	 */
	public static function table( string $id, array $columns, array $rows = array(), array $options = array() ): string {
		$id = sanitize_html_class( $id );
		if ( '' === $id ) {
			$id = 'wikipress-datatables-' . wp_unique_id();
		}

		$action = SanitizationHelper::key( (string) ( $options['action'] ?? $options['ajax_action'] ?? '' ) );
		$source = SanitizationHelper::key( (string) ( $options['source'] ?? '' ) );
		$is_server_side = ! empty( $options['serverSide'] ) || '' !== $source || is_callable( $options['handler'] ?? null );
		$normalized_columns = self::columns( $columns );
		if ( array_key_exists( 'childRows', $options ) ) {
			$child_rows = self::normalize_child_rows( $options['childRows'] );
			if ( null !== $child_rows ) {
				$options['childRows'] = $child_rows;
				$options['child_rows'] = $child_rows;
			} else {
				unset( $options['childRows'], $options['child_rows'] );
			}
		}
		if ( array_key_exists( 'rowGroup', $options ) ) {
			$row_group = self::normalize_row_group( $options['rowGroup'], $normalized_columns );
			if ( null !== $row_group ) {
				if ( isset( $row_group['orderFixed'] ) ) {
					$options['orderFixed'] = $row_group['orderFixed'];
					unset( $row_group['orderFixed'] );
				}
				$options['rowGroup'] = $row_group;
				$options['row_group'] = $row_group;
			} else {
				unset( $options['rowGroup'], $options['row_group'] );
			}
		}
		if ( $is_server_side && '' === $action ) {
			$action = 'wikipress_datatables_' . sanitize_key( $id );
		}
		if ( $is_server_side ) {
			$action = 'wikipress_datatables';
			$nonce_action = (string) ( $options['nonce_action'] ?? $action );
			$nonce_name = (string) ( $options['nonce_name'] ?? 'nonce' );
			$capability = (string) ( $options['capability'] ?? '' );
			$nonce = wp_create_nonce( $nonce_action );
			$server_config = $options['server_config'] ?? array();
			if ( empty( $server_config ) ) {
				$server_config = $options;
			}
			$server_config['nonce_action'] = $nonce_action;
			$server_config['nonce_name'] = $nonce_name;
			$server_config['capability'] = $capability;
			$server_config['table_id'] = $id;
			$server_config['columns'] = $columns;
			self::$table_configs[ $id ] = $server_config;
			$handler = $options['handler'] ?? null;

			self::register_ajax( $action, static function ( array $request ) use ( $server_config ): array {
				$table_id = sanitize_html_class( (string) ( $request['table_id'] ?? $server_config['table_id'] ?? '' ) );
				$stored_config = '' !== $table_id ? ( self::$table_configs[ $table_id ] ?? array() ) : array();
				$effective_config = array_merge( $server_config, $stored_config );

				$resolved_config = array(
					'source' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_source'] ?? $effective_config['source'] ?? '' ) ),
					'taxonomy' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_taxonomy'] ?? $effective_config['taxonomy'] ?? '' ) ),
					'post_type' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_post_type'] ?? $effective_config['post_type'] ?? '' ), 'post' ),
					'post_status' => isset( $request['wikipress_datatables_post_status'] ) && is_array( $request['wikipress_datatables_post_status'] )
						? array_values( array_filter( array_map( static function ( $status ): string {
							return SanitizationHelper::key( $status );
						}, $request['wikipress_datatables_post_status'] ) ) )
						: ( is_array( $effective_config['post_status'] ?? null )
							? array_values( array_filter( array_map( static function ( $status ): string {
								return SanitizationHelper::key( $status );
							}, $effective_config['post_status'] ) ) )
							: SanitizationHelper::key( (string) ( $request['wikipress_datatables_post_status'] ?? $effective_config['post_status'] ?? 'publish' ), 'publish' ) ),
					'hide_empty' => ( '1' === (string) ( $request['wikipress_datatables_hide_empty'] ?? '' ) ),
					'meta_search_keys' => isset( $request['wikipress_datatables_meta_search_keys'] ) && is_array( $request['wikipress_datatables_meta_search_keys'] )
						? array_values( $request['wikipress_datatables_meta_search_keys'] )
						: (array) ( $effective_config['meta_search_keys'] ?? array() ),
					'query_args' => isset( $request['wikipress_datatables_query_args'] ) && is_array( $request['wikipress_datatables_query_args'] )
						? $request['wikipress_datatables_query_args']
						: (array) ( $effective_config['query_args'] ?? array() ),
					'table' => SanitizationHelper::text( (string) ( $request['wikipress_datatables_table'] ?? $effective_config['table'] ?? '' ) ),
					'primary_key' => SanitizationHelper::key( (string) ( $request['wikipress_datatables_primary_key'] ?? $effective_config['primary_key'] ?? 'id' ), 'id' ),
					'joins' => isset( $request['wikipress_datatables_joins'] ) && is_array( $request['wikipress_datatables_joins'] )
						? array_values( $request['wikipress_datatables_joins'] )
						: (array) ( $effective_config['joins'] ?? array() ),
					'where' => isset( $request['wikipress_datatables_where'] ) && is_array( $request['wikipress_datatables_where'] )
						? array_values( $request['wikipress_datatables_where'] )
						: (array) ( $effective_config['where'] ?? array() ),
					'columns' => isset( $request['wikipress_datatables_columns'] ) && is_array( $request['wikipress_datatables_columns'] )
						? array_values( $request['wikipress_datatables_columns'] )
						: (array) ( $effective_config['columns'] ?? array() ),
					'child_rows' => isset( $request['wikipress_datatables_child_rows'] ) && is_array( $request['wikipress_datatables_child_rows'] )
						? $request['wikipress_datatables_child_rows']
						: (array) ( $effective_config['child_rows'] ?? array() ),
					'row_group' => isset( $request['wikipress_datatables_row_group'] ) && is_array( $request['wikipress_datatables_row_group'] )
						? $request['wikipress_datatables_row_group']
						: (array) ( $effective_config['row_group'] ?? array() ),
					'nonce_action' => (string) ( $request['wikipress_datatables_nonce_action'] ?? $effective_config['nonce_action'] ?? '' ),
					'nonce_name' => (string) ( $request['wikipress_datatables_nonce_name'] ?? $effective_config['nonce_name'] ?? 'nonce' ),
					'capability' => (string) ( $request['wikipress_datatables_capability'] ?? $effective_config['capability'] ?? '' ),
					'row_callback' => $effective_config['row_callback'] ?? null,
					'table_id' => $table_id,
				);
				return self::server_response( $resolved_config, $request );
			}, array(
				'nonce_action' => $nonce_action,
				'nonce_name' => $nonce_name,
				'nonce' => true,
				'capability' => $capability,
			) );

			$options['ajax'] = self::ajax(
				admin_url( 'admin-ajax.php?action=' . rawurlencode( $action ) ),
				array_merge(
					(array) ( $options['ajax']['data'] ?? array() ),
					array(
						$nonce_name => $nonce,
						'table_id' => $id,
						'wikipress_datatables_source' => $source,
						'wikipress_datatables_taxonomy' => (string) ( $options['taxonomy'] ?? '' ),
						'wikipress_datatables_post_type' => (string) ( $options['post_type'] ?? '' ),
						'wikipress_datatables_post_status' => is_array( $options['post_status'] ?? null )
							? array_values( $options['post_status'] )
							: (string) ( $options['post_status'] ?? '' ),
						'wikipress_datatables_hide_empty' => ! empty( $options['hide_empty'] ) ? '1' : '',
						'wikipress_datatables_meta_search_keys' => (array) ( $options['meta_search_keys'] ?? array() ),
						'wikipress_datatables_query_args' => (array) ( $options['query_args'] ?? array() ),
						'wikipress_datatables_table' => (string) ( $options['table'] ?? '' ),
						'wikipress_datatables_primary_key' => (string) ( $options['primary_key'] ?? 'id' ),
						'wikipress_datatables_joins' => (array) ( $options['joins'] ?? array() ),
						'wikipress_datatables_where' => (array) ( $options['where'] ?? array() ),
						'wikipress_datatables_columns' => $columns,
						'wikipress_datatables_child_rows' => (array) ( $options['child_rows'] ?? array() ),
						'wikipress_datatables_row_group' => (array) ( $options['row_group'] ?? array() ),
						'wikipress_datatables_nonce_action' => $nonce_action,
						'wikipress_datatables_nonce_name' => $nonce_name,
						'wikipress_datatables_capability' => $capability,
					)
				),
				(string) ( $options['ajax']['method'] ?? 'POST' ),
				(string) ( $options['ajax']['dataSrc'] ?? 'data' )
			);
			$options['serverSide'] = true;
		}

		$normalized_columns = self::columns( $columns );
		$js_options = self::options( $options );
		$js_options['columns'] = array();

		foreach ( $normalized_columns as $column ) {
			$js_column = array(
				'data'       => $column['data'],
				'name'       => $column['name'],
				'className'  => $column['className'],
				'searchable' => $column['searchable'],
				'orderable'  => $column['orderable'],
				'visible'    => $column['visible'],
			);
			if ( '' !== $column['width'] ) {
				$js_column['width'] = $column['width'];
			}
			if ( null !== $column['responsivePriority'] ) {
				$js_column['responsivePriority'] = $column['responsivePriority'];
			}
			if ( null !== $column['orderSequence'] ) {
				$js_column['orderSequence'] = $column['orderSequence'];
			}
			if ( '' !== $column['defaultContent'] ) {
				$js_column['defaultContent'] = $column['defaultContent'];
			}
			if ( null !== $column['columnControl'] ) {
				$js_column['columnControl'] = $column['columnControl'];
			}
			$js_options['columns'][] = $js_column;
		}

		if ( ! empty( $rows ) ) {
			$js_options['data'] = $rows;
		}

		$class = SanitizationHelper::text( (string) ( $options['class'] ?? 'table table-striped table-hover align-middle' ), 'table table-striped table-hover align-middle' );
		$caption = (string) ( $options['caption'] ?? '' );
		$show_footer = ! empty( $options['footer'] );
		$attributes = array();
		if ( ! empty( $options['attributes'] ) && is_array( $options['attributes'] ) ) {
			$attributes = $options['attributes'];
		}
		$attributes['id'] = $id;
		$attributes['class'] = self::merge_classes( $class, (string) ( $attributes['class'] ?? '' ) );
		$attributes['data-wikipress-datatable'] = 'true';
		$attributes['data-wikipress-datatable-options'] = wp_json_encode( $js_options );

		$html = '<table ' . self::attributes( $attributes ) . '>';
		if ( '' !== trim( $caption ) ) {
			$html .= '<caption>' . esc_html( $caption ) . '</caption>';
		}
		$html .= '<thead><tr>';
		foreach ( $normalized_columns as $column ) {
			$header_attributes = array(
				'data-field' => $column['field'],
				'class'      => $column['className'],
			);
			if ( ! $column['orderable'] ) {
				$header_attributes['data-dt-order'] = 'disable';
			}
			$header_content = esc_html( $column['title'] );
			if ( 'checkbox' === (string) $column['field'] ) {
				$header_attributes['aria-label'] = __( 'Select all rows', 'wikipress' );
				$header_attributes['style'] = 'width:42px';
				$header_content = '<input type="checkbox" class="form-check-input wikipress-select-all" aria-label="' . esc_attr__( 'Select all rows', 'wikipress' ) . '" />';
			}
			$html .= '<th ' . self::attributes( array_filter( $header_attributes ) ) . '>' . $header_content . '</th>';
		}
		$html .= '</tr></thead>';
		if ( $show_footer ) {
			$html .= '<tfoot><tr>';
			foreach ( $normalized_columns as $column ) {
				$html .= '<th>' . esc_html( $column['title'] ) . '</th>';
			}
			$html .= '</tr></tfoot>';
		}

		$html .= '<tbody>';
		if ( empty( $rows ) && empty( $js_options['ajax'] ) ) {
			$html .= '<tr><td colspan="' . count( $normalized_columns ) . '">' . esc_html__( 'No records available.', 'wikipress' ) . '</td></tr>';
		} elseif ( ! empty( $rows ) ) {
			// Client-side row data is supplied through the DataTables `data` option.
		}
		$html .= '</tbody></table>';

		return $html;
	}

	/**
	 * Build an Ajax data source configuration.
	 *
	 * @since 1.0.0
	 * @param string $url       Ajax URL.
	 * @param array  $data      Extra POST data.
	 * @param string $method    HTTP method.
	 * @param string $data_src  Ajax data source property.
	 * @return array<string,mixed>
	 */
	private static function ajax( string $url, array $data = array(), string $method = 'POST', string $data_src = 'data' ): array {
		return array(
			'url'       => esc_url_raw( $url ),
			'type'      => in_array( strtoupper( $method ), array( 'GET', 'POST' ), true ) ? strtoupper( $method ) : 'POST',
			'data'      => $data,
			'dataSrc'   => $data_src,
		);
	}

	/**
	 * Normalize child-row hierarchy options.
	 *
	 * @param mixed $child_rows Child-row option.
	 * @return array<string,mixed>|null
	 */
	private static function normalize_child_rows( $child_rows ): ?array {
		if ( null === $child_rows || false === $child_rows ) {
			return null;
		}
		if ( true === $child_rows ) {
			return array(
				'parentField' => 'parent',
				'childrenField' => 'children',
				'expanded' => false,
			);
		}
		if ( ! is_array( $child_rows ) ) {
			return null;
		}

		return array(
			'parentField' => SanitizationHelper::text( (string) ( $child_rows['parentField'] ?? 'parent' ), 'parent' ),
			'childrenField' => SanitizationHelper::text( (string) ( $child_rows['childrenField'] ?? 'children' ), 'children' ),
			'expanded' => ! empty( $child_rows['expanded'] ),
		);
	}

	/**
	 * Normalize a RowGroup option for object-based Ajax data.
	 *
	 * @param mixed $row_group RowGroup option.
	 * @param array $columns   Normalized table columns.
	 * @return array<string,mixed>|null
	 */
	private static function normalize_row_group( $row_group, array $columns ): ?array {
		if ( null === $row_group || false === $row_group ) {
			return null;
		}

		if ( true === $row_group ) {
			return array( 'dataSrc' => 0 );
		}

		if ( is_string( $row_group ) || is_int( $row_group ) ) {
			$row_group = array( 'dataSrc' => $row_group );
		} elseif ( is_array( $row_group ) && array_keys( $row_group ) === range( 0, count( $row_group ) - 1 ) ) {
			$row_group = array( 'dataSrc' => array_values( $row_group ) );
		} elseif ( ! is_array( $row_group ) ) {
			return null;
		}

		if ( ! array_key_exists( 'dataSrc', $row_group ) ) {
			$row_group['dataSrc'] = 0;
		}

		$data_src = $row_group['dataSrc'];
		if ( is_array( $data_src ) ) {
			$normalized_sources = array();
			foreach ( $data_src as $source ) {
				if ( is_int( $source ) ) {
					$normalized_sources[] = $source;
				} elseif ( is_string( $source ) && '' !== trim( $source ) ) {
					$normalized_sources[] = SanitizationHelper::text( $source );
				}
			}
			$row_group['dataSrc'] = array_values( $normalized_sources );
		} elseif ( is_string( $data_src ) ) {
			$row_group['dataSrc'] = SanitizationHelper::text( $data_src );
		} elseif ( ! is_int( $data_src ) ) {
			$row_group['dataSrc'] = 0;
		}

		if ( isset( $row_group['serverField'] ) && is_string( $row_group['serverField'] ) ) {
			$row_group['serverField'] = SanitizationHelper::key( $row_group['serverField'] );
		}

		if ( ! array_key_exists( 'orderFixed', $row_group ) && isset( $row_group['dataSrc'] ) ) {
			$order_fixed = array();
			$sources = is_array( $row_group['dataSrc'] ) ? $row_group['dataSrc'] : array( $row_group['dataSrc'] );
			foreach ( $sources as $source ) {
				$index = self::row_group_column_index( $source, $columns );
				if ( null !== $index ) {
					$order_fixed[] = array( $index, 'asc' );
				}
			}
			if ( ! empty( $order_fixed ) ) {
				$row_group['orderFixed'] = $order_fixed;
			}
		}

		return $row_group;
	}

	/**
	 * Resolve a RowGroup data source to a table column index.
	 *
	 * @param string|int $source  RowGroup data source.
	 * @param array      $columns Normalized table columns.
	 * @return int|null
	 */
	private static function row_group_column_index( $source, array $columns ): ?int {
		if ( is_int( $source ) ) {
			return isset( $columns[ $source ] ) ? $source : null;
		}

		foreach ( array_values( $columns ) as $index => $column ) {
			if (
				$source === (string) $column['field']
				|| $source === (string) $column['data']
				|| $source === (string) $column['name']
			) {
				return $index;
			}
		}

		return null;
	}

	/**
	 * Merge DataTables option values into the helper default set.
	 *
	 * @since 1.0.0
	 * @param array $options DataTables options.
	 * @return array<string,mixed>
	 */
	private static function options( array $options = array() ): array {
		$checkbox_selection = ! empty( $options['checkboxSelection'] );
		$helper_keys = array(
			'class',
			'caption',
			'footer',
			'attributes',
			'columns',
			'rows',
			'server',
			'server_config',
			'handler',
			'action',
			'ajax_action',
			'nonce',
			'nonce_action',
			'nonce_name',
			'capability',
			'checkboxSelection',
			'source',
			'taxonomy',
			'post_type',
			'post_status',
			'hide_empty',
			'meta_search_keys',
			'query_args',
			'table',
			'primary_key',
			'joins',
			'where',
			'row_callback',
			'child_rows',
			'row_group',
		);
		$js_options = array();
		foreach ( $options as $key => $value ) {
			if ( in_array( $key, $helper_keys, true ) ) {
				continue;
			}
			$js_options[ $key ] = $value;
		}

		$defaults = array(
			'paging'     => true,
			'searching'  => true,
			'ordering'   => true,
			'info'       => true,
			'processing' => true,
			'responsive' => true,
			'autoWidth'  => false,
		);

		$js_options = array_merge( $defaults, $js_options );
		if ( $checkbox_selection ) {
			$js_options['select'] = array(
				'style' => 'multi',
				'selector' => 'td:first-child',
			);
		}

		return $js_options;
	}

	/**
	 * Create a WordPress-compatible Ajax endpoint registration.
	 *
	 * @since 1.0.0
	 * @param string   $action      Admin Ajax action name.
	 * @param callable $handler     Handler callback.
	 * @param array    $permissions Permissions configuration.
	 * @return void
	 */
	private static function register_ajax( string $action, callable $handler, array $permissions = array() ): void {
		$action = SanitizationHelper::key( $action );
		if ( '' === $action ) {
			return;
		}
		if ( isset( self::$registered_actions[ $action ] ) ) {
			return;
		}

		$callback = static function () use ( $action, $handler, $permissions ): void {
			if ( 'wikipress_datatables' === $action ) {
				$nonce_action = (string) ( $_REQUEST['wikipress_datatables_nonce_action'] ?? 'wikipress_datatables' );
				$nonce_name = (string) ( $_REQUEST['wikipress_datatables_nonce_name'] ?? 'nonce' );
				$capability = (string) ( $_REQUEST['wikipress_datatables_capability'] ?? '' );
			} else {
				$nonce_action = (string) ( $permissions['nonce_action'] ?? 'wikipress_datatables' );
				$nonce_name = (string) ( $permissions['nonce_name'] ?? 'nonce' );
				$capability = (string) ( $permissions['capability'] ?? '' );
			}

			if ( ! empty( $permissions['nonce'] ) && 'wikipress_datatables' !== $action && ! check_ajax_referer( $nonce_action, $nonce_name, false ) ) {
				wp_send_json_error( array( 'message' => __( 'Security validation failed.', 'wikipress' ) ), 403 );
			}
			if ( '' !== $nonce_action && 'wikipress_datatables' === $action ) {
				$nonce = (string) ( $_REQUEST[ $nonce_name ] ?? '' );
				if ( '' === $nonce || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
					wp_send_json_error( array( 'message' => __( 'Security validation failed.', 'wikipress' ) ), 403 );
				}
			}
			if ( '' !== $capability && ! current_user_can( $capability ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not authorized.', 'wikipress' ) ), 403 );
			}

			$result = call_user_func( $handler, $_REQUEST );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
			}
			if ( is_array( $result ) ) {
				wp_send_json( $result );
			}

			wp_send_json( array( 'error' => __( 'Invalid DataTables response.', 'wikipress' ) ), 500 );
		};

		add_action( 'wp_ajax_' . $action, $callback );
		if ( ! empty( $permissions['allow_nopriv'] ) ) {
			add_action( 'wp_ajax_nopriv_' . $action, $callback );
		}
		self::$registered_actions[ $action ] = true;
	}

	/**
	 * Build a read-only server-side processing response.
	 *
	 * @since 1.0.0
	 * @param array $config  Table configuration.
	 * @param array $request DataTables request.
	 * @return array<string,mixed>
	 */
	private static function server_response( array $config, array $request = array() ): array {
		$request = ! empty( $request ) ? $request : $_REQUEST;
		if ( isset( $request['length'] ) ) {
			$request['length'] = min( 1000, max( 1, absint( $request['length'] ) ) );
		}
		if ( isset( $request['draw'] ) ) {
			$request['draw'] = absint( $request['draw'] );
		}
		$nonce_action = (string) ( $config['nonce_action'] ?? '' );
		$nonce_name = (string) ( $config['nonce_name'] ?? 'nonce' );
		if ( '' !== $nonce_action ) {
			$nonce = (string) ( $request[ $nonce_name ] ?? '' );
			if ( '' === $nonce || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
				return array(
					'draw' => isset( $request['draw'] ) ? absint( $request['draw'] ) : 0,
					'recordsTotal' => 0,
					'recordsFiltered' => 0,
					'data' => array(),
					'error' => __( 'Security validation failed.', 'wikipress' ),
				);
			}
		}

		$capability = (string) ( $config['capability'] ?? '' );
		if ( '' !== $capability && ! current_user_can( $capability ) ) {
			return array(
				'draw' => isset( $request['draw'] ) ? absint( $request['draw'] ) : 0,
				'recordsTotal' => 0,
				'recordsFiltered' => 0,
				'data' => array(),
				'error' => __( 'You are not authorized.', 'wikipress' ),
			);
		}

		$source = SanitizationHelper::key( (string) ( $config['source'] ?? '' ) );
		if ( in_array( $source, array( 'post', 'posts', 'post_type' ), true ) ) {
			return self::wp_posts_response( $config, $request );
		}
		if ( in_array( $source, array( 'taxonomy', 'taxonomies', 'term', 'terms' ), true ) ) {
			return self::wp_terms_response( $config, $request );
		}

		$table = trim( (string) ( $config['table'] ?? '' ) );
		if ( '' === $table || ! preg_match( '/^[A-Za-z_][A-Za-z0-9_$]*(?:\.[A-Za-z_][A-Za-z0-9_$]*)?(?:\s+as\s+[A-Za-z_][A-Za-z0-9_$]*)?$/i', $table ) ) {
			return array(
				'draw' => isset( $request['draw'] ) ? absint( $request['draw'] ) : 0,
				'recordsTotal' => 0,
				'recordsFiltered' => 0,
				'data' => array(),
				'error' => __( 'A database table is required.', 'wikipress' ),
			);
		}

		try {
			$db = self::database( $config );
			$pkey = $config['primary_key'] ?? 'id';
			$table_instance = DataTable::inst( $db, $table, $pkey );

			$columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? self::columns( $config['columns'] ) : array();
			$data_columns = array();
			foreach ( $columns as $column ) {
				$db_field = (string) ( $column['field'] ?? '' );
				if ( '' === $db_field ) {
					continue;
				}
				$data_column = $column['name'] !== $column['field']
					? Column::inst( $db_field, $column['name'] )
					: Column::inst( $db_field );
				if ( isset( $config['column_formatters'][ $column['field'] ] ) && is_callable( $config['column_formatters'][ $column['field'] ] ) ) {
					$data_column->getFormatter( $config['column_formatters'][ $column['field'] ] );
				} elseif ( isset( $column['formatter'] ) && is_callable( $column['formatter'] ) ) {
					$data_column->getFormatter( $column['formatter'] );
				}
				$data_columns[] = $data_column;
			}
			if ( ! empty( $data_columns ) ) {
				$table_instance->columns( ...$data_columns );
			}

			foreach ( (array) ( $config['joins'] ?? array() ) as $join ) {
				$join_table = trim( (string) ( $join['table'] ?? '' ) );
				if ( '' === $join_table || ! preg_match( '/^[A-Za-z_][A-Za-z0-9_$]*(?:\.[A-Za-z_][A-Za-z0-9_$]*)?(?:\s+as\s+[A-Za-z_][A-Za-Z0-9_$]*)?$/i', $join_table ) ) {
					continue;
				}
				if ( ! empty( $join['field1'] ) && ! empty( $join['field2'] ) ) {
					$field1 = (string) $join['field1'];
					$field2 = (string) $join['field2'];
					$operator = (string) ( $join['operator'] ?? '=' );
					if (
						! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/i', $field1 )
						|| ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/i', $field2 )
						|| ! in_array( $operator, array( '=', '!=', '<', '<=', '>', '>=' ), true )
					) {
						continue;
					}
					$table_instance->leftJoin(
						$join_table,
						$field1,
						$operator,
						$field2
					);
				}
			}

			foreach ( (array) ( $config['where'] ?? array() ) as $where ) {
				if ( is_array( $where ) && isset( $where['field'] ) ) {
					$field = (string) $where['field'];
					$operator = (string) ( $where['operator'] ?? '=' );
					if (
						! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/i', $field )
						|| ! in_array( $operator, array( '=', '!=', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE' ), true )
					) {
						continue;
					}
					$table_instance->where(
						$field,
						$where['value'] ?? null,
						$operator
					);
				}
			}
			if ( isset( $config['where_callback'] ) && is_callable( $config['where_callback'] ) ) {
				call_user_func( $config['where_callback'], $table_instance, $request );
			}

			$data = $table_instance->process( $request )->data();
			$data['draw'] = isset( $request['draw'] ) ? absint( $request['draw'] ) : 0;
			return is_array( $data ) ? $data : array(
				'draw' => isset( $request['draw'] ) ? absint( $request['draw'] ) : 0,
				'recordsTotal' => 0,
				'recordsFiltered' => 0,
				'data' => array(),
			);
		} catch ( \Throwable $error ) {
			return array(
				'draw' => isset( $request['draw'] ) ? absint( $request['draw'] ) : 0,
				'recordsTotal' => 0,
				'recordsFiltered' => 0,
				'data' => array(),
				'error' => defined( 'WP_DEBUG' ) && WP_DEBUG ? $error->getMessage() : __( 'Unable to process table data.', 'wikipress' ),
			);
		}
	}

	/**
	 * Build a WordPress post or custom post type server-side response.
	 *
	 * @since 1.0.0
	 * @param array $config  Source configuration.
	 * @param array $request DataTables request.
	 * @return array<string,mixed>
	 */
	private static function wp_posts_response( array $config, array $request = array() ): array {
		$post_type = SanitizationHelper::key( (string) ( $config['post_type'] ?? 'post' ), 'post' );
		if ( ! post_type_exists( $post_type ) ) {
			return self::wp_empty_response( $request, __( 'The requested post type does not exist.', 'wikipress' ) );
		}

		$columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? self::columns( $config['columns'] ) : array();
		$context = self::wp_request_context( $request, $columns );
		$search = $context['search'];
		$query_args = isset( $config['query_args'] ) && is_array( $config['query_args'] ) ? $config['query_args'] : array();
		$query_args['post_type'] = $post_type;
		$query_args['post_status'] = $config['post_status'] ?? ( $query_args['post_status'] ?? 'publish' );
		$query_args['posts_per_page'] = $context['length'];
		$query_args['paged'] = max( 1, (int) floor( $context['start'] / $context['length'] ) + 1 );
		$query_args['no_found_rows'] = false;

		if ( '' !== $search ) {
			$meta_ids = self::wp_meta_search_ids( 'post', $config, $search );
			$core_ids = array();
			$core_query = new \WP_Query( array_merge(
				$query_args,
				array(
					'posts_per_page' => -1,
					'paged' => 1,
					'fields' => 'ids',
					's' => $search,
				)
			) );
			if ( ! is_wp_error( $core_query ) ) {
				$core_ids = array_map( 'absint', (array) $core_query->posts );
			}
			$search_ids = array_values( array_unique( array_merge( $core_ids, $meta_ids ) ) );
			if ( empty( $search_ids ) ) {
				$search_ids = array( 0 );
			}
			$query_args['post__in'] = $search_ids;
			unset( $query_args['s'] );
		}

		if ( '' !== $context['orderby'] ) {
			$order_column = $context['order_column'];
			$meta_key = is_array( $order_column ) ? (string) ( $order_column['meta_key'] ?? '' ) : '';
			if ( '' !== $meta_key ) {
				$query_args['orderby'] = in_array( strtoupper( $order_column['meta_type'] ?? 'CHAR' ), array( 'NUMERIC', 'INTEGER', 'DECIMAL', 'DATE', 'DATETIME', 'TIME' ), true )
					? 'meta_value_num'
					: 'meta_value';
				$query_args['meta_key'] = $meta_key;
				$query_args['meta_type'] = strtoupper( $order_column['meta_type'] ?? 'CHAR' );
			} else {
				$query_args['orderby'] = $context['orderby'];
			}
			$query_args['order'] = $context['order'];
		}

		$row_group = isset( $config['row_group'] ) && is_array( $config['row_group'] ) ? $config['row_group'] : array();
		$server_field = SanitizationHelper::key( (string) ( $row_group['serverField'] ?? '' ) );
		if ( '' !== $server_field ) {
			$post_order_fields = array(
				'ID' => 'ID',
				'post_title' => 'title',
				'post_name' => 'name',
				'post_status' => 'post_status',
				'post_date' => 'date',
				'post_modified' => 'modified',
				'post_author' => 'author',
				'post_type' => 'type',
				'post_excerpt' => 'post_excerpt',
				'menu_order' => 'menu_order',
			);
			if ( isset( $post_order_fields[ $server_field ] ) ) {
				$query_args['orderby'] = $post_order_fields[ $server_field ];
				$query_args['order'] = 'ASC';
				unset( $query_args['meta_key'], $query_args['meta_type'] );
			}
		}

		$query = new \WP_Query( $query_args );
		$data = array();
		foreach ( (array) $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$row = array();
			foreach ( $columns as $column ) {
				$field = (string) $column['field'];
				$key = (string) $column['data'];
				$row[ $key ] = self::wp_post_field_value( $post, $field, $column['meta_key'] );
			}
		$row = apply_filters( 'wikipress_datatables_post_row', $row, $post, $request, $config );
		$dynamic_filters = array(
			'wp_wiki' => 'wikipress_datatables_wiki_post_row',
			'wp_wiki_page' => 'wikipress_datatables_wiki_page_post_row',
		);
		$dynamic_filter = $dynamic_filters[ $post->post_type ] ?? '';
		if ( '' !== $dynamic_filter ) {
			$row = apply_filters( $dynamic_filter, $row, $post, $request, $config );
		}
		if ( isset( $config['row_callback'] ) && is_callable( $config['row_callback'] ) ) {
			$row = call_user_func( $config['row_callback'], $row, $post, $request, $config );
		}
			$data[] = $row;
		}

		$count_args = $query_args;
		unset( $count_args['posts_per_page'], $count_args['paged'], $count_args['orderby'], $count_args['order'], $count_args['meta_key'], $count_args['meta_type'] );
		$count_args['posts_per_page'] = -1;
		$count_args['fields'] = 'ids';
		$count_total = new \WP_Query( $count_args );
		$records_filtered = isset( $count_total->found_posts ) ? absint( $count_total->found_posts ) : count( (array) $count_total->posts );

		$total_args = $query_args;
		unset( $total_args['posts_per_page'], $total_args['paged'], $total_args['post__in'], $total_args['orderby'], $total_args['order'], $total_args['meta_key'], $total_args['meta_type'], $total_args['s'] );
		$total_args['posts_per_page'] = -1;
		$total_args['fields'] = 'ids';
		$total_query = new \WP_Query( $total_args );
		$records_total = isset( $total_query->found_posts ) ? absint( $total_query->found_posts ) : count( (array) $total_query->posts );

		return array(
			'draw' => absint( $request['draw'] ?? 0 ),
			'recordsTotal' => $records_total,
			'recordsFiltered' => $records_filtered,
			'data' => $data,
		);
	}

	/**
	 * Build a WordPress taxonomy term server-side response.
	 *
	 * @since 1.0.0
	 * @param array $config  Source configuration.
	 * @param array $request DataTables request.
	 * @return array<string,mixed>
	 */
	private static function wp_terms_response( array $config, array $request = array() ): array {
		$taxonomy = SanitizationHelper::key( (string) ( $config['taxonomy'] ?? '' ) );
		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return self::wp_empty_response( $request, __( 'The requested taxonomy does not exist.', 'wikipress' ) );
		}

		$columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? self::columns( $config['columns'] ) : array();
		$context = self::wp_request_context( $request, $columns );
		$args = isset( $config['query_args'] ) && is_array( $config['query_args'] ) ? $config['query_args'] : array();
		$args['taxonomy'] = $taxonomy;
		$args['hide_empty'] = $config['hide_empty'] ?? ( $args['hide_empty'] ?? false );
		$hierarchical = ! empty( $args['hierarchical'] );
		unset( $args['hierarchical'] );
		if ( $hierarchical ) {
			unset( $args['number'], $args['offset'] );
			$args['number'] = 0;
		} else {
			$args['number'] = $context['length'];
			$args['offset'] = $context['start'];
		}
		$args['fields'] = 'all';

		if ( '' !== $context['search'] ) {
			$args['search'] = $context['search'];
			$meta_ids = self::wp_meta_search_ids( 'term', $config, $context['search'] );
			$core_args = $args;
			unset( $core_args['number'], $core_args['offset'], $core_args['fields'], $core_args['include'] );
			$core_args['fields'] = 'ids';
			$core_args['number'] = 0;
			$core_ids = get_terms( $core_args );
			if ( is_wp_error( $core_ids ) ) {
				$core_ids = array();
			}
			$search_ids = array_values( array_unique( array_merge(
				is_array( $core_ids ) ? array_map( 'absint', $core_ids ) : array(),
				$meta_ids
			) ) );
			if ( ! empty( $meta_ids ) ) {
				unset( $args['search'] );
				$args['include'] = $search_ids;
			} elseif ( ! empty( $core_ids ) ) {
				unset( $args['search'] );
				$args['include'] = $search_ids;
			}
		}

		if ( '' !== $context['orderby'] ) {
			$order_column = $context['order_column'];
			$meta_key = is_array( $order_column ) ? (string) ( $order_column['meta_key'] ?? '' ) : '';
			if ( '' !== $meta_key ) {
				$args['orderby'] = in_array( strtoupper( $order_column['meta_type'] ?? 'CHAR' ), array( 'NUMERIC', 'INTEGER', 'DECIMAL', 'DATE', 'DATETIME', 'TIME' ), true )
					? 'meta_value_num'
					: 'meta_value';
				$args['meta_key'] = $meta_key;
			} else {
				$args['orderby'] = $context['orderby'];
			}
			$args['order'] = $context['order'];
		}

		$row_group = isset( $config['row_group'] ) && is_array( $config['row_group'] ) ? $config['row_group'] : array();
		$server_field = SanitizationHelper::key( (string) ( $row_group['serverField'] ?? '' ) );
		$term_order_fields = array(
			'term_id',
			'name',
			'slug',
			'term_group',
			'term_taxonomy_id',
			'taxonomy',
			'description',
			'parent',
			'count',
		);
		if ( '' !== $server_field && in_array( $server_field, $term_order_fields, true ) ) {
			$args['orderby'] = $server_field;
			$args['order'] = 'ASC';
			unset( $args['meta_key'] );
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return self::wp_empty_response( $request, $terms->get_error_message() );
		}
		$child_rows = isset( $config['child_rows'] ) && is_array( $config['child_rows'] ) ? $config['child_rows'] : array();
		$all_terms = array();
		if ( ! empty( $child_rows ) ) {
			$all_args = $args;
			unset( $all_args['number'], $all_args['offset'], $all_args['search'], $all_args['include'], $all_args['orderby'], $all_args['order'], $all_args['meta_key'], $all_args['fields'] );
			$all_args['number'] = 0;
			$all_args['fields'] = 'all';
			$all_terms = get_terms( $all_args );
			if ( ! is_wp_error( $all_terms ) ) {
				$terms = self::wp_root_terms_for_child_rows( (array) $all_terms );
				$terms = array_slice( (array) $terms, $context['start'], $context['length'] > 0 ? $context['length'] : null );
			}
		} elseif ( $hierarchical ) {
			$terms = self::wp_flatten_terms_hierarchical( (array) $terms );
			$terms = array_slice( (array) $terms, $context['start'], $context['length'] > 0 ? $context['length'] : null );
		}

		$data = array();
		$parent_names = array();
		foreach ( (array) $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$row = array();
			foreach ( $columns as $column ) {
				$field = (string) $column['field'];
				$key = (string) $column['data'];
				$row[ $key ] = self::wp_term_field_value( $term, $field, $column['meta_key'] );
			}
			$parent_term = $term->parent > 0 ? get_term( absint( $term->parent ), $taxonomy ) : null;
			$row['parent_term_id'] = absint( $term->parent );
			$row['parent_name'] = $parent_term instanceof \WP_Term ? $parent_term->name : __( 'Top level', 'wikipress' );
			$row['depth'] = absint( self::wp_term_depth( $term, $taxonomy ) );
			if ( ! empty( $child_rows ) ) {
				$children_field = SanitizationHelper::text( (string) ( $child_rows['childrenField'] ?? 'children' ), 'children' );
				$row[ $children_field ] = self::wp_term_child_rows( $term, $all_terms, $columns, $request, $config );
				$row['control'] = ! empty( $row[ $children_field ] )
					? '<button type="button" class="btn btn-sm btn-outline-secondary border-0 wikipress-child-row-control" data-wikipress-child-control="true" aria-label="' . esc_attr( sprintf( __( 'Show children for %s', 'wikipress' ), $term->name ) ) . '" aria-expanded="false"><span aria-hidden="true">+</span></button>'
					: '';
			}
			$parent_names[ $term->term_id ] = $row['parent_name'];
			$row = apply_filters( 'wikipress_datatables_taxonomy_row', $row, $term, $request, $config );
			if ( isset( $config['row_callback'] ) && is_callable( $config['row_callback'] ) ) {
				$row = call_user_func( $config['row_callback'], $row, $term, $request, $config );
			}
			$data[] = $row;
		}

		$total_args = $args;
		unset( $total_args['number'], $total_args['offset'], $total_args['search'], $total_args['include'], $total_args['orderby'], $total_args['order'], $total_args['meta_key'], $total_args['fields'] );
		$total_args['hide_empty'] = $config['hide_empty'] ?? ( $total_args['hide_empty'] ?? false );
		$all_total = get_terms( array_merge( $total_args, array( 'fields' => 'ids', 'hide_empty' => false ) ) );
		$records_total = is_array( $all_total ) ? count( $all_total ) : 0;
		if ( ! empty( $child_rows ) && is_array( $all_terms ) ) {
			$records_total = count( self::wp_root_terms_for_child_rows( $all_terms ) );
		}

		$filtered_args = $args;
		unset( $filtered_args['number'], $filtered_args['offset'], $filtered_args['orderby'], $filtered_args['order'], $filtered_args['meta_key'], $filtered_args['fields'] );
		$all_filtered = get_terms( array_merge( $filtered_args, array( 'fields' => 'ids' ) ) );
		$records_filtered = is_array( $all_filtered ) ? count( $all_filtered ) : 0;
		if ( ! empty( $child_rows ) ) {
			$records_filtered = $records_total;
		}

		return array(
			'draw' => absint( $request['draw'] ?? 0 ),
			'recordsTotal' => $records_total,
			'recordsFiltered' => $records_filtered,
			'data' => $data,
		);
	}

	/**
	 * Parse DataTables request values into bounded WordPress query values.
	 *
	 * @since 1.0.0
	 * @param array $request DataTables request.
	 * @param array $columns Normalized columns.
	 * @return array<string,mixed>
	 */
	private static function wp_request_context( array $request, array $columns ): array {
		$start = isset( $request['start'] ) ? max( 0, absint( $request['start'] ) ) : 0;
		$length = isset( $request['length'] ) ? min( 1000, max( 1, absint( $request['length'] ) ) ) : 25;
		$search = isset( $request['search']['value'] ) ? SanitizationHelper::text( $request['search']['value'] ) : '';
		$orderby = '';
		$order_column = null;
		$order = 'DESC';

		if ( ! empty( $request['order'] ) && is_array( $request['order'] ) ) {
			$first = $request['order'][0];
			$index = isset( $first['column'] ) ? absint( $first['column'] ) : 0;
			if ( isset( $columns[ $index ] ) ) {
				$order_column = $columns[ $index ];
				$field = (string) $order_column['field'];
				$allowed_post_fields = array( 'ID', 'post_title', 'post_name', 'post_status', 'post_date', 'post_modified', 'post_author', 'post_type', 'post_excerpt', 'menu_order' );
				$allowed_term_fields = array( 'term_id', 'name', 'slug', 'term_group', 'term_taxonomy_id', 'taxonomy', 'description', 'parent', 'count' );
				$field_map = array_merge( $allowed_post_fields, $allowed_term_fields );
				if ( '' !== (string) $order_column['meta_key'] ) {
					$orderby = 'meta';
				} elseif ( in_array( $field, $field_map, true ) ) {
					$field_map_post = array(
						'ID' => 'ID',
						'post_title' => 'title',
						'post_name' => 'name',
						'post_status' => 'post_status',
						'post_date' => 'date',
						'post_modified' => 'modified',
						'post_author' => 'author',
						'post_type' => 'type',
						'post_excerpt' => 'post_excerpt',
						'menu_order' => 'menu_order',
						'term_id' => 'term_id',
						'name' => 'name',
						'slug' => 'slug',
						'term_group' => 'term_group',
						'term_taxonomy_id' => 'term_taxonomy_id',
						'taxonomy' => 'taxonomy',
						'description' => 'description',
						'parent' => 'parent',
						'count' => 'count',
					);
					$orderby = $field_map_post[ $field ] ?? '';
				}
				$order = strtoupper( (string) ( $first['dir'] ?? 'asc' ) ) === 'DESC' ? 'DESC' : 'ASC';
			}
		}

		return array(
			'start' => $start,
			'length' => $length,
			'search' => $search,
			'orderby' => $orderby,
			'order_column' => $order_column,
			'order' => $order,
		);
	}

	/**
	 * Resolve a post core, taxonomy, or post-meta column value.
	 *
	 * @since 1.0.0
	 * @param \WP_Post $post     Post object.
	 * @param string   $field    Column field.
	 * @param string   $meta_key Meta key.
	 * @return mixed
	 */
	private static function wp_post_field_value( \WP_Post $post, string $field, string $meta_key = '' ) {
		if ( '' !== $meta_key ) {
			return self::wp_normalize_meta_value( get_post_meta( $post->ID, $meta_key, true ) );
		}
		if ( 0 === strpos( $field, 'taxonomy:' ) ) {
			$taxonomy = SanitizationHelper::key( substr( $field, 9 ) );
			$terms = $taxonomy ? get_the_terms( $post->ID, $taxonomy ) : false;
			return ! is_wp_error( $terms ) && is_array( $terms )
				? array_values( wp_list_pluck( $terms, 'name' ) )
				: array();
		}
		if ( taxonomy_exists( $field ) ) {
			$terms = get_the_terms( $post->ID, $field );
			return ! is_wp_error( $terms ) && is_array( $terms )
				? array_values( wp_list_pluck( $terms, 'name' ) )
				: array();
		}

		$core_fields = array(
			'ID' => $post->ID,
			'post_title' => $post->post_title,
			'post_name' => $post->post_name,
			'post_status' => $post->post_status,
			'post_date' => $post->post_date,
			'post_modified' => $post->post_modified,
			'post_author' => absint( $post->post_author ),
			'post_type' => $post->post_type,
			'post_excerpt' => $post->post_excerpt,
			'menu_order' => absint( $post->menu_order ),
			'permalink' => get_permalink( $post ),
		);
		return $core_fields[ $field ] ?? '';
	}

	/**
	 * Resolve a term core or term-meta column value.
	 *
	 * @since 1.0.0
	 * @param \WP_Term $term     Term object.
	 * @param string   $field    Column field.
	 * @param string   $meta_key Meta key.
	 * @return mixed
	 */
	private static function wp_term_field_value( \WP_Term $term, string $field, string $meta_key = '' ) {
		if ( '' !== $meta_key ) {
			return self::wp_normalize_meta_value( get_term_meta( $term->term_id, $meta_key, true ) );
		}
		$core_fields = array(
			'term_id' => absint( $term->term_id ),
			'name' => $term->name,
			'slug' => $term->slug,
			'term_group' => absint( $term->term_group ),
			'term_taxonomy_id' => absint( $term->term_taxonomy_id ),
			'taxonomy' => $term->taxonomy,
			'description' => $term->description,
			'parent' => absint( $term->parent ),
			'count' => absint( $term->count ),
			'permalink' => get_term_link( $term ),
		);
		return $core_fields[ $field ] ?? '';
	}

	/**
	 * Return top-level terms for parent child-row records.
	 *
	 * @param array<int,\WP_Term> $terms Terms.
	 * @return array<int,\WP_Term>
	 */
	private static function wp_root_terms_for_child_rows( array $terms ): array {
		$roots = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term && 0 === absint( $term->parent ) ) {
				$roots[] = $term;
			}
		}
		return $roots;
	}

	/**
	 * Build child-row data for a taxonomy term.
	 *
	 * @param \WP_Term $parent_term Parent term.
	 * @param array<int,\WP_Term> $terms All terms.
	 * @param array<int,array<string,mixed>> $columns Table columns.
	 * @param array<string,mixed> $request Ajax request.
	 * @param array<string,mixed> $config Table config.
	 * @return array<int,array<string,mixed>>
	 */
	private static function wp_term_child_rows( \WP_Term $parent_term, array $terms, array $columns, array $request, array $config ): array {
		$children_field = SanitizationHelper::text( (string) ( $config['child_rows']['childrenField'] ?? 'children' ), 'children' );
		$children = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term || absint( $term->parent ) !== absint( $parent_term->term_id ) ) {
				continue;
			}

			$row = array();
			foreach ( $columns as $column ) {
				$field = (string) $column['field'];
				$key = (string) $column['data'];
				$row[ $key ] = self::wp_term_field_value( $term, $field, $column['meta_key'] );
			}
			$row['parent_term_id'] = absint( $term->parent );
			$row['parent_name'] = $parent_term->name;
			$row['depth'] = absint( self::wp_term_depth( $term, $term->taxonomy ) );
			$row[ $children_field ] = self::wp_term_child_rows( $term, $terms, $columns, $request, $config );
			$row['control'] = ! empty( $row[ $children_field ] )
				? '<button type="button" class="btn btn-sm btn-outline-secondary border-0 wikipress-child-row-control" data-wikipress-child-control="true" aria-label="' . esc_attr( sprintf( __( 'Show children for %s', 'wikipress' ), $term->name ) ) . '" aria-expanded="false"><span aria-hidden="true">+</span></button>'
				: '';

			$row = apply_filters( 'wikipress_datatables_taxonomy_row', $row, $term, $request, $config );
			if ( isset( $config['row_callback'] ) && is_callable( $config['row_callback'] ) ) {
				$row = call_user_func( $config['row_callback'], $row, $term, $request, $config );
			}
			$children[] = $row;
		}
		return $children;
	}

	/**
	 * Flatten terms into parent-first hierarchical order.
	 *
	 * @param array<int,\WP_Term> $terms Terms to flatten.
	 * @return array<int,\WP_Term>
	 */
	private static function wp_flatten_terms_hierarchical( array $terms ): array {
		$by_id = array();
		$children = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$term_id = absint( $term->term_id );
			$by_id[ $term_id ] = $term;
			$parent_id = absint( $term->parent );
			$children[ $parent_id ][] = $term;
		}

		$visited = array();
		$flatten = static function ( int $parent_id ) use ( &$flatten, &$children, &$visited, &$by_id ): array {
			$ordered = array();
			foreach ( $children[ $parent_id ] ?? array() as $term ) {
				$term_id = absint( $term->term_id );
				if ( isset( $visited[ $term_id ] ) ) {
					continue;
				}
				$visited[ $term_id ] = true;
				$ordered[] = $term;
				$ordered = array_merge( $ordered, $flatten( $term_id ) );
			}
			return $ordered;
		};

		$flattened = $flatten( 0 );
		foreach ( $by_id as $term_id => $term ) {
			if ( ! isset( $visited[ $term_id ] ) ) {
				$flattened[] = $term;
			}
		}
		return $flattened;
	}

	/**
	 * Resolve a taxonomy term depth.
	 *
	 * @param \WP_Term $term     Term object.
	 * @param string   $taxonomy Taxonomy name.
	 * @return int
	 */
	private static function wp_term_depth( \WP_Term $term, string $taxonomy ): int {
		$depth = 0;
		$parent_id = absint( $term->parent );
		$visited = array();

		while ( $parent_id > 0 && $depth < 100 && ! isset( $visited[ $parent_id ] ) ) {
			$visited[ $parent_id ] = true;
			$depth++;
			$parent = get_term( $parent_id, $taxonomy );
			if ( ! $parent instanceof \WP_Term ) {
				break;
			}
			$parent_id = absint( $parent->parent );
		}

		return $depth;
	}

	/**
	 * Search post or term metadata by a configured list of meta keys.
	 *
	 * @since 1.0.0
	 * @param string $object_type post|term.
	 * @param array  $config      Source configuration.
	 * @param string $search      Search text.
	 * @return array<int,int>
	 */
	private static function wp_meta_search_ids( string $object_type, array $config, string $search ): array {
		$meta_keys = isset( $config['meta_search_keys'] ) && is_array( $config['meta_search_keys'] )
			? $config['meta_search_keys']
			: array();
		$columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? self::columns( $config['columns'] ) : array();
		foreach ( $columns as $column ) {
			if ( '' !== $column['meta_key'] ) {
				$meta_keys[] = $column['meta_key'];
			}
		}
		$meta_keys = array_values( array_unique( array_filter( array_map( 'sanitize_key', $meta_keys ) ) ) );
		if ( '' === $search || empty( $meta_keys ) ) {
			return array();
		}

		global $wpdb;
		$table = 'term' === $object_type ? $wpdb->termmeta : $wpdb->postmeta;
		$key_column = 'term' === $object_type ? 'term_id' : 'post_id';
		$placeholders = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );
		$prepare_args = array_merge( $meta_keys, array( '%' . $wpdb->esc_like( $search ) . '%' ) );
		$sql = "SELECT {$key_column} FROM {$table} WHERE meta_key IN ({$placeholders}) AND meta_value LIKE %s";
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, $prepare_args ) );
		return is_array( $ids ) ? array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ) : array();
	}

	/**
	 * Normalize scalar and structured metadata for JSON responses.
	 *
	 * @since 1.0.0
	 * @param mixed $value Meta value.
	 * @return mixed
	 */
	private static function wp_normalize_meta_value( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return wp_json_encode( $value );
		}
		return is_scalar( $value ) ? $value : '';
	}

	/**
	 * Return an empty DataTables response.
	 *
	 * @since 1.0.0
	 * @param array  $request DataTables request.
	 * @param string $error   Error text.
	 * @return array<string,mixed>
	 */
	private static function wp_empty_response( array $request, string $error ): array {
		return array(
			'draw' => absint( $request['draw'] ?? 0 ),
			'recordsTotal' => 0,
			'recordsFiltered' => 0,
			'data' => array(),
			'error' => WP_DEBUG ? $error : __( 'Unable to process table data.', 'wikipress' ),
		);
	}

	/**
	 * Create or reuse a DataTables PDO database connection.
	 *
	 * @since 1.0.0
	 * @param array $config Database or connection configuration.
	 * @return Database
	 */
	private static function database( array $config = array() ): Database {
		if ( isset( $config['database'] ) && $config['database'] instanceof Database ) {
			return $config['database'];
		}

		$db_config = isset( $config['database'] ) && is_array( $config['database'] ) ? $config['database'] : $config;
		if ( isset( $db_config['pdo'] ) && $db_config['pdo'] instanceof \PDO ) {
			return new Database(array(
				'type' => (string) ( $db_config['type'] ?? 'Mysql' ),
				'pdo' => $db_config['pdo'],
			));
		}

		global $wpdb;
		if ( isset( $wpdb->dbh ) && $wpdb->dbh instanceof \PDO ) {
			return new Database(array(
				'type' => (string) ( $db_config['type'] ?? 'Mysql' ),
				'pdo' => $wpdb->dbh,
			));
		}

		$dsn = sprintf(
			'mysql:host=%s;dbname=%s;charset=%s',
			$db_config['host'] ?? ( defined( 'DB_HOST' ) ? DB_HOST : 'localhost' ),
			$db_config['db'] ?? ( defined( 'DB_NAME' ) ? DB_NAME : '' ),
			$db_config['charset'] ?? 'utf8mb4'
		);
		$pdo = new \PDO(
			$dsn,
			$db_config['user'] ?? ( defined( 'DB_USER' ) ? DB_USER : '' ),
			$db_config['pass'] ?? ( defined( 'DB_PASSWORD' ) ? DB_PASSWORD : '' ),
			array(
				\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
				\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
				\PDO::ATTR_EMULATE_PREPARES => false,
			)
		);

		return new Database(array(
			'type' => (string) ( $db_config['type'] ?? 'Mysql' ),
			'pdo' => $pdo,
		));
	}

	/**
	 * Register DataTables assets on an Assets registry.
	 *
	 * @since 1.0.0
	 * @param Assets  $assets Assets registry.
	 * @param string  $scope  page|group|tab.
	 * @param string  $key    Page, group or tab key.
	 * @return void
	 */
	public static function register_assets( Assets $assets, string $scope = 'page', string $key = 'wikipress' ): void {
		$bundle = self::asset_bundle();
		if ( 'tab' === $scope ) {
			$assets->register_tab( $key, $bundle );
		} elseif ( 'group' === $scope ) {
			$assets->register_group( $key, $bundle );
		} else {
			$assets->register_page( $key, $bundle );
		}
	}

	/**
	 * Asset bundle for the DataTables helper.
	 *
	 * @since 1.0.0
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	private static function asset_bundle(): array {

		return array(
			'styles' => array(
				array(
					'handle' => 'wikipress-admin-datatables',
					'src' => WIKIPRESS_ASSETS_URL . '/dist/css/admin.datatables.css',
					'deps' => array( 'wikipress-admin-ui' ),
					'version' => WIKIPRESS_VERSION,
				),
			),
			'scripts' => array(
				array(
					'handle' => 'wikipress-admin-datatables',
					'src' => WIKIPRESS_ASSETS_URL . '/dist/js/admin.datatables.js',
					'deps' => array( 'wikipress-admin-ui', 'wikipress-bootstrap' ),
					'in_footer' => true,
					'version' => WIKIPRESS_VERSION,
				),
			),
		);
	}

	/**
	 * Merge CSS classes.
	 *
	 * @since 1.0.0
	 * @param string ...$classes Class lists.
	 * @return string
	 */
	private static function merge_classes( ...$classes ): string {
		$merged = array();
		foreach ( $classes as $class_list ) {
			foreach ( preg_split( '/\s+/', trim( (string) $class_list ) ) as $class_name ) {
				if ( '' !== trim( (string) $class_name ) ) {
					$merged[ $class_name ] = true;
				}
			}
		}
		return implode( ' ', array_keys( $merged ) );
	}

	/**
	 * Render HTML attributes safely.
	 *
	 * @since 1.0.0
	 * @param array<string,mixed> $attributes Attributes.
	 * @return string
	 */
	private static function attributes( array $attributes ): string {
		$html = array();
		foreach ( $attributes as $name => $value ) {
			$name = SanitizationHelper::key( (string) $name );
			if ( '' === $name || null === $value || false === $value ) {
				continue;
			}
			if ( true === $value ) {
				$html[] = esc_attr( $name );
				continue;
			}
			$html[] = esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
		return implode( ' ', $html );
	}

	/**
	 * Convert a field name to human-readable title text.
	 *
	 * @since 1.0.0
	 * @param string $value Field name.
	 * @return string
	 */
	private static function humanize( string $value ): string {
		$value = trim( str_replace( array( '_', '-' ), ' ', $value ) );
		return '' !== $value ? ucwords( $value ) : __( 'Column', 'wikipress' );
	}
}
