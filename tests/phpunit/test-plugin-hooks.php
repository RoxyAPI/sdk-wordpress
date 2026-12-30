<?php
/**
 * The hook table is the plugin's whole wiring: every row names a public static
 * method of its class, and booting added each one at its priority.
 *
 * @package RoxyAPI
 */

namespace RoxyAPI\Tests;

use RoxyAPI\Plugin;

class Test_Plugin_Hooks extends \WP_UnitTestCase {

	/**
	 * @return array<class-string, array<int, array{0: string, 1: string, 2?: int, 3?: int}>>
	 */
	private function table(): array {
		$hooks = new \ReflectionMethod( Plugin::class, 'hooks' );
		$hooks->setAccessible( true );
		return $hooks->invoke( null );
	}

	public function test_every_row_names_a_public_static_method_and_is_hooked(): void {
		$table = $this->table();
		$this->assertNotEmpty( $table );
		foreach ( $table as $owner => $rows ) {
			foreach ( $rows as $row ) {
				$method = new \ReflectionMethod( $owner, $row[1] );
				$this->assertTrue( $method->isPublic() && $method->isStatic(), $owner . '::' . $row[1] );
				$this->assertLessThanOrEqual( $row[3] ?? 1, $method->getNumberOfRequiredParameters(), $owner . '::' . $row[1] . ' is handed every argument it requires.' );
				$this->assertSame( $row[2] ?? 10, has_filter( $row[0], array( $owner, $row[1] ) ), $owner . '::' . $row[1] . ' on ' . $row[0] );
			}
		}
	}

	public function test_the_shop_rows_exist_only_beside_woocommerce(): void {
		$this->assertSame( class_exists( 'WooCommerce' ), isset( $this->table()[ \RoxyAPI\WooCommerce\Redemption::class ] ) );
	}
}
