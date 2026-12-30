<?php
/**
 * The admin notices the plugin shows: only the used-up allowance one.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Admin\Notice;

class Test_Notice extends \WP_UnitTestCase {

	public function tearDown(): void {
		delete_transient( 'roxyapi_free_tier_exhausted_seen' );
		parent::tearDown();
	}

	private function notices(): string {
		ob_start();
		Notice::maybe_show_exhausted();
		return (string) ob_get_clean();
	}

	public function test_an_admin_without_a_key_sees_the_used_up_allowance(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertSame( '', $this->notices(), 'Nothing while the allowance lasts.' );

		set_transient( 'roxyapi_free_tier_exhausted_seen', '1', DAY_IN_SECONDS );
		$this->assertStringContainsString( 'id="roxyapi-free-tier-exhausted"', $this->notices() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', $this->notices(), 'Only an admin can add a key.' );
	}

	public function test_no_onboarding_notice_or_its_ajax_endpoint_ships(): void {
		\RoxyAPI\Plugin::add_hooks( Notice::class );
		$this->assertFalse( has_action( 'wp_ajax_roxyapi_dismiss_notice' ) );
		$this->assertFileDoesNotExist( dirname( ROXYAPI_PLUGIN_FILE ) . '/assets/js/admin-notice-dismiss.js' );
	}
}
