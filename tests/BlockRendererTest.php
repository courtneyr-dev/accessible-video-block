<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\BlockRenderer;
use CourtneyR\AccessibleVideoBlock\TranscriptRenderer;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/wp-functions.php';
require_once __DIR__ . '/fixtures/wp-texturize.php';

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

	/**
	 * Each page gets a fresh request since Able Player uses the first element with a given id.
	 *
	 * @dataProvider pages
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @param list<array<string, mixed>> $blocks
	 * @param list<string>               $expected
	 */
	public function test_each_native_transcript_has_a_target_of_its_own( array $blocks, array $expected ): void {
		$page = [];
		foreach ( $blocks as $attrs ) {
			$page[] = BlockRenderer::render( $attrs, '', null );
		}
		$this->assertSame( $expected, $page );
	}

	/** @return array<string, array{list<array<string, mixed>>, list<string>}> The blocks on a page, then what each one prints. */
	public static function pages(): array {
		$vimeo   = [ 'sourceMode' => 'vimeo', 'vimeoId' => '45632100', 'transcriptMode' => 'native' ];
		$youtube = [ 'sourceMode' => 'youtube', 'youtubeId' => 'dQw4w9WgXcQ', 'transcriptMode' => 'native' ];
		$media   = [ 'sourceMode' => 'media', 'mediaId' => 42, 'transcriptMode' => 'native' ];
		$intro   = [ 'anchor' => 'intro' ];
		// What a block prints: the player is sent a target, and the element with that id follows it.
		$shows = static function ( string $target, string $video = 'vimeo-id="45632100"' ): string {
			return '<figure class="wp-block-courtneyr-accessible-video">[ableplayer ' . $video . ' transcript-div="' . $target . '"]'
				. '<div id="' . $target . '" class="avb-transcript avb-transcript--native"></div></figure>';
		};

		return [
			// With no anchor, the id comes from the block's settings.
			'one block, as before'                     => [ [ $vimeo ], [ $shows( 'avb-transcript-261c6cda' ) ] ],
			'the same block twice'                     => [
				[ $vimeo, $vimeo ],
				[ $shows( 'avb-transcript-261c6cda' ), $shows( 'avb-transcript-261c6cda-2' ) ],
			],
			'three videos, as before'                  => [
				[ $vimeo, $youtube, $media ],
				[
					$shows( 'avb-transcript-261c6cda' ),
					$shows( 'avb-transcript-afc3a009', 'youtube-id="dQw4w9WgXcQ"' ),
					$shows( 'avb-transcript-ea324071', 'media-id="42"' ),
				],
			],
			'an anchor, as before'                     => [ [ $vimeo + $intro ], [ $shows( 'avb-transcript-intro' ) ] ],
			'one anchor on three videos'               => [
				[ $vimeo + $intro, $youtube + $intro, $media + $intro ],
				[
					$shows( 'avb-transcript-intro' ),
					$shows( 'avb-transcript-intro-2', 'youtube-id="dQw4w9WgXcQ"' ),
					$shows( 'avb-transcript-intro-3', 'media-id="42"' ),
				],
			],
			// The second block's number makes the id that the third block's anchor asks for.
			'an anchor that matches a numbered id'     => [
				[ $vimeo + $intro, $vimeo + $intro, $vimeo + [ 'anchor' => 'intro-2' ] ],
				[ $shows( 'avb-transcript-intro' ), $shows( 'avb-transcript-intro-2' ), $shows( 'avb-transcript-intro-2-2' ) ],
			],
			'that anchor first'                        => [
				[ $vimeo + [ 'anchor' => 'intro-2' ], $vimeo + $intro, $vimeo + $intro ],
				[ $shows( 'avb-transcript-intro-2' ), $shows( 'avb-transcript-intro' ), $shows( 'avb-transcript-intro-3' ) ],
			],
			// Only the letters, digits, _ and - of an anchor reach the id, so these three are one name.
			'anchors that differ in punctuation'       => [
				[ $vimeo + $intro, $vimeo + [ 'anchor' => 'intro!' ], $vimeo + [ 'anchor' => 'in tro' ] ],
				[ $shows( 'avb-transcript-intro' ), $shows( 'avb-transcript-intro-2' ), $shows( 'avb-transcript-intro-3' ) ],
			],
			'anchors with nothing that reaches the id' => [
				[ $vimeo + [ 'anchor' => '!!!' ], $vimeo + [ 'anchor' => [ 'intro' ] ] ],
				[ $shows( 'avb-transcript-' ), $shows( 'avb-transcript--2' ) ],
			],
		];
	}

	/**
	 * A transcript written in the block, or made from a caption file, is printed in the block.
	 * Able Player is sent no target for it, and it takes no number from a native transcript that
	 * has the same anchor.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_other_transcript_modes_get_no_target_and_take_no_number(): void {
		$GLOBALS['avb_test'] = [ 'file' => "WEBVTT\n\n00:00.000 --> 00:02.000\nFrom the file." ];

		$video     = [ 'sourceMode' => 'vimeo', 'vimeoId' => '45632100', 'anchor' => 'intro' ];
		$native    = $video + [ 'transcriptMode' => 'native' ];
		$written   = $video + [ 'transcriptMode' => 'innerblocks' ];
		$from_file = $video + [ 'transcriptMode' => 'vtt', 'captions' => [ 'url' => 'https://example.org/captions.vtt' ] ];

		$page = [];
		foreach ( [ [ $native, '' ], [ $written, '<p>Written in the block.</p>' ], [ $from_file, '' ], [ $video, '' ], [ $native, '' ] ] as [ $attrs, $content ] ) {
			$page[] = BlockRenderer::render( $attrs, $content, null );
		}

		$player = '<figure class="wp-block-courtneyr-accessible-video">[ableplayer vimeo-id="45632100"';
		$words  = '<details class="avb-transcript"><summary>View transcript</summary><div class="avb-transcript__body"><p>%s</p></div></details></figure>';
		$this->assertSame(
			[
				$player . ' transcript-div="avb-transcript-intro"]<div id="avb-transcript-intro" class="avb-transcript avb-transcript--native"></div></figure>',
				$player . ']' . sprintf( $words, 'Written in the block.' ),
				$player . ' captions="https://example.org/captions.vtt||"]' . sprintf( $words, 'From the file.' ),
				$player . ']</figure>',
				$player . ' transcript-div="avb-transcript-intro-2"]<div id="avb-transcript-intro-2" class="avb-transcript avb-transcript--native"></div></figure>',
			],
			$page
		);
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_native_target_when_rendered_without_a_shortcode(): void {
		$attrs = [ 'transcriptMode' => 'native', 'anchor' => 'intro' ];
		$this->assertSame(
			'<div id="avb-transcript-intro" class="avb-transcript avb-transcript--native"></div>',
			TranscriptRenderer::render( $attrs, '', 7 )
		);
	}
}
