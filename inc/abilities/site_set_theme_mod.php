<?php
/**
 * Ability: neve/site-set-theme-mod.
 *
 * Allowlisted escape hatch for the long tail of Neve theme_mods (scroll-to-top,
 * form fields, etc.). The allowlist is intentionally disjoint from the keys
 * owned by the coarse appearance / header / footer abilities, so each setting
 * has exactly one write path.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

/**
 * Class Site_Set_Theme_Mod
 *
 * @package Neve\Abilities
 */
class Site_Set_Theme_Mod extends Abstract_Ability {

	/**
	 * The switch that shows or hides the scroll-to-top button.
	 */
	const SCROLL_TO_TOP_STATUS = 'neve_scroll_to_top_status';

	/**
	 * Default allowlist of reachable theme_mods. Extend via the
	 * `neve_abilities_theme_mod_allowlist` filter.
	 */
	const ALLOWLIST = array(
		// Scroll to top.
		self::SCROLL_TO_TOP_STATUS,
		'neve_scroll_to_top_padding',
		'neve_scroll_to_top_border_radius',
		'neve_scroll_to_top_icon_color',
		'neve_scroll_to_top_icon_hover_color',
		'neve_scroll_to_top_background_color',
		'neve_scroll_to_top_background_hover_color',
		// Form fields.
		'neve_form_fields_padding',
		'neve_form_fields_border_width',
		'neve_form_fields_border_radius',
		'neve_form_fields_border_color',
		'neve_form_fields_background_color',
		'neve_input_text_color',
		// Menu Icon.
		'nav-icon_menu_icon',
		'nav-icon_svg_menu_icon',
		'nav-icon_menu_label',
		'nav-icon_button_appearance',
		'hfg_header_layout_sidebar_layout',
		'hfg_header_layout_sidebar_width',
		'hfg_header_layout_sidebar_background',
		'hfg_header_layout_sidebar_new_text_color',
	);

	/**
	 * Keys of the maps among Neve's own settings, component settings aside. Its lists (element orders, meta fields, icons, font variants) end otherwise.
	 *
	 * @var string
	 */
	const MAP_KEY_PATTERN = '/^(neve|hfg|nav-icon)_(.+_)?(alignment|appearance|background|colors|height|layout|margin|padding|position|radius|size|spacing|typeface|typeface_general|vspacing|width)$/';

	/**
	 * Allowlisted keys that hold text rather than CSS values.
	 */
	const TEXT_KEYS = array( 'nav-icon_menu_label' );

