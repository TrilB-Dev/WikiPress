<?php
namespace WikiPress\Public\Wiki;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WikiArchive {
	public static function render( $layout = 'cards', $limit = 12 ): string {
		if ( is_array( $layout ) ) {
			$limit   = isset( $layout['limit'] ) ? (int) $layout['limit'] : 12;
			$layout  = isset( $layout['layout'] ) ? (string) $layout['layout'] : 'cards';
		}

		$layout = 'list' === strtolower( (string) $layout ) ? 'list' : 'cards';
		$limit  = max( 1, min( 100, (int) $limit ) );

		$wikis = get_posts(
			array(
				'post_type'      => 'wp_wiki',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$output = '<div class="wikipress-wiki-archive wikipress-wiki-archive-' . esc_attr( $layout ) . '">';
		if ( empty( $wikis ) ) {
			$output .= '<p>' . esc_html__( 'No wikis found.', 'wikipress' ) . '</p>';
			return $output . '</div>';
		}

		foreach ( $wikis as $wiki ) {
			$output .= '<article class="wikipress-wiki-card">';
			$output .= '<h2><a href="' . esc_url( get_permalink( $wiki ) ) . '">' . esc_html( get_the_title( $wiki ) ) . '</a></h2>';
			$excerpt = get_the_excerpt( $wiki );
			if ( '' !== $excerpt ) {
				$output .= '<div class="wikipress-wiki-excerpt">' . wp_kses_post( $excerpt ) . '</div>';
			}
			$output .= '</article>';
		}

		return $output . '</div>';
	}
}
