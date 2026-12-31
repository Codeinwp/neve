<?php
/**
 * Tests that secondary button updates reach the generated CSS.
 *
 * @package neve
 */

use Neve\Core\Dynamic_Css;
use Neve\Core\Settings\Mods;
use Neve\Core\Styles\Gutenberg;

/**
 * Class TestNeveSecondaryButtonStyles
 */
class TestNeveSecondaryButtonStyles extends WP_UnitTestCase {

	const TOUCHED_MODS = array(
		'neve_button_typeface',
		'neve_button_padding',
		'neve_secondary_button_typeface',
		'neve_secondary_button_padding',
		'neve_secondary_button_custom_typeface',
		'neve_secondary_button_custom_padding',
		'neve_secondary_button_appearance',
		'neve_form_button_type',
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

		foreach ( self::TOUCHED_MODS as $mod ) {
			remove_theme_mod( $mod );
		}

		parent::tear_down();
	}

	/**
	 * A secondary typography update prints secondary variables only.
	 */
	public function test_typography_update_changes_only_the_secondary_button(): void {
		set_theme_mod(
			'neve_button_typeface',
			array(
				'fontSize'      => $this->devices( 15 ) + array( 'suffix' => $this->devices( 'px' ) ),
				'fontWeight'    => '600',
				'textTransform' => 'capitalize',
			)
		);
		$before = $this->get_frontend_css();

		$this->update_secondary(
			array(
				'fontSize'      => array(
					'mobile'  => 1.5,
					'desktop' => 24,
					'suffix'  => array( 'mobile' => 'em' ),
				),
				'fontWeight'    => '300',
				'textTransform' => 'uppercase',
			)
		);
		$after = $this->get_frontend_css();

		$this->assertSame( array( '1.5em', 'initial', '24px' ), $this->values( $after, '--secondarybtnfs' ) );
		$this->assertSame( array( '300' ), $this->values( $after, '--secondarybtnfontweight' ) );
		$this->assertSame( array( 'uppercase' ), $this->values( $after, '--secondarybtntexttransform' ) );
		$this->assertSame(
			$this->without_spaces( $before ),
			preg_replace( '/--secondarybtn(?:fs|fontweight|texttransform):[^;}]*;/', '', $this->without_spaces( $after ) )
		);
	}

	/**
	 * A device without a secondary size goes back to the shared size instead of the smaller device's.
	 */
	public function test_unset_device_uses_the_shared_size(): void {
		set_theme_mod( 'neve_button_typeface', array( 'fontSize' => $this->devices( 15 ) + array( 'suffix' => $this->devices( 'px' ) ) ) );
		$this->update_secondary(
			array(
				'fontSize' => array(
					'mobile'  => 24,
					'desktop' => 30,
				),
			)
		);
		$css = $this->get_frontend_css();

		$this->assertSame( array( '24px', 'initial', '30px' ), $this->values( $css, '--secondarybtnfs' ) );
		$this->assertSame( array( '15px', '15px', '15px' ), $this->values( $css, '--btnfs' ) );
	}

	/**
	 * The reset weight keeps the shared weight.
	 */
	public function test_reset_weight_prints_no_secondary_weight(): void {
		$this->update_secondary(
			array(
				'fontWeight'    => 'none',
				'textTransform' => 'lowercase',
			)
		);
		$css = $this->get_frontend_css();

		$this->assertSame( array(), $this->values( $css, '--secondarybtnfontweight' ) );
		$this->assertSame( array( 'lowercase' ), $this->values( $css, '--secondarybtntexttransform' ) );
	}

	/**
	 * A padding update changes the secondary padding of the given devices only.
	 */
	public function test_padding_update_changes_only_the_secondary_button(): void {
		set_theme_mod( 'neve_secondary_button_appearance', array( 'type' => 'fill' ) );
		$before = $this->get_frontend_css();

		$this->update_secondary(
			array(
				'padding' => array(
					'desktop' => array(
						'top'    => 2,
						'right'  => 3,
						'bottom' => 2,
						'left'   => 3,
						'unit'   => 'em',
					),
				),
			)
		);
		$after = $this->get_frontend_css();

		$this->assertSame( '2em 3em 2em 3em', $this->last_value( $after, '--secondarybtnpadding' ) );
		$this->assertSame(
			$this->without_spaces( $before ),
			str_replace( '--secondarybtnpadding:2em3em2em3em;', '', $this->without_spaces( $after ) )
		);
	}

	/**
	 * Sides that are not sent keep the primary value and unit.
	 */
	public function test_partial_padding_keeps_the_primary_sides(): void {
		set_theme_mod( 'neve_secondary_button_appearance', array( 'type' => 'fill' ) );
		set_theme_mod(
			'neve_button_padding',
			array(
				'desktop'      => $this->sides( 1 ),
				'tablet'       => $this->sides( 1 ),
				'mobile'       => $this->sides( 1 ),
				'desktop-unit' => 'rem',
				'tablet-unit'  => 'rem',
				'mobile-unit'  => 'rem',
			)
		);
		$this->update_secondary( array( 'padding' => array( 'desktop' => array( 'left' => 40 ) ) ) );

		$this->assertSame( '1rem 1rem 1rem 40px', $this->last_value( $this->get_frontend_css(), '--secondarybtnpadding' ) );
	}

