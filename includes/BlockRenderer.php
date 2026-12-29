<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock;

final class BlockRenderer {

	/**
	 * Able Player attribute defaults we drop from output to keep shortcodes lean.
	 * Every entry here matches Able Player's documented default — if the block
	 * attribute equals it, we don't emit it.
	 */
	private const ABLE_PLAYER_DEFAULTS = [
		'volume'      => 7,
		'speed'       => 'animals',
		'playsinline' => true,
	];

	/**
	 * @param BlockAttributes $attrs
	 * @param \WP_Block|null  $block
	 */
	public static function render( array $attrs, string $inner_content, $block ): string {
		$guard = new DependencyGuard();
		if ( ! $guard->is_able_player_active() ) {
			return FallbackRenderer::render( $attrs, $inner_content );
		}

		$subtitles       = self::subtitle_rows( $attrs );
		$shortcode_attrs = self::map_attrs( $attrs, $block, $subtitles );
		$target          = null;
		if ( ( $attrs['transcriptMode'] ?? '' ) === 'native' ) {
			$target = TranscriptRenderer::native_target_id( $attrs );
			$shortcode_attrs['transcript-div'] = $target;
		}

		$shortcode   = ShortcodeBuilder::build( $shortcode_attrs, self::more_subtitle_tracks( $subtitles ) );
		$player_html = do_shortcode( $shortcode );

		// Able Player 2.5.0 drops zero and prints other volumes without a space
		// before data-volume, and drops heading="0" via ! empty(). Set them on
		// this block's media element directly when needed.
		$media_attrs = [];
		$volume      = $attrs['volume'] ?? self::ABLE_PLAYER_DEFAULTS['volume'];
		if ( is_numeric( $volume ) && $volume >= 0 && $volume <= 10 && (float) $volume !== (float) self::ABLE_PLAYER_DEFAULTS['volume'] ) {
			$media_attrs['data-volume'] = (string) $volume;
		}
		if ( self::heading_level( $attrs['heading'] ?? null ) === '0' ) {
			$media_attrs['data-heading-level'] = '0';
		}
		if ( $media_attrs !== [] && class_exists( '\WP_HTML_Tag_Processor' ) ) {
			$tags = new \WP_HTML_Tag_Processor( $player_html );
			while ( $tags->next_tag() ) {
				if ( in_array( $tags->get_tag(), [ 'VIDEO', 'AUDIO' ], true ) && $tags->get_attribute( 'data-able-player' ) !== null ) {
					foreach ( $media_attrs as $attr_name => $attr_value ) {
						$tags->set_attribute( $attr_name, $attr_value );
					}
					$player_html = $tags->get_updated_html();
					break;
				}
			}
		}

		$post_id         = self::resolve_post_id( $block );
		$transcript_html = TranscriptRenderer::render( $attrs, $inner_content, $post_id, $target );

		return sprintf(
			'<figure class="wp-block-courtneyr-accessible-video">%s%s</figure>',
			$player_html,
			$transcript_html
		);
	}

	/** @param \WP_Block|null $block */
	private static function resolve_post_id( $block ): int {
		if ( is_object( $block ) && isset( $block->context['postId'] ) && is_numeric( $block->context['postId'] ) ) {
			return (int) $block->context['postId'];
		}
		return (int) ( get_the_ID() ?: 0 );
	}

