<?php
/**
 * WikiPage class for handling wiki page functionality.
 *
 * @package WikiPress
 * @subpackage Public\Wiki
 * @since 1.0.0
 */
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}
final class WikiPage {
    /**
     * Initialize the wiki page functionality.
     *
     * @return void
     * @since 1.0.0
     */
    public static function init(): void {
        // Initialization code for wiki pages can go here.
    }
    /**
     * Render the wiki page content.
     *
     * @param int|array $wiki_id Wiki ID or array of options.
     * @param int $page_id Page ID.
     * @return string HTML output.
     * @since 1.0.0
     */
    public static function render($wiki_id = 0, $page_id = 0): string {
        $layout = Wiki::layout();
        if (is_array($wiki_id)) {
            $page_id = isset($wiki_id["page_id"]) ? (int) $wiki_id["page_id"] : $page_id;
            $wiki_id = isset($wiki_id["wiki_id"]) ? (int) $wiki_id["wiki_id"] : 0;
        }

        $wiki_id = absint($wiki_id);
        $page_id = absint($page_id);
        if ($page_id <= 0) {
            $current = get_queried_object();
            if ($current && "wp_wiki_page" === $current->post_type) {
                $page_id = (int) $current->ID;
            }
        }

        if ($page_id <= 0 && $wiki_id > 0) {
            $page = get_posts([
                "post_type" => "wp_wiki_page",
                "post_status" => "publish",
                "posts_per_page" => 1,
                "meta_key" => "_wp_wiki_parent",
                "meta_value" => $wiki_id,
                "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            ]);
            if (empty($page)) {
                $page = get_posts([
                    "post_type" => "wp_wiki_page",
                    "post_status" => "publish",
                    "post_parent" => $wiki_id,
                    "posts_per_page" => 1,
                    "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
                ]);
            }
            $page_id = !empty($page) ? (int) $page[0]->ID : 0;
        }

        if ($page_id <= 0) {
            return "";
        }
        $page = get_post($page_id);
        if (!$page || "wp_wiki_page" !== $page->post_type || "publish" !== $page->post_status) {
            return "";
        }

        $layout = Wiki::layout();
        $output = '<main class="wikipress-wiki-page">';
        if (!empty($layout["page_show_title"])) {
            $output .= "<h1>" . esc_html(get_the_title($page)) . "</h1>";
        }
        if (!empty($layout["show_breadcrumbs"])) {
            $output .= '<nav class="wikipress-wiki-breadcrumbs" aria-label="' .
                esc_attr__("Breadcrumb", "wikipress") . '">';
            $output .= '<span>' . esc_html(get_the_title($wiki_id)) . '</span>';
            $output .= ' / <span>' . esc_html(get_the_title($page)) . '</span>';
            $output .= '</nav>';
        }
        if (!empty($layout["show_last_updated"])) {
            $output .= '<p class="wikipress-wiki-last-updated">' .
                esc_html(sprintf(__("Last updated: %s", "wikipress"), get_the_modified_date("", $page))) .
                '</p>';
        }
        if (!empty($layout["show_author"])) {
            $author = get_the_author_meta("display_name", $page->post_author);
            $output .= '<p class="wikipress-wiki-author">' .
                esc_html(sprintf(__("Author: %s", "wikipress"), $author)) .
                '</p>';
        }
        if (!empty($layout["show_reading_time"])) {
            $words = str_word_count(wp_strip_all_tags($page->post_content));
            $wpm = max(1, absint($layout["reading_time_wpm"]));
            $minutes = max(1, (int) ceil($words / $wpm));
            $output .= '<p class="wikipress-wiki-reading-time">' .
                esc_html(sprintf(__("%d min read", "wikipress"), $minutes)) .
                '</p>';
        }
        if (!empty($layout["page_show_toc"])) {
            $headings = preg_match_all('/<h([2-6])[^>]*>(.*?)<\\/h\\1>/i', $page->post_content, $matches);
            if ($headings && !empty($matches[0])) {
                $output .= '<nav class="wikipress-wiki-toc" aria-label="' . esc_attr__("Table of contents", "wikipress") . '"><ol>';
                for ($index = 0; $index < count($matches[0]); $index++) {
                    $heading_level = absint($matches[1][$index]);
                    if ($heading_level < absint($layout["toc_min_level"]) || $heading_level > absint($layout["toc_max_level"])) {
                        continue;
                    }
                    $heading_text = wp_strip_all_tags($matches[2][$index]);
                    $output .= '<li><span>' . esc_html($heading_text) . '</span></li>';
                }
                $output .= '</ol></nav>';
            }
        }
        $output .=
            '<div class="wikipress-wiki-page-content">' . apply_filters("the_content", $page->post_content) . "</div>";
        if (!empty($layout["page_show_navigation"])) {
            $siblings = get_posts([
                "post_type" => "wp_wiki_page",
                "post_status" => "publish",
                "post_parent" => (int) $page->post_parent,
                "posts_per_page" => -1,
                "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            ]);
            if (!empty($siblings)) {
                $index = 0;
                foreach ($siblings as $position => $sibling) {
                    if ((int) $sibling->ID === (int) $page->ID) {
                        $index = (int) $position;
                        break;
                    }
                }
                $output .= '<nav class="wikipress-wiki-page-navigation">';
                if (isset($siblings[$index - 1])) {
                    $output .= '<a rel="prev" href="' . esc_url(get_permalink($siblings[$index - 1])) . '">' .
                        esc_html(get_the_title($siblings[$index - 1])) . '</a>';
                }
                if (isset($siblings[$index + 1])) {
                    $output .= '<a rel="next" href="' . esc_url(get_permalink($siblings[$index + 1])) . '">' .
                        esc_html(get_the_title($siblings[$index + 1])) . '</a>';
                }
                $output .= '</nav>';
            }
        }
        if (!empty($layout["show_related_pages"])) {
            $related = get_posts([
                "post_type" => "wp_wiki_page",
                "post_status" => "publish",
                "post_parent" => (int) $page->post_parent,
                "posts_per_page" => max(1, absint($layout["related_pages_count"])),
                "exclude" => [(int) $page->ID],
            ]);
            if (!empty($related)) {
                $output .= '<aside class="wikipress-wiki-related"><h2>' .
                    esc_html__("Related pages", "wikipress") . '</h2><ul>';
                foreach ($related as $related_page) {
                    $output .= '<li><a href="' . esc_url(get_permalink($related_page)) . '">' .
                        esc_html(get_the_title($related_page)) . '</a></li>';
                }
                $output .= '</ul></aside>';
            }
        }
        return $output . "</main>";
    }
}
