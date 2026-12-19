<?php
/**
 * Wiki Header class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiHeader {
    /**
     * Render the wiki header for a given wiki.
     *
     * @param int|array $wiki_id Wiki ID or an array containing wiki ID.
     * @return string HTML output of the wiki header.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0): string {
        $layout = Wiki::layout();
        $wiki_id = absint(is_array($wiki_id) && isset($wiki_id["wiki_id"]) ? $wiki_id["wiki_id"] : $wiki_id);
        if ($wiki_id <= 0) {
            $current = get_queried_object();
            if ($current && "wp_wiki" === $current->post_type) {
                $wiki_id = (int) $current->ID;
            } elseif ($current && "wp_wiki_page" === $current->post_type) {
                $wiki_id = absint(get_post_meta($current->ID, "_wp_wiki_parent", true));
                if ($wiki_id <= 0) {
                    $wiki_id = (int) $current->post_parent;
                }
            }
        }

        if ($wiki_id <= 0) {
            return "";
        }

        $wiki = get_post($wiki_id);
        if (!$wiki || "wp_wiki" !== $wiki->post_type) {
            return "";
        }

        $layout = Wiki::layout();
        $output = '<header class="wikipress-wiki-header">';
        if (!empty($layout["page_show_title"])) {
            $output .= "<h1>" . esc_html(get_the_title($wiki)) . "</h1>";
        }
        $excerpt = get_the_excerpt($wiki);
        if ("" !== $excerpt) {
            $output .=
                '<div class="wikipress-wiki-excerpt wikipress-wiki-description">' . wp_kses_post($excerpt) . "</div>";
        }
        return $output . "</header>";
    }
}
