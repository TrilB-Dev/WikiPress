<?php
/**
 * Admin functions for native Mod management.
 *
 * @package WikiPress
 */

namespace WikiPress\Includes\Functions\Admin;

use WikiPress\Includes\Core\Schema;
use WikiPress\Includes\Functions\Helpers\AlertHelper;
use WikiPress\Includes\Functions\Helpers\LoaderHelper;
use WikiPress\Includes\Functions\Helpers\LoggerHelper;
use WikiPress\Includes\Functions\Helpers\PermalinkHelper;
use WikiPress\Includes\Functions\Helpers\SanitizationHelper;
use WikiPress\Includes\Functions\Helpers\RequestHelper;
use WikiPress\Includes\Functions\Helpers\DBHelper;
use WikiPress\Includes\Functions\Helpers\FormFieldHelper;
use WikiPress\Includes\Functions\Helpers\WPMediaHelper;
use WikiPress\Includes\Functions\Helpers\MenuHelper;
use WikiPress\Includes\Plugins\FontAwesome\Includes\IconPicker;
use WikiPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FunctionsWiki {

	/**
	 * Register the WordPress admin-post actions used by the settings forms.
	 *
	 * @param LoaderHelper $loader Loader instance used to register hooks.
	 * @return void
     * @since 1.0.0
	 */
	public function register_admin_post_hooks( LoaderHelper $loader ): void {
		$loader->register_component(
			$this,
			array(
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_save_wiki',
					'callback' => 'save_wiki',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_save_wiki_page',
					'callback' => 'save_wiki_page',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_create_wiki_page',
					'callback' => 'create_wiki_page',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_save_tags',
					'callback' => 'save_tags',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_save_folders',
					'callback' => 'save_folders',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_delete_wiki',
					'callback' => 'delete_wiki',
				),
                array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_delete_wiki_page',
					'callback' => 'delete_wiki_page',
				),
                array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_delete_tags',
					'callback' => 'delete_tags',
				),
                array(
					'type'     => 'action',
					'hook'     => 'admin_post_wikipress_delete_folders',
					'callback' => 'delete_folders',
				)
			)
		)->run();
	}
    /**
     * Save a WikiPress form submission.
     *
     * @return void
     * @since 1.0.0
     */
	public function save(): void {
		$action = RequestHelper::key( $_POST, 'action', '' );
		if ( '' === $action ) {
			return;
		}

		if ( in_array( $action, array( 'wikipress_save_wiki' ), true ) ) {
			$this->save_wiki();
		}
		if ( in_array( $action, array( 'wikipress_save_wiki_page' ), true ) ) {
			$this->save_wiki_page();
		}
		if ( 'wikipress_save_tags' === $action ) {
			$this->save_tags();
		}
		if ( 'wikipress_save_folders' === $action ) {
			$this->save_folders();
		}
		if ( 'wikipress_delete_wiki' === $action ) {
			$this->delete_wiki();
		}
		if ( 'wikipress_delete_wiki_page' === $action ) {
			$this->delete_wiki_page();
		}
		if ( 'wikipress_delete_tags' === $action ) {
			$this->delete_tags();
		}
		if ( 'wikipress_delete_folders' === $action ) {
			$this->delete_folders();
		}
	}
	/**
	 * Validate a save nonce for the current request.
	 *
	 * @param string $action Nonce action.
	 * @return void
     * @since 1.0.0
	 */
	private function validate_save_nonce( string $action, ?string $query_arg = null ): void {
		$nonce_name = $query_arg ?? ( $action . '_nonce' );
		check_admin_referer( $action, $nonce_name );
	}
    /**
     * Save a custom WikiPress wiki.
     *
     * @return void
     * @since 1.0.0
     */
    public function save_wiki(): void {
        if ( ! current_user_can( 'wikipress_manager_wiki_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress wikis.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_save_wiki', 'wikipress_wiki_nonce' );

        $wiki_data = isset( $_POST['wikipress_wiki'] ) && is_array( $_POST['wikipress_wiki'] ) ? wp_unslash( $_POST['wikipress_wiki'] ) : array();
        $settings  = isset( $wiki_data['settings'] ) && is_array( $wiki_data['settings'] ) ? wp_unslash( $wiki_data['settings'] ) : array();
        $wiki_id   = absint( $_POST['wikipress_wiki_id'] ?? 0 );
        $title     = isset( $wiki_data['title'] ) ? sanitize_text_field( wp_unslash( $wiki_data['title'] ) ) : '';
        $slug      = isset( $wiki_data['slug'] ) ? sanitize_title( wp_unslash( $wiki_data['slug'] ) ) : '';
        $excerpt   = isset( $wiki_data['excerpt'] ) ? wp_kses_post( wp_unslash( $wiki_data['excerpt'] ) ) : '';
        $folder_ids = isset( $wiki_data['folder'] ) ? array_map( 'absint', (array) wp_unslash( $wiki_data['folder'] ) ) : array();
        $tag_ids      = isset( $wiki_data['tags'] ) ? array_map( 'absint', (array) wp_unslash( $wiki_data['tags'] ) ) : array();

        if ( '' === $title ) {
            $error_redirect = add_query_arg( 'wikipress_notice', 'wiki_missing_title', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
            wp_safe_redirect( $error_redirect );
            exit;
        }

        $postarr = array(
            'ID'           => $wiki_id > 0 ? $wiki_id : 0,
            'post_type'    => 'wp_wiki',
            'post_title'   => $title,
            'post_name'    => '' === $slug ? sanitize_title( $title ) : $slug,
            'post_excerpt' => $excerpt,
            'post_status'  => 'publish',
            'post_content' => '',
        );

        $saved_id = wp_insert_post( $postarr, true );
        if ( is_wp_error( $saved_id ) ) {
            $error_redirect = add_query_arg( 'wikipress_notice', 'wiki_error', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
            wp_safe_redirect( $error_redirect );
            exit;
        }

        $settings = array(
            'logo'                => isset( $settings['logo'] ) ? sanitize_text_field( wp_unslash( $settings['logo'] ) ) : '',
            'navigation_position' => isset( $settings['navigation_position'] ) ? sanitize_key( wp_unslash( $settings['navigation_position'] ) ) : 'top',
            'internal_wiki'       => ! empty( $settings['internal_wiki'] ),
            'permalink_override'  => ! empty( $settings['permalink_override'] ),
            'permalink'           => isset( $settings['permalink'] ) ? PermalinkHelper::sanitize_pattern( wp_unslash( $settings['permalink'] ) ) : '',
        );

        $meta_fields = array(
            'logo'                => '_wp_wiki_logo',
            'navigation_position' => '_wp_wiki_navigation_position',
            'internal_wiki'       => '_wp_wiki_internal_wiki',
            'permalink_override'  => '_wp_wiki_permalink_override',
            'permalink'           => '_wp_wiki_permalink',
        );

        foreach ( $meta_fields as $setting_key => $meta_key ) {
            $meta_value = $settings[ $setting_key ] ?? '';

            if ( in_array( $setting_key, array( 'internal_wiki', 'permalink_override' ), true ) ) {
                if ( ! empty( $meta_value ) ) {
                    update_post_meta( $saved_id, $meta_key, '1' );
                } else {
                    delete_post_meta( $saved_id, $meta_key );
                }
                continue;
            }

            if ( '' !== (string) $meta_value ) {
                update_post_meta( $saved_id, $meta_key, $meta_value );
            } else {
                delete_post_meta( $saved_id, $meta_key );
            }
        }

        delete_post_meta( $saved_id, '_wp_wiki_settings' );

        if ( ! empty( $folder_ids ) ) {
            wp_set_object_terms( $saved_id, $folder_ids, 'wp_wiki_folder', false );
        } else {
            wp_set_object_terms( $saved_id, array(), 'wp_wiki_folder', false );
        }

        if ( ! empty( $tag_ids ) ) {
            wp_set_object_terms( $saved_id, array_map( 'absint', $tag_ids ), 'wp_wiki_tag', false );
        } else {
            wp_set_object_terms( $saved_id, array(), 'wp_wiki_tag', false );
        }

        if ( ! empty( $settings['permalink'] ) && ! empty( $settings['permalink_override'] ) ) {
            update_post_meta( $saved_id, PermalinkHelper::OVERRIDE_META, $settings['permalink'] );
        } else {
            delete_post_meta( $saved_id, PermalinkHelper::OVERRIDE_META );
        }

        MenuHelper::ensure_wiki_menu( absint( $saved_id ), $title, $postarr['post_name'] );

        $redirect = admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' );
        $redirect = add_query_arg( 'wikipress_notice', $wiki_id > 0 ? 'wiki_updated' : 'wiki_saved', $redirect );
        wp_safe_redirect( $redirect );
        exit;
    }
    /**
     * Delete a custom WikiPress wiki.
     *
     * @return void
     * @since 1.0.0
     */
    public function delete_wiki(): void {
        if ( ! current_user_can( 'wikipress_manager_wiki_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress wikis.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_delete_wiki', 'wikipress_wiki_nonce' );

        $wiki_id = absint( $_POST['wikipress_wiki_id'] ?? 0 );
        if ( $wiki_id <= 0 ) {
            $redirect = add_query_arg( 'wikipress_notice', 'wiki_missing_id', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
            wp_safe_redirect( $redirect );
            exit;
        }

        $delete_child_pages = isset( $_POST['confirm_delete_wiki_pages'] ) && '1' === sanitize_key( wp_unslash( $_POST['confirm_delete_wiki_pages'] ) );
        if ( $delete_child_pages ) {
            $child_pages = get_posts(
                array(
                    'post_type'      => 'wp_wiki_page',
                    'post_status'    => 'any',
                    'posts_per_page' => -1,
                    'post_parent'    => $wiki_id,
                    'fields'         => 'ids',
                    'no_found_rows'  => true,
                )
            );

            foreach ( $child_pages as $child_page_id ) {
                wp_delete_post( absint( $child_page_id ), true );
            }
        }

        wp_delete_post( $wiki_id, true );

        $redirect = add_query_arg( 'wikipress_notice', 'wiki_deleted', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
        wp_safe_redirect( $redirect );
        exit;
    }
    /**
     * Create a draft wiki page and open it in the WordPress editor.
     *
     * @return void
     * @since 1.0.0
     */
    public function create_wiki_page(): void {
        if ( ! current_user_can( 'wikipress_manager_wiki_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress wikis.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_create_wiki_page', 'wikipress_wiki_nonce' );

        $wiki_id = absint( $_POST['wikipress_wiki_id'] ?? $_GET['wikipress_wiki_id'] ?? 0 );
        $wiki = $wiki_id > 0 ? get_post( $wiki_id ) : null;
        if ( ! $wiki || 'wp_wiki' !== $wiki->post_type ) {
            wp_safe_redirect( admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis&wikipress_notice=wiki_page_missing_wiki' ) );
            exit;
        }

        $page_id = wp_insert_post(
            array(
                'post_type'   => 'wp_wiki_page',
                'post_parent' => $wiki_id,
                'post_title'  => __( 'Untitled Wiki Page', 'wikipress' ),
                'post_status' => 'draft',
                'post_author' => get_current_user_id(),
            ),
            true
        );

        if ( is_wp_error( $page_id ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wiki-pages&wiki=' . $wiki_id . '&wikipress_notice=wiki_page_error' ) );
            exit;
        }

        update_post_meta( $page_id, '_wp_wiki_parent', $wiki_id );

        wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . absint( $page_id ) ) );
        exit;
    }
    /**
     * Save a custom WikiPress wiki page.
     *
     * @return void
     * @since 1.0.0
     */
    public function save_wiki_page(): void {
        if ( ! current_user_can( 'wikipress_manager_wiki_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress wikis.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_save_wiki_page', 'wikipress_wiki_nonce' );

        $page_data = isset( $_POST['wikipress_wiki_page'] ) && is_array( $_POST['wikipress_wiki_page'] ) ? wp_unslash( $_POST['wikipress_wiki_page'] ) : array();
        $wiki_id    = absint( $_POST['wikipress_wiki_id'] ?? ( $page_data['wiki_id'] ?? 0 ) );
        $page_id    = absint( $_POST['wikipress_wiki_page_id'] ?? 0 );
        $title      = isset( $page_data['title'] ) ? sanitize_text_field( wp_unslash( $page_data['title'] ) ) : '';
        $slug       = isset( $page_data['slug'] ) ? sanitize_title( wp_unslash( $page_data['slug'] ) ) : '';
        $excerpt    = isset( $page_data['excerpt'] ) ? wp_kses_post( wp_unslash( $page_data['excerpt'] ) ) : '';
        $content    = isset( $page_data['content'] ) ? wp_kses_post( wp_unslash( $page_data['content'] ) ) : '';

        if ( $wiki_id <= 0 || ! get_post( $wiki_id ) ) {
            $redirect = add_query_arg( 'wikipress_notice', 'wiki_page_missing_wiki', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
            wp_safe_redirect( $redirect );
            exit;
        }

        if ( '' === $title ) {
            $redirect = add_query_arg( 'wikipress_notice', 'wiki_page_missing_title', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis&wiki_id=' . $wiki_id ) );
            wp_safe_redirect( $redirect );
            exit;
        }

        $postarr = array(
            'ID'           => $page_id > 0 ? $page_id : 0,
            'post_type'    => 'wp_wiki_page',
            'post_parent'  => $wiki_id,
            'post_title'   => $title,
            'post_name'    => '' === $slug ? sanitize_title( $title ) : $slug,
            'post_excerpt' => $excerpt,
            'post_content' => $content,
            'post_status'  => 'publish',
        );

        $saved_id = wp_insert_post( $postarr, true );
        if ( is_wp_error( $saved_id ) ) {
            $redirect = add_query_arg( 'wikipress_notice', 'wiki_page_error', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis&wiki_id=' . $wiki_id ) );
            wp_safe_redirect( $redirect );
            exit;
        }

        update_post_meta( $saved_id, '_wp_wiki_parent', $wiki_id );

        MenuHelper::sync_wiki_page_items( $wiki_id );

        $redirect = add_query_arg( 'wikipress_notice', $page_id > 0 ? 'wiki_page_updated' : 'wiki_page_saved', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis&wiki_id=' . $wiki_id ) );
        wp_safe_redirect( $redirect );
        exit;
    }
    /**
     * Delete a custom WikiPress wiki page.
     *
     * @return void
     * @since 1.0.0
     */
    public function delete_wiki_page(): void {
        if ( ! current_user_can( 'wikipress_manager_wiki_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress wikis.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_delete_wiki_page', 'wikipress_wiki_nonce' );

        $page_id = absint( $_POST['wikipress_wiki_page_id'] ?? 0 );
        if ( $page_id <= 0 ) {
            $redirect = add_query_arg( 'wikipress_notice', 'wiki_page_missing_id', admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wikis' ) );
            wp_safe_redirect( $redirect );
            exit;
        }

        $wiki_id = absint( get_post_field( 'post_parent', $page_id ) ?: $_POST['wikipress_wiki_id'] ?? 0 );
        wp_delete_post( $page_id, true );
        if ( $wiki_id > 0 ) {
            MenuHelper::sync_wiki_page_items( $wiki_id );
        }

        $redirect_url = admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=wiki-pages' );
        if ( $wiki_id > 0 ) {
            $redirect_url = add_query_arg( 'wiki', $wiki_id, $redirect_url );
        }
        $redirect = add_query_arg( 'wikipress_notice', 'wiki_page_deleted', $redirect_url );
        wp_safe_redirect( $redirect );
        exit;
    }
    /**
     * Save a custom WikiPress folder.
     *
     * @return void
     * @since 1.0.0
     */
    public function save_folders(): void {
        if ( ! current_user_can( 'wikipress_manager_folders_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress folders.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_save_folders', 'wikipress_folder_nonce' );

        $folder_data = isset( $_POST['wikipress_folder'] ) && is_array( $_POST['wikipress_folder'] )
            ? wp_unslash( $_POST['wikipress_folder'] )
            : [];
        $term_id = absint( $folder_data['term_id'] ?? 0 );
        $name = isset( $folder_data['name'] ) ? sanitize_text_field( $folder_data['name'] ) : '';
        $slug = isset( $folder_data['slug'] ) ? sanitize_title( $folder_data['slug'] ) : '';
        $description = isset( $folder_data['description'] ) ? sanitize_textarea_field( $folder_data['description'] ) : '';
        $parent_id = absint( $folder_data['parent'] ?? 0 );
        $image_id = absint( $folder_data['image'] ?? 0 );

        $redirect = admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=folders' );

        if ( '' === $name ) {
            wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_missing_name', $redirect ) );
            exit;
        }

        if ( $term_id > 0 && ( $parent_id === $term_id || $this->folder_parent_is_descendant( $term_id, $parent_id ) ) ) {
            wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_invalid_parent', $redirect ) );
            exit;
        }

        $args = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'parent' => $parent_id,
        ];

        if ( $term_id > 0 ) {
            $saved = wp_update_term( $term_id, 'wp_wiki_folder', $args );
            $notice = 'folder_updated';
        } else {
            $saved = wp_insert_term( $name, 'wp_wiki_folder', $args );
            $notice = 'folder_saved';
        }

        if ( is_wp_error( $saved ) ) {
            wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_error', $redirect ) );
            exit;
        }

        $saved_term_id = absint( is_array( $saved ) ? ( $saved['term_id'] ?? 0 ) : $saved );
        if ( $saved_term_id > 0 ) {
            if ( $image_id > 0 ) {
                update_term_meta( $saved_term_id, '_wp_wiki_folder_image', $image_id );
            } else {
                delete_term_meta( $saved_term_id, '_wp_wiki_folder_image' );
            }
        }

        wp_safe_redirect( add_query_arg( 'wikipress_notice', $notice, $redirect ) );
        exit;
    }
    /**
     * Delete a custom WikiPress folder.
     *
     * @return void
     * @since 1.0.0
     */
    public function delete_folders(): void {
        if ( ! current_user_can( 'wikipress_manager_folders_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress folders.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_delete_folders', 'wikipress_folder_nonce' );

        $term_id = absint( $_POST['wikipress_folder_id'] ?? 0 );
        $redirect = admin_url( 'admin.php?page=wikipress&group=wiki-manager&tab=folders' );
        if ( $term_id <= 0 ) {
            wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_missing_id', $redirect ) );
            exit;
        }

        $deleted = wp_delete_term( $term_id, 'wp_wiki_folder' );
        if ( is_wp_error( $deleted ) || false === $deleted ) {
            wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_error', $redirect ) );
            exit;
        }

        wp_safe_redirect( add_query_arg( 'wikipress_notice', 'folder_deleted', $redirect ) );
        exit;
    }
    /**
     * Determine whether a proposed parent is below the folder being edited.
     *
     * @param int $term_id  Folder term ID.
     * @param int $parent_id Proposed parent term ID.
     * @return bool
     */
    private function folder_parent_is_descendant( int $term_id, int $parent_id ): bool {
        $visited = [];
        while ( $parent_id > 0 && ! isset( $visited[ $parent_id ] ) ) {
            $visited[ $parent_id ] = true;
            if ( $parent_id === $term_id ) {
                return true;
            }
            $parent = get_term( $parent_id, 'wp_wiki_folder' );
            if ( ! $parent instanceof \WP_Term ) {
                return false;
            }
            $parent_id = absint( $parent->parent );
        }
        return false;
    }
    /**
     * Handle a tag save request.
     *
     * @return void
     * @since 1.0.0
     */
    public function save_tags(): void {
        if ( ! current_user_can( 'wikipress_manager_tags_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress tags.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_save_tags' );
        $this->redirect_mod_action_result( 'groups', __( 'Tags saved successfully.', 'wikipress' ), true );
    }
    /**
     * Handle a tag delete request.
     *
     * @return void
     * @since 1.0.0
     */
    public function delete_tags(): void {
        if ( ! current_user_can( 'wikipress_manager_tags_edit' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage WikiPress tags.', 'wikipress' ) );
        }

        check_admin_referer( 'wikipress_delete_tags' );
        $this->redirect_mod_action_result( 'groups', __( 'Tags deleted successfully.', 'wikipress' ), true );
    }

}

