<?php
/**
 * The few WordPress functions TranscriptRenderer and TranscriptCache need, so PHPUnit can run them
 * without WordPress. $GLOBALS['avb_test'] holds the caption file's text, its ETag, both caches and
 * the URLs requested.
 */

declare( strict_types=1 );

if ( ! defined( 'COURTNEYR_AVB_VERSION' ) ) {
	define( 'COURTNEYR_AVB_VERSION', 'test' );
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
		define( 'MINUTE_IN_SECONDS', 60 );
	}

	function wp_kses_post( string $text ): string {
		return $text;
	}

	function esc_url_raw( string $url ): string {
		return $url;
	}

	function esc_html__( string $text, string $domain ): string {
		return $text;
	}

	function is_wp_error( $value ): bool {
		return false;
	}

	function attachment_url_to_postid( string $url ): int {
		return 0;
	}

	function wp_safe_remote_head( string $url, array $args ): array {
		$GLOBALS['avb_test']['heads'][] = $url;
		return [];
	}

	function wp_safe_remote_get( string $url, array $args ): array {
		$GLOBALS['avb_test']['requested'][] = $url;
		return [];
	}

	function wp_remote_retrieve_header( array $response, string $name ) {
		return $name === 'etag' ? ( $GLOBALS['avb_test']['etag'] ?? '' ) : '';
	}

	function wp_remote_retrieve_response_code( array $response ): int {
		return $GLOBALS['avb_test']['status'] ?? 200;
	}

	function wp_remote_retrieve_body( array $response ): string {
		return $GLOBALS['avb_test']['file'];
	}

	function get_transient( string $key ) {
		$entry = $GLOBALS['avb_test']['transients'][ $key ] ?? null;
		return $entry && $entry['expires'] > ( $GLOBALS['avb_test']['now'] ?? 0 ) ? $entry['value'] : false;
	}

	function set_transient( string $key, $value, int $seconds ): bool {
		$GLOBALS['avb_test']['transients'][ $key ] = [
			'value'   => $value,
			'expires' => ( $GLOBALS['avb_test']['now'] ?? 0 ) + $seconds,
		];
		return true;
	}

	function wp_cache_get( string $key, string $group ) {
		return $GLOBALS['avb_test']['cache'][ $key ] ?? false;
	}

	function wp_cache_set( string $key, $value, string $group ): bool {
		$GLOBALS['avb_test']['cache'][ $key ] = $value;
		return true;
	}

	function get_post_meta( int $post_id, string $key, bool $single ) {
		return $GLOBALS['avb_test']['meta'][ $key ] ?? '';
	}

	function update_post_meta( int $post_id, string $key, $value ): bool {
		$GLOBALS['avb_test']['meta'][ $key ] = $value;
		return true;
	}
}
