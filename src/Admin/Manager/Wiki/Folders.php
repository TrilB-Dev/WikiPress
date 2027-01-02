<?php
/**
 * Folders page renderer for the WikiPress admin.
 *
 * @package WikiPress
 * @subpackage Admin\Manager\Wiki
 * @since 1.0.0
 */
//prettier-ignore
namespace WikiPress\Admin\Manager\Wiki;

use WikiPress\Admin\Manager\Wiki\WikiManager;
use WikiPress\Includes\Functions\Helpers\AlertHelper;
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;
use WikiPress\Includes\Functions\Helpers\FormFieldHelper;
use WikiPress\Includes\Functions\Helpers\WPMediaHelper;
use WikiPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit(); // Exit if accessed directly.
}

class Folders extends WikiManager {
    /**
     * Renders the content for the Wiki Folders page.
     *
     * @since 1.0.0
     */
    public function render_page_content(): void {
        $folder_notice = isset( $_GET['wikipress_notice'] ) ? sanitize_key( wp_unslash( $_GET['wikipress_notice'] ) ) : '';
        $notice_messages = [
            'folder_saved' => __( 'Folder created successfully.', 'wikipress' ),
            'folder_updated' => __( 'Folder updated successfully.', 'wikipress' ),
            'folder_deleted' => __( 'Folder deleted successfully.', 'wikipress' ),
            'folder_missing_name' => __( 'Please provide a folder name before saving.', 'wikipress' ),
            'folder_missing_id' => __( 'No folder was selected to delete.', 'wikipress' ),
            'folder_invalid_parent' => __( 'A folder cannot be its own parent or be placed below one of its children.', 'wikipress' ),
            'folder_error' => __( 'The folder could not be saved. Please try again.', 'wikipress' ),
        ];
        if ( isset( $notice_messages[ $folder_notice ] ) ) {
            $notice_type = in_array( $folder_notice, [ 'folder_saved', 'folder_updated', 'folder_deleted' ], true ) ? 'success' : 'error';
            echo AlertHelper::get_admin_notice( $notice_messages[ $folder_notice ], $notice_type );
        }
        ?>
        <div class="wikipress-wiki-folders-page">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
                        <div>
                            <h2 class="h2 mb-1"><?php esc_html_e( 'Folders', 'wikipress' ); ?></h2>
                            <p class="text-secondary mb-0"><?php esc_html_e( 'Organize wikis in a hierarchical folder structure.', 'wikipress' ); ?></p>
                        </div>
                        <?php echo FormFieldHelper::button(
                            FAHelper::faicon( 'plus' ) . ' ' . __( 'Create Folder', 'wikipress' ),
                            [
                                'type' => 'button',
                                'class' => 'btn btn-primary btn-sm',
                                'raw' => true,
                                'attributes' => [
                                    'data-bs-toggle' => 'modal',
                                    'data-bs-target' => '#wikipress-folder-modal',
                                    'data-wikipress-folder-action' => 'create',
                                ],
                            ]
                        ); ?>
                    </div>
                    <?php
                        echo DataTablesHelper::table(
                            'wikipress-wiki-folders-table',
                            [
                                [
                                    'field' => 'control',
                                    'title' => '',
                                    'className' => 'text-center',
                                    'searchable' => false,
                                    'orderable' => false,
                                ],
                                [
                                    'field' => 'checkbox',
                                    'title' => '',
                                    'className' => 'text-center',
                                    'searchable' => false,
                                    'orderable' => false,
                                ],
                                [
                                    'field' => 'image',
                                    'title' => __( 'Image', 'wikipress' ),
                                    'searchable' => false,
                                    'orderable' => false,
                                ],
                                [
                                    'field' => 'name',
                                    'title' => __( 'Name', 'wikipress' ),
                                ],
                                [
                                    'field' => 'slug',
                                    'title' => __( 'Slug', 'wikipress' ),
                                ],
                                [
                                    'field' => 'parent_name',
                                    'title' => __( 'Parent', 'wikipress' ),
                                    'orderable' => false,
                                ],
                                [
                                    'field' => 'count',
                                    'title' => __( 'Wikis', 'wikipress' ),
                                    'className' => 'text-nowrap',
                                ],
                                [
                                    'field' => 'actions',
                                    'title' => __( 'Actions', 'wikipress' ),
                                    'className' => 'text-end',
                                    'searchable' => false,
                                    'orderable' => false,
                                ],
                            ],
                            [],
                            [
                                'class' => 'table align-middle mb-0',
                                'source' => 'taxonomy',
                                'taxonomy' => 'wp_wiki_folder',
                                'serverSide' => true,
                                'capability' => 'wikipress_manager_folders_view',
                                'nonce_action' => 'wikipress_wiki_folders_table',
                                'nonce_name' => 'nonce',
                                'hide_empty' => false,
                                'query_args' => [
                                    'hide_empty' => false,
                                    'orderby' => 'name',
                                    'order' => 'ASC',
                                    'hierarchical' => true,
                                ],
                                'processing' => true,
                                'pageLength' => 25,
                                'lengthMenu' => [ 10, 25, 50, 100 ],
                                'order' => [ [ 1, 'asc' ] ],
                                'responsive' => true,
                                'checkboxSelection' => true,
                                'childRows' => [
                                    'childrenField' => 'children',
                                    'parentField' => 'parent',
                                    'expanded' => false,
                                ],
                                'row_callback' => [ self::class, 'format_folder_datatable_row' ],
                            ]
                        );
                    ?>
                </div>
            </div>
            <?php
            $this->render_folder_modal();
            $this->render_actions_modal();
            ?>
        </div>
        <?php
    }

