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

        $output = '<main class="wikipress-wiki-page">';
        $output .= "<h1>" . esc_html(get_the_title($page)) . "</h1>";
        $output .=
            '<div class="wikipress-wiki-page-content">' . apply_filters("the_content", $page->post_content) . "</div>";
        return $output . "</main>";
    }
}
