<?php
/**
 * Renders a visitor-facing HTML form from a `<Form>::spec()` data structure.
 *
 * Each generated form class lives at `\RoxyAPI\Generated\Forms\<Op>Form` and
 * carries a `spec()` array with sections, fields, and submit copy. The
 * renderer walks the spec, emits a `<form method="post">` with a nonce, the
 * `roxyapi_form` dispatch hidden input, and a control per field whose type
 * comes from the vendored UI model. Submission is handled by FormRouter.
 *
 * If the request follows a PRG redirect carrying `?roxyapi_r=<form id>.<key>`, the
 * stored result (success, validation errors, or upstream WP_Error) renders
 * above the form. Submitted values flow back into the form so the visitor
 * does not retype on a validation miss.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use RoxyAPI\Api\SearchRoute;
use WP_Error;

class FormRenderer {

	/**
	 * Object cache group counting placements in this request; never persisted.
	 */
	private const PLACEMENTS = 'roxyapi_placements';

	/**
	 * Render the form for the given Form class.
	 *
	 * @param class-string         $form_class Fully qualified Form class name.
	 * @param array<string, mixed> $atts       The placement's resolved shortcode attributes.
	 *                                         Carried so the reserved display attributes
	 *                                         survive the PRG round trip and a submitted
	 *                                         reading matches what the same placement
	 *                                         renders statically.
	 * @param string               $rest_url   A REST route that answers the post instead of
	 *                                         the page; it carries the REST nonce, which core
	 *                                         checks before the route sees the request.
	 * @return string HTML.
	 */
	public static function render( string $form_class, array $atts = array(), string $rest_url = '' ): string {
		if ( ! class_exists( $form_class ) || ! method_exists( $form_class, 'spec' ) ) {
			return '';
		}
		wp_enqueue_style( 'roxyapi-frontend' );

		$spec    = $form_class::spec();
		$form_id = (string) ( $spec['operation_id'] ?? '' );
		if ( $form_id === '' ) {
			return '';
		}

		$stored        = FormRouter::consume_result( $form_id );
		$result_html   = '';
		$errors_by_key = array();
		$prev          = array();

		if ( is_array( $stored ) ) {
			$prev = isset( $stored['previous_input'] ) && is_array( $stored['previous_input'] ) ? $stored['previous_input'] : array();
			if ( ! empty( $stored['expired'] ) ) {
				// A reading is delivered once, so a refresh, a bookmark or a
				// shared link arrives here. Say so: rendering a bare form
				// instead reads as the site having lost the reading that was
				// on screen a moment ago.
				$result_html = '<div class="roxyapi-notice roxyapi-expired">'
					. esc_html__( 'That reading has already been shown. Enter the details below to run it again.', 'roxyapi' )
					. '</div>';
			} elseif ( isset( $stored['error'] ) ) {
				$result_html = '<div class="roxyapi-error">' . esc_html( (string) $stored['error'] ) . '</div>';
			} elseif ( isset( $stored['wp_error'] ) && is_array( $stored['wp_error'] ) ) {
				$err         = new WP_Error(
					(string) ( $stored['wp_error']['code'] ?? 'roxyapi_error' ),
					(string) ( $stored['wp_error']['message'] ?? '' ),
					$stored['wp_error']['data'] ?? null
				);
				$result_html = Templates::api_error( $err );
			} elseif ( isset( $stored['result'] ) && is_array( $stored['result'] ) ) {
				// Render the result through the same component path as the
				// static reading so a submitted form matches a block or
				// shortcode. render_operation_id is the spec operationId for
				// heroes whose form id differs from it. The placement's
				// attributes go with it: for years this call passed none, so
				// `[roxy_natal_chart hide_readings="1"]` was honoured when the
				// site owner supplied birth details and silently ignored when
				// visitors supplied their own.
				$render_op   = (string) ( $spec['render_operation_id'] ?? $form_id );
				$result_html = ComponentRenderer::render_atts( $render_op, $stored['result'], $atts );
			}
			if ( isset( $stored['validation_errors'] ) && is_array( $stored['validation_errors'] ) ) {
				$errors_by_key = $stored['validation_errors'];
			}
		}

		$out  = '<div class="roxyapi-form-wrap">';
		$out .= $result_html;

		$action      = $rest_url !== '' ? $rest_url : self::current_url();
		$placement   = self::placement( $form_id );
		$form_dom_id = self::form_dom_id( $placement );
		$out        .= '<form class="roxyapi-form" id="' . esc_attr( $form_dom_id ) . '" method="post" action="' . esc_url( $action ) . '" novalidate>';
		// The page post names its form for FormRouter; a REST route already
		// knows its form from its own path. The nonce input is written here
		// because wp_nonce_field() gives it id="_wpnonce", which every other
		// form on the page repeats.
		$out .= ( $rest_url !== '' ? '' : '<input type="hidden" name="roxyapi_form" value="' . esc_attr( $form_id ) . '">' )
			. '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( $rest_url !== '' ? 'wp_rest' : 'roxyapi_form_' . $form_id ) ) . '">'
			. wp_referer_field( false );

		// Site-owner override of form title takes priority over the spec
		// default. Empty setting means use the operation's spec title.
		$opts           = \RoxyAPI\Admin\SettingsSchema::get_option();
		$override_title = (string) ( $opts['form_title'] ?? '' );
		$title          = $override_title !== '' ? $override_title : (string) ( $spec['title'] ?? '' );
		if ( $title !== '' ) {
			$out .= '<h3 class="roxyapi-form-title">' . esc_html( $title ) . '</h3>';
		}
		$lede = (string) ( $spec['lede'] ?? '' );
		if ( $lede !== '' ) {
			$out .= '<p class="roxyapi-form-lede">' . esc_html( $lede ) . '</p>';
		}

		// One city search per location group, drawn where its anchor field sits;
		// the group's coordinates and timezone are the hidden fields it fills.
		$city_searches = array();
		foreach ( $spec['locations'] ?? array() as $location ) {
			$city_searches[ $location['anchor'] ] = array(
				'scope'  => empty( $location['section'] )
					? $form_dom_id
					: 'roxyapi-section-' . sanitize_html_class( $placement . '-' . $location['section'] ),
				'fields' => $location['fields'],
				'id'     => (string) ( $location['id'] ?? '' ),
			);
		}
		foreach ( ( $spec['sections'] ?? array() ) as $section ) {
			$section_name = (string) $section['name'];
			$section_prev = isset( $prev[ $section_name ] ) && is_array( $prev[ $section_name ] ) ? $prev[ $section_name ] : array();
			$section_errs = isset( $errors_by_key[ $section_name ] ) && is_array( $errors_by_key[ $section_name ] ) ? $errors_by_key[ $section_name ] : array();
			$section_id   = 'roxyapi-section-' . sanitize_html_class( $placement . '-' . $section_name );
			$fold         = ! empty( $section['fold'] );
			$out         .= self::open_group(
				$section_id,
				(string) $section['label'],
				$fold,
				(bool) ( array_filter( $section_prev, static fn( $v ) => is_scalar( $v ) && (string) $v !== '' ) || $section_errs )
			);
			$out         .= self::render_fields( $form_id, $placement, $section['fields'] ?? array(), $section_name, $section_id, $section_prev, $section_errs, $city_searches, $fold );
			$out         .= $fold ? '</details>' : '</fieldset>';
		}
		$out .= self::render_fields( $form_id, $placement, $spec['flat_fields'] ?? array(), '', $form_dom_id, $prev, $errors_by_key, $city_searches );
		if ( $city_searches ) {
			wp_enqueue_script( 'roxyapi-geocode' );
		}

		// Consent checkbox is mandatory on visitor form mode because the
		// body fields collect special-category personal data under GDPR
		// Art. 9 (birth date + time + location are quasi-identifiers).
		// Configurable label via the `consent_label` setting; falls back
		// to a localised default. Required by browser AND server-side
		// (FormRouter rejects on missing consent).
		$out .= self::render_consent_field( $errors_by_key, $form_dom_id );

		$override_submit = (string) ( $opts['form_submit_label'] ?? '' );
		$submit          = $override_submit !== ''
			? $override_submit
			: (string) ( $spec['submit_label'] ?? __( 'Submit', 'roxyapi' ) );
		$out            .= '<p class="roxyapi-form-actions">';
		$out            .= '<button type="submit" class="roxyapi-form-submit">' . esc_html( $submit ) . '</button>';
		$out            .= '</p>';
		$out            .= '</form>';
		$out            .= '</div>';
		return $out;
	}

	/**
	 * Render controls in model order, folding only fields marked by the model.
	 * Values and validation errors open their containing fold without JavaScript.
	 * A field of a location group is never typed: the group's city search
	 * fills it, so it renders as the hidden field the search writes, under the
	 * same posted name, and a missing city shows on the search itself.
	 *
	 * @param string                              $form_id       Form id.
	 * @param string                              $placement     Form id of this placement on the page (see placement()).
	 * @param array<int, array<string, mixed>>    $fields        Field specs.
	 * @param string                              $section       Posted section name, or empty for flat fields.
	 * @param string                              $group_id      DOM id of the containing group.
	 * @param array<string, mixed>                $previous      Submitted values.
	 * @param array<string, mixed>                $errors        Validation errors.
	 * @param array<string, array<string, mixed>> $city_searches Location groups (scope, fields, id) keyed by exact posted anchor name.
	 * @param bool                                $group_folded  Whether the containing section already folds.
	 * @return string
	 */
	private static function render_fields( string $form_id, string $placement, array $fields, string $section, string $group_id, array $previous, array $errors, array $city_searches, bool $group_folded = false ): string {
		$located = array();
		foreach ( $city_searches as $search ) {
			$located += array_flip( array_values( $search['fields'] ) );
		}
		$missing  = array();
		$required = array();
		foreach ( $fields as $field ) {
			$name = FormRouter::posted_name( $section, (string) $field['name'] );
			if ( ! isset( $located[ $name ] ) ) {
				continue;
			}
			if ( is_string( $errors[ (string) $field['name'] ] ?? null ) ) {
				$missing[ $name ] = true;
			}
			if ( ! empty( $field['required'] ) ) {
				$required[ $name ] = true;
			}
		}

		$shown_html  = '';
		$folded_html = '';
		$folded_open = false;
		foreach ( $fields as $field ) {
			// A located field starts empty even after a post: the city search
			// text is not posted, so a restored place would go out again under
			// an empty search. The visitor picks the city again.
			$key    = (string) $field['name'];
			$name   = FormRouter::posted_name( $section, $key );
			$value  = isset( $located[ $name ] ) ? '' : ( $previous[ $key ] ?? '' );
			$error  = is_string( $errors[ $key ] ?? null ) ? $errors[ $key ] : '';
			$search = $city_searches[ $name ] ?? null;
			$group  = $search !== null ? array_flip( array_values( $search['fields'] ) ) : array();
			$html   = ( $search !== null ? self::render_city_search( $search['scope'], $search['fields'], $search['id'], (bool) array_intersect_key( $required, $group ), (bool) array_intersect_key( $missing, $group ) ) : '' )
				. ( isset( $located[ $name ] )
					? '<input type="hidden" name="' . esc_attr( $name ) . '" value="">'
					: self::render_field( $name, $field, $value, $error, $form_id, $placement ) );
			if ( $group_folded || empty( $field['fold'] ) ) {
				$shown_html .= $html;
				continue;
			}
			$folded_html .= $html;
			$folded_open  = $folded_open || ( is_scalar( $value ) && (string) $value !== '' ) || $error !== '';
		}
		if ( $folded_html !== '' ) {
			$shown_html .= self::open_group( $group_id . '-advanced', __( 'Advanced', 'roxyapi' ), true, $folded_open )
				. $folded_html . '</details>';
		}
		return $shown_html;
	}

	/**
	 * Render a single labelled control.
	 *
	 * @param string              $name    HTML name attribute (may include brackets, e.g. `person1[birthDate]`).
	 * @param array<string,mixed> $field   Field spec.
	 * @param mixed               $value   Previously-submitted value to restore.
	 * @param string              $error   Validation error message, if any.
	 * @param string              $form_id   Form id, which a search box names to the route that answers it.
	 * @param string              $placement Form id of this placement on the page (see placement()).
	 * @return string
	 */
	private static function render_field( string $name, array $field, $value, string $error, string $form_id, string $placement ): string {
		$type     = (string) ( $field['type'] ?? 'text' );
		$label    = (string) ( $field['label'] ?? $field['name'] );
		$required = ! empty( $field['required'] );
		$id       = 'roxyapi-field-' . sanitize_html_class( $placement . '-' . str_replace( array( '[', ']' ), array( '-', '' ), $name ) );
		$desc_id  = $error !== '' ? $id . '-err' : '';

		$value_str = is_scalar( $value ) ? (string) $value : '';
		$req_attr  = $required ? ' required' : '';
		$err_attr  = $desc_id !== '' ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : '';

		$out  = '<p class="roxyapi-form-field' . ( $type === 'search' ? ' roxyapi-form-geocode' : '' ) . ( $error !== '' ? ' has-error' : '' ) . '">';
		$out .= '<label for="' . esc_attr( $id ) . '">' . esc_html( $label );
		if ( $required ) {
			$out .= ' <span class="roxyapi-form-required" aria-hidden="true">*</span>';
		}
		$out .= '</label>';

		switch ( $type ) {
			case 'date':
				$min  = isset( $field['min'] ) ? ' min="' . esc_attr( (string) $field['min'] ) . '"' : ' min="1900-01-01"';
				$max  = isset( $field['max'] ) ? ' max="' . esc_attr( (string) $field['max'] ) . '"' : '';
				$out .= '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '"' . $min . $max . $req_attr . $err_attr . '>';
				break;
			case 'datetime':
				$out .= '<input type="datetime-local" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '" step="1"' . $req_attr . $err_attr . '>';
				break;
			case 'time':
				$out .= '<input type="time" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '" step="60"' . $req_attr . $err_attr . '>';
				break;
			case 'number':
				$min  = isset( $field['min'] ) ? ' min="' . esc_attr( (string) $field['min'] ) . '"' : '';
				$max  = isset( $field['max'] ) ? ' max="' . esc_attr( (string) $field['max'] ) . '"' : '';
				$step = isset( $field['step'] ) ? ' step="' . esc_attr( (string) $field['step'] ) . '"' : ' step="any"';
				$out .= '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '"' . $min . $max . $step . ' inputmode="decimal"' . $req_attr . $err_attr . '>';
				break;
			case 'integer':
				$min  = isset( $field['min'] ) ? ' min="' . esc_attr( (string) $field['min'] ) . '"' : '';
				$max  = isset( $field['max'] ) ? ' max="' . esc_attr( (string) $field['max'] ) . '"' : '';
				$out .= '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '"' . $min . $max . ' step="1" inputmode="numeric"' . $req_attr . $err_attr . '>';
				break;
			case 'timezone':
				$viewer_zone = ! empty( $field['site_zone'] );
				if ( $viewer_zone ) {
					wp_enqueue_script( 'roxyapi-viewer-zone' );
				}
				$out .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $viewer_zone ? ' data-roxyapi-viewer-zone' : '' ) . $req_attr . $err_attr . '>';
				$out .= '<option value=""' . ( $value_str === '' ? ' selected' : '' ) . '></option>';
				$out .= wp_kses(
					wp_timezone_choice( $value_str ),
					array(
						'optgroup' => array( 'label' => true ),
						'option'   => array(
							'value'    => true,
							'selected' => true,
						),
					)
				);
				$out .= '</select>';
				break;
			case 'enum':
				$enum = isset( $field['enum'] ) && is_array( $field['enum'] ) ? $field['enum'] : array();
				$out .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req_attr . $err_attr . '>';
				if ( ! $required ) {
					$out .= '<option value=""></option>';
				}
				foreach ( $enum as $index => $opt ) {
					$opt_str  = (string) $opt;
					$selected = $opt_str === $value_str ? ' selected' : '';
					$out     .= '<option value="' . esc_attr( $opt_str ) . '"' . $selected . '>'
						. esc_html( (string) ( $field['enum_labels'][ $index ] ?? ucwords( str_replace( array( '-', '_' ), ' ', $opt_str ) ) ) )
						. '</option>';
				}
				$out .= '</select>';
				break;
			case 'search':
				// A typed word posts as it is without JavaScript; the search box
				// takes the name over and posts the picked entry instead.
				wp_enqueue_script( 'roxyapi-geocode' );
				$out .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '"'
					. ' class="roxyapi-form-geocode-input"'
					. ' placeholder="' . esc_attr__( 'Start typing to search', 'roxyapi' ) . '"'
					. ' data-roxyapi-geocode="' . esc_attr( '#' . self::form_dom_id( $placement ) ) . '"'
					. ' data-roxyapi-geocode-fields="' . esc_attr( (string) wp_json_encode( array( 'value' => $name ) ) ) . '"'
					. ' data-roxyapi-geocode-url="' . esc_url( SearchRoute::url( $form_id, $name ) ) . '"'
					. ' data-roxyapi-geocode-response="' . esc_attr( (string) wp_json_encode( array( 'results' => 'results' ) ) ) . '"'
					. ' data-roxyapi-geocode-i18n="' . esc_attr( (string) wp_json_encode( self::search_messages() ) ) . '"'
					. ' autocomplete="off"' . $req_attr . $err_attr . '>';
				break;
			case 'text':
			default:
				$placeholder = isset( $field['placeholder'] ) ? ' placeholder="' . esc_attr( (string) $field['placeholder'] ) . '"' : '';
				$out        .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value_str ) . '"' . $placeholder . $req_attr . $err_attr . '>';
				break;
		}

		if ( $error !== '' ) {
			$out .= '<span class="roxyapi-form-error" id="' . esc_attr( $desc_id ) . '" aria-live="polite">' . esc_html( $error ) . '</span>';
		}
		$help = isset( $field['help'] ) ? (string) $field['help'] : '';
		if ( $help !== '' ) {
			$out .= '<span class="roxyapi-form-help">' . esc_html( $help ) . '</span>';
		}

		$out .= '</p>';
		return $out;
	}

	/**
	 * Open a fieldset, or a `<details>` fold when the model requests it. A
	 * fold opens on its own when it holds a value or an error.
	 *
	 * @param string $id       DOM id of the group.
	 * @param string $label    Legend or summary text.
	 * @param bool   $fold     Whether the model folds this group.
	 * @param bool   $open     Whether a fold starts open.
	 * @return string
	 */
	private static function open_group( string $id, string $label, bool $fold, bool $open ): string {
		if ( $fold ) {
			return '<details class="roxyapi-form-section roxyapi-form-section--optional" id="' . esc_attr( $id ) . '"' . ( $open ? ' open' : '' ) . '>'
				. '<summary>' . esc_html( $label ) . '</summary>';
		}
		return '<fieldset class="roxyapi-form-section" id="' . esc_attr( $id ) . '">'
			. '<legend>' . esc_html( $label ) . '</legend>';
	}

	/**
	 * Render the city-search combobox of one location group. The matching JS
	 * attaches autocomplete behaviour and writes the picked city's latitude,
	 * longitude and timezone into the group's hidden fields, under their exact
	 * posted names.
	 *
	 * @param string                $scope_id DOM id of the element holding the location fields.
	 * @param array<string, string> $fields   Exact posted names keyed by latitude, longitude and timezone.
	 * @param string                $group_id Distinguishes multiple location groups sharing a scope.
	 * @param bool                  $required Whether the reading needs the place.
	 * @param bool                  $missing  Whether the last post arrived without a city.
	 * @return string
	 */
	private static function render_city_search( string $scope_id, array $fields, string $group_id, bool $required, bool $missing ): string {
		$input_id = 'roxyapi-geocode-' . sanitize_html_class( $scope_id . ( $group_id !== '' ? '-' . $group_id : '' ) );
		$err_id   = $input_id . '-err';
		$out      = '<p class="roxyapi-form-field roxyapi-form-geocode' . ( $missing ? ' has-error' : '' ) . '">';
		$out     .= '<label for="' . esc_attr( $input_id ) . '">' . esc_html__( 'Find by city', 'roxyapi' ) . ( $required ? ' <span class="roxyapi-form-required" aria-hidden="true">*</span>' : '' ) . '</label>';
		$out     .= '<input type="text" id="' . esc_attr( $input_id ) . '"'
			. ' class="roxyapi-form-geocode-input"'
			. ' placeholder="' . esc_attr__( 'Start typing a city name', 'roxyapi' ) . '"'
			. ' data-roxyapi-geocode="' . esc_attr( '#' . $scope_id ) . '"'
			. ' data-roxyapi-geocode-fields="' . esc_attr( (string) wp_json_encode( $fields ) ) . '"'
			. ( $missing ? ' aria-describedby="' . esc_attr( $err_id ) . '"' : '' )
			. ' autocomplete="off">';
		if ( $missing ) {
			/* translators: %s: field label */
			$message = sprintf( __( '%s is required.', 'roxyapi' ), __( 'City', 'roxyapi' ) );
			$out    .= '<span class="roxyapi-form-error" id="' . esc_attr( $err_id ) . '" aria-live="polite">' . esc_html( $message ) . '</span>';
		}
		$out .= '</p>';
		return $out;
	}

	/**
	 * Status lines a search box speaks, in place of the city search wording.
	 *
	 * @return array<string, string>
	 */
	private static function search_messages(): array {
		return array(
			'searching' => __( 'Searching…', 'roxyapi' ),
			'noResults' => __( 'No matches. Try a different word.', 'roxyapi' ),
			'selected'  => __( 'Selected.', 'roxyapi' ),
			'error'     => __( 'Search is unavailable right now. Please try again in a moment.', 'roxyapi' ),
		);
	}

	/**
	 * DOM id of a form, which its search boxes name as the scope they fill.
	 *
	 * @param string $placement Form id of this placement on the page.
	 * @return string
	 */
	private static function form_dom_id( string $placement ): string {
		return 'roxyapi-form-' . sanitize_html_class( $placement );
	}

	/**
	 * Name one placement of a form on this page: the base for the first, then
	 * `{base}-2`, `{base}-3`, so a form placed twice repeats no DOM id and
	 * every label focuses its own control.
	 *
	 * @param string $base Form id, or the id of a hand-written control.
	 * @return string
	 */
	public static function placement( string $base ): string {
		wp_cache_add_non_persistent_groups( self::PLACEMENTS );
		$count = (int) wp_cache_get( $base, self::PLACEMENTS ) + 1;
		wp_cache_set( $base, $count, self::PLACEMENTS );
		return $count === 1 ? $base : $base . '-' . $count;
	}

	/**
	 * Render the GDPR consent checkbox. Label is the site owner's
	 * `consent_label` setting if set, otherwise a localised default.
	 *
	 * @param array<string, mixed> $errors_by_key Validation errors keyed by field; consent error sits at `_consent`.
	 * @param string               $form_dom_id   DOM id of the form, which prefixes the error id.
	 * @return string
	 */
	private static function render_consent_field( array $errors_by_key, string $form_dom_id ): string {
		$opts  = \RoxyAPI\Admin\SettingsSchema::get_option();
		$label = isset( $opts['consent_label'] ) && (string) $opts['consent_label'] !== ''
			? (string) $opts['consent_label']
			: __( 'I consent to sending my inputs to generate this reading. See the Privacy Policy for details.', 'roxyapi' );

		$error    = isset( $errors_by_key['_consent'] ) && is_string( $errors_by_key['_consent'] )
			? (string) $errors_by_key['_consent']
			: '';
		$desc_id  = $error !== '' ? $form_dom_id . '-consent-err' : '';
		$err_attr = $desc_id !== '' ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : '';

		$out  = '<p class="roxyapi-form-consent' . ( $error !== '' ? ' has-error' : '' ) . '">';
		$out .= '<label class="roxyapi-form-consent-label">';
		$out .= '<input type="checkbox" name="roxyapi_consent" value="1" required' . $err_attr . '>';
		$out .= ' <span>' . esc_html( $label ) . '</span>';
		$out .= '</label>';
		if ( $error !== '' ) {
			$out .= '<span class="roxyapi-form-error" id="' . esc_attr( $desc_id ) . '" aria-live="polite">' . esc_html( $error ) . '</span>';
		}
		$out .= '</p>';
		return $out;
	}

	/**
	 * This page, path and query as requested, minus any prior `roxyapi_r`: a
	 * visitor form posts back to the page that holds it. Core reads the request
	 * URI verbatim, so a percent-encoded slug survives; escape at output.
	 *
	 * @return string
	 */
	public static function current_url(): string {
		return remove_query_arg( 'roxyapi_r' );
	}
}
