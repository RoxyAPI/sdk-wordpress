<?php
/**
 * Template: the RoxyAPI settings screen.
 *
 * Seven tabs, deep-linkable via `?tab=connect|branding|display|reports|sell-readings|privacy|advanced`.
 * Each tab is a server-rendered fragment; the active one is selected with
 * the `is-active` class. No JS reload — just a normal page load when the
 * site owner clicks a tab. Mobile collapses to one column via WP admin CSS.
 *
 * Rendered whether or not a key is stored, so the settings that shape a
 * reading stay reachable from activation onward. Only the Connect tab body
 * differs: `$onboarding` (the setup steps) before a key is saved, the
 * connected banner and key management after.
 *
 * Pre-escaped variables surfaced from SettingsPage::render():
 *   bool   $is_configured
 *   string $onboarding
 *   string $attribution_input
 *   string $consent_label_input
 *   string $palette_preset_input
 *   string $palette_colors_input
 *   string $palette_reset_input
 *   string $font_input
 *   bool   $palette_is_custom
 *   string $theme_mode_input
 *   string $display_language_input
 *   string $hide_readings_input
 *   string $hide_sections_input
 *   string $disclaimer_show_input
 *   string $disclaimer_text_input
 *   string $form_title_input
 *   string $form_submit_input
 *   string $cache_preset_input
 *   string $report_name_input / $report_logo_input / $report_footer_input
 *   string $report_page_size_input / $report_language_input
 *   string $key_input
 *   string $key_help
 *   bool   $key_disabled
 *   array  $samples
 *   string $builder_url / $shortcodes_url
 *   string $option_group / $docs_url / $support_url / $dashboard_url
 *   string $privacy_policy_url
 *   string $active_tab
 *
 * @package RoxyAPI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// Variables in this file are local-scope, not globals: templates receive
// them via Templates::render's `extract( $vars, EXTR_SKIP )` and block
// render.php files receive them by exact unprefixed name from the WP
// block API (core passes $attributes, $content, $block, $sign, $date,
// $period, $wrapper_attributes by contract). PHPCS's static analyzer
// cannot see the extract or the block-API contract; suppress here to
// keep Plugin Check's plugin_repo report clean without per-line ignores.

$attribution_input      = isset( $attribution_input ) ? (string) $attribution_input : '';
$consent_label_input    = isset( $consent_label_input ) ? (string) $consent_label_input : '';
$palette_preset_input   = isset( $palette_preset_input ) ? (string) $palette_preset_input : '';
$palette_colors_input   = isset( $palette_colors_input ) ? (string) $palette_colors_input : '';
$palette_reset_input    = isset( $palette_reset_input ) ? (string) $palette_reset_input : '';
$font_input             = isset( $font_input ) ? (string) $font_input : '';
$palette_is_custom      = ! empty( $palette_is_custom );
$theme_mode_input       = isset( $theme_mode_input ) ? (string) $theme_mode_input : '';
$display_language_input = isset( $display_language_input ) ? (string) $display_language_input : '';
$hide_readings_input    = isset( $hide_readings_input ) ? (string) $hide_readings_input : '';
$hide_sections_input    = isset( $hide_sections_input ) ? (string) $hide_sections_input : '';
$disclaimer_show_input  = isset( $disclaimer_show_input ) ? (string) $disclaimer_show_input : '';
$disclaimer_text_input  = isset( $disclaimer_text_input ) ? (string) $disclaimer_text_input : '';
$form_title_input       = isset( $form_title_input ) ? (string) $form_title_input : '';
$form_submit_input      = isset( $form_submit_input ) ? (string) $form_submit_input : '';
$cache_preset_input     = isset( $cache_preset_input ) ? (string) $cache_preset_input : '';
$report_name_input      = isset( $report_name_input ) ? (string) $report_name_input : '';
$report_logo_input      = isset( $report_logo_input ) ? (string) $report_logo_input : '';
$report_footer_input    = isset( $report_footer_input ) ? (string) $report_footer_input : '';
$report_page_size_input = isset( $report_page_size_input ) ? (string) $report_page_size_input : '';
$report_language_input  = isset( $report_language_input ) ? (string) $report_language_input : '';
$privacy_policy_url     = isset( $privacy_policy_url ) ? (string) $privacy_policy_url : '';
$builder_url            = isset( $builder_url ) ? (string) $builder_url : '';
$shortcodes_url         = isset( $shortcodes_url ) ? (string) $shortcodes_url : '';
$samples                = isset( $samples ) && is_array( $samples ) ? $samples : array();
$key_input              = isset( $key_input ) ? (string) $key_input : '';
$key_help               = isset( $key_help ) ? (string) $key_help : '';
$key_disabled           = ! empty( $key_disabled );
$option_group           = isset( $option_group ) ? (string) $option_group : 'roxyapi';
$docs_url               = isset( $docs_url ) ? (string) $docs_url : '';
$support_url            = isset( $support_url ) ? (string) $support_url : '';
$dashboard_url          = isset( $dashboard_url ) ? (string) $dashboard_url : '';
$active_tab             = isset( $active_tab ) ? (string) $active_tab : 'connect';
$is_configured          = ! empty( $is_configured );
$onboarding             = isset( $onboarding ) ? (string) $onboarding : '';

$roxy_tabs = \RoxyAPI\Admin\SettingsPage::tabs();
if ( ! isset( $roxy_tabs[ $active_tab ] ) ) {
	$active_tab = 'connect';
}

$kses_input    = \RoxyAPI\Admin\SettingsFields::input_kses_allowed();
$kses_textarea = array(
	'textarea' => array(
		'class'       => true,
		'name'        => true,
		'rows'        => true,
		'cols'        => true,
		'placeholder' => true,
		'id'          => true,
	),
);
$kses_select   = array(
	'select' => array(
		'class' => true,
		'name'  => true,
		'id'    => true,
	),
	'option' => array(
		'value'    => true,
		'selected' => true,
	),
);

// The heading belongs to the tab you are on. Only Connect reports connection
// state; a settings tab that shouted "Connect in 30 seconds" over a colour
// picker would nag rather than orient.
if ( $active_tab !== 'connect' ) {
	$roxy_head_lede  = __( 'RoxyAPI', 'roxyapi' );
	$roxy_head_punch = $roxy_tabs[ $active_tab ] . '.';
} elseif ( $is_configured ) {
	$roxy_head_lede  = __( 'RoxyAPI is', 'roxyapi' );
	$roxy_head_punch = __( 'connected.', 'roxyapi' );
} else {
	$roxy_head_lede  = __( 'Your first reading in', 'roxyapi' );
	$roxy_head_punch = __( '30 seconds.', 'roxyapi' );
}
?>
<h1 class="roxyapi-heading">
	<span class="roxyapi-setup"><?php echo esc_html( $roxy_head_lede ); ?></span>
	<span class="roxyapi-punchline"><?php echo esc_html( $roxy_head_punch ); ?></span>
</h1>

<div class="roxyapi-test-banner" id="roxyapi-test-banner" role="status" aria-live="polite"></div>

<nav class="roxyapi-tabs" role="tablist" aria-label="<?php echo esc_attr__( 'RoxyAPI settings', 'roxyapi' ); ?>">
	<?php foreach ( $roxy_tabs as $slug => $label ) : ?>
		<a class="roxyapi-tab<?php echo $slug === $active_tab ? ' is-active' : ''; ?>"
			role="tab"
			aria-selected="<?php echo $slug === $active_tab ? 'true' : 'false'; ?>"
			href="
			<?php
			echo esc_url(
				add_query_arg(
					array(
						'page' => 'roxyapi',
						'tab'  => $slug,
					),
					admin_url( 'admin.php' )
				)
			);
			?>
					">
			<?php echo esc_html( $label ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<?php if ( $active_tab === 'connect' && ! $is_configured ) : ?>
	<section class="roxyapi-tab-panel">
		<?php
		// Pre-escaped fragment: admin-onboarding.php escapes every value at the
		// source under the same contract this template follows.
		echo $onboarding; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</section>

<?php elseif ( $active_tab === 'connect' ) : ?>
	<section class="roxyapi-tab-panel">
		<div class="roxyapi-connected-banner" role="status">
			<span class="roxyapi-check" aria-hidden="true">&#10003;</span>
			<span class="roxyapi-banner-body">
				<strong><?php echo esc_html__( 'Connected to RoxyAPI.', 'roxyapi' ); ?></strong>
				<?php echo esc_html__( 'Drop a shortcode on any page to render a reading.', 'roxyapi' ); ?>
			</span>
		</div>

		<section class="roxyapi-section" id="roxyapi-shortcode-section">
			<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Quick start', 'roxyapi' ); ?></h2>
			<p class="roxyapi-section-lede">
				<?php echo esc_html__( 'Answer a few questions and copy a finished shortcode. Paste it into any page and the reading is there.', 'roxyapi' ); ?>
			</p>
			<?php require __DIR__ . '/admin-quick-start.php'; ?>
		</section>

		<section class="roxyapi-section">
			<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Manage your key', 'roxyapi' ); ?></h2>
			<details class="roxyapi-manage-key">
				<summary><?php echo esc_html__( 'Replace key', 'roxyapi' ); ?></summary>
				<form method="post" action="options.php" class="roxyapi-form">
					<?php settings_fields( $option_group ); ?>
					<div class="roxyapi-key-input">
						<?php echo wp_kses( $key_input, $kses_input ); ?>
						<button type="submit" name="submit" class="button button-primary"<?php echo $key_disabled ? ' disabled' : ''; ?>>
							<?php echo esc_html__( 'Save key', 'roxyapi' ); ?>
						</button>
						<button type="button" class="button" data-roxyapi-test-connection>
							<?php echo esc_html__( 'Test Connection', 'roxyapi' ); ?>
						</button>
						<span class="roxyapi-test-connection-result" aria-live="polite"></span>
					</div>
					<p class="roxyapi-key-help">
						<?php echo wp_kses_post( $key_help ); ?>
					</p>
				</form>
			</details>
		</section>
	</section>

<?php elseif ( $active_tab === 'branding' ) : ?>
	<section class="roxyapi-tab-panel">
		<form method="post" action="options.php" class="roxyapi-form">
			<?php settings_fields( $option_group ); ?>
			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Palette', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Colours for every reading and report on your site. Pick a palette, or choose Custom and set the colours yourself.', 'roxyapi' ); ?>
				</p>
				<?php echo wp_kses( $palette_preset_input, $kses_input ); ?>

				<details class="roxyapi-manage-key roxyapi-palette-custom"<?php echo $palette_is_custom ? ' open' : ''; ?>>
					<summary><?php echo esc_html__( 'Set colours yourself', 'roxyapi' ); ?></summary>
					<p class="description">
						<?php echo esc_html__( 'Two values per colour, one for light readings and one for dark, so a brand colour stays readable in both. Leave a field blank to keep the default.', 'roxyapi' ); ?>
					</p>
					<?php echo wp_kses( $palette_colors_input, $kses_input ); ?>
				</details>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Font', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'The typeface for every reading and report.', 'roxyapi' ); ?>
				</p>
				<p>
					<?php echo wp_kses( $font_input, $kses_select ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Theme', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Light, dark, or auto for chart readings. Auto follows the visitor device setting.', 'roxyapi' ); ?>
				</p>
				<p>
					<?php echo wp_kses( $theme_mode_input, $kses_select ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Reading language', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Language for visitor-facing reading text. Default follows the site language.', 'roxyapi' ); ?>
				</p>
				<p>
					<?php echo wp_kses( $display_language_input, $kses_select ); ?>
				</p>
			</section>

			<p class="roxyapi-form-actions">
				<button type="submit" name="submit" class="button button-primary">
					<?php echo esc_html__( 'Save branding', 'roxyapi' ); ?>
				</button>
				<?php echo wp_kses( $palette_reset_input, $kses_input ); ?>
			</p>
		</form>
	</section>

<?php elseif ( $active_tab === 'display' ) : ?>
	<section class="roxyapi-tab-panel">
		<form method="post" action="options.php" class="roxyapi-form">
			<?php settings_fields( $option_group ); ?>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Written readings', 'roxyapi' ); ?></h2>
				<p class="roxyapi-attribution-row">
					<?php echo wp_kses( $hide_readings_input, $kses_input ); ?>
				</p>
				<p class="description">
					<?php echo esc_html__( 'Turn this on to show the chart on its own, without the written report. It applies to every reading on the site. To set it for one placement instead, add hide_readings="1" or hide_readings="0" to that shortcode.', 'roxyapi' ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Hide sections', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Take whole sections off every reading. Type one or more section names separated by commas, and spaces around them are fine. The common one is patterns, which removes the chart patterns block from a natal chart. These are internal names and stay the same whatever language your site is in, so the title printed on the page will not work. Click the field to see every name this version supports. Leave it blank to show everything.', 'roxyapi' ); ?>
				</p>
				<p class="roxyapi-attribution-row">
					<?php echo wp_kses( $hide_sections_input, $kses_input ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Show source', 'roxyapi' ); ?></h2>
				<p class="roxyapi-attribution-row">
					<?php echo wp_kses( $attribution_input, $kses_input ); ?>
				</p>
				<p class="description">
					<?php echo esc_html__( 'A small line at the bottom of each card showing where the data comes from. Off by default.', 'roxyapi' ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Disclaimer', 'roxyapi' ); ?></h2>
				<p class="roxyapi-attribution-row">
					<?php echo wp_kses( $disclaimer_show_input, $kses_input ); ?>
				</p>
				<p class="description">
					<?php echo esc_html__( 'Append a disclaimer to every reading. Useful for jurisdictions that require an "entertainment only" line. Empty text falls back to the localised default.', 'roxyapi' ); ?>
				</p>
				<p class="roxyapi-attribution-row">
					<?php echo wp_kses( $disclaimer_text_input, $kses_textarea ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Visitor form copy', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Override the title and submit button shown above visitor forms. Leave blank to use the localised default.', 'roxyapi' ); ?>
				</p>
				<p>
					<label class="roxyapi-attribution-row">
						<strong><?php echo esc_html__( 'Form title', 'roxyapi' ); ?></strong>
					</label>
					<?php echo wp_kses( $form_title_input, $kses_input ); ?>
				</p>
				<p>
					<label class="roxyapi-attribution-row">
						<strong><?php echo esc_html__( 'Submit button text', 'roxyapi' ); ?></strong>
					</label>
					<?php echo wp_kses( $form_submit_input, $kses_input ); ?>
				</p>
			</section>

			<p>
				<button type="submit" name="submit" class="button button-primary">
					<?php echo esc_html__( 'Save display', 'roxyapi' ); ?>
				</button>
			</p>
		</form>
	</section>

<?php elseif ( $active_tab === 'reports' ) : ?>
	<section class="roxyapi-tab-panel">
		<form method="post" action="options.php" class="roxyapi-form">
			<?php settings_fields( $option_group ); ?>
			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Your brand', 'roxyapi' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'Every report your visitors receive carries your name, logo and footer.', 'roxyapi' ); ?>
					<?php echo esc_html__( 'Reports use the palette and font from the Branding tab.', 'roxyapi' ); ?>
				</p>
				<p>
					<label for="roxyapi_report_name"><strong><?php echo esc_html__( 'Brand name', 'roxyapi' ); ?></strong></label><br>
					<?php echo wp_kses( $report_name_input, $kses_input ); ?>
				</p>
				<div class="roxyapi-report-field">
					<strong><?php echo esc_html__( 'Logo', 'roxyapi' ); ?></strong>
					<?php echo wp_kses( $report_logo_input, $kses_input ); ?>
				</div>
				<p>
					<label for="roxyapi_report_footer"><strong><?php echo esc_html__( 'Footer', 'roxyapi' ); ?></strong></label><br>
					<?php echo wp_kses( $report_footer_input, $kses_input ); ?>
				</p>
			</section>

			<section class="roxyapi-section">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Paper and language', 'roxyapi' ); ?></h2>
				<p>
					<label for="roxyapi_report_page_size"><strong><?php echo esc_html__( 'Page size', 'roxyapi' ); ?></strong></label><br>
					<?php echo wp_kses( $report_page_size_input, $kses_select ); ?>
				</p>
				<p>
					<label for="roxyapi_report_language"><strong><?php echo esc_html__( 'Report language', 'roxyapi' ); ?></strong></label><br>
					<?php echo wp_kses( $report_language_input, $kses_select ); ?>
				</p>
			</section>

			<p>
				<button type="submit" name="submit" class="button button-primary">
					<?php echo esc_html__( 'Save reports', 'roxyapi' ); ?>
				</button>
			</p>
		</form>
	</section>

<?php elseif ( $active_tab === 'sell-readings' ) : ?>
	<section class="roxyapi-tab-panel">
		<div class="roxyapi-steps">
			<section class="roxyapi-step-card">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Take payment for a report', 'roxyapi' ); ?></h2>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<p><?php echo esc_html__( 'Add a product in your shop, open its RoxyAPI report tab and tick Sell a report. Once a buyer pays, they enter their birth details and download the report under your name.', 'roxyapi' ); ?></p>
					<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php echo esc_html__( 'Add a report product', 'roxyapi' ); ?></a></p>
				<?php else : ?>
					<p><?php echo esc_html__( 'Install WooCommerce, the free shop plugin, and sell a report like any product. Once a buyer pays, they enter their birth details and download the report under your name.', 'roxyapi' ); ?></p>
					<?php if ( current_user_can( 'install_plugins' ) ) : ?>
						<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ); ?>"><?php echo esc_html__( 'Install WooCommerce', 'roxyapi' ); ?></a></p>
					<?php endif; ?>
				<?php endif; ?>
			</section>
			<section class="roxyapi-step-card">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Give something free', 'roxyapi' ); ?></h2>
				<p><?php echo esc_html__( 'A daily horoscope or a one card tarot draw brings visitors back every day. Place it on your home page.', 'roxyapi' ); ?></p>
			</section>
			<section class="roxyapi-step-card">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Charge for deeper readings', 'roxyapi' ); ?></h2>
				<p><?php echo esc_html__( 'Birth charts, compatibility and yearly forecasts are worth paying for. Give each its own page.', 'roxyapi' ); ?></p>
			</section>
			<section class="roxyapi-step-card">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Ask for payment before the page opens', 'roxyapi' ); ?></h2>
				<p><?php echo esc_html__( 'Install a membership or shop plugin you trust and limit that page to paying members. The reading shows only to them.', 'roxyapi' ); ?></p>
			</section>
			<section class="roxyapi-step-card">
				<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Sell a branded report', 'roxyapi' ); ?></h2>
				<p><?php echo esc_html__( 'Your visitor fills in their details and downloads a finished PDF under your name. Add your brand on the Reports tab, then create the report page.', 'roxyapi' ); ?></p>
				<p>
					<a class="button button-secondary" href="<?php echo esc_url( add_query_arg( 'reading', 'roxy_report', $builder_url ) ); ?>"><?php echo esc_html__( 'Create a report page', 'roxyapi' ); ?></a>
					<a class="button button-link" href="<?php echo esc_url( \RoxyAPI\Admin\Onboarding::docs_url( 'tutorials/sell-astrology-reports' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Read the report guide', 'roxyapi' ); ?></a>
				</p>
			</section>
		</div>
		<p>
			<a class="button button-secondary" href="<?php echo esc_url( \RoxyAPI\Admin\Onboarding::docs_url( 'monetization' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Read the full guide', 'roxyapi' ); ?></a>
			<a class="button button-secondary" href="<?php echo esc_url( $docs_url . '#sell-readings-and-charts' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'See how it works on WordPress', 'roxyapi' ); ?></a>
		</p>
	</section>

<?php elseif ( $active_tab === 'privacy' ) : ?>
	<section class="roxyapi-tab-panel">
		<section class="roxyapi-section">
			<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Visitor privacy', 'roxyapi' ); ?></h2>
			<p class="description">
				<?php echo esc_html__( 'Visitor forms collect birth date, time, and location to compute readings. Visitors must confirm consent before each submission. Edit the consent text below; leave blank for the localised default.', 'roxyapi' ); ?>
			</p>
			<form method="post" action="options.php" class="roxyapi-form">
				<?php settings_fields( $option_group ); ?>
				<p>
					<label class="roxyapi-attribution-row">
						<strong><?php echo esc_html__( 'Consent label shown next to the form checkbox', 'roxyapi' ); ?></strong>
					</label>
				</p>
				<p class="roxyapi-consent-label-row">
					<?php echo wp_kses( $consent_label_input, $kses_textarea ); ?>
				</p>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to WordPress Privacy Policy editor */
						esc_html__( 'The plugin auto-injects suggested privacy text into the WordPress Privacy Policy editor. Review or accept it at %s.', 'roxyapi' ),
						'<a href="' . esc_url( $privacy_policy_url ) . '">' . esc_html__( 'Settings &rarr; Privacy', 'roxyapi' ) . '</a>'
					);
					?>
				</p>
				<p>
					<button type="submit" name="submit" class="button button-primary">
						<?php echo esc_html__( 'Save privacy', 'roxyapi' ); ?>
					</button>
				</p>
			</form>
		</section>
	</section>

