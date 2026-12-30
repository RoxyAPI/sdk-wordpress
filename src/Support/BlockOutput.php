<?php
/**
 * Echoes trusted reading markup from a block render.php.
 *
 * @remarks A block render.php is captured via output buffering, so it must echo. The markup comes from {@link \RoxyAPI\Support\ComponentRenderer} (or a hero shortcode): the tag is validated, attributes are escaped, the JSON payload is `JSON_HEX_TAG` encoded, and the fallback is escaped by {@link \RoxyAPI\Support\GenericRenderer}. It is the same string the shortcode path returns and WordPress echoes. `wp_kses_post` strips the custom element and its `<script>` data island, so blocks echo it directly.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BlockOutput {

	/**
	 * Echo trusted, self-escaped reading markup, carrying the block's own
	 * colour, spacing, alignment, font size, class and anchor.
	 *
	 * @param string $html Markup from ComponentRenderer or a hero shortcode.
	 */
	public static function render( string $html ): void {
		echo self::with_wrapper_attributes( $html, get_block_wrapper_attributes() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted self-escaped renderer output; the merged attributes are core's, re-escaped by the tag processor.
	}

	/**
	 * Merge block wrapper attributes into the first element of the markup,
	 * the reading or form surface, rather than wrapping it in a new element,
	 * so a block nobody styled renders as before plus its core block class.
	 * Classes add, a style appends, any other attribute (the anchor `id`) is
	 * set only where the element has none. Empty markup stays empty.
	 *
	 * @param string $html    Markup to carry the attributes.
	 * @param string $wrapper Attributes as `get_block_wrapper_attributes()` returns them.
	 * @return string
	 */
	public static function with_wrapper_attributes( string $html, string $wrapper ): string {
		$source = new \WP_HTML_Tag_Processor( '<div ' . $wrapper . '>' );
		$target = new \WP_HTML_Tag_Processor( $html );
		if ( $wrapper === '' || ! $source->next_tag() || ! $target->next_tag() ) {
			return $html;
		}
		foreach ( (array) $source->get_attribute_names_with_prefix( '' ) as $name ) {
			$value = (string) $source->get_attribute( $name );
			if ( $name === 'class' ) {
				foreach ( explode( ' ', $value ) as $class ) {
					$target->add_class( $class );
				}
			} elseif ( $name === 'style' ) {
				$own = $target->get_attribute( 'style' );
				$target->set_attribute( 'style', is_string( $own ) && trim( $own ) !== '' ? rtrim( trim( $own ), ';' ) . ';' . $value : $value );
			} elseif ( $target->get_attribute( $name ) === null ) {
				$target->set_attribute( $name, $value );
			}
		}
		return $target->get_updated_html();
	}

	/**
	 * Map block attribute keys (camelCase, from block.json) to the snake_case keys the generated shortcode `render()` reads.
	 *
	 * @remarks A generated block's render.php hands its `$attributes` straight to the shared `Shortcode::render()`, which resolves inputs with `shortcode_atts()` keyed in snake_case (WordPress lowercases shortcode attribute names, so the generator emits snake_case shortcode attrs while block.json keeps the camelCase API param name). Passing camelCase keys through unchanged means a block's `fullName`, `birthDate`, `nodeType`, etc. never match: required inputs fall back to empty (the reading fails) and optional ones are silently ignored. The generated shortcode key is exactly the snake_case of the block key, so a plain camelCase to snake_case rewrite of the keys lines them up. Single-word keys (`date`, `latitude`, `id`) are unchanged.
	 *
	 * @remarks An attribute the site owner has not set is DROPPED rather than passed as an empty string, because `shortcode_atts()` only fills in keys that are absent. Every block.json here declares `default: ""`, so passing the untouched value through would hand the shortcode an empty string where its own default belongs, and a headline reading whose shortcode defaults `tz` to `UTC` or `spread` to `daily` would silently lose it. There is one home for a default that way: the shortcode. Long-tail shortcodes default every attribute to an empty string, so this drops nothing they would have used.
	 *
	 * @param array<string, mixed> $attributes Block attributes keyed in camelCase.
	 * @return array<string, mixed> The set values, keyed in snake_case for `shortcode_atts()`.
	 */
	public static function to_shortcode_atts( array $attributes ): array {
		$atts = array();
		foreach ( $attributes as $key => $value ) {
			if ( $value === '' || $value === null ) {
				continue;
			}
			$snake          = strtolower( (string) preg_replace( '/([a-z0-9])([A-Z])/', '$1_$2', (string) $key ) );
			$atts[ $snake ] = $value;
		}
		return $atts;
	}
}
