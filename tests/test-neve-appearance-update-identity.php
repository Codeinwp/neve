<?php
/**
 * Tests for site title visibility through the appearance-update ability.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Core\Components\Abstract_Component;
use HFG\Core\Components\Logo;
use HFG\Main;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveAppearanceUpdateIdentity
 */
class TestNeveAppearanceUpdateIdentity extends WP_UnitTestCase {

	/**
	 * Render state changed by these tests.
	 *
	 * @var array{builder: mixed, builder_component: mixed, current_component: mixed, no_cache: bool}
	 */
	private $previous_state;

	/**
	 * Save render state and use an administrator for ability execution.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->previous_state = array(
			'builder'           => Abstract_Builder::$current_builder,
			'builder_component' => Abstract_Builder::$current_component,
			'current_component' => Abstract_Component::$current_component,
			'no_cache'          => Mods::$no_cache,
		);
		Mods::$no_cache       = true;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Restore render state.
	 */
	public function tear_down(): void {
		Abstract_Builder::$current_builder     = $this->previous_state['builder'];
		Abstract_Builder::$current_component   = $this->previous_state['builder_component'];
		Abstract_Component::$current_component = $this->previous_state['current_component'];
		Mods::$no_cache                        = $this->previous_state['no_cache'];

		parent::tear_down();
	}

	/**
	 * Title visibility preserves the image, tagline and supported display order.
	 *
	 * @dataProvider title_visibility_cases
	 * @param string|null $display       Stored display mode, or null for its default.
	 * @param bool        $show_title    Requested title visibility.
	 * @param bool        $has_image     Whether a logo image is configured.
	 */
	public function test_title_visibility_keeps_logo_and_layout( ?string $display, bool $show_title, bool $has_image ): void {
		$logo_id = $has_image ? self::factory()->attachment->create_object( 'identity-logo.png', 0, array( 'post_mime_type' => 'image/png' ) ) : 0;
		set_theme_mod( 'custom_logo', $logo_id );
		set_theme_mod( 'logo_logo', wp_json_encode( array( 'light' => $logo_id, 'dark' => $logo_id, 'same' => true ) ) );
		set_theme_mod( 'logo_show_title', $show_title ? 0 : 1 );
		set_theme_mod( 'logo_show_tagline', 1 );
		if ( null === $display ) {
			remove_theme_mod( 'logo_display' );
		} else {
			set_theme_mod( 'logo_display', $display );
		}
		$palette = get_theme_mod( 'logo_logo' );

		$ability = wp_get_ability( 'neve/appearance-update' );
		$this->assertInstanceOf( WP_Ability::class, $ability );
		$result = $ability->execute( array( 'identity' => array( 'display_site_title' => $show_title ) ) );
		$this->assertIsArray( $result );
		$this->assertSame( array(), $result['warnings'] );

		$component = Main::get_instance()->get_builder( 'header' )->get_component( Logo::COMPONENT_ID );
		$this->assertInstanceOf( Logo::class, $component );
		Abstract_Builder::$current_builder     = 'header';
		Abstract_Builder::$current_component   = null;
		Abstract_Component::$current_component = Logo::COMPONENT_ID;
		ob_start();
		Main::get_instance()->load( 'components/component-logo' );
		$output = ob_get_clean();

		$this->assertSame( $has_image, strpos( $output, 'identity-logo.png' ) !== false, 'Logo image visibility changed.' );
		$this->assertSame( $show_title, strpos( $output, 'class="site-title"' ) !== false, 'Site title visibility does not match the request.' );
		$this->assertSame( $show_title ? 1 : 0, get_theme_mod( 'logo_show_title' ) );
		$this->assertContains( 'logo_show_title', $result['updated'] );
		$this->assertSame( $logo_id, get_theme_mod( 'custom_logo' ) );
		$this->assertSame( $palette, get_theme_mod( 'logo_logo' ) );
		$this->assertSame( 1, get_theme_mod( 'logo_show_tagline' ) );

		$expected_display = null === $display ? 'default' : $display;
		if ( 'logo' === $expected_display || ( $show_title && 'default' === $expected_display ) ) {
			$expected_display = $show_title ? 'logoTitle' : 'default';
		}
		$this->assertSame( $expected_display, get_theme_mod( 'logo_display', 'default' ) );
		if ( $expected_display !== ( null === $display ? 'default' : $display ) ) {
			$this->assertContains( 'logo_display', $result['updated'] );
		} else {
			$this->assertNotContains( 'logo_display', $result['updated'] );
		}

		$result = $ability->execute( array( 'identity' => array( 'display_tagline' => false ) ) );
		$this->assertIsArray( $result );
		$this->assertSame( array( 'logo_show_tagline' ), $result['updated'] );
		$this->assertSame( $show_title ? 1 : 0, get_theme_mod( 'logo_show_title' ) );
		$this->assertSame( $expected_display, get_theme_mod( 'logo_display', 'default' ) );
	}

	/**
	 * Supported modes, defaults and the value previously saved by the ability.
	 *
	 * @return array<string, array{0: string|null, 1: bool, 2: bool}>
	 */
	public static function title_visibility_cases(): array {
		$cases = array();
		foreach ( array( null, 'default', 'logoTitle', 'titleLogo', 'logoTopTitle', 'logo' ) as $display ) {
			foreach ( array( false, true ) as $show_title ) {
				foreach ( array( false, true ) as $has_image ) {
					$name           = ( null === $display ? 'unset' : $display ) . ( $show_title ? '-show' : '-hide' ) . ( $has_image ? '-image' : '-text-only' );
					$cases[ $name ] = array( $display, $show_title, $has_image );
				}
			}
		}

		return $cases;
	}
}