	/**
	 * Unset sides and devices keep the primary value that applies there, also when it comes from a smaller device.
	 *
	 * @dataProvider sparse_paddings
	 *
	 * @param array<string, array<string, int>|string> $primary   Saved primary padding.
	 * @param array<string, array<string, int>>        $secondary Secondary padding input.
	 * @param list<string>                             $expected  Printed secondary values, smallest device first.
	 */
	public function test_sparse_padding_keeps_the_primary_value_of_the_device( array $primary, array $secondary, array $expected ): void {
		set_theme_mod( 'neve_secondary_button_appearance', array( 'type' => 'fill' ) );
		set_theme_mod( 'neve_button_padding', $primary );
		$this->update_secondary( array( 'padding' => $secondary ) );

		$this->assertSame( $expected, $this->values( $this->get_frontend_css(), '--secondarybtnpadding' ) );
	}

	/**
	 * Paddings saved for some devices only.
	 *
	 * @return array<string, array{array<string, array<string, int>|string>, array<string, array<string, int>>, list<string>}>
	 */
	public function sparse_paddings(): array {
		$mobile  = array(
			'mobile'      => $this->sides( 2 ),
			'mobile-unit' => 'rem',
		);
		$desktop = array(
			'desktop'      => $this->sides( 2 ),
			'desktop-unit' => 'rem',
		);

		return array(
			'primary on mobile, secondary on desktop' => array( $mobile, array( 'desktop' => array( 'left' => 40 ) ), array( '2rem', '2rem 2rem 2rem 2rem', '2rem 2rem 2rem 40px' ) ),
			'primary and secondary on mobile'         => array( $mobile, array( 'mobile' => array( 'left' => 40 ) ), array( '2rem', '2rem 2rem 2rem 40px', '2rem 2rem 2rem 2rem', '2rem 2rem 2rem 2rem' ) ),
			'primary on desktop, secondary on mobile' => array( $desktop, array( 'mobile' => array( 'left' => 40 ) ), array( '7px 12px 7px 40px', 'initial', '2rem' ) ),
		);
	}

	/**
	 * Padding renders in the unit sent with each device.
	 */
	public function test_padding_uses_the_unit_that_was_sent(): void {
		set_theme_mod( 'neve_secondary_button_appearance', array( 'type' => 'fill' ) );
		$padding = array(
			'desktop' => array(
				'top'    => 1,
				'right'  => 2,
				'bottom' => 1,
				'left'   => 2,
				'unit'   => 'em',
			),
		);
		$result  = wp_get_ability( 'neve/appearance-update' )->execute( array( 'buttons' => array( 'primary' => array( 'padding' => $padding ) ) ) );
		$this->assertIsArray( $result );
		$this->assertSame( '1em 2em', $this->last_value( $this->get_frontend_css(), '--primarybtnpadding' ) );

		$this->update_secondary( array( 'padding' => array( 'desktop' => array( 'left' => 40 ) ) ) );
		$this->assertSame( '1em 2em 1em 40px', $this->last_value( $this->get_frontend_css(), '--secondarybtnpadding' ) );
	}

	/**
	 * Every secondary button setting in the starter content changes the generated CSS.
	 */
	public function test_starter_content_stores_only_rendered_secondary_settings(): void {
		$mods = array_filter(
			require get_template_directory() . '/inc/compatibility/starter-content/theme-mods.php',
			static function ( string $key ): bool {
				return 0 === strpos( $key, 'neve_secondary_button_' );
			},
			ARRAY_FILTER_USE_KEY
		);
		$this->assertNotEmpty( $mods );
		$default = $this->get_frontend_css();

		foreach ( $mods as $key => $value ) {
			set_theme_mod( $key, $value );
			$this->assertNotSame( $default, $this->get_frontend_css(), $key );
			remove_theme_mod( $key );
		}
	}

	/**
	 * An outline button's border is taken out of its padding.
	 */
	public function test_outline_border_is_taken_out_of_the_padding(): void {
		set_theme_mod(
			'neve_secondary_button_appearance',
			array(
				'type'        => 'outline',
				'borderWidth' => array(
					'top'    => 3,
					'right'  => 0,
					'bottom' => 3,
					'left'   => 0,
				),
			)
		);
		$this->update_secondary( array( 'padding' => array( 'desktop' => $this->sides( 20 ) ) ) );

		$this->assertSame(
			'calc(20px - 3px) 20px calc(20px - 3px) 20px',
			$this->last_value( $this->get_frontend_css(), '--secondarybtnpadding' )
		);
	}

