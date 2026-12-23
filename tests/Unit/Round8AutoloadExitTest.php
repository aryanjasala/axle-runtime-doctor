<?php
/**
 * Tests for the exit code of `autoload`.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Tests\Unit;

use AryanX\Axle\RuntimeDoctor\Autoload;
use AryanX\Axle\RuntimeDoctor\Cli\Command;

require_once dirname( __DIR__ ) . '/Stubs/round8-wpcli.php';

final class Round8AutoloadExitTest extends DoctorTestCase {

	public function test_an_option_that_does_not_exist_fails_the_command(): void {
		$GLOBALS['wpdb'] = new class() {
			public $options = 'wp_options';
			public function prepare( $query ) {
				return $query;
			}
			public function get_results() {
				return array();
			}
		};
		\Brain\Monkey\Functions\when( 'wp_autoload_values_to_autoload' )->justReturn( array( 'yes', 'on' ) );
		$command  = ( new \ReflectionClass( Command::class ) )->newInstanceWithoutConstructor();
		$property = new \ReflectionProperty( Command::class, 'autoload' );
		$property->setAccessible( true );
		$property->setValue( $command, new Autoload() );

		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( 'Halt 1' );

		$command->autoload( array( 'off', 'no_such_option' ), array() );
	}
}
