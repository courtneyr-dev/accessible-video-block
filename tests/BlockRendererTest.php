<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\BlockRenderer;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/wp-functions.php';

/**
 * Able Player ignores attributes it doesn't know and prints nothing without a
 * source it does know, so a wrong name here means a post with no player.
 */
final class BlockRendererTest extends TestCase {

	/**
	 * @dataProvider sources
	 * @param array<string, mixed> $attrs
	 */
	public function test_each_source_uses_the_name_able_player_reads( array $attrs, string $expected ): void {
		$html = BlockRenderer::render( $attrs, '', null );
		$this->assertStringContainsString( '[ableplayer ' . $expected . ']', $html );
	}

	/** @return array<string, array{array<string, mixed>, string}> */
	public static function sources(): array {
		return [
			'media library'             => [ [ 'sourceMode' => 'media', 'mediaId' => 42 ], 'media-id="42"' ],
			'media library, by default' => [ [ 'mediaId' => 42 ], 'media-id="42"' ],
			'youtube'                   => [ [ 'sourceMode' => 'youtube', 'youtubeId' => 'dQw4w9WgXcQ' ], 'youtube-id="dQw4w9WgXcQ"' ],
			'vimeo'                     => [ [ 'sourceMode' => 'vimeo', 'vimeoId' => '76979871' ], 'vimeo-id="76979871"' ],
		];
	}
}
