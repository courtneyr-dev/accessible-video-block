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
}
