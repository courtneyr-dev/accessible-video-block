<?php
/**
 * Adds one post with the block for tests/minimum-runtime.sh.
 */

require '/wordpress/wp-load.php';

wp_insert_post(
	[
		'post_status'  => 'publish',
		'post_name'    => 'video-demo',
		'post_title'   => 'Video demo',
		'post_content' => '<!-- wp:courtneyr/accessible-video {"sourceMode":"youtube","youtubeId":"dQw4w9WgXcQ"} -->'
			. '<!-- wp:paragraph --><p>Transcript text.</p><!-- /wp:paragraph -->'
			. '<!-- /wp:courtneyr/accessible-video -->',
	]
);

$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );
$GLOBALS['wp_rewrite']->flush_rules();

error_log( 'minimum-runtime: log is on' );
