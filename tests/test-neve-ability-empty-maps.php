<?php
/**
 * Tests that abilities send an empty map as a JSON object and an empty list as a JSON array.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Main;
use Neve\Abilities\Footer_Configure;
use Neve\Abilities\Header_Configure;
use Neve\Abilities\Site_Get_State;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveAbilityEmptyMaps
 */
class TestNeveAbilityEmptyMaps extends WP_UnitTestCase {

	/**
	 * Theme mods, put back after each test.
	 *
	 * @var array<string, mixed>|false
	 */
	private $theme_mods;

	/**
	 * Layouts the builders had cached, put back after each test.
	 *
	 * @var array<string, array<mixed>>
	 */
	private $cached_layouts = array();

	/**
	 * Start from a site without saved settings.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->theme_mods = get_theme_mods();
		foreach ( array( 'header', 'footer' ) as $builder_id ) {
			$this->cached_layouts[ $builder_id ] = $this->cached_layout()->getValue( Main::get_instance()->get_builder( $builder_id ) );
		}
		remove_theme_mods();
		Mods::$no_cache = true;
	}

	/**
	 * Restore the theme mods and the cached layouts.
	 */
	public function tear_down(): void {
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $this->theme_mods );
		foreach ( $this->cached_layouts as $builder_id => $layout ) {
			$this->cached_layout()->setValue( Main::get_instance()->get_builder( $builder_id ), $layout );
		}
		Mods::$no_cache = false;

