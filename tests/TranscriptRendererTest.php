<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\TranscriptRenderer;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/wp-transcript-functions.php';

final class TranscriptRendererTest extends TestCase {

	private const FROM_CAPTIONS = [
		'transcriptMode' => 'vtt',
		'captions'       => [ 'url' => 'https://example.org/captions.vtt' ],
	];

	/** @dataProvider captions */
	public function test_brackets_in_captions_show_as_typed( string $caption ): void {
		$GLOBALS['avb_test'] = [
			'file'  => "WEBVTT\n\n00:00.000 --> 00:02.000\n" . $caption,
			'cache' => [],
			'meta'  => [],
		];
		$this->assert_shows( $caption, TranscriptRenderer::render( self::FROM_CAPTIONS, '', 7 ) );

		// Now only post meta holds the transcript, in the form earlier versions stored.
		$GLOBALS['avb_test']['file']  = '';
		$GLOBALS['avb_test']['cache'] = [];
		$this->assertSame( [ [ $caption ] ], array_values( $GLOBALS['avb_test']['meta']['_avb_transcript_cache'] ) );
		$this->assert_shows( $caption, TranscriptRenderer::render( self::FROM_CAPTIONS, '', 7 ) );
	}

	/** @return array<string, array{string}> */
	public static function captions(): array {
		return [
			'sound'          => [ '[music]' ],
			'sound and text' => [ '[laughs] Hi there.' ],
			'two pairs'      => [ '[[aside]]' ],
		];
	}

	public function test_transcript_blocks_stay_as_written(): void {
		$html = TranscriptRenderer::render( [ 'transcriptMode' => 'innerblocks' ], '<p>[caption]</p>', 7 );
		$this->assertStringContainsString( '<p>[caption]</p>', $html );
	}

	private function assert_shows( string $caption, string $html ): void {
		$expected = '<p>' . str_replace( [ '[', ']' ], [ '&#091;', '&#093;' ], $caption ) . '</p>';
		$this->assertStringContainsString( $expected, $html );
		$this->assertStringContainsString( $caption, html_entity_decode( $html ) );
	}
}
