<?php
/**
 * Selling a branded report through WooCommerce: the product panel, the
 * "Get your report" link on a paid order, the signed redemption page, and the
 * order item placement `ReportRoute` honours, counted against the quantity.
 *
 * Runs against real WooCommerce orders; skipped where WooCommerce is absent,
 * which is the run that proves nothing else depends on it.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Api\Cache;
use RoxyAPI\WooCommerce\Redemption;
use RoxyAPI\WooCommerce\ReportProduct;
use WC_Order;
use WC_Product_Simple;
use WP_REST_Request;
use WP_REST_Response;

class Test_WooCommerce_Reports extends \WP_UnitTestCase {

	/** A natal report post, as the visitor form sends it. */
	private const POST = array(
		'date'      => '1990-07-15',
		'time'      => '14:30',
		'latitude'  => '40.7128',
		'longitude' => '-74.006',
		'timezone'  => 'America/New_York',
	);

	/** @var int Requests the API received. */
	private int $sent = 0;

	/** @var int Status the API answers with. */
	private int $status = 200;

	public function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is not loaded.' );
		}
		Cache::flush_all();
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_roxyapi_rl_%' OR option_name LIKE '_transient_timeout_roxyapi_rl_%'" );
		add_filter( 'pre_http_request', array( $this, 'api' ), 10, 3 );
		do_action( 'rest_api_init' );
	}

	public function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'api' ), 10 );
		unset( $_GET[ Redemption::QUERY ], $_SERVER['HTTP_REFERER'] );
		parent::tearDown();
	}

	/**
	 * Answer every API call with a PDF report, or with the failure status set.
	 *
	 * @return array<string, mixed>
	 */
	public function api(): array {
		++$this->sent;
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode(
				$this->status === 200
					? array(
						'format' => 'pdf',
						'title'  => 'Natal chart report',
						'pdf'    => base64_encode( '%PDF-1.7 report' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The API's own encoding of a PDF.
					)
					: array( 'code' => 'compute_saturated' )
			),
			'response' => array(
				'code'    => $this->status,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function product( string $enabled = 'yes', string $report = 'natal', string $format = 'pdf' ): WC_Product_Simple {
		$product = new WC_Product_Simple();
		$product->set_name( 'Birth chart report' );
		$product->set_virtual( true );
		$product->set_regular_price( '20' );
		$product->update_meta_data( ReportProduct::META_ENABLED, $enabled );
		$product->update_meta_data( ReportProduct::META_REPORT, $report );
		$product->update_meta_data( ReportProduct::META_FORMAT, $format );
		$product->save();
		return $product;
	}

	/**
	 * A guest order for the report product.
	 *
	 * @return array{0: WC_Order, 1: int} The order and its report item id.
	 */
	private function order( int $quantity = 1, string $status = 'processing', ?WC_Product_Simple $product = null ): array {
		$order   = wc_create_order();
		$item_id = $order->add_product( $product ?? $this->product(), $quantity );
		$order->set_billing_email( 'jane.doe@example.com' );
		$order->calculate_totals();
		$order->set_status( $status );
		$order->save();
		return array( $order, (int) $item_id );
	}

	private function page( WC_Order $order, ?string $token = null ): string {
		if ( $token !== null ) {
			$_GET[ Redemption::QUERY ] = $token;
		}
		ob_start();
		Redemption::order_page( wc_get_order( $order->get_id() ) );
		return (string) ob_get_clean();
	}

	private function token( WC_Order $order, int $item_id ): string {
		return (string) wp_parse_args( (string) wp_parse_url( Redemption::url( $order, $item_id ), PHP_URL_QUERY ) )[ Redemption::QUERY ];
	}

	/**
	 * The query the redemption form posts with, read from its rendered action.
	 *
	 * @return array<string, string>
	 */
	private function form_query( WC_Order $order, int $item_id ): array {
		$html = $this->page( $order, $this->token( $order, $item_id ) );
		$this->assertMatchesRegularExpression( '/action="([^"]+)"/', $html, 'A valid link renders the report form.' );
		preg_match( '/action="([^"]+)"/', $html, $action );
		return (array) wp_parse_args( (string) wp_parse_url( html_entity_decode( $action[1] ), PHP_URL_QUERY ) );
	}

	/**
	 * Post the redemption form as the visitor would.
	 *
	 * @param array<string, string> $query The form's action query.
	 */
	private function redeem( array $query ): WP_REST_Response {
		$_SERVER['HTTP_REFERER'] = home_url( '/checkout/order-received/' );
		$request                 = new WP_REST_Request( 'POST', '/roxyapi/v1/report/natal' );
		$request->set_query_params( $query );
		$request->set_body_params(
			self::POST + array(
				'_wpnonce'        => wp_create_nonce( 'wp_rest' ),
				'roxyapi_consent' => '1',
			)
		);
		return rest_do_request( $request );
	}

	private function created( int $item_id ): int {
		return (int) wc_get_order_item_meta( $item_id, Redemption::META_CREATED );
	}

	public function test_the_panel_is_a_simple_product_tab(): void {
		$tabs = ReportProduct::tab( array() );

		$this->assertSame( array( 'show_if_simple' ), $tabs['roxyapi_report']['class'] );
	}

	public function test_saving_the_panel_keeps_only_a_report_and_format_this_version_has(): void {
		$product = new WC_Product_Simple();
		$_POST   = array(
			ReportProduct::META_ENABLED => 'yes',
			ReportProduct::META_REPORT  => 'kundli',
			ReportProduct::META_FORMAT  => 'html',
		);
		ReportProduct::save( $product );
		$this->assertSame(
			array(
				'report' => 'kundli',
				'format' => 'html',
			),
			ReportProduct::report_for( $product )
		);

		$_POST = array(
			ReportProduct::META_REPORT => 'nope',
			ReportProduct::META_FORMAT => 'docx',
		);
		ReportProduct::save( $product );
		$_POST = array();
		$this->assertSame( 'no', $product->get_meta( ReportProduct::META_ENABLED ) );
		$this->assertSame( '', $product->get_meta( ReportProduct::META_REPORT ) );
		$this->assertSame( 'pdf', $product->get_meta( ReportProduct::META_FORMAT ) );
		$this->assertNull( ReportProduct::report_for( $product ) );
	}

	public function test_only_a_ticked_simple_product_naming_a_known_report_sells_one(): void {
		$this->assertNotNull( ReportProduct::report_for( $this->product() ) );
		$this->assertNull( ReportProduct::report_for( $this->product( 'no' ) ) );
		$this->assertNull( ReportProduct::report_for( $this->product( 'yes', 'nope' ) ) );
		$this->assertNull( ReportProduct::report_for( false ) );
		$variable = new \WC_Product_Variable();
		$variable->update_meta_data( ReportProduct::META_ENABLED, 'yes' );
		$variable->update_meta_data( ReportProduct::META_REPORT, 'natal' );
		$variable->update_meta_data( ReportProduct::META_FORMAT, 'pdf' );
		$this->assertNull( ReportProduct::report_for( $variable ) );
	}

	public function test_hpos_compatibility_is_declared(): void {
		$compatible = wc_get_container()->get( \Automattic\WooCommerce\Internal\Features\FeaturesController::class )->get_compatible_plugins_for_feature( 'custom_order_tables' );

		$this->assertContains( plugin_basename( ROXYAPI_PLUGIN_FILE ), $compatible['compatible'] );
	}

	public function test_a_paid_order_offers_its_link_everywhere_the_customer_looks(): void {
		list( $order, $item_id ) = $this->order();

		$this->assertStringContainsString( 'Get your report', $this->page( $order ) );
		$this->assertStringNotContainsString( '<form', $this->page( $order ) );

		ob_start();
		Redemption::email( $order, false, false );
		$this->assertStringContainsString( esc_url( Redemption::url( $order, $item_id ) ), (string) ob_get_clean() );
		ob_start();
		Redemption::email( $order, false, true );
		$this->assertStringContainsString( 'Get your report: Birth chart report', (string) ob_get_clean() );
		ob_start();
		Redemption::email( $order, true, false );
		$this->assertSame( '', ob_get_clean(), 'An email to the shop carries no link.' );

		$actions = Redemption::account_actions( array(), $order );
		$this->assertSame( 'Get your report', $actions[ 'roxyapi-report-' . $item_id ]['name'] );
		$this->assertStringStartsWith( $order->get_checkout_order_received_url(), $actions[ 'roxyapi-report-' . $item_id ]['url'] );
	}

	public function test_an_unpaid_order_waits_and_a_refunded_one_offers_nothing(): void {
		list( $pending ) = $this->order( 1, 'on-hold' );
		$this->assertStringContainsString( 'once your payment is confirmed', $this->page( $pending ) );
		$this->assertSame( array(), Redemption::account_actions( array(), $pending ) );

		foreach ( array( 'refunded', 'cancelled', 'failed' ) as $status ) {
			list( $order, $item_id ) = $this->order( 1, $status );
			$this->assertSame( '', $this->page( $order, $this->token( $order, $item_id ) ), $status );
		}
	}

	public function test_an_order_without_a_report_product_shows_nothing(): void {
		list( $order ) = $this->order( 1, 'processing', $this->product( 'no' ) );

		$this->assertSame( '', $this->page( $order ) );
		$this->assertSame( array(), Redemption::account_actions( array(), $order ) );
	}

	public function test_a_tampered_or_expired_link_opens_no_form(): void {
		list( $order, $item_id ) = $this->order();
		$token                   = $this->token( $order, $item_id );

		foreach ( array(
			'tampered signature' => (string) preg_replace( '/.$/', '0' === substr( $token, -1 ) ? '1' : '0', $token ),
			'other item'         => (string) preg_replace( '/^\d+/', (string) ( $item_id + 1 ), $token ),
			'expired'            => (string) preg_replace( '/^(\d+)\.\d+/', '$1.' . ( time() - 1 ), $token ),
		) as $case => $bad ) {
			$html = $this->page( $order, $bad );
			$this->assertStringNotContainsString( '<form', $html, $case );
			$this->assertStringContainsString( 'This report link has expired', $html, $case );
			$this->assertStringContainsString( 'Get your report', $html, $case );
		}
	}

	public function test_a_spent_order_never_points_at_a_missing_button(): void {
		list( $order, $item_id ) = $this->order();
		wc_update_order_item_meta( $item_id, Redemption::META_CREATED, '1' );

		$html = $this->page( $order, 'tampered' );

		$this->assertStringContainsString( 'All reports for this purchase have been created', $html );
		$this->assertStringNotContainsString( 'This report link has expired', $html );
	}

	public function test_an_item_redeems_its_quantity_and_then_refuses(): void {
		list( $order, $item_id ) = $this->order( 2 );
		$query                   = $this->form_query( $order, $item_id );
		$this->assertStringStartsWith( 'order.' . $order->get_id() . '.' . $item_id . '.', $query['placement'] );

		foreach ( array( 1, 2 ) as $count ) {
			$response = $this->redeem( $query );
			$this->assertSame( 200, $response->get_status() );
			$this->assertSame( '%PDF-1.7 report', $response->get_data() );
			$this->assertSame( $count, $this->created( $item_id ) );
		}

		$refused = $this->redeem( $query );
		$this->assertSame( 303, $refused->get_status() );
		$this->assertSame( 2, $this->sent, 'A spent item calls the API no more.' );
		$this->assertStringContainsString( 'All reports for this purchase have been created', $this->page( $order ) );
		$this->assertSame( array(), Redemption::account_actions( array(), wc_get_order( $order->get_id() ) ) );
	}

	public function test_a_post_racing_another_cannot_pass_the_quantity(): void {
		list( $order, $item_id ) = $this->order();
		$query                   = $this->form_query( $order, $item_id );
		// This request has read the item (0 created) when another one counts the last report in the database.
		wc_get_order( $order->get_id() )->get_item( $item_id )->get_meta( Redemption::META_CREATED );
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'woocommerce_order_itemmeta',
			array(
				'order_item_id' => $item_id,
				'meta_key'      => Redemption::META_CREATED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Test fixture.
				'meta_value'    => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Test fixture.
			)
		);

		$this->assertSame( 303, $this->redeem( $query )->get_status() );
		$this->assertSame( 0, $this->sent, 'The second post makes no report.' );
		$this->assertSame( 1, $this->created( $item_id ) );
	}

	public function test_a_duplicate_counter_row_never_refuses_a_paid_report(): void {
		list( $order, $item_id ) = $this->order();
		wc_add_order_item_meta( $item_id, Redemption::META_CREATED, '0' );
		wc_add_order_item_meta( $item_id, Redemption::META_CREATED, '0' );
		$query = $this->form_query( $order, $item_id );

		$this->assertSame( 200, $this->redeem( $query )->get_status(), 'Two first posts in one instant can leave two rows; the report still comes.' );
		$this->assertSame( 1, $this->created( $item_id ) );
		$this->assertSame( 303, $this->redeem( $query )->get_status() );
		$this->assertSame( 1, $this->sent );

		Redemption::release( Redemption::binding( $order->get_id(), $item_id ) );
		$this->assertSame( 0, $this->created( $item_id ), 'Giving back moves the same row.' );
	}

	public function test_checkout_seeds_the_counter(): void {
		$item = new \WC_Order_Item_Product();
		$item->set_product( $this->product() );
		do_action( 'woocommerce_checkout_create_order_line_item', $item, 'cart-key', array(), wc_create_order() );

		$this->assertSame( '0', $item->get_meta( Redemption::META_CREATED ) );
	}

	public function test_giving_back_never_drops_below_zero(): void {
		list( $order, $item_id ) = $this->order();
		wc_add_order_item_meta( $item_id, Redemption::META_CREATED, '0', true );

		Redemption::release( Redemption::binding( $order->get_id(), $item_id ) );

		$this->assertSame( 0, $this->created( $item_id ) );
	}

	public function test_the_buyer_keeps_the_report_they_bought_when_the_product_changes_or_goes(): void {
		$product = $this->product();
		$order   = wc_create_order();
		$item    = new \WC_Order_Item_Product();
		$item->set_product( $product );
		$item->set_quantity( 2 );
		do_action( 'woocommerce_checkout_create_order_line_item', $item, 'cart-key', array(), $order );
		$order->add_item( $item );
		$order->calculate_totals();
		$order->set_status( 'processing' );
		$order->save();
		$item_id = $item->get_id();

		$product->update_meta_data( ReportProduct::META_REPORT, 'kundli' );
		$product->update_meta_data( ReportProduct::META_FORMAT, 'html' );
		$product->save();
		$query = $this->form_query( $order, $item_id );
		$this->assertMatchesRegularExpression( '/id="roxyapi-form-generateNatalReport(?:-\\d+)?"/', $this->page( $order, $this->token( $order, $item_id ) ) );
		$this->assertSame( 'pdf', $query['format'] );
		$this->assertSame( 200, $this->redeem( $query )->get_status(), 'An edited product still delivers what was sold.' );

		$product->delete( true );
		$query = $this->form_query( wc_get_order( $order->get_id() ), $item_id );
		$this->assertSame( 200, $this->redeem( $query )->get_status(), 'A deleted product still delivers what was sold.' );
		$this->assertSame( 2, $this->created( $item_id ) );
	}

	public function test_a_failed_report_gives_its_count_back(): void {
		list( $order, $item_id ) = $this->order();
		$query                   = $this->form_query( $order, $item_id );
		$this->status            = 503;

		$this->assertSame( 303, $this->redeem( $query )->get_status() );
		$this->assertSame( 0, $this->created( $item_id ) );
	}

	public function test_a_refund_withdraws_the_link_and_the_form(): void {
		list( $order, $item_id ) = $this->order( 2 );
		$query                   = $this->form_query( $order, $item_id );

		$refund = wc_create_refund(
			array(
				'order_id'   => $order->get_id(),
				'amount'     => 20,
				'line_items' => array(
					$item_id => array(
						'qty'          => 1,
						'refund_total' => 20,
					),
				),
			)
		);
		$this->assertInstanceOf( \WC_Order_Refund::class, $refund );
		$this->assertSame( 1, Redemption::left( wc_get_order( $order->get_id() ), wc_get_order( $order->get_id() )->get_item( $item_id ) ), 'A refunded unit is one report fewer.' );

		$order = wc_get_order( $order->get_id() );
		$order->update_status( 'refunded' );
		$refused = $this->redeem( $query );
		$this->assertSame( 303, $refused->get_status() );
		$this->assertSame( 0, $this->sent );
		$this->assertSame( 0, $this->created( $item_id ) );
	}

	public function test_a_partly_refunded_item_redeems_only_what_was_kept(): void {
		list( $order, $item_id ) = $this->order( 2 );
		$query                   = $this->form_query( $order, $item_id );
		wc_create_refund(
			array(
				'order_id'   => $order->get_id(),
				'amount'     => 20,
				'line_items' => array(
					$item_id => array(
						'qty'          => 1,
						'refund_total' => 20,
					),
				),
			)
		);
		$this->assertSame( 'processing', wc_get_order( $order->get_id() )->get_status() );

		$this->assertSame( 200, $this->redeem( $query )->get_status() );
		$refused = $this->redeem( $query );
		$this->assertSame( 303, $refused->get_status() );
		$this->assertSame( 1, $this->sent, 'The refunded unit calls the API no more.' );
		$this->assertSame( 1, $this->created( $item_id ) );
	}

	public function test_a_tampered_placement_is_refused_through_the_form(): void {
		list( $order, $item_id ) = $this->order();
		list( $other, $other_id ) = $this->order();
		$query                   = $this->form_query( $order, $item_id );

		foreach ( array(
			'another paid order' => (string) preg_replace( '/^order\.\d+\.\d+/', Redemption::binding( $other->get_id(), $other_id ), $query['placement'] ),
			'another kind'       => (string) preg_replace( '/^order\.\d+\.\d+/', '0', $query['placement'] ),
		) as $case => $placement ) {
			$response = $this->redeem( array( 'placement' => $placement ) + $query );
			$this->assertSame( 303, $response->get_status(), $case );
			$this->assertStringContainsString( 'roxyapi_r=generateNatalReport.', $response->get_headers()['Location'], $case );
		}
		$this->assertSame( 0, $this->sent );
	}

	public function test_the_order_keeps_only_the_count(): void {
		list( $order, $item_id ) = $this->order();
		$before                  = array_keys( wc_get_order_item_meta( $item_id, '' ) );

		$this->redeem( $this->form_query( $order, $item_id ) );

		$after = wc_get_order( $order->get_id() );
		$this->assertSame( array( Redemption::META_CREATED ), array_values( array_diff( array_keys( wc_get_order_item_meta( $item_id, '' ) ), $before ) ) );
		$this->assertStringNotContainsString( '1990-07-15', (string) wp_json_encode( $after->get_meta_data() ) );
		$this->assertStringNotContainsString( '1990-07-15', (string) wp_json_encode( $after->get_item( $item_id )->get_meta_data() ) );
	}
}
