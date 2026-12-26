<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock;

final class ShortcodeBuilder {

	private const ENCODE = [
		'"'  => '&quot;',
		'['  => '&#91;',
		']'  => '&#93;',
		'<'  => '&lt;',
		'>'  => '&gt;',
		'\\' => '&#92;',
	];

	/**
	 * Build an [ableplayer] shortcode string from an attribute map.
	 *
	 * Drop rules:
	 *   - null, empty string, and bool false are dropped (false is Able Player's
	 *     default for nearly every flag, so emitting it adds noise).
	 *   - Bool true emits the literal string "true".
	 *   - Integer 0 is preserved (volume=0 is meaningful).
	 *
	 * Quoting:
	 *   - Every value is wrapped in double quotes so multi-word values, pipe-separator
	 *     track values, and colons survive WP's shortcode parser unchanged.
	 *   - Characters the shortcode parser acts on are encoded as HTML entities. A ] ends
	 *     the shortcode even inside quotes, and the rest of the value would be printed on
	 *     the page. A backslash starts an escape, and an unclosed < empties the value.
	 *   - Able Player's esc_attr() and esc_url() keep these entities, so the browser shows
	 *     the original characters.
	 *
	 * @param array<string, scalar|null> $attrs Attribute name => value.
	 */
	public static function build( array $attrs ): string {
		$parts = [];
		foreach ( $attrs as $key => $value ) {
			if ( $value === null || $value === '' || $value === false ) {
				continue;
			}
			if ( $value === true ) {
				$value = 'true';
			}
			$escaped = strtr( (string) $value, self::ENCODE );
			$parts[] = sprintf( '%s="%s"', $key, $escaped );
		}
		return '[ableplayer' . ( $parts ? ' ' . implode( ' ', $parts ) : '' ) . ']';
	}
}
