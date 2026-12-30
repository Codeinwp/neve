<?php
/**
 * Tests that read abilities whose input is entirely optional run when a client sends no input.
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
	 * Every read ability without required input gives the same reply for omitted input as for an empty object.
	 */
	public function test_read_abilities_accept_omitted_input(): void {
		$checked = array();

		foreach ( wp_get_abilities() as $ability ) {
			$name = $ability->get_name();
			if ( 0 !== strpos( $name, 'neve/' ) || empty( $ability->get_meta()['annotations']['readonly'] ) || ! empty( $ability->get_input_schema()['required'] ) ) {
				continue;
			}

			$reply = $ability->execute();
			$this->assertIsArray( $reply, $name );
			$this->assertSame( $ability->execute( array() ), $reply, $name );
			$checked[] = $name;
		}

		$this->assertContains( 'neve/site-get-state', $checked );
		$this->assertContains( 'neve/header-list-components', $checked );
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
