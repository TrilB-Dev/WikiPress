<?php
/**
 * Assets class for FontAwesome plugin.
 *
 * @package WikiPress\Includes\Plugins\FontAwesome\Assets
 */
namespace WikiPress\Includes\Plugins\FontAwesome\Assets;

use WikiPress\Assets\Assets as RootAssets;
use WikiPress\Includes\Functions\Helpers\LoaderHelper;
use WikiPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings as FontAwesomeSettings;
use WikiPress\Includes\Plugins\FontAwesome\Includes\IconPicker;

final class Assets extends RootAssets {
    /**
     * Registers the asset filters for the Font Awesome plugin.
     *
     * @since 1.0.0
     */
    public function register(): void {
        new LoaderHelper()
            ->register_component($this, [
                [
                    "type" => "filter",
                    "hook" => "wikipress_admin_assets",
                    "callback" => "register_admin_assets",
                    "accepted_args" => 2,
                ],
                [
                    "type" => "filter",
                    "hook" => "wikipress_frontend_assets",
                    "callback" => "register_frontend_assets",
                    "accepted_args" => 2,
                ],
            ])
            ->run();
        add_filter("script_loader_tag", [$this, "add_crossorigin_attribute"], 10, 3);
    }

    /**
     * Register Font Awesome asset definitions for the admin context.
     *
     * @param array  $assets The existing asset bundle.
     * @param string $context The current asset context.
     * @return array The updated asset bundle.
     */
    public function register_admin_assets(array $assets, string $context = "admin"): array {
        if ("admin" !== $context) {
            return $assets;
        }

        $type = FontAwesomeSettings::get_type();
        $kit_id = trim(FontAwesomeSettings::get_kit_id());
        $cdn_technology = FontAwesomeSettings::get_cdn_technology();

        if ("kit" === $type && "" !== $kit_id) {
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-kit",
                "src" => "https://kit.fontawesome.com/" . rawurlencode($kit_id) . ".js",
                "deps" => [],
                "version" => null,
                "in_footer" => false,
            ];
        } elseif ("cdn" === $type && "webfont" === $cdn_technology) {
            /**$assets['styles'][] = array(
                'handle' => 'wikipress-fontawesome-cdn-style',
                'src' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/fontawesome.min.css'
            );*/
            $assets["styles"][] = [
                "handle" => "wikipress-fontawesome-cdn-style",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/fontawesome.min.css",
            ];
            $assets["styles"][] = [
                "handle" => "wikipress-fontawesome-cdn-style-solid",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/solid.min.css",
                "deps" => ["wikipress-fontawesome-cdn-style"],
            ];
            $assets["styles"][] = [
                "handle" => "wikipress-fontawesome-cdn-style-brands",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/brands.min.css",
                "deps" => ["wikipress-fontawesome-cdn-style"],
            ];
        } elseif ("cdn" === $type && "svg" === $cdn_technology) {
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-cdn-svg",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/js/fontawesome.min.js",
                "in_footer" => true,
            ];
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-cdn-svg-inline",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/js/solid.min.js",
                "deps" => ["wikipress-fontawesome-cdn-svg"],
                "in_footer" => true,
            ];
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-cdn-svg-brands",
                "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/js/brands.min.js",
                "deps" => ["wikipress-fontawesome-cdn-svg"],
                "in_footer" => true,
            ];
        }

        $current_page = isset($_GET["page"]) ? sanitize_text_field(wp_unslash($_GET["page"])) : "";
        $current_group = isset($_GET["group"]) ? sanitize_text_field(wp_unslash($_GET["group"])) : "";
        $current_tab = isset($_GET["tab"]) ? sanitize_text_field(wp_unslash($_GET["tab"])) : "";

        if ("wikipress" === $current_page && "settings" === $current_group && "plugins" === $current_tab) {
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-plugin-settings",
                "src" => WIKIPRESS_PLUGINS_URL . "/FontAwesome/Assets/dist/js/admin.plugins.fontawesome.js",
                "deps" => ["wikipress-bootstrap"],
                "version" => WIKIPRESS_VERSION,
                "in_footer" => true,
            ];
        }

        if (FontAwesomeSettings::enable_icon_picker()) {
            $assets["styles"][] = [
                "handle" => "wikipress-fontawesome-icon-picker",
                "src" => WIKIPRESS_PLUGINS_URL . "/FontAwesome/Assets/dist/css/fontawesome.icon-picker.css",
                "deps" => ["wikipress-bootstrap"],
                "version" => WIKIPRESS_VERSION,
            ];
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-icon-picker",
                "src" => WIKIPRESS_PLUGINS_URL . "/FontAwesome/Assets/dist/js/fontawesome.icon-picker.js",
                "deps" => ["jquery"],
                "version" => WIKIPRESS_VERSION,
                "in_footer" => true,
                "localize" => [
                    "object_name" => "wikipress_fa_picker",
                    "data" => [
                        "ajax_url" => admin_url("admin-ajax.php"),
                        "nonce" => wp_create_nonce("wikipress_fontawesome_picker"),
                        "icons" => IconPicker::get_default_icon_catalog(),
                        "strings" => [
                            "search_placeholder" => __("Search icons...", "wikipress"),
                            "no_icons_found" => __("No icons found", "wikipress"),
                            "loading" => __("Loading...", "wikipress"),
                            "select_icon" => __("Select Icon", "wikipress"),
                            "close" => __("Close", "wikipress"),
                        ],
                    ],
                ],
            ];
        }

        return $assets;
    }

    /**
     * Register Font Awesome asset definitions for the frontend context.
     *
     * @param array  $assets The existing asset bundle.
     * @param string $context The current asset context.
     * @return array The updated asset bundle.
     */
    public function register_frontend_assets(array $assets, string $context = "frontend"): array {
        if ("frontend" !== $context) {
            return $assets;
        }

        $type = FontAwesomeSettings::get_type();
        $kit_id = trim(FontAwesomeSettings::get_kit_id());

        if ("kit" === $type && "" !== $kit_id) {
            $assets["scripts"][] = [
                "handle" => "wikipress-fontawesome-kit",
                "src" => "https://kit.fontawesome.com/" . rawurlencode($kit_id) . ".js",
                "deps" => [],
                "in_footer" => true,
            ];
            return $assets;
        }

        $assets["styles"][] = [
            "handle" => "wikipress-fontawesome-cdn-style",
            "src" => "https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7/css/fontawesome.min.css",
            "deps" => [],
            "version" => "7.0.0",
        ];
        $assets["scripts"][] = [
            "handle" => "wikipress-fontawesome-cdn-script",
            "src" => "https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7/js/fontawesome.min.js",
            "deps" => [],
            "version" => "7.0.0",
            "in_footer" => true,
        ];

        return $assets;
    }
    /**
     * Add crossorigin attribute to the script tag
     */
    public function add_crossorigin_attribute($tag, $handle, $src) {
        if ("wikipress-fontawesome-kit" === $handle) {
            // Add crossorigin="anonymous" safely
            $tag = '<script src="' . esc_url($src) . '" crossorigin="anonymous"></script>' . "\n";
        }
        return $tag;
    }
}
