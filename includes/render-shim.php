<?php
declare( strict_types=1 );

/**
 * Render shim referenced by block.json's "render" key.
 *
 * @var BlockAttributes      $attributes See phpstan.neon.dist for the type.
 * @var string               $content
 * @var \WP_Block            $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if (
	( ! empty( $attributes['captions'] ) || ! empty( $attributes['subtitles'] ) )
	&& ( new \CourtneyR\AccessibleVideoBlock\DependencyGuard() )->is_able_player_active()
) {
	wp_enqueue_script(
		'courtneyr-avb-track-fallback',
		COURTNEYR_AVB_URL . 'includes/track-fallback.js',
		[ 'ableplayer' ],
		COURTNEYR_AVB_VERSION,
		[ 'in_footer' => true, 'strategy' => 'defer' ]
	);
}

// render() returns finished HTML, and escaping it again here would strip the player. This plugin's own
// values go through esc_html__(), esc_attr(), esc_url() or wp_kses_post(). Able Player (read at 2.5.0)
// escapes every value in the player it returns. $content is the transcript's blocks, which WordPress
// filters on save as it does all post content.
echo \CourtneyR\AccessibleVideoBlock\BlockRenderer::render( $attributes ?? [], $content ?? '', $block ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render(), as above.
