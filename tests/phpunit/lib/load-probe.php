<?php
/**
 * Boots WordPress and the plugin the way PHPUnit does, in a process of its
 * own, renders one piece of content and prints what it loaded as JSON on its
 * last line. Test_Lazy_Registration runs it: a PHPUnit process has already
 * compiled classes from earlier tests, so only a fresh one can count them.
 *
 * Usage: WP_TESTS_SKIP_INSTALL=1 [ROXYAPI_PROBE_HIDE=<class>] [ROXYAPI_PROBE_USER=<id>] php load-probe.php <content>
 *
 * @package RoxyAPI
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI probe, prints JSON for a test.
$roxyapi_root = dirname( __DIR__, 3 );
require $roxyapi_root . '/vendor/autoload.php';
require $roxyapi_root . '/tests/bootstrap.php';

$roxyapi_files = static function () use ( $roxyapi_root ): array {
	return array_values(
		array_filter(
			get_included_files(),
			static function ( string $path ) use ( $roxyapi_root ): bool {
				return strpos( $path, $roxyapi_root . '/src/' ) === 0 || strpos( $path, $roxyapi_root . '/build/' ) === 0;
			}
		)
	);
};
$roxyapi_loaded = static function (): array {
	return array_keys(
		array_filter(
			\RoxyAPI\Generated\ShortcodeMap::TAGS,
			static function ( string $class ): bool {
				return class_exists( $class, false );
			}
		)
	);
};

add_filter(
	'pre_http_request',
	static function ( $preempt, $args, $url ) {
		$canned = array(
			'astrology/signs/aries'          => array(
				'id'     => 'aries',
				'name'   => 'Lazy Aries',
				'symbol' => 'R',
			),
			'astrology/horoscope/aries/daily' => array(
				'sign'     => 'aries',
				'overview' => 'A bold day ahead.',
			),
		);
		foreach ( $canned as $needle => $body ) {
			if ( strpos( $url, $needle ) !== false ) {
				return array(
					'headers'  => array(),
					'body'     => wp_json_encode( $body ),
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		}
		return $preempt;
	},
	10,
	3
);

// A class file gone from disk: no autoloader can find the named class.
$roxyapi_hide = (string) getenv( 'ROXYAPI_PROBE_HIDE' );
if ( $roxyapi_hide !== '' ) {
	$roxyapi_loaders = (array) spl_autoload_functions();
	foreach ( $roxyapi_loaders as $roxyapi_loader ) {
		spl_autoload_unregister( $roxyapi_loader );
	}
	spl_autoload_register(
		static function ( string $class ) use ( $roxyapi_hide, $roxyapi_loaders ): void {
			if ( $class === $roxyapi_hide ) {
				return;
			}
			foreach ( $roxyapi_loaders as $roxyapi_loader ) {
				$roxyapi_loader( $class );
				if ( class_exists( $class, false ) || interface_exists( $class, false ) || trait_exists( $class, false ) ) {
					return;
				}
			}
		}
	);
}
wp_set_current_user( (int) getenv( 'ROXYAPI_PROBE_USER' ) );

$roxyapi_report = array(
	'registered' => count( array_filter( array_keys( \RoxyAPI\Generated\ShortcodeMap::TAGS ), 'shortcode_exists' ) ),
	'files'      => $roxyapi_files(),
	'before'     => $roxyapi_loaded(),
);
$roxyapi_report['html']  = do_shortcode( (string) ( $argv[1] ?? '' ) );
$roxyapi_report['after'] = $roxyapi_loaded();
echo "\n" . wp_json_encode( $roxyapi_report ) . "\n";