		parent::tear_down();
	}

	/**
	 * Accessible reflection of the layout a builder caches.
	 */
	private function cached_layout(): ReflectionProperty {
		$property = new ReflectionProperty( Abstract_Builder::class, 'layout_data' );
		$property->setAccessible( true );

		return $property;
	}

	/**
	 * Save a builder layout.
	 *
	 * @param 'header'|'footer'                   $builder_id The builder.
	 * @param array<string, array<string, mixed>> $layout     Device => row => slots.
	 */
	private function seed_layout( string $builder_id, array $layout ): void {
		set_theme_mod( 'hfg_' . $builder_id . '_layout_v2', wp_json_encode( $layout ) );
		$this->cached_layout()->setValue( Main::get_instance()->get_builder( $builder_id ), $layout );
	}

	/**
	 * The site state as a JSON client reads it, objects kept apart from arrays.
	 *
	 * @param string ...$sections Sections to ask for.
	 */
	private function state( string ...$sections ): stdClass {
		return json_decode( wp_json_encode( ( new Site_Get_State() )->execute( array( 'sections' => $sections ) ) ) );
	}

	/**
	 * Save a global palette and make it the active one.
	 *
	 * @param array<string, string> $colors Its colors.
	 */
	private function seed_palette( array $colors ): void {
		set_theme_mod(
			'neve_global_colors',
			array(
				'activePalette' => 'custom',
				'palettes'      => array(
					'custom' => array(
						'name'   => 'Custom',
						'colors' => $colors,
					),
				),
			)
		);
	}

	/**
	 * Maps without values are objects.
	 */
	public function test_maps_without_values_are_objects(): void {
		$this->seed_palette( array() );
		$state = $this->state( 'colors', 'typography', 'buttons', 'modules', 'shop' );
		$empty = new stdClass();

		$this->assertEquals( $empty, $state->colors->colors );
		$this->assertEquals( $empty, $state->typography->body_typeface );
		foreach ( array( 'primary', 'secondary' ) as $button ) {
			$this->assertEquals( $empty, $state->buttons->$button->padding );
			$this->assertEquals( $empty, $state->buttons->$button->typeface );
			$this->assertEquals( $empty, $state->buttons->$button->appearance );
		}
		$this->assertEquals( $empty, $state->modules );
		$this->assertEquals( $empty, $state->shop );
	}

	/**
	 * Saved maps keep their keys, and PHP callers still get arrays.
	 */
	public function test_saved_maps_stay_arrays_for_php_callers(): void {
		$colors   = array( 'nv-primary-accent' => '#0366d6' );
		$typeface = array( 'fontWeight' => '400' );
		$this->seed_palette( $colors );
		set_theme_mod( 'neve_typeface_general', $typeface );

		$state = ( new Site_Get_State() )->execute( array( 'sections' => array( 'colors', 'typography' ) ) );

		$this->assertSame( $colors, $state['colors']['colors'] );
		$this->assertContains( 'custom', $state['colors']['available_palettes'] );
		$this->assertSame( $typeface, $state['typography']['body_typeface'] );
	}

	/**
	 * A section emptied by a filter is still an object.
	 */
	public function test_a_section_emptied_by_a_filter_is_an_object(): void {
		add_filter( 'neve_ability_site_state_section', '__return_empty_array', 99 );

		$this->assertEquals( new stdClass(), $this->state( 'license' )->license );
	}

	/**
	 * Both builders.
	 *
	 * @return array<string, array{'header'|'footer', Header_Configure|Footer_Configure}>
	 */
	public function builders(): array {
		return array(
			'header' => array( 'header', new Header_Configure() ),
			'footer' => array( 'footer', new Footer_Configure() ),
		);
	}

	/**
	 * A builder with nothing placed has an object of rows.
	 *
	 * @dataProvider builders
	 *
	 * @param 'header'|'footer' $builder_id The builder.
	 */
	public function test_a_builder_without_rows_has_an_object( string $builder_id ): void {
		$this->seed_layout( $builder_id, array( 'desktop' => array(), 'mobile' => array() ) );

		$this->assertEquals( new stdClass(), $this->state( $builder_id )->$builder_id->rows );
	}

	/**
	 * A row with only empty slots is an object, as a filled one is; a row without slots is a list.
	 */
	public function test_a_row_with_empty_slots_is_an_object(): void {
		$this->seed_layout(
			'header',
			array(
				'desktop' => array(
					'top'  => array( 'left' => array(), 'right' => array() ),
					'main' => array( 'left' => array( array( 'id' => 'logo' ) ) ),
				),
				'mobile'  => array( 'sidebar' => array( array( 'id' => 'primary-menu' ) ) ),
			)
		);

		$rows = $this->state( 'header' )->header->rows;

		$this->assertEquals( new stdClass(), $rows->desktop->top );
		$this->assertEquals( (object) array( 'left' => array( 'logo' ) ), $rows->desktop->main );
		$this->assertSame( array( 'primary-menu' ), $rows->mobile->sidebar );
	}

	/**
	 * Removing the last component leaves an object of rows, and warnings stay a list.
	 *
	 * @dataProvider builders
	 *
	 * @param 'header'|'footer'                 $builder_id The builder.
	 * @param Header_Configure|Footer_Configure $ability    Its configure ability.
	 */
	public function test_removing_the_last_component_leaves_an_object( string $builder_id, $ability ): void {
		$component = 'header' === $builder_id ? 'button_base' : 'footer-menu';
		$this->seed_layout( $builder_id, array( 'desktop' => array( 'main' => array( 'left' => array( array( 'id' => $component ) ) ) ) ) );

		$result = $ability->execute(
			array(
				'remove'  => array( array( 'component' => $component ) ),
				'dry_run' => true,
			)
		);
		$reply  = json_decode( wp_json_encode( $result ) );

		$this->assertEquals( new stdClass(), $reply->layout_summary->rows );
		$this->assertSame( array(), $reply->warnings );
	}

	/**
	 * The registered ability's reply passes WordPress' own output validation.
	 */
	public function test_the_reply_passes_output_validation(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9.' );
		}
		wp_set_current_user( 1 );

		$reply = wp_get_ability( 'neve/site-get-state' )->execute( array( 'sections' => Site_Get_State::ALL_SECTIONS ) );

		$this->assertIsArray( $reply );
		$this->assertSame( '{}', wp_json_encode( $reply['typography']['body_typeface'] ) );
	}
}
