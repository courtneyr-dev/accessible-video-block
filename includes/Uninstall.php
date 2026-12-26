<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock;

final class Uninstall {

	public static function run(): void {
		// Sweep transcript cache post meta. We never wrote options or rows to
		// custom tables, so this is the only thing to clean up.
		delete_post_meta_by_key( '_avb_transcript_cache' );
	}
}
