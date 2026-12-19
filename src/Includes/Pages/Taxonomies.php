<?php
/**
 * Taxonomies class for registering plugin taxonomies.
 *
 * @package WikiPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
namespace WikiPress\Includes\Pages;

use WikiPress\Includes\Core\Taxonomy;

if (!defined("ABSPATH")) {
    exit();
}

final class Taxonomies {
    /**
     * Register the page-layer taxonomies.
     *
     * @return void
     * @since 1.0.0
     */
    public static function register(): void {
        self::folder_taxonomy();
        self::tag_taxonomy();
        self::page_folder_taxonomy();
        self::page_tag_taxonomy();
    }

    /**
     * Get shared REST-visible term metadata fields.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function term_meta_fields(): array {
        return [
            "_wp_colour" => [
                "type" => "string",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "sanitize_hex_color",
            ],
            "_wp_icon" => [
                "type" => "string",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "sanitize_key",
            ],
            "_wp_sort_order" => [
                "type" => "integer",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "absint",
            ],
            "_wp_enabled" => [
                "type" => "boolean",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "rest_sanitize_boolean",
            ],
            "_wp_wiki_id" => [
                "type" => "integer",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "absint",
            ],
        ];
    }

    /**
     * Register the mod group taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function folder_taxonomy(): bool {
        if (taxonomy_exists("wp_wiki_folder")) {
            return false;
        }

        return Taxonomy::create("wp_wiki_folder", [
            "name" => __("Folders", "wikipress"),
            "singular_name" => __("Folder", "wikipress"),
            "description" => __("Folders used to organize wikis.", "wikipress"),
            "post_type" => ["wp_wiki"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "folder"],
            "meta" => array_merge(
                self::term_meta_fields(),
                [
                    "_wp_wiki_folder_image" => [
                        "type" => "integer",
                        "single" => true,
                        "show_in_rest" => true,
                        "sanitize_callback" => "absint",
                    ],
                ]
            ),
        ]);
    }

    /**
     * Register the mod tag taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function tag_taxonomy(): bool {
        if (taxonomy_exists("wp_wiki_tag")) {
            return false;
        }

        return Taxonomy::create("wp_wiki_tag", [
            "name" => __("Wiki Tags", "wikipress"),
            "singular_name" => __("Wiki Tag", "wikipress"),
            "description" => __("Tags used to describe wikis.", "wikipress"),
            "post_type" => ["wp_wiki"],
            "hierarchical" => false,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "tag"],
            "meta" => self::term_meta_fields(),
        ]);
    }

    /**
     * Register wiki-page folders.
     *
     * @return bool
     */
    private static function page_folder_taxonomy(): bool {
        if (taxonomy_exists("wp_wiki_page_folder")) {
            return true;
        }

        return Taxonomy::create("wp_wiki_page_folder", [
            "name" => __("Wiki Page Folders", "wikipress"),
            "singular_name" => __("Wiki Page Folder", "wikipress"),
            "description" => __("Folders used to organize wiki pages.", "wikipress"),
            "post_type" => ["wp_wiki_page"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "wiki-page-folder"],
            "meta" => self::term_meta_fields(),
        ]);
    }

    /**
     * Register wiki-page tags.
     *
     * @return bool
     */
    private static function page_tag_taxonomy(): bool {
        if (taxonomy_exists("wp_wiki_page_tag")) {
            return true;
        }

        return Taxonomy::create("wp_wiki_page_tag", [
            "name" => __("Wiki Page Tags", "wikipress"),
            "singular_name" => __("Wiki Page Tag", "wikipress"),
            "description" => __("Tags used to describe wiki pages.", "wikipress"),
            "post_type" => ["wp_wiki_page"],
            "hierarchical" => false,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "wiki-page-tag"],
            "meta" => self::term_meta_fields(),
        ]);
    }
}
