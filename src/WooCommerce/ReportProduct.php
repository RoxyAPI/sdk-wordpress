<?php
/**
 * The "RoxyAPI report" panel on a WooCommerce product: a simple product that
 * sells one branded report, which report, and how the buyer receives it.
 *
 * Loaded only while WooCommerce is active. The choice lives in product meta;
 * checkout copies it onto the line item, and only an order made without
 * checkout reads it back from the product.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Generated\Reports;
use WC_Product;

class ReportProduct {

	public const META_ENABLED = '_roxyapi_report_enabled';
	public const META_REPORT  = '_roxyapi_report';
	public const META_FORMAT  = '_roxyapi_report_format';

	private const PANEL = 'roxyapi_report_product_data';

	public static function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( self::class, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( self::class, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
	}

	/**
	 * Add the tab, shown for simple products only.
	 *
	 * @param array<string, array<string, mixed>> $tabs Product data tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public static function tab( array $tabs ): array {
		$tabs['roxyapi_report'] = array(
			'label'    => __( 'RoxyAPI report', 'roxyapi' ),
			'target'   => self::PANEL,
			'class'    => array( 'show_if_simple' ),
			'priority' => 65,
		);
		return $tabs;
	}

	public static function panel(): void {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		echo '<div id="' . esc_attr( self::PANEL ) . '" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_ENABLED,
				'label'       => __( 'Sell a report', 'roxyapi' ),
				'description' => __( 'After paying, the buyer enters their birth details and downloads the report. Tick Virtual too, since nothing ships.', 'roxyapi' ),
			),
			$product_object
		);
		woocommerce_wp_select(
			array(
				'id'      => self::META_REPORT,
				'label'   => __( 'Report', 'roxyapi' ),
				'options' => array_map( static fn( array $template ): string => $template['title'], Reports::templates() ),
			),
			$product_object
		);
		woocommerce_wp_select(
			array(
				'id'      => self::META_FORMAT,
				'label'   => __( 'Delivery', 'roxyapi' ),
				'options' => Reports::format_labels(),
			),
			$product_object
		);
		echo '</div></div>';
	}

	/**
	 * Store the panel. Core verifies the product edit nonce before this action fires.
	 *
	 * @param WC_Product $product The product being saved.
	 */
	public static function save( WC_Product $product ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WC_Admin_Meta_Boxes::save_meta_boxes() checks woocommerce_meta_nonce first.
		$report = sanitize_key( wp_unslash( (string) ( $_POST[ self::META_REPORT ] ?? '' ) ) );
		$format = sanitize_key( wp_unslash( (string) ( $_POST[ self::META_FORMAT ] ?? '' ) ) );
		$product->update_meta_data( self::META_ENABLED, isset( $_POST[ self::META_ENABLED ] ) ? 'yes' : 'no' );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( self::META_REPORT, isset( Reports::templates()[ $report ] ) ? $report : '' );
		$product->update_meta_data( self::META_FORMAT, in_array( $format, Reports::FORMATS, true ) ? $format : Reports::FORMATS[0] );
	}

	/**
	 * The report a product sells, or null when it sells none: not a simple
	 * product, not ticked, or naming a report or format this version lacks.
	 *
	 * @param mixed $product A product, or whatever `get_product()` returned.
	 * @return array{report: string, format: string}|null
	 */
	public static function report_for( $product ): ?array {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) || $product->get_meta( self::META_ENABLED ) !== 'yes' ) {
			return null;
		}
		return self::sellable( (string) $product->get_meta( self::META_REPORT ), (string) $product->get_meta( self::META_FORMAT ) );
	}

	/**
	 * A report and format this version can deliver, or null.
	 *
	 * @param string $report Report id.
	 * @param string $format Format.
	 * @return array{report: string, format: string}|null
	 */
	public static function sellable( string $report, string $format ): ?array {
		return isset( Reports::templates()[ $report ] ) && in_array( $format, Reports::FORMATS, true )
			? array(
				'report' => $report,
				'format' => $format,
			)
			: null;
	}
}
