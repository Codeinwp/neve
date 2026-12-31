<?php
/**
 * Tests that header-configure and footer-configure change component settings
 * the way the Customizer does, and say what they did not do.
 *
 * @package neve
 */

use Neve\Abilities\Footer_Configure;
use Neve\Abilities\Header_Configure;
use Neve\Abilities\Header_List_Components;
use Neve\Abilities\Site_Get_State;
use HFG\Core\Builder\Abstract_Builder;
use HFG\Core\Components\Utility\SearchIconButton;
use HFG\Core\Settings\Defaults;
use HFG\Core\Settings\Manager as SettingsManager;
use HFG\Main;
use Neve\Abilities\Component_Settings;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveComponentSettingsAbility
 */
class TestNeveComponentSettingsAbility extends WP_UnitTestCase {

	const TOUCHED_MODS = array(
		'hfg_header_layout_v2',
		'hfg_footer_layout_v2',
		'button_base_link_setting',
		'button_base_text_setting',
		'button_base_new_tab',
		'button_base_component_padding',
		'custom_html_content',
		'custom_html_color',
		'custom_html_component_align',
		'header_search_placeholder',
		'header_search_button_appearance',
		'logo_max_width',
		'logo_show_title',
		'nav-icon_menu_label',
		'nav-icon_icon_size',
		'primary-menu_style',
		'logo_component_align',
		'header_search_icon_type',
		'header_palette_switch_dark_palette',
		'footer-menu_component_align',
		'neve_migrated_builders',
	);

	/**
	 * Place the button so its settings are shown.
	 */
	const PLACE_BUTTON = array(
		'component' => 'button_base',
		'row'       => 'main',
		'slot'      => 'right',
	);

	/**
	 * Layouts the builders had cached, put back after each test.
	 *
	 * @var array<string, array<mixed>>
	 */
	private $cached_layouts = array();

	/**
	 * Read theme mods uncached.
	 */
	public function set_up(): void {
		parent::set_up();

		foreach ( array( 'header', 'footer' ) as $builder_id ) {
			$this->cached_layouts[ $builder_id ] = $this->cached_layout()->getValue( Main::get_instance()->get_builder( $builder_id ) );
		}
		Mods::$no_cache = true;
	}

	/**
	 * Remove what the tests stored.
	 */
	public function tear_down(): void {
		foreach ( self::TOUCHED_MODS as $mod ) {
			remove_theme_mod( $mod );
		}
		foreach ( $this->cached_layouts as $builder_id => $layout ) {
			$this->cached_layout()->setValue( Main::get_instance()->get_builder( $builder_id ), $layout );
		}
		Mods::$no_cache = false;

		parent::tear_down();
	}

	/**
	 * Run header-configure with component settings.
	 *
	 * @param array<mixed> $components The "components" input.
	 * @param array<mixed> $extra      Other input.
	 * @return array<mixed>
	 */
	private function configure_header( array $components, array $extra = array() ) {
		return ( new Header_Configure() )->execute(
			array_merge(
				array(
					'place'      => array( self::PLACE_BUTTON ),
					'components' => $components,
				),
				$extra
			)
		);
	}

	/**
	 * The HFG settings registry, to put back after a test registers settings of its own.
	 *
	 * @return array<string, array{0: ReflectionProperty, 1: mixed}>
	 */
	private function save_registry(): array {
		$registry = array();
		foreach ( array( 'settings', 'groups', 'tabs' ) as $name ) {
			$property = new ReflectionProperty( SettingsManager::class, $name );
			$property->setAccessible( true );
			$registry[ $name ] = array( $property, $property->getValue() );
		}

		return $registry;
	}

