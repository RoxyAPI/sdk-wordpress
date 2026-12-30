<?php
/**
 * A site saved on 1.35.0 keeps every setting through the upgrade, the reads
 * that follow and the next save of an untouched settings form.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Activation;
use RoxyAPI\Admin\SettingsPage;
use RoxyAPI\Admin\SettingsSchema;
use RoxyAPI\Support\ApiKey;
use RoxyAPI\Support\Encryption;

class Test_Upgrade_From_1_35 extends \WP_UnitTestCase {

	/** Every `roxyapi_settings` key 1.35.0 shipped, frozen. */
	private const KEYS_1_35 = array( 'api_key_encrypted', 'cache_preset', 'attribution_show', 'consent_label', 'palette_preset', 'font', 'theme_mode', 'display_language', 'hide_readings', 'hide_sections', 'disclaimer_show', 'disclaimer_text', 'form_title', 'form_submit_label', 'report_name', 'report_logo', 'report_footer', 'report_page_size', 'report_language', 'accent_color', 'accent_color_dark', 'secondary_color', 'secondary_color_dark', 'bg_color', 'bg_color_dark', 'surface_color', 'surface_color_dark', 'fg_color', 'fg_color_dark', 'muted_color', 'muted_color_dark', 'border_color', 'border_color_dark', 'danger_color', 'danger_color_dark' );

	private const KEY = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee.0123456789abcdef.upgrade_test-KEY-0123456789abcdefghijklmnopq';

	public function setUp(): void {
		parent::setUp();
		SettingsPage::register_setting();
	}

	public function tearDown(): void {
		delete_option( SettingsSchema::OPTION_NAME );
		parent::tearDown();
	}

	/**
	 * A 1.35.0 row with something other than the default in every key.
	 *
	 * @return array<string, mixed>
	 */
	private function saved_row(): array {
		$fields = SettingsSchema::fields();
		$logo   = self::factory()->attachment->create_object( 'logo.png', 0, array( 'post_mime_type' => 'image/png' ) );
		$row    = array();
		foreach ( self::KEYS_1_35 as $key ) {
			$this->assertArrayHasKey( $key, $fields, $key . ' shipped in 1.35.0 and must stay a setting.' );
			$field = $fields[ $key ];
			switch ( $field['type'] ) {
				case 'encrypted_key':
					$row[ $key ] = Encryption::encrypt( self::KEY );
					break;
				case 'enum':
					$row[ $key ] = (string) end( $field['enum'] );
					break;
				case 'bool':
					$row[ $key ] = true;
					break;
				case 'int':
					$row[ $key ] = $logo;
					break;
				case 'color':
					$row[ $key ] = '#123456';
					break;
				case 'section_names':
					$row[ $key ] = 'readings';
					break;
				default:
					$row[ $key ] = 'Owner wording for ' . $key;
			}
			$this->assertNotSame( $field['default'] ?? '', $row[ $key ], $key );
		}
		return $row;
	}

	public function test_every_1_35_setting_survives_upgrade_read_and_resave(): void {
		$row = $this->saved_row();
		update_option( SettingsSchema::OPTION_NAME, $row );

		Activation::upgrade();
		$this->assertSame( $row, get_option( SettingsSchema::OPTION_NAME ), 'The upgrade rewrites nothing a 1.35.0 site saved.' );
		$read = SettingsSchema::get_option();
		foreach ( $row as $key => $value ) {
			$this->assertSame( $value, $read[ $key ], $key );
		}
		$this->assertSame( self::KEY, ApiKey::get() );

		// The settings form posts every field back, the key field empty.
		$post = array_diff_key( $row, array( 'api_key_encrypted' => '' ) ) + array( 'api_key' => '' );
		update_option( SettingsSchema::OPTION_NAME, sanitize_option( SettingsSchema::OPTION_NAME, $post ) );
		$saved = get_option( SettingsSchema::OPTION_NAME );
		foreach ( $row as $key => $value ) {
			$this->assertEquals( $value, $saved[ $key ], $key . ' after an untouched save' );
		}
		$this->assertSame( self::KEY, ApiKey::get() );
	}
}