	/**
	 * {@inheritDoc}
	 */
	protected function get_id() {
		return 'site-set-theme-mod';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_label() {
		return __( 'Get or set an allowlisted theme setting', 'neve' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_description() {
		return __( 'Read or write a single allowlisted Neve theme setting not covered by the other abilities, e.g. scroll-to-top or form-field styling.', 'neve' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_annotations() {
		return array(
			'readonly'    => false,
			'destructive' => false,
			'idempotent'  => true,
		);
	}

	/**
	 * The allowlist, filterable at runtime.
	 *
	 * @return string[]
	 */
	private function allowlist() {
		/**
		 * Filters the theme_mods reachable through neve/site-set-theme-mod.
		 *
		 * Declare an added key that is not a Neve setting and holds a map with
		 * the `neve_ability_theme_mod_is_map` filter, so it is an object when empty.
		 *
		 * @param string[] $allowlist Theme mod keys.
		 */
		$list = (array) apply_filters( 'neve_abilities_theme_mod_allowlist', self::ALLOWLIST );

		return array_values( array_unique( $list ) );
	}

	/**
	 * Whether a theme mod holds a map, so its empty value is a JSON object.
	 *
	 * @param string $key Theme mod key.
	 * @return bool
	 */
	private function holds_map( string $key ): bool {
		return Component_Settings::holds_map( $key, 1 === preg_match( self::MAP_KEY_PATTERN, $key ) );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_input_schema() {
		return array(
			'type'       => 'object',
			'required'   => array( 'action', 'key' ),
			'properties' => array(
				'action' => array(
					'type'        => 'string',
					'enum'        => array( 'get', 'set' ),
					'description' => 'Whether to read ("get") or write ("set") the setting.',
				),
				'key'    => array(
					'type'        => 'string',
					'enum'        => $this->allowlist(),
					'description' => 'The allowlisted theme_mod key.',
				),
				'value'  => array(
					'description' => 'The value to write (required for "set"). May be a scalar or an object for structured settings.',
				),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_output_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'error'   => array(
					'type'       => 'object',
					'properties' => array(
						'code'    => array( 'type' => 'string' ),
						'message' => array( 'type' => 'string' ),
						'field'   => array( 'type' => 'string' ),
					),
				),
				'key'     => array( 'type' => 'string' ),
				'value'   => array(),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected function run( array $input ) {
		$action = isset( $input['action'] ) ? $input['action'] : 'get';
		$key    = isset( $input['key'] ) ? $input['key'] : '';

		if ( ! in_array( $key, $this->allowlist(), true ) ) {
			return $this->validation_issue(
				'key_not_allowed',
				sprintf( 'Invalid value for "%s".', 'key' ),
				'key'
			);
		}

		if ( 'set' === $action ) {
			if ( ! array_key_exists( 'value', $input ) ) {
				return $this->validation_issue(
					'missing_value',
					sprintf( 'Invalid value for "%s".', 'value' ),
					'value'
				);
			}

			$value = $this->sanitize_mod( $key, $input['value'] );
			if ( null === $value ) {
				return $this->validation_issue(
					'invalid_value',
					sprintf( 'Invalid value for "%s".', 'value' ),
					'value'
				);
			}

			// An empty object would replace the theme default.
			if ( array() !== $value ) {
				set_theme_mod( $key, $value );
			}
		}

		// The button is shown until the switch is turned off.
		$saved = get_theme_mod( $key, self::SCROLL_TO_TOP_STATUS === $key ? '1' : false );

		return array(
			'success' => true,
			'key'     => $key,
			'value'   => $this->holds_map( $key ) ? self::empty_maps_to_objects( $saved ) : $saved,
		);
	}

	/**
	 * Sanitize a value for its setting.
	 *
	 * @param string $key   Theme mod key.
	 * @param mixed  $value The incoming value.
	 * @return mixed The sanitized value, or null when it is invalid.
	 */
	private function sanitize_mod( string $key, $value ) {
		if ( self::SCROLL_TO_TOP_STATUS === $key ) {
			return $this->sanitize_switch( $value );
		}
		if ( 'nav-icon_svg_menu_icon' === $key ) {
			return $this->sanitize_svg( $value );
		}

		$value = $this->sanitize_value( $value );

		return in_array( $key, self::TEXT_KEYS, true ) ? $value : $this->sanitize_style_mod( $key, $value );
	}

	/**
	 * Keep the allowed SVG markup of an icon.
	 *
	 * @param mixed $value The incoming value.
	 * @return string|null Null when a non-empty value holds no SVG.
	 */
	private function sanitize_svg( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$svg = trim( neve_kses_svg( $value ) );

		return '' === $value || false !== stripos( $svg, '<svg' ) ? $svg : null;
	}

	/**
	 * Convert a boolean value to the '1' or '' that a Customizer switch stores.
	 *
	 * @param mixed $value The incoming value.
	 * @return '1'|''|null Null when the value is not a boolean.
	 */
	private function sanitize_switch( $value ) {
		if ( '' === $value ) {
			return '';
		}
		if ( ! is_scalar( $value ) || ! rest_is_boolean( $value ) ) {
			return null;
		}

		return rest_sanitize_boolean( $value ) ? '1' : '';
	}

	/**
	 * Lightly sanitize a value, preserving structured (array) settings without their empty members and with device units where the theme reads them.
	 *
	 * @param mixed $value The incoming value.
	 * @return mixed
	 */
	private function sanitize_value( $value ) {
		if ( is_array( $value ) ) {
			return map_deep( self::lift_device_units( $value ), 'sanitize_text_field' );
		}

		if ( is_string( $value ) ) {
			return sanitize_text_field( $value );
		}

		return $value;
	}
}
