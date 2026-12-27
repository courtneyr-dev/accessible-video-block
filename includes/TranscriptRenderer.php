<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock;

final class TranscriptRenderer {

	/** @var array<string, true> Transcript IDs already used in this request. */
	private static array $targets = [];

	/** @param BlockAttributes $attrs */
	public static function render( array $attrs, string $inner_content, int $post_id, ?string $native_target = null ): string {
		$mode = $attrs['transcriptMode'] ?? 'innerblocks';

		switch ( $mode ) {
			case 'innerblocks':
				return self::render_innerblocks( $inner_content );

			case 'vtt':
				return self::render_from_vtt( $attrs, $post_id );

			case 'native':
				return sprintf(
					'<div id="%s" class="avb-transcript avb-transcript--native"></div>',
					esc_attr( $native_target ?? self::native_target_id( $attrs ) )
				);
		}

		return '';
	}

	private static function render_innerblocks( string $inner_content ): string {
		if ( trim( $inner_content ) === '' ) {
			return '';
		}
		return self::wrap( $inner_content );
	}

	/** @param BlockAttributes $attrs */
	private static function render_from_vtt( array $attrs, int $post_id ): string {
		$url = self::resolve_vtt_url( $attrs );
		if ( $url === null ) {
			return '';
		}
		// Checking the cache can itself contact the caption host for a freshness header.
		$retry_key = 'avb_vtt_retry_' . md5( $post_id . ':' . $url );
		if ( false !== get_transient( $retry_key ) ) {
			return '';
		}
		$paragraphs = TranscriptCache::get( $url, $post_id );
		if ( $paragraphs === null ) {
			$vtt = self::fetch_vtt( $url );
			if ( $vtt === null ) {
				set_transient( $retry_key, 1, 3 * MINUTE_IN_SECONDS );
				return '';
			}
			$paragraphs = VttToProse::parse( $vtt );
			TranscriptCache::set( $url, $post_id, $paragraphs );
		}
		if ( $paragraphs === [] ) {
			return '';
		}

		$body = '';
		foreach ( $paragraphs as $paragraph ) {
			// Brackets in captions show as typed, however the file writes them.
			$text  = strtr(
				wptexturize( wp_kses_post( $paragraph ) ),
				[
					'['      => '&#x5b;',
					'&#91;'  => '&#x5b;',
					'&#091;' => '&#x5b;',
					']'      => '&#x5d;',
					'&#93;'  => '&#x5d;',
					'&#093;' => '&#x5d;',
				]
			);
			$body .= '<p>' . $text . '</p>';
		}
		return self::wrap( $body );
	}

	/**
	 * Able Player fills the first element with the requested ID. Keep the first block's
	 * existing ID and skip any suffix another block already uses as its anchor.
	 *
	 * @param BlockAttributes $attrs
	 */
	public static function native_target_id( array $attrs ): string {
		$anchor = ! empty( $attrs['anchor'] )
			? sanitize_html_class( BlockRenderer::text( $attrs['anchor'] ) )
			: substr( md5( (string) wp_json_encode( $attrs ) ), 0, 8 );
		$base   = 'avb-transcript-' . $anchor;
		$id     = $base;
		for ( $n = 2; isset( self::$targets[ $id ] ); $n++ ) {
			$id = $base . '-' . $n;
		}
		self::$targets[ $id ] = true;
		return $id;
	}

	/** @param BlockAttributes $attrs */
	private static function resolve_vtt_url( array $attrs ): ?string {
		$source = $attrs['transcriptVttSource'] ?? 'captions';
		$track  = null;

		if ( $source === 'captions' ) {
			$track = $attrs['captions'] ?? null;
		} elseif ( $source === 'chapters' ) {
			$track = $attrs['chapters'] ?? null;
		} elseif ( strpos( (string) $source, 'subtitle:' ) === 0 ) {
			$index = (int) substr( (string) $source, strlen( 'subtitle:' ) );
			$track = $attrs['subtitles'][ $index ] ?? null;
		}

		if ( ! is_array( $track ) ) {
			return null;
		}
		$id = (int) BlockRenderer::text( $track['id'] ?? '' );
		if ( $id !== 0 ) {
			$url = wp_get_attachment_url( $id );
			return is_string( $url ) ? $url : null;
		}
		if ( ! empty( $track['url'] ) ) {
			$url = esc_url_raw( BlockRenderer::text( $track['url'] ) );
			return $url !== '' ? $url : null;
		}
		return null;
	}

	private static function fetch_vtt( string $url ): ?string {
		$response = wp_safe_remote_get(
			$url,
			[
				'timeout'    => 5,
				'user-agent' => 'AccessibleVideoBlock/' . COURTNEYR_AVB_VERSION,
			]
		);
		if ( is_wp_error( $response ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return null;
		}
		$body = wp_remote_retrieve_body( $response );
		return is_string( $body ) && $body !== '' ? $body : null;
	}

	private static function wrap( string $body ): string {
		return sprintf(
			'<details class="avb-transcript"><summary>%s</summary><div class="avb-transcript__body">%s</div></details>',
			esc_html__( 'View transcript', 'accessible-video-block' ),
			$body
		);
	}
}
