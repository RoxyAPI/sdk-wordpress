<?php
/**
 * Visitor-form POST dispatcher.
 *
 * Hooked at `init` priority 5 so it runs before shortcode rendering. When a
 * request carries `$_POST['roxyapi_form']`, the router resolves the matching
 * `\RoxyAPI\Generated\Forms\<Op>Form` class, validates the nonce, applies a
 * per-form rate limit, sanitises the body against the form spec, calls the
 * typed PHP client, stores the result in a short-lived transient, and
 * redirects back to the originating page (Post-Redirect-Get) with a
 * `?roxyapi_r=<token>` query var. The shortcode side reads that token on the
 * follow-up GET and renders the result above the form.
 *
 * The `roxyapi_r` query var is an opaque 32-char random token; the actual
 * transient key is derived server-side via SHA-256 over `form_id|token`, so
 * visitor-controlled input never reaches `get_transient()` / `delete_transient()`
 * as the key parameter.
 *
 * Form classes carry only metadata (`spec()`) and the API call (`call()`).
 * Sanitisation, validation, body building, transient storage, and PRG
 * redirection live here; generated forms declare only metadata and calls.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;

class FormRouter {

	/** Nonce action prefix; per-form-id namespace prevents cross-form leakage. */
	private const PREFIX = 'roxyapi_form_';

	/** Server-derived transient key prefix (constant). */
	private const TRANSIENT_PREFIX = 'roxyapi_r_';

	/** How long a submission's result, errors and typed details are kept for the page to show. */
	public const TTL = 5 * MINUTE_IN_SECONDS;

	/** A refusal the GET carries as a word in place of a stored key: a refused post writes nothing. */
	public const REFUSED_NONCE   = 'nonce';
	public const REFUSED_LIMIT   = 'limit';
	public const REFUSED_CONSENT = 'consent';
	public const REFUSED_SPENT   = 'spent';

	/**
	 * Outcomes already read in this request, by token, so a form placed twice
	 * on one page shows the same answer in both places.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $consumed = array();

	public static function register(): void {
		add_action( 'init', array( self::class, 'maybe_handle' ), 5 );
	}

	/**
	 * Inspect the current request and dispatch to the right form handler.
	 *
	 * @return void
	 */
	public static function maybe_handle(): void {
		if ( empty( $_POST['roxyapi_form'] ) ) {
			return;
		}
		// `sanitize_key()` would lowercase the camelCase operationId baked into
		// the form id; use a stricter regex-validated text sanitiser instead.
		$form_id = sanitize_text_field( wp_unslash( $_POST['roxyapi_form'] ) );
		if ( $form_id === '' || preg_match( '/^[A-Za-z][A-Za-z0-9]+$/', $form_id ) !== 1 ) {
			return;
		}
		$form_class = self::form_class( $form_id );
		if ( $form_class === null ) {
			return;
		}

		$nonce_action = self::PREFIX . $form_id;
		$nonce        = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			self::redirect( $form_id . '.' . self::REFUSED_NONCE );
			return;
		}

		if ( ! RateLimit::check( 'form_' . $form_id ) ) {
			self::redirect( $form_id . '.' . self::REFUSED_LIMIT );
			return;
		}

		// GDPR consent gate. Form-mode endpoints collect special-category
		// data (birth date / time / location); we never call the upstream
		// without explicit visitor consent. Browser-side `required` is a
		// belt-and-braces UX hint; this server check is the actual contract.
		if ( empty( $_POST['roxyapi_consent'] ) ) {
			self::redirect( $form_id . '.' . self::REFUSED_CONSENT );
			return;
		}

		$post = wp_unslash( $_POST );
		self::redirect( self::store( $form_id, self::submit( $form_class, is_array( $post ) ? $post : array() ) ) );
	}

	/**
	 * Run one submission through its form spec: sanitise, validate, call the API.
	 *
	 * Everything a visitor POST does after the nonce, rate limit and consent
	 * gate, so a maintainer check submits every form through the same path.
	 *
	 * @param class-string        $form_class Generated form class.
	 * @param array<string,mixed> $post       Posted values, already unslashed.
	 * @return array<string,mixed> The payload `store()` keeps: `validation_errors`, `wp_error` or `result`, plus `previous_input`.
	 */
	public static function submit( string $form_class, array $post ): array {
		$prepared = self::prepare( $form_class, $post );
		if ( ! isset( $prepared['body'] ) ) {
			return $prepared;
		}

		$result = $form_class::call( $prepared['body'] );
		if ( is_wp_error( $result ) ) {
			return array(
				'wp_error'       => self::error_payload( $result ),
				'previous_input' => $prepared['previous_input'],
			);
		}

		return array(
			'result'         => $result,
			'previous_input' => $prepared['previous_input'],
		);
	}

	/**
	 * Sanitise and validate one submission against its form spec, stopping short
	 * of the API call, so a caller that adds to the request body (a report adds
	 * the site branding) validates exactly as every visitor form does.
	 *
	 * @param class-string        $form_class Generated form class.
	 * @param array<string,mixed> $post       Posted values, already unslashed.
	 * @return array<string,mixed> `body` and `previous_input`, or `validation_errors` and `previous_input`.
	 */
	public static function prepare( string $form_class, array $post ): array {
		$spec      = $form_class::spec();
		$sanitized = self::sanitize_against_spec( $post, $spec );

		$validation_errors = self::validate( $sanitized, $spec );
		if ( ! empty( $validation_errors ) ) {
			return array(
				'validation_errors' => $validation_errors,
				'previous_input'    => $sanitized,
			);
		}
		return array(
			'body'           => self::build_body( $sanitized, $spec ),
			'previous_input' => $sanitized,
		);
	}

	/**
	 * The storable shape of a failed call, which the form renders above itself.
	 *
	 * @param WP_Error $error Failed API call.
	 * @return array{code: string|int, message: string, data: mixed}
	 */
	public static function error_payload( WP_Error $error ): array {
		return array(
			'code'    => $error->get_error_code(),
			'message' => $error->get_error_message(),
			'data'    => $error->get_error_data(),
		);
	}

	/**
	 * Read the result transient (if any) for a given form on the GET that
	 * follows a PRG redirect.
	 *
	 * **Single-use, and deliberately so.** The stored payload carries the birth
	 * details the visitor typed, so it is deleted the moment it has been
	 * delivered rather than kept for the whole TTL. That is why a refresh, a
	 * bookmark, or a shared link cannot re-render a reading.
	 *
	 * What it must NOT do is fail silently. A well-formed token that no longer
	 * resolves used to return `null`, indistinguishable from "no result was
	 * requested", so the page rendered an empty form with no explanation and a
	 * visitor who refreshed read that as the site having lost their chart.
	 * That case now returns `array( 'expired' => true )` so the renderer can say
	 * so. Callers must therefore check `expired` before treating the array as a
	 * result.
	 *
	 * @param string $form_id Form id (matches `spec()['operation_id']`).
	 * @return array<string,mixed>|null Result payload, `['expired' => true]`, or null when no result was requested.
	 */
	public static function consume_result( string $form_id ): ?array {
		// `$_GET['roxyapi_r']` is an opaque token (no DB semantics on its own);
		// the transient key is derived server-side via SHA-256 over
		// `form_id|token`, so visitor input never reaches the transient API as
		// the key parameter. Nonce verification on the GET would be a false
		// safety; the link is a self-pointing PRG redirect target.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opaque token; transient key is server-derived.
		if ( empty( $_GET['roxyapi_r'] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opaque token; transient key is server-derived.
		$value = sanitize_text_field( wp_unslash( $_GET['roxyapi_r'] ) );
		// The token names the form it was issued to, so every other form on the
		// page renders as a plain form rather than as an expired reading.
		if ( preg_match( '/^([A-Za-z][A-Za-z0-9]+)\.([A-Za-z0-9]{32}|[a-z]+)$/', $value, $match ) !== 1 || $match[1] !== $form_id ) {
			return null;
		}
		if ( strlen( $match[2] ) !== 32 ) {
			return self::refusal( $match[2] );
		}
		if ( ! isset( self::$consumed[ $value ] ) ) {
			$transient_key = self::transient_key( $form_id, $match[2] );
			$data          = get_transient( $transient_key );
			delete_transient( $transient_key );
			// Well formed but resolving to nothing: already delivered in an
			// earlier request, or expired. Distinct from "no result asked for".
			self::$consumed[ $value ] = is_array( $data ) ? $data : array( 'expired' => true );
		}
		return self::$consumed[ $value ];
	}

	/**
	 * The outcome a refusal word stands for, worded in the reader's language.
	 *
	 * @param string $code One of the `REFUSED_*` words.
	 * @return array<string,mixed>|null Null for a word that names no refusal.
	 */
	private static function refusal( string $code ): ?array {
		switch ( $code ) {
			case self::REFUSED_NONCE:
				return array( 'error' => __( 'Could not verify the form. Reload the page and try again.', 'roxyapi' ) );
			case self::REFUSED_LIMIT:
				return array( 'error' => __( 'Too many submissions. Please wait a minute and try again.', 'roxyapi' ) );
			case self::REFUSED_CONSENT:
				return array( 'validation_errors' => array( '_consent' => __( 'Please confirm consent before submitting.', 'roxyapi' ) ) );
			case self::REFUSED_SPENT:
				return array( 'error' => __( 'All reports for this purchase have been created.', 'roxyapi' ) );
		}
		return null;
	}

	/**
	 * Derive the transient key from a form id and an opaque token.
	 *
	 * SHA-256 keeps the resulting key 100% server-controlled even when the
	 * token came from `$_GET`, so the value passed to `get_transient()` /
	 * `set_transient()` / `delete_transient()` is never user input.
	 *
	 * @param string $form_id Form id (operationId).
	 * @param string $token   Opaque 32-char token.
	 * @return string Transient key.
	 */
	private static function transient_key( string $form_id, string $token ): string {
		return self::TRANSIENT_PREFIX . hash( 'sha256', $form_id . '|' . $token );
	}

	/**
	 * Resolve a form id like `calculateSynastry` to its generated class.
	 *
	 * @param string $form_id Form id.
	 * @return class-string|null
	 */
	public static function form_class( string $form_id ): ?string {
		// Form ids are operationIds (camelCase). Generator emits PascalCase
		// classes under \RoxyAPI\Generated\Forms\.
		$pascal = preg_replace_callback(
			'/(^|[^a-zA-Z0-9])([a-z])/',
			static fn( $m ) => strtoupper( $m[2] ),
			$form_id
		);
		$pascal = is_string( $pascal ) ? ucfirst( $pascal ) : ucfirst( $form_id );
		$class  = '\\RoxyAPI\\Generated\\Forms\\' . $pascal . 'Form';
		if ( class_exists( $class ) && method_exists( $class, 'spec' ) && method_exists( $class, 'call' ) ) {
			/**
			 * Narrow the type for static analysers; runtime guards above already
			 * proved the class exists and exposes the expected static methods.
			 *
			 * @var class-string $class
			 */
			return $class;
		}
		return null;
	}

	/**
	 * POST name of a field. A section name is a wire path whose dots separate
	 * levels, so `person1` posts `person1[date]` and one record of a repeating
	 * list, `members.0`, posts `members[0][date]`.
	 *
	 * @param string $section Section name, or empty for a flat field.
	 * @param string $field   Field name.
	 * @return string
	 */
	public static function posted_name( string $section, string $field ): string {
		if ( $section === '' ) {
			return $field;
		}
		$parts = explode( '.', $section . '.' . $field );
		return array_shift( $parts ) . '[' . implode( '][', $parts ) . ']';
	}

	/**
	 * The posted values of one section, read along its wire path.
	 *
	 * @param array<string,mixed> $post    Posted values.
	 * @param string              $section Section name.
	 * @return array<string,mixed>
	 */
	private static function posted_section( array $post, string $section ): array {
		$node = $post;
		foreach ( explode( '.', $section ) as $part ) {
			$node = is_array( $node ) && isset( $node[ $part ] ) ? $node[ $part ] : array();
		}
		return is_array( $node ) ? $node : array();
	}

	/**
	 * Write one section's values along its wire path, so records `members.0`
	 * and `members.1` become the list `members`. The same nesting a browser
	 * posts, so a maintainer check builds its submission with it too.
	 *
	 * @param array<string,mixed> $data    Request body or posted values, written in place.
	 * @param string              $section Section name.
	 * @param array<string,mixed> $values  The section's values.
	 * @return void
	 */
	public static function put_section( array &$data, string $section, array $values ): void {
		$node = &$data;
		foreach ( explode( '.', $section ) as $part ) {
			$node = &$node[ $part ];
		}
		$node = $values;
	}

	/**
	 * Sanitise a $_POST array against the form spec.
	 *
	 * @param array<string,mixed> $post Raw POST array (already unslashed).
	 * @param array<string,mixed> $spec Form spec from `<Form>::spec()`.
	 * @return array<string,mixed>
	 */
	private static function sanitize_against_spec( array $post, array $spec ): array {
		$out = array();
		foreach ( ( $spec['sections'] ?? array() ) as $section ) {
			$section_name         = (string) $section['name'];
			$section_post         = self::posted_section( $post, $section_name );
			$out[ $section_name ] = array();
			foreach ( ( $section['fields'] ?? array() ) as $field ) {
				$out[ $section_name ][ $field['name'] ] = self::sanitize_field( $section_post[ $field['name'] ] ?? '', $field );
			}
		}
		foreach ( ( $spec['flat_fields'] ?? array() ) as $field ) {
			$out[ $field['name'] ] = self::sanitize_field( $post[ $field['name'] ] ?? '', $field );
		}
		return $out;
	}

	/**
	 * The site timezone as an IANA name, for a reading whose empty timezone
	 * would otherwise roll over at 00:00 UTC. A site set to a manual offset
	 * has no IANA name, so the field stays empty.
	 *
	 * @return string
	 */
	private static function site_zone(): string {
		$zone = wp_timezone_string();
		return in_array( $zone, \DateTimeZone::listIdentifiers(), true ) ? $zone : '';
	}

	/**
	 * Sanitise one field by its declared type.
	 *
	 * @param mixed               $raw   Raw value from POST.
	 * @param array<string,mixed> $field Field spec.
	 * @return mixed Sanitised value (string, float, int, or '' on invalid input).
	 */
	private static function sanitize_field( $raw, array $field ) {
		$type = (string) ( $field['type'] ?? 'text' );
		if ( ! is_scalar( $raw ) ) {
			return '';
		}
		$raw = (string) $raw;
		switch ( $type ) {
			case 'date':
				$value = sanitize_text_field( $raw );
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) === 1 ? $value : '';
			case 'datetime':
				$value = sanitize_text_field( $raw );
				foreach ( array( 'Y-m-d\TH:i', 'Y-m-d\TH:i:s' ) as $format ) {
					$date = \DateTimeImmutable::createFromFormat( '!' . $format, $value );
					if ( $date && $date->format( $format ) === $value ) {
						return $value;
					}
				}
				return '';
			case 'time':
				$value = sanitize_text_field( $raw );
				return preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $value ) === 1 ? $value : '';
			case 'number':
				return is_numeric( $raw ) && self::within( (float) $raw, $field ) ? (float) $raw : '';
			case 'integer':
				return preg_match( '/^-?\d+$/', trim( $raw ) ) === 1 && self::within( (float) $raw, $field ) ? (int) $raw : '';
			case 'timezone':
				$value = sanitize_text_field( $raw );
				if ( in_array( $value, \DateTimeZone::listIdentifiers(), true ) ) {
					return $value;
				}
				return empty( $field['site_zone'] ) ? '' : self::site_zone();
			case 'enum':
				$value = sanitize_text_field( $raw );
				$enum  = isset( $field['enum'] ) && is_array( $field['enum'] ) ? $field['enum'] : array();
				return in_array( $value, $enum, true ) ? $value : '';
			case 'text':
			default:
				return sanitize_text_field( $raw );
		}
	}

	/**
	 * Whether a posted number sits inside the field's `min` and `max`.
	 *
	 * @param float               $value Posted value.
	 * @param array<string,mixed> $field Field spec.
	 */
	private static function within( float $value, array $field ): bool {
		return ! ( isset( $field['min'] ) && $value < (float) $field['min'] ) && ! ( isset( $field['max'] ) && $value > (float) $field['max'] );
	}

	/**
	 * Validate sanitised data against required-flags in the spec.
	 *
	 * @param array<string,mixed> $sanitized Sanitised input.
	 * @param array<string,mixed> $spec      Form spec.
	 * @return array<string, array<string,string>|string>
	 */
	private static function validate( array $sanitized, array $spec ): array {
		$errors = array();
		foreach ( ( $spec['sections'] ?? array() ) as $section ) {
			$section_name = (string) $section['name'];
			foreach ( ( $section['fields'] ?? array() ) as $field ) {
				if ( empty( $field['required'] ) ) {
					continue;
				}
				$value = $sanitized[ $section_name ][ $field['name'] ] ?? '';
				if ( $value === '' ) {
					$errors[ $section_name ][ $field['name'] ] = sprintf(
						/* translators: %s: field label */
						__( '%s is required.', 'roxyapi' ),
						(string) $field['label']
					);
				}
			}
		}
		foreach ( ( $spec['flat_fields'] ?? array() ) as $field ) {
			if ( empty( $field['required'] ) ) {
				continue;
			}
			$value = $sanitized[ $field['name'] ] ?? '';
			if ( $value === '' ) {
				$errors[ $field['name'] ] = sprintf(
					/* translators: %s: field label */
					__( '%s is required.', 'roxyapi' ),
					(string) $field['label']
				);
			}
		}
		return $errors;
	}

	/**
	 * Build the API request body from sanitised input. Drops empty values so
	 * the wire payload only carries fields the visitor actually filled.
	 *
	 * @param array<string,mixed> $sanitized Sanitised input keyed by section/field name.
	 * @param array<string,mixed> $spec      Form spec.
	 * @return array<string,mixed>
	 */
	private static function build_body( array $sanitized, array $spec ): array {
		$body = array();
		foreach ( ( $spec['sections'] ?? array() ) as $section ) {
			$section_name = (string) $section['name'];
			$section_data = array();
			foreach ( ( $section['fields'] ?? array() ) as $field ) {
				$value = $sanitized[ $section_name ][ $field['name'] ] ?? '';
				if ( $value === '' ) {
					continue;
				}
				$section_data[ $field['name'] ] = $value;
			}
			if ( ! empty( $section_data ) ) {
				self::put_section( $body, $section_name, $section_data );
			}
		}
		foreach ( ( $spec['flat_fields'] ?? array() ) as $field ) {
			$value = $sanitized[ $field['name'] ] ?? '';
			if ( $value === '' ) {
				continue;
			}
			$body[ $field['name'] ] = $value;
		}
		return $body;
	}

	/**
	 * Redirect (PRG) to the page the visitor came from with `?roxyapi_r=<token>`.
	 *
	 * @param string $token `<form id>.<key>` from `store()`, or `<form id>.<REFUSED_* word>`.
	 * @return void
	 */
	private static function redirect( string $token ): void {
		$target = self::return_url( $token );

		/**
		 * Filter the PRG redirect target. Returning a non-null value short-
		 * circuits `wp_safe_redirect()` so tests can capture the target
		 * without terminating the PHPUnit process via `exit`. Production
		 * always sees the default null and the redirect proceeds normally.
		 *
		 * @param string|null $skip  Return any string to skip the redirect.
		 * @param string      $token Opaque token emitted as `?roxyapi_r=`.
		 * @param string      $url   Computed redirect URL.
		 */
		$skip = apply_filters( 'roxyapi_form_router_skip_redirect', null, $token, $target );
		if ( $skip !== null ) {
			return;
		}

		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Store a submission outcome for its form and return the URL of the page the
	 * visitor submitted from, carrying `?roxyapi_r=<form id>.<key>`: the GET half
	 * of a Post-Redirect-Get, for a caller that answers the form post itself.
	 *
	 * @param string               $form_id Form id (used to namespace the transient key).
	 * @param array<string, mixed> $payload Result, error, or validation_errors map.
	 * @return string
	 */
	public static function result_url( string $form_id, array $payload ): string {
		return self::return_url( self::store( $form_id, $payload ) );
	}

	/**
	 * The same return URL for a refusal, which stores nothing.
	 *
	 * @param string $form_id Form id.
	 * @param string $code    One of the `REFUSED_*` words.
	 * @return string
	 */
	public static function refusal_url( string $form_id, string $code ): string {
		return self::return_url( $form_id . '.' . $code );
	}

	/**
	 * Store a payload under a fresh opaque key.
	 *
	 * @param string               $form_id Form id (used to namespace the transient key).
	 * @param array<string, mixed> $payload Result, error, or validation_errors map.
	 * @return string The `<form id>.<key>` token the GET carries.
	 */
	private static function store( string $form_id, array $payload ): string {
		$token = wp_generate_password( 32, false, false );
		set_transient( self::transient_key( $form_id, $token ), $payload, self::TTL );
		return $form_id . '.' . $token;
	}

	/**
	 * The page the visitor submitted from, carrying the result token.
	 *
	 * @param string $token `<form id>.<key>` token.
	 * @return string
	 */
	private static function return_url( string $token ): string {
		// wp_get_referer() returns false when the referer equals the current
		// request URI, which is exactly the same-page POST every visitor form
		// makes, so it would send every submission to the site home. Use the
		// raw referer (the form's own _wp_http_referer field, the page the
		// visitor submitted from) and validate it to a local URL.
		$referer = wp_get_raw_referer();
		$target  = is_string( $referer ) && $referer !== ''
			? wp_validate_redirect( $referer, home_url( '/' ) )
			: home_url( '/' );
		// Strip any prior result token so refreshes do not stack.
		return add_query_arg( 'roxyapi_r', $token, remove_query_arg( 'roxyapi_r', $target ) );
	}
}
