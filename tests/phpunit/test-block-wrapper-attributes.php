<?php
/**
 * A block's colour, spacing, alignment, font size and class reach the page,
 * on the element the reading already opens with, never a new wrapper.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Support\BlockOutput;

class Test_Block_Wrapper_Attributes extends \WP_UnitTestCase {

	public function test_classes_add_a_style_appends_and_an_id_is_never_replaced(): void {
		$html = BlockOutput::with_wrapper_attributes(
			'<div class="roxyapi-embed" style="color:red" id="ours"><p class="x">a</p></div><div class="roxyapi-meta">m</div>',
			'class="wp-block-roxyapi-moon-phase alignwide" style="padding-top:10px" id="theirs"'
		);
		$this->assertSame( '<div class="roxyapi-embed wp-block-roxyapi-moon-phase alignwide" style="color:red;padding-top:10px" id="ours"><p class="x">a</p></div><div class="roxyapi-meta">m</div>', $html );
		$this->assertSame( '<div id="theirs" class="roxyapi-card">', BlockOutput::with_wrapper_attributes( '<div class="roxyapi-card">', 'id="theirs"' ) );
	}

	public function test_no_markup_or_no_attributes_change_nothing(): void {
		$this->assertSame( '', BlockOutput::with_wrapper_attributes( '', 'class="wp-block-roxyapi-moon-phase"' ) );
		$this->assertSame( '<!-- owner note -->', BlockOutput::with_wrapper_attributes( '<!-- owner note -->', 'class="a"' ) );
		$this->assertSame( '<div class="roxyapi-card">', BlockOutput::with_wrapper_attributes( '<div class="roxyapi-card">', '' ) );
	}

	/**
	 * @return array<string, array{0: string, 1: callable(): string}>
	 */
	public function blocks(): array {
		return array(
			'hand-written hero' => array( 'roxyapi/horoscope', static fn(): string => \RoxyAPI\Shortcodes\Horoscope::render( array(), '', 'roxyapi/horoscope' ) ),
			'generated block'   => array( 'roxyapi/natal-chart', static fn(): string => \RoxyAPI\Generated\Heroes\NatalChart::render( array() ) ),
		);
	}

	/**
	 * @dataProvider blocks
	 *
	 * @param string             $name      Block name.
	 * @param callable(): string $shortcode The same placement as a shortcode.
	 */
	public function test_a_block_nobody_styled_renders_as_before_plus_its_class( string $name, callable $shortcode ): void {
		$block = render_block( array( 'blockName' => $name, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
		$class = 'wp-block-' . str_replace( '/', '-', $name );
		// The shortcode is the first placement on its own page, as the block was.
		wp_cache_flush();
		$this->assertSame( preg_replace( '/class="roxyapi-form-wrap"/', 'class="roxyapi-form-wrap ' . $class . '"', $shortcode(), 1 ), $block );
	}

	/**
	 * @dataProvider blocks
	 *
	 * @param string             $name      Block name.
	 * @param callable(): string $shortcode The same placement as a shortcode.
	 */
	public function test_a_styled_block_carries_its_styles_on_its_own_surface( string $name, callable $shortcode ): void {
		$block = render_block(
			array(
				'blockName'    => $name,
				'attrs'        => array(
					'align'           => 'wide',
					'backgroundColor' => 'vivid-red',
					'className'       => 'my-reading',
					'style'           => array( 'spacing' => array( 'padding' => array( 'top' => '12px' ) ) ),
				),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$tags = new \WP_HTML_Tag_Processor( $block );
		$tags->next_tag();
		foreach ( array( 'roxyapi-form-wrap', 'alignwide', 'has-vivid-red-background-color', 'has-background', 'my-reading' ) as $class ) {
			$this->assertTrue( (bool) $tags->has_class( $class ), $class );
		}
		$this->assertStringContainsString( 'padding-top:12px', (string) $tags->get_attribute( 'style' ) );
		$this->assertSame( substr_count( $shortcode(), '<div' ), substr_count( $block, '<div' ), 'No wrapper element is added.' );
	}
}