    /**
     * Renders the modal for creating or editing a folder.
     *
     * @since 1.0.0
     */
    public function render_folder_modal(): void {
        $parent_options = [ '' => __( 'None (top level)', 'wikipress' ) ];
        $folders = get_terms([
            'taxonomy' => 'wp_wiki_folder',
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC',
        ]);
        if ( ! is_wp_error( $folders ) ) {
            foreach ( (array) $folders as $folder ) {
                $depth = 0;
                $parent_id = absint( $folder->parent );
                while ( $parent_id > 0 && $depth < 20 ) {
                    $depth++;
                    $parent_id = absint( get_term_field( 'parent', $parent_id, 'wp_wiki_folder' ) );
                }
                $parent_options[ (string) $folder->term_id ] = str_repeat( '-- ', $depth ) . $folder->name;
            }
        }
        ?>
        <div class="modal fade" id="wikipress-folder-modal" tabindex="-1" aria-labelledby="wikipress-folder-modal-label" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="wikipress-folder-modal-label" data-folder-modal-title>
                            <?php esc_html_e( 'Create Folder', 'wikipress' ); ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="wikipress-folder-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php wp_nonce_field( 'wikipress_save_folders', 'wikipress_folder_nonce' ); ?>
                        <input type="hidden" name="action" value="wikipress_save_folders" />
                        <input type="hidden" name="wikipress_folder[term_id]" value="0" />
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <?php echo FormFieldHelper::label(
                                        'wikipress-folder-name',
                                        __( 'Name', 'wikipress' ),
                                        [ 'class' => 'form-label' ]
                                    ); ?>
                                    <?php echo FormFieldHelper::text_input(
                                        'wikipress_folder[name]',
                                        '',
                                        [ 
                                            'id' => 'wikipress-folder-name', 
                                            'required' => 'required',
                                            'class' => 'w-100'
                                        ]
                                    ); ?>
                                </div>
                                <div class="col-md-6">
                                    <?php echo FormFieldHelper::label(
                                        'wikipress-folder-slug',
                                        __( 'Slug', 'wikipress' ),
                                        [ 'class' => 'form-label' ]
                                    ); ?>
                                    <?php echo FormFieldHelper::text_input(
                                        'wikipress_folder[slug]',
                                        '',
                                        [ 
                                            'id' => 'wikipress-folder-slug',
                                            'class' => 'w-100'
                                        ]
                                    ); ?>
                                </div>
                                <div class="col-12">
                                    <?php echo FormFieldHelper::label(
                                        'wikipress-folder-description',
                                        __( 'Description', 'wikipress' ),
                                        [ 'class' => 'form-label' ]
                                    ); ?>
                                    <?php echo FormFieldHelper::textarea(
                                        'wikipress_folder[description]',
                                        '',
                                        [ 
                                            'id' => 'wikipress-folder-description', 
                                            'rows' => 4,
                                            'class' => 'w-100',
                                        ]
                                    ); ?>
                                </div>
                                <div class="col-md-6">
                                    <?php echo FormFieldHelper::label(
                                        'wikipress-folder-parent',
                                        __( 'Parent', 'wikipress' ),
                                        [ 'class' => 'form-label' ]
                                    ); ?>
                                    <?php echo FormFieldHelper::select(
                                        'wikipress_folder[parent]',
                                        $parent_options,
                                        '',
                                        [ 
                                            'id' => 'wikipress-folder-parent' 
                                        ]
                                    ); ?>
                                </div>
                                <div class="col-md-12">
                                    <?php echo FormFieldHelper::label(
                                        'wikipress-folder-image',
                                        __( 'Image', 'wikipress' ),
                                        [ 
                                            'class' => 'form-label' 
                                        ]
                                    ); ?>
                                    <?php echo WPMediaHelper::create(
                                        '',
                                        [
                                            'name' => 'wikipress_folder[image]',
                                            'id' => 'wikipress-folder-image',
                                            'button_text' => __( 'Choose Image', 'wikipress' ),
                                            'return_value' => 'id',
                                            'show_remove' => true,
                                        ],
                                        [ 
                                            'class' => 'img-fluid rounded', 
                                            'show_remove' => true 
                                        ]
                                    ); ?>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <?php echo FormFieldHelper::button(
                                __( 'Cancel', 'wikipress' ),
                                [ 'type' => 'button', 'class' => 'btn btn-outline-secondary', 'data-bs-dismiss' => 'modal' ]
                            ); ?>
                            <?php echo FormFieldHelper::button(
                                __( 'Save Folder', 'wikipress' ),
                                [ 'type' => 'submit', 'class' => 'btn btn-primary' ]
                            ); ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
    /**
     * Format a folder taxonomy row for DataTables.
     *
     * @param array<string,mixed> $row     DataTables row.
     * @param \WP_Term            $folder  Folder term.
     * @param array<string,mixed> $request DataTables request.
     * @param array<string,mixed> $config  Table configuration.
     * @return array<string,mixed>
     */
    public static function format_folder_datatable_row(array $row, \WP_Term $folder, array $request = [], array $config = []): array {
        $term_id = absint( $folder->term_id );
        $depth = absint( $row['depth'] ?? 0 );
        $image_id = absint( get_term_meta( $term_id, '_wp_wiki_folder_image', true ) );
        $image_url = $image_id > 0 ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
        $has_children = ! empty( $row['children'] );

        $row['control'] = $has_children
            ? '<button type="button" class="btn btn-sm btn-outline-secondary border-0 wikipress-child-row-control" data-wikipress-child-control="true" aria-label="' . esc_attr( sprintf( __( 'Show children for %s', 'wikipress' ), $folder->name ) ) . '"><span aria-hidden="true">+</span></button>'
            : '';
        $row['checkbox'] =
            '<input type="checkbox" class="form-check-input wikipress-row-checkbox" name="folder_ids[]" value="' .
            esc_attr( (string) $term_id ) .
            '" aria-label="' .
            esc_attr( sprintf( __( 'Select folder %s', 'wikipress' ), $folder->name ) ) .
            '" />';
        $row['image'] =
            $image_url ? '<img src="' . esc_url( $image_url ) . '" alt="" class="rounded" width="32" height="32" style="object-fit:cover" />' : '';
        $row['name'] =
            '<div class="fw-semibold d-flex align-items-center gap-2" style="margin-left:' . esc_attr( (string) ( $depth * 24 ) ) . 'px">' .
            '<span>' . esc_html( $folder->name ) . '</span>' .
            '</div>';
        $row['slug'] = esc_html( $folder->slug );
        $parent = $folder->parent > 0
            ? get_term( absint( $folder->parent ), 'wp_wiki_folder' )
            : null;
        $row['parent_name'] = $parent instanceof \WP_Term
            ? $parent->name
            : __( 'No parent', 'wikipress' );
        $row['count'] = absint( $folder->count );
        $row['actions'] =
            '<div class="btn-group" role="group" aria-label="' . esc_attr__( 'Folder actions', 'wikipress' ) . '">' .
                FormFieldHelper::button(
                    FAHelper::faicon( 'pen-to-square' ),
                    [
                        'type' => 'button',
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data-bs-toggle' => 'modal',
                        'data-bs-target' => '#wikipress-folder-modal',
                        'data-wikipress-folder-action' => 'edit',
                        'data-folder-id' => $term_id,
                        'data-folder-name' => $folder->name,
                        'data-folder-slug' => $folder->slug,
                        'data-folder-description' => $folder->description,
                        'data-folder-parent' => absint( $folder->parent ),
                        'data-folder-image' => $image_id,
                    ]
                ) .
                FormFieldHelper::button(
                    FAHelper::faicon( 'trash' ),
                    [
                        'type' => 'button',
                        'class' => 'btn btn-outline-danger btn-sm',
                        'data-bs-toggle' => 'modal',
                        'data-bs-target' => '#wikipress-actions-modal',
                        'data-wikipress-action' => 'delete-folder',
                        'data-folder-id' => $term_id,
                        'data-folder-title' => $folder->name,
                        'data-folder-nonce' => wp_create_nonce( 'wikipress_delete_folders' ),
                    ]
                ) .
            '</div>';

        return $row;
    }
    /**
     * Render the actions modal for a wiki or wiki page.
     *
     * @param string $action_type The type of action (e.g., 'delete-wiki').
     * @param array $wiki The wiki data.
     * @param array $wiki_page The wiki page data.
     * @return void
     * @since 1.0.0
     */
    private function render_actions_modal(): void {
        ?>

		<div class="modal fade" id="wikipress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e("Confirm Action", "wikipress"); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="wikipress-actions-form" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="wikipress_folder_nonce" value="" />
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="wikipress_folder_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body><?php esc_html_e("Are you sure you want to delete?", "wikipress"); ?></h5>

						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
                                __("Cancel", "wikipress"),
                                [
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary",
                                    "data-bs-dismiss" => "modal",
                                ]
                            ); ?>
							<?php echo FormFieldHelper::button(
                                __("Delete", "wikipress"),
                                [
                                    "type" => "submit",
                                    "class" => "btn btn-outline-danger",
                                    "data-actions-modal-submit" => "",
                                ]
                            ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
}
