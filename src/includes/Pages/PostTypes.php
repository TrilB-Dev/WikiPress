<?php
/**
 * PostTypes class for registering plugin post types.
 *
 * @package WikiPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
namespace WikiPress\Includes\Pages;

use WikiPress\Includes\Core\PostType;

if (!defined("ABSPATH")) {
    exit();
}

final class PostTypes {
    /**
     * Register all page-layer post types.
     *
     * @return void
     * @since 1.0.0
     */
    public static function register(): void {
        self::wiki_posttype();
        self::wiki_page_posttype();
    }

    /**
     * Register the core WikiPress mod post type.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function wiki_posttype(): bool {
        return PostType::create("wp_wiki", [
            "name" => __("Wikis", "wikipress"),
            "singular_name" => __("Wiki", "wikipress"),
            "description" => __("Wikis managed by WikiPress.", "wikipress"),
            "supports" => ["title", "excerpt", "thumbnail", "author", "revisions", "custom-fields"],
            "taxonomies" => ["wp_wiki_category", "wp_wiki_tag"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 20,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "wiki"],
            "capability_type" => "post",
            "map_meta_cap" => true,
            "meta" => [
                "_wp_wiki_logo" => [
                    "type" => "string",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "sanitize_text_field",
                ],
                "_wp_wiki_navigation_position" => [
                    "type" => "string",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "sanitize_key",
                ],
                "_wp_wiki_internal_wiki" => [
                    "type" => "boolean",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "rest_sanitize_boolean",
                ],
                "_wp_wiki_permalink_override" => [
                    "type" => "boolean",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "rest_sanitize_boolean",
                ],
                "_wp_wiki_permalink" => [
                    "type" => "string",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "sanitize_text_field",
                ],
                "_wp_nav_menu_location" => [
                    "type" => "string",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "sanitize_key",
                ],
                "_wp_nav_menu_id" => [
                    "type" => "integer",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "absint",
                ],
            ],
        ]);
    }
    /**
     * Register the core WikiPress wiki page post type.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function wiki_page_posttype(): bool {
        return PostType::create("wp_wiki_page", [
            "name" => __("Wiki Pages", "wikipress"),
            "singular_name" => __("Wiki Page", "wikipress"),
            "description" => __("Wiki page manager for WikiPress.", "wikipress"),
            "supports" => [
                "title",
                "editor",
                "excerpt",
                "thumbnail",
                "revisions",
                "author",
                "trackbacks",
                "page-attributes",
                "post-formats",
                "custom-fields",
                "comments",
            ],
            "taxonomies" => ["wp_wiki_page_category", "wp_wiki_page_tag"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 20,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "page"],
            "capability_type" => "post",
            "map_meta_cap" => true,
            "meta" => [
                "_wp_wiki_parent" => [
                    "type" => "integer",
                    "single" => true,
                    "show_in_rest" => true,
                    "sanitize_callback" => "absint",
                ],
            ],
        ]);
    }
}