	/**
	 * Convert block attributes to an Able Player shortcode attribute map.
	 *
	 * @param BlockAttributes $attrs
	 * @param \WP_Block|null  $block
	 * @param list<array{string, string, string}> $subtitles
	 * @return array<string, scalar>
	 */
	private static function map_attrs( array $attrs, $block, array $subtitles ): array {
		$source_mode = $attrs['sourceMode'] ?? 'media';
		$out         = [];

		switch ( $source_mode ) {
			case 'youtube':
				$id = UrlParser::youtube_id( (string) ( $attrs['youtubeId'] ?? '' ) );
				if ( $id !== null ) {
					$out['youtube-id'] = $id;
					if ( ! empty( $attrs['youtubeNoCookie'] ) ) {
						$out['youtube-nocookie'] = true;
					}
					if ( ! empty( $attrs['youtubeDescId'] ) ) {
						$desc = UrlParser::youtube_id( (string) $attrs['youtubeDescId'] );
						if ( $desc !== null ) {
							$out['youtube-desc-id'] = $desc;
						}
					}
					if ( ! empty( $attrs['youtubeSignSrc'] ) ) {
						$out['youtube-sign-src'] = esc_url_raw( (string) $attrs['youtubeSignSrc'] );
					}
				}
				break;

			case 'vimeo':
				$id = UrlParser::vimeo_id( (string) ( $attrs['vimeoId'] ?? '' ) );
				if ( $id !== null ) {
					$out['vimeo-id'] = $id;
					if ( ! empty( $attrs['vimeoDescId'] ) ) {
						$desc = UrlParser::vimeo_id( (string) $attrs['vimeoDescId'] );
						if ( $desc !== null ) {
							$out['vimeo-desc-id'] = $desc;
						}
					}
				}
				break;

			case 'media':
			default:
				if ( ! empty( $attrs['mediaId'] ) ) {
					// Able Player reads the attachment from media-id. Its id is the HTML id.
					$out['media-id'] = (int) $attrs['mediaId'];
				}
				break;
		}

		// Tracks (pipe-separator format: id-or-url|lang|label).
		if ( ! empty( $attrs['captions'] ) && is_array( $attrs['captions'] ) ) {
			$pipe = self::track_to_pipe_string( $attrs['captions'] );
			if ( $pipe !== '' ) {
				$out['captions'] = $pipe;
			}
		}
		if ( ! empty( $attrs['chapters'] ) && is_array( $attrs['chapters'] ) ) {
			$pipe = self::track_to_pipe_string( $attrs['chapters'] );
			if ( $pipe !== '' ) {
				$out['chapters'] = $pipe;
			}
		}
		if ( ! empty( $attrs['descriptions'] ) && is_array( $attrs['descriptions'] ) ) {
			$pipe = self::track_to_pipe_string( $attrs['descriptions'] );
			if ( $pipe !== '' ) {
				$out['descriptions'] = $pipe;
			}
		}
		// Able Player's shortcode reads one subtitle track. more_subtitle_tracks() sends the rest.
		if ( $subtitles !== [] ) {
			$out['subtitles'] = implode( '|', $subtitles[0] );
		}

		// Player options — emit only when not equal to the documented default.
		$option_map = [
			'autoplay'     => 'autoplay',
			'loop'         => 'loop',
			'playsinline'  => 'playsinline',
			'hidecontrols' => 'hidecontrols',
			'nowplaying'   => 'nowplaying',
			'speed'        => 'speed',
			'start'        => 'start',
			'seekinterval' => 'seekinterval',
			'width'        => 'width',
			'height'       => 'height',
		];
		foreach ( $option_map as $block_key => $sc_key ) {
			if ( ! array_key_exists( $block_key, $attrs ) ) {
				continue;
			}
			$value = $attrs[ $block_key ];
			if ( array_key_exists( $sc_key, self::ABLE_PLAYER_DEFAULTS )
				&& $value === self::ABLE_PLAYER_DEFAULTS[ $sc_key ] ) {
				continue;
			}
			// The builder omits false flags, but Able Player defaults to inline playback.
			$out[ $sc_key ] = $sc_key === 'playsinline' && $value === false ? 'false' : $value;
		}

		// Able Player's heading shortcode sets data-heading-level (1..6); 0 is set on the media tag above.
		$heading = self::heading_level( $attrs['heading'] ?? null );
		if ( $heading !== '' && $heading !== '0' ) {
			$out['heading'] = $heading;
		}

		// Poster image (separate handling — we want the URL not the ID).
		if ( ! empty( $attrs['posterId'] ) ) {
			$poster = wp_get_attachment_image_url( (int) $attrs['posterId'], 'full' );
			if ( is_string( $poster ) && $poster !== '' ) {
				$out['poster'] = $poster;
			}
		} elseif ( ! empty( $attrs['posterUrl'] ) ) {
			$out['poster'] = esc_url_raw( (string) $attrs['posterUrl'] );
		}

		return $out;
	}

