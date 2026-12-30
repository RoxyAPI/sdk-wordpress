<?php
/**
 * Runtime HTTP client for RoxyAPI.
 *
 * Wraps wp_remote_request with the X-API-Key header, custom User Agent,
 * and standard error handling. The auto-generated Client in src/Generated/
 * delegates here. Hero shortcodes also delegate here via the generated client.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Support\ApiKey;
use WP_Error;

class Client {

	private const BASE_URL = 'https://roxyapi.com/api/v2';
	private const TIMEOUT  = 10;

	/** Every API error body links its code under this page (`doc_url`). */
	private const ERROR_DOCS = 'https://roxyapi.com/docs/errors#';

	/**
	 * Send a GET request to the RoxyAPI.
	 *
	 * @param string                $endpoint API path segment.
	 * @param array<string, string> $query    Query parameters.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function get( string $endpoint, array $query = array() ) {
		return self::request( 'GET', $endpoint, $query );
	}

	/**
	 * Send a POST request to the RoxyAPI.
	 *
	 * @remarks A POST operation can still declare QUERY parameters, and many do: the response language on most of them, plus `focus`, `include`, `orb` and `strictOrbs`. They are a separate argument because they belong on the URL. Sent in the JSON body they are ignored, and the API answers 200 as though they had never been passed.
	 *
	 * @param string               $endpoint API path segment.
	 * @param array<string, mixed> $body     Request body.
	 * @param array<string, mixed> $query    Query parameters for the URL.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function post( string $endpoint, array $body = array(), array $query = array() ) {
		return self::request( 'POST', $endpoint, $body, $query );
	}

	/**
	 * Execute an HTTP request against the RoxyAPI.
	 *
	 * @param string               $method   HTTP method.
	 * @param string               $endpoint API path segment.
	 * @param array<string, mixed> $payload  Query params for GET, body for POST.
	 * @param array<string, mixed> $query    Query params for a non-GET request. Unused on GET, where the payload already is the query.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function request( string $method, string $endpoint, array $payload, array $query = array() ) {
		$key = ApiKey::get();

		/**
		 * `lang` is a query parameter on every operation that accepts one, POST included, so it
		 * rides the URL even when the rest of the payload is a JSON body. Placed in a POST body
		 * instead it has no effect and the response returns in the default language with a 200,
		 * so do not fold this back into the payload. A caller that puts it in the body is
		 * corrected here rather than silently ignored.
		 */
		if ( $method !== 'GET' && isset( $payload['lang'] ) ) {
			if ( ! isset( $query['lang'] ) || (string) $query['lang'] === '' ) {
				$query['lang'] = $payload['lang'];
			}
			unset( $payload['lang'] );
		}

		// Inject the site-owner's preferred display language when the caller
		// hasn't already set one. Empty setting means "match the WP locale",
		// which we resolve here once. It goes wherever the language travels for
		// this method: the query string on POST, the payload itself on GET.
		if ( $method === 'GET' ) {
			$payload = self::maybe_inject_language( $payload );
		} else {
			$query = self::maybe_inject_language( $query );
		}

		// Only send the key header when one is actually set: an empty header
		// value is not the same as no header at all.
		$headers = array(
			'X-SDK-Client' => 'roxy-sdk-wordpress/' . ROXYAPI_VERSION,
			'X-Site-URL'   => home_url( '/' ),
			'Accept'       => 'application/json',
			'User-Agent'   => 'roxy-sdk-wordpress/' . ROXYAPI_VERSION . ' (+' . home_url( '/' ) . ')',
		);
		if ( $key !== '' ) {
			$headers['X-API-Key'] = $key;
		}

		$url  = self::BASE_URL . '/' . ltrim( $endpoint, '/' );
		$args = array(
			'method'      => $method,
			'timeout'     => self::TIMEOUT,
			'redirection' => 2,
			'headers'     => $headers,
		);

		$query = array_filter(
			$query,
			static function ( $value ) {
				return $value !== '' && $value !== null;
			}
		);
		if ( $query ) {
			$url = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $query ) ), $url );
		}

		if ( $method === 'GET' && $payload ) {
			$url = add_query_arg( array_map( 'rawurlencode', $payload ), $url );
		} elseif ( $method === 'POST' ) {
			// Empty PHP arrays encode as JSON `[]`, but a POST body is an
			// object. Cast so the readings that legitimately take no input
			// (today's card, today's hexagram) send `{}` rather than `[]`.
			$encoded = wp_json_encode( empty( $payload ) ? (object) array() : $payload );
			if ( $encoded === false ) {
				return new WP_Error( 'roxyapi_json_encode', __( 'Could not encode request body as JSON.', 'roxyapi' ) );
			}
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = $encoded;
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $code !== 200 ) {
			return self::error_from_response( $code, $body );
		}

		$decoded = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error( 'roxyapi_json', __( 'Invalid JSON from RoxyAPI', 'roxyapi' ) );
		}
		return $decoded;
	}

	/**
	 * Whether a request body supplies every input the reading needs.
	 *
	 * @remarks Called by the generated client before a POST. The key list comes from the spec, so a reading that takes no input at all is never guarded and a reading that gains a required field is guarded automatically on the next generate.
	 *
	 * @param array<string, mixed> $body Request body assembled from block or shortcode attributes.
	 * @param string[]             $keys Input names the reading cannot run without.
	 * @return bool
	 */
	public static function body_has_all( array $body, array $keys ): bool {
		foreach ( $keys as $key ) {
			if ( ! isset( $body[ $key ] ) || $body[ $key ] === '' || $body[ $key ] === array() ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a request body completes at least one input set of an either-or reading.
	 *
	 * @param array<string, mixed> $body Request body assembled from block or shortcode attributes.
	 * @param string[][]           $sets Input sets the API accepts, any one of them complete.
	 * @return bool
	 */
	public static function body_has_any( array $body, array $sets ): bool {
		foreach ( $sets as $keys ) {
			if ( self::body_has_all( $body, $keys ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The "this reading has not been set up yet" result.
	 *
	 * @remarks An authoring state rather than a fault, so no request is sent and nothing is cached: the moment an attribute is filled in, the next render calls through. {@link \RoxyAPI\Support\Templates::api_error} shows the message only to users who can edit posts.
	 *
	 * @return WP_Error
	 */
	public static function not_configured(): WP_Error {
		return new WP_Error(
			'roxyapi_not_configured',
			__( 'This reading has not been set up yet. Fill in its settings to choose what it should show.', 'roxyapi' )
		);
	}

	/**
	 * Inject the effective display language into a payload when the caller hasn't supplied one.
	 *
	 * @remarks An explicit `lang` (e.g. a shortcode attribute) always wins. Otherwise the site-wide setting resolves via {@link \RoxyAPI\Support\Language::resolve}, the same resolver the cache key uses so a cached reading can never be in a different language than the request that would have produced it.
	 *
	 * @param array<string, mixed> $payload Outgoing query (GET) or body (POST) payload.
	 * @return array<string, mixed>
	 */
	private static function maybe_inject_language( array $payload ): array {
		if ( isset( $payload['lang'] ) && (string) $payload['lang'] !== '' ) {
			return $payload;
		}
		$lang = \RoxyAPI\Support\Language::resolve();
		if ( $lang !== '' ) {
			$payload['lang'] = $lang;
		}
		return $payload;
	}

	/**
	 * Translate a non-200 RoxyAPI response into a categorized WP_Error.
	 *
	 * The error data carries the HTTP status, the SaaS-side machine code (when
	 * present), and the raw upstream message so admins can debug from the
	 * `data` property while visitors only see the friendly `get_error_message()`
	 * text. Public-facing renderers must NOT echo `data` fields.
	 *
	 * @param int    $status HTTP status code from RoxyAPI.
	 * @param string $body   Raw response body. May be JSON `{error, code}`.
	 * @return WP_Error
	 */
	private static function error_from_response( int $status, string $body ): WP_Error {
		$decoded         = json_decode( $body, true );
		$saas_code       = '';
		$saas_msg        = '';
		$saas_suggestion = '';
		$saas_hint       = '';
		$saas_doc_url    = '';
		if ( is_array( $decoded ) ) {
			$saas_code = isset( $decoded['code'] ) ? (string) $decoded['code'] : '';
			$saas_msg  = isset( $decoded['error'] ) ? (string) $decoded['error'] : '';
			// 404 responses from the SaaS carry a fuzzy-match `suggestion`
			// (the correct method + path the caller probably meant) and a
			// `hint` (one-line endpoint summary). Captured here so the
			// admin-only diagnostic line in `Templates::api_error` can surface
			// "Did you mean ..." instead of just the bare 404 message.
			$saas_suggestion = isset( $decoded['suggestion'] ) ? (string) $decoded['suggestion'] : '';
			$saas_hint       = isset( $decoded['hint'] ) ? (string) $decoded['hint'] : '';
			// The public page for this exact code. Only the docs prefix is kept, since it lands in an admin href.
			$doc_url      = isset( $decoded['doc_url'] ) ? (string) $decoded['doc_url'] : '';
			$saas_doc_url = 0 === strpos( $doc_url, self::ERROR_DOCS ) ? $doc_url : '';
		}

		// Map status to a categorized error code that hero shortcodes and the
		// generic renderer can pattern-match on for friendly visitor messages.
		if ( $status === 401 || $status === 403 ) {
			$code    = 'roxyapi_auth';
			$message = __( 'This reading is temporarily unavailable. The site administrator needs to verify the connection.', 'roxyapi' );
		} elseif ( $status === 429 && $saas_code === 'free_tier_exhausted' ) {
			// Visitor copy stays vague (matches the regular quota path) so the
			// reader does not learn which 429 hit them. Admin diagnostics keep
			// the SaaS-side `saas_code` in $data. The transient is the signal
			// the admin notice reads to surface "add a paid key" guidance.
			$code    = 'roxyapi_free_tier_exhausted';
			$message = __( 'This reading is temporarily unavailable. Please check back later.', 'roxyapi' );
			set_transient( 'roxyapi_free_tier_exhausted_seen', current_time( 'mysql' ), DAY_IN_SECONDS );
		} elseif ( $status === 429 ) {
			$code    = 'roxyapi_quota';
			$message = __( 'Daily readings are temporarily unavailable. Please check back later.', 'roxyapi' );
		} elseif ( $status >= 500 ) {
			$code    = 'roxyapi_upstream';
			$message = __( 'The reading service is temporarily unavailable. Please try again in a few minutes.', 'roxyapi' );
		} else {
			$code    = 'roxyapi_http_' . $status;
			$message = __( 'This reading could not be loaded right now. Please try again.', 'roxyapi' );
		}

		return new WP_Error(
			$code,
			$message,
			array(
				'status'          => $status,
				'saas_code'       => $saas_code,
				'saas_msg'        => $saas_msg,
				'saas_suggestion' => $saas_suggestion,
				'saas_hint'       => $saas_hint,
				'saas_doc_url'    => $saas_doc_url,
			)
		);
	}
}
