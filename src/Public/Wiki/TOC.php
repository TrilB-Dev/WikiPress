<?php
/**
 * Wiki Table of Contents class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}
final class TOC {
    /**
     * Render the wiki table of contents.
     *
     * @param int|array $wiki_id Wiki ID or an array containing wiki ID.
     * @return string HTML output of the wiki table of contents.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0): string {
        $layout = Wiki::layout();
        if (empty($layout["show_toc"])) {
            return "";
        }
        $wiki_id = absint(is_array($wiki_id) && isset($wiki_id["wiki_id"]) ? $wiki_id["wiki_id"] : $wiki_id);
        if ($wiki_id <= 0) {
            $current = get_queried_object();
            if ($current) {
                if ("wp_wiki" === $current->post_type) {
                    $wiki_id = (int) $current->ID;
                } elseif ("wp_wiki_page" === $current->post_type) {
                    $wiki_id = absint(get_post_meta($current->ID, "_wp_wiki_parent", true));
                    if ($wiki_id <= 0) {
                        $wiki_id = (int) $current->post_parent;
                    }
                }
            }
        }
        if ($wiki_id <= 0) {
            return "";
        }

        $toc = get_post_meta($wiki_id, "_wp_wiki_toc", true);
        if (is_string($toc) && "" !== trim(wp_strip_all_tags($toc))) {
            return '<nav class="wikipress-wiki-toc">' . $toc . "</nav>";
        }

        return "";
    }
}