<?php elseif ( $active_tab === 'advanced' ) : ?>
	<section class="roxyapi-tab-panel">
		<section class="roxyapi-section">
			<h2 class="roxyapi-section-title"><?php echo esc_html__( 'Cache', 'roxyapi' ); ?></h2>
			<p class="description">
				<?php echo esc_html__( 'How long RoxyAPI caches each reading on this site. Lower = fresher. Higher = saves API quota.', 'roxyapi' ); ?>
			</p>
			<form method="post" action="options.php" class="roxyapi-form">
				<?php settings_fields( $option_group ); ?>
				<p>
					<?php echo wp_kses( $cache_preset_input, $kses_select ); ?>
				</p>
				<p>
					<button type="submit" name="submit" class="button button-primary">
						<?php echo esc_html__( 'Save advanced', 'roxyapi' ); ?>
					</button>
				</p>
			</form>
		</section>
	</section>
<?php endif; ?>

<nav class="roxyapi-footer-links" aria-label="<?php echo esc_attr__( 'RoxyAPI resources', 'roxyapi' ); ?>">
	<a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Docs', 'roxyapi' ); ?></a>
	<a href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Support', 'roxyapi' ); ?></a>
	<a href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Open dashboard at roxyapi.com', 'roxyapi' ); ?></a>
</nav>
