<?php
/**
 * Tests that abilities accept only settings that change the site.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Core\Components\Abstract_Component;
use HFG\Main;
use Neve\Abilities\Site_Set_Theme_Mod;
use Neve\Core\Dynamic_Css;
use Neve\Core\Settings\Mods;
use Neve\Views\Scroll_To_Top;

/**
 * Class TestNeveAbilityRenderedSettings
 */
class TestNeveAbilityRenderedSettings extends WP_UnitTestCase {

	const SIDES = array(
		'top'    => 21,
		'right'  => 22,
		'bottom' => 23,
		'left'   => 24,
		'unit'   => 'px',
	);

	const BACKGROUND = array(
		'type'       => 'color',
		'colorValue' => '#123456',
	);

	const SVG = '<svg viewBox="0 0 10 10"><path d="M0 0h10v10H0z"></path></svg>';

	/**
	 * A value for each allowlisted setting that differs from its default.
	 */
	const VALUES = array(
		'neve_scroll_to_top_status'                 => false,
		'neve_scroll_to_top_padding'                => array( 'mobile' => self::SIDES ),
		'neve_scroll_to_top_border_radius'          => 21,
		'neve_scroll_to_top_icon_color'             => '#123456',
		'neve_scroll_to_top_icon_hover_color'       => '#123456',
		'neve_scroll_to_top_background_color'       => '#123456',
		'neve_scroll_to_top_background_hover_color' => '#123456',
		'neve_form_fields_padding'                  => self::SIDES,
		'neve_form_fields_border_width'             => self::SIDES,
		'neve_form_fields_border_radius'            => self::SIDES,
		'neve_form_fields_border_color'             => '#123456',
		'neve_form_fields_background_color'         => '#123456',
		'neve_input_text_color'                     => '#123456',
		'nav-icon_menu_icon'                        => 'dots',
		'nav-icon_svg_menu_icon'                    => self::SVG,
		'nav-icon_menu_label'                       => 'Open menu',
		'nav-icon_button_appearance'                => array(
			'type'       => 'fill',
			'background' => '#123456',
			'text'       => '#ffffff',
		),
		'hfg_header_layout_sidebar_layout'          => 'full_canvas',
		'hfg_header_layout_sidebar_width'           => '{"mobile":210,"tablet":210,"desktop":210}',
		'hfg_header_layout_sidebar_background'      => self::BACKGROUND,
		'hfg_header_layout_sidebar_new_text_color'  => '#123456',
	);

	/**
	 * Previous current user id.
	 *
	 * @var int
	 */
	private int $previous_user;

	/**
	 * Previous global styles registry.
	 *
	 * @var WP_Styles|null
	 */
	private ?WP_Styles $previous_styles;

	/**
	 * Previous state of the theme mod cache switch.
	 *
	 * @var bool
	 */
	private bool $previous_no_cache;

	/**
	 * Previous builder and component being rendered.
	 *
	 * @var array{string|null, string|null, string|null, string|null, string|null}
	 */
	private array $previous_render;

	/**
	 * Log in as an administrator.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->previous_user     = get_current_user_id();
		$this->previous_styles   = $GLOBALS['wp_styles'] ?? null;
		$this->previous_no_cache = (bool) Mods::$no_cache;
		Mods::$no_cache          = true;
		$this->previous_render   = array( Abstract_Builder::$current_builder, Abstract_Builder::$current_component, Abstract_Builder::$current_device, Abstract_Builder::$current_row, Abstract_Component::$current_component );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Restore the replaced global state.
	 */
	public function tear_down(): void {
		wp_set_current_user( $this->previous_user );
		$GLOBALS['wp_styles'] = $this->previous_styles;
		Mods::$no_cache       = $this->previous_no_cache;

		list( Abstract_Builder::$current_builder, Abstract_Builder::$current_component, Abstract_Builder::$current_device, Abstract_Builder::$current_row, Abstract_Component::$current_component ) = $this->previous_render;

		foreach ( array_keys( self::VALUES ) as $mod ) {
			remove_theme_mod( $mod );
		}
		remove_theme_mod( 'hfg_header_layout_sidebar_height' );
		remove_theme_mod( 'nav-icon_component_padding' );

		parent::tear_down();
	}

	/**
	 * Every setting that can be written changes the page.
	 */
	public function test_every_writable_setting_renders(): void {
		foreach ( Site_Set_Theme_Mod::ALLOWLIST as $key ) {
			$this->assertArrayHasKey( $key, self::VALUES );
			if ( 'nav-icon_svg_menu_icon' === $key ) {
				set_theme_mod( 'nav-icon_menu_icon', 'svg' );
			}
			$before = $this->get_page_output();
			$this->assertSame( $before, $this->get_page_output(), $key );

			$this->assertTrue( $this->set_mod( $key, self::VALUES[ $key ] )['success'], $key );
			$this->assertNotSame( $before, $this->get_page_output(), $key );

			remove_theme_mod( $key );
			remove_theme_mod( 'nav-icon_menu_icon' );
		}
	}

