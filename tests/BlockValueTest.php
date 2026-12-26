<?php
declare( strict_types=1 );

namespace CourtneyR\AccessibleVideoBlock\Tests;

use CourtneyR\AccessibleVideoBlock\BlockRenderer;
use PHPUnit\Framework\TestCase;

final class BlockValueTest extends TestCase {

	public function test_text_keeps_plain_values(): void {
		$this->assertSame( 'English', BlockRenderer::text( 'English' ) );
		$this->assertSame( '42', BlockRenderer::text( 42 ) );
	}

	public function test_text_treats_other_types_as_empty(): void {
		$this->assertSame( '', BlockRenderer::text( [ 'en' ] ) );
		$this->assertSame( '', BlockRenderer::text( null ) );
	}
}
