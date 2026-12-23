<?php
/**
 * Tests for `check` with an ID no check has.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Tests\Unit;

use AryanX\Axle\RuntimeDoctor\Checks\Registry;
use AryanX\Axle\RuntimeDoctor\Cli\Command;

require_once dirname( __DIR__ ) . '/Stubs/round8-wpcli.php';

final class Round8UnknownCheckTest extends DoctorTestCase {

	public function test_an_unknown_check_id_fails_the_command(): void {
		$command  = ( new \ReflectionClass( Command::class ) )->newInstanceWithoutConstructor();
		$property = new \ReflectionProperty( Command::class, 'registry' );
		$property->setAccessible( true );
		$property->setValue( $command, new Registry() );

		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( 'Unknown check: opcahce.' );

		$command->check( array( 'opcahce' ), array() );
	}
}
