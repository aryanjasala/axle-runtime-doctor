<?php
/**
 * Tests for the markup helper the screens escape through.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Tests\Unit;

use AryanX\Axle\RuntimeDoctor\Admin\Html;

final class HtmlTest extends DoctorTestCase {

	public function test_it_allows_the_time_badge_and_undo_markup_only(): void {
		$allowed = Html::allowed();

		$this->assertSame( array( 'span', 'time', 'a' ), array_keys( $allowed ) );
		$this->assertArrayHasKey( 'datetime', $allowed['time'] );
		$this->assertArrayHasKey( 'href', $allowed['a'] );
		$this->assertArrayNotHasKey( 'onclick', $allowed['a'] );
		$this->assertArrayNotHasKey( 'style', $allowed['span'] );
	}

	public function test_output_writes_the_body_untouched(): void {
		$this->expectOutputString( '{"a":"<b>"}' );

		Html::output( '{"a":"<b>"}' );
	}
}
