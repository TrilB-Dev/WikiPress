<?php
/**
 * WikiPress administration footer.
 *
 * @package WikiPress
 * @since 1.0.0
 */
//prettier-ignore
namespace WikiPress\Admin\Manager\UI;

if (!defined('ABSPATH')) { 
    exit; 
}
final class Footer {
    /**
     * Render the administration footer.
     *
     * @since 1.0.0
     */
    public static function render(): void {
        $version = defined('PROJECTPRESS_VERSION') ? (string) PROJECTPRESS_VERSION : '';
        ?>
                        </section>
                    </div>
                </main>
                <footer class="wp-footer">
                    <div class="container-fluid px-3 px-lg-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="wp-footer-identity d-flex flex-wrap align-items-center gap-3">
                            <span class="wp-footer-mark" aria-hidden="true">P</span>
                            <strong>WikiPress</strong>
                            <?php if ('' !== $version): ?>
                                <span class="wp-footer-version"><?php echo esc_html('v' . $version); ?></span>
                            <?php endif; ?>
                            <span class="wp-footer-copyright">&copy; <?php echo esc_html(gmdate('Y')); ?> TrilB.Dev</span>
                        </div>
                        <nav class="wp-footer-links d-flex flex-wrap align-items-center gap-3" aria-label="<?php esc_attr_e('WikiPress resources', 'wikipress'); ?>">
                            <a href="<?php echo esc_url('https://trilb.dev/collection/web-extension/wordpress/wikipress'); ?>" target="_blank" rel="noopener noreferrer">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i> <?php esc_html_e('Documentation', 'wikipress'); ?> <span aria-hidden="true">↗</span>
                            </a>
                            <a href="<?php echo esc_url('https://trilb.dev/support'); ?>" target="_blank" rel="noopener noreferrer">
                                <i class="fa-solid fa-life-ring" aria-hidden="true"></i> <?php esc_html_e('Support', 'wikipress'); ?> <span aria-hidden="true">↗</span>
                            </a>
                            <a href="<?php echo esc_url('https://trilb.dev/roadmap'); ?>" target="_blank" rel="noopener noreferrer">
                                <i class="fa-solid fa-map" aria-hidden="true"></i> <?php esc_html_e('Roadmap', 'wikipress'); ?> <span aria-hidden="true">↗</span>
                            </a>
                        </nav>
                    </div>
                </footer>
            </div>
        </div>
        <?php
    }
}
