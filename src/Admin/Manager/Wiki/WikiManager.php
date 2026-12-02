<?php
/**
 * Base manager for WikiPress mod admin screens.
 *
 * @package WikiPress
 * @subpackage Admin\Manager\Wiki
 * @since 1.0.0
 */
namespace WikiPress\Admin\Manager\Wiki;

use WikiPress\Admin\Manager\Manager;
use WikiPress\Assets\Assets;
use WikiPress\Includes\Functions\Helpers\PermissionHelper;
use WikiPress\Includes\Functions\Helpers\RequestHelper;
use WikiPress\Includes\Functions\Admin\FunctionsWiki;
use WikiPress\Includes\Functions\Helpers\SanitizationHelper;
use WikiPress\Includes\Functions\Helpers\FormFieldHelper;
use WikiPress\Includes\Functions\Helpers\AlertHelper;
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;
use WikiPress\Includes\Functions\Helpers\PostHelper;
use WikiPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

class WikiManager extends Manager {
    /**
     * The Page variable.
     *
     * @since 1.0.0
     * @access protected
     * @var string $page
     */
    protected string $page;

    /**
     * The functions mod handler instance used for admin-post actions.
     *
     * @since 1.0.0
     * @var FunctionsWiki|null
     */
    private ?FunctionsWiki $functions_wiki = null;

    /**
     * Supported mod tabs.
     *
     * @var array<int, string>
     * @since 1.0.0
     */
    protected array $tabs;

