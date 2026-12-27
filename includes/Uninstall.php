<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock;

final class Uninstall {

	public static function run(): void {
		// Failed caption downloads use transients that expire after three minutes.
		delete_post_meta_by_key( '_avb_transcript_cache' );
	}
}
