<?php
namespace WikiPress\Public\Wiki;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WikiHeader {
	public static function render( $wiki_id = 0 ): string {
		$wiki_id = absint( is_array( $wiki_id ) && isset( $wiki_id['wiki_id'] ) ? $wiki_id['wiki_id'] : $wiki_id );
		if ( $wiki_id <= 0 ) {
			$current = get_queried_object();
			if ( $current && 'wp_wiki' === $current->post_type ) {
				$wiki_id = (int) $current->ID;
			} elseif ( $current && 'wp_wiki_page' === $current->post_type ) {
				$wiki_id = absint( get_post_meta( $current->ID, '_wp_wiki_parent', true ) );
				if ( $wiki_id <= 0 ) {
					$wiki_id = (int) $current->post_parent;
				}
			}
		}

		if ( $wiki_id <= 0 ) {
			return '';
		}

		$wiki = get_post( $wiki_id );
		if ( ! $wiki || 'wp_wiki' !== $wiki->post_type ) {
			return '';
		}

		$output  = '<header class="wikipress-wiki-header">';
		$output .= '<h1>' . esc_html( get_the_title( $wiki ) ) . '</h1>';
		$excerpt = get_the_excerpt( $wiki );
		if ( '' !== $excerpt ) {
			$output .= '<div class="wikipress-wiki-excerpt">' . wp_kses_post( $excerpt ) . '</div>';
		}
		return $output . '</header>';
	}
}
