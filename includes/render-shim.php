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

echo \CourtneyR\AccessibleVideoBlock\BlockRenderer::render(
	$attributes ?? [],
	$content ?? '',
	$block ?? null
);
