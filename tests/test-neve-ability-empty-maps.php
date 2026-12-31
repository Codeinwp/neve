<?php
/**
 * Tests that abilities send an empty map as a JSON object and an empty list as a JSON array.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Main;
use Neve\Abilities\Appearance_Update;
use Neve\Abilities\Component_Settings;
use Neve\Abilities\Footer_Configure;
use Neve\Abilities\Header_Configure;
use Neve\Abilities\Header_List_Components;
use Neve\Abilities\Site_Get_State;
use Neve\Abilities\Site_Set_Theme_Mod;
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
	 * A filter on a builder section sees arrays, and what it returns is converted.
	 */
	public function test_a_section_filter_sees_an_empty_row_as_an_array(): void {
		$this->seed_layout( 'header', array( 'desktop' => array( 'top' => array( 'left' => array() ) ) ) );

		$seen = null;
		add_filter(
			'neve_ability_site_state_section',
			function ( array $data ) use ( &$seen ): array {
				$seen = $data['rows']['desktop']['top'];

				$data['rows']['desktop']['main'] = array( 'left' => array() );

				return $data;
			}
		);
		$rows = $this->state( 'header' )->header->rows;

		$this->assertSame( array(), $seen );
		$this->assertEquals( new stdClass(), $rows->desktop->top );
		$this->assertSame( array(), $rows->desktop->main->left );
	}

	/**
	 * An empty map inside a saved typeface is an object.
	 */
	public function test_an_empty_map_inside_a_typeface_is_an_object(): void {
		( new Appearance_Update() )->execute(
			array(
				'typography' => array(
					'element' => array(
						'target'     => 'body',
						'fontWeight' => '400',
						'lineHeight' => array(),
					),
				),
			)
		);

		$this->assertEquals(
			(object) array(
				'fontWeight' => '400',
				'lineHeight' => new stdClass(),
			),
			$this->state( 'typography' )->typography->body_typeface
		);
	}

	/**
	 * header-configure and header-list-components give an empty object setting as an object.
	 */
	public function test_an_empty_object_setting_is_an_object(): void {
		$this->seed_layout( 'header', array( 'desktop' => array( 'main' => array( 'left' => array( array( 'id' => 'button_base' ) ) ) ) ) );

		$configured = ( new Header_Configure() )->execute(
			array(
				'components' => array(
					array(
						'component' => 'button_base',
						'settings'  => array( 'style_setting' => array() ),
					),
				),
			)
		);
		$listed     = ( new Header_List_Components() )->execute(
			array(
				'builder'   => 'header',
				'component' => 'button_base',
			)
		);
		$values     = array_column( $listed['components'][0]['settings'], 'value', 'key' );

		$this->assertSame( '{}', wp_json_encode( $configured['components']['button_base']['style_setting'] ) );
		$this->assertSame( '{}', wp_json_encode( $values['style_setting'] ) );
	}

	/**
	 * A component setting whose default is a list keeps an empty list, unless it is declared as a map.
	 */
	public function test_a_list_setting_stays_a_list_unless_declared_a_map(): void {
		$setting = array_merge(
			Component_Settings::catalogue( 'button_base' )['style_setting'],
			array( 'default' => '[{"title":"One"}]' )
		);

		$this->assertSame( array(), Component_Settings::to_json_value( $setting, '[]' ) );

		add_filter( 'neve_ability_theme_mod_is_map', '__return_true' );

		$this->assertEquals( new stdClass(), Component_Settings::to_json_value( $setting, '[]' ) );
	}

	/**
	 * Keys a filter adds to site-set-theme-mod, and the JSON of their empty value.
	 *
	 * @return array<string, array{string, '{}'|'[]'}>
	 */
	public function theme_mods(): array {
		return array(
			'built in'                      => array( 'neve_form_fields_padding', '{}' ),
			'built in component setting'    => array( 'nav-icon_button_appearance', '{}' ),
			'Neve map'                      => array( 'neve_typeface_general', '{}' ),
			'Neve list'                     => array( 'neve_body_font_family_variants', '[]' ),
			'component map'                 => array( 'button_base_style_setting', '{}' ),
			'foreign key'                   => array( 'my_plugin_layout', '[]' ),
			'foreign key declared as a map' => array( 'my_plugin_options', '{}' ),
			'Neve key declared as a list'   => array( 'neve_child_theme_layout', '[]' ),
		);
	}

	/**
	 * site-set-theme-mod gives an empty map as an object and an empty list as a list, on "set" and on "get".
	 *
	 * @dataProvider theme_mods
	 *
	 * @param string    $key      Theme mod key.
	 * @param '{}'|'[]' $expected JSON of its empty value.
	 */
	public function test_an_empty_theme_mod_keeps_its_json_type( string $key, string $expected ): void {
		add_filter(
			'neve_abilities_theme_mod_allowlist',
			function ( array $keys ) use ( $key ): array {
				return array_merge( $keys, array( $key ) );
			}
		);
		add_filter(
			'neve_ability_theme_mod_is_map',
			function ( bool $is_map, string $key ): bool {
				$declared = array(
					'my_plugin_options'       => true,
					'neve_child_theme_layout' => false,
				);

				return isset( $declared[ $key ] ) ? $declared[ $key ] : $is_map;
			},
			10,
			2
		);

		foreach ( array( 'set', 'get' ) as $action ) {
			$reply = ( new Site_Set_Theme_Mod() )->execute(
				array(
					'action' => $action,
					'key'    => $key,
					'value'  => array(),
				)
			);

			$this->assertTrue( $reply['success'] );
			$this->assertSame( $expected, wp_json_encode( $reply['value'] ) );
		}
	}

	/**
	 * Fields a filter adds to a section are objects when the output schema declares them as maps, and lists otherwise.
	 */
	public function test_a_field_added_to_a_section_follows_its_declared_type(): void {
		add_filter(
			'neve_ability_site_state_section',
			function ( array $data, string $section ): array {
				return 'license' === $section ? array_merge( $data, array_fill_keys( array( 'map', 'nullable_map', 'list', 'undeclared' ), array() ) ) : $data;
			},
			10,
			2
		);
		add_filter(
			'neve_ability_output_schema',
			function ( array $schema, string $id ): array {
				if ( 'site-get-state' === $id ) {
					$schema['properties']['license']['properties'] = array(
						'map'          => array( 'type' => 'object' ),
						'nullable_map' => array( 'type' => array( 'object', 'null' ) ),
						'list'         => array( 'type' => 'array' ),
					);
				}

				return $schema;
			},
			10,
			2
		);

		$license = $this->state( 'license' )->license;

		$this->assertEquals( new stdClass(), $license->map );
		$this->assertEquals( new stdClass(), $license->nullable_map );
		$this->assertSame( array(), $license->list );
		$this->assertSame( array(), $license->undeclared );
	}

	/**
	 * Display fields a filter adds are objects or lists by their type.
	 *
	 * @dataProvider display_groups
	 *
	 * @param 'blog'|'single' $group The group.
	 */
	public function test_an_added_display_field_follows_its_type( string $group ): void {
		add_filter(
			'neve_ability_display_fields',
			function ( array $fields, string $filtered ) use ( $group ): array {
				return $group === $filtered ? array_merge(
					$fields,
					array(
						'devices' => array(
							'mod'  => 'my_plugin_devices',
							'type' => 'responsive_int',
						),
						'order'   => array(
							'mod'  => 'my_plugin_order',
							'type' => 'order',
						),
					)
				) : $fields;
			},
			10,
			2
		);
		set_theme_mod( 'my_plugin_devices', '{}' );
		set_theme_mod( 'my_plugin_order', '[]' );

		$state = $this->state( $group )->$group;

		$this->assertEquals( new stdClass(), $state->devices );
		$this->assertSame( array(), $state->order );
	}

	/**
	 * Display groups available without WooCommerce.
	 *
	 * @return array<string, array{'blog'|'single'}>
	 */
	public function display_groups(): array {
		return array(
			'blog'   => array( 'blog' ),
			'single' => array( 'single' ),
		);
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
