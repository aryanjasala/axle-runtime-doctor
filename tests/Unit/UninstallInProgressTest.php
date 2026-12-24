<?php
/**
 * Nothing writes after uninstall in the same request.
 *
 * @package RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Tests\Unit;

use Brain\Monkey;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

/**
 * `wp plugin uninstall --deactivate` runs uninstall.php with the plugin loaded.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class UninstallInProgressTest extends TestCase {

	use MockeryPHPUnitIntegration;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_nothing_is_written_once_uninstall_has_run(): void {
		define( 'AXLE_RUNTIME_DOCTOR_UNINSTALLED', true );

		Monkey\Functions\expect( 'get_option' )->never();
		( new \AryanX\Axle\RuntimeDoctor\Sampler( new \AryanX\Axle\RuntimeDoctor\Settings() ) )->maybe_sample();
		$this->addToAssertionCount( 1 );
	}
}
