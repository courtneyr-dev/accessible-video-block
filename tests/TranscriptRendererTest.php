<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\TranscriptRenderer;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/wp-transcript-functions.php';
require_once __DIR__ . '/fixtures/wp-texturize.php';

final class TranscriptRendererTest extends TestCase {

	private const FROM_CAPTIONS = [
		'transcriptMode' => 'vtt',
		'captions'       => [ 'url' => 'https://example.org/captions.vtt' ],
	];

	/** @dataProvider captions */
	public function test_brackets_and_quotes_in_captions_show_as_typed( string $caption, string $shown ): void {
		$GLOBALS['avb_test'] = [
			'file'  => "WEBVTT\n\n00:00.000 --> 00:02.000\n" . $caption,
			'cache' => [],
			'meta'  => [],
		];
		$this->assert_shows( $shown, TranscriptRenderer::render( self::FROM_CAPTIONS, '', 7 ) );

		// Now only post meta holds the transcript, in the form earlier versions stored.
		$GLOBALS['avb_test']['file']  = '';
		$GLOBALS['avb_test']['cache'] = [];
		$this->assertSame( [ [ $caption ] ], array_values( $GLOBALS['avb_test']['meta']['_avb_transcript_cache'] ) );
		$this->assert_shows( $shown, TranscriptRenderer::render( self::FROM_CAPTIONS, '', 7 ) );
	}

	/** @return array<string, array{string, string}> The caption in the file, then the words a reader sees. */
	public static function captions(): array {
		return [
			'sound'                 => [ '[music]', '[music]' ],
			'sound and text'        => [ '[laughs] Hi there.', '[laughs] Hi there.' ],
			'two pairs'             => [ '[[aside]]', '[[aside]]' ],
			'encoded, two digits'   => [ '&#91;music&#93;', '[music]' ],
			'encoded, three digits' => [ '&#091;music&#093;', '[music]' ],
			'encoded, hex'          => [ '&#x5b;music&#x5d;', '[music]' ],
			'quotes in brackets'    => [ '["Hello"]', '[“Hello”]' ],
			'height in brackets'    => [ "[5'10\"]", '[5’10”]' ],
		];
	}

	public function test_transcript_blocks_stay_as_written(): void {
		$html = TranscriptRenderer::render( [ 'transcriptMode' => 'innerblocks' ], '<p>[caption]</p>', 7 );
		$this->assertStringContainsString( '<p>[caption]</p>', $html );
	}

	private function assert_shows( string $shown, string $html ): void {
		$this->assertStringContainsString( '<p>' . $shown . '</p>', html_entity_decode( $html ) );
		// One form for every bracket, whichever way the file wrote it.
		$this->assertSame( substr_count( $shown, '[' ), substr_count( $html, '&#x5b;' ) );
		$this->assertSame( substr_count( $shown, ']' ), substr_count( $html, '&#x5d;' ) );
	}
}
