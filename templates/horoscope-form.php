<?php
/**
 * Template: horoscope sign picker form.
 *
 * Variables in scope:
 *   string   $action    Form action identifier (hidden field value)
 *   string   $nonce     CSRF nonce
 *   string   $selected  Currently selected sign (empty on first render)
 *   string[] $signs     List of zodiac sign slugs
 *   string   $form_url  This page, which handles the post
 *   string   $field_id  DOM id of the sign picker, unique on the page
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
?>
<div class="roxyapi-form-wrap">
<form class="roxyapi-form roxyapi-form--horoscope" method="post" action="<?php echo esc_url( $form_url ); ?>">
	<input type="hidden" name="roxyapi_action" value="<?php echo esc_attr( $action ); ?>" />
	<input type="hidden" name="roxyapi_nonce" value="<?php echo esc_attr( $nonce ); ?>" />

	<div class="roxyapi-form-field">
		<label for="<?php echo esc_attr( $field_id ); ?>">
			<?php echo esc_html__( 'Your zodiac sign', 'roxyapi' ); ?>
		</label>
		<select id="<?php echo esc_attr( $field_id ); ?>" name="sign" required>
			<option value=""><?php echo esc_html__( 'Pick a sign', 'roxyapi' ); ?></option>
			<?php foreach ( $signs as $sign ) : ?>
				<option value="<?php echo esc_attr( $sign ); ?>" <?php selected( $sign, $selected ); ?>>
					<?php echo esc_html( ucfirst( $sign ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="roxyapi-form-actions">
		<button type="submit" class="roxyapi-form-submit">
			<?php echo esc_html__( 'Read my horoscope', 'roxyapi' ); ?>
		</button>
	</div>
</form>
</div>
