<?php
/**
 * The suggested privacy text is pasted into site owners' own policies, so
 * every fact it states is checked against the code that makes it true.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Admin\PrivacyPolicy;
use RoxyAPI\Api\Cache;

class Test_Privacy_Policy extends \WP_UnitTestCase {

	private function content(): string {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		// Core keeps the registered texts private; reading them is the only way to see what a site owner is offered.
		$store = new \ReflectionProperty( \WP_Privacy_Policy_Content::class, 'policy_content' );
		$store->setAccessible( true );
		$store->setValue( null, array() );
		set_current_screen( 'dashboard' );
		// Core accepts the text only during admin_init; firing it would run every other admin_init handler.
		$GLOBALS['wp_current_filter'][] = 'admin_init';
		PrivacyPolicy::register_content();
		array_pop( $GLOBALS['wp_current_filter'] );
		$entries = wp_list_filter( (array) $store->getValue(), array( 'plugin_name' => 'RoxyAPI' ) );
		$this->assertCount( 1, $entries );
		return (string) reset( $entries )['policy_text'];
	}

	public function test_it_states_the_longest_cache_any_preset_can_give(): void {
		$ttls    = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/bin/ttl-map.json' ), true );
		$longest = 0;
		foreach ( $ttls as $ttl ) {
			if ( is_int( $ttl ) ) {
				$longest = max( $longest, $ttl, min( DAY_IN_SECONDS, $ttl * 24 ) );
			}
		}
		$this->assertSame( $longest, Cache::longest_ttl(), 'The longest base TTL, or the quota saver ceiling above it.' );

		$text = $this->content();
		$this->assertStringContainsString( 'for up to ' . human_time_diff( 0, $longest ) . ',', $text );
		$this->assertStringNotContainsString( 'one hour', $text );
		$this->assertStringNotContainsString( 'not persisted', $text );
	}

	public function test_it_states_the_form_refill_and_that_a_search_sends_what_is_typed(): void {
		$text = $this->content();
		$this->assertStringContainsString( 'kept for ' . human_time_diff( 0, 5 * MINUTE_IN_SECONDS ) . ' so the form can show them again', $text );
		$this->assertStringContainsString( 'sends the text the visitor types to RoxyAPI', $text );
		$this->assertStringContainsString( 'can include those details', $text );
	}
}
