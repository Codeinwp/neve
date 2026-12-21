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
use HFG\Core\Settings\Manager as SettingsManager;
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
		'primary-menu_style',
		'footer-menu_component_align',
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
	 * Read theme mods uncached.
	 */
	public function set_up(): void {
		parent::set_up();

		Mods::$no_cache = true;
	}

	/**
	 * Remove what the tests stored.
	 */
	public function tear_down(): void {
		foreach ( self::TOUCHED_MODS as $mod ) {
			remove_theme_mod( $mod );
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
		$registry = array();
		foreach ( array( 'settings', 'groups', 'tabs' ) as $name ) {
			$registry[ $name ] = new ReflectionProperty( SettingsManager::class, $name );
			$registry[ $name ]->setAccessible( true );
			$registry[ $name ] = array( $registry[ $name ], $registry[ $name ]->getValue() );
		}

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
			foreach ( $registry as $saved ) {
				$saved[0]->setValue( null, $saved[1] );
			}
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
	 * header-list-components lists each component's settings, with choices and the ability that owns a key, and values for one component.
	 */
	public function test_list_components_lists_the_settings(): void {
		set_theme_mod( 'button_base_text_setting', 'Book now' );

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
		$this->assertNull( array_column( $one['components'][0]['settings'], 'value', 'key' )['style_setting'] );
		$this->assertSame( 'Book now', array_column( $one['components'][0]['settings'], 'value', 'key' )['text_setting'] );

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
