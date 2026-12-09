<?php
/**
 * Global palettes remain usable after malformed saves and imports.
 *
 * @package neve
 */

use HFG\Core\Components\PaletteSwitch;
use Neve\Core\Dynamic_Css;
use Neve\Core\Front_End;
use Neve\Core\Settings\Mods;
use Neve\Customizer\Options\Colors_Background;

/**
 * Class TestGlobalPaletteStructure
 */
class TestGlobalPaletteStructure extends WP_UnitTestCase {

	/**
	 * Previous Mods cache mode.
	 *
	 * @var bool
	 */
	private $no_cache;

	/**
	 * Read theme mods without the Mods cache.
	 */
	public function set_up(): void {
		parent::set_up();
		$this->no_cache = Mods::$no_cache;
		Mods::$no_cache = true;
	}

	/**
	 * Remove settings written by each test.
	 */
	public function tear_down(): void {
		remove_theme_mod( 'neve_global_colors' );
		remove_theme_mod( 'neve_global_custom_colors' );
		remove_theme_mod( PaletteSwitch::COMPONENT_ID . '_' . PaletteSwitch::DARK_PALETTE_ID );
		Mods::$no_cache = $this->no_cache;
		parent::tear_down();
	}

	/**
	 * Malformed fields cannot escape the Customizer sanitizer.
	 *
	 * @dataProvider malformed_palettes
	 * @param array $value Submitted palette.
	 */
	public function test_customizer_repairs_malformed_palette( array $value ): void {
		$result = ( new Colors_Background() )->sanitize_global_colors( $value );
		$this->assertSame( neve_get_global_colors_default(), $result );
	}

	/**
	 * Malformed shapes require a valid palette fallback.
	 *
	 * @return array
	 */
	public function malformed_palettes(): array {
		$default = neve_get_global_colors_default();
		$values  = [];
		foreach ( [ 'scalar map' => 'broken', 'empty map' => [] ] as $name => $palettes ) {
			$values[ $name ] = [ [ 'activePalette' => 'base', 'palettes' => $palettes ] ];
		}
		foreach ( [ 'scalar entry' => 'broken', 'null entry' => null, 'missing colors' => [], 'scalar colors' => [ 'colors' => 'broken' ] ] as $name => $palette ) {
			$value                    = $default;
			$value['palettes']['base'] = $palette;
			$values[ $name ]           = [ $value ];
		}
		foreach ( [ 'array active' => [], 'unknown active' => 'missing' ] as $name => $active ) {
			$value                  = $default;
			$value['activePalette'] = $active;
			$values[ $name ]         = [ $value ];
		}
		return $values;
	}

	/**
	 * Imported data is repaired without writing defaults back to storage.
	 *
	 * @dataProvider malformed_palettes
	 * @param array $value Imported palette.
	 */
	public function test_stored_palette_is_safe_for_css( array $value ): void {
		set_theme_mod( 'neve_global_colors', $value );
		$this->assertStringContainsString( '--nv-primary-accent:', Dynamic_Css::get_root_css() );
		$this->assertSame( neve_get_global_colors_default(), get_theme_mod( 'neve_global_colors' ) );
		$mods = get_theme_mods();
		$this->assertSame( $value, $mods['neve_global_colors'] );
	}

	/**
	 * Repair keeps custom colors, cleared slots and palette metadata.
	 */
	public function test_repair_preserves_custom_palette_and_cleared_colors(): void {
		$value                      = neve_get_global_colors_default();
		$value['activePalette']     = [ 'custom' ];
		$value['flag']              = true;
		$value['palettes']['broken'] = 'invalid';
		$value['palettes']['custom'] = [
			'name'          => 'My palette',
			'allowDeletion' => true,
			'colors'        => [
				'nv-primary-accent' => 'rgb(1, 2, 3)',
				'nv-site-bg'        => '',
				'unsafe;key'        => '#ffffff',
			],
		];
		$result = ( new Colors_Background() )->sanitize_global_colors( $value );
		$this->assertSame( 'base', $result['activePalette'] );
		$this->assertArrayNotHasKey( 'broken', $result['palettes'] );
		$this->assertArrayNotHasKey( 'flag', $result );
		$this->assertSame( 'My palette', $result['palettes']['custom']['name'] );
		$this->assertTrue( $result['palettes']['custom']['allowDeletion'] );
		$this->assertSame( [ 'nv-primary-accent' => 'rgb(1, 2, 3)', 'nv-site-bg' => '' ], $result['palettes']['custom']['colors'] );
	}

	/**
	 * Legacy JSON and numeric palette identifiers keep their custom colors.
	 */
	public function test_json_palette_keeps_numeric_active_identifier(): void {
		$value = [
			'activePalette' => '0',
			'palettes'      => [
				[ 'name' => 'Custom', 'colors' => [ 'nv-primary-accent' => '#123456' ] ],
			],
		];
		set_theme_mod( 'neve_global_colors', wp_json_encode( $value ) );
		$result = get_theme_mod( 'neve_global_colors' );
		$this->assertIsArray( $result );
		$this->assertSame( '0', $result['activePalette'] );
		$this->assertSame( '#123456', $result['palettes'][0]['colors']['nv-primary-accent'] );
		$this->assertStringContainsString( '--nv-primary-accent:#123456;', Dynamic_Css::get_root_css() );
	}

	/**
	 * Malformed custom color containers are rejected on save.
	 */
	public function test_customizer_rejects_scalar_custom_colors(): void {
		$this->assertSame( [], ( new Colors_Background() )->sanitize_global_custom_colors( 'broken' ) );
	}

	/**
	 * Imported custom colors without a valid entry shape do not break theme setup.
	 */
	public function test_stored_custom_colors_are_safe_for_theme_setup(): void {
		set_theme_mod(
			'neve_global_custom_colors',
			[
				'custom'       => 'broken',
				'custom-label' => [ 'label' => [], 'val' => '#000000' ],
				'custom-good'  => [ 'label' => 'Good', 'val' => '#123456' ],
			]
		);

		$method = new ReflectionMethod( Front_End::class, 'get_gutenberg_color_palette' );
		$method->setAccessible( true );
		$slugs = wp_list_pluck( $method->invoke( new Front_End() ), 'slug' );

		$this->assertSame( [ 'custom-good' => [ 'label' => 'Good', 'val' => '#123456' ] ], get_theme_mod( 'neve_global_custom_colors' ) );
		$this->assertContains( 'custom-good', $slugs );
		$this->assertNotContains( 'custom', $slugs );
	}

	/**
	 * A non-key dark palette selection falls back to the built-in dark palette.
	 */
	public function test_array_dark_palette_falls_back_to_dark_mode(): void {
		set_theme_mod( PaletteSwitch::COMPONENT_ID . '_' . PaletteSwitch::DARK_PALETTE_ID, [] );

		$switch = ( new ReflectionClass( PaletteSwitch::class ) )->newInstanceWithoutConstructor();
		$id     = new ReflectionProperty( PaletteSwitch::class, 'id' );
		$id->setAccessible( true );
		$id->setValue( $switch, PaletteSwitch::COMPONENT_ID );
		$method = new ReflectionMethod( PaletteSwitch::class, 'get_light_dark_palettes' );
		$method->setAccessible( true );
		list( , $palette_dark ) = $method->invoke( $switch );

		$this->assertSame( neve_get_global_colors_default()['palettes']['darkMode']['colors'], $palette_dark['colors'] );
	}
}
