<?php
/**
 * The few WordPress functions BlockRenderer needs, so PHPUnit can run it without WordPress.
 * do_shortcode() returns the shortcode itself, which is what the tests check.
 */

declare( strict_types=1 );

// esc_url_raw() is defined there, and PHP allows one definition.
require_once __DIR__ . '/wp-transcript-functions.php';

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

	function sanitize_text_field( string $text ): string {
		return trim( $text );
	}

	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
	}

	/** As WordPress prints an address: & becomes &#038;, and a bracket becomes %5B or %5D. */
	function esc_url( string $url ): string {
		return strtr( $url, [ '&' => '&#038;', '[' => '%5B', ']' => '%5D' ] );
	}

	/** Attachments 1 to 99 exist. */
	function wp_get_attachment_url( int $id ) {
		return $id > 0 && $id < 100 ? 'https://example.org/uploads/' . $id . '.vtt' : false;
	}

	function get_locale(): string {
		return 'en_US';
	}
}