	/**
	 * Values left by the old Customizer controls or starter content neither render nor join an update.
	 */
	public function test_legacy_values_are_ignored(): void {
		$before = $this->get_frontend_css();

		set_theme_mod( 'neve_secondary_button_typeface', array( 'fontSize' => $this->devices( 77 ) ) );
		set_theme_mod( 'neve_secondary_button_padding', array( 'desktop' => $this->sides( 77 ) ) );
		$this->assertSame( $before, $this->get_frontend_css() );

		$this->update_secondary(
			array(
				'fontWeight' => '300',
				'padding'    => array( 'desktop' => array( 'top' => 5 ) ),
			)
		);
		$css = $this->get_frontend_css();

		$this->assertSame( array( '300' ), $this->values( $css, '--secondarybtnfontweight' ) );
		$this->assertStringNotContainsString( '77', implode( ' ', $this->values( $css, '--secondarybtnpadding' ) ) );
		$this->assertSame( array(), $this->values( $css, '--secondarybtnfs' ) );
	}

	/**
	 * The state ability returns the values that render.
	 */
	public function test_state_returns_the_rendered_values(): void {
		set_theme_mod( 'neve_secondary_button_typeface', array( 'fontWeight' => '900' ) );
		$this->update_secondary(
			array(
				'textTransform' => 'uppercase',
				'padding'       => array( 'desktop' => array( 'top' => 5 ) ),
			)
		);

		$state = wp_get_ability( 'neve/site-get-state' )->execute( array( 'sections' => array( 'buttons' ) ) );
		$this->assertIsArray( $state );
		$secondary = json_decode( (string) wp_json_encode( $state ), true )['buttons']['secondary'];

		$this->assertSame( array( 'textTransform' => 'uppercase' ), $secondary['typeface'] );
		$this->assertSame( array( 'desktop' => array( 'top' => 5 ) ), $secondary['padding'] );
	}

	/**
	 * Form buttons that use the secondary style take only the typography that was set.
	 */
	public function test_secondary_form_buttons_use_the_secondary_typography(): void {
		set_theme_mod( 'neve_form_button_type', 'secondary' );
		$this->assertStringNotContainsString( 'var(--secondarybtnfontweight', $this->get_frontend_css() );

		$this->update_secondary( array( 'fontWeight' => '300' ) );
		$css = $this->get_frontend_css();

		$this->assertMatchesRegularExpression( '/form input\[type="submit"\][^{]*{[^}]*font-weight:var\(--secondarybtnfontweight, ?var\(--btnfontweight, ?700\)\)/', $css );
		$this->assertStringNotContainsString( 'var(--secondarybtnfs', $css );
	}

	/**
	 * The block editor gets the same variables.
	 */
	public function test_editor_styles_include_the_secondary_typography(): void {
		$this->update_secondary( array( 'textTransform' => 'uppercase' ) );

		$this->assertSame( array( 'uppercase' ), $this->values( ( new Gutenberg() )->generate(), '--secondarybtntexttransform' ) );
	}

	/**
	 * The same value for every device.
	 *
	 * @param int|string $value Value.
	 *
	 * @return array{mobile: int|string, tablet: int|string, desktop: int|string}
	 */
	private function devices( $value ): array {
		return array(
			'mobile'  => $value,
			'tablet'  => $value,
			'desktop' => $value,
		);
	}

	/**
	 * The same size for every side.
	 *
	 * @param int $size Size.
	 *
	 * @return array{top: int, right: int, bottom: int, left: int}
	 */
	private function sides( int $size ): array {
		return array(
			'top'    => $size,
			'right'  => $size,
			'bottom' => $size,
			'left'   => $size,
		);
	}

	/**
	 * Update the secondary button through the Abilities API.
	 *
	 * @param array<string, mixed> $secondary Secondary button input.
	 */
	private function update_secondary( array $secondary ): void {
		$ability = wp_get_ability( 'neve/appearance-update' );
		$this->assertInstanceOf( WP_Ability::class, $ability );
		$this->assertIsArray( $ability->execute( array( 'buttons' => array( 'secondary' => $secondary ) ) ) );
	}

	/**
	 * Remove whitespace, which differs around printed rules.
	 *
	 * @param string $css Stylesheet.
	 */
	private function without_spaces( string $css ): string {
		return (string) preg_replace( '/\s+/', '', $css );
	}

	/**
	 * Every value printed for a CSS variable, smallest device first.
	 *
	 * @param string $css  Stylesheet.
	 * @param string $name Variable name.
	 *
	 * @return list<string>
	 */
	private function values( string $css, string $name ): array {
		preg_match_all( '/(?<![\w-])' . preg_quote( $name, '/' ) . ':\s*([^;}]+)/', $css, $matches );

		return array_map( 'trim', $matches[1] );
	}

	/**
	 * The value that wins on desktop.
	 *
	 * @param string $css  Stylesheet.
	 * @param string $name Variable name.
	 */
	private function last_value( string $css, string $name ): string {
		$values = $this->values( $css, $name );
		$this->assertNotEmpty( $values );

		return (string) end( $values );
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
