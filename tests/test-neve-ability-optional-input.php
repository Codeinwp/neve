<?php
/**
 * Tests that abilities whose input is entirely optional run when a client sends no input.
 *
 * @package neve
 */

/**
 * Class TestNeveAbilityOptionalInput
 */
class TestNeveAbilityOptionalInput extends WP_UnitTestCase {

	/**
	 * Act as an administrator.
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Every ability without required input gives the same reply for omitted input as for an empty object.
	 */
	public function test_abilities_accept_omitted_input(): void {
		$checked = array();

		foreach ( wp_get_abilities() as $ability ) {
			$name = $ability->get_name();
			if ( 0 !== strpos( $name, 'neve/' ) || ! empty( $ability->get_input_schema()['required'] ) ) {
				continue;
			}

			$expected  = $ability->execute( array() );
			$reply     = $ability->execute();
			$checked[] = $name;

			if ( ! is_wp_error( $expected ) ) {
				$this->assertSame( $expected, $reply, $name );
				continue;
			}

			// The ability's own error, such as "no_changes", still proves the input was accepted.
			$this->assertStringStartsWith( 'neve_ability_', $expected->get_error_code(), $name );
			$this->assertWPError( $reply, $name );
			$this->assertSame( $expected->get_error_code(), $reply->get_error_code(), $name );
		}

		$this->assertEqualsCanonicalizing(
			array(
				'neve/site-get-state',
				'neve/header-list-components',
				'neve/appearance-update',
				'neve/appearance-apply-preset',
				'neve/header-configure',
				'neve/footer-configure',
				'neve/site-set-performance',
			),
			$checked
		);
	}

	/**
	 * A configure call that changes nothing does not save the default layout.
	 *
	 * @dataProvider no_change_configure_calls
	 *
	 * @param string                    $name  Ability name.
	 * @param string                    $mod   Theme mod of the builder's layout.
	 * @param array<string, mixed>|null $input The ability input.
	 */
	public function test_configure_without_changes_saves_no_layout( string $name, string $mod, ?array $input ): void {
		remove_theme_mod( $mod );

		$this->assertIsArray( wp_get_ability( $name )->execute( $input ) );
		$this->assertFalse( get_theme_mod( $mod ) );
	}

	/**
	 * Calls to both configure abilities that leave the layout as it is.
	 *
	 * @return array<string, array{string, string, array<string, mixed>|null}>
	 */
	public function no_change_configure_calls(): array {
		$inputs = array(
			'no input'          => null,
			'dry_run off'       => array( 'dry_run' => false ),
			'nothing to place'  => array( 'place' => array() ),
			'nothing to remove' => array( 'remove' => array() ),
			'unknown component' => array(
				'place' => array(
					array(
						'component' => 'unknown',
						'row'       => 'main',
						'slot'      => 'left',
					),
				),
			),
		);

		$calls = array();
		foreach ( $inputs as $label => $input ) {
			$calls[ 'header: ' . $label ] = array( 'neve/header-configure', 'hfg_header_layout_v2', $input );
			$calls[ 'footer: ' . $label ] = array( 'neve/footer-configure', 'hfg_footer_layout_v2', $input );
		}

		return $calls;
	}

	/**
	 * A configure call that changes the layout saves it.
	 */
	public function test_configure_saves_a_changed_layout(): void {
		remove_theme_mod( 'hfg_header_layout_v2' );

		wp_get_ability( 'neve/header-configure' )->execute( array( 'remove' => array( array( 'component' => 'logo' ) ) ) );

		$saved = get_theme_mod( 'hfg_header_layout_v2' );
		$this->assertIsString( $saved );
		$this->assertStringNotContainsString( '"logo"', $saved );
	}

	/**
	 * An appearance update that changes nothing reports it and saves nothing.
	 *
	 * @dataProvider no_change_appearance_updates
	 *
	 * @param array<string, mixed> $input The ability input.
	 */
	public function test_appearance_update_without_changes_saves_nothing( array $input ): void {
		remove_theme_mods();

		$reply = wp_get_ability( 'neve/appearance-update' )->execute( $input );

		$this->assertWPError( $reply );
		$this->assertSame( 'neve_ability_no_changes', $reply->get_error_code() );
		$this->assertEmpty( array_filter( (array) get_theme_mods() ) );
	}

	/**
	 * Appearance updates without a value to save.
	 *
	 * @return array<string, array{array<string, mixed>}>
	 */
	public function no_change_appearance_updates(): array {
		return array(
			'colors'          => array( array( 'colors' => array() ) ),
			'color set'       => array( array( 'colors' => array( 'set' => array() ) ) ),
			'unknown palette' => array( array( 'colors' => array( 'active_palette' => 'unknown' ) ) ),
			'container width' => array( array( 'layout' => array( 'container_width' => array() ) ) ),
			'button padding'  => array( array( 'buttons' => array( 'primary' => array( 'padding' => array() ) ) ) ),
			'typography'      => array( array( 'typography' => array( 'element' => array( 'target' => 'body' ) ) ) ),
			'font size'       => array(
				array(
					'typography' => array(
						'element' => array(
							'target'   => 'body',
							'fontSize' => array(),
						),
					),
				),
			),
			'font suffix'     => array(
				array(
					'typography' => array(
						'element' => array(
							'target'   => 'body',
							'fontSize' => array( 'suffix' => array() ),
						),
					),
				),
			),
			'button font'     => array( array( 'buttons' => array( 'primary' => array( 'fontSize' => array() ) ) ) ),
			'button radius'   => array( array( 'buttons' => array( 'secondary' => array( 'radius' => array() ) ) ) ),
		);
	}

