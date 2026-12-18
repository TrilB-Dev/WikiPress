<?php
/**
 * Wiki Archive class.
 *
 * @package WikiPress
 * @subpackage wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;
if (!defined("ABSPATH")) {
    exit();
}

final class WikiArchive {
    /**
     * Render the wiki archive.
     *
     * @param string $layout Layout type ('cards' or 'list').
     * @param int $limit Number of wikis to display.
     * @return string HTML output of the wiki archive.
     * @since 1.0.0
     */
    public static function render($layout = "cards", $limit = 12): string {
        if (is_array($layout)) {
            $limit = isset($layout["limit"]) ? (int) $layout["limit"] : 12;
            $group_by = isset($layout["group_by"]) ? (string) $layout["group_by"] : "none";
            $folder_taxonomy = isset($layout["folder_taxonomy"]) ? (string) $layout["folder_taxonomy"] : "";
            $layout = isset($layout["layout"]) ? (string) $layout["layout"] : "cards";
        }

        $group_by = isset($group_by) && "folders" === strtolower($group_by) ? "folders" : "none";
        $folder_taxonomy = isset($folder_taxonomy) ? sanitize_key($folder_taxonomy) : "";
        $layout = "list" === strtolower((string) $layout) ? "list" : "cards";
        $limit = max(1, min(100, (int) $limit));

        $wikis = get_posts([
            "post_type" => "wp_wiki",
            "post_status" => "publish",
            "posts_per_page" => $limit,
            "orderby" => "title",
            "order" => "ASC",
        ]);

        $output = '<div class="wikipress-wiki-archive wikipress-wiki-archive-' . esc_attr($layout) . '">';
        if (empty($wikis)) {
            $output .= "<p>" . esc_html__("No wikis found.", "wikipress") . "</p>";
            return $output . "</div>";
        }

        $render_card = static function ($wiki, $heading = "h2") {
            $html = '<article class="wikipress-wiki-card">';
            $html .=
                "<" .
                $heading .
                '><a href="' .
                esc_url(get_permalink($wiki)) .
                '">' .
                esc_html(get_the_title($wiki)) .
                "</a></" .
                $heading .
                ">";
            $excerpt = get_the_excerpt($wiki);
            if ("" !== $excerpt) {
                $html .= '<div class="wikipress-wiki-excerpt">' . wp_kses_post($excerpt) . "</div>";
            }
            return $html . "</article>";
        };

        // Folder grouping requires a registered taxonomy associated with Wikis.
        if ("folders" === $group_by && $folder_taxonomy && is_object_in_taxonomy("wp_wiki", $folder_taxonomy)) {
            $groups = [];
            $ungrouped = [];
            foreach ($wikis as $wiki) {
                $terms = get_the_terms($wiki->ID, $folder_taxonomy);
                if (is_wp_error($terms) || empty($terms)) {
                    $ungrouped[] = $wiki;
                    continue;
                }
                foreach ($terms as $term) {
                    $groups[$term->term_id]["term"] = $term;
                    $groups[$term->term_id]["wikis"][] = $wiki;
                }
            }
            uasort($groups, static function ($a, $b) {
                return strcasecmp($a["term"]->name, $b["term"]->name);
            });
            foreach ($groups as $group) {
                $term = $group["term"];
                $output .= '<section class="wikipress-wiki-folder">';
                $output .= '<h2 class="wikipress-wiki-folder-heading">' . esc_html($term->name) . "</h2>";
                if ("" !== $term->description) {
                    $output .=
                        '<div class="wikipress-wiki-folder-description">' . wp_kses_post($term->description) . "</div>";
                }
                $output .= '<div class="wikipress-wiki-folder-items-' . esc_attr($layout) . '">';
                foreach ($group["wikis"] as $wiki) {
                    $output .= $render_card($wiki, "h3");
                }
                $output .= "</div></section>";
            }
            if ($ungrouped) {
                $output .=
                    '<section class="wikipress-wiki-folder"><h2 class="wikipress-wiki-folder-heading">' .
                    esc_html__("Other Wikis", "wikipress") .
                    "</h2>";
                $output .= '<div class="wikipress-wiki-folder-items-' . esc_attr($layout) . '">';
                foreach ($ungrouped as $wiki) {
                    $output .= $render_card($wiki, "h3");
                }
                $output .= "</div></section>";
            }
        } else {
            foreach ($wikis as $wiki) {
                $output .= $render_card($wiki);
            }
        }
        return $output . "</div>";
    }
}