    /**
     * Initialize the mod manager.
     *
     * @since 1.0.0
     */
    public function __construct() {
        /**
         * Mod Manager Page
         * Initializes the mod manager page and its tabs.
         *
         * @since 1.0.0
         */
        $this->page = "wiki-manager";
        /**
         * Supported mod tabs.
         *
         * @since 1.0.0
         */
        $this->tabs = ["dashboard", "wikis", "wiki-pages", "categories", "tags"];
        /**
         * Register actions for Mod Manager.
         *
         * @since 1.0.0
         */
        $this->register_actions();
        /**
         * Register the assets for the Mod Manager.
         *
         * When the plugin bootstrap has not yet defined the asset URL constant,
         * we still want unit tests to exercise the REST registration without
         * tripping a fatal asset bootstrap error.
         *
         * @since 1.0.0
         */

        $this->register_assets(new Assets());
    }
    /**
     * Register the mod manager admin-post handlers used by taxonomy forms.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_actions(): void {
        $this->functions_wiki = $this->functions_wiki ?? new FunctionsWiki();

        DataTablesHelper::register_ajax(
            "wikipress_wikis_table",
            function (array $request): array {
                return DataTablesHelper::server_response(
                    [
                        "source" => "post",
                        "post_type" => "wp_wiki",
                        "post_status" => "any",
                        "nonce_action" => "wikipress_wikis_table",
                        "nonce_name" => "nonce",
                        "capability" => "wikipress_manager_wiki_view",
                        "query_args" => [
                            "orderby" => "title",
                            "order" => "ASC",
                        ],
                        "columns" => [
                            [
                                "field" => "checkbox",
                                "data" => "checkbox",
                                "title" => "",
                                "searchable" => false,
                                "orderable" => false,
                            ],
                            [
                                "field" => "post_title",
                                "data" => "name",
                                "title" => __("Name", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "post_author",
                                "data" => "author",
                                "title" => __("Author", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "pages",
                                "data" => "pages",
                                "title" => __("Pages", "wikipress"),
                                "searchable" => false,
                                "orderable" => true,
                            ],
                            [
                                "field" => "actions",
                                "data" => "actions",
                                "title" => __("Actions", "wikipress"),
                                "searchable" => false,
                                "orderable" => false,
                            ],
                        ],
                        "row_callback" => static function (array $row, \WP_Post $wiki): array {
                            $author = get_userdata($wiki->post_author);
                            $initial = strtoupper(substr(get_the_title($wiki), 0, 1));
                            $page_count = PostHelper::count_pages($wiki->ID, "wp_wiki_page", "any", "_wp_wiki_parent");

                            $row["checkbox"] =
                                '<input type="checkbox" class="form-check-input wikipress-row-checkbox" name="wiki_ids[]" value="' .
                                esc_attr((string) $wiki->ID) .
                                '" aria-label="' .
                                esc_attr(sprintf(__("Select wiki %s", "wikipress"), get_the_title($wiki))) .
                                '" />';
                            $row["name"] =
                                '<div class="fw-semibold">' .
                                esc_html(get_the_title($wiki)) .
                                '</div><div class="small text-secondary">' .
                                esc_html($wiki->post_name) .
                                "</div>";
                            $row["author"] = esc_html(
                                $author ? $author->display_name : __("Unknown owner", "wikipress"),
                            );
                            $row["pages"] = (string) $page_count;
                            $row["actions"] =
                                '<div class="btn-group" role="group" aria-label="' .
                                esc_attr__("Wiki actions", "wikipress") .
                                '">' .
                                FormFieldHelper::button(FAHelper::faicon("pen-to-square"), [
                                    "href" => admin_url(
                                        "admin.php?page=wikipress&group=wiki-manager&tab=wikis&view=table&wiki_id=" .
                                            absint($wiki->ID),
                                    ),
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary btn-sm",
                                ]) .
                                FormFieldHelper::button(FAHelper::faicon("file-lines"), [
                                    "href" => admin_url(
                                        "admin.php?page=wikipress&group=wiki-manager&tab=wiki-pages&wiki=" .
                                            absint($wiki->ID),
                                    ),
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary btn-sm",
                                ]) .
                                FormFieldHelper::button(FAHelper::faicon("trash"), [
                                    "type" => "button",
                                    "class" => "btn btn-outline-danger btn-sm",
                                    "data-bs-toggle" => "modal",
                                    "data-bs-target" => "#wikipress-actions-modal",
                                    "data-wikipress-action" => "delete-wiki",
                                    "data-wiki-id" => absint($wiki->ID),
                                    "data-wiki-title" => get_the_title($wiki),
                                    "data-wiki-pages-count" => $page_count,
                                    "data-wiki-nonce" => wp_create_nonce("wikipress_delete_wiki"),
                                ]) .
                                "</div>";
                            return $row;
                        },
                    ],
                    $request,
                );
            },
            [
                "nonce_action" => "wikipress_wikis_table",
                "nonce_name" => "nonce",
                "nonce" => true,
                "capability" => "wikipress_manager_wiki_view",
            ],
        );

        DataTablesHelper::register_ajax(
            "wikipress_wiki_pages_table",
            function (array $request): array {
                $wiki_id = absint($request["wiki_id"] ?? 0);
                $query_args = [
                    "orderby" => "title",
                    "order" => "ASC",
                ];
                if ($wiki_id > 0) {
                    $query_args["post_parent"] = $wiki_id;
                } else {
                    return DataTablesHelper::server_response(
                        [
                            "source" => "post",
                            "post_type" => "wp_wiki_page",
                            "post_status" => "any",
                            "nonce_action" => "wikipress_wiki_pages_table",
                            "nonce_name" => "nonce",
                            "capability" => "wikipress_manager_wiki_page_view",
                            "query_args" => [
                                "post__in" => [0],
                            ],
                            "columns" => [],
                        ],
                        $request,
                    );
                }

                return DataTablesHelper::server_response(
                    [
                        "source" => "post",
                        "post_type" => "wp_wiki_page",
                        "post_status" => "any",
                        "nonce_action" => "wikipress_wiki_pages_table",
                        "nonce_name" => "nonce",
                        "capability" => "wikipress_manager_wiki_page_view",
                        "query_args" => $query_args,
                        "columns" => [
                            [
                                "field" => "checkbox",
                                "data" => "checkbox",
                                "title" => "",
                                "searchable" => false,
                                "orderable" => false,
                            ],
                            [
                                "field" => "post_title",
                                "data" => "title",
                                "title" => __("Title", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "post_author",
                                "data" => "author",
                                "title" => __("Author", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "post_modified",
                                "data" => "date",
                                "title" => __("Date", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "post_status",
                                "data" => "status",
                                "title" => __("Status", "wikipress"),
                                "searchable" => true,
                                "orderable" => true,
                            ],
                            [
                                "field" => "actions",
                                "data" => "actions",
                                "title" => __("Actions", "wikipress"),
                                "searchable" => false,
                                "orderable" => false,
                            ],
                        ],
                        "row_callback" => static function (array $row, \WP_Post $wiki_page): array {
                            $author = get_userdata($wiki_page->post_author);
                            $published = get_the_date("", $wiki_page);
                            $modified = get_the_modified_date("", $wiki_page);
                            $date_type =
                                $modified === $published
                                    ? __("Published", "wikipress")
                                    : __("Last Modified", "wikipress");
                            $date_value = $modified === $published ? $published : $modified;

                            $row["checkbox"] =
                                '<input type="checkbox" class="form-check-input wikipress-row-checkbox" name="wiki_page_ids[]" value="' .
                                esc_attr((string) $wiki_page->ID) .
                                '" aria-label="' .
                                esc_attr(sprintf(__("Select wiki page %s", "wikipress"), get_the_title($wiki_page))) .
                                '" />';
                            $row["title"] =
                                '<div class="fw-semibold">' . esc_html(get_the_title($wiki_page)) . "</div>";
                            $row["author"] = esc_html(
                                $author ? $author->display_name : __("Unknown owner", "wikipress"),
                            );
                            $row["date"] =
                                '<div class="small">' .
                                esc_html($date_type) .
                                "<br>" .
                                esc_html($date_value) .
                                "</div>";
                            $row["status"] = esc_html(ucfirst($wiki_page->post_status));
                            $row["actions"] =
                                '<div class="btn-group" role="group" aria-label="' .
                                esc_attr__("Wiki page actions", "wikipress") .
                                '">' .
                                FormFieldHelper::button(FAHelper::faicon("pen-to-square"), [
                                    "href" => admin_url("post.php?action=edit&post=" . absint($wiki_page->ID)),
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary btn-sm",
                                ]) .
                                FormFieldHelper::button(FAHelper::faicon("trash"), [
                                    "type" => "button",
                                    "class" => "btn btn-outline-danger btn-sm",
                                    "data-bs-toggle" => "modal",
                                    "data-bs-target" => "#wikipress-actions-modal",
                                    "data-wikipress-action" => "delete-wiki-page",
                                    "data-wiki-id" => absint($wiki_page->post_parent),
                                    "data-wiki-page-id" => absint($wiki_page->ID),
                                    "data-wiki-page-title" => get_the_title($wiki_page),
                                    "data-wiki-nonce" => wp_create_nonce("wikipress_delete_wiki_page"),
                                ]) .
                                "</div>";
                            return $row;
                        },
                    ],
                    $request,
                );
            },
            [
                "nonce_action" => "wikipress_wiki_pages_table",
                "nonce_name" => "nonce",
                "nonce" => true,
                "capability" => "wikipress_manager_wiki_page_view",
            ],
        );

        //add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action("admin_post_wikipress_save_wiki", [$this->functions_wiki, "save_wiki"]);
        add_action("admin_post_wikipress_delete_wiki", [$this->functions_wiki, "delete_wiki"]);
        add_action("admin_post_wikipress_create_wiki_page", [$this->functions_wiki, "create_wiki_page"]);
        add_action("admin_post_wikipress_save_wiki_page", [$this->functions_wiki, "save_wiki_page"]);
        add_action("admin_post_wikipress_delete_wiki_page", [$this->functions_wiki, "delete_wiki_page"]);
        add_action("admin_post_wikipress_save_tags", [$this->functions_wiki, "save_tags"]);
        add_action("admin_post_wikipress_delete_tags", [$this->functions_wiki, "delete_tags"]);
        add_action("admin_post_wikipress_save_categories", [$this->functions_wiki, "save_categories"]);
        add_action("admin_post_wikipress_delete_categories", [$this->functions_wiki, "delete_categories"]);
    }
    /**
     * Register the assets for the mod manager.
     *
     * @param Assets $assets Assets instance.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        $wiki_assets = $this->assets("wiki");
        $assets->register_group("wiki-manager", $wiki_assets);
        DataTablesHelper::register_assets($assets, "group", "wiki-manager");
        DataTablesHelper::register_assets($assets, "tab", "wikis");
        DataTablesHelper::register_assets($assets, "tab", "wiki-pages");
    }
    /**
     * Render the mod manager shell.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(string $tab = "", string $form = ""): void {
        $tab =
            "" !== $tab
                ? SanitizationHelper::key($tab, "dashboard")
                : SanitizationHelper::key(wp_unslash($_GET["tab"] ?? "dashboard"), "dashboard");
        $tab = $this->normalize_tab($tab);
        $form = $this->normalize_form_state($form);
        if ("" === $form) {
            $form = $this->normalize_form_state(RequestHelper::get_key("form", ""));
        }
        $capabilities = [
            "dashboard" => "wikipress_manager_dashboard",
            "wikis" => "wikipress_manager_wiki_view",
            "wiki-pages" => "wikipress_manager_wiki_page_view",
            "tags" => "wikipress_manager_tags_view",
            "categories" => "wikipress_manager_categories_view",
        ];

        if (!PermissionHelper::can($capabilities[$tab] ?? "wikipress_manager_dashboard")) {
            wp_die(esc_html__("You are not authorized to access this WikiPress screen.", "wikipress"));
        }

        $this->header($this->title($tab));
        $this->render_tab_content($tab, $form);
        $this->footer();
    }

    /**
     * Render the content for a specific tab.
     *
     * @param string $tab Tab slug.
     * @return void
     * @since 1.0.0
     */
    public function render_tab_content(string $tab, string $form = ""): void {
        $tab = $this->normalize_tab($tab);
        $form = $this->normalize_form_state($form);

        $view_capabilities = [
            "dashboard" => ["wikipress_manager_dashboard_view"],
            "wikis" => ["wikipress_manager_wiki_view"],
            "wiki-pages" => ["wikipress_manager_wiki_page_view"],
            "categories" => ["wikipress_manager_categories_view"],
            "tags" => ["wikipress_manager_tags_view"],
        ];

        $can_view = true;
        foreach ($view_capabilities[$tab] ?? [] as $capability) {
            if (current_user_can("manage_options") || current_user_can($capability)) {
                continue;
            }

            $can_view = false;
            break;
        }

        if (!$can_view) {
            wp_die(esc_html__("You are not authorized to view these Mod Manager pages.", "wikipress"));
        }

        $screen = $this->get_tab_screen($tab);
        if (null === $screen) {
            return;
        }

        $screen_content = $screen;
        if ("mods" === $tab && in_array($form, ["new", "edit"], true) && $screen_content instanceof Mods) {
            $screen_content->render_page_content($form);
            return;
        }
        ?>

        <div class="wikipress-wiki-manager-tab-content" role="tabpanel">
            <?php $screen_content->render_page_content(); ?>
        </div>
        <?php
    }

