<?php
/**
 * CSS Variables trait
 */

namespace Neve\Core\Styles;

use Neve\Core\Settings\Config;
use Neve\Core\Settings\Mods;
use Neve\Core\Traits\Theme_Mods;

/**
 * Trait Css_Vars
 *
 * @since 3.0.0
 */
trait Css_Vars {
	use Theme_Mods;

	/**
	 * Get container rules.
	 *
	 * @return array[]
	 */
	public function get_container_rules() {
		return [
			'--container' => [
				Dynamic_Selector::META_KEY           => Config::MODS_CONTAINER_WIDTH,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'px',
				Dynamic_Selector::META_DEFAULT       => '{ "mobile": 748, "tablet": 992, "desktop": 1170 }',
			],
		];
	}

	/**
	 * Get button rules.
	 *
	 * @return array
	 */
	public function get_button_rules() {
		$mod_key_primary   = Config::MODS_BUTTON_PRIMARY_STYLE;
		$default_primary   = neve_get_button_appearance_default();
		$mod_key_secondary = Config::MODS_BUTTON_SECONDARY_STYLE;
		$default_secondary = neve_get_button_appearance_default( 'secondary' );

		$rules = [
			'--primarybtnbg'             => [
				Dynamic_Selector::META_KEY => $mod_key_primary . '.background',
			],
			'--secondarybtnbg'           => [
				Dynamic_Selector::META_KEY => $mod_key_secondary . '.background',
			],
			'--primarybtnhoverbg'        => [
				Dynamic_Selector::META_KEY => $mod_key_primary . '.backgroundHover',
			],
			'--secondarybtnhoverbg'      => [
				Dynamic_Selector::META_KEY => $mod_key_secondary . '.backgroundHover',
			],
			'--primarybtncolor'          => [
				Dynamic_Selector::META_KEY => $mod_key_primary . '.text',
			],
			'--secondarybtncolor'        => [
				Dynamic_Selector::META_KEY => $mod_key_secondary . '.text',
			],
			'--primarybtnhovercolor'     => [
				Dynamic_Selector::META_KEY => $mod_key_primary . '.textHover',
			],
			'--secondarybtnhovercolor'   => [
				Dynamic_Selector::META_KEY => $mod_key_secondary . '.textHover',
			],
			'--primarybtnborderradius'   => [
				Dynamic_Selector::META_KEY    => $mod_key_primary . '.borderRadius',
				Dynamic_Selector::META_SUFFIX => 'px',
				'directional-prop'            => Config::CSS_PROP_BORDER_RADIUS,
			],
			'--secondarybtnborderradius' => [
				Dynamic_Selector::META_KEY    => $mod_key_secondary . '.borderRadius',
				Dynamic_Selector::META_SUFFIX => 'px',
				'directional-prop'            => Config::CSS_PROP_BORDER_RADIUS,
			],
		];


		$primary_values   = get_theme_mod( $mod_key_primary, $default_primary );
		$secondary_values = get_theme_mod( $mod_key_secondary, $default_secondary );

		// Button Shadow Primary
		if ( isset( $primary_values['useShadow'] ) && ! empty( $primary_values['useShadow'] ) ) {
			$rules['--primarybtnshadow'] = [
				Dynamic_Selector::META_KEY    => $mod_key_primary . '.shadowColor',
				Dynamic_Selector::META_DEFAULT       => 'none',
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) use ($primary_values) {
					return Css_Prop::box_shadow( $css_prop, $value, $primary_values['shadowProperties'] );
				}
			];
		}

