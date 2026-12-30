<?php
/**
 * Block Bindings API source for sprinkling RoxyAPI content into core blocks.
 *
 * Lets users bind a core/paragraph to roxyapi/daily-text with args
 * like {"sign":"leo"} and have the daily overview render inline.
 *
 * Secondary surface only. Bindings only handle scalar string values.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Support\Sanitize;

class Bindings {

	/**
	 * Register block binding sources.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_sources' ) );
	}

	/**
	 * Register the roxyapi/daily-text binding source.
	 *
	 * @return void
	 */
	public static function register_sources(): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'roxyapi/daily-text',
			array(
				'label'              => __( 'RoxyAPI Daily Horoscope', 'roxyapi' ),
				'get_value_callback' => array( self::class, 'daily_text_value' ),
				'uses_context'       => array( 'roxyapi/sign' ),
			)
		);
	}

	/**
	 * Return the daily horoscope overview text for a given sign.
	 *
	 * @param array<string, string> $source_args Block binding source arguments.
	 * @return string
	 */
	public static function daily_text_value( array $source_args ): string {
		$sign = Sanitize::zodiac_sign( $source_args['sign'] ?? 'aries' );
		if ( ! class_exists( '\\RoxyAPI\\Generated\\Client' ) ) {
			return '';
		}
		// The site day, as `[roxy_horoscope]` sends it: omitted, the API rolls over at 00:00 UTC.
		$data = \RoxyAPI\Generated\Client::getDailyHoroscope( $sign, null, Sanitize::date_string( 'today' ) );
		if ( is_wp_error( $data ) || ! is_array( $data ) ) {
			return '';
		}
		if ( ! isset( $data['overview'] ) ) {
			return '';
		}
		// Defense-in-depth: the binding return is inserted into a core/paragraph
		// as text. Strip any HTML the upstream service might surface (none today,
		// but shielding against future API changes) and bound the length so an
		// unexpectedly long payload cannot blow up a paragraph layout.
		$overview = wp_strip_all_tags( (string) $data['overview'] );
		return mb_substr( $overview, 0, 800 );
	}
}