	/**
	 * The scroll-to-top switch takes booleans in any form and refuses anything else.
	 */
	public function test_scroll_to_top_switch_accepts_booleans(): void {
		$key = 'neve_scroll_to_top_status';
		$get = array(
			'action' => 'get',
			'key'    => $key,
		);
		$this->assertSame( '1', ( new Site_Set_Theme_Mod() )->execute( $get )['value'] );

		foreach ( array( false, 0, '0', 'false', '' ) as $off ) {
			$this->assertSame( '', $this->set_mod( $key, $off )['value'] );
			$this->assertStringNotContainsString( 'id="scroll-to-top"', $this->get_page_output() );

			$this->set_mod( $key, true );
			$this->assertStringContainsString( 'id="scroll-to-top"', $this->get_page_output() );
		}
		foreach ( array( true, 1, '1', 'true' ) as $on ) {
			$this->assertSame( '1', $this->set_mod( $key, $on )['value'] );
		}
		foreach ( array( 'maybe', array( 'desktop' => true ), 2 ) as $invalid ) {
			$this->assertFalse( $this->set_mod( $key, $invalid )['success'] );
		}
		$this->assertSame( '1', get_theme_mod( $key ) );
	}

	/**
	 * A unit sent inside a device's sides renders for settings and components.
	 */
	public function test_units_sent_per_device_render(): void {
		$padding = array(
			'mobile' => array(
				'top'    => 7,
				'right'  => 7,
				'bottom' => 7,
				'left'   => 7,
				'unit'   => 'rem',
			),
		);

		$this->assertTrue( $this->set_mod( 'neve_scroll_to_top_padding', $padding )['success'] );
		$this->assertMatchesRegularExpression( '/scroll-to-top[^{]*{[^}]*--padding:\s*7rem;/', $this->get_frontend_css() );
		remove_theme_mod( 'neve_scroll_to_top_padding' );
		$this->assertStringNotContainsString( '7rem', $this->get_frontend_css() );

		$result = wp_get_ability( 'neve/header-configure' )->execute(
			array(
				'components' => array(
					array(
						'component' => 'nav-icon',
						'settings'  => array( 'component_padding' => $padding ),
					),
				),
			)
		);
		$this->assertSame( array(), $result['warnings'] );
		$this->assertMatchesRegularExpression( '/nav-icon[^{]*{[^}]*--padding:\s*7rem;/', $this->get_frontend_css() );
	}

	/**
	 * A custom menu icon keeps its SVG without scripts, and other content is refused.
	 */
	public function test_custom_menu_icon_keeps_only_safe_svg(): void {
		$key  = 'nav-icon_svg_menu_icon';
		$icon = neve_kses_svg( self::SVG );

		$this->assertSame( $icon, $this->set_mod( $key, self::SVG )['value'] );
		$this->assertFalse( $this->set_mod( $key, 'menu' )['success'] );
		$this->assertFalse( $this->set_mod( $key, '<script>alert(1)</script>' )['success'] );
		$this->assertFalse( $this->set_mod( $key, array( self::SVG ) )['success'] );
		$this->assertSame( $icon, get_theme_mod( $key ) );

		$saved = $this->set_mod( $key, '<svg viewBox="0 0 10 10" onload="alert(1)"><script>alert(1)</script><path d="M0 0h10v10H0z"></path></svg>' )['value'];
		$this->assertStringContainsString( '<path d="M0 0h10v10H0z">', $saved );
		$this->assertStringNotContainsString( 'onload', $saved );
		$this->assertStringNotContainsString( '<script', $saved );

		$this->assertSame( '', $this->set_mod( $key, '' )['value'] );
	}

	/**
	 * A sidebar height is reported as skipped, and the other sidebar styles are saved.
	 */
	public function test_sidebar_height_is_reported_as_skipped(): void {
		$result = wp_get_ability( 'neve/header-configure' )->execute(
			array(
				'row_style' => array(
					array(
						'row'        => 'sidebar',
						'height'     => array( 'desktop' => 300 ),
						'text_color' => '#123456',
					),
				),
			)
		);

		$this->assertSame( array( 'Skipped "row_style.sidebar.height": the sidebar has no height setting.' ), $result['warnings'] );
		$this->assertFalse( get_theme_mod( 'hfg_header_layout_sidebar_height' ) );
		$this->assertSame( '#123456', get_theme_mod( 'hfg_header_layout_sidebar_new_text_color' ) );
	}

	/**
	 * Write a setting through the ability.
	 *
	 * @param string $key   Theme mod key.
	 * @param mixed  $value Value to write.
	 *
	 * @return array<string, mixed>
	 */
	private function set_mod( string $key, $value ): array {
		return ( new Site_Set_Theme_Mod() )->execute(
			array(
				'action' => 'set',
				'key'    => $key,
				'value'  => $value,
			)
		);
	}

	/**
	 * Everything the allowlisted settings can change: CSS, body classes, header and scroll-to-top button.
	 */
	private function get_page_output(): string {
		$builder = Main::get_instance()->get_builder( 'header' );
		$this->assertInstanceOf( Abstract_Builder::class, $builder );

		ob_start();
		$builder->render();
		( new Scroll_To_Top() )->render_button();

		return $this->get_frontend_css() . implode( ' ', get_body_class() ) . ob_get_clean();
	}

	/**
	 * Build the frontend inline CSS.
	 */
	private function get_frontend_css(): string {
		$GLOBALS['wp_styles'] = new WP_Styles();
		wp_register_style( Dynamic_Css::FRONTEND_HANDLE, false );

		( new Dynamic_Css() )->enqueue();

		return implode( '', (array) wp_styles()->get_data( Dynamic_Css::FRONTEND_HANDLE, 'after' ) );
	}
}
