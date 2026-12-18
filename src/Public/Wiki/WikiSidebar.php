<?php
/**
 * Wiki Sidebar class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiSidebar {
    /**
     * Render the wiki sidebar.
     *
     * @param int|array $wiki_id Wiki ID or an array containing wiki ID and sidebar position.
     * @param string    $position Sidebar position, either 'left' or 'right'.
     * @return string HTML output of the wiki sidebar.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0, $position = "left"): string {
        if (is_array($wiki_id)) {
            $position = isset($wiki_id["sidebar"])
                ? (string) $wiki_id["sidebar"]
                : (isset($wiki_id["sidebar_position"])
                    ? (string) $wiki_id["sidebar_position"]
                    : $position);
            $wiki_id = isset($wiki_id["wiki_id"]) ? (int) $wiki_id["wiki_id"] : 0;
        }
        $position = "right" === strtolower((string) $position) ? "right" : "left";
        return '<aside class="wikipress-wiki-sidebar wikipress-wiki-sidebar-' .
            esc_attr($position) .
            '">' .
            WikiNav::render($wiki_id) .
            "</aside>";
    }
}
