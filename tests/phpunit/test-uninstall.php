<?php
/**
 * Deleting the plugin removes what it kept, on every site of a network.
 *
 * One test, because `uninstall.php` declares a function and can be included
 * once per process. CI runs it a second time as multisite (`WP_MULTISITE=1`).
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

class Test_Uninstall extends \WP_UnitTestCase {

	/** Give the current site settings, an epoch and a cached reading. */
	private function seed(): void {
		update_option( 'roxyapi_settings', array( 'api_key_encrypted' => 'cipher' ) );
		update_option( 'roxyapi_cache_epoch', 'epoch' );
		set_transient( 'roxyapi_reading', 'cached', HOUR_IN_SECONDS );
		// Shares the prefix up to an unescaped `_`, which LIKE reads as any character.
		set_transient( 'roxyapiX_other_plugin', 'theirs', HOUR_IN_SECONDS );
	}

	private function assert_cleaned( string $where ): void {
		$this->assertFalse( get_option( 'roxyapi_settings' ), $where );
		$this->assertFalse( get_option( 'roxyapi_cache_epoch' ), $where );
		wp_cache_flush();
		$this->assertFalse( get_transient( 'roxyapi_reading' ), $where );
		$this->assertSame( 'theirs', get_transient( 'roxyapiX_other_plugin' ), $where . ': another plugin keeps its data' );
	}

	public function test_uninstall_removes_the_plugin_data_from_every_site(): void {
		$this->seed();
		$sites = is_multisite() ? self::factory()->blog->create_many( 2 ) : array();
		foreach ( $sites as $site ) {
			switch_to_blog( $site );
			$this->seed();
			restore_current_blog();
		}

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'roxyapi/roxyapi.php' );
		}
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assert_cleaned( 'main site' );
		foreach ( $sites as $site ) {
			switch_to_blog( $site );
			$this->assert_cleaned( 'site ' . $site );
			restore_current_blog();
		}
	}
}
