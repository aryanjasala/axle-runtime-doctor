<?php
/**
 * Tests for where the "Move over in Smoke Test" button goes.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Tests\Unit;

use AryanX\Axle\RuntimeDoctor\Admin\Page;
use Brain\Monkey\Functions;

final class MovedUrlTest extends DoctorTestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'admin_url' )->alias(
			static function ( $path = '' ) {
				return 'https://example.com/wp-admin/' . $path;
			}
		);
		Functions\when( 'network_admin_url' )->alias(
			static function ( $path = '' ) {
				return 'https://example.com/wp-admin/network/' . $path;
			}
		);
	}

	public function test_a_single_site_goes_to_the_server_tab(): void {
		Functions\when( 'is_multisite' )->justReturn( false );

		$this->assertSame( 'https://example.com/wp-admin/tools.php?page=axle-smoke-test&tab=server', Page::moved_url( true ) );
	}

	public function test_a_network_admin_goes_to_the_network_screen(): void {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'current_user_can' )->alias(
			static function ( $cap ) {
				return 'manage_network_options' === $cap;
			}
		);

		$this->assertSame( 'https://example.com/wp-admin/network/settings.php?page=axle-smoke-test-network&tab=server', Page::moved_url( true ) );
	}

	public function test_a_site_admin_of_a_network_gets_no_button(): void {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'current_user_can' )->alias(
			static function ( $cap ) {
				return 'manage_options' === $cap;
			}
		);

		$this->assertSame( '', Page::moved_url( true ) );
	}

	public function test_without_smoke_test_the_button_goes_to_the_download(): void {
		$this->assertSame( 'https://github.com/aryanjasala/axle-smoke-test/releases/latest', Page::moved_url( false ) );
	}
}
