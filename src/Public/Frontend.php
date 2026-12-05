<?php
/**
 * Frontend class for the WikiPress plugin.
 *
 * @package WikiPress\Public
 */
namespace WikiPress\Public;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Frontend {
	/**
	 * Filter frontend post content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function filter_content( string $content ): string {
		return $content;
	}

	/**
	 * Add WikiPress body classes for wiki post types.
	 *
	 * @param array<string> $classes Existing body classes.
	 * @return array<string>
	 */
	public function body_classes( array $classes ): array {
		$post_type = get_post_type();
		if ( in_array( $post_type, array( 'wp_wiki', 'wp_wiki_page' ), true ) ) {
			$classes[] = 'wikipress';
			$classes[] = 'wikipress-wiki';
		}
		return array_values( array_unique( $classes ) );
	}
}



