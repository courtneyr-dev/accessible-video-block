<?php
/**
 * Constants whose values PHPStan can't work out, because plugin_dir_path() and plugin_dir_url() set them.
 */

declare( strict_types=1 );

define( 'COURTNEYR_AVB_DIR', '/plugin/' );
define( 'COURTNEYR_AVB_URL', 'https://example.org/plugin/' );
