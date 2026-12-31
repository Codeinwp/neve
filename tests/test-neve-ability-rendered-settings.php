<?php
/**
 * Tests that abilities accept only settings that change the site.
 *
 * @package neve
 */

use Neve\Abilities\Site_Set_Theme_Mod;
use Neve\Core\Dynamic_Css;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveAbilityRenderedSettings
 */
class TestNeveAbilityRenderedSettings extends WP_UnitTestCase {

	const FORM_FIELD_VALUES = array(
		'neve_form_fields_padding'          => array(
			'top'    => 21,
			'right'  => 22,
			'bottom' => 23,
			'left'   => 24,
			'unit'   => 'px',
		),
		'neve_form_fields_spacing'          => 25,
		'neve_form_fields_border_width'     => array(
			'top'    => 5,
			'right'  => 6,
			'bottom' => 7,
			'left'   => 8,
			'unit'   => 'px',
		),
		'neve_form_fields_border_radius'    => array(
			'top'    => 5,
			'right'  => 6,
			'bottom' => 7,
			'left'   => 8,
			'unit'   => 'px',
		),
		'neve_form_fields_border_color'     => '#123456',
		'neve_form_fields_background_color' => '#654321',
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
	 * Log in as an administrator.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->previous_user     = get_current_user_id();
		$this->previous_styles   = $GLOBALS['wp_styles'] ?? null;
		$this->previous_no_cache = (bool) Mods::$no_cache;
		Mods::$no_cache          = true;

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Restore the replaced global state.
	 */
	public function tear_down(): void {
		wp_set_current_user( $this->previous_user );
		$GLOBALS['wp_styles'] = $this->previous_styles;
		Mods::$no_cache       = $this->previous_no_cache;

		foreach ( array_keys( self::FORM_FIELD_VALUES ) as $mod ) {
			remove_theme_mod( $mod );
		}
		remove_theme_mod( 'hfg_header_layout_sidebar_height' );
		remove_theme_mod( 'hfg_header_layout_sidebar_new_text_color' );

		parent::tear_down();
	}

	/**
	 * Every form field setting that can be written changes the generated CSS.
	 */
	public function test_writable_form_field_settings_render(): void {
		$keys = array_filter(
			Site_Set_Theme_Mod::ALLOWLIST,
			static function ( string $key ): bool {
				return 0 === strpos( $key, 'neve_form_fields_' );
			}
		);
		$this->assertNotEmpty( $keys );

		foreach ( $keys as $key ) {
			$this->assertArrayHasKey( $key, self::FORM_FIELD_VALUES );
			$before = $this->get_frontend_css();
			$result = ( new Site_Set_Theme_Mod() )->execute(
				array(
					'action' => 'set',
					'key'    => $key,
					'value'  => self::FORM_FIELD_VALUES[ $key ],
				)
			);

			$this->assertTrue( $result['success'], $key );
			$this->assertNotSame( $before, $this->get_frontend_css(), $key );
		}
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
	 * Build the frontend inline CSS.
	 */
	private function get_frontend_css(): string {
		$GLOBALS['wp_styles'] = new WP_Styles();
		wp_register_style( Dynamic_Css::FRONTEND_HANDLE, false );

		( new Dynamic_Css() )->enqueue();

		return implode( '', (array) wp_styles()->get_data( Dynamic_Css::FRONTEND_HANDLE, 'after' ) );
	}
}
