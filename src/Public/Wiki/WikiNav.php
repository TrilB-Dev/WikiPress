<?php
/**
 * Wiki Navigation class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiNav {
    /**
     * Render the wiki navigation menu for a given wiki.
     *
     * @param int|array $wiki_id Wiki ID or an array containing wiki ID.
     * @return string HTML output of the wiki navigation menu.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0): string {
        $layout = Wiki::layout();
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

        $menu_id = absint(get_post_meta($wiki_id, "_wp_nav_menu_id", true));
        if ($menu_id > 0) {
            $menu = wp_nav_menu([
                "menu" => $menu_id,
                "container" => "nav",
                "container_class" => "wikipress-wiki-nav",
                "menu_class" => "wikipress-wiki-menu",
                "echo" => false,
                "fallback_cb" => false,
                "depth" => 0,
            ]);
            if (is_string($menu) && "" !== trim(wp_strip_all_tags($menu))) {
                return $menu;
            }
        }

        $pages = get_posts([
            "post_type" => "wp_wiki_page",
            "post_status" => "publish",
            "posts_per_page" => -1,
            "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            "meta_query" => [
                [
                    "key" => "_wp_wiki_parent",
                    "value" => $wiki_id,
                    "compare" => "=",
                ],
            ],
        ]);

        if (empty($pages)) {
            $pages = get_posts([
                "post_type" => "wp_wiki_page",
                "post_status" => "publish",
                "post_parent" => $wiki_id,
                "posts_per_page" => -1,
                "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            ]);
        }

        // Build nested page navigation from the hierarchy, where available.
        $by_parent = [];
        $known_ids = [];
        foreach ($pages as $page) {
            $known_ids[(int) $page->ID] = true;
        }
        foreach ($pages as $page) {
            $parent = (int) $page->post_parent;
            if ($parent === (int) $page->ID || !isset($known_ids[$parent])) {
                $parent = 0;
            }
            $by_parent[$parent][] = $page;
        }
        $current = get_queried_object();
        $current_id = $current && "wp_wiki_page" === $current->post_type ? (int) $current->ID : 0;
        $visited = [];
        $render_children = function ($parent) use (&$render_children, &$visited, $by_parent, $current_id, $layout) {
            if (empty($by_parent[$parent])) {
                return "";
            }
            $html = '<ul class="wikipress-wiki-menu">';
            foreach ($by_parent[$parent] as $page) {
                $id = (int) $page->ID;
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;
                $active = $id === $current_id;
                $html .= "<li" . ($active ? ' class="current-menu-item"' : "") . ">";
                $page_count = count(get_posts([
                    'post_type' => 'wp_wiki_page',
                    'post_status' => 'publish',
                    'post_parent' => $id,
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                ]));
                $label = esc_html(get_the_title($page));
                if (!empty($layout['sidebar_show_page_count']) && $page_count > 0) {
                    $label .= ' <span class="wikipress-wiki-page-count">(' . absint($page_count) . ')</span>';
                }
                $html .=
                    '<a href="' .
                    esc_url(get_permalink($page)) .
                    '"' .
                    ($active ? ' aria-current="page"' : "") .
                    ">" .
                    $label .
                    "</a>";
                $html .= $render_children($id) . "</li>";
            }
            return $html . "</ul>";
        };
        $output = '<nav class="wikipress-wiki-nav" aria-label="' . esc_attr__("Wiki pages", "wikipress") . '">';
        $output .= $render_children(0);
        return $output . "</nav>";
    }
}
