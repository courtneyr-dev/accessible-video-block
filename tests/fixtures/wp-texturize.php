<?php
/**
 * A small stand-in for wptexturize(): a quote curls open at the start or after a space or bracket,
 * and closed anywhere else.
 */

declare( strict_types=1 );

if ( ! function_exists( 'wptexturize' ) ) {
	function wptexturize( string $text ): string {
		$text = preg_replace( '/(?<![^\s\[])"/', '&#8220;', $text );
		return str_replace( [ '"', "'" ], [ '&#8221;', '&#8217;' ], $text );
	}
}
