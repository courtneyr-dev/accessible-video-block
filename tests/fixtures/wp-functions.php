<?php
/**
 * The few WordPress functions BlockRenderer needs, so PHPUnit can run it without WordPress.
 * do_shortcode() returns the shortcode itself, which is what the tests check.
 */

declare( strict_types=1 );

if ( ! function_exists( 'do_shortcode' ) ) {
	function is_plugin_active( string $plugin ): bool {
		return true;
	}

	function do_shortcode( string $content ): string {
		return $content;
	}

	function get_the_ID() {
		return false;
	}
}
