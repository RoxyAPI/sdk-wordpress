<?php
/**
 * Plugin Name:       RoxyAPI: Astrology, Horoscope, Birth Chart, Vedic Kundli
 * Plugin URI:        https://roxyapi.com/docs/integrations/wordpress
 * Description:       Add Astrology, Vedic, Forecast, Human Design, Chinese Astrology and Feng Shui readings to any WordPress post, page or widget, as Gutenberg blocks and shortcodes. 18 or more domains on one key, readings in your site language, and charts verified against the NASA JPL Horizons ephemeris.
 * Version:           1.36.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * WC requires at least: 9.4
 * WC tested up to:     11.4
 * Author:            RoxyAPI
 * Author URI:        https://roxyapi.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       roxyapi
 * Domain Path:       /languages
 *
 * @package RoxyAPI
 * @copyright 2026 Roxy Labs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ROXYAPI_VERSION     = '1.36.0';
const ROXYAPI_UI_VERSION  = '1.15.0';
const ROXYAPI_PHP_MIN     = '7.4.0';
const ROXYAPI_PLUGIN_FILE = __FILE__;

if ( version_compare( PHP_VERSION, ROXYAPI_PHP_MIN, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>RoxyAPI requires PHP 7.4 or higher.</p></div>';
		}
	);
	return;
}

// Composer's autoloader is preferred when the dev environment installed it
// (composer install). The released zip ships without `vendor/` so we register
// a minimal PSR-4 autoloader covering the plugin's own namespace.
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( $fqcn ) {
			if ( strpos( $fqcn, 'RoxyAPI\\' ) !== 0 ) {
				return;
			}
			$relative = substr( $fqcn, strlen( 'RoxyAPI\\' ) );
			$path     = __DIR__ . '/src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $path ) ) {
				require_once $path;
			}
		}
	);
}

RoxyAPI\Plugin::load( __FILE__ );