		// Button Shadow Primary Hover
		if ( isset( $primary_values['useShadowHover'] ) && ! empty( $primary_values['useShadowHover'] ) ) {
			$rules['--primarybtnhovershadow'] = [
				Dynamic_Selector::META_KEY    => $mod_key_primary . '.shadowColorHover',
				Dynamic_Selector::META_DEFAULT       => 'none',
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) use ($primary_values) {
					return Css_Prop::box_shadow( $css_prop, $value, $primary_values['shadowPropertiesHover'] );
				}
			];
		}

		// Button Shadow Secondary
		if ( isset( $secondary_values['useShadow'] ) && ! empty( $secondary_values['useShadow'] ) ) {
			$rules['--secondarybtnshadow'] = [
				Dynamic_Selector::META_KEY    => $mod_key_secondary . '.shadowColor',
				Dynamic_Selector::META_DEFAULT       => 'none',
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) use ($secondary_values) {
					return Css_Prop::box_shadow( $css_prop, $value, $secondary_values['shadowProperties'] );
				}
			];
		}

		// Button Shadow Secondary Hover
		if ( isset( $secondary_values['useShadowHover'] ) && ! empty( $secondary_values['useShadowHover'] ) ) {
			$rules['--secondarybtnhovershadow'] = [
				Dynamic_Selector::META_KEY    => $mod_key_secondary . '.shadowColorHover',
				Dynamic_Selector::META_DEFAULT       => 'none',
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) use ($secondary_values) {
					return Css_Prop::box_shadow( $css_prop, $value, $secondary_values['shadowPropertiesHover'] );
				}
			];
		}

		// Border Width
		if ( isset( $primary_values['type'] ) && $primary_values['type'] === 'outline' ) {
			$rules['--primarybtnborderwidth'] = [
				Dynamic_Selector::META_KEY    => $mod_key_primary . '.borderWidth',
				Dynamic_Selector::META_SUFFIX => 'px',
				'directional-prop'            => Config::CSS_PROP_BORDER_WIDTH,
			];
		}
		if ( isset( $secondary_values['type'] ) && $secondary_values['type'] === 'outline' ) {
			$rules['--secondarybtnborderwidth'] = [
				Dynamic_Selector::META_KEY    => $mod_key_secondary . '.borderWidth',
				Dynamic_Selector::META_SUFFIX => 'px',
				'directional-prop'            => Config::CSS_PROP_BORDER_WIDTH,
			];
		}

		$mod_key_primary       = Config::MODS_BUTTON_PRIMARY_PADDING;
		$default_primary       = Mods::get_alternative_mod_default( Config::MODS_BUTTON_PRIMARY_PADDING );

		$rules['--btnpadding'] = [
			Dynamic_Selector::META_KEY           => $mod_key_primary,
			Dynamic_Selector::META_DEFAULT       => $default_primary,
			Dynamic_Selector::META_IS_RESPONSIVE => true,
			Dynamic_Selector::META_SUFFIX => 'responsive_unit',
			Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
				$mod_key_primary = Config::MODS_BUTTON_PRIMARY_STYLE;
				$default_primary = neve_get_button_appearance_default();

				$mod_key_secondary = Config::MODS_BUTTON_SECONDARY_STYLE;
				$default_secondary = neve_get_button_appearance_default( 'secondary' );

				$values   = [
					'primary'   => get_theme_mod( $mod_key_primary, $default_primary ),
					'secondary' => get_theme_mod( $mod_key_secondary, $default_secondary ),
				];
				$paddings = [
					'primary'   => $value,
					'secondary' => $value,
				];

				foreach ( $values as $btn_type => $appearance_values ) {
					if ( ! isset( $appearance_values['type'] ) || $appearance_values['type'] !== 'outline' ) {
						continue;
					}
					$border_width = $appearance_values['borderWidth'];

					foreach ( $paddings[ $btn_type ] as $direction => $padding_value ) {
						if ( ! isset( $border_width[ $direction ] ) || absint( $border_width[ $direction ] ) === 0 ) {
							continue;
						}
						if(  ! is_numeric( $padding_value ) ){
							continue;
						}

						$suffix_css_prop = $btn_type === 'primary' ? '--primarybtnpadding' : '--secondarybtnpadding';
						$suffix =  Css_Prop::get_suffix( $meta, $device, $value, $suffix_css_prop );
						$paddings[ $btn_type ][ 'is_outline_button_padding' ] = true;
						$paddings[ $btn_type ][ $direction ]                  = 'calc(' . $padding_value . $suffix . ' - ' . $border_width[ $direction ] . 'px)';
					}
				}
				$final_value_default   = Css_Prop::transform_directional_prop( $meta, $device, $value, '--btnpadding', Config::CSS_PROP_PADDING );
				$final_value_primary   = Css_Prop::transform_directional_prop( $meta, $device, $paddings['primary'], '--primarybtnpadding', Config::CSS_PROP_PADDING );
				$final_value_secondary = Css_Prop::transform_directional_prop( $meta, $device, $paddings['secondary'], '--secondarybtnpadding', Config::CSS_PROP_PADDING );

				return $final_value_default . $final_value_primary . $final_value_secondary;
			},
			'directional-prop'                   => Config::CSS_PROP_PADDING,
		];

		$mod_key_primary             = Config::MODS_BUTTON_TYPEFACE;
		$rules['--btnfs']            = [
			Dynamic_Selector::META_KEY           => $mod_key_primary . '.fontSize',
			Dynamic_Selector::META_IS_RESPONSIVE => true,
		];
		$rules['--btnlineheight']    = [
			Dynamic_Selector::META_KEY           => $mod_key_primary . '.lineHeight',
			Dynamic_Selector::META_IS_RESPONSIVE => true,
		];
		$rules['--btnletterspacing'] = [
			Dynamic_Selector::META_KEY           => $mod_key_primary . '.letterSpacing',
			Dynamic_Selector::META_IS_RESPONSIVE => true,
			Dynamic_Selector::META_SUFFIX        => 'px',
		];
		$rules['--btntexttransform'] = [
			Dynamic_Selector::META_KEY           => $mod_key_primary . '.textTransform',
			Dynamic_Selector::META_IS_RESPONSIVE => false,
		];
		$rules['--btnfontweight']    = [
			Dynamic_Selector::META_KEY => $mod_key_primary . '.fontWeight',
		];

		return array_merge( $rules, $this->get_secondary_button_rules() );
	}

	/**
	 * Get the rules that apply only to the secondary button. Unset values keep the shared button values.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_secondary_button_rules() {
		$typeface = Config::MODS_BUTTON_SECONDARY_CUSTOM_TYPEFACE;
		$rules    = [
			'--secondarybtntexttransform' => [
				Dynamic_Selector::META_KEY => $typeface . '.textTransform',
			],
			'--secondarybtnfontweight'    => [
				Dynamic_Selector::META_KEY    => $typeface . '.fontWeight',
				Dynamic_Selector::META_FILTER => function ( $css_prop, $value ) {
					// 'none' is the reset choice, not a CSS weight.
					return is_numeric( $value ) ? $css_prop . ':' . $value . ';' : '';
				},
			],
		];

		// A responsive rule skips the devices without a value, which would then inherit the smaller device's secondary value.
		foreach ( [ Dynamic_Selector::MOBILE, Dynamic_Selector::TABLET, Dynamic_Selector::DESKTOP ] as $device ) {
			$rules[ '--secondarybtnpadding-' . $device ] = [
				Dynamic_Selector::META_KEY         => Config::MODS_BUTTON_SECONDARY_CUSTOM_PADDING,
				Dynamic_Selector::META_DEVICE_ONLY => $device,
				Dynamic_Selector::META_FILTER      => function ( $css_prop, $value, $meta, $device ) {
					$padding = is_array( $value ) ? $this->get_secondary_button_padding( $value, $device ) : '';

					return $padding === '' ? '' : '--secondarybtnpadding:' . $padding . ';';
				},
			];
			$rules[ '--secondarybtnfs-' . $device ]      = [
				Dynamic_Selector::META_KEY         => $typeface . '.fontSize',
				Dynamic_Selector::META_DEVICE_ONLY => $device,
				Dynamic_Selector::META_FILTER      => function ( $css_prop, $value, $meta, $device ) {
					// `initial` makes var() use its fallback, the shared size.
					$size = isset( $value[ $device ] ) && is_numeric( $value[ $device ] ) ? $value[ $device ] . Css_Prop::get_suffix_responsive( $meta, $device ) : 'initial';

					return '--secondarybtnfs:' . $size . ';';
				},
			];
		}

		return $rules;
	}

	/**
	 * Get the secondary button padding for a device. Sides that are not set keep the shared value and unit.
	 *
	 * @param array<string, array<string, int|float|string>|string> $padding Secondary padding, by device, with the `<device>-unit` keys.
	 * @param string                                                $device  Device name.
	 *
	 * @return string Empty when the shared padding rule already covers the device.
	 */
	private function get_secondary_button_padding( $padding, $device ) {
		$shared        = Mods::to_json( Config::MODS_BUTTON_PRIMARY_PADDING, Mods::get_alternative_mod_default( Config::MODS_BUTTON_PRIMARY_PADDING ) );
		$shared        = is_array( $shared ) ? $shared : [];
		$shared_device = $this->get_shared_padding_device( $shared, $device );

		if ( empty( $padding[ $device ] ) ) {
			if ( $shared_device === $device ) {
				return '';
			}
			if ( $shared_device === '' ) {
				return 'initial';
			}
		}

		$own          = isset( $padding[ $device ] ) ? (array) $padding[ $device ] : [];
		$unit         = Css_Prop::get_unit_responsive( [ Dynamic_Selector::META_KEY => Config::MODS_BUTTON_SECONDARY_CUSTOM_PADDING ], $device );
		$fallback     = $this->get_shared_padding_sides( $shared, $shared_device );
		$border_width = $this->get_secondary_button_border_width();
		$sides        = [];

		foreach ( Config::$directional_keys as $side ) {
			$size   = $this->get_padding_side( $own, $side, $unit, $fallback[ $side ] );
			$border = isset( $border_width[ $side ] ) ? absint( $border_width[ $side ] ) : 0;

			$sides[] = $border > 0 ? 'calc(' . $size . ' - ' . $border . 'px)' : $size;
		}

		return implode( ' ', $sides );
	}

	/**
	 * Get the device whose shared padding applies on a device: itself, or the nearest smaller one that has a value.
	 *
	 * @param array<string, mixed> $shared Shared button padding.
	 * @param string               $device Device name.
	 *
	 * @return string Empty when no shared padding applies.
	 */
	private function get_shared_padding_device( $shared, $device ) {
		$devices = [ Dynamic_Selector::DESKTOP, Dynamic_Selector::TABLET, Dynamic_Selector::MOBILE ];

		foreach ( array_slice( $devices, (int) array_search( $device, $devices, true ) ) as $candidate ) {
			$sides = isset( $shared[ $candidate ] ) ? (array) $shared[ $candidate ] : [];
			if ( ! empty( array_filter( array_intersect_key( $sides, array_flip( Config::$directional_keys ) ), 'is_numeric' ) ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Get every side of the shared padding with its unit.
	 *
	 * @param array<string, mixed> $shared Shared button padding.
	 * @param string               $device Device that holds the value, or empty when none does.
	 *
	 * @return array<string, string>
	 */
	private function get_shared_padding_sides( $shared, $device ) {
		if ( $device === '' ) {
			// Same as the stylesheet's fallback.
			return [
				'top'    => '7px',
				'right'  => '12px',
				'bottom' => '7px',
				'left'   => '12px',
			];
		}

		$unit  = Css_Prop::get_unit_responsive(
			[
				Dynamic_Selector::META_KEY     => Config::MODS_BUTTON_PRIMARY_PADDING,
				Dynamic_Selector::META_DEFAULT => Mods::get_alternative_mod_default( Config::MODS_BUTTON_PRIMARY_PADDING ),
			],
			$device
		);
		$sides = [];
		foreach ( Config::$directional_keys as $side ) {
			$sides[ $side ] = $this->get_padding_side( $shared[ $device ], $side, $unit, '0px' );
		}

		return $sides;
	}

	/**
	 * Get one side of a padding value with its unit.
	 *
	 * @param array<string, int|float|string> $padding  Padding of one device.
	 * @param string                          $side     Side name.
	 * @param string                          $unit     CSS unit.
	 * @param string                          $fallback Size to use when the side is not set.
	 *
	 * @return string
	 */
	private function get_padding_side( $padding, $side, $unit, $fallback ) {
		return isset( $padding[ $side ] ) && is_numeric( $padding[ $side ] ) ? $padding[ $side ] . $unit : $fallback;
	}

	/**
	 * Get the border width that the secondary button padding has to make room for.
	 *
	 * @return array<string, int|string> Empty when the button has no outline.
	 */
	private function get_secondary_button_border_width() {
		$appearance = get_theme_mod( Config::MODS_BUTTON_SECONDARY_STYLE, neve_get_button_appearance_default( 'secondary' ) );

		if ( ! isset( $appearance['type'], $appearance['borderWidth'] ) || $appearance['type'] !== 'outline' ) {
			return [];
		}

		return (array) $appearance['borderWidth'];
	}

	/**
	 * Get the common typography rules
	 *
	 * @retun array
	 */
	public function get_typography_rules() {
		$default = Mods::get_alternative_mod_default( Config::MODS_TYPEFACE_GENERAL );
		$mod_key = Config::MODS_TYPEFACE_GENERAL;

		$rules = [
			'--bodyfontfamily'     => [
				Dynamic_Selector::META_KEY     => Config::MODS_FONT_GENERAL,
				Dynamic_Selector::META_DEFAULT => Mods::get_alternative_mod_default( Config::MODS_FONT_GENERAL ),
			],
			'--bodyfontsize'       => [
				Dynamic_Selector::META_KEY           => $mod_key . '.fontSize',
				Dynamic_Selector::META_DEFAULT       => $default['fontSize'],
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'px',
			],
			'--bodylineheight'     => [
				Dynamic_Selector::META_KEY           => $mod_key . '.lineHeight',
				Dynamic_Selector::META_DEFAULT       => $default['lineHeight'],
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => '',
			],
			'--bodyletterspacing'  => [
				Dynamic_Selector::META_KEY           => $mod_key . '.letterSpacing',
				Dynamic_Selector::META_DEFAULT       => $default['letterSpacing'],
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'px',
			],
			'--bodyfontweight'     => [
				Dynamic_Selector::META_KEY     => $mod_key . '.fontWeight',
				Dynamic_Selector::META_DEFAULT => $default['fontWeight'],
				'font'                         => 'mods_' . Config::MODS_FONT_HEADINGS,
			],
			'--bodytexttransform'  => [
				Dynamic_Selector::META_KEY => $mod_key . '.textTransform',
			],
			'--headingsfontfamily' => [
				Dynamic_Selector::META_KEY => Config::MODS_FONT_HEADINGS,
			],
			'--headingcolor' => [
				Dynamic_Selector::META_KEY => Config::MODS_COLOR_HEADINGS,
			]
		];
		foreach ( neve_get_headings_selectors() as $id => $heading_selector ) {

			$composed_key = sprintf( 'neve_%s_typeface_general', $id );
			$mod_key      = $composed_key;
			$default      = Mods::get_alternative_mod_default( $composed_key );

			$rules[ '--' . $id . 'fontfamily' ] = [
				Dynamic_Selector::META_KEY           => $this->get_mod_key_heading_fontfamily( $id )
			];

			$rules[ '--' . $id . 'fontsize' ] = [
				Dynamic_Selector::META_KEY           => $mod_key . '.fontSize',
				Dynamic_Selector::META_DEFAULT       => $default['fontSize'],
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'px',
			];

			$rules[ '--' . $id . 'fontweight' ] = [
				Dynamic_Selector::META_KEY     => $mod_key . '.fontWeight',
				Dynamic_Selector::META_DEFAULT => $default['fontWeight'],
				'font'                         => 'mods_' . Config::MODS_FONT_HEADINGS,
			];

			$rules[ '--' . $id . 'lineheight' ] = [
				Dynamic_Selector::META_KEY           => $mod_key . '.lineHeight',
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_DEFAULT       => $default['lineHeight'],
				Dynamic_Selector::META_SUFFIX        => '',
			];

			$rules[ '--' . $id . 'letterspacing' ] = [
				Dynamic_Selector::META_KEY           => $mod_key . '.letterSpacing',
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_DEFAULT       => $default['letterSpacing'],
				Dynamic_Selector::META_SUFFIX        => 'px',
			];

			$rules[ '--' . $id . 'texttransform' ] = [
				Dynamic_Selector::META_KEY     => $mod_key . '.textTransform',
				Dynamic_Selector::META_DEFAULT => $default['textTransform'],
			];
		}

		return $rules;
	}

}
