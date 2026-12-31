<?php
/**
 * Visitor HTML follows the UI model and its language catalogues.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Support\FormRenderer;

class Test_Form_Render_Intent extends \WP_UnitTestCase {

	public function test_spanish_locale_translates_generated_fields_options_and_legends(): void {
		$saved = get_option( 'roxyapi_settings', array() );
		update_option( 'roxyapi_settings', array( 'display_language' => '' ) );
		$locale = static fn() => 'es_ES';
		add_filter( 'locale', $locale );
		try {
			$html = FormRenderer::render( \RoxyAPI\Generated\Forms\CalculateLuckPillarsForm::class );
			$this->assertStringContainsString( '>Fecha ', $html );
			$this->assertStringContainsString( '<option value="male">Masculino</option>', $html );
			$this->assertStringContainsString( '<option value="midnight">Medianoche</option>', $html );
			$this->assertStringNotContainsString( '>Male</option>', $html );
			$synastry = FormRenderer::render( \RoxyAPI\Generated\Forms\CalculateSynastryForm::class );
			$this->assertStringContainsString( '<legend>Persona 1</legend>', $synastry );
			$this->assertStringContainsString( '<legend>Persona 2</legend>', $synastry );

			update_option( 'roxyapi_settings', array( 'display_language' => 'en' ) );
			$reading_en = FormRenderer::render( \RoxyAPI\Generated\Forms\CalculateLuckPillarsForm::class );
			$this->assertStringContainsString( '<option value="male">Masculino</option>', $reading_en, 'The form is page chrome and follows the site locale; the reading language only changes the reading.' );
		} finally {
			remove_filter( 'locale', $locale );
			update_option( 'roxyapi_settings', $saved );
		}
	}

	public function test_missing_language_and_catalogue_entries_fall_back_to_english(): void {
		$class = \RoxyAPI\Generated\FormLabels::class;
		$this->assertSame( $class::for_language( 'en' ), $class::for_language( '' ) );
		$this->assertSame( $class::for_language( 'en' ), $class::for_language( 'unsupported' ) );
		$this->assertSame( 'Brahma', $class::for_language( 'es' )['enums']['id.brahma'] );
	}

	public function test_relocation_searches_target_separate_exact_posted_names(): void {
		$html = FormRenderer::render( \RoxyAPI\Generated\Forms\GenerateRelocationChartForm::class );
		$dom  = $this->document( $html );
		$xp   = new \DOMXPath( $dom );
		$city = $xp->query( '//input[@data-roxyapi-geocode-fields]' );
		$this->assertCount( 2, $city );
		$expected = array(
			array( 'timezone' => 'timezone', 'latitude' => 'birthLatitude', 'longitude' => 'birthLongitude' ),
			array( 'latitude' => 'relocationLatitude', 'longitude' => 'relocationLongitude' ),
		);
		foreach ( $city as $index => $input ) {
			$this->assertSame( $expected[ $index ], json_decode( $input->getAttribute( 'data-roxyapi-geocode-fields' ), true ) );
			$this->assertSame( '#roxyapi-form-generateRelocationChart', $input->getAttribute( 'data-roxyapi-geocode' ) );
			$anchor = $xp->query( 'following::input[@name] | following::select[@name]', $input )->item( 0 );
			$this->assertSame( $index === 0 ? 'timezone' : 'relocationLatitude', $anchor->getAttribute( 'name' ) );
			foreach ( $expected[ $index ] as $name ) {
				$control = $xp->query( '//*[@name="' . $name . '"]' );
				$this->assertCount( 1, $control, $name );
				$this->assertSame( 'hidden', $control->item( 0 )->getAttribute( 'type' ), 'The city search fills it; a visitor never types it.' );
			}
		}
		$this->assertNotSame( $city->item( 0 )->getAttribute( 'id' ), $city->item( 1 )->getAttribute( 'id' ) );
	}

	public function test_natal_synastry_and_luck_pillars_have_one_search_per_location(): void {
		foreach ( array( 'CalculateSynastryForm' => 2, 'CalculateLuckPillarsForm' => 1, 'NatalChartForm' => 1 ) as $name => $count ) {
			$html = FormRenderer::render( '\\RoxyAPI\\Generated\\Forms\\' . $name );
			$this->assertSame( $count, substr_count( $html, 'data-roxyapi-geocode-fields=' ), $name );
			if ( $name === 'CalculateSynastryForm' ) {
				$xp = new \DOMXPath( $this->document( $html ) );
				foreach ( $xp->query( '//input[@data-roxyapi-geocode-fields]' ) as $index => $input ) {
					$person = 'person' . ( $index + 1 );
					$this->assertSame(
						array( 'latitude' => $person . '[latitude]', 'longitude' => $person . '[longitude]', 'timezone' => $person . '[timezone]' ),
						json_decode( $input->getAttribute( 'data-roxyapi-geocode-fields' ), true )
					);
				}
			}
		}
	}

	public function test_a_clock_timezone_preselects_the_visitor_zone_and_a_birth_timezone_does_not(): void {
		\RoxyAPI\Plugin::register_viewer_zone_script();
		$xp     = new \DOMXPath( $this->document( FormRenderer::render( \RoxyAPI\Generated\Forms\GetEclipticCrossingsForm::class ) ) );
		$marked = $xp->query( '//select[@name="timezone"][@data-roxyapi-viewer-zone]' );
		$this->assertSame( 1, $marked->length );
		$this->assertTrue( wp_script_is( 'roxyapi-viewer-zone', 'enqueued' ) );
		$xp = new \DOMXPath( $this->document( FormRenderer::render( \RoxyAPI\Generated\Forms\GenerateRelocationChartForm::class ) ) );
		$this->assertSame( 0, $xp->query( '//select[@data-roxyapi-viewer-zone]' )->length );
	}

	public function test_sections_fold_only_when_the_model_marks_them(): void {
		$xp = new \DOMXPath( $this->document( FormRenderer::render( \RoxyAPI\Generated\Forms\CalculateEntrancePadaForm::class ) ) );
		$this->assertCount( 1, $xp->query( '//fieldset[@id="roxyapi-section-calculateEntrancePada-plot"]' ), 'An optional section without fold remains visible.' );
		$xp = new \DOMXPath( $this->document( FormRenderer::render( \RoxyAPI\Generated\Forms\GenerateTimelineForm::class ) ) );
		$this->assertCount( 1, $xp->query( '//details[@id="roxyapi-section-generateTimeline-domainWeights"]' ) );
		$this->assertCount( 0, $xp->query( '//details[@id="roxyapi-section-generateTimeline-domainWeights"]//details' ), 'A folded group already folds its marked fields.' );
	}

	/**
	 * Every visitor form, generated or curated: each field of a location group
	 * is a hidden field the city search writes, posted under its unchanged
	 * name, and none is ever a visible coordinate or timezone input.
	 */
	public function test_no_visitor_form_shows_a_typed_coordinate_or_timezone(): void {
		$checked = 0;
		foreach ( (array) glob( dirname( __DIR__, 2 ) . '/src/Generated/Forms/*Form.php' ) as $file ) {
			$class = '\\RoxyAPI\\Generated\\Forms\\' . basename( (string) $file, '.php' );
			$spec  = $class::spec();
			if ( empty( $spec['locations'] ) ) {
				continue;
			}
			$xp = new \DOMXPath( $this->document( FormRenderer::render( $class ) ) );
			foreach ( $spec['locations'] as $location ) {
				foreach ( $location['fields'] as $role => $name ) {
					$controls = $xp->query( '//*[@name="' . $name . '"]' );
					$this->assertCount( 1, $controls, "{$class} {$name}" );
					$this->assertSame( 'input', $controls->item( 0 )->nodeName, "{$class} {$name}" );
					$this->assertSame( 'hidden', $controls->item( 0 )->getAttribute( 'type' ), "{$class} {$role} is filled by the city search." );
				}
			}
			$this->assertSame( 0, $xp->query( '//label[@for][contains(@for, "atitude") or contains(@for, "ongitude")]' )->length, $class );
			++$checked;
		}
		$this->assertGreaterThan( 10, $checked );
	}

	/**
	 * The natal chart form as it renders after a visitor post of `$birth`.
	 *
	 * @param array<string, string> $birth Posted birth section.
	 * @return string HTML.
	 */
	private function render_after_post( array $birth ): string {
		$redirect = '';
		$capture  = static function ( $skip, $token, $url ) use ( &$redirect ) {
			$redirect = (string) $url;
			return $url;
		};
		add_filter( 'roxyapi_form_router_skip_redirect', $capture, 10, 3 );
		$_POST                     = array(
			'roxyapi_form'    => 'natalChart',
			'_wpnonce'        => wp_create_nonce( 'roxyapi_form_natalChart' ),
			'roxyapi_consent' => '1',
			'birth'           => $birth,
		);
		$_SERVER['REQUEST_METHOD'] = 'POST';
		try {
			\RoxyAPI\Support\FormRouter::maybe_handle();
			parse_str( (string) wp_parse_url( $redirect, PHP_URL_QUERY ), $query );
			$_GET['roxyapi_r'] = (string) ( $query['roxyapi_r'] ?? '' );
			return FormRenderer::render( \RoxyAPI\Generated\Forms\NatalChartForm::class );
		} finally {
			$_POST = array();
			unset( $_SERVER['REQUEST_METHOD'], $_GET['roxyapi_r'] );
			remove_filter( 'roxyapi_form_router_skip_redirect', $capture );
		}
	}

	public function test_a_post_with_no_city_shows_the_missing_input_notice_on_the_city_search(): void {
		$html = $this->render_after_post(
			array(
				'birth_date' => '1990-05-15',
				'birth_time' => '14:30',
				'lat'        => '',
				'lon'        => '',
				'tz'         => '',
			)
		);

		$xp     = new \DOMXPath( $this->document( $html ) );
		$search = $xp->query( '//p[contains(@class, "roxyapi-form-geocode")][contains(@class, "has-error")]' );
		$this->assertCount( 1, $search, 'The missing place is reported on the city search.' );
		$this->assertSame( 'City is required.', trim( $xp->query( './/span[@class="roxyapi-form-error"]', $search->item( 0 ) )->item( 0 )->textContent ) );
		$this->assertSame( 0, $xp->query( '//input[@type="hidden"][@aria-describedby]' )->length, 'A hidden field never carries an error of its own.' );
	}

	/**
	 * The city search text is not posted, so a place restored after a refused
	 * post would go out again under an empty search. The form keeps what the
	 * visitor typed and asks for the city again.
	 */
	public function test_a_refused_post_never_restores_a_place_the_city_search_no_longer_shows(): void {
		$html = $this->render_after_post(
			array(
				'birth_date' => '',
				'birth_time' => '14:30',
				'lat'        => '19.076',
				'lon'        => '72.8777',
				'tz'         => 'Asia/Kolkata',
			)
		);

		$xp = new \DOMXPath( $this->document( $html ) );
		foreach ( array( 'birth[lat]', 'birth[lon]', 'birth[tz]' ) as $name ) {
			$this->assertSame( '', $xp->query( '//input[@name="' . $name . '"]' )->item( 0 )->getAttribute( 'value' ), $name );
		}
		$this->assertSame( '14:30', $xp->query( '//input[@name="birth[birth_time]"]' )->item( 0 )->getAttribute( 'value' ), 'Every typed field comes back.' );
	}

	public function test_forms_placed_together_repeat_no_id_and_every_label_focuses_its_own_form(): void {
		$first = $this->render_after_post( array( 'birth_date' => '1990-05-15' ) );
		$page  = $first
			. FormRenderer::render( \RoxyAPI\Generated\Forms\NatalChartForm::class )
			. FormRenderer::render( \RoxyAPI\Generated\Forms\KundliForm::class )
			. FormRenderer::render( \RoxyAPI\Generated\Forms\GenerateRelocationChartForm::class )
			. FormRenderer::render( \RoxyAPI\Generated\Forms\GetDreamSymbolForm::class )
			. \RoxyAPI\Shortcodes\Horoscope::render( array(), '', 'roxyapi/horoscope' )
			. \RoxyAPI\Shortcodes\Horoscope::render( array(), '', 'roxyapi/horoscope' );
		$xp    = new \DOMXPath( $this->document( $page ) );
		$this->assertSame( 7, $xp->query( '//form' )->length );
		$this->assertGreaterThan( 0, $xp->query( '//*[@aria-describedby]' )->length, 'The refused post shows its errors.' );

		$ids = array();
		foreach ( $xp->query( '//*[@id]' ) as $node ) {
			$ids[] = $node->getAttribute( 'id' );
		}
		$this->assertSame( array(), array_values( array_diff_assoc( $ids, array_unique( $ids ) ) ), 'No id repeats on the page.' );

		$same_form = function ( \DOMNode $a, string $id ) use ( $xp ): void {
			$target = $xp->query( '//*[@id="' . $id . '"]' )->item( 0 );
			$this->assertNotNull( $target, $id );
			$this->assertTrue( $xp->query( 'ancestor-or-self::form', $a )->item( 0 )->isSameNode( $xp->query( 'ancestor-or-self::form', $target )->item( 0 ) ), $id );
		};
		foreach ( $xp->query( '//label[@for]' ) as $label ) {
			$same_form( $label, $label->getAttribute( 'for' ) );
		}
		foreach ( $xp->query( '//*[@aria-describedby]' ) as $control ) {
			$same_form( $control, $control->getAttribute( 'aria-describedby' ) );
		}
		foreach ( $xp->query( '//input[@data-roxyapi-geocode]' ) as $search ) {
			$scope = substr( $search->getAttribute( 'data-roxyapi-geocode' ), 1 );
			$this->assertSame( 1, $xp->query( 'ancestor::*[@id="' . $scope . '"]', $search )->length, 'A search fills the fields of its own form: ' . $scope );
		}
	}

	public function test_curated_hero_html_matches_the_pre_model_renderer(): void {
		// Frozen from all 13 curated forms, re-frozen when location fields moved
		// behind the city search as hidden fields (2026-11-04) and when field
		// ids took the form id (2026-12-31). Normalise only
		// request-specific markup, timezone option lists and the target
		// metadata; labels, field order and layout remain covered.
		$hashes = array(
			'NatalChartForm'       => '4b1affffae39d02d06c2a002708ee2668e09ad516961467552651bdb2485084b',
			'KundliForm'           => '2596918e2e33b4169db0cc8431798f05763989de4c429008f18aa337a55c3ba2',
			'PanchangForm'         => 'd4e16b933bb3d12f2be00044518c4f08ee9aca3d4d8407d4455992e47c5b6854',
			'MangalDoshaForm'      => 'b153f48a44cc531f675e27a8ee568e37de02f36fdd4bf92e060eeaad0386d5e3',
			'KpChartForm'          => '56973ee1ed45db3683b0bf363c09bfb8580b224a8687dbd354a23a1af0ff3dcc',
			'BodygraphForm'        => '2bea9e323da21f8ad57d2e2bb77a9132a5857599fd31d98dbb07959665aaa016',
			'TarotYesNoForm'       => '38b3fcb453bb0b016015a650cd22aabe3854e4548c60079e1c17a15bee9a6f75',
			'TarotCardForm'        => '2f1e60546eff66a015a56fe2a96bd74da20bf49c459693332a863c6ac244d71a',
			'NumerologyForm'       => '81026aa21a614eea2c35c2fac8e6c2cef02490406a8f9c45fe3dcfed7ec3d1ed',
			'LifePathForm'         => '24e0e7594a1a508dd2b7e6f93c44f4de1cce4a2670ffa006744cbc0026a88ee9',
			'BiorhythmForm'        => '95524c8f8c610be2dfb46e6d30b8b5bb059f314a1cb53ec19c1aabbbe321f519',
			'AngelNumberForm'      => '0551fe2d203fcbea4ecb04769ec3160c3d120a8fd3c38bf6b8d9fdabd90e0433',
			'CrystalsByZodiacForm' => 'abb64e1786b073279485d8ff313c3fedb6bda5c62b0c04f879f1509cbd6a13e2',
		);
		$saved = get_option( 'roxyapi_settings', array() );
		update_option( 'roxyapi_settings', array() );
		try {
			foreach ( $hashes as $name => $expected ) {
				$html = FormRenderer::render( '\\RoxyAPI\\Generated\\Forms\\' . $name );
				$html = preg_replace( '/ action="[^"]*"/', '', $html );
				$html = preg_replace( '/<input[^>]+name="(?:_wpnonce|_wp_http_referer)"[^>]*>/', '', $html );
				$html = preg_replace( '/ data-roxyapi-geocode-fields="[^"]*"/', '', $html );
				$html = preg_replace( '/(<select[^>]+name="[^"]*(?:tz|timezone)\\]?"[^>]*>).*?(<\\/select>)/s', '$1$2', $html );
				$html = preg_replace( '/>\\s+</', '><', $html );
				$this->assertSame( $expected, hash( 'sha256', $html ), $name );
			}
		} finally {
			update_option( 'roxyapi_settings', $saved );
		}
	}

	/**
	 * Parse generated HTML without relying on JavaScript.
	 *
	 * @param string $html Form HTML.
	 * @return \DOMDocument
	 */
	private function document( string $html ): \DOMDocument {
		$dom = new \DOMDocument();
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING );
		return $dom;
	}
}
