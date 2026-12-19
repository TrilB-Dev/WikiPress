<?php
/**
 * Wiki Content class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiContent {
    /**
     * Render the wiki content for a given wiki and page.
     *
     * @param int|array $wiki_id Wiki ID or an array containing wiki ID.
     * @param int $page_id Page ID.
     * @param string $sidebar Sidebar position ('left' or 'right').
     * @return string HTML output of the wiki content.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0, $page_id = 0, $sidebar = "left"): string {
        if (is_array($wiki_id)) {
            $page_id = isset($wiki_id["page_id"]) ? (int) $wiki_id["page_id"] : $page_id;
            $sidebar = isset($wiki_id["sidebar"])
                ? (string) $wiki_id["sidebar"]
                : (isset($wiki_id["sidebar_position"])
                    ? (string) $wiki_id["sidebar_position"]
                    : $sidebar);
            $wiki_id = isset($wiki_id["wiki_id"]) ? (int) $wiki_id["wiki_id"] : 0;
        }

        $wiki_id = absint($wiki_id);
        $page_id = absint($page_id);
        $current = get_queried_object();
        if ($wiki_id <= 0 && $current && "wp_wiki_page" === $current->post_type) {
            $wiki_id = absint(get_post_meta($current->ID, "_wp_wiki_parent", true));
            if ($wiki_id <= 0) {
                $wiki_id = (int) $current->post_parent;
            }
        } elseif ($wiki_id <= 0 && $current && "wp_wiki" === $current->post_type) {
            $wiki_id = (int) $current->ID;
        }
        if ($page_id <= 0 && $current && "wp_wiki_page" === $current->post_type) {
            $page_id = (int) $current->ID;
        }

        $sidebar = "right" === strtolower((string) $sidebar) ? "right" : "left";
        $layout = Wiki::layout();
        if (empty($layout["show_sidebar"])) {
            $sidebar = "";
        } elseif (!empty($layout["sidebar_position"])) {
            $sidebar = $layout["sidebar_position"];
        }
        $classes = ["wikipress-wiki"];
        $classes[] = "" !== $sidebar
            ? "wikipress-wiki-sidebar-" . sanitize_html_class($sidebar)
            : "wikipress-wiki-sidebar-hidden";
        $classes[] = !empty($layout["sidebar_sticky"]) ? "wikipress-wiki-sidebar-sticky" : "";
        $classes = array_filter($classes);
        $output = '<div class="' . esc_attr(implode(" ", $classes)) . '">';
        $output .= WikiHeader::render($wiki_id);
        $output .= '<div class="wikipress-wiki-layout has-' . esc_attr($sidebar) . '-sidebar">';
        if ("left" === $sidebar) {
            $output .= WikiSidebar::render($wiki_id, "left");
        }
        $output .= WikiPage::render($wiki_id, $page_id);
        if ("right" === $sidebar) {
            $output .= WikiSidebar::render($wiki_id, "right");
        }
        return $output . "</div></div>";
    }
}
