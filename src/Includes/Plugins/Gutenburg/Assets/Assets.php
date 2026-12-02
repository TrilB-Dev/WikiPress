<?php
/**
 * Gutenberg assets for the WikiPress Gutenberg plugin.
 *
 * @package WikiPress
 * @since 1.0.0
 */
namespace WikiPress\Includes\Plugins\Gutenburg\Assets;

use WikiPress\Includes\Functions\Helpers\LoaderHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class Assets {
    /**
     * Script handle for the Gutenberg wiki page meta script.
     *
     * @var string
     * @since 1.0.0
     */
    public const SCRIPT_HANDLE = "wikipress-gutenburg-wiki-page-meta";
    /**
     * Loader helper instance.
     *
     * @var LoaderHelper
     * @since 1.0.0
     */
    private LoaderHelper $loader;
    /**
     * Constructor.
     *
     * @param LoaderHelper|null $loader Loader helper instance.
     * @since 1.0.0
     */
    public function __construct(?LoaderHelper $loader = null) {
        $this->loader = $loader ?? new LoaderHelper();
    }
    /**
     * Registers the assets component with the loader.
     *
     * @since 1.0.0
     */
    public function register(): void {
        $this->loader
            ->register_component($this, [
                [
                    "type" => "action",
                    "hook" => "enqueue_block_editor_assets",
                    "callback" => "enqueue_editor_assets",
                ],
            ])
            ->run();
    }

    /**
     * Enqueues the editor assets for the Gutenberg wiki page meta script.
     *
     * @since 1.0.0
     */
    public function enqueue_editor_assets(): void {
        $screen = function_exists("get_current_screen") ? get_current_screen() : null;
        if (!$screen || "wp_wiki_page" !== $screen->post_type) {
            return;
        }

        $post_id = isset($_GET["post"]) ? absint($_GET["post"]) : 0;
        $post = $post_id > 0 ? get_post($post_id) : null;

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            WIKIPRESS_PLUGINS_URL . "/Gutenburg/Assets/dist/js/admin.gutenburg.js",
            [
                "wp-plugins",
                "wp-edit-post",
                "wp-editor",
                "wp-components",
                "wp-element",
                "wp-data",
                "wp-core-data",
                "wp-i18n",
            ],
            WIKIPRESS_VERSION,
            true,
        );

        $wikis = get_posts([
            "post_type" => "wp_wiki",
            "post_status" => "any",
            "posts_per_page" => -1,
            "orderby" => "title",
            "order" => "ASC",
        ]);

        $wiki_options = [];
        foreach ($wikis as $wiki) {
            $wiki_options[] = [
                "label" => $wiki->post_title,
                "value" => (string) $wiki->ID,
            ];
        }

        wp_localize_script(self::SCRIPT_HANDLE, "wikipressGutenbergWikiPage", [
            "wikis" => $wiki_options,
            "metaKey" => \WikiPress\Includes\Functions\Helpers\PermalinkHelper::OVERRIDE_META,
            "parentId" => $post instanceof \WP_Post ? (int) $post->post_parent : 0,
            "pagesUrl" => add_query_arg(
                [
                    "page" => "wikipress",
                    "group" => "wiki-manager",
                    "tab" => "wiki-pages",
                ],
                admin_url("admin.php"),
            ),
            "createPageUrl" => add_query_arg(
                [
                    "action" => "wikipress_create_wiki_page",
                    "wikipress_wiki_id" => $post instanceof \WP_Post ? (int) $post->post_parent : 0,
                    "wikipress_wiki_nonce" => wp_create_nonce("wikipress_create_wiki_page"),
                ],
                admin_url("admin-post.php"),
            ),
        ]);
    }
}