	/**
	 * WordPress doesn't check the type of `anchor` or of the fields inside a track, so an array or
	 * object there counts as empty instead of becoming the word "Array".
	 *
	 * @param mixed $value
	 */
	public static function text( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Normalize Able Player's off-screen heading level ('0' or '1'..'6').
	 *
	 * Rejects 'auto', empty strings, and legacy free-text titles so invalid
	 * values never reach data-heading-level.
	 *
	 * @param mixed $value
	 */
	public static function heading_level( $value ): string {
		$level = trim( self::text( $value ) );
		return in_array( $level, [ '0', '1', '2', '3', '4', '5', '6' ], true ) ? $level : '';
	}

	/**
	 * Subtitle rows that name a file, in the order saved. A Media Library file that is gone
	 * doesn't count. Able Player 2.5.0 takes its default language from the first track before it
	 * loads a file. When that file is missing and a later one loads, its control bar never appears.
	 *
	 * @param BlockAttributes $attrs
	 * @return list<array{string, string, string}>
	 */
	private static function subtitle_rows( array $attrs ): array {
		$rows = [];
		if ( ! empty( $attrs['subtitles'] ) && is_array( $attrs['subtitles'] ) ) {
			foreach ( $attrs['subtitles'] as $row ) {
				$fields = is_array( $row ) ? self::track_fields( $row ) : null;
				if ( $fields !== null ) {
					$rows[] = $fields;
				}
			}
		}
		return $rows;
	}

	/**
	 * A <track> tag for each subtitle row after the first. Able Player prints them inside the
	 * media element after its own tracks, and its script reads every <track> it finds there.
	 *
	 * @param list<array{string, string, string}> $subtitles
	 */
	private static function more_subtitle_tracks( array $subtitles ): string {
		$html = '';
		foreach ( array_slice( $subtitles, 1 ) as [ $file, $lang, $label ] ) {
			// As Able Player does for its own track: a number is an attachment ID, and a track
			// with no language gets the site's.
			$src = esc_url( is_numeric( $file ) ? (string) wp_get_attachment_url( (int) $file ) : $file );
			if ( $src === '' ) {
				continue;
			}
			$html .= sprintf(
				"\n\t" . '<track kind="subtitles" srclang="%s"%s src="%s">',
				esc_attr( $lang !== '' ? $lang : str_replace( '_', '-', get_locale() ) ),
				// Without a label, Able Player names the track by its language.
				$label !== '' ? ' label="' . esc_attr( $label ) . '"' : '',
				$src
			);
		}
		return $html;
	}

	/**
	 * @param array<mixed> $track
	 * @return array{string, string, string}|null The attachment ID or the URL, the language and the
	 *                                            label. Null when the row names no file.
	 */
	private static function track_fields( array $track ): ?array {
		$value = '';
		$id    = (int) self::text( $track['id'] ?? '' );
		if ( $id !== 0 ) {
			$value = (string) $id;
		} elseif ( ! empty( $track['url'] ) ) {
			$value = esc_url_raw( trim( self::text( $track['url'] ) ) );
		}
		// Able Player also considers captions, descriptions and chapters when choosing its
		// default language. A deleted attachment in any of those slots can hide the controls.
		if ( $value === '' || ( is_numeric( $value ) && ! wp_get_attachment_url( (int) $value ) ) ) {
			return null;
		}
		$lang  = sanitize_text_field( self::text( $track['lang'] ?? '' ) );
		$label = sanitize_text_field( self::text( $track['label'] ?? '' ) );
		return [ $value, $lang, $label ];
	}

	/** @param array<mixed> $track */
	private static function track_to_pipe_string( array $track ): string {
		$fields = self::track_fields( $track );
		return $fields === null ? '' : implode( '|', $fields );
	}
}
