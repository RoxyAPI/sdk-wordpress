<?php
/**
 * A theme overrides a front-end template by copying it to `roxyapi/`, the
 * child theme winning over its parent, and never a wp-admin screen.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Support\Templates;

class Test_Template_Override extends \WP_UnitTestCase {

	/** @var string */
	private $root;

	/** @var string[] */
	private $saved;

	public function setUp(): void {
		parent::setUp();
		$this->root  = get_temp_dir() . 'roxyapi-themes-' . wp_generate_password( 8, false );
		$this->saved = array( $GLOBALS['wp_stylesheet_path'] ?? null, $GLOBALS['wp_template_path'] ?? null );
	}

	public function tearDown(): void {
		list( $GLOBALS['wp_stylesheet_path'], $GLOBALS['wp_template_path'] ) = $this->saved;
		foreach ( (array) glob( $this->root . '/*/roxyapi/*.php' ) as $file ) {
			unlink( (string) $file );
		}
		foreach ( array( 'child', 'parent' ) as $theme ) {
			foreach ( array( '/roxyapi', '' ) as $dir ) {
				if ( is_dir( $this->root . '/' . $theme . $dir ) ) {
					rmdir( $this->root . '/' . $theme . $dir );
				}
			}
		}
		if ( is_dir( $this->root ) ) {
			rmdir( $this->root );
		}
		parent::tearDown();
	}

	/**
	 * Point WordPress at a theme, and at a parent when it is a child.
	 *
	 * @param array<string, string[]> $copies Template names each theme carries, by theme.
	 * @param bool                    $child  Whether the active theme is `child` of `parent`.
	 */
	private function themes( array $copies, bool $child ): void {
		foreach ( array( 'child', 'parent' ) as $theme ) {
			wp_mkdir_p( $this->root . '/' . $theme . '/roxyapi' );
			foreach ( $copies[ $theme ] ?? array() as $name ) {
				file_put_contents( $this->root . '/' . $theme . '/roxyapi/' . $name . '.php', '<?php echo "' . $theme . ' copy";' );
			}
		}
		$GLOBALS['wp_stylesheet_path'] = $this->root . '/' . ( $child ? 'child' : 'parent' );
		$GLOBALS['wp_template_path']   = $this->root . '/parent';
	}

	private function horoscope_form(): string {
		return Templates::render(
			'horoscope-form',
			array(
				'action'   => 'roxy_horoscope',
				'nonce'    => 'n',
				'selected' => '',
				'signs'    => array( 'aries' ),
				'form_url' => '/',
				'field_id' => 'roxyapi-horoscope-sign',
			)
		);
	}

	public function test_no_theme_copy_renders_the_plugin_template(): void {
		$this->themes( array(), true );
		$this->assertStringContainsString( 'name="sign"', $this->horoscope_form() );
	}

	public function test_a_parent_theme_copy_wins(): void {
		$this->themes( array( 'parent' => array( 'horoscope-form' ) ), false );
		$this->assertSame( 'parent copy', $this->horoscope_form() );
	}

	public function test_a_child_theme_copy_wins_over_its_parent(): void {
		$this->themes(
			array(
				'child'  => array( 'horoscope-form' ),
				'parent' => array( 'horoscope-form' ),
			),
			true
		);
		$this->assertSame( 'child copy', $this->horoscope_form() );
	}

	public function test_a_child_theme_without_a_copy_takes_its_parent_copy(): void {
		$this->themes( array( 'parent' => array( 'horoscope-form' ) ), true );
		$this->assertSame( 'parent copy', $this->horoscope_form() );
	}

	public function test_a_theme_never_replaces_a_wp_admin_screen(): void {
		$this->themes( array( 'parent' => array( 'admin-help' ) ), false );
		$this->assertNotSame( 'parent copy', Templates::render( 'admin-help', array() ) );
	}
}
