<?php
/**
 * Unit tests for GCO_PD_SEO.
 *
 * @package GCO_Police_Data
 */

use PHPUnit\Framework\TestCase;

/**
 * Class SEOTest
 */
final class SEOTest extends TestCase {

	public function test_title_strips_the_force_suffix_and_always_ends_the_same_way(): void {
		$this->assertSame(
			'Durham Police Firearms Licensing & Waiting Times | Gun Cabinets Online',
			GCO_PD_SEO::title_for( 'Durham Constabulary', 'Gun Cabinets Online' )
		);
		$this->assertSame(
			'Avon and Somerset Police Firearms Licensing & Waiting Times | Gun Cabinets Online',
			GCO_PD_SEO::title_for( 'Avon and Somerset Police', 'Gun Cabinets Online' )
		);
	}

	public function test_metadesc_strips_the_force_suffix_and_always_ends_the_same_way(): void {
		$this->assertSame(
			'Discover Durham firearms licensing waiting times, shotgun and firearm certificate application and renewal times, independent FOI research and performance data.',
			GCO_PD_SEO::metadesc_for( 'Durham Constabulary' )
		);
		$this->assertSame(
			'Discover Avon and Somerset firearms licensing waiting times, shotgun and firearm certificate application and renewal times, independent FOI research and performance data.',
			GCO_PD_SEO::metadesc_for( 'Avon and Somerset Police' )
		);
	}
}
