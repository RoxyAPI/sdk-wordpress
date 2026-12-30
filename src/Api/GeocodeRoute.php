<?php
/**
 * Public REST proxy for the RoxyAPI city-search endpoint.
 *
 * Visitor-facing autocomplete needs lat / lon / IANA-timezone for a typed
 * city name without exposing the API key to the browser. This route accepts
 * `?q=<city>`, calls `Client::searchCities` server-side with a 24-hour
 * response cache, and returns a slim JSON list of `{label, lat, lon, tz}`
 * objects scoped to what the form needs.
 *
 * Public route (`permission_callback => __return_true`) because the use case
 * is logged-out visitors typing into a shortcode form. Abuse is bounded by
 * `RateLimit::check('geocode')` (per-IP transient bucket) and the response
 * cache absorbs repeat queries.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Plugin;
use RoxyAPI\Generated\Client as GeneratedClient;
use RoxyAPI\Support\RateLimit;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

class GeocodeRoute {

	public const ROUTE = '/geocode';

	/** Shortest query, in characters, either search route answers; the combobox waits for as many. */
	public const MIN_LENGTH = 2;

	/** Longest query, in characters, the API accepts. */
	public const MAX_LENGTH = 100;

	/** Default page size for the upstream call. Stripped to top N for the UI. */
	private const UPSTREAM_LIMIT = 8;

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_route' ) );
	}

	public static function register_route(): void {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			self::ROUTE,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'handle' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'q' => self::query_arg(),
					),
				),
			)
		);
	}

	/**
	 * The `q` argument both search routes take. Its length is checked by
	 * `length_refusal()`, not the schema: core skips schema validation for an
	 * argument with its own `sanitize_callback`.
	 *
	 * @return array<string, mixed>
	 */
	public static function query_arg(): array {
		return array(
			'type'              => 'string',
			'required'          => true,
			'sanitize_callback' => 'sanitize_text_field',
		);
	}

	/**
	 * The refusal for a query too short or too long, counted in characters so
	 * a Devanagari or Cyrillic query counts the same as Latin; null when it fits.
	 *
	 * @param string $q     Trimmed query.
	 * @param string $key   Envelope list key, `cities` or `results`.
	 * @param string $scope Error code scope, `geocode` or `search`.
	 */
	public static function length_refusal( string $q, string $key, string $scope ): ?WP_REST_Response {
		$length = mb_strlen( $q, 'UTF-8' );
		if ( $length < self::MIN_LENGTH ) {
			return self::refusal( $key, 'roxyapi_' . $scope . '_q_short', 400, __( 'Query is too short.', 'roxyapi' ) );
		}
		if ( $length > self::MAX_LENGTH ) {
			return self::refusal( $key, 'roxyapi_' . $scope . '_q_long', 400, __( 'Query is too long.', 'roxyapi' ) );
		}
		return null;
	}

	/**
	 * The URL the city search queries.
	 */
	public static function url(): string {
		return rest_url( Plugin::REST_NAMESPACE . self::ROUTE );
	}

	/**
	 * Handle a geocode request. Always returns a `WP_REST_Response`; failures
	 * surface as a sparse error envelope rather than an exception, and the
	 * message is already translated so the combobox can show it verbatim
	 * instead of collapsing to an empty dropdown.
	 *
	 * @param WP_REST_Request $request Incoming REST request carrying the `q` query.
	 * @return WP_REST_Response
	 */
	public static function handle( WP_REST_Request $request ): WP_REST_Response {
		$q       = trim( (string) $request->get_param( 'q' ) );
		$refusal = self::length_refusal( $q, 'cities', 'geocode' );
		if ( $refusal !== null ) {
			return $refusal;
		}

		if ( ! RateLimit::check( 'geocode' ) ) {
			return self::refusal( 'cities', 'roxyapi_geocode_rate_limit', 429, __( 'Too many city lookups. Try again shortly.', 'roxyapi' ) );
		}

		// The generated client caches it, for as long as `ttl-map.json` says;
		// folding case keeps Mumbai and mumbai one entry and one call.
		$result = GeneratedClient::searchCities( mb_strtolower( $q, 'UTF-8' ), self::UPSTREAM_LIMIT );

		if ( is_wp_error( $result ) ) {
			return self::refusal( 'cities', 'roxyapi_geocode_upstream', 502, __( 'Search is temporarily unavailable.', 'roxyapi' ) );
		}

		return new WP_REST_Response(
			array(
				'cities' => self::shape_cities( is_array( $result ) ? $result : array() ),
			),
			200
		);
	}

	/**
	 * Trim the upstream response to the four fields the autocomplete needs.
	 *
	 * @param array<string, mixed> $upstream Decoded RoxyAPI response.
	 * @return array<int, array{label: string, lat: float, lon: float, tz: string}>
	 */
	private static function shape_cities( array $upstream ): array {
		$cities = isset( $upstream['cities'] ) && is_array( $upstream['cities'] ) ? $upstream['cities'] : array();
		$out    = array();
		foreach ( $cities as $city ) {
			if ( ! is_array( $city ) ) {
				continue;
			}
			$lat = isset( $city['latitude'] ) && is_numeric( $city['latitude'] ) ? (float) $city['latitude'] : null;
			$lon = isset( $city['longitude'] ) && is_numeric( $city['longitude'] ) ? (float) $city['longitude'] : null;
			$tz  = isset( $city['timezone'] ) ? (string) $city['timezone'] : '';
			if ( $lat === null || $lon === null || $tz === '' ) {
				continue;
			}
			$parts = array_filter(
				array(
					(string) ( $city['city'] ?? '' ),
					(string) ( $city['province'] ?? '' ),
					(string) ( $city['country'] ?? '' ),
				),
				static fn( $part ) => $part !== ''
			);
			$out[] = array(
				'label' => implode( ', ', $parts ),
				'lat'   => $lat,
				'lon'   => $lon,
				'tz'    => $tz,
			);
		}
		return $out;
	}

	/**
	 * A refusal both public search routes share: an empty list under the key the
	 * route answers with, and a translated message the combobox shows verbatim.
	 *
	 * @param string $results Response key of the result list.
	 * @param string $code    Machine code.
	 * @param int    $status  HTTP status.
	 * @param string $message Translated message for the visitor.
	 * @return WP_REST_Response
	 */
	public static function refusal( string $results, string $code, int $status, string $message ): WP_REST_Response {
		$response = new WP_REST_Response(
			array(
				$results => array(),
				'error'  => array(
					'code'    => $code,
					'message' => $message,
				),
			),
			$status
		);
		// Soft cache hint so a CDN doesn't pin a 429 forever.
		$response->header( 'Cache-Control', 'private, max-age=0' );
		return $response;
	}
}
