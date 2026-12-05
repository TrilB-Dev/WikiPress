<?php
namespace WikiPress\Public\Wiki;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WikiNav {
	public static function render( $wiki_id = 0 ): string {
		$wiki_id = absint( is_array( $wiki_id ) && isset( $wiki_id['wiki_id'] ) ? $wiki_id['wiki_id'] : $wiki_id );
		if ( $wiki_id <= 0 ) {
			$current = get_queried_object();
			if ( $current ) {
				if ( 'wp_wiki' === $current->post_type ) {
					$wiki_id = (int) $current->ID;
				} elseif ( 'wp_wiki_page' === $current->post_type ) {
					$wiki_id = absint( get_post_meta( $current->ID, '_wp_wiki_parent', true ) );
					if ( $wiki_id <= 0 ) {
						$wiki_id = (int) $current->post_parent;
					}
				}
			}
		}
		if ( $wiki_id <= 0 ) {
			return '';
		}

		$menu_id = absint( get_post_meta( $wiki_id, '_wp_nav_menu_id', true ) );
		if ( $menu_id > 0 ) {
			$menu = wp_nav_menu(
				array(
					'menu'        => $menu_id,
					'container'   => 'nav',
					'container_class' => 'wikipress-wiki-nav',
					'menu_class'  => 'wikipress-wiki-menu',
					'echo'        => false,
					'fallback_cb' => false,
				)
			);
			if ( is_string( $menu ) && '' !== trim( wp_strip_all_tags( $menu ) ) ) {
				return $menu;
			}
		}

		$pages = get_posts(
			array(
				'post_type'      => 'wp_wiki_page',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'meta_query'     => array(
					array(
						'key'     => '_wp_wiki_parent',
						'value'   => $wiki_id,
						'compare' => '=',
					),
				),
			)
		);

		if ( empty( $pages ) ) {
			$pages = get_posts(
				array(
					'post_type'      => 'wp_wiki_page',
					'post_status'    => 'publish',
					'post_parent'    => $wiki_id,
					'posts_per_page' => -1,
					'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				)
			);
		}

		$output = '<nav class="wikipress-wiki-nav"><ul class="wikipress-wiki-menu">';
		foreach ( $pages as $page ) {
			$output .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
		$output .= '</ul></nav>';
		return $output;
	}
}
