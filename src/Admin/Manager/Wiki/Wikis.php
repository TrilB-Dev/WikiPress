<?php
/**
 * Wikis page renderer for the WikiPress admin.
 *
 * @since 1.0.0
 */
//prettier-ignore
namespace WikiPress\Admin\Manager\Wiki;

use WikiPress\Admin\Manager\Wiki\WikiManager;
use WikiPress\Includes\Functions\Helpers\AlertHelper;
use WikiPress\Includes\Functions\Helpers\FormFieldHelper;
use WikiPress\Includes\Functions\Helpers\PostHelper;
use WikiPress\Includes\Functions\Helpers\DataTablesHelper;
use WikiPress\Includes\Functions\Helpers\PermalinkHelper;
use WikiPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use WikiPress\Includes\Functions\Helpers\WPMediaHelper;

if (!defined("ABSPATH")) {
    exit(); // Exit if accessed directly.
}

class Wikis extends WikiManager {
    /**
     * Renders the content for the Wiki Wikis page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        $wiki_notice = isset($_GET["wikipress_notice"]) ? sanitize_key(wp_unslash($_GET["wikipress_notice"])) : "";
        $wiki_id = absint($_GET["wiki_id"] ?? ($_GET["wiki"] ?? 0));
        $wiki_page_id = 0;
        $action_type = "";
        $requested_view = isset($_GET["view"]) ? sanitize_key(wp_unslash($_GET["view"])) : "";
        $cookie_view = isset($_COOKIE["wikipress_wiki_view"])
            ? sanitize_key(wp_unslash($_COOKIE["wikipress_wiki_view"]))
            : "";
        $view = "" !== $requested_view
            ? $requested_view
            : (in_array($cookie_view, ["cards", "table"], true) ? $cookie_view : "cards");
        $view = in_array($view, ["cards", "table"], true) ? $view : "cards";
        if ("" !== $requested_view) {
            setcookie(
                "wikipress_wiki_view",
                $view,
                [
                    "expires" => time() + MONTH_IN_SECONDS,
                    "path" => "/",
                    "secure" => is_ssl(),
                    "httponly" => true,
                    "samesite" => "Lax",
                ]
            );
            $_COOKIE["wikipress_wiki_view"] = $view;
        }
        $wiki = $wiki_id > 0 ? get_post($wiki_id) : null;
        $wikis = get_posts([
            "post_type" => "wp_wiki",
            "post_status" => "any",
            "posts_per_page" => 25,
            "orderby" => "title",
            "order" => "ASC",
        ]);
        $title = $wiki instanceof \WP_Post ? $wiki->post_title : "";
        $slug = $wiki instanceof \WP_Post ? $wiki->post_name : "";
        $excerpt = $wiki instanceof \WP_Post ? $wiki->post_excerpt : "";
        $logo = $wiki instanceof \WP_Post ? get_post_meta($wiki->ID, "_wp_logo_id", true) : "";
        $logo_url = $logo ? wp_get_attachment_image_url($logo, "medium") : "";
        $author_avatar = $wiki instanceof \WP_Post ? get_avatar_url($wiki->post_author, ["size" => 64]) : "";
        $page_count =
            $wiki instanceof \WP_Post
                ? PostHelper::count_pages($wiki->ID, "wp_wiki_page", "any", "_wp_wiki_parent")
                : 0;

        $notice_messages = [
            "wiki_saved" => __("Wiki created successfully.", "wikipress"),
            "wiki_updated" => __("Wiki updated successfully.", "wikipress"),
            "wiki_deleted" => __("Wiki deleted successfully.", "wikipress"),
            "wiki_missing_title" => __("Please provide a wiki title before saving.", "wikipress"),
            "wiki_missing_id" => __("No wiki was selected to delete.", "wikipress"),
            "wiki_page_saved" => __("Wiki page created successfully.", "wikipress"),
            "wiki_page_updated" => __("Wiki page updated successfully.", "wikipress"),
            "wiki_page_deleted" => __("Wiki page deleted successfully.", "wikipress"),
            "wiki_page_missing_wiki" => __("The selected wiki could not be found.", "wikipress"),
            "wiki_page_missing_title" => __("Please provide a wiki page title before saving.", "wikipress"),
            "wiki_page_missing_id" => __("No wiki page was selected to delete.", "wikipress"),
            "wiki_error" => __("The wiki could not be saved. Please try again.", "wikipress"),
            "wiki_page_error" => __("The wiki page could not be saved. Please try again.", "wikipress"),
        ];

        if (isset($notice_messages[$wiki_notice])) {
            $notice_type = in_array(
                $wiki_notice,
                [
                    "wiki_saved",
                    "wiki_updated",
                    "wiki_deleted",
                    "wiki_page_saved",
                    "wiki_page_updated",
                    "wiki_page_deleted",
                ],
                true,
            )
                ? "success"
                : "error";
            echo AlertHelper::get_admin_notice($notice_messages[$wiki_notice], $notice_type);
        }
        ?>
		<div class="wikipress-wiki-page wikipress-wikis-page">
			<?php if ($_GET["tab"] === "wikis"): ?>
				<div class="card shadow-sm border-0 mb-4">
					<div class="card-body p-1">
						<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-4">
							<div>
								<h2 class="h2 mb-1">
									<?php esc_html_e("Wiki Manager", "wikipress"); ?>
								</h2>
								<p class="text-secondary mb-0">
									<?php esc_html_e("Create and manage the individual wikis.", "wikipress"); ?>
								</p>
							</div>
							<?php // prettier-ignore
							echo FormFieldHelper::button(
								FAHelper::faicon("plus") . " " . __("Create New Wiki", "wikipress"), 
								[
									"type" => "button",
									"class" => "btn btn-primary btn-sm",
									"raw" => true,
									"attributes" => [
										"data-bs-toggle" => "modal",
										"data-bs-target" => "#wikipress-wiki-modal",
									],
								]); ?>
						</div>
						<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
							<h3 class="h5 mb-0"></h3>
							<div class="btn-group" role="group" aria-label="<?php esc_attr_e("Wiki view toggle", "wikipress"); ?>">
								<a
									href="<?php echo esc_url(admin_url("admin.php?page=wikipress&group=wiki-manager&tab=wikis&view=cards")); ?>"
									class="btn btn-sm <?php echo "cards" === $view ? "btn-primary" : "btn-outline-secondary"; ?>"
								>
									<?php esc_html_e("Cards", "wikipress"); ?>
								</a>
								<a
									href="<?php echo esc_url(admin_url("admin.php?page=wikipress&group=wiki-manager&tab=wikis&view=table")); ?>"
									class="btn btn-sm <?php echo "table" === $view ? "btn-primary" : "btn-outline-secondary"; ?>"
								>
									<?php esc_html_e("Table", "wikipress"); ?>
								</a>
							</div>
						</div>
						<?php if ("cards" === $view): ?>
					</div>
				</div>
				<?php endif; ?>
				<?php if (empty($wikis)): ?>
					<div class="col-12">
						<div class="card border-0 shadow-sm">
							<div class="card-body p-4">
								<h2 class="h5">
									<?php esc_html_e("No Wikis created yet", "wikipress"); ?>
								</h2>
								<p class="text-secondary mb-3">
									<?php esc_html_e("Create your first Wiki to start organising your knowledge.", "wikipress"); ?>
								</p>
								<?php // prettier-ignore
									echo FormFieldHelper::button(
										FAHelper::faicon("plus") . " " . __("Create New Wiki", "wikipress"), 
										[
											"type" => "button",
											"class" => "btn btn-primary btn-sm",
											"raw" => true,
											"attributes" => [
												"data-bs-toggle" => "modal",
												"data-bs-target" => "#wikipress-wiki-modal",
											],
										]
									); 
								?>
							</div>
						</div>
					</div>
				<?php else: ?>
					<?php if ("table" === $view): ?>
						<?php $this->render_wiki_table($wikis); ?>
					<?php elseif ("cards" === $view): ?>
						<?php $this->render_wiki_cards($wikis); ?>
					<?php endif; ?>
				<?php endif; ?>
				<?php $this->render_wiki_modal($wiki_id > 0 ? get_post($wiki_id) : null); ?>
				<?php $this->render_actions_modal(); ?>
				<?php if ($wiki_id > 0 && isset($_GET["wiki_id"])): ?>
					<script>
						window.addEventListener('load', function () {
							var modalEl = document.getElementById('wikipress-wiki-modal');
							if ( modalEl && window.bootstrap && bootstrap.Modal) {
								new bootstrap.Modal(modalEl).show();
							}
						});
					</script>
				<?php endif; ?>
			<?php elseif ($_GET["tab"] === "wiki-pages"): ?>
				<div class="card shadow-sm border-0 mb-4">
					<div class="card-body p-1">
						<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-4">
							<div>
								<h2 class="h2 mb-1">
									<?php echo esc_html__("Wiki Pages", "wikipress"); ?>:
									<?php echo esc_html($wiki instanceof \WP_Post ? $wiki->post_title : __("Unknown Wiki", "wikipress")); ?>
								</h2>
								<p class="text-secondary mb-0"><?php esc_html_e("Create and manage the individual wikis.", "wikipress"); ?></p>
							</div>
                            <div class="btn-group" role="group" aria-label="<?php esc_attr_e("Wiki Page Actions", "wikipress"); ?>">
                                <?php // prettier-ignore
                                    echo FormFieldHelper::button(
                                        FAHelper::faicon("angles-left") . " " . __("Back to Wikis", "wikipress"), 
                                        [
                                            "type" => "button",
                                            "class" => "btn btn-outline-secondary btn-sm",
                                            "raw" => true,
                                            "href" => admin_url("admin.php?page=wikipress&group=wiki-manager&tab=wikis"),
                                        ]
                                    ); ?>
                                <?php // prettier-ignore
                                    echo FormFieldHelper::button(
                                        FAHelper::faicon("plus") . " " . __("Create New Page", "wikipress"), 
                                        [
                                            "type" => "button",
                                            "class" => "btn btn-primary btn-sm",
                                            "raw" => true,
                                            "href" => esc_url(
                                                add_query_arg(
                                                    [
                                                        "action" => "wikipress_create_wiki_page",
                                                        "wikipress_wiki_id" => absint($wiki_id),
                                                        "wikipress_wiki_nonce" => wp_create_nonce("wikipress_create_wiki_page"),
                                                    ],
                                                    admin_url("admin-post.php"),
                                                ),
                                            ),
                                        ]
                                    ); ?>
                            </div>
						</div>
						<?php // prettier-ignore
							$wiki_pages = [];
							if ($wiki_id > 0) {
								$wiki_pages = get_posts([
									"post_type" => "wp_wiki_page",
									"post_status" => "any",
									"post_parent" => $wiki_id,
									"posts_per_page" => -1,
									"orderby" => "title",
									"order" => "ASC",
								]);
							}
							$this->render_wiki_page_table($wiki_pages);
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
    }
    /**
     * Render the wiki list as cards.
     *
     * @param array $wikis Wiki posts.
     * @return void
     * @since 1.0.0
     */
    private function render_wiki_cards(array $wikis): void {
        ?>
		<div class="row g-4 p-3">
			<?php foreach ($wikis as $wiki): ?>
				<?php //prettier-ignore
					$author = get_userdata($wiki->post_author);
					$author->user_avatar_url = get_avatar_url($wiki->post_author, ["size" => 64]);
					$wiki->logo_url = get_post_meta($wiki->ID, "_wp_logo_url", true);
					$wiki->page_count =
						$wiki instanceof \WP_Post
							? PostHelper::count_pages($wiki->ID, "wp_wiki_page", "any", "_wp_wiki_parent")
							: 0;
					$wiki->creation_date = $wiki instanceof \WP_Post ? get_the_date("", $wiki) : "";
					$wiki->update_date = $wiki instanceof \WP_Post ? get_the_modified_date("", $wiki) : "";
					?>
				<div class="col-12 col-md-6 col-xl-4">
                    <article class="card wikipress-wiki-card text-start shadow-sm h-100 w-100">
                        <div class="card-header d-flex align-items-center justify-content-between gap-2">
                            <span class="fw-semibold">
                                <?php echo esc_html(get_the_title($wiki)); ?>
                            </span>
                            <span class="badge text-bg-<?php echo "publish" === $wiki->post_status
                                ? "success"
                                : "secondary"; ?>">
                                <?php echo esc_html(ucfirst($wiki->post_status)); ?>
                            </span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <?php if ($wiki->logo_url): ?>
                                <img src="<?php echo esc_url(
                                    $wiki->logo_url,
									); ?>" class="wikipress-wiki-image rounded mx-auto d-block mb-3" alt="<?php echo esc_attr(
										get_the_title($wiki),
									); ?>" 
								/>
                            <?php else: ?>
                                <div class="wikipress-wiki-image wikipress-wiki-image-placeholder rounded mx-auto d-flex align-items-center justify-content-center mb-3" aria-hidden="true">
                                    <span class="dashicons dashicons-book-alt"></span>
                                </div>
                            <?php endif; ?>
                            <p class="card-text text-secondary">
                                <?php echo esc_html(
                                    $wiki->description ?: __("No description provided yet.", "wikipress"),
                                ); ?>
                            </p>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <img src="<?php echo esc_url(
                                    $author->user_avatar_url,
                                ); ?>" class="wikipress-author-image rounded-circle" alt="">
                                <p class="card-text mb-0">
                                    <span class="text-secondary">
                                        <?php esc_html_e("Author:", "wikipress"); ?>
                                    </span> <?php echo esc_html(
                                        get_the_author_meta("display_name", $wiki->post_author),
                                    ); ?>
                                </p>
                            </div>
                            <p class="card-text mb-2">
                                <span class="text-secondary">
                                    <?php esc_html_e("Created:", "wikipress"); ?>
                                </span> <?php echo esc_html(get_the_date("", $wiki)); ?>
                            </p>
                            <p class="card-text mb-2">
                                <span class="text-secondary">
                                    <?php esc_html_e("Updated:", "wikipress"); ?>
                                </span> <?php echo esc_html(get_the_modified_date("", $wiki)); ?>
                            </p>
                            <div class="d-flex justify-content-between gap-3 mt-auto">
                                <p class="card-text mb-0">
                                    <span class="text-secondary">
                                        <?php esc_html_e("Pages:", "wikipress"); ?>
                                    </span> <?php echo $wiki->page_count; ?>
                                </p>
                                <p class="card-text mb-0">
                                    <span class="text-secondary">
                                        <?php esc_html_e("Visitors:", "wikipress"); ?>
                                    </span> 0
                                </p>
                            </div>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2">
                            <?php //prettier-ignore
								echo FormFieldHelper::button(
									__("Settings", "wikipress"), 
									[
										"type" => "button",
										"class" => "btn btn-outline-secondary btn-sm",
										"data-bs-toggle" => "modal",
										"data-bs-target" => "#wikipress-wiki-modal-" . absint($wiki->ID),
									]
								); 
							?>
                            <?php //prettier-ignore
								echo FormFieldHelper::button(
									__("Pages", "wikipress"), 
									[
										"type" => "button",
										"class" => "btn btn-outline-primary btn-sm",
										"href" => admin_url(
											"admin.php?page=wikipress&group=wiki-manager&tab=wiki-pages&wiki=" . $wiki->ID,
										),
									]
								); 
							?>
							<?php echo FormFieldHelper::button(
								__("Delete", "wikipress"), 
								[
									"type" => "button",
									"class" => "btn btn-outline-danger btn-sm ms-auto",
									"data-bs-toggle" => "modal",
									"data-bs-target" => "#wikipress-actions-modal",
									"data-wikipress-action" => "delete-wiki",
									"data-wiki-id" => absint($wiki->ID),
									"data-wiki-nonce" => wp_create_nonce("wikipress_delete_wiki"),
									"data-wiki-title" => get_the_title($wiki),
									"data-wiki-pages-count" => PostHelper::count_pages(
										$wiki->ID,
										"wp_wiki_page",
										"any",
										"_wp_wiki_parent",
									),
								]
							); ?>
                        </div>
                    </article>
                    <?php $this->render_wiki_modal($wiki, "wikipress-wiki-modal-" . absint($wiki->ID)); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
    }
    /**
     * Render the wiki list as a table.
     *
     * @param array $wikis Wiki posts.
     * @return void
     * @since 1.0.0
     */
    private function render_wiki_table(array $wikis): void {
        echo DataTablesHelper::table(
            "wikipress-wikis-table",
            [
                [
                    "field" => "checkbox",
                    "title" => "",
                    "className" => "text-center",
                    "searchable" => false,
                    "orderable" => false,
                ],
                [
					"field" => "name", 
					"title" => __("Name", "wikipress"),
					"orderable" => true,
					"searchable" => true,
				],
                [
					"field" => "author", 
					"title" => __("Author", "wikipress"),
					"orderable" => true,
					"searchable" => true,
				],
                [
					"field" => "pages", 
					"title" => __("Pages", "wikipress"), 
					"className" => "text-nowrap",
					"orderable" => true,
				],
                [
                    "field" => "actions",
                    "title" => __("Actions", "wikipress"),
                    "className" => "text-end",
                    "orderable" => false,
                    "searchable" => false,
                ],
            ],
            [],
            [
                'class' => 'table align-middle mb-0',
                'action' => 'wikipress_wikis_table',
                'source' => 'post',
                'serverSide' => true,
                'nonce_action' => 'wikipress_wikis_table',
                'nonce_name' => 'nonce',
                'capability' => 'wikipress_manager_wiki_view',
                'post_type' => 'wp_wiki',
                'post_status' => 'any',
                'meta_search_keys' => array( '_wp_wiki_logo', '_wp_wiki_navigation_position', '_wp_wiki_internal_wiki', '_wp_wiki_permalink_override', '_wp_wiki_permalink', '_wp_nav_menu_location', '_wp_nav_menu_id' ),
                'query_args' => array(
                    'orderby' => 'title',
                    'order' => 'ASC',
                ),
                'processing' => true,
                'pageLength' => 25,
                'lengthMenu' => array( 10, 25, 50, 100 ),
                'order' => array( array( 0, 'asc' ) ),
                'responsive' => true,
                'checkboxSelection' => true,
                'row_callback' => [self::class, 'format_wiki_datatable_row'],
            ],
        );
        echo "</div></div>";
    }
    /**
     * Render the wiki page table.
     *
     * @param array $wiki_pages Wiki posts.
     * @return void
     * @since 1.0.0
     */
    private function render_wiki_page_table(array $wiki_pages): void {
        $wiki_id = absint($_GET["wiki_id"] ?? ($_GET["wiki"] ?? 0));
        $wiki_id = absint($_GET["wiki_id"] ?? ($_GET["wiki"] ?? 0));
        echo DataTablesHelper::table(
            "wikipress-wiki-pages-table",
            array(
                array(
                    "field" => "checkbox",
                    "title" => "",
                    "className" => "text-center",
                    "searchable" => false,
                    "orderable" => false,
                ),
                array(
					"field" => "title", 
					"title" => __("Title", "wikipress"),
					"orderable" => true,
					"searchable" => true,
				),
                array(
					"field" => "author", 
					"title" => __("Author", "wikipress"),
					"orderable" => true,
					"searchable" => true,
				),
                array(
                    "field" => "date",
                    "title" => __("Date", "wikipress"),
                    "className" => "text-secondary",
                ),
                array(
					"field" => "status", 
					"title" => __("Status", "wikipress"),
					"orderable" => true,
					"searchable" => true,
				),
                array(
                    "field" => "actions",
                    "title" => __("Actions", "wikipress"),
                    "className" => "text-end",
                    "orderable" => false,
                    "searchable" => false,
                ),
            ),
            array(),
            array(
                'class' => 'table align-middle mb-0',
                'action' => 'wikipress_wiki_pages_table',
                'source' => 'post',
                'serverSide' => true,
                'nonce_action' => 'wikipress_wiki_pages_table',
                'nonce_name' => 'nonce',
                'capability' => 'wikipress_manager_wiki_page_view',
                'post_type' => 'wp_wiki_page',
                'post_status' => 'any',
                'meta_search_keys' => array( '_wp_wiki_logo', '_wp_wiki_navigation_position', '_wp_wiki_internal_wiki', '_wp_wiki_permalink_override', '_wp_wiki_permalink', '_wp_nav_menu_location', '_wp_nav_menu_id' ),
                'query_args' => array(
                    'post_parent' => $wiki_id,
                    'orderby' => 'title',
                    'order' => 'ASC',
                ),
                'processing' => true,
                'pageLength' => 25,
                'lengthMenu' => array( 10, 25, 50, 100 ),
                'order' => array( array( 0, 'asc' ) ),
                'responsive' => true,
                'checkboxSelection' => true,
                'row_callback' => [self::class, 'format_wiki_page_datatable_row'],
            ),
        );
        echo "</div></div>";
    }
	/**
	 * Format a wiki DataTables row.
	 *
	 * @param array<string,mixed> $row   DataTables row.
	 * @param \WP_Post            $wikis  Wiki post.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_wiki_datatable_row(array $row, \WP_Post $wikis, array $request = [], array $config = []): array {

		$author = get_userdata($wikis->post_author);
		$page_count = PostHelper::count_pages($wikis->ID, "wp_wiki_page", "any", "_wp_wiki_parent");

		$row["checkbox"] =
			'<input type="checkbox" class="form-check-input wikipress-row-checkbox" name="wiki_ids[]" value="' .
			esc_attr((string) $wikis->ID) .
			'" aria-label="' .
			esc_attr(sprintf(__("Select wiki %s", "wikipress"), get_the_title($wikis))) .
			'" />';
		$row["name"] = '<div class="fw-semibold">' . esc_html(get_the_title($wikis)) . '</div>';
		$row["author"] = esc_html($author ? $author->display_name : __("Unknown owner", "wikipress"));
		$row["pages"] = (string) $page_count;
		$row["actions"] =
			'<div class="btn-group" role="group" aria-label="' . esc_attr__("Wiki actions", "wikipress") . '">' .
			FormFieldHelper::button(
                FAHelper::faicon("pen-to-square"), 
                [
                    "href" => admin_url("admin.php?page=wikipress&group=wiki-manager&tab=wikis&view=table&wiki_id=" . absint($wikis->ID)),
                    "type" => "button",
                    "class" => "btn btn-outline-secondary btn-sm",
                ]
            ) .
			FormFieldHelper::button(
                FAHelper::faicon("file-lines"), [
                    "href" => admin_url("admin.php?page=wikipress&group=wiki-manager&tab=wiki-pages&wiki=" . absint($wikis->ID)),
                    "type" => "button",
                    "class" => "btn btn-outline-secondary btn-sm",
                ]
            ) .
			FormFieldHelper::button(
                FAHelper::faicon("trash"), 
                [
                    "type" => "button",
                    "class" => "btn btn-outline-danger btn-sm",
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#wikipress-actions-modal",
                    "data-wikipress-action" => "delete-wiki",
                    "data-wiki-id" => absint($wikis->ID),
                    "data-wiki-title" => get_the_title($wikis),
                    "data-wiki-pages-count" => $page_count,
                    "data-wiki-nonce" => wp_create_nonce("wikipress_delete_wiki"),
                ]
            ) .
			"</div>";
		return $row;
	}

	/**
	 * Format a wiki-page DataTables row.
	 *
	 * @param array<string,mixed> $row       DataTables row.
	 * @param \WP_Post            $wiki_pages Wiki page post.
	 * @param array<string,mixed> $request  DataTables request.
	 * @param array<string,mixed> $config   Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_wiki_page_datatable_row(array $row, \WP_Post $wiki_pages, array $request = [], array $config = []): array {
		$author = get_userdata($wiki_pages->post_author);
		$published = get_the_date("", $wiki_pages);
		$modified = get_the_modified_date("", $wiki_pages);
		$date_type = $modified === $published
			? __("Published", "wikipress")
			: __("Last Modified", "wikipress");
		$date_value = $modified === $published ? $published : $modified;

		$row["checkbox"] =
			'<input type="checkbox" class="form-check-input wikipress-row-checkbox" name="wiki_page_ids[]" value="' .
			esc_attr((string) $wiki_pages->ID) .
			'" aria-label="' .
			esc_attr(sprintf(__("Select wiki page %s", "wikipress"), get_the_title($wiki_pages))) .
			'" />';
		$row["title"] = '<div class="fw-semibold">' . esc_html(get_the_title($wiki_pages)) . '</div>';
		$row["author"] = esc_html($author ? $author->display_name : __("Unknown owner", "wikipress"));
		$row["date"] = '<div class="small">' . esc_html($date_type) . "<br>" . esc_html($date_value) . "</div>";
		$row["status"] = esc_html(ucfirst($wiki_pages->post_status));
		$row["actions"] = '<div class="btn-group" role="group" aria-label="' . esc_attr__("Wiki page actions", "wikipress") . '">' .
			FormFieldHelper::button(
                FAHelper::faicon("pen-to-square"), 
                    [
                    "href" => admin_url("post.php?action=edit&post=" . absint($wiki_pages->ID)),
                    "type" => "button",
                    "class" => "btn btn-outline-secondary btn-sm",
                ]
            ) .
			FormFieldHelper::button(
                FAHelper::faicon("trash"), 
                [
                    "type" => "button",
                    "class" => "btn btn-outline-danger btn-sm",
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#wikipress-actions-modal",
                    "data-wikipress-action" => "delete-wiki-page",
                    "data-wiki-id" => absint($wiki_pages->post_parent),
                    "data-wiki-page-id" => absint($wiki_pages->ID),
                    "data-wiki-page-title" => get_the_title($wiki_pages),
                    "data-wiki-nonce" => wp_create_nonce("wikipress_delete_wiki_page"),
                ]
            ) .
			"</div>";
		return $row;
	}

    /**
     * Render the modal for creating or editing a wiki.
     *
     * @param \WP_Post|null $wiki The wiki post being edited.
     * @return void
     * @since 1.0.0
     */
    public function render_wiki_modal($wiki = null, string $modal_id = "wikipress-wiki-modal"): void {
        $wiki_id = $wiki instanceof \WP_Post ? absint($wiki->ID) : 0;
        $is_edit = $wiki_id > 0;
        $modal_id = sanitize_key($modal_id);
        $modal_title_id = $modal_id . "-title";
        $accordion_id = $modal_id . "-accordion";
        $info_heading_id = $modal_id . "-info-heading";
        $info_id = $modal_id . "-info";
        $settings_heading_id = $modal_id . "-settings-heading";
        $settings_id = $modal_id . "-settings";
        $legacy_settings = $is_edit ? get_post_meta($wiki_id, "_wp_wiki_settings", true) : [];
        if (!is_array($legacy_settings)) {
            $legacy_settings = [];
        }

        $defaults = [
            "logo" => "",
            "navigation_position" => "top",
            "internal_wiki" => false,
            "permalink_override" => false,
            "permalink" => "",
        ];

        $setting_meta_keys = [
            "logo" => "_wp_wiki_logo",
            "navigation_position" => "_wp_wiki_navigation_position",
            "internal_wiki" => "_wp_wiki_internal_wiki",
            "permalink_override" => "_wp_wiki_permalink_override",
            "permalink" => "_wp_wiki_permalink",
        ];

        $settings = [];
        foreach ($setting_meta_keys as $key => $meta_key) {
            $value = $is_edit ? get_post_meta($wiki_id, $meta_key, true) : $defaults[$key];
            if ("" === $value || false === $value || null === $value) {
                $value = $legacy_settings[$key] ?? $defaults[$key];
            }
            $settings[$key] = $value;
        }

        $settings = array_merge($defaults, $settings);

        $folder_selected = $is_edit ? wp_get_post_terms($wiki_id, "wp_wiki_folder", ["fields" => "ids"]) : [];
        $tag_selected = $is_edit ? wp_get_post_terms($wiki_id, "wp_wiki_tag", ["fields" => "ids"]) : [];
        $folder_selected = array_map("absint", (array) $folder_selected);
        $tag_selected = array_map("absint", (array) $tag_selected);
        $folder_options = [];
        $tag_options = [];
        $folder_terms = get_terms([
            "taxonomy" => "wp_wiki_folder",
            "hide_empty" => false,
        ]);
        $tag_terms = get_terms([
            "taxonomy" => "wp_wiki_tag",
            "hide_empty" => false,
        ]);

        if (!is_wp_error($folder_terms)) {
            foreach ($folder_terms as $folder_term) {
                $folder_options[(string) $folder_term->term_id] = $folder_term->name;
            }
        }

        if (!is_wp_error($tag_terms)) {
            foreach ($tag_terms as $tag_term) {
                $tag_options[(string) $tag_term->term_id] = $tag_term->name;
            }
        }

        $wiki_data = [
            "title" => $is_edit ? $wiki->post_title : "",
            "slug" => $is_edit ? $wiki->post_name : "",
            "excerpt" => $is_edit ? $wiki->post_excerpt : "",
        ];

        $settings = array_merge(
            [
                "logo" => "",
                "navigation_position" => "top",
                "internal_wiki" => false,
                "permalink_override" => false,
                "permalink" => "",
            ],
            $settings,
        );

        $settings["permalink"] = PermalinkHelper::sanitize_pattern((string) $settings["permalink"]);
        $permalink_token_definitions = [
            "%wiki_root%" => __("The WikiPress root.", "wikipress"),
            "%wiki_parent%" => __("The slug for this Wiki.", "wikipress"),
            "%wiki_folder%" => __("The Wiki folder slug.", "wikipress"),
            "%wiki_tag%" => __("The Wiki tag slug.", "wikipress"),
            "%wiki_page%" => __("The Wiki page slug.", "wikipress"),
        ];

        $primary_rows = [
            [
                "name" => "wikipress_wiki[title]",
                "label" => __("Wiki Name", "wikipress"),
                "field_id" => "wikipress-wiki-title",
                "renderer" => function () use ($wiki_data) {
                    return FormFieldHelper::text_input(
                        "wikipress_wiki[title]", 
                        $wiki_data["title"], 
                        [
                            "id" => "wikipress-wiki-title",
                            "class" => "w-100",
                            "required" => true,
                        ]
                    );
                },
                "description" => __("Primary wiki title shown in the manager and front-end list.", "wikipress"),
                "hint" => __("Use the public wiki name that best represents this knowledge base.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[slug]",
                "label" => __("Wiki Slug", "wikipress"),
                "field_id" => "wikipress-wiki-slug",
                "renderer" => function () use ($wiki_data) {
                    return FormFieldHelper::text_input(
                        "wikipress_wiki[slug]", 
                        $wiki_data["slug"], 
                        [
                            "id" => "wikipress-wiki-slug",
                            "class" => "w-100",
                        ]
                    );
                },
                "description" => __("Unique slug used in the wiki URL and routing.", "wikipress"),
                "hint" => __("Leave blank to auto-generate a slug from the wiki name.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[excerpt]",
                "label" => __("Wiki Description", "wikipress"),
                "field_id" => "wikipress-wiki-excerpt",
                "renderer" => function () use ($wiki_data) {
                    return FormFieldHelper::textarea(
                        "wikipress_wiki[excerpt]", 
                        $wiki_data["excerpt"], 
                        [
                            "id" => "wikipress-wiki-excerpt",
                            "rows" => 4,
                            "class" => "w-100",
                        ]
                    );
                },
                "description" => __("Short summary that explains the purpose of the wiki.", "wikipress"),
                "hint" => __(
                    "This text is used as the brief description for the wiki listing and overview panel.",
                    "wikipress",
                ),
            ],
            [
                "name" => "wikipress_wiki[folder]",
                "label" => __("Wiki Folder", "wikipress"),
                "field_id" => "wikipress-wiki-folder",
                "renderer" => function () use ($wiki_data) {
                    return FormFieldHelper::bootstrap_multiselect(
                        "wikipress_wiki[folder]",
                        [
                            "data" => $folder_options,
                            "selected" => $folder_selected,
                            "id" => "wikipress-wiki-folder",
                            "live_search" => true,
                            "show_selected_tags" => true,
                            "open_options" => true,
                            "live_search_placeholder" => "Search for folders",
                            "placeholder" => "Search for folders",
                        ]
                    );
                },
                "description" => __("Main content of the wiki.", "wikipress"),
                "hint" => __("Provide the detailed content for this wiki.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[tags]",
                "label" => __("Wiki Tags", "wikipress"),
                "field_id" => "wikipress-wiki-tags",
                "renderer" => function () use ($wiki_data) {
                    return FormFieldHelper::bootstrap_multiselect(
                        "wikipress_wiki[tags]", 
                        [
                            "data" => $tag_options,
                            "selected" => $tag_selected,
                            "id" => "wikipress-wiki-tags",
                            "live_search" => true,
                            "show_selected_tags" => true,
                            "open_options" => true,
                            "live_search_placeholder" => "Search or create tags",
                            "placeholder" => "Search or create tags",
                        ]
                    );
                },
                "description" => __("Tags associated with the wiki.", "wikipress"),
                "hint" => __("Select or create relevant tags for this wiki.", "wikipress"),
            ],
        ];

        $settings_rows = [
            [
                "name" => "wikipress_wiki[settings][logo]",
                "label" => __("Wiki Logo", "wikipress"),
                "field_id" => "wikipress-wiki-logo",
                "renderer" => function () use ($settings) {
                    return WPMediaHelper::create(
                        $settings["logo"],
                        [
                            "name" => "wikipress_wiki[settings][logo]",
                            "id" => "wikipress-wiki-logo",
                            "button_text" => __("Choose Logo", "wikipress"),
                            "helper_text" => __("Upload a logo for this wiki.", "wikipress"),
                            "show_remove" => true,
                        ],
                        [
                            "alt" => __("Wiki logo preview", "wikipress"),
                        ],
                    );
                },
                "description" => __("Upload a logo for this wiki.", "wikipress"),
                "hint" => __("This logo can be shown in the wiki list and header.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[settings][navigation_position]",
                "label" => __("Navigation Position", "wikipress"),
                "field_id" => "wikipress-wiki-navigation-position",
                "renderer" => function () use ($settings) {
                    return FormFieldHelper::select(
                        "wikipress_wiki[settings][navigation_position]",
                        [
                            "top" => __("Top", "wikipress"),
                            "left" => __("Left", "wikipress"),
                            "right" => __("Right", "wikipress"),
                        ],
                        $settings["navigation_position"],
                        [
                            "id" => "wikipress-wiki-navigation-position",
                        ],
                    );
                },
                "description" => __("Choose where the wiki navigation appears.", "wikipress"),
                "hint" => __("This affects the position of the wiki navigation around the content.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[settings][internal_wiki]",
                "label" => __("Internal Wiki", "wikipress"),
                "field_id" => "wikipress-wiki-internal-wiki",
                "renderer" => function () use ($settings) {
                    return FormFieldHelper::switch(
                        "wikipress_wiki[settings][internal_wiki]",
                        "1",
                        __("Enabled", "wikipress"),
                        [
                            "id" => "wikipress-wiki-internal-wiki",
                            "checked" => !empty($settings["internal_wiki"]),
                        ],
                    );
                },
                "description" => __("Mark this wiki as internal.", "wikipress"),
                "hint" => __(
                    "When enabled, this wiki is considered internal and may have restricted access.",
                    "wikipress",
                ),
            ],
            [
                "name" => "wikipress_wiki[settings][permalink_override]",
                "label" => __("Custom Permalink Override", "wikipress"),
                "field_id" => "wikipress-wiki-permalink-override",
                "renderer" => function () use ($settings) {
                    return FormFieldHelper::switch(
                        "wikipress_wiki[settings][permalink_override]",
                        "1",
                        __("Enabled", "wikipress"),
                        [
                            "id" => "wikipress-wiki-permalink-override",
                            "checked" => !empty($settings["permalink_override"]),
                        ],
                    );
                },
                "description" => __("Override the global permalink template for this wiki.", "wikipress"),
                "hint" => __("When enabled, this wiki can use its own permalink structure.", "wikipress"),
            ],
            [
                "name" => "wikipress_wiki[settings][permalink]",
                "label" => __("Custom Permalink", "wikipress"),
                "field_id" => "wikipress-wiki-permalink",
                "hidden" => empty($settings["permalink_override"]),
                "renderer" => function () use ($settings, $permalink_token_definitions) {
                    $html = FormFieldHelper::text_input(
                        "wikipress_wiki[settings][permalink]", 
                        $settings["permalink"], 
                        [
                            "id" => "wikipress-wiki-permalink",
                            "class" => "w-100",
                            "data-permalink-field" => "permalink",
                        ]
                    );

                    $html .=
                        '<div class="wikipress-permalink-tokens mt-2" aria-label="' .
                        esc_attr__("Available permalink tokens", "wikipress") .
                        '">';
                    foreach ($permalink_token_definitions as $token => $description) {
                        $html .= FormFieldHelper::button(
                            $token, 
                            [
                                "class" => "btn-sm btn-outline-secondary me-1 mb-1",
                                "type" => "button",
                                "attributes" => [
                                    "data-permalink-token" => $token,
                                    "title" => $description,
                                ],
                            ]
                        );
                    }
                    $html .= "</div>";
                    $html .=
                        '<div class="form-text">' .
                        esc_html__(
                            "Click a token to add it to the pattern. Tokens are inserted with a trailing slash and reappear when removed.",
                            "wikipress",
                        ) .
                        "</div>";

                    return $html;
                },
                "description" => __("Optional custom permalink pattern for this wiki.", "wikipress"),
                "hint" => __(
                    "Use a structure such as /docs/%wiki%/%page%/ or leave blank to use the global default.",
                    "wikipress",
                ),
            ],
        ];
        ?>
		<div class="modal fade" id="<?php echo esc_attr( $modal_id ); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr($modal_title_id); ?>" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered modal-lg" role="document">
				<div class="modal-content">
					<form id="<?php echo esc_attr( $modal_id . "-save-form" ); ?>" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="action" value="wikipress_save_wiki" />
						<input type="hidden" name="wikipress_wiki_id" value="<?php echo esc_attr((string) $wiki_id); ?>" />
						<?php wp_nonce_field("wikipress_save_wiki", "wikipress_wiki_nonce"); ?>
						<div class="modal-header">
							<h5 class="modal-title" id="<?php echo esc_attr( $modal_title_id ); ?>"><?php echo esc_html($is_edit ? __("Edit Wiki", "wikipress") : __("Create Wiki", "wikipress")); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<div class="accordion" id="<?php echo esc_attr($accordion_id); ?>">
								<div class="accordion-item">
									<h2 class="accordion-header" id="<?php echo esc_attr($info_heading_id); ?>">
										<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $info_id ); ?>" aria-expanded="true" aria-controls="<?php echo esc_attr($info_id); ?>">
											<?php esc_html_e("Wiki Info", "wikipress"); ?>
										</button>
									</h2>
									<div id="<?php echo esc_attr( $info_id ); ?>" class="accordion-collapse collapse show" aria-labelledby="<?php echo esc_attr($info_heading_id); ?>" data-bs-parent="#<?php echo esc_attr($accordion_id); ?>">
										<div class="accordion-body p-0">
											<?php $this->render_form_table_rows($primary_rows); ?>
										</div>
									</div>
								</div>
								<div class="accordion-item">
									<h2 class="accordion-header" id="<?php echo esc_attr($settings_heading_id); ?>">
										<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $settings_id ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr($settings_id); ?>">
											<?php esc_html_e("Wiki Settings", "wikipress"); ?>
										</button>
									</h2>
									<div id="<?php echo esc_attr( $settings_id ); ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo esc_attr($settings_heading_id); ?>" data-bs-parent="#<?php echo esc_attr($accordion_id); ?>">
										<div class="accordion-body p-0">
											<?php $this->render_form_table_rows($settings_rows); ?>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="modal-footer d-flex justify-content-between align-items-center">
							<div class="d-flex gap-2 ms-auto">
                                <?php echo FormFieldHelper::button(
                                    FAHelper::faicon("circle-xmark") . " " . esc_html__("Cancel", "wikipress"),
                                    [
                                        "type" => "button",
                                        "class" => "btn btn-outline-secondary",
                                        "raw" => true,
                                        "data-bs-dismiss" => "modal",
                                    ],
                                ); ?>
								<?php echo FormFieldHelper::button(
                                    FAHelper::faicon("floppy-disk") . " " . __("Save", "wikipress"), 
                                    [
                                        "type" => "submit",
                                        "class" => "btn btn-primary",
                                        "raw" => true,
                                    ]
                                ); ?>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }

    /**
     * Render a complete set of table rows for a settings section.
     *
     * @param array $rows Row definitions with name, label, renderer, description, hint and optional field_id.
     * @return void
     * @since 1.0.0
     */
    private function render_form_table_rows(array $rows): void {
        if (empty($rows)) {
            return;
        } ?>
		<table class="table table-borderless mb-0">
			<tbody>
				<?php foreach ($rows as $row): ?>
					<?php
                        $field_name = $row["name"] ?? "";
                        $field_label = $row["label"] ?? "";
                        $field_renderer = $row["renderer"] ?? null;
                        $field_description = $row["description"] ?? "";
                        $field_hint = $row["hint"] ?? "";
                        $field_id =
                            $row["field_id"] ??
                            "wikipress-" . str_replace(["[", "]", "_"], "-", sanitize_key(str_replace("wikipress_", "", $field_name)));
                        $field_html = is_callable($field_renderer) ? (string) call_user_func($field_renderer) : "";
                    ?>
                    <tr<?php echo !empty($row["hidden"]) ? " hidden" : ""; ?>>
                        <th scope="row" class="align-top text-wrap pe-4" style="width: 35%;" >
                            <?php echo wp_kses_post(
                                FormFieldHelper::label($field_id ?? "", $field_label ?? "", [
                                    "description" => $field_description ?? "",
                                    "tooltip" => $field_hint ?? "",
                                ]),
                            ); ?>
                        </th>
                        <td style="width: 65%;" >
                            <?php echo $field_html; ?>
                        </td>
                    </tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
    }
    /**
     * Render the actions modal for a wiki or wiki page.
     *
     * @param string $action_type The type of action (e.g., 'delete-wiki').
     * @param array $wiki The wiki data.
     * @param array $wiki_page The wiki page data.
     * @return void
     * @since 1.0.0
     */
    private function render_actions_modal(): void {
        ?>

		<div class="modal fade" id="wikipress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e("Confirm Action", "wikipress"); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="wikipress-actions-form" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="wikipress_wiki_nonce" value="" />
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="wikipress_wiki_id" value="0" />
						<input type="hidden" name="wikipress_wiki_page_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body><?php esc_html_e("Are you sure you want to continue?", "wikipress"); ?></h5>
							<div data-actions-wiki-confirmation hidden>
								<p>
                                    <?php echo FormFieldHelper::label(
                                        "confirm_delete_wiki_pages",
                                        __("Do you wish to delete the pages attached to this wiki?", "wikipress"),
                                        [
                                            "id" => "confirm_delete_wiki_pages",
                                            "description" => __(
                                                "By checking this, you will permanently delete all pages attached to this wiki.",
                                                "wikipress",
                                            ),
                                        ],
                                    ); ?>
                                </p>
								<p>
                                    <?php echo FormFieldHelper::switch(
                                        "confirm_delete_wiki_pages", 
                                        true, 
                                        __("Delete attached pages", "wikipress"), 
                                        [
                                            "id" => "confirm_delete_wiki_pages",
                                            "checked" => true,
                                        ]
                                    ); ?>
                                </p>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
                                __("Cancel", "wikipress"), 
                                [
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary",
                                    "data-bs-dismiss" => "modal",
                                ]
                            ); ?>
							<?php echo FormFieldHelper::button(
                                __("Delete", "wikipress"), 
                                [
                                    "type" => "submit",
                                    "class" => "btn btn-outline-danger",
                                    "data-actions-modal-submit" => "",
                                ]
                            ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
}
