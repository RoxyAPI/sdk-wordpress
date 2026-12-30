<?php
/**
 * Schema-driven settings registry.
 *
 * Single source of truth for every key the plugin stores under the
 * `roxyapi_settings` option. The sanitiser (`SettingsFields::sanitize`),
 * the option default, and the per-field renderers all read this schema
 * instead of hardcoding individual keys. New settings slot in by adding
 * an entry here OR by extending the `roxyapi_settings_schema` filter
 * from a third-party plugin / mu-plugin.
 *
 * Field shape:
 *   'option_key' => array(
 *     'type'       => 'string' | 'multiline' | 'int' | 'bool' | 'enum' | 'color' | 'encrypted_key',
 *     'default'    => mixed,
 *     'input_key'  => string  Optional. POST-array key when it differs from
 *                             the stored option key (e.g. the form posts
 *                             `api_key`, we store `api_key_encrypted`).
 *     'min'        => int     Optional, integer fields only.
 *     'max'        => int     Optional, integer fields only.
 *     'max_length' => int     Optional, string fields only: longer input is cut.
 *   )
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Generated\Palettes;
use RoxyAPI\Generated\Reports;
use RoxyAPI\Support\Language;
use RoxyAPI\Support\Theming;

class SettingsSchema {

	/** The one option every setting is stored in. */
	public const OPTION_NAME = 'roxyapi_settings';

	/**
	 * Return every field descriptor in canonical order. Filter
	 * `roxyapi_settings_schema` lets extensions append, override, or
	 * remove fields. The filter return MUST stay shaped like the input
	 * (key → field-descriptor map); malformed entries are silently
	 * dropped at sanitise time.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function fields(): array {
		$schema = array(
			'api_key_encrypted' => array(
				'type'      => 'encrypted_key',
				'default'   => '',
				'input_key' => 'api_key',
			),
			'cache_preset'      => array(
				'type'    => 'enum',
				'default' => 'balanced',
				'enum'    => array( 'fresh', 'balanced', 'quota_saver' ),
			),
			'attribution_show'  => array(
				'type'    => 'bool',
				'default' => false,
			),
			'consent_label'     => array(
				'type'    => 'multiline',
				'default' => '',
			),
			'palette_preset'    => array(
				'type'    => 'enum',
				'default' => '',
				'enum'    => array_merge( array( '' ), Theming::preset_names() ),
			),
			// Empty follows the preset's own font pair; `site` keeps the site font.
			'font'              => array(
				'type'    => 'enum',
				'default' => '',
				'enum'    => array_merge( array( '', Theming::SITE_FONT ), array_keys( Palettes::FONTS ) ),
			),
			'theme_mode'        => array(
				'type'    => 'enum',
				'default' => 'light',
				'enum'    => array( 'auto', 'light', 'dark' ),
			),
			'display_language'  => array(
				'type'    => 'enum',
				'default' => '',
				'enum'    => array_merge( array( '' ), Language::SUPPORTED ),
			),
			'hide_readings'     => array(
				'type'    => 'bool',
				'default' => false,
			),
			'hide_sections'     => array(
				'type'    => 'section_names',
				'default' => '',
			),
			'disclaimer_show'   => array(
				'type'    => 'bool',
				'default' => false,
			),
			'disclaimer_text'   => array(
				'type'    => 'multiline',
				'default' => '',
			),
			'form_title'        => array(
				'type'    => 'string',
				'default' => '',
			),
			'form_submit_label' => array(
				'type'    => 'string',
				'default' => '',
			),
			// The branding a report carries, each choice read from the report
			// contract so the tab offers exactly what a request accepts.
			'report_name'       => array(
				'type'       => 'string',
				'default'    => '',
				'max_length' => Reports::NAME_MAX_LENGTH,
			),
			'report_logo'       => array(
				'type'    => 'int',
				'default' => 0,
			),
			'report_footer'     => array(
				'type'       => 'string',
				'default'    => '',
				'max_length' => Reports::FOOTER_MAX_LENGTH,
			),
			'report_page_size'  => array(
				'type'    => 'enum',
				'default' => '',
				'enum'    => array_merge( array( '' ), Reports::PAGE_SIZES ),
			),
			'report_language'   => array(
				'type'    => 'enum',
				'default' => '',
				'enum'    => array_merge( array( '' ), Reports::LANGUAGES ),
			),
		);

		// One colour field per token per mode, appended from the palette itself so
		// adding a token is one entry in Theming rather than one per mode here. The
		// pre-existing single accent setting keeps its key, `accent_color`, and
		// becomes the light accent, so a site that already set one loses nothing.
		foreach ( Theming::option_keys() as $key ) {
			$schema[ $key ] = array(
				'type'    => 'color',
				'default' => '',
			);
		}

		/**
		 * Filter the settings schema. Extensions can add new keys, change
		 * defaults, or remove keys. Returned shape must keep the
		 * `key => array<string, mixed>` contract.
		 *
		 * @param array<string, array<string, mixed>> $schema
		 */
		$filtered = apply_filters( 'roxyapi_settings_schema', $schema );
		return is_array( $filtered ) ? $filtered : $schema;
	}

	/**
	 * Default-value map keyed by option-key. Fed to `register_setting`'s
	 * `default` so a fresh install reads sensible values without having
	 * to run the sanitiser.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$out = array();
		foreach ( self::fields() as $key => $field ) {
			$out[ $key ] = $field['default'] ?? '';
		}
		return $out;
	}

	/**
	 * Read the saved options merged with schema defaults so callers never
	 * have to handle "key not set yet" branches when a new field has been
	 * added in a later release.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_option(): array {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}
}
