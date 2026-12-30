<?php
/**
 * Pay, then enter birth details, then download: a paid order item for a
 * report product carries a "Get your report" link on the order received page,
 * in the customer emails and under My Account > Orders.
 *
 * The link is the order received address (guests reach it with the order key,
 * behind WooCommerce's own checks) plus a signed token naming the order item.
 * That page renders the report's visitor form, which posts to `ReportRoute`
 * under an order item placement, the way `[roxy_report]` posts under a post
 * placement. An item redeems as many times as its quantity, less any refunded.
 * The order item keeps only what was sold and a count: birth details and
 * the document live for the length of the request, as on every report.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use RoxyAPI\Api\ReportRoute;
use WC_Cache_Helper;
use WC_Order;
use WC_Order_Item_Product;
use WC_Order_Item_Product_Data_Store;

class Redemption {

	/** Reports created from an order item, the one value stored. */
	public const META_CREATED = '_roxyapi_reports_created';

	/** Query argument carrying the signed `{item}.{expires}.{signature}` token. */
	public const QUERY = 'roxyapi_redeem';

	/** How long a link holds; the order page always prints a fresh one. */
	private const LINK_TTL = 7 * DAY_IN_SECONDS;

	public static function register(): void {
		add_action( 'before_woocommerce_init', array( self::class, 'declare_compatibility' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'snapshot' ), 10, 4 );
		add_action( 'woocommerce_order_details_after_order_table', array( self::class, 'order_page' ) );
		add_action( 'woocommerce_email_after_order_table', array( self::class, 'email' ), 10, 3 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( self::class, 'account_actions' ), 10, 2 );
	}

	/** Order data goes through the WooCommerce order and item APIs only, so High-Performance Order Storage is supported. */
	public static function declare_compatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', ROXYAPI_PLUGIN_FILE, true );
		}
	}

	/**
	 * Report items of an order, each with how many reports it still holds.
	 *
	 * @param WC_Order $order The order.
	 * @return array<int, array{item: WC_Order_Item_Product, report: string, format: string, left: int}> Keyed by item id.
	 */
	public static function items( WC_Order $order ): array {
		$out = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$sells = $item instanceof WC_Order_Item_Product ? self::sold( $item ) : null;
			if ( $sells !== null && $item instanceof WC_Order_Item_Product ) {
				$out[ (int) $item_id ] = $sells + array(
					'item' => $item,
					'left' => self::left( $order, $item ),
				);
			}
		}
		return $out;
	}

	/**
	 * Keep what the buyer paid for on the line item, so editing or deleting
	 * the product later never changes or strands it. Classic checkout fires
	 * this from `WC_Checkout::create_order_line_items()`, and the block
	 * checkout (Store API) calls that same method.
	 *
	 * @param mixed $item          The new line item, saved with the order.
	 * @param mixed $cart_item_key Cart key.
	 * @param mixed $values        Cart item.
	 * @param mixed $order         The order.
	 */
	public static function snapshot( $item, $cart_item_key, $values, $order ): void {
		$sells = $item instanceof WC_Order_Item_Product ? ReportProduct::report_for( $item->get_product() ) : null;
		if ( $sells !== null ) {
			$item->add_meta_data( ReportProduct::META_REPORT, $sells['report'], true );
			$item->add_meta_data( ReportProduct::META_FORMAT, $sells['format'], true );
			$item->add_meta_data( self::META_CREATED, '0', true );
		}
	}

	/**
	 * The report an item sold: its checkout snapshot, else (an order made
	 * without checkout, or before the snapshot existed) what the product sells now.
	 *
	 * @param WC_Order_Item_Product $item A line item.
	 * @return array{report: string, format: string}|null
	 */
	public static function sold( WC_Order_Item_Product $item ): ?array {
		$report = (string) $item->get_meta( ReportProduct::META_REPORT );
		return $report !== ''
			? ReportProduct::sellable( $report, (string) $item->get_meta( ReportProduct::META_FORMAT ) )
			: ReportProduct::report_for( $item->get_product() );
	}

	/**
	 * Reports an item still holds: its quantity, less refunded units and reports already created.
	 *
	 * @param WC_Order              $order The order.
	 * @param WC_Order_Item_Product $item  One of its items.
	 * @return int
	 */
	public static function left( WC_Order $order, WC_Order_Item_Product $item ): int {
		$refunded = absint( $order->get_qty_refunded_for_item( $item->get_id() ) );
		return max( 0, (int) $item->get_quantity() - $refunded - (int) $item->get_meta( self::META_CREATED ) );
	}

	/**
	 * The signed redemption link of one order item.
	 *
	 * @param WC_Order $order   The order.
	 * @param int      $item_id The item.
	 * @return string
	 */
	public static function url( WC_Order $order, int $item_id ): string {
		$expires = time() + self::LINK_TTL;
		return add_query_arg( self::QUERY, $item_id . '.' . $expires . '.' . self::sign( $order->get_id(), $item_id, $expires ), $order->get_checkout_order_received_url() );
	}

	/**
	 * The item a request's redemption token names on this order, when the token is live and untampered.
	 *
	 * @param WC_Order $order The order on screen.
	 * @return int|null
	 */
	private static function requested_item( WC_Order $order ): ?int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A signed token, verified below; reading it changes nothing.
		$token = sanitize_text_field( wp_unslash( (string) ( $_GET[ self::QUERY ] ?? '' ) ) );
		if ( preg_match( '/^(\d+)\.(\d+)\.([0-9a-f]+)$/', $token, $match ) !== 1 || (int) $match[2] < time() ) {
			return null;
		}
		return hash_equals( self::sign( $order->get_id(), (int) $match[1], (int) $match[2] ), $match[3] ) ? (int) $match[1] : null;
	}

	/**
	 * Signature binding one link to one order item until it expires.
	 *
	 * @param int $order_id Order id.
	 * @param int $item_id  Item id.
	 * @param int $expires  Unix time the link stops holding.
	 * @return string
	 */
	private static function sign( int $order_id, int $item_id, int $expires ): string {
		return wp_hash( implode( '|', array( 'roxyapi_redeem', $order_id, $item_id, $expires ) ), 'nonce' );
	}

	/**
	 * The report section under the order table: the form for the item a valid
	 * link names, a fresh link for every other item that still holds a report.
	 *
	 * @param mixed $order The order on screen.
	 */
	public static function order_page( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$items = self::items( $order );
		if ( ! $items ) {
			return;
		}
		$html = '';
		if ( $order->has_status( array( 'pending', 'on-hold' ) ) ) {
			$html = '<p>' . esc_html__( 'Your report link appears here once your payment is confirmed.', 'roxyapi' ) . '</p>';
		} elseif ( $order->is_paid() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only whether a token was sent, to explain a refused one.
			$asked     = isset( $_GET[ self::QUERY ] );
			$requested = self::requested_item( $order );
			foreach ( $items as $item_id => $entry ) {
				$html .= self::item_html( $order, $item_id, $entry, $item_id === $requested );
			}
			// The fresh link is the button below, so say so only while one is offered.
			if ( $asked && ( $requested === null || ! isset( $items[ $requested ] ) ) && max( array_column( $items, 'left' ) ) > 0 ) {
				$html = '<p>' . esc_html__( 'This report link has expired. Use the button below for a fresh one.', 'roxyapi' ) . '</p>' . $html;
			}
		}
		if ( $html === '' ) {
			return;
		}
		wp_enqueue_style( 'roxyapi-frontend' );
		echo '<section class="woocommerce-order-roxyapi-reports"><h2 class="woocommerce-order-details__title">' . esc_html__( 'Your reports', 'roxyapi' ) . '</h2>' . $html . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts and the report form, which escapes its own output.
	}

	/**
	 * One item: its form when the link names it and a report is left, else its state and a fresh link.
	 *
	 * @param WC_Order                                                                      $order   The order.
	 * @param int                                                                           $item_id Item id.
	 * @param array{item: WC_Order_Item_Product, report: string, format: string, left: int} $entry   What `items()` found.
	 * @param bool                                                                          $open    Whether a valid link names this item.
	 * @return string HTML.
	 */
	private static function item_html( WC_Order $order, int $item_id, array $entry, bool $open ): string {
		$name = '<h3>' . esc_html( $entry['item']->get_name() ) . '</h3>';
		if ( $entry['left'] === 0 ) {
			return $name . '<p>' . esc_html__( 'All reports for this purchase have been created.', 'roxyapi' ) . '</p>';
		}
		$left = '<p>' . esc_html(
			sprintf(
				/* translators: %d: number of reports the buyer can still create */
				_n( 'You can create %d report.', 'You can create %d reports.', $entry['left'], 'roxyapi' ),
				$entry['left']
			)
		) . '</p>';
		if ( $open ) {
			return $name . $left . ReportRoute::form(
				array(
					'report' => $entry['report'],
					'format' => $entry['format'],
				),
				self::binding( $order->get_id(), $item_id )
			);
		}
		return $name . $left . '<p><a class="woocommerce-button button" href="' . esc_url( self::url( $order, $item_id ) ) . '">' . esc_html__( 'Get your report', 'roxyapi' ) . '</a></p>';
	}

	/**
	 * The link in every customer email of a paid order; never in an email to the shop.
	 *
	 * @param mixed $order         The order.
	 * @param bool  $sent_to_admin Whether the email goes to the shop.
	 * @param bool  $plain_text    Whether the email is plain text.
	 */
	public static function email( $order, $sent_to_admin, $plain_text ): void {
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! $order->is_paid() ) {
			return;
		}
		foreach ( self::items( $order ) as $item_id => $entry ) {
			if ( $entry['left'] === 0 ) {
				continue;
			}
			$label = __( 'Get your report', 'roxyapi' );
			if ( $plain_text ) {
				echo "\n" . esc_html( $label . ': ' . $entry['item']->get_name() ) . "\n" . esc_url_raw( self::url( $order, $item_id ) ) . "\n";
			} else {
				echo '<p><a href="' . esc_url( self::url( $order, $item_id ) ) . '">' . esc_html( $label ) . '</a>: ' . esc_html( $entry['item']->get_name() ) . '</p>';
			}
		}
	}

	/**
	 * A "Get your report" button per item still holding a report, on My Account > Orders.
	 *
	 * @param array<string, array<string, string>> $actions Order actions.
	 * @param mixed                                $order   The order.
	 * @return array<string, array<string, string>>
	 */
	public static function account_actions( $actions, $order ): array {
		$actions = is_array( $actions ) ? $actions : array();
		if ( ! $order instanceof WC_Order || ! $order->is_paid() ) {
			return $actions;
		}
		foreach ( self::items( $order ) as $item_id => $entry ) {
			if ( $entry['left'] > 0 ) {
				$actions[ 'roxyapi-report-' . $item_id ] = array(
					'url'  => self::url( $order, $item_id ),
					'name' => __( 'Get your report', 'roxyapi' ),
				);
			}
		}
		return $actions;
	}

	/**
	 * The placement binding of an order item, signed by `ReportRoute` beside the report and format.
	 *
	 * @param int $order_id Order id.
	 * @param int $item_id  Item id.
	 * @return string
	 */
	public static function binding( int $order_id, int $item_id ): string {
		return 'order.' . $order_id . '.' . $item_id;
	}

	/**
	 * The paid order item a binding names, while it sells exactly this report and holds one.
	 *
	 * @param string $binding `order.{order id}.{item id}`.
	 * @param string $report  Report id.
	 * @param string $format  Format.
	 * @return array{order: WC_Order, item: WC_Order_Item_Product}|null
	 */
	private static function resolve( string $binding, string $report, string $format ): ?array {
		$found = self::lookup( $binding );
		if ( $found === null || ! $found['order']->is_paid() || self::left( $found['order'], $found['item'] ) === 0 ) {
			return null;
		}
		return self::sold( $found['item'] ) === array(
			'report' => $report,
			'format' => $format,
		) ? $found : null;
	}

	/**
	 * The order and product item a binding names, whatever their state.
	 *
	 * @param string $binding `order.{order id}.{item id}`.
	 * @return array{order: WC_Order, item: WC_Order_Item_Product}|null
	 */
	private static function lookup( string $binding ): ?array {
		if ( preg_match( '/^order\.(\d+)\.(\d+)$/', $binding, $match ) !== 1 || ! function_exists( 'wc_get_order' ) ) {
			return null;
		}
		$order = wc_get_order( (int) $match[1] );
		$item  = $order instanceof WC_Order ? $order->get_item( (int) $match[2] ) : null;
		return $order instanceof WC_Order && $item instanceof WC_Order_Item_Product
			? array(
				'order' => $order,
				'item'  => $item,
			)
			: null;
	}

	/**
	 * Whether a binding names a paid order item that still holds this report.
	 *
	 * @param string $binding `order.{order id}.{item id}`.
	 * @param string $report  Report id.
	 * @param string $format  Format.
	 * @return bool
	 */
	public static function allows( string $binding, string $report, string $format ): bool {
		return self::resolve( $binding, $report, $format ) !== null;
	}

	/**
	 * Count one report against the item before the API is called, so a second
	 * post finds it spent; `release()` gives it back when no document came.
	 * One conditional UPDATE does the check and the count together, so two
	 * posts landing in the same instant cannot both pass.
	 *
	 * @param string $binding `order.{order id}.{item id}`.
	 * @param string $report  Report id.
	 * @param string $format  Format.
	 * @return bool False when the item holds no report.
	 */
	public static function reserve( string $binding, string $report, string $format ): bool {
		$found = self::resolve( $binding, $report, $format );
		if ( $found === null ) {
			return false;
		}
		$item  = $found['item'];
		$limit = (int) $item->get_quantity() - absint( $found['order']->get_qty_refunded_for_item( $item->get_id() ) );
		// Checkout seeds the counter; an order made in wp-admin or over REST gets it here.
		add_metadata( 'order_item', $item->get_id(), self::META_CREATED, '0', true );
		return $limit > 0 && self::count( $item, $limit );
	}

	/**
	 * Give back a report `reserve()` counted when the API returned no document.
	 *
	 * @param string $binding `order.{order id}.{item id}`.
	 */
	public static function release( string $binding ): void {
		$found = self::lookup( $binding );
		if ( $found !== null ) {
			self::count( $found['item'], 0 );
		}
	}

	/**
	 * Move an item's report count in one guarded UPDATE, then drop the caches
	 * WooCommerce drops when it saves an item and its meta, so the next read
	 * sees it. Item meta stays in this table under High-Performance Order
	 * Storage, which moves orders and not their items. Only the lowest counter
	 * row moves, the one WooCommerce reads, so a duplicate row never refuses
	 * a paid report.
	 *
	 * @param WC_Order_Item_Product $item  The item.
	 * @param int                   $limit Up to this many when counting one; 0 gives one back.
	 * @return bool Whether the count moved.
	 */
	private static function count( WC_Order_Item_Product $item, int $limit ): bool {
		global $wpdb;
		$item_id = $item->get_id();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The check and the write must be one statement or two posts both pass; the cache is cleared below.
		$meta_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MIN(meta_id) FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE order_item_id = %d AND meta_key = %s", $item_id, self::META_CREATED ) );
		$moved   = $limit > 0
			? $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}woocommerce_order_itemmeta SET meta_value = meta_value + 1 WHERE meta_id = %d AND meta_value + 0 < %d", $meta_id, $limit ) )
			: $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}woocommerce_order_itemmeta SET meta_value = meta_value - 1 WHERE meta_id = %d AND meta_value + 0 > 0", $meta_id ) );
		// phpcs:enable
		( new WC_Order_Item_Product_Data_Store() )->clear_cache( $item );
		WC_Cache_Helper::invalidate_cache_group( 'object_' . $item_id );
		return $moved === 1;
	}
}