	/**
	 * Put the HFG settings registry back.
	 *
	 * @param array<string, array{0: ReflectionProperty, 1: mixed}> $registry From save_registry().
	 */
	private function restore_registry( array $registry ): void {
		foreach ( $registry as $saved ) {
			$saved[0]->setValue( null, $saved[1] );
		}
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
	 * Save a layout with a component on both devices, beside another one on desktop.
	 *
	 * @param 'header'|'footer' $builder_id The builder.
	 * @param string            $component  Component id.
	 */
	private function seed_layout( string $builder_id, string $component ): void {
		$layout = array(
			'desktop' => array( 'main' => array( 'left' => array( array( 'id' => $component ), array( 'id' => 'other' ) ) ) ),
			'mobile'  => array( 'main' => array( 'left' => array( array( 'id' => $component ) ) ) ),
		);

		set_theme_mod( 'hfg_' . $builder_id . '_layout_v2', wp_json_encode( $layout ) );
		$this->cached_layout()->setValue( Main::get_instance()->get_builder( $builder_id ), $layout );
	}

	/**
	 * The layout saved for a builder.
	 *
	 * @param 'header'|'footer' $builder_id The builder.
	 * @return array<string, array<string, array<string, list<array{id: string}>>>>
	 */
	private function saved_layout( string $builder_id ): array {
		return json_decode( get_theme_mod( 'hfg_' . $builder_id . '_layout_v2' ), true );
	}

	/**
	 * A "place" entry for the center of the bottom desktop row.
	 *
	 * @param string $component Component id.
	 * @return array{component: string, row: 'bottom', slot: 'center'}
	 */
	private function placement( string $component ): array {
		return array(
			'component' => $component,
			'row'       => 'bottom',
			'slot'      => 'center',
		);
	}

	/**
	 * The button's link, text and new-tab setting are stored as the Customizer stores them.
	 */
	public function test_button_settings_are_saved_as_the_customizer_saves_them(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array(
						'link_setting' => 'https://example.com/contact?a=1&b=2',
						'text_setting' => 'Don\'t wait',
						'new_tab'      => true,
					),
				),
			)
		);

		$this->assertSame( wp_filter_nohtml_kses( 'https://example.com/contact?a=1&b=2' ), get_theme_mod( 'button_base_link_setting' ) );
		$this->assertSame( wp_filter_nohtml_kses( 'Don\'t wait' ), get_theme_mod( 'button_base_text_setting' ) );
		$this->assertSame( 1, get_theme_mod( 'button_base_new_tab' ) );
		$this->assertSame( 'Don\'t wait', $result['components']['button_base']['text_setting'] );
		$this->assertTrue( $result['components']['button_base']['new_tab'] );
		$this->assertSame( array(), $result['warnings'] );
	}

	/**
	 * Custom HTML keeps allowed markup, and the reply names a value the theme changed on save.
	 */
	public function test_custom_html_is_sanitized_and_a_changed_value_is_named(): void {
		$sent   = '<p><strong>Call us</strong></p><script>alert(1)</script>';
		$result = $this->configure_header(
			array(
				array(
					'component' => 'custom_html',
					'settings'  => array( 'content' => $sent ),
				),
			),
			array(
				'place' => array(
					array(
						'component' => 'custom_html',
						'row'       => 'top',
						'slot'      => 'left',
					),
				),
			)
		);

		// wp_kses_post() keeps the script's text up to WordPress 7.1 and drops it from 7.2.
		$this->assertSame( wp_kses_post( $sent ), get_theme_mod( 'custom_html_content' ) );
		$this->assertStringStartsWith( '<p><strong>Call us</strong></p>', get_theme_mod( 'custom_html_content' ) );
		$this->assertStringNotContainsString( '<script', get_theme_mod( 'custom_html_content' ) );
		$this->assertSame( array( 'The theme changed "components.custom_html.content" when saving it; "components" in the reply holds the saved value.' ), $result['warnings'] );
	}

	/**
	 * An object setting is merged into its current value: only the keys sent change.
	 */
	public function test_object_settings_merge_into_the_current_value(): void {
		$this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array( 'component_padding' => array( 'desktop' => array( 'top' => 20 ) ) ),
				),
			)
		);

		$padding = get_theme_mod( 'button_base_component_padding' );
		$this->assertSame( 20, $padding['desktop']['top'] );
		$this->assertSame( 12, $padding['desktop']['right'] );
		$this->assertSame( 8, $padding['mobile']['top'] );
	}

	/**
	 * A setting stored as JSON text takes an object and is stored as JSON text, merged.
	 */
	public function test_a_json_setting_takes_an_object(): void {
		$this->configure_header(
			array(
				array(
					'component' => 'logo',
					'settings'  => array( 'max_width' => array( 'desktop' => 200 ) ),
				),
			)
		);

		$stored = json_decode( get_theme_mod( 'logo_max_width' ), true );
		$this->assertEquals( 200, $stored['desktop'] );
		$this->assertEquals( 120, $stored['mobile'] );

		$result = $this->configure_header(
			array(
				array(
					'component' => 'logo',
					'settings'  => array( 'max_width' => '{"mobile":90}' ),
				),
			)
		);

		$stored = json_decode( get_theme_mod( 'logo_max_width' ), true );
		$this->assertEquals( 200, $stored['desktop'] );
		$this->assertEquals( 90, $stored['mobile'] );
		$this->assertSame( array(), $result['warnings'] );
	}

	/**
	 * Two entries for one object setting in one call both apply, though Neve caches theme mods for the request.
	 */
	public function test_two_entries_for_one_setting_in_one_call_keep_both(): void {
		Mods::$no_cache = false;
		Mods::get( 'button_base_component_padding' );

		$this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array( 'component_padding' => array( 'desktop' => array( 'top' => 30 ) ) ),
				),
				array(
					'component' => 'button_base',
					'settings'  => array( 'component_padding' => array( 'desktop' => array( 'right' => 40 ) ) ),
				),
			)
		);

		$stored = get_theme_mod( 'button_base_component_padding' );
		$this->assertEquals( 30, $stored['desktop']['top'] );
		$this->assertEquals( 40, $stored['desktop']['right'] );
	}

	/**
	 * In a dry run, which stores nothing, a later entry for the same object setting still builds on the earlier one.
	 */
	public function test_a_dry_run_keeps_every_entry_for_one_setting(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array( 'component_padding' => array( 'desktop' => array( 'top' => 30 ) ) ),
				),
				array(
					'component' => 'button_base',
					'settings'  => array( 'component_padding' => array( 'desktop' => array( 'right' => 40 ) ) ),
				),
			),
			array( 'dry_run' => true )
		);

		$reply = $result['components']['button_base']['component_padding'];
		$this->assertEquals( 30, $reply['desktop']['top'] );
		$this->assertEquals( 40, $reply['desktop']['right'] );
		$this->assertFalse( get_theme_mod( 'button_base_component_padding' ) );
	}

	/**
	 * A number setting takes a number, not numeric text.
	 */
	public function test_a_number_setting_takes_a_number(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'nav-icon',
					'settings'  => array( 'icon_size' => '20' ),
				),
			)
		);
		$this->assertFalse( get_theme_mod( 'nav-icon_icon_size' ) );
		$this->assertContains( 'Invalid value for "components.nav-icon.icon_size".', $result['warnings'] );

		$this->configure_header(
			array(
				array(
					'component' => 'nav-icon',
					'settings'  => array( 'icon_size' => 20 ),
				),
			)
		);
		$this->assertSame( 20, get_theme_mod( 'nav-icon_icon_size' ) );
	}

	/**
	 * An object part of another shape than the setting's is refused: the theme's CSS would print an array on every page view.
	 */
	public function test_object_parts_of_another_shape_are_refused(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array(
						'component_padding' => array( 'desktop' => array( 'top' => array( 'x' => 1 ) ) ),
						'style_setting'     => array( 'borderRadius' => array( 'top' => array( 1 ) ) ),
					),
				),
				array(
					'component' => 'primary-menu',
					'settings'  => array(
						'component_typeface' => array( 'fontSize' => array( 'desktop' => array( 'a' => array() ) ) ),
					),
				),
			)
		);

		$this->assertFalse( get_theme_mod( 'button_base_component_padding' ) );
		$this->assertFalse( get_theme_mod( 'button_base_style_setting' ) );
		$this->assertFalse( get_theme_mod( 'primary-menu_component_typeface' ) );
		$this->assertSame(
			array(
				'Invalid value for "components.button_base.component_padding".',
				'Invalid value for "components.button_base.style_setting".',
				'Invalid value for "components.primary-menu.component_typeface".',
			),
			$result['warnings']
		);
	}

	/**
	 * A setting whose sanitizer answers WP_Error (as neve_sanitize_background does) or throws is refused, not saved and not fatal.
	 */
	public function test_a_setting_whose_sanitizer_fails_is_refused(): void {
		$registry = $this->save_registry();

		try {
			SettingsManager::get_instance()->add(
				array(
					'id'                => 'test_background',
					'group'             => 'button_base',
					'tab'               => SettingsManager::TAB_STYLE,
					'sanitize_callback' => 'neve_sanitize_background',
					'default'           => array( 'type' => 'color' ),
				)
			);
			SettingsManager::get_instance()->add(
				array(
					'id'                => 'test_throws',
					'group'             => 'button_base',
					'tab'               => SettingsManager::TAB_STYLE,
					'sanitize_callback' => static function () {
						throw new RuntimeException( 'Unexpected value.' );
					},
				)
			);

			$result = $this->configure_header(
				array(
					array(
						'component' => 'button_base',
						'settings'  => array(
							'test_background' => array( 'type' => 'gradient' ),
							'test_throws'     => 'x',
						),
					),
				)
			);
		} finally {
			$this->restore_registry( $registry );
		}

		$this->assertFalse( get_theme_mod( 'button_base_test_background' ) );
		$this->assertFalse( get_theme_mod( 'button_base_test_throws' ) );
		$this->assertSame(
			array(
				'Invalid value for "components.button_base.test_background".',
				'Invalid value for "components.button_base.test_throws".',
			),
			$result['warnings']
		);
	}

	/**
	 * Colors go through the abilities' color check, and nothing that could close a CSS declaration is saved.
	 */
	public function test_colors_and_css_breaking_values_are_refused(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'custom_html',
					'settings'  => array( 'color' => '#222;}body{background:lime}/*' ),
				),
				array(
					'component' => 'primary-menu',
					'settings'  => array( 'style' => 'style-plain;}body{' ),
				),
			)
		);

		$this->assertFalse( get_theme_mod( 'custom_html_color' ) );
		$this->assertContains( 'Invalid value for "components.custom_html.color".', $result['warnings'] );

		$this->configure_header(
			array(
				array(
					'component' => 'custom_html',
					'settings'  => array( 'color' => '#ff0000' ),
				),
			)
		);
		$this->assertSame( '#ff0000', get_theme_mod( 'custom_html_color' ) );
	}

	/**
	 * A choice outside the setting's choices, or a value of the wrong type, is named and not saved.
	 */
	public function test_choices_and_types_are_checked(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'header_search',
					'settings'  => array(
						'button_appearance' => 'big_button',
						'placeholder'       => array( 'Search' ),
					),
				),
				array(
					'component' => 'custom_html',
					'settings'  => array( 'component_align' => array( 'desktop' => 'middle' ) ),
				),
				array(
					'component' => 'button_base',
					'settings'  => array( 'new_tab' => 'yes' ),
				),
			)
		);

		foreach ( array( 'header_search_button_appearance', 'header_search_placeholder', 'custom_html_component_align', 'button_base_new_tab' ) as $mod ) {
			$this->assertFalse( get_theme_mod( $mod ), $mod );
		}
		$this->assertContains( 'Invalid value for "components.header_search.button_appearance".', $result['warnings'] );
		$this->assertContains( 'Invalid value for "components.header_search.placeholder".', $result['warnings'] );
		$this->assertContains( 'Invalid value for "components.custom_html.component_align".', $result['warnings'] );
		$this->assertContains( 'Invalid value for "components.button_base.new_tab".', $result['warnings'] );
	}

	/**
	 * Options kept by radio buttons named for a set (in the Customizer script) and by inline selects are listed and enforced.
	 */
	public function test_options_of_every_control_are_enforced(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'header_search',
					'settings'  => array( 'icon_type' => 'bogus' ),
				),
				array(
					'component' => 'primary-menu',
					'settings'  => array( 'style' => 'style-plain extra-class' ),
				),
				array(
					'component' => 'header_palette_switch',
					'settings'  => array( 'dark_palette' => 'bogus' ),
				),
			)
		);
		foreach ( array( 'header_search_icon_type', 'primary-menu_style', 'header_palette_switch_dark_palette' ) as $mod ) {
			$this->assertFalse( get_theme_mod( $mod ), $mod );
		}
		$this->assertContains( 'Invalid value for "components.header_search.icon_type".', $result['warnings'] );
		$this->assertContains( 'Invalid value for "components.primary-menu.style".', $result['warnings'] );
		$this->assertContains( 'Invalid value for "components.header_palette_switch.dark_palette".', $result['warnings'] );

		$this->configure_header(
			array(
				array(
					'component' => 'header_search',
					'settings'  => array( 'icon_type' => 'hfgs-icon-style-3' ),
				),
				array(
					'component' => 'header_palette_switch',
					'settings'  => array( 'dark_palette' => 'base' ),
				),
			)
		);
		$this->assertSame( 'hfgs-icon-style-3', get_theme_mod( 'header_search_icon_type' ) );
		$this->assertSame( 'base', get_theme_mod( 'header_palette_switch_dark_palette' ) );

		$catalogue = Component_Settings::catalogue( 'primary-menu' );
		$this->assertSame( array( 'style-plain', 'style-full-height', 'style-border-bottom', 'style-border-top' ), $catalogue['style']['choices'] );
		$this->assertSame( array( 'default', 'donner', 'dots', 'wave' ), Component_Settings::catalogue( 'nav-icon' )['menu_icon']['choices'] );
	}

	/**
	 * The radio options kept here are the ones the Customizer script offers, set for set.
	 */
	public function test_radio_choices_match_the_customizer_script(): void {
		$script = file_get_contents( dirname( __DIR__ ) . '/assets/apps/customizer-controls/src/radio-buttons/RadioButtonsComponent.js' );
		$this->assertNotFalse( $script );
		preg_match_all( "/^\t{3}case '(\w+)':\n\t{4}return \{\n(.*?)\n\t{4}\};/ms", $script, $cases, PREG_SET_ORDER );

		$constants = array(
			'defaultIconKey' => SearchIconButton::DEFAULT_ICON,
			'customIconKey'  => SearchIconButton::CUSTOM_ICON,
		);
		$script_choices = array();
		foreach ( $cases as $case ) {
			preg_match_all( "/^\t{5}(?:'([^']+)'|(\w+)|\[NeveReactCustomize\.constants\.HFGSearch\.(\w+)\]): \{/m", $case[2], $keys, PREG_SET_ORDER );
			foreach ( $keys as $key ) {
				$script_choices[ $case[1] ][] = isset( $key[3] ) ? $constants[ $key[3] ] : ( '' !== $key[1] ? $key[1] : $key[2] );
			}
		}

		$this->assertSame( Component_Settings::RADIO_CHOICES, $script_choices );
	}

	/**
	 * Radio buttons named for a set this ability does not know are not offered, rather than written unchecked.
	 */
	public function test_radio_buttons_of_an_unknown_set_are_not_offered(): void {
		$registry = $this->save_registry();

		try {
			SettingsManager::get_instance()->add(
				array(
					'id'                => 'test_icon',
					'group'             => 'button_base',
					'tab'               => SettingsManager::TAB_GENERAL,
					'type'              => '\\Neve\\Customizer\\Controls\\React\\Radio_Buttons',
					'sanitize_callback' => 'wp_filter_nohtml_kses',
					'default'           => 'one',
					'options'           => array( 'is_for' => 'new_set' ),
				)
			);

			$catalogue = Component_Settings::catalogue( 'button_base' );
			$result    = $this->configure_header(
				array(
					array(
						'component' => 'button_base',
						'settings'  => array( 'test_icon' => 'anything' ),
					),
				)
			);
		} finally {
			$this->restore_registry( $registry );
		}

		$this->assertArrayNotHasKey( 'test_icon', $catalogue );
		$this->assertFalse( get_theme_mod( 'button_base_test_icon' ) );
		$this->assertSame( array( 'Unknown setting "test_icon" of component "button_base"; skipped. header-list-components lists its settings.' ), $result['warnings'] );
	}

	/**
	 * Radio buttons whose control saves a custom icon beside its value (Neve Pro's palette switch) take "custom", and the
	 * custom icon is a setting of its own; without that companion "custom" is refused.
	 */
	public function test_a_custom_icon_is_offered_only_where_the_control_saves_one(): void {
		$registry = $this->save_registry();
		// As neve_kses_svg() writes it, so the save changes nothing.
		$svg      = '<svg viewbox="0 0 10 10"><path d="M0 0h10v10z" /></svg>';

		try {
			$manager = SettingsManager::get_instance();
			$manager->add(
				array(
					'id'                => 'plain_icon',
					'group'             => 'button_base',
					'tab'               => SettingsManager::TAB_GENERAL,
					'type'              => '\\Neve\\Customizer\\Controls\\React\\Radio_Buttons',
					'sanitize_callback' => 'wp_filter_nohtml_kses',
					'default'           => 'contrast',
					'options'           => array( 'is_for' => 'palette_switch' ),
				)
			);
			$manager->add(
				array(
					'id'                => 'own_icon',
					'group'             => 'button_base',
					'tab'               => SettingsManager::TAB_GENERAL,
					'type'              => '\\Neve\\Customizer\\Controls\\React\\Radio_Buttons',
					'sanitize_callback' => 'wp_filter_nohtml_kses',
					'default'           => 'contrast',
					'options'           => array( 'is_for' => 'palette_switch' ),
					'settings'          => array(
						'default' => 'button_base_own_icon',
						'custom'  => 'button_base_own_icon_custom',
					),
					'setting_custom'    => array(
						'transport'         => 'postbutton_base',
						'sanitize_callback' => 'neve_kses_svg',
						'default'           => '',
					),
				)
			);

			$catalogue = Component_Settings::catalogue( 'button_base' );
			$result    = $this->configure_header(
				array(
					array(
						'component' => 'button_base',
						'settings'  => array(
							'plain_icon'      => 'custom',
							'own_icon'        => 'custom',
							'own_icon_custom' => $svg,
						),
					),
				)
			);
			$stored = array(
				'plain_icon'      => get_theme_mod( 'button_base_plain_icon' ),
				'own_icon'        => get_theme_mod( 'button_base_own_icon' ),
				'own_icon_custom' => get_theme_mod( 'button_base_own_icon_custom' ),
			);
		} finally {
			$this->restore_registry( $registry );
			foreach ( array( 'button_base_plain_icon', 'button_base_own_icon', 'button_base_own_icon_custom' ) as $mod ) {
				remove_theme_mod( $mod );
			}
		}

		$this->assertNotContains( 'custom', $catalogue['plain_icon']['choices'] );
		$this->assertContains( 'custom', $catalogue['own_icon']['choices'] );
		$this->assertSame( 'button_base_own_icon_custom', $catalogue['own_icon_custom']['id'] );
		$this->assertSame( 'neve_kses_svg', $catalogue['own_icon_custom']['callback'] );
		$this->assertFalse( $stored['plain_icon'] );
		$this->assertSame( 'custom', $stored['own_icon'] );
		$this->assertSame( $svg, $stored['own_icon_custom'] );
		$this->assertSame( array( 'Invalid value for "components.button_base.plain_icon".' ), $result['warnings'] );
	}

	/**
	 * On a site that kept the legacy builder, whose schema makes the alignment default one word, alignment still takes an object.
	 */
	public function test_alignment_takes_an_object_on_the_legacy_builder(): void {
		$registry = $this->save_registry();
		set_theme_mod( 'neve_migrated_builders', false );
		new Defaults();

		try {
			foreach ( Main::get_instance()->get_builders()['header']->get_components() as $component ) {
				if ( 'logo' === $component->get_id() ) {
					$component->define_settings();
				}
			}
			$legacy_default = SettingsManager::get_instance()->get_setting( 'logo_component_align' )['default'];

			$result = $this->configure_header(
				array(
					array(
						'component' => 'logo',
						'settings'  => array( 'component_align' => array( 'desktop' => 'center' ) ),
					),
				)
			);
		} finally {
			remove_theme_mod( 'neve_migrated_builders' );
			new Defaults();
			$this->restore_registry( $registry );
		}

		$this->assertIsString( $legacy_default );
		$this->assertSame( 'center', get_theme_mod( 'logo_component_align' )['desktop'] );
		$this->assertNotContains( 'Invalid value for "components.logo.component_align".', $result['warnings'] );
	}

	/**
	 * Unknown components and keys, Customizer-only controls and keys another ability owns are named and skipped.
	 */
	public function test_what_cannot_be_set_here_is_named(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'no_such_component',
					'settings'  => array( 'text' => 'x' ),
				),
				array(
					'component' => 'primary-menu',
					'settings'  => array(
						'no_such_key' => 'x',
						'shortcut'    => 'x',
					),
				),
				array(
					'component' => 'logo',
					'settings'  => array( 'show_title' => false ),
				),
				array(
					'component' => 'nav-icon',
					'settings'  => array( 'menu_label' => 'Menu' ),
				),
			)
		);

		$this->assertFalse( get_theme_mod( 'logo_show_title' ) );
		$this->assertFalse( get_theme_mod( 'nav-icon_menu_label' ) );
		$this->assertSame(
			array(
				'Unknown component "no_such_component"; skipped.',
				'Unknown setting "no_such_key" of component "primary-menu"; skipped. header-list-components lists its settings.',
				'Unknown setting "shortcut" of component "primary-menu"; skipped. header-list-components lists its settings.',
				'"show_title" is set with neve/appearance-update (identity.display_site_title); skipped.',
				'"menu_label" is set with neve/site-set-theme-mod; skipped.',
			),
			$result['warnings']
		);
		$this->assertArrayNotHasKey( 'components', $result );
	}

	/**
	 * A setting of a component that is not placed is saved, and the reply says it does not show.
	 */
	public function test_warns_when_the_component_is_not_placed(): void {
		$result = ( new Header_Configure() )->execute(
			array(
				'remove'     => array( array( 'component' => 'header_search' ) ),
				'components' => array(
					array(
						'component' => 'header_search',
						'settings'  => array( 'placeholder' => 'Find a recipe' ),
					),
				),
			)
		);

		$this->assertSame( 'Find a recipe', get_theme_mod( 'header_search_placeholder' ) );
		$this->assertSame( array( 'Component "header_search" is not placed, so its settings do not show. Place it with "place".' ), $result['warnings'] );

		// The mobile sidebar is a flat list of components: one placed only there is placed.
		$result = ( new Header_Configure() )->execute(
			array(
				'place'      => array(
					array(
						'component' => 'custom_html',
						'device'    => 'mobile',
						'row'       => 'mobile-sidebar',
						'slot'      => 'left',
					),
				),
				'components' => array(
					array(
						'component' => 'custom_html',
						'settings'  => array( 'content' => 'Open daily' ),
					),
				),
			)
		);

		$this->assertSame( 'Open daily', get_theme_mod( 'custom_html_content' ) );
		$this->assertSame( array(), $result['warnings'] );
	}

	/**
	 * A dry run reports the settings it would save and saves nothing.
	 */
	public function test_dry_run_saves_nothing(): void {
		$result = $this->configure_header(
			array(
				array(
					'component' => 'button_base',
					'settings'  => array( 'text_setting' => 'Contact us' ),
				),
			),
			array( 'dry_run' => true )
		);

		$this->assertSame( 'Contact us', $result['components']['button_base']['text_setting'] );
		$this->assertFalse( get_theme_mod( 'button_base_text_setting' ) );
	}

	/**
	 * footer-configure changes footer component settings the same way.
	 */
	public function test_footer_component_settings(): void {
		$result = ( new Footer_Configure() )->execute(
			array(
				'place'      => array(
					array(
						'component' => 'footer-menu',
						'row'       => 'main',
						'slot'      => 'left',
					),
				),
				'components' => array(
					array(
						'component' => 'footer-menu',
						'settings'  => array( 'component_align' => array( 'desktop' => 'center' ) ),
					),
				),
			)
		);

		$align = get_theme_mod( 'footer-menu_component_align' );
		$this->assertSame( 'center', $align['desktop'] );
		$this->assertSame( 'left', $align['mobile'] );
		$this->assertSame( array(), $result['warnings'] );
	}

	/**
	 * Both configure abilities, with a component of their builder and one of its settings.
	 *
	 * @return array<string, array{0: Header_Configure|Footer_Configure, 1: 'header'|'footer', 2: string, 3: array<string, mixed>}>
	 */
	public function configure_abilities(): array {
		return array(
			'header' => array( new Header_Configure(), 'header', 'button_base', array( 'text_setting' => 'Contact us' ) ),
			'footer' => array( new Footer_Configure(), 'footer', 'footer-menu', array( 'component_align' => array( 'desktop' => 'center' ) ) ),
		);
	}

	/**
	 * A component in both "remove" and "place" is moved: it leaves every other place and stays in the new one.
	 *
	 * @dataProvider configure_abilities
	 *
	 * @param Header_Configure|Footer_Configure $ability    The ability.
	 * @param 'header'|'footer'                 $builder_id Its builder.
	 * @param string                            $component  Component id.
	 * @param array<string, mixed>              $settings   Settings of the component.
	 */
	public function test_a_component_removed_and_placed_in_one_call_is_moved( $ability, string $builder_id, string $component, array $settings ): void {
		$this->seed_layout( $builder_id, $component );

		$result = $ability->execute(
			array(
				'place'      => array( $this->placement( $component ) ),
				'remove'     => array( array( 'component' => $component ) ),
				'components' => array(
					array(
						'component' => $component,
						'settings'  => $settings,
					),
				),
			)
		);

		$this->assertSame( array(), $result['warnings'] );
		$this->assertSame(
			array(
				'desktop' => array(
					'main'   => array( 'left' => array( 'other' ) ),
					'bottom' => array( 'center' => array( $component ) ),
				),
			),
			$result['layout_summary']['rows']
		);
		$saved = $this->saved_layout( $builder_id );
		$this->assertSame( array( array( 'id' => $component ) ), $saved['desktop']['bottom']['center'] );
		$this->assertSame( array( array( 'id' => 'other' ) ), $saved['desktop']['main']['left'] );
		$this->assertSame( array(), $saved['mobile']['main']['left'] );
	}

	/**
	 * A removal limited to the device of the placement leaves the other device alone; what is only removed is gone, and an unknown component is skipped.
	 *
	 * @dataProvider configure_abilities
	 *
	 * @param Header_Configure|Footer_Configure $ability    The ability.
	 * @param 'header'|'footer'                 $builder_id Its builder.
	 * @param string                            $component  Component id.
	 */
	public function test_a_component_moved_on_one_device_stays_on_the_other( $ability, string $builder_id, string $component ): void {
		$this->seed_layout( $builder_id, $component );

		$result = $ability->execute(
			array(
				'place'  => array( $this->placement( $component ), $this->placement( 'no_such_component' ) ),
				'remove' => array(
					array(
						'component' => $component,
						'device'    => 'desktop',
					),
					array( 'component' => 'other' ),
				),
			)
		);

		$this->assertSame( array( 'Unknown component "no_such_component"; skipped.' ), $result['warnings'] );
		$saved = $this->saved_layout( $builder_id );
		$this->assertSame( array( array( 'id' => $component ) ), $saved['desktop']['bottom']['center'] );
		$this->assertSame( array(), $saved['desktop']['main']['left'] );
		$this->assertSame( array( array( 'id' => $component ) ), $saved['mobile']['main']['left'] );
	}

	/**
	 * A dry run shows the move and saves nothing.
	 *
	 * @dataProvider configure_abilities
	 *
	 * @param Header_Configure|Footer_Configure $ability    The ability.
	 * @param 'header'|'footer'                 $builder_id Its builder.
	 * @param string                            $component  Component id.
	 */
	public function test_a_dry_run_shows_the_move( $ability, string $builder_id, string $component ): void {
		$this->seed_layout( $builder_id, $component );
		$before = $this->saved_layout( $builder_id );

		$result = $ability->execute(
			array(
				'place'   => array( $this->placement( $component ) ),
				'remove'  => array( array( 'component' => $component ) ),
				'dry_run' => true,
			)
		);

		$this->assertSame( array( 'center' => array( $component ) ), $result['layout_summary']['rows']['desktop']['bottom'] );
		$this->assertSame( $before, $this->saved_layout( $builder_id ) );
	}

	/**
	 * A second call in the same request builds on what the first one saved, and the abilities that report the layout see both.
	 *
	 * @dataProvider configure_abilities
	 *
	 * @param Header_Configure|Footer_Configure $ability    The ability.
	 * @param 'header'|'footer'                 $builder_id Its builder.
	 * @param string                            $component  Component id.
	 */
	public function test_two_calls_in_one_request_keep_both_placements( $ability, string $builder_id, string $component ): void {
		$other = 'header' === $builder_id ? 'custom_html' : 'footer-one-widgets';
		$this->seed_layout( $builder_id, $component );
		// Theme mods are cached outside of tests.
		Mods::$no_cache = false;
		Main::get_instance()->get_builder( $builder_id )->get_layout_data();

		$ability->execute( array( 'place' => array( $this->placement( $component ) ) ) );
		$ability->execute( array( 'place' => array( $this->placement( $other ) ) ) );

		$expected = array( $component, $other );
		$this->assertSame( $expected, array_column( $this->saved_layout( $builder_id )['desktop']['bottom']['center'], 'id' ) );

		$state = ( new Site_Get_State() )->execute( array( 'sections' => array( $builder_id ) ) );
		$this->assertSame( $expected, $state[ $builder_id ]['rows']['desktop']['bottom']['center'] );

		$listed = ( new Header_List_Components() )->execute(
			array(
				'builder'   => $builder_id,
				'component' => $other,
			)
		);
		$this->assertNotEmpty( $listed['components'][0]['currently_placed'] );
		$this->assertFalse( Mods::$no_cache );
	}

	/**
	 * A mobile sidebar placement replaces the component on mobile only, whatever device is sent.
	 */
	public function test_a_mobile_sidebar_placement_keeps_the_desktop_one(): void {
		$this->seed_layout( 'header', 'button_base' );

		$result = ( new Header_Configure() )->execute(
			array(
				'place' => array(
					$this->placement( 'button_base' ),
					array(
						'component' => 'button_base',
						'row'       => 'mobile-sidebar',
						'slot'      => 'left',
					),
				),
			)
		);

		$this->assertSame(
			array(
				'desktop' => array(
					'main'   => array( 'left' => array( 'other' ) ),
					'bottom' => array( 'center' => array( 'button_base' ) ),
				),
				'mobile'  => array( 'sidebar' => array( 'button_base' ) ),
			),
			$result['layout_summary']['rows']
		);
	}

	/**
	 * header-list-components lists each component's settings, with choices and the ability that owns a key, and values for one component.
	 */
	public function test_list_components_lists_the_settings(): void {
		set_theme_mod( 'button_base_text_setting', 'Book now' );
		set_theme_mod( 'button_base_new_tab', false );

		$header = ( new Header_List_Components() )->execute( array( 'builder' => 'header' ) );
		$by_id  = array_column( $header['components'], 'settings', 'id' );

		$button = array_column( $by_id['button_base'], null, 'key' );
		$this->assertArrayNotHasKey( 'value', $button['text_setting'] );

		$one = ( new Header_List_Components() )->execute(
			array(
				'builder'   => 'header',
				'component' => 'button_base',
			)
		);
		$this->assertCount( 1, $one['components'] );
		$values = array_column( $one['components'][0]['settings'], 'value', 'key' );
		$this->assertSame( 'Book now', $values['text_setting'] );
		// Saved with its default value, and not saved at all.
		$this->assertFalse( $values['new_tab'] );
		$this->assertNull( $values['link_setting'] );
		$this->assertNull( $values['style_setting'] );

		$unknown = ( new Header_List_Components() )->execute(
			array(
				'builder'   => 'header',
				'component' => 'no_such_component',
			)
		);
		$this->assertWPError( $unknown );
		$this->assertSame( 'string', $button['text_setting']['type'] );
		$this->assertSame( 'boolean', $button['new_tab']['type'] );
		$this->assertSame( 'object', $button['component_padding']['type'] );

		$search = array_column( $by_id['header_search'], null, 'key' );
		$this->assertSame( array( 'icon_button', 'text_button' ), $search['button_appearance']['choices'] );

		$logo = array_column( $by_id['logo'], null, 'key' );
		$this->assertSame( 'neve/appearance-update (identity.display_site_title)', $logo['show_title']['set_with'] );

		$menu = array_column( $by_id['primary-menu'], null, 'key' );
		$this->assertArrayNotHasKey( 'shortcut', $menu );

		$footer = ( new Header_List_Components() )->execute( array( 'builder' => 'footer' ) );
		$this->assertNotEmpty( array_column( $footer['components'], 'settings', 'id' )['footer-menu'] );
	}

	/**
	 * Through the Abilities API, a "place" item or a "components" item with an undeclared key is refused and nothing is saved.
	 */
	public function test_the_abilities_api_refuses_undeclared_item_keys(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( array( 'neve/header-configure', 'neve/footer-configure' ) as $name ) {
			$ability = wp_get_ability( $name );
			$this->assertNotNull( $ability, $name );

			$place = $ability->execute(
				array(
					'place' => array(
						array(
							'component' => 'button_base',
							'row'       => 'main',
							'slot'      => 'right',
							'link'      => 'https://example.com/contact',
						),
					),
				)
			);
			$this->assertWPError( $place, $name );
			$this->assertSame( 'ability_invalid_input', $place->get_error_code(), $name );

			$components = $ability->execute(
				array(
					'components' => array(
						array(
							'component' => 'button_base',
							'link'      => 'https://example.com/contact',
							'settings'  => array(),
						),
					),
				)
			);
			$this->assertWPError( $components, $name );
		}

		$this->assertFalse( get_theme_mod( 'hfg_header_layout_v2' ) );
		$this->assertFalse( get_theme_mod( 'hfg_footer_layout_v2' ) );
	}

	/**
	 * Through the Abilities API, the reply passes the ability's own output schema.
	 */
	public function test_the_abilities_api_accepts_the_reply(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( array( 'button_base', 'logo', 'primary-menu', 'header_search_responsive' ) as $component ) {
			$list = wp_get_ability( 'neve/header-list-components' )->execute(
				array(
					'builder'   => 'header',
					'component' => $component,
				)
			);
			$this->assertIsArray( $list, $component );
		}

		$configure = wp_get_ability( 'neve/header-configure' )->execute(
			array(
				'place'      => array( self::PLACE_BUTTON ),
				'components' => array(
					array(
						'component' => 'button_base',
						'settings'  => array( 'text_setting' => 'Contact us' ),
					),
				),
			)
		);
		$this->assertIsArray( $configure );
		$this->assertSame( 'Contact us', $configure['components']['button_base']['text_setting'] );
	}
}
