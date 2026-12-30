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
	 * Configuring a builder without input does not save its default layout.
	 *
	 * @dataProvider configure_abilities
	 *
	 * @param string $name Ability name.
	 * @param string $mod  Theme mod of the builder's layout.
	 */
	public function test_configure_without_input_saves_no_layout( string $name, string $mod ): void {
		remove_theme_mod( $mod );

		$this->assertIsArray( wp_get_ability( $name )->execute() );
		$this->assertFalse( get_theme_mod( $mod ) );
	}

	/**
	 * Both configure abilities, with their builder's layout theme mod.
	 *
	 * @return array<string, array{string, string}>
	 */
	public function configure_abilities(): array {
		return array(
			'header' => array( 'neve/header-configure', 'hfg_header_layout_v2' ),
			'footer' => array( 'neve/footer-configure', 'hfg_footer_layout_v2' ),
		);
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
