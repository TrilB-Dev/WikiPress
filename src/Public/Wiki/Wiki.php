<?php
/**
 * Wiki class for handling wiki functionality.
 *
 * @package WikiPress
 * @subpackage Public\Wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class Wiki {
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