	/**
	 * A per-device update saves the values of the other devices only when the call changes one.
	 *
	 * @dataProvider per_device_updates
	 *
	 * @param string                  $mod   Theme mod the update writes.
	 * @param array<string, mixed>    $input The ability input.
	 * @param array<string, int>|null $saved The saved widths or columns, null when none are saved.
	 */
	public function test_per_device_update_does_not_pin_defaults( string $mod, array $input, ?array $saved ): void {
		remove_theme_mods();

		$reply = wp_get_ability( 'neve/appearance-update' )->execute( $input );

		$this->assertIsArray( $reply );
		$this->assertSame( array( $mod ), $reply['updated'] );
		$this->assertEquals( $saved, json_decode( (string) get_theme_mod( $mod, 'null' ), true ) );
	}

	/**
	 * Updates of one device, with the default value and with a new one.
	 *
	 * @return array<string, array{string, array<string, mixed>, array<string, int>|null}>
	 */
	public function per_device_updates(): array {
		return array(
			'default width'   => array( 'neve_container_width', array( 'layout' => array( 'container_width' => array( 'desktop' => 1170 ) ) ), null ),
			'new width'       => array(
				'neve_container_width',
				array( 'layout' => array( 'container_width' => array( 'desktop' => 1200 ) ) ),
				array(
					'mobile'  => 748,
					'tablet'  => 992,
					'desktop' => 1200,
				),
			),
			'default columns' => array( 'neve_grid_layout', array( 'blog' => array( 'columns' => array( 'desktop' => 3 ) ) ), null ),
			'new columns'     => array(
				'neve_grid_layout',
				array( 'blog' => array( 'columns' => array( 'desktop' => 4 ) ) ),
				array(
					'mobile'  => 1,
					'tablet'  => 2,
					'desktop' => 4,
				),
			),
		);
	}

	/**
	 * The site state reports the container width the theme renders when none is saved.
	 */
	public function test_site_state_reports_the_default_container_width(): void {
		remove_theme_mod( 'neve_container_width' );

		$state = wp_get_ability( 'neve/site-get-state' )->execute( array( 'include' => array( 'layout' ) ) );

		$this->assertSame(
			array(
				'mobile'  => 748,
				'tablet'  => 992,
				'desktop' => 1170,
			),
			$state['layout']['container_width']
		);
	}

	/**
	 * Row styles without a value leave the saved ones, and the theme defaults, alone.
	 */
	public function test_empty_row_style_saves_nothing(): void {
		remove_theme_mods();
		set_theme_mod( 'hfg_header_layout_main_height', '{"mobile":10,"tablet":20,"desktop":30}' );

		$style = array(
			'height'     => array(),
			'background' => array(),
		);
		wp_get_ability( 'neve/header-configure' )->execute(
			array(
				'row_style' => array(
					array( 'row' => 'main' ) + $style,
					array( 'row' => 'top' ) + $style,
				),
			)
		);

		$this->assertSame( '{"mobile":10,"tablet":20,"desktop":30}', get_theme_mod( 'hfg_header_layout_main_height' ) );
		$this->assertFalse( get_theme_mod( 'hfg_header_layout_top_height' ) );
		$this->assertFalse( get_theme_mod( 'hfg_header_layout_top_background' ) );
	}

	/**
	 * Component settings that repeat the default, or hold no value, are not saved.
	 */
	public function test_unchanged_component_settings_are_not_saved(): void {
		remove_theme_mods();

		$reply = wp_get_ability( 'neve/header-configure' )->execute(
			array(
				'components' => array(
					array(
						'component' => 'logo',
						'settings'  => array( 'max_width' => array( 'desktop' => 120 ) ),
					),
					array(
						'component' => 'primary-menu',
						'settings'  => array( 'component_typeface' => array( 'fontSize' => array() ) ),
					),
				),
			)
		);

		$this->assertEquals( 120, $reply['components']['logo']['max_width']['mobile'] );
		$this->assertFalse( get_theme_mod( 'logo_max_width' ) );
		$this->assertFalse( get_theme_mod( 'primary-menu_component_typeface' ) );
	}

	/**
	 * A later entry of the same call can set a component back to its default.
	 */
	public function test_component_setting_returns_to_its_default_within_a_call(): void {
		remove_theme_mods();

		$entries = array();
		foreach ( array( 200, 120 ) as $width ) {
			$entries[] = array(
				'component' => 'logo',
				'settings'  => array( 'max_width' => array( 'desktop' => $width ) ),
			);
		}
		wp_get_ability( 'neve/header-configure' )->execute( array( 'components' => $entries ) );

		$this->assertEquals( 120, json_decode( (string) get_theme_mod( 'logo_max_width' ), true )['desktop'] );
	}

	/**
	 * A REST run request without the "input" parameter returns the default sections.
	 */
	public function test_rest_run_accepts_omitted_input(): void {
		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/neve/site-get-state/run' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertArrayHasKey( 'colors', $response->get_data() );
	}

	/**
	 * Omitted input is still refused when the ability has required fields.
	 */
	public function test_required_input_is_still_enforced(): void {
		$reply = wp_get_ability( 'neve/site-set-theme-mod' )->execute();

		$this->assertWPError( $reply );
		$this->assertSame( 'ability_invalid_input', $reply->get_error_code() );
	}
}
