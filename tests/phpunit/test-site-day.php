<?php
/**
 * Named days and dates resolve on the site clock, and a date that does not
 * parse reaches the caller's fallback, never a silent today.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Blocks\Bindings;
use RoxyAPI\Support\Sanitize;

class Test_Site_Day extends Mock_Http_TestCase {

	/** @var string[] Request URLs the API would have received. */
	private array $urls = array();

	public function setUp(): void {
		parent::setUp();
		$this->urls = array();
		add_filter( 'pre_http_request', array( $this, 'record' ), 5, 3 );
		$this->mock_responses['astrology/horoscope/leo/daily'] = array(
			'sign'     => 'leo',
			'overview' => 'Site day reading.',
		);
	}

	public function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'record' ), 5 );
		update_option( 'timezone_string', '' );
		parent::tearDown();
	}

	/**
	 * @param mixed  $preempt Short-circuit value.
	 * @param mixed  $args    Request args.
	 * @param string $url     Request URL.
	 * @return mixed
	 */
	public function record( $preempt, $args, $url ) {
		$this->urls[] = $url;
		return $preempt;
	}

	/**
	 * Zone, UTC moment, then today, tomorrow and yesterday on that site.
	 *
	 * @return array<string, array{string, string, string, string, string}>
	 */
	public function site_days(): array {
		return array(
			'New York before UTC midnight'   => array( 'America/New_York', '2026-12-30T02:00:00Z', '2026-12-29', '2026-12-30', '2026-12-28' ),
			'New York after UTC midnight'    => array( 'America/New_York', '2026-12-30T15:00:00Z', '2026-12-30', '2026-12-31', '2026-12-29' ),
			'Kolkata before UTC midnight'    => array( 'Asia/Kolkata', '2026-12-30T22:30:00Z', '2026-12-31', '2027-01-01', '2026-12-30' ),
			'Kolkata after UTC midnight'     => array( 'Asia/Kolkata', '2026-12-30T02:00:00Z', '2026-12-30', '2026-12-31', '2026-12-29' ),
			'Kiritimati before UTC midnight' => array( 'Pacific/Kiritimati', '2026-12-30T15:00:00Z', '2026-12-31', '2027-01-01', '2026-12-30' ),
			'Kiritimati after UTC midnight'  => array( 'Pacific/Kiritimati', '2026-12-30T02:00:00Z', '2026-12-30', '2026-12-31', '2026-12-29' ),
		);
	}

	/**
	 * @dataProvider site_days
	 */
	public function test_named_days_count_on_the_site_clock( string $zone, string $moment, string $today, string $tomorrow, string $yesterday ): void {
		update_option( 'timezone_string', $zone );
		$now = new \DateTimeImmutable( $moment );

		$this->assertSame( $today, Sanitize::date_string( 'today', 'today', $now ) );
		$this->assertSame( $today, Sanitize::date_string( '', 'today', $now ) );
		$this->assertSame( $tomorrow, Sanitize::date_string( 'tomorrow', 'today', $now ) );
		$this->assertSame( $yesterday, Sanitize::date_string( 'yesterday', 'today', $now ) );
		$this->assertSame( $today, Sanitize::date_string( 'garbage', 'today', $now ) );
	}

	public function test_today_follows_the_site_zone_without_a_pinned_clock(): void {
		update_option( 'timezone_string', 'Pacific/Kiritimati' );
		$this->assertSame( current_datetime()->format( 'Y-m-d' ), Sanitize::date_string( 'today' ) );
	}

	public function test_an_unparseable_date_reaches_the_fallback(): void {
		$this->assertSame( '', Sanitize::date_string( '15/05/1990', '' ) );
		$this->assertSame( '', Sanitize::date_string( 'May 15 1990', '' ) );
		$this->assertSame( '', Sanitize::date_string( '', '' ) );
		$this->assertSame( '2000-01-01', Sanitize::date_string( 'nope', '2000-01-01' ) );
		$this->assertSame( '1990-05-15', Sanitize::date_string( '1990-05-15', '' ) );
	}

	public function test_a_birth_date_that_does_not_parse_is_refused_not_read_as_today(): void {
		$life_path = do_shortcode( '[roxy_life_path birth_date="15/05/1990" mode="static"]' );
		$this->assertStringContainsString( 'YYYY-MM-DD', $life_path );

		$natal = do_shortcode( '[roxy_natal_chart birth_date="May 15 1990" birth_time="14:30" lat="40.7" lon="-74" mode="static"]' );
		$this->assertStringContainsString( 'birth_date', $natal );
		$this->assertSame( array(), $this->urls, 'No reading is fetched for a date nobody typed.' );
	}

	public function test_the_daily_binding_asks_for_the_site_day(): void {
		update_option( 'timezone_string', 'Pacific/Kiritimati' );
		$this->assertSame( 'Site day reading.', Bindings::daily_text_value( array( 'sign' => 'leo' ) ) );
		$this->assertCount( 1, $this->urls );
		$this->assertStringContainsString( 'date=' . current_datetime()->format( 'Y-m-d' ), $this->urls[0] );
	}
}
