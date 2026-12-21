<?php
/**
 * Tests that neve/header-configure sets the header button's link, text and
 * new-tab setting the way the Customizer does, and refuses what it cannot use.
 *
 * @package neve
 */

use HFG\Core\Components\Button;
use HFG\Core\Settings\Manager as SettingsManager;
use Neve\Abilities\Header_Configure;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveHeaderButtonAbility
 */
class TestNeveHeaderButtonAbility extends WP_UnitTestCase {

	const LINK_MOD    = 'button_base_link_setting';
	const TEXT_MOD    = 'button_base_text_setting';
	const NEW_TAB_MOD = 'button_base_new_tab';
	const LAYOUT_MOD  = 'hfg_header_layout_v2';

	/**
	 * Place the button so its fields are shown.
	 */
	const PLACE_BUTTON = array(
		array(
			'component' => 'button_base',
			'row'       => 'main',
			'slot'      => 'right',
		),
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
		foreach ( array( self::LINK_MOD, self::TEXT_MOD, self::NEW_TAB_MOD, self::LAYOUT_MOD ) as $mod ) {
			remove_theme_mod( $mod );
		}
		Mods::$no_cache = false;

		parent::tear_down();
	}

	/**
	 * The three fields are stored as the Customizer stores them, and the reply shows the text as the page prints it.
	 */
	public function test_button_fields_are_saved_as_the_customizer_saves_them(): void {
		$link = 'https://example.com/contact?a=1&b=2';
		$text = '<b>Don\'t</b> wait';

		$result = ( new Header_Configure() )->execute(
			array(
				'place'  => self::PLACE_BUTTON,
				'button' => array(
					'link'    => $link,
					'text'    => $text,
					'new_tab' => true,
				),
			)
		);

		$this->assertSame( wp_filter_nohtml_kses( $link ), get_theme_mod( self::LINK_MOD ) );
		$this->assertSame( wp_filter_nohtml_kses( $text ), get_theme_mod( self::TEXT_MOD ) );
		$this->assertSame( 1, get_theme_mod( self::NEW_TAB_MOD ) );
		$this->assertSame(
			array(
				'link'    => wp_filter_nohtml_kses( $link ),
				'text'    => 'Don\'t wait',
				'new_tab' => true,
			),
			$result['button']
		);
		$this->assertSame( array(), $result['warnings'] );
	}

	/**
	 * A field that is not sent keeps its stored value.
	 */
	public function test_only_the_fields_sent_change(): void {
		set_theme_mod( self::TEXT_MOD, 'Book a call' );
		set_theme_mod( self::NEW_TAB_MOD, 1 );

		$result = ( new Header_Configure() )->execute(
			array(
				'place'  => self::PLACE_BUTTON,
				'button' => array( 'link' => 'https://example.com/book' ),
			)
		);

		$this->assertSame( 'https://example.com/book', get_theme_mod( self::LINK_MOD ) );
		$this->assertSame( 'Book a call', get_theme_mod( self::TEXT_MOD ) );
		$this->assertSame( 1, get_theme_mod( self::NEW_TAB_MOD ) );
		$this->assertSame( 'Book a call', $result['button']['text'] );
		$this->assertTrue( $result['button']['new_tab'] );
	}

	/**
	 * A dry run reports the button it would save and saves nothing.
	 */
	public function test_dry_run_saves_nothing(): void {
		$result = ( new Header_Configure() )->execute(
			array(
				'place'   => self::PLACE_BUTTON,
				'button'  => array( 'text' => 'Contact us' ),
				'dry_run' => true,
			)
		);

		$this->assertSame( 'Contact us', $result['button']['text'] );
		$this->assertFalse( get_theme_mod( self::TEXT_MOD ) );
	}

	/**
	 * A button that is not placed is saved, and the reply says it is not shown.
	 */
	public function test_warns_when_the_button_is_not_placed(): void {
		$result = ( new Header_Configure() )->execute(
			array(
				'remove' => array( array( 'component' => 'button_base' ) ),
				'button' => array( 'text' => 'Contact us' ),
			)
		);

		$this->assertSame( 'Contact us', get_theme_mod( self::TEXT_MOD ) );
		$this->assertCount( 1, $result['warnings'] );
		$this->assertStringContainsString( '"button_base"', $result['warnings'][0] );
	}

	/**
	 * A value of the wrong type is named in the warnings and not saved.
	 */
	public function test_a_field_of_the_wrong_type_is_named_and_not_saved(): void {
		$result = ( new Header_Configure() )->execute(
			array(
				'place'  => self::PLACE_BUTTON,
				'button' => array(
					'text'    => array( 'Contact' ),
					'new_tab' => 'yes',
				),
			)
		);

		$this->assertFalse( get_theme_mod( self::TEXT_MOD ) );
		$this->assertFalse( get_theme_mod( self::NEW_TAB_MOD ) );
		$this->assertSame(
			array( 'Invalid value for "button.text".', 'Invalid value for "button.new_tab".' ),
			$result['warnings']
		);
	}

	/**
	 * The ability sanitizes each field with the callback the button's Customizer setting declares.
	 */
	public function test_sanitizers_match_the_button_settings(): void {
		$settings = ( new ReflectionClass( SettingsManager::class ) )->getProperty( 'settings' );
		$settings->setAccessible( true );
		$registered = $settings->getValue();

		foreach ( Header_Configure::BUTTON_FIELDS as $field => $setting ) {
			$key = Button::COMPONENT_ID . '_' . $setting[0];
			$this->assertArrayHasKey( $key, $registered, $field );
			$this->assertSame( $registered[ $key ]['sanitize_callback'], $setting[1], $field );
		}
	}

	/**
	 * Through the Abilities API, an item of "place" with a key the schema does not declare is refused and nothing is saved.
	 */
	public function test_the_abilities_api_refuses_unknown_place_keys(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$ability = wp_get_ability( 'neve/header-configure' );
		$this->assertNotNull( $ability );

		$result = $ability->execute(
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

		$this->assertWPError( $result );
		$this->assertSame( 'ability_invalid_input', $result->get_error_code() );
		$this->assertFalse( get_theme_mod( self::LAYOUT_MOD ) );
		$this->assertFalse( get_theme_mod( self::LINK_MOD ) );
	}
}
