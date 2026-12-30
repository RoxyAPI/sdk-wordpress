<?php
/**
 * Main plugin bootstrap.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use RoxyAPI\Admin\ActionLinks;
use RoxyAPI\Admin\BuilderPage;
use RoxyAPI\Admin\DashboardWidget;
use RoxyAPI\Admin\DemoPage;
use RoxyAPI\Admin\Notice;
use RoxyAPI\Admin\PrivacyPolicy;
use RoxyAPI\Admin\SettingsPage;
use RoxyAPI\Admin\SettingsSchema;
use RoxyAPI\Admin\ShortcodesPage;
use RoxyAPI\Admin\SiteHealth;
use RoxyAPI\Api\GeocodeRoute;
use RoxyAPI\Api\ReportRoute;
use RoxyAPI\Api\SearchRoute;
use RoxyAPI\Api\TestKeyRoute;
use RoxyAPI\Blocks\Bindings;
use RoxyAPI\Blocks\Category;
use RoxyAPI\Blocks\Registrar as BlocksRegistrar;
use RoxyAPI\Shortcodes\Registrar as ShortcodesRegistrar;
use RoxyAPI\Support\EphemerisNav;
use RoxyAPI\Support\FormRouter;
use RoxyAPI\Support\LocaleFallback;
use RoxyAPI\Support\Theming;
use RoxyAPI\Support\UiBundle;
use RoxyAPI\WooCommerce\Redemption;
use RoxyAPI\WooCommerce\ReportProduct;

class Plugin {

	/** The namespace every plugin REST route registers under. */
	public const REST_NAMESPACE = 'roxyapi/v1';

	private static string $plugin_file = '';

	public static function load( string $file ): void {
		self::$plugin_file = $file;

		register_activation_hook( $file, array( Activation::class, 'activate' ) );
		register_deactivation_hook( $file, array( Activation::class, 'deactivate' ) );
		// Before anything reads the settings, so the first page after an update
		// already renders as the site did before it.
		add_action( 'init', array( Activation::class, 'upgrade' ), 0 );

		// Registered here rather than in boot(): a just-in-time textdomain load can fire
		// before plugins_loaded, and the filter has to already be in place when it does.
		LocaleFallback::register();

		// Priority 0 so the catalogue is in memory before anything translates a string.
		// FormRouter handles the visitor POST at init priority 5 and its validation
		// messages are the earliest translated output on a page.
		add_action( 'init', array( self::class, 'load_textdomain' ), 0 );

		add_action( 'plugins_loaded', array( self::class, 'boot' ) );
	}

	/**
	 * Put the bundled translation catalogue in memory.
	 *
	 * Two steps, each covering a failure the other does not.
	 *
	 * `load_plugin_textdomain()` no longer loads anything. Since WordPress 6.7 it records the
	 * directory, hands the actual load to the just-in-time resolver, and returns true whether or
	 * not a catalogue exists, so its return value proves nothing. It is still required: before
	 * WordPress 6.8 nothing else records that directory (6.8 added a pass over the `Text Domain`
	 * and `Domain Path` headers during boot), so the resolver finds no path, never reaches
	 * `load_textdomain()`, and every non-English site renders English. Measured on clean 6.7.2
	 * and 7.0.3 installs, not inferred.
	 *
	 * The explicit load is what makes the outcome deterministic. Just-in-time resolution runs
	 * through `lang_dir_for_domain`, `pre_get_language_files_from_path` and the unloaded-domain
	 * register, any one of which a theme or plugin can intercept, and the failure is silent.
	 * Measured: adding a single filter that returns false for our domain renders the whole
	 * interface in English on 6.7.2 and 7.0.3 alike when this call is absent. Resolving the file
	 * here and loading it removes that dependency entirely.
	 *
	 * Hooked on `init` rather than earlier because loading before then suppresses the very
	 * filters translations rely on, which WordPress reports as a doing_it_wrong.
	 *
	 * @return void
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain( 'roxyapi', false, dirname( plugin_basename( self::$plugin_file ) ) . '/languages' );

		if ( is_textdomain_loaded( 'roxyapi' ) ) {
			return;
		}

		$locale = determine_locale();
		$file   = LocaleFallback::catalogue_for( $locale );
		if ( '' !== $file ) {
			load_textdomain( 'roxyapi', $file, $locale );
		}
	}

	public static function boot(): void {
		foreach ( array_keys( self::hooks() ) as $class ) {
			self::add_hooks( $class );
		}
	}

	/**
	 * Add every hook one class answers.
	 *
	 * @param class-string $owner Class named in `hooks()`.
	 * @return void
	 */
	public static function add_hooks( string $owner ): void {
		foreach ( self::hooks()[ $owner ] ?? array() as $hook ) {
			/**
			 * Each row names a public static method of its class, checked row
			 * by row in `test-plugin-hooks.php`.
			 *
			 * @var callable $callback
			 */
			$callback = array( $owner, $hook[1] );
			add_filter( $hook[0], $callback, $hook[2] ?? 10, $hook[3] ?? 1 );
		}
	}

	/**
	 * Every hook the plugin adds after `plugins_loaded`, by the class that
	 * answers it: hook, method, priority, accepted arguments. A callback names
	 * its class without loading it, so a class compiles only when one of its
	 * hooks fires and a request loads what it uses (a WP-CLI call loads none
	 * of the admin, REST or shop code). Order is registration order, which
	 * decides the run order of callbacks on one hook and priority.
	 *
	 * @return array<class-string, array<int, array{0: string, 1: string, 2?: int, 3?: int}>>
	 */
	private static function hooks(): array {
		$hooks = array(
			// The setting registers in REST too, so the option is known there;
			// a key change clears cached readings, whose keys omit auth state.
			SettingsPage::class        => array(
				array( 'admin_menu', 'add_menu' ),
				array( 'admin_init', 'register_setting' ),
				array( 'rest_api_init', 'register_setting' ),
				array( 'admin_enqueue_scripts', 'enqueue' ),
				array( 'add_option_' . SettingsSchema::OPTION_NAME, 'flush_cache_on_key_added', 10, 2 ),
				array( 'update_option_' . SettingsSchema::OPTION_NAME, 'flush_cache_on_key_changed', 10, 2 ),
			),
			ShortcodesPage::class      => array( array( 'admin_enqueue_scripts', 'enqueue' ) ),
			BuilderPage::class         => array( array( 'admin_enqueue_scripts', 'enqueue' ) ),
			DemoPage::class            => array( array( 'admin_enqueue_scripts', 'enqueue' ) ),
			Notice::class              => array( array( 'admin_notices', 'maybe_show_exhausted' ) ),
			PrivacyPolicy::class       => array( array( 'admin_init', 'register_content' ) ),
			SiteHealth::class          => array( array( 'debug_information', 'add_section' ) ),
			ActionLinks::class         => array(
				array( 'plugin_action_links_' . plugin_basename( ROXYAPI_PLUGIN_FILE ), 'add_settings_link' ),
				array( 'plugin_row_meta', 'add_row_meta', 10, 2 ),
			),
			DashboardWidget::class     => array(
				array( 'wp_dashboard_setup', 'maybe_add_widget' ),
				array( 'admin_enqueue_scripts', 'enqueue' ),
			),
			TestKeyRoute::class        => array( array( 'rest_api_init', 'register_routes' ) ),
			GeocodeRoute::class        => array( array( 'rest_api_init', 'register_route' ) ),
			SearchRoute::class         => array( array( 'rest_api_init', 'register_route' ) ),
			ReportRoute::class         => array(
				array( 'rest_api_init', 'register_route' ),
				array( 'rest_pre_serve_request', 'serve', 10, 3 ),
				array( 'rest_authentication_errors', 'stale_nonce', 101 ),
			),
			Category::class            => array( array( 'block_categories_all', 'add_category' ) ),
			BlocksRegistrar::class     => array( array( 'init', 'register_blocks' ) ),
			ShortcodesRegistrar::class => array(
				array( 'init', 'register_hero' ),
				array( 'init', 'register_generated', 20 ),
			),
			Bindings::class            => array( array( 'init', 'register_sources' ) ),
			FormRouter::class          => array( array( 'init', 'maybe_handle', 5 ) ),
			EphemerisNav::class        => array(
				array( 'pre_do_shortcode_tag', 'attach', 10, 2 ),
				array( 'do_shortcode_tag', 'append_nav', 10, 3 ),
				array( 'render_block_data', 'filter_block_data' ),
				array( 'render_block', 'append_block_nav', 10, 2 ),
			),
			UiBundle::class            => array(
				array( 'wp_enqueue_scripts', 'register_scripts', 5 ),
				array( 'enqueue_block_assets', 'register_scripts', 5 ),
				array( 'admin_enqueue_scripts', 'register_scripts', 5 ),
				array( 'enqueue_block_assets', 'enqueue_in_editor' ),
			),
			Theming::class             => array( array( 'language_attributes', 'html_theme_attr' ) ),
		);
		// Priority 5 so the handles are registered BEFORE shortcodes, blocks and
		// the Demo page enqueue them at the default 10; an enqueue of a handle
		// not yet registered silently does nothing.
		$hooks[ self::class ] = array(
			array( 'wp_enqueue_scripts', 'register_frontend_style', 5 ),
			array( 'enqueue_block_assets', 'register_frontend_style', 5 ),
			array( 'admin_enqueue_scripts', 'register_frontend_style', 5 ),
			array( 'enqueue_block_assets', 'enqueue_style_in_editor' ),
			array( 'wp_enqueue_scripts', 'register_geocode_script', 5 ),
			array( 'admin_enqueue_scripts', 'register_geocode_script', 5 ),
			array( 'wp_enqueue_scripts', 'register_viewer_zone_script', 5 ),
			array( 'admin_enqueue_scripts', 'register_viewer_zone_script', 5 ),
			array( 'admin_init', 'maybe_redirect_after_activation' ),
		);
		// Selling a report needs WooCommerce; without it nothing is hooked.
		if ( class_exists( 'WooCommerce' ) ) {
			$hooks[ ReportProduct::class ] = array(
				array( 'woocommerce_product_data_tabs', 'tab' ),
				array( 'woocommerce_product_data_panels', 'panel' ),
				array( 'woocommerce_admin_process_product_object', 'save' ),
			);
			$hooks[ Redemption::class ]    = array(
				array( 'woocommerce_checkout_create_order_line_item', 'snapshot', 10, 4 ),
				array( 'woocommerce_order_details_after_order_table', 'order_page' ),
				array( 'woocommerce_email_after_order_table', 'email', 10, 3 ),
				array( 'woocommerce_my_account_my_orders_actions', 'account_actions', 10, 2 ),
			);
			$hooks[ self::class ][]        = array( 'before_woocommerce_init', 'declare_woocommerce_compatibility' );
		}
		return $hooks;
	}

	/**
	 * Order data goes through the WooCommerce order and item APIs only, so
	 * High-Performance Order Storage is supported. Declared here, where it
	 * costs nothing, because WooCommerce asks on every request.
	 *
	 * @return void
	 */
	public static function declare_woocommerce_compatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', ROXYAPI_PLUGIN_FILE, true );
		}
	}

	/**
	 * Register the shared frontend stylesheet under the `roxyapi-frontend`
	 * handle. Every shortcode and generated block calls
	 * `wp_enqueue_style( 'roxyapi-frontend' )` lazily so the file only ships on
	 * pages that actually render a reading. Registering on admin too lets the
	 * Demo page reuse the same look without a second enqueue path.
	 *
	 * @return void
	 */
	public static function register_frontend_style(): void {
		if ( wp_style_is( 'roxyapi-frontend', 'registered' ) ) {
			return;
		}

		// The @roxyapi/ui token defaults must load first. They define every
		// `--roxy-*` custom property on `:root` plus the automatic dark-mode
		// block the chart components read. Registering it as a dependency of
		// `roxyapi-frontend` means any `wp_enqueue_style( 'roxyapi-frontend' )`
		// pulls the token layer ahead of the plugin stylesheet, so the defaults
		// reach the document `:root` and inherit down into every component
		// shadow tree and every generic card.
		if ( ! wp_style_is( 'roxyapi-ui-tokens', 'registered' ) ) {
			wp_register_style(
				'roxyapi-ui-tokens',
				plugins_url( 'assets/css/roxy-ui-tokens.css', self::$plugin_file ),
				array(),
				ROXYAPI_UI_VERSION
			);
		}

		// The glyph face every chart and card draws its symbols in, vendored
		// beside the font pairs; a browser fetches a file of it only for a
		// glyph the page shows.
		if ( ! wp_style_is( 'roxyapi-ui-symbols', 'registered' ) ) {
			wp_register_style(
				'roxyapi-ui-symbols',
				plugins_url( 'assets/css/fonts/symbols.css', self::$plugin_file ),
				array(),
				ROXYAPI_UI_VERSION
			);
		}

		// The font pair in force, from its vendored stylesheet, so the only font
		// request a reading makes goes to the site itself.
		$deps = array( 'roxyapi-ui-tokens', 'roxyapi-ui-symbols' );
		$font = Theming::font_stylesheet();
		if ( $font !== '' ) {
			wp_register_style( 'roxyapi-ui-font', plugins_url( $font, self::$plugin_file ), array(), ROXYAPI_UI_VERSION );
			$deps[] = 'roxyapi-ui-font';
		}

		wp_register_style(
			'roxyapi-frontend',
			plugins_url( 'assets/css/frontend.css', self::$plugin_file ),
			$deps,
			ROXYAPI_VERSION
		);

		// Carry the site owner's palette onto the page. Custom properties inherit
		// downward, so the values have to sit on `:root` (not on a
		// `.roxyapi-card` descendant) to reach the chart shadow trees. Attached
		// to `roxyapi-frontend`, which depends on the token layer, so the
		// override also loads after the defaults it replaces. The stylesheet
		// itself, including which theme states each block has to match, is
		// {@link Theming::inline_css}.
		wp_add_inline_style( 'roxyapi-frontend', Theming::inline_css( is_admin() ) );
	}

	/**
	 * Put the reading stylesheet in the block editor canvas.
	 *
	 * Front-end pages enqueue it per render so it only ships where a reading is,
	 * but a block preview is server-rendered through a REST request whose
	 * enqueues never reach the editor. `enqueue_block_assets` is the hook whose
	 * assets WordPress loads into the canvas iframe, so without this the preview
	 * shows unstyled markup and none of the owner's palette.
	 *
	 * @return void
	 */
	public static function enqueue_style_in_editor(): void {
		if ( is_admin() ) {
			wp_enqueue_style( 'roxyapi-frontend' );
		}
	}

	/**
	 * Register the search combobox script. The handle is registered (not
	 * enqueued) here so `FormRenderer::render()` can opt-in only on pages
	 * that actually render a city search or a searched field.
	 *
	 * Localised data carries the REST URL and the status messages. The route
	 * is public and bounded by the per-IP rate limit, so no nonce is shipped.
	 *
	 * @return void
	 */
	public static function register_geocode_script(): void {
		if ( wp_script_is( 'roxyapi-geocode', 'registered' ) ) {
			return;
		}
		wp_register_script(
			'roxyapi-geocode',
			plugins_url( 'assets/js/geocode-combobox.js', self::$plugin_file ),
			array(),
			ROXYAPI_VERSION,
			true
		);
		wp_localize_script(
			'roxyapi-geocode',
			'RoxyAPIGeocode',
			array(
				// Public route (`permission_callback => __return_true`). No nonce
				// is shipped because attaching one would imply a check the route
				// does not perform. Abuse is bounded by the per-IP rate-limit.
				'restUrl' => esc_url_raw( GeocodeRoute::url() ),
				'i18n'    => array(
					'searching' => __( 'Searching cities…', 'roxyapi' ),
					'noResults' => __( 'No matching cities. Try a different spelling.', 'roxyapi' ),
					'selected'  => __( 'City selected.', 'roxyapi' ),
					'error'     => __( 'City search is unavailable right now. Please try again in a moment.', 'roxyapi' ),
				),
			)
		);
	}

	/**
	 * Register the script that preselects the visitor timezone on forms whose
	 * reading follows the clock. FormRenderer enqueues it per field.
	 *
	 * @return void
	 */
	public static function register_viewer_zone_script(): void {
		wp_register_script(
			'roxyapi-viewer-zone',
			plugins_url( 'assets/js/viewer-zone.js', self::$plugin_file ),
			array(),
			ROXYAPI_VERSION,
			true
		);
	}

	/**
	 * One-shot redirect to Create a reading right after activation.
	 *
	 * Set by Activation::activate(). Skipped when WordPress just activated
	 * multiple plugins at once, when the request is an AJAX, REST, cron, or
	 * CLI request, or when the user lacks the manage_options capability.
	 *
	 * @return void
	 */
	public static function maybe_redirect_after_activation(): void {
		if ( ! get_transient( 'roxyapi_activated' ) ) {
			return;
		}

		// Check every guard BEFORE consuming the transient so that an AJAX/REST
		// request landing on admin_init doesn't eat the redirect intended for
		// the next real admin page load.
		if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() ) {
			return;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check on a WP-controlled query var.
		if ( isset( $_GET['activate-multi'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		delete_transient( 'roxyapi_activated' );
		// The builder guides site owners to a working reading on the free allowance.
		wp_safe_redirect( admin_url( 'admin.php?page=' . BuilderPage::PAGE_SLUG ) );
		exit;
	}
}
