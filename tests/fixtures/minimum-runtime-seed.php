<?php
/**
 * Adds editor and subtitle fixtures for tests/minimum-runtime.sh.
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

// Five seconds of silent, unsigned 8-bit PCM. No third-party media or codec required.
$samples = str_repeat( chr( 128 ), 40000 );
$wav     = 'RIFF' . pack( 'V', 36 + strlen( $samples ) ) . 'WAVEfmt '
	. pack( 'VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8 ) . 'data' . pack( 'V', strlen( $samples ) ) . $samples;
$upload  = wp_upload_bits( 'silence.wav', null, $wav );
if ( $upload['error'] ) {
	throw new RuntimeException( $upload['error'] );
}
$media = wp_insert_attachment(
	[
		'post_mime_type' => 'audio/wav',
		'post_title'     => 'Silence',
		'post_status'    => 'inherit',
	],
	$upload['file']
);
$attrs = [
	'sourceMode'     => 'media',
	'mediaId'        => $media,
	'playsinline'    => false,
	'volume'         => 0,
	'heading'        => '0',
	'subtitles'      => [
		[ 'url' => home_url( '/missing.vtt' ), 'lang' => 'es' ],
		[ 'url' => home_url( '/available.vtt' ), 'lang' => 'fr' ],
	],
	'transcriptMode' => 'native',
];
wp_insert_post(
	[
		'post_status'  => 'publish',
		'post_name'    => 'captions-demo',
		'post_title'   => 'Missing first subtitle',
		'post_content' => wp_slash( '<!-- wp:courtneyr/accessible-video ' . wp_json_encode( $attrs ) . ' /-->' ),
	]
);

$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );
$GLOBALS['wp_rewrite']->flush_rules();

// The welcome guide covers the editor on a first visit, so mark it as seen.
update_user_meta(
	1,
	'wp_persisted_preferences',
	[
		'core'           => [ 'welcomeGuide' => false ],
		'core/edit-post' => [ 'welcomeGuide' => false ],
		'_modified'      => '2026-01-01T00:00:00.000Z',
	]
);

error_log( 'minimum-runtime: log is on' );
