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
