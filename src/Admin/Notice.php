<?php
/**
 * The free daily allowance notice: shown to admins who have not added a key,
 * while the allowance is used up.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Support\ApiKey;

class Notice {

	private const EXHAUSTED_TRANSIENT = 'roxyapi_free_tier_exhausted_seen';

	/**
	 * Register the notice.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'maybe_show_exhausted' ) );
	}

	/**
	 * Whether the notice renders: an admin, no key, and the transient
	 * `Client::error_from_response` sets while the allowance is used up. Its
	 * dismiss button hides it for the page; the transient expiring ends it.
	 *
	 * @return bool
	 */
	private static function should_show_exhausted(): bool {
		return current_user_can( 'manage_options' )
			&& ! ApiKey::is_configured()
			&& (bool) get_transient( self::EXHAUSTED_TRANSIENT );
	}

	/**
	 * Render the free-tier exhaustion banner when conditions match.
	 *
	 * @return void
	 */
	public static function maybe_show_exhausted(): void {
		if ( ! self::should_show_exhausted() ) {
			return;
		}

		wp_admin_notice(
			sprintf(
				'%s <a href="%s">%s</a>.',
				esc_html__(
					'RoxyAPI has used up its free daily allowance for now, so readings will return shortly. To keep every reading live without interruption,',
					'roxyapi'
				),
				esc_url( admin_url( 'admin.php?page=' . SettingsPage::PAGE_SLUG ) ),
				esc_html__( 'add your API key', 'roxyapi' )
			),
			array(
				'id'                 => 'roxyapi-free-tier-exhausted',
				'type'               => 'error',
				'dismissible'        => true,
				'paragraph_wrap'     => true,
				'additional_classes' => array( 'roxyapi-notice' ),
			)
		);
	}
}