    /**
     * Resolve the page renderer for a specific wiki manager tab.
     *
     * @param string $tab The tab slug.
     * @return object|null
     * @since 1.0.0
     */
    private function get_tab_screen(string $tab): ?object {
        switch ($tab) {
            case "dashboard":
                return new Dashboard();
            case "wikis":
            case "wiki-pages":
                return new Wikis();
            case "categories":
                return new Categories();
            case "tags":
                return new Tags();
            default:
                return new Dashboard();
        }
    }

    /**
     * Render the specific page content for a screen class.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        // Intentionally left for concrete screen classes.
    }

    /**
     * Normalize a route alias.
     *
     * @param string $tab Raw tab.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_tab(string $tab): string {
        $allowed = ["dashboard", "wikis", "wiki-pages", "categories", "tags"];

        if (in_array($tab, $allowed, true)) {
            return $tab;
        }
        return "dashboard";
    }

    /**
     * Normalize a managed form state to a supported value.
     *
     * @param string $value Raw form state.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_form_state(string $value): string {
        $normalized = sanitize_key($value);
        $allowed = ["new", "edit"];

        if (in_array($normalized, $allowed, true)) {
            return $normalized;
        }

        return "";
    }

    /**
     * Get the page title for a given tab.
     *
     * @param string $tab Tab slug.
     * @return string
     * @since 1.0.0
     */
    protected function title(string $tab): string {
        $labels = [
            "dashboard" => __("Wiki Manager - Dashboard", "wikipress"),
            "wikis" => __("Wiki Manager - Wikis", "wikipress"),
            "wiki-pages" => __("Wiki Manager - Wiki Pages", "wikipress"),
            "categories" => __("Wiki Manager - Categories", "wikipress"),
            "tags" => __("Wiki Manager - Tags", "wikipress"),
        ];

        return $labels[$tab] ?? $labels["dashboard"];
    }
}
