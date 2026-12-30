<?php
/**
 * Block registration.
 *
 * @remarks
 * The build ships every block flat at build/blocks/<name>/block.json: the hero blocks plus every spec-generated long-tail block, moved up from the nested generated/ output by bin/flatten-generated-blocks.mjs. A single one-level glob registers the whole catalog on every supported WordPress version (6.5 and up) using only register_block_type, which keeps the plugin compatible with the declared minimum with no version-gated Core functions. Before 1.6.0 the long-tail blocks sat nested at build/blocks/generated/<name>/ and the one-level scan missed them, so only the hero blocks registered. Keep the layout flat (bin/check-block-layout.mjs enforces it) or the glob misses the long-tail again.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Registrar {

	/** The Astrology Section wrapper, which shares a sign and birth date with the hero blocks inside it. */
	public const SECTION = 'roxyapi/astrology-wrapper';

	/** The one editor script every generated block names in its block.json (`bin/generate.mjs` GENERATED_EDITOR_HANDLE). */
	public const GENERATED_EDITOR = 'roxyapi-generated-blocks';

	public static function register_blocks(): void {
		$blocks_dir = plugin_dir_path( ROXYAPI_PLUGIN_FILE ) . 'build/blocks';
		if ( ! is_dir( $blocks_dir ) ) {
			return;
		}
		self::register_generated_editor( $blocks_dir . '/roxyapi-generated' );
		$block_files = glob( $blocks_dir . '/*/block.json' );
		$handles     = array();
		if ( $block_files ) {
			foreach ( $block_files as $block_json ) {
				$block_dir  = dirname( $block_json );
				$variations = $block_dir . '/variations.php';
				// block.json `"variations": "file:..."` is read from 6.7 only; a callback works from 6.5.
				$block_type = register_block_type(
					$block_dir,
					is_file( $variations )
						? array( 'variation_callback' => static fn() => require $variations )
						: array()
				);
				/**
				 * Editor-side strings are translated by `@wordpress/i18n` in JavaScript, and those
				 * only resolve once the script HANDLE is bound to the text domain. `wp-i18n` being
				 * a declared dependency is not enough on its own: without this call the editor
				 * panel stays English even when a language pack is installed and every PHP string
				 * on the same screen is translated.
				 *
				 * The path argument is what reaches the catalogues this plugin ships. Core looks in
				 * `WP_LANG_DIR/plugins` for a JSON named after the md5 of the script path, and that
				 * directory only ever holds what wordpress.org built; a bundled catalogue lives
				 * beside the MO files and is never found without being pointed at. Core does fall
				 * back to the text-domain registry when no path is given, but not on every version
				 * this plugin supports, and the failure is silent. Passing it costs nothing: the
				 * wordpress.org copy is still checked afterwards, so a translated site keeps
				 * whichever catalogue is present.
				 */
				if ( $block_type instanceof \WP_Block_Type ) {
					$handles = array_merge( $handles, $block_type->editor_script_handles );
				}
			}
		}
		foreach ( array_unique( $handles ) as $handle ) {
			wp_set_script_translations( $handle, 'roxyapi', self::languages_dir() );
		}
		$section = \WP_Block_Type_Registry::get_instance()->get_registered( self::SECTION );
		if ( $section ) {
			$section->allowed_blocks = self::section_children();
		}
	}

	/**
	 * Register the shared editor bundle once, so no generated block reads an
	 * asset file of its own. A block.json may name a registered handle in
	 * place of a file: https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/#wpdefinedasset
	 *
	 * @param string $dir Built bundle directory.
	 */
	private static function register_generated_editor( string $dir ): void {
		$asset_file = $dir . '/index.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_register_script(
			self::GENERATED_EDITOR,
			plugins_url( 'build/blocks/roxyapi-generated/index.js', ROXYAPI_PLUGIN_FILE ),
			$asset['dependencies'] ?? array(),
			$asset['version'] ?? ROXYAPI_VERSION,
			false
		);
	}

	/**
	 * Every hero block except the section itself, so a new hero is allowed inside with no edit here.
	 *
	 * @return string[]
	 */
	public static function section_children(): array {
		$names = array();
		foreach ( \WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( Category::HERO === $type->category && self::SECTION !== $name ) {
				$names[] = $name;
			}
		}
		return $names;
	}

	/**
	 * Absolute path to the bundled translation catalogues.
	 *
	 * @return string
	 */
	private static function languages_dir(): string {
		return plugin_dir_path( ROXYAPI_PLUGIN_FILE ) . 'languages';
	}
}
