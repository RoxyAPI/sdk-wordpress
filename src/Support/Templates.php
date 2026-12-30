<?php
/**
 * Shared template rendering helpers.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Templates {

	/**
	 * Render a PHP template with the given variables. A theme overrides a
	 * front-end template with `roxyapi/{name}.php`, child theme first; wp-admin
	 * screens (`admin-*`) always render the plugin's own.
	 *
	 * Parameter is named $vars (not $data) to avoid shadowing any caller-supplied
	 * 'data' key during extract().
	 *
	 * @param string               $template Template name (without .php extension).
	 * @param array<string, mixed> $vars     Variables to extract into the template scope.
	 * @return string
	 */
	public static function render( string $template, array $vars ): string {
		$path = strpos( $template, 'admin-' ) === 0 ? '' : locate_template( 'roxyapi/' . $template . '.php' );
		if ( $path === '' ) {
			$path = dirname( __DIR__, 2 ) . '/templates/' . $template . '.php';
		}
		if ( ! file_exists( $path ) ) {
			return '';
		}
		ob_start();
		extract( $vars, EXTR_SKIP );
		include $path;
		return (string) ob_get_clean();
	}

	public static function error( string $message ): string {
		return '<div class="roxyapi-error">' . esc_html( $message ) . '</div>';
	}

	/**
	 * Render an API error with audience-aware detail.
	 *
	 * Visitors see the friendly category message attached to the WP_Error.
	 * Logged-in admins additionally see the raw upstream status and message
	 * in a small note under it. Visitors never
	 * see implementation details (HTTP codes, machine codes, upstream text).
	 *
	 * @param \WP_Error $error Error from the RoxyAPI client.
	 * @return string
	 */
	public static function api_error( \WP_Error $error ): string {
		$message = $error->get_error_message();

		// A reading nobody has configured yet is an authoring state, not a
		// fault. Say so to whoever can act on it and render nothing at all for
		// everyone else, so a half-built page never shows visitors a message
		// written for its owner.
		if ( $error->get_error_code() === 'roxyapi_not_configured' ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			return '<div class="roxyapi-error roxyapi-error-setup">' . esc_html( $message ) . '</div>';
		}

		$out = '<div class="roxyapi-error">' . esc_html( $message );

		if ( current_user_can( 'manage_options' ) ) {
			$data            = $error->get_error_data();
			$status          = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;
			$saas_code       = is_array( $data ) && isset( $data['saas_code'] ) ? (string) $data['saas_code'] : '';
			$saas_msg        = is_array( $data ) && isset( $data['saas_msg'] ) ? (string) $data['saas_msg'] : '';
			$saas_suggestion = is_array( $data ) && isset( $data['saas_suggestion'] ) ? (string) $data['saas_suggestion'] : '';
			$saas_hint       = is_array( $data ) && isset( $data['saas_hint'] ) ? (string) $data['saas_hint'] : '';
			$saas_doc_url    = is_array( $data ) && isset( $data['saas_doc_url'] ) ? (string) $data['saas_doc_url'] : '';

			$detail_parts = array();
			if ( $status > 0 ) {
				$detail_parts[] = 'HTTP ' . $status;
			}
			if ( $saas_code !== '' ) {
				$detail_parts[] = $saas_code;
			}
			if ( $saas_msg !== '' ) {
				$detail_parts[] = $saas_msg;
			}
			if ( ! empty( $detail_parts ) ) {
				$out .= ' <small class="roxyapi-error-admin">'
					. esc_html__( 'Admin only:', 'roxyapi' )
					. ' '
					. esc_html( implode( ' / ', $detail_parts ) )
					. ( $saas_doc_url !== '' ? ' <a href="' . esc_url( $saas_doc_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'What this means', 'roxyapi' ) . '</a>' : '' )
					. '</small>';
			}
			// SaaS 404s carry a fuzzy-match `suggestion` (correct method + path)
			// and `hint` (endpoint summary). Surface them on a second admin-only
			// line so debugging is one screen scroll away. Visitors never see
			// either field.
			if ( $saas_suggestion !== '' ) {
				$suggestion_text = sprintf(
					/* translators: 1: suggested HTTP method + path, 2: optional endpoint hint */
					esc_html__( 'Did you mean: %1$s%2$s', 'roxyapi' ),
					esc_html( $saas_suggestion ),
					$saas_hint !== '' ? esc_html( ' (' . $saas_hint . ')' ) : ''
				);
				$out .= ' <small class="roxyapi-error-admin">' . $suggestion_text . '</small>';
			}
		}

		return $out . '</div>';
	}
}
