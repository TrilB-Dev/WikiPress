<?php
namespace WikiPress\Public\Wiki;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WikiSidebar {
	public static function render( $wiki_id = 0, $position = 'left' ): string {
		if ( is_array( $wiki_id ) ) {
			$position = isset( $wiki_id['sidebar'] ) ? (string) $wiki_id['sidebar'] : ( isset( $wiki_id['sidebar_position'] ) ? (string) $wiki_id['sidebar_position'] : $position );
			$wiki_id  = isset( $wiki_id['wiki_id'] ) ? (int) $wiki_id['wiki_id'] : 0;
		}
		$position = 'right' === strtolower( (string) $position ) ? 'right' : 'left';
		return '<aside class="wikipress-wiki-sidebar wikipress-wiki-sidebar-' . esc_attr( $position ) . '">' . WikiNav::render( $wiki_id ) . '</aside>';
	}
}
