<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\TranscriptCache;
use CourtneyR\AccessibleVideoBlock\TranscriptRenderer;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/wp-transcript-functions.php';

final class TranscriptCacheTest extends TestCase {

	private const URL = 'https://example.org/captions.vtt';

	protected function setUp(): void {
		$GLOBALS['avb_test'] = [
			'file'      => '',
			'cache'     => [],
			'meta'      => [],
			'requested' => [],
		];
	}

	/**
	 * @dataProvider etags
	 * @param mixed $etag
	 */
	public function test_any_etag_can_key_a_transcript( $etag ): void {
		$GLOBALS['avb_test']['etag'] = $etag;
		TranscriptCache::set( self::URL, 7, [ 'Hello.' ] );
		$this->assertSame( [ 'Hello.' ], TranscriptCache::get( self::URL, 7 ) );
	}

	/** @return array<string, array{mixed}> */
	public static function etags(): array {
		return [
			'text'     => [ '"a"' ],
			'number'   => [ 123 ],
			'repeated' => [ [ '"a"', '"b"' ] ],
			'missing'  => [ null ],
		];
	}

	public function test_damaged_entry_counts_as_missing(): void {
		TranscriptCache::set( self::URL, 7, [ 'Hello.' ] );
		$key = array_keys( $GLOBALS['avb_test']['cache'] )[0];

		$GLOBALS['avb_test']['cache'][ $key ] = [ [ 'damaged' ] ];
		$this->assertNull( TranscriptCache::get( self::URL, 7 ) );

		$GLOBALS['avb_test']['cache'] = [];
		$GLOBALS['avb_test']['meta']  = [ '_avb_transcript_cache' => [ $key => [ [ 'damaged' ] ] ] ];
		$this->assertNull( TranscriptCache::get( self::URL, 7 ) );
	}

	public function test_empty_transcript_stays_cached(): void {
		TranscriptCache::set( self::URL, 7, [] );
		$this->assertSame( [], TranscriptCache::get( self::URL, 7 ) );
	}

	public function test_unusable_track_url_makes_no_request(): void {
		$attrs = [
			'transcriptMode' => 'vtt',
			'captions'       => [ 'url' => [ 'not text' ] ],
		];
		$this->assertSame( '', TranscriptRenderer::render( $attrs, '', 7 ) );
		$this->assertSame( [], $GLOBALS['avb_test']['requested'] );
	}
}
