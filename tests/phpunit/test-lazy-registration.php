<?php
/**
 * Generated readings load on use: registering the catalog compiles no
 * generated shortcode class and reads no per-block PHP file. The load counts
 * run in a fresh process, since earlier tests in this one load classes.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Generated\ShortcodeMap;
use RoxyAPI\Shortcodes\Registrar;

class Test_Lazy_Registration extends Mock_Http_TestCase {

	/**
	 * Plugin files a request may load before rendering anything. The catalog
	 * holds about 500 and a request loads 13, so a registration that loads per
	 * endpoint, or wiring that compiles a class to hook it, fails here.
	 */
	private const FILE_CEILING = 16;

	private const SIGN = '[roxy_get_zodiac_sign id="aries"]';

	public function setUp(): void {
		parent::setUp();
		$this->mock_responses['astrology/signs/aries'] = array(
			'id'     => 'aries',
			'name'   => 'Lazy Aries',
			'symbol' => 'R',
		);
	}

	/**
	 * Boot a fresh process, render `$content`, and report what it loaded.
	 *
	 * @param string $content Post content to render.
	 * @param string $env     Extra environment, `NAME=value` pairs.
	 * @return array{registered: int, files: string[], before: string[], after: string[], html: string}
	 */
	private function probe( string $content, string $env = '' ): array {
		$command = 'WP_TESTS_SKIP_INSTALL=1 ' . $env . ' ' . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/lib/load-probe.php' ) . ' ' . escapeshellarg( $content ) . ' 2>/dev/null';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Only a fresh process can count what loading the plugin compiles.
		exec( $command, $lines, $code );
		$this->assertSame( 0, $code, implode( "\n", $lines ) );
		$report = json_decode( (string) end( $lines ), true );
		$this->assertIsArray( $report, implode( "\n", $lines ) );
		$this->assertSame( count( ShortcodeMap::TAGS ), $report['registered'], 'Every long-tail tag is registered.' );
		$this->assertSame( array(), $report['before'], 'Registering the tags must compile none of their classes.' );
		return $report;
	}

	public function test_a_page_without_a_reading_loads_no_generated_class(): void {
		$this->assertSame( array(), $this->probe( '<p>Plain words, no reading.</p>' )['after'] );
	}

	public function test_one_long_tail_tag_loads_exactly_its_class(): void {
		$report = $this->probe( self::SIGN );
		$this->assertStringContainsString( 'Lazy Aries', $report['html'] );
		$this->assertSame( array( 'roxy_get_zodiac_sign' ), $report['after'] );
	}

	public function test_a_hero_beside_a_long_tail_tag_loads_only_that_class(): void {
		$report = $this->probe( '[roxy_horoscope sign="aries"]' . self::SIGN );
		$this->assertStringContainsString( 'roxy-horoscope-card', $report['html'] );
		$this->assertStringContainsString( 'Lazy Aries', $report['html'] );
		$this->assertSame( array( 'roxy_get_zodiac_sign' ), $report['after'] );
	}

	public function test_a_request_loads_a_bounded_number_of_plugin_files(): void {
		$files = $this->probe( '' )['files'];
		$this->assertLessThanOrEqual( self::FILE_CEILING, count( $files ), implode( "\n", $files ) );
	}

	/** The admin screens, the REST routes and the shop load only on the request that uses them. */
	public function test_a_request_without_a_reading_loads_no_admin_rest_or_shop_class(): void {
		$loaded = array_filter(
			$this->probe( '' )['files'],
			static fn( string $file ): bool => (bool) preg_match( '#/src/(Admin/(?!SettingsSchema\.php)|Api/\w+Route\.php|WooCommerce/)#', $file )
		);
		$this->assertSame( array(), array_values( $loaded ) );
	}

	public function test_a_tag_whose_class_is_missing_tells_only_the_owner(): void {
		$hide = 'ROXYAPI_PROBE_HIDE=' . escapeshellarg( \RoxyAPI\Generated\Shortcodes\GetZodiacSign::class );

		$this->assertSame( '', $this->probe( self::SIGN, $hide )['html'], 'A visitor sees nothing.' );
		$this->assertStringContainsString( 'missing from the plugin files', $this->probe( self::SIGN, $hide . ' ROXYAPI_PROBE_USER=1' )['html'], 'The administrator the test install creates is told.' );
	}

	public function test_a_long_tail_tag_renders_in_a_widget_and_over_rest(): void {
		ob_start();
		the_widget( 'WP_Widget_Text', array( 'text' => self::SIGN ) );
		$this->assertStringContainsString( 'Lazy Aries', (string) ob_get_clean() );

		$page     = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => self::SIGN,
			)
		);
		$response = rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/pages/' . $page ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'Lazy Aries', $response->get_data()['content']['rendered'] );
	}

	public function test_every_mapped_class_exists_and_names_its_tag(): void {
		foreach ( ShortcodeMap::TAGS as $tag => $class ) {
			$this->assertTrue( class_exists( $class ), $class );
			$this->assertSame( $tag, $class::TAG );
			$this->assertSame( $class, Registrar::class_for( $tag ) );
		}
	}

	public function test_every_generated_block_names_the_shared_editor(): void {
		$blocks = glob( dirname( ROXYAPI_PLUGIN_FILE ) . '/blocks/generated/*/block.json' );
		$this->assertNotEmpty( $blocks );
		foreach ( (array) $blocks as $file ) {
			$this->assertSame( \RoxyAPI\Blocks\Registrar::GENERATED_EDITOR, json_decode( (string) file_get_contents( $file ), true )['editorScript'], $file );
		}
	}
}
