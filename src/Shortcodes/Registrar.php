<?php
/**
 * Shortcode registration. Hero shortcodes register first; generated shortcodes
 * skip any tag already registered. Hero always wins.
 *
 * Every long-tail tag points at one dispatcher, so a class loads only when
 * its tag renders: a page with no reading compiles none of them.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Shortcodes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Generated\ShortcodeMap;
use RoxyAPI\Support\Templates;
use WP_Error;

class Registrar {

	/**
	 * Hero shortcode tag => fully-qualified class name. Horoscope is hand-written
	 * (form mode lives in src/Shortcodes/Horoscope.php). The other entries are
	 * auto-generated from bin/hero-config.json into src/Generated/Heroes/ on
	 * every npm run generate.
	 *
	 * Each referenced class must expose a public const DEFAULTS array. The
	 * Test_Hero_Attr_Contract regression test enforces this.
	 *
	 * @var array<string, class-string>
	 */
	public const HERO_SHORTCODES = array(
		'roxy_horoscope'          => Horoscope::class,
		'roxy_natal_chart'        => \RoxyAPI\Generated\Heroes\NatalChart::class,
		'roxy_kundli'             => \RoxyAPI\Generated\Heroes\Kundli::class,
		'roxy_panchang'           => \RoxyAPI\Generated\Heroes\Panchang::class,
		'roxy_mangal_dosha'       => \RoxyAPI\Generated\Heroes\MangalDosha::class,
		'roxy_kp_chart'           => \RoxyAPI\Generated\Heroes\KpChart::class,
		'roxy_synastry'           => \RoxyAPI\Generated\Heroes\Synastry::class,
		'roxy_gun_milan'          => \RoxyAPI\Generated\Heroes\GunMilan::class,
		'roxy_compatibility'      => \RoxyAPI\Generated\Heroes\Compatibility::class,
		'roxy_moon_phase'         => \RoxyAPI\Generated\Heroes\MoonPhase::class,
		'roxy_forecast'           => \RoxyAPI\Generated\Heroes\Forecast::class,
		'roxy_bodygraph'          => \RoxyAPI\Generated\Heroes\Bodygraph::class,
		'roxy_tarot_card'         => \RoxyAPI\Generated\Heroes\TarotCard::class,
		'roxy_tarot_yes_no'       => \RoxyAPI\Generated\Heroes\TarotYesNo::class,
		'roxy_numerology'         => \RoxyAPI\Generated\Heroes\Numerology::class,
		'roxy_life_path'          => \RoxyAPI\Generated\Heroes\LifePath::class,
		'roxy_biorhythm'          => \RoxyAPI\Generated\Heroes\Biorhythm::class,
		'roxy_angel_number'       => \RoxyAPI\Generated\Heroes\AngelNumber::class,
		'roxy_crystals_by_zodiac' => \RoxyAPI\Generated\Heroes\CrystalsByZodiac::class,
		'roxy_report'             => \RoxyAPI\Generated\Heroes\Report::class,
	);

	public static function register_hero(): void {
		foreach ( self::HERO_SHORTCODES as $tag => $class ) {
			if ( shortcode_exists( $tag ) ) {
				continue;
			}
			add_shortcode(
				$tag,
				static function ( $atts, $content, $shortcode_tag ) use ( $class ): string {
					return $class::render( $atts, $content ?? '', (string) $shortcode_tag );
				}
			);
		}
	}

	public static function register_generated(): void {
		foreach ( ShortcodeMap::TAGS as $tag => $class ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( self::class, 'render_generated' ) );
			}
		}
	}

	/**
	 * The class behind a registered tag, hero or long tail.
	 *
	 * @param string $tag Shortcode tag.
	 * @return class-string|null
	 */
	public static function class_for( string $tag ): ?string {
		return self::HERO_SHORTCODES[ $tag ] ?? ShortcodeMap::TAGS[ $tag ] ?? null;
	}

	/**
	 * The one callback for every long-tail tag. A class missing from disk (a
	 * half-copied update) tells the site owner and shows visitors nothing.
	 *
	 * @param mixed  $atts    Shortcode attributes.
	 * @param mixed  $content Enclosed content.
	 * @param string $tag     Shortcode tag.
	 */
	public static function render_generated( $atts, $content = '', $tag = '' ): string {
		$class = ShortcodeMap::TAGS[ $tag ] ?? '';
		if ( $class === '' || ! class_exists( $class ) ) {
			return Templates::api_error( new WP_Error( 'roxyapi_not_configured', __( 'This reading is missing from the plugin files. Update or reinstall RoxyAPI to restore it.', 'roxyapi' ) ) );
		}
		return $class::render( $atts, is_string( $content ) ? $content : '', (string) $tag );
	}
}
