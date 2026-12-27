<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\ShortcodeBuilder;
use PHPUnit\Framework\TestCase;

final class ShortcodeBuilderTest extends TestCase {

	public function test_minimal_self_hosted_attachment_id(): void {
		$out = ShortcodeBuilder::build( [ 'media-id' => 42 ] );
		$this->assertSame( '[ableplayer media-id="42"]', $out );
	}

	public function test_youtube_id_with_nocookie(): void {
		$out = ShortcodeBuilder::build( [
			'youtube-id'       => 'dQw4w9WgXcQ',
			'youtube-nocookie' => true,
		] );
		$this->assertSame(
			'[ableplayer youtube-id="dQw4w9WgXcQ" youtube-nocookie="true"]',
			$out
		);
	}

	public function test_drops_empty_string_and_null_values(): void {
		$out = ShortcodeBuilder::build( [
			'id'      => 7,
			'heading' => '',
			'width'   => null,
		] );
		$this->assertSame( '[ableplayer id="7"]', $out );
	}

	public function test_emits_zero_volume(): void {
		$out = ShortcodeBuilder::build( [ 'id' => 1, 'volume' => 0 ] );
		$this->assertSame( '[ableplayer id="1" volume="0"]', $out );
	}

	public function test_quotes_values_with_spaces(): void {
		$out = ShortcodeBuilder::build( [ 'heading' => 'My Talk: An Intro' ] );
		$this->assertSame( '[ableplayer heading="My Talk: An Intro"]', $out );
	}

	public function test_escapes_double_quotes_in_values(): void {
		$out = ShortcodeBuilder::build( [ 'heading' => 'A "great" talk' ] );
		$this->assertSame( '[ableplayer heading="A &quot;great&quot; talk"]', $out );
	}

	/**
	 * A ] ends a shortcode even inside quotes, so the rest of the value would land on the page.
	 *
	 * @dataProvider values_wordpress_would_misread
	 */
	public function test_encodes_characters_that_break_the_shortcode( string $value, string $expected ): void {
		$this->assertSame(
			'[ableplayer heading="' . $expected . '"]',
			ShortcodeBuilder::build( [ 'heading' => $value ] )
		);
	}

	/** @return array<string, array{string, string}> */
	public static function values_wordpress_would_misread(): array {
		return [
			'square brackets' => [ 'English [CC]', 'English &#91;CC&#93;' ],
			'angle brackets'  => [ 'a < b > c', 'a &lt; b &gt; c' ],
			'backslash'       => [ 'a\x3cb', 'a&#92;x3cb' ],
		];
	}

	public function test_pipe_separator_track_format_passes_through(): void {
		$out = ShortcodeBuilder::build( [
			'captions' => '123|en|English',
		] );
		$this->assertSame( '[ableplayer captions="123|en|English"]', $out );
	}

	public function test_boolean_true_becomes_string_true(): void {
		$out = ShortcodeBuilder::build( [ 'autoplay' => true ] );
		$this->assertSame( '[ableplayer autoplay="true"]', $out );
	}

	public function test_boolean_false_is_dropped(): void {
		$out = ShortcodeBuilder::build( [ 'id' => 1, 'autoplay' => false ] );
		$this->assertSame( '[ableplayer id="1"]', $out );
	}

	public function test_attribute_order_is_preserved(): void {
		$out = ShortcodeBuilder::build( [
			'id'      => 1,
			'heading' => 'Test',
			'volume'  => 5,
		] );
		$this->assertSame( '[ableplayer id="1" heading="Test" volume="5"]', $out );
	}

	public function test_empty_attrs_array_returns_bare_shortcode(): void {
		$this->assertSame( '[ableplayer]', ShortcodeBuilder::build( [] ) );
	}

	public function test_content_goes_between_an_opening_and_a_closing_tag(): void {
		$out = ShortcodeBuilder::build( [ 'media-id' => 42 ], '<track src="fr.vtt">' );
		$this->assertSame( '[ableplayer media-id="42"]<track src="fr.vtt">[/ableplayer]', $out );
	}

	/**
	 * WordPress runs a shortcode it finds inside an HTML attribute, and [/ableplayer] in the text
	 * between two tags would end this shortcode early.
	 */
	public function test_encodes_brackets_in_content(): void {
		$out = ShortcodeBuilder::build( [ 'media-id' => 42 ], '<track label="[gallery]">[/ableplayer]<track src="de.vtt">' );
		$this->assertSame(
			'[ableplayer media-id="42"]<track label="&#91;gallery&#93;">&#91;/ableplayer&#93;<track src="de.vtt">[/ableplayer]',
			$out
		);
	}
}
