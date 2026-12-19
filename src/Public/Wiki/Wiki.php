<?php
/**
 * Wiki class for handling wiki functionality.
 *
 * @package WikiPress
 * @subpackage Public\Wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

use WikiPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Wiki {
	public static function layout(): array {
		$values = Settings::get_group( Settings::LAYOUT, array() );
		$values = is_array( $values ) ? $values : array();

		return array(
			'show_search' => ! empty( $values['show_search'] ),
			'show_breadcrumbs' => ! empty( $values['show_breadcrumbs'] ),
			'show_sidebar' => ! empty( $values['show_sidebar'] ),
			'sidebar_position' => in_array( (string) ( $values['sidebar_position'] ?? 'left' ), array( 'left', 'right' ), true )
				? (string) $values['sidebar_position']
				: 'left',
			'sidebar_width' => absint( $values['sidebar_width'] ?? 280 ),
			'sidebar_sticky' => ! empty( $values['sidebar_sticky'] ),
			'sidebar_show_folders' => ! empty( $values['sidebar_show_categories'] ),
			'sidebar_show_folder_count' => ! empty( $values['sidebar_show_category_count'] ),
			'sidebar_expand_folders' => ! empty( $values['sidebar_expand_categories'] ),
			'sidebar_show_page_count' => ! empty( $values['sidebar_show_page_count'] ),
			'page_show_title' => ! empty( $values['page_show_title'] ),
			'page_show_toc' => ! empty( $values['page_show_toc'] ),
			'page_toc_position' => (string) ( $values['page_toc_position'] ?? 'sidebar' ),
			'toc_min_level' => absint( $values['toc_min_level'] ?? 2 ),
			'toc_max_level' => absint( $values['toc_max_level'] ?? 4 ),
			'show_last_updated' => ! empty( $values['show_last_updated'] ),
			'show_author' => ! empty( $values['show_author'] ),
			'show_reading_time' => ! empty( $values['show_reading_time'] ),
			'reading_time_wpm' => absint( $values['reading_time_wpm'] ?? 220 ),
			'show_feedback' => ! empty( $values['show_feedback'] ),
			'page_show_navigation' => ! empty( $values['page_show_navigation'] ),
			'show_related_pages' => ! empty( $values['show_related_pages'] ),
			'related_pages_count' => absint( $values['related_pages_count'] ?? 5 ),
		);
	}
    /**
     * Initialize the wiki functionality.
     *
     * @return void
     * @since 1.0.0
     */
    public static function init(): void {
        // Initialization code for wikis can go here.
    }
    /**
     * Render the wiki content or archive.
     *
     * @param int|array $wiki_id Wiki ID or array of options.
     * @param int $page_id Page ID.
     * @param string $sidebar Sidebar position ('left' or 'right').
     * @param string $layout Layout type ('cards' or 'list').
     * @return string HTML output.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0, $page_id = 0, $sidebar = "left", $layout = "cards"): string {
        $archive_options = [];
        if (is_array($wiki_id)) {
            $archive_options = $wiki_id;
            $layout = isset($wiki_id["layout"]) ? (string) $wiki_id["layout"] : $layout;
            $sidebar = isset($wiki_id["sidebar"]) ? (string) $wiki_id["sidebar"] : $sidebar;
            $page_id = isset($wiki_id["page_id"]) ? (int) $wiki_id["page_id"] : $page_id;
            $wiki_id = isset($wiki_id["wiki_id"]) ? (int) $wiki_id["wiki_id"] : 0;
        }

        $wiki_id = absint($wiki_id);
        $page_id = absint($page_id);
        $current = get_queried_object();
        if ($wiki_id <= 0 && $current && "wp_wiki" === $current->post_type) {
            $wiki_id = (int) $current->ID;
        } elseif ($wiki_id <= 0 && $current && "wp_wiki_page" === $current->post_type) {
            $wiki_id = absint(get_post_meta($current->ID, "_wp_wiki_parent", true));
            if ($wiki_id <= 0) {
                $wiki_id = (int) $current->post_parent;
            }
            $page_id = $page_id > 0 ? $page_id : (int) $current->ID;
        }

        if ($wiki_id <= 0 && $page_id <= 0) {
            return WikiArchive::render(array_merge($archive_options, ["layout" => $layout]));
        }

        return WikiContent::render($wiki_id, $page_id, $sidebar);
    }
}
