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
			'inline on by default'      => [ [ 'mediaId' => 42, 'playsinline' => true ], 'media-id="42"' ],
			'inline turned off'         => [
				[ 'mediaId' => 42, 'playsinline' => false, 'autoplay' => false, 'loop' => false ],
				'media-id="42" playsinline="false"',
			],
			'youtube'                   => [ [ 'sourceMode' => 'youtube', 'youtubeId' => 'dQw4w9WgXcQ' ], 'youtube-id="dQw4w9WgXcQ"' ],
			'vimeo'                     => [ [ 'sourceMode' => 'vimeo', 'vimeoId' => '76979871' ], 'vimeo-id="76979871"' ],
		];
	}

	/**
	 * Able Player's shortcode reads one subtitle track. It prints whatever sits between the
	 * shortcode's tags inside the video, so every later track goes there as a <track> tag.
	 *
	 * @dataProvider subtitle_rows
	 * @param array<mixed> $rows
	 */
	public function test_every_subtitle_track_reaches_able_player( array $rows, string $expected ): void {
		$html = BlockRenderer::render(
			[
				'sourceMode' => 'vimeo',
				'vimeoId'    => '45632100',
				'subtitles'  => $rows,
			],
			'',
			null
		);
		$this->assertSame( '<figure class="wp-block-courtneyr-accessible-video">' . $expected . '</figure>', $html );
	}

	/** @return array<string, array{array<mixed>, string}> The rows saved in the block, then what Able Player is sent. */
	public static function subtitle_rows(): array {
		$es    = [ 'url' => 'https://example.org/es.vtt', 'lang' => 'es' ];
		$fr    = [ 'url' => 'https://example.org/fr.vtt', 'lang' => 'fr' ];
		$first = '[ableplayer vimeo-id="45632100" subtitles="https://example.org/es.vtt|es|"]';
		$track = "\n\t" . '<track kind="subtitles" srclang="fr" src="https://example.org/fr.vtt">';
		$end   = '[/ableplayer]';

		return [
			'two languages'                         => [ [ $es, $fr ], $first . $track . $end ],
			'three languages, in the order saved'   => [
				[ $es, $fr, [ 'url' => 'https://example.org/de.vtt', 'lang' => 'de', 'label' => 'Deutsch' ] ],
				$first . $track . "\n\t" . '<track kind="subtitles" srclang="de" label="Deutsch" src="https://example.org/de.vtt">' . $end,
			],
			'Media Library files, by ID'            => [
				[
					[ 'id' => 26, 'url' => 'https://example.org/renamed.vtt', 'lang' => 'es' ],
					[ 'id' => 27, 'url' => 'https://example.org/renamed.vtt', 'lang' => 'fr' ],
				],
				'[ableplayer vimeo-id="45632100" subtitles="26|es|"]'
					. "\n\t" . '<track kind="subtitles" srclang="fr" src="https://example.org/uploads/27.vtt">' . $end,
			],
			'a Media Library file that is gone'     => [ [ $es, [ 'id' => 404, 'lang' => 'it' ], $fr ], $first . $track . $end ],
			// Able Player 2.5.0 takes its default language from the first track before it loads a file.
			// When that file is gone and a later one loads, its control bar never appears, so a file
			// that is gone never reaches it.
			'the first Media Library file is gone'  => [
				[ [ 'id' => 404, 'lang' => 'es' ], $fr ],
				'[ableplayer vimeo-id="45632100" subtitles="https://example.org/fr.vtt|fr|"]',
			],
			'the first two files are gone'          => [
				[
					[ 'id' => 404, 'lang' => 'es' ],
					[ 'id' => 405, 'lang' => 'it' ],
					[ 'id' => 27, 'lang' => 'fr' ],
					[ 'url' => 'https://example.org/de.vtt', 'lang' => 'de' ],
				],
				'[ableplayer vimeo-id="45632100" subtitles="27|fr|"]'
					. "\n\t" . '<track kind="subtitles" srclang="de" src="https://example.org/de.vtt">' . $end,
			],
			'the only Media Library file is gone'   => [ [ [ 'id' => 404, 'lang' => 'es' ] ], '[ableplayer vimeo-id="45632100"]' ],
			'punctuation in a label and an address' => [
				[ $es, [ 'url' => 'https://example.org/fr.vtt?v=1&t[]=2', 'lang' => 'fr', 'label' => 'Français [CC] "complet" & plus' ] ],
				$first . "\n\t" . '<track kind="subtitles" srclang="fr" label="Français &#91;CC&#93; &quot;complet&quot; &amp; plus"'
					. ' src="https://example.org/fr.vtt?v=1&#038;t%5B%5D=2">' . $end,
			],
			'text that looks like a shortcode'      => [
				[ $es, [ 'url' => 'https://example.org/fr.vtt', 'lang' => '[embed]', 'label' => '[gallery][/ableplayer]' ] ],
				$first . "\n\t" . '<track kind="subtitles" srclang="&#91;embed&#93;" label="&#91;gallery&#93;&#91;/ableplayer&#93;"'
					. ' src="https://example.org/fr.vtt">' . $end,
			],
			'rows with no file, first and between'  => [ [ [], [ 'lang' => 'de' ], 'es', $es, [ 'url' => ' ' ], $fr ], $first . $track . $end ],
			'no language, so the site language'     => [
				[ $es, [ 'url' => 'https://example.org/fr.vtt' ] ],
				$first . "\n\t" . '<track kind="subtitles" srclang="en-US" src="https://example.org/fr.vtt">' . $end,
			],
			'one language, as before'               => [
				[ [ 'url' => 'https://example.org/es.vtt', 'lang' => 'es', 'label' => 'Español' ] ],
				'[ableplayer vimeo-id="45632100" subtitles="https://example.org/es.vtt|es|Español"]',
			],
			'no row with a file, as before'         => [ [ [], [ 'lang' => 'es' ] ], '[ableplayer vimeo-id="45632100"]' ],
		];
	}

	public function test_missing_media_library_tracks_leave_the_other_language_playable(): void {
		$attrs = [
			'sourceMode' => 'vimeo',
			'vimeoId'    => '45632100',
			'subtitles'  => [ [ 'id' => 26, 'lang' => 'fr' ] ],
		];
		foreach ( [ 'captions', 'chapters', 'descriptions' ] as $kind ) {
			$attrs[ $kind ] = [ 'id' => 999999, 'lang' => 'en' ];
			$this->assertSame(
				'<figure class="wp-block-courtneyr-accessible-video">[ableplayer vimeo-id="45632100" subtitles="26|fr|"]</figure>',
				BlockRenderer::render( $attrs, '', null ),
				$kind
			);
			$attrs[ $kind ] = [ 'id' => 8, 'lang' => 'en' ];
			$this->assertStringContainsString( $kind . '="8|en|"', BlockRenderer::render( $attrs, '', null ) );
			unset( $attrs[ $kind ] );
		}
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

	/**
	 * Able Player's heading shortcode sets data-heading-level (1..6). Zero is handled
	 * on the media element directly, and free-text or out-of-range values are dropped.
	 *
	 * @dataProvider heading_cases
	 * @param mixed $heading
	 */
	public function test_heading_level_only_passes_valid_levels_to_able_player( $heading, string $expected_level, string $expected_shortcode ): void {
		$this->assertSame( $expected_level, BlockRenderer::heading_level( $heading ) );

		$html = BlockRenderer::render(
			[
				'sourceMode' => 'youtube',
				'youtubeId'  => 'dQw4w9WgXcQ',
				'heading'    => $heading,
			],
			'',
			null
		);
		$this->assertSame(
			'<figure class="wp-block-courtneyr-accessible-video">' . $expected_shortcode . '</figure>',
			$html
		);
	}

	/** @return array<string, array{mixed, string, string}> */
	public static function heading_cases(): array {
		$base = '[ableplayer youtube-id="dQw4w9WgXcQ"]';
		return [
			'heading 1'       => [ '1', '1', '[ableplayer youtube-id="dQw4w9WgXcQ" heading="1"]' ],
			'heading 3'       => [ '3', '3', '[ableplayer youtube-id="dQw4w9WgXcQ" heading="3"]' ],
			'heading 6'       => [ '6', '6', '[ableplayer youtube-id="dQw4w9WgXcQ" heading="6"]' ],
			'zero no heading' => [ '0', '0', $base ],
			'auto default'    => [ 'auto', '', $base ],
			'empty string'    => [ '', '', $base ],
			'free text title' => [ 'My Talk: An Intro', '', $base ],
			'out of range'    => [ '7', '', $base ],
			'negative'        => [ '-1', '', $base ],
		];
	}
}
