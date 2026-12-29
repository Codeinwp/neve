<?php
/**
 *
 * Sanitize functions.
 *
 * Author:          Andrei Baicus <andrei@themeisle.com>
 * Created on:      20/08/2018
 *
 * @package Neve\Globals
 */

/**
 * Component grammar for rgb(), rgba(), hsl() and hsla() argument lists.
 *
 * @return string
 */
function neve_get_css_function_color_args(): string {
	$number = '-?(?:\d+(?:\.\d*)?|\.\d+)%?';

	return "{$number}\s*,\s*{$number}\s*,\s*{$number}(?:\s*,\s*{$number})?|{$number}\s+{$number}\s+{$number}(?:\s*\/\s*{$number})?";
}

/**
 * Check whether a value is a well formed CSS variable expression.
 *
 * @param mixed $value Value to check.
 *
 * @return bool
 */
function neve_is_css_var( $value ) {
	if ( ! is_string( $value ) ) {
		return false;
	}

	$value = trim( $value );

	if ( $value === '' || strlen( $value ) > 200 ) {
		return false;
	}

	$hex      = '#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})';
	$color_fn = '(?:rgb|rgba|hsl|hsla)\(\s*(?:' . neve_get_css_function_color_args() . ')\s*\)';
	$keyword  = '[a-z]+(?:-[a-z]+)*';
	$fallback = '(?:(?P>nv_var)|' . $hex . '|' . $color_fn . '|' . $keyword . ')';
	$pattern  = '/^(?P<nv_var>var\(\s*--[a-z0-9_-]+\s*(?:,\s*' . $fallback . '\s*)?\))$/i';

	return (bool) preg_match( $pattern, $value );
}

/**
 * Check whether a value is a single CSS gradient function.
 *
 * @param string $value Value to check.
 *
 * @return bool
 */
function neve_is_css_gradient( string $value ): bool {
	// Recursion keeps parentheses balanced, so nothing can follow the closing one.
	if ( ! preg_match( '/^(?:repeating-)?(?:linear|radial|conic)-gradient(\((?:[a-z0-9#%.,\s\/_-]|(?1))*\))$/i', trim( $value ) ) ) {
		return false;
	}

	// A function color stop may only be followed by its positions before the next stop.
	if ( preg_match_all( '/((?:rgb|rgba|hsl|hsla)\([^)]*\))([^,)]*)/i', $value, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			if ( ! neve_is_css_function_color( $match[1] ) || ! preg_match( '/^(?:\s*-?[\d.]+[a-z%]*)*+\s*$/i', $match[2] ) ) {
				return false;
			}
		}
	}

	if ( preg_match_all( '/#[0-9a-z]*/i', $value, $matches ) ) {
		foreach ( $matches[0] as $hex ) {
			if ( ! preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $hex ) ) {
				return false;
			}
		}
	}

	return true;
}

/**
 * Keep the palette colors that are valid colors under a CSS-safe slug.
 *
 * @param mixed $colors Map of palette slug to color.
 *
 * @return array<string, string> Sanitized colors by slug; invalid entries are left out.
 */
function neve_sanitize_palette_colors( $colors ) {
	if ( ! is_array( $colors ) ) {
		return [];
	}

	$clean = [];
	foreach ( $colors as $slug => $color ) {
		$color = neve_sanitize_colors( $color );
		if ( '' !== $color && sanitize_key( (string) $slug ) === $slug ) {
			$clean[ $slug ] = $color;
		}
	}

	return $clean;
}

/**
 * Normalize a global palette from the Customizer or stored theme mods.
 *
 * @param mixed $value Submitted or stored palette structure.
 * @return array{activePalette: int|string, palettes: array<int|string, array{name: string, colors: array<string, string>, allowDeletion?: mixed}>}
 */
function neve_sanitize_global_colors( $value ): array {
	$default = neve_get_global_colors_default();
	if ( is_string( $value ) ) {
		$value = json_decode( $value, true );
	}
	if ( ! is_array( $value ) || ! isset( $value['palettes'] ) || ! is_array( $value['palettes'] ) ) {
		return $default;
	}

	// The palette switch always reads both built-in palettes.
	$palettes = $default['palettes'];
	foreach ( $value['palettes'] as $slug => $palette ) {
		if ( ! is_array( $palette ) || ! isset( $palette['colors'] ) || ! is_array( $palette['colors'] ) ) {
			continue;
		}
		foreach ( $palette['colors'] as $key => $color ) {
			if ( sanitize_key( (string) $key ) !== $key ) {
				unset( $palette['colors'][ $key ] );
				continue;
			}
			$palette['colors'][ $key ] = neve_sanitize_colors( $color );
		}
		$palette['name']   = isset( $palette['name'] ) && is_string( $palette['name'] ) ? $palette['name'] : (string) $slug;
		$palettes[ $slug ] = $palette;
	}

	$active = $value['activePalette'] ?? null;
	if ( ( ! is_string( $active ) && ! is_int( $active ) ) || ! isset( $palettes[ $active ] ) ) {
		$active = $default['activePalette'];
	}
	unset( $value['flag'] );
	$value['activePalette'] = $active;
	$value['palettes']      = $palettes;
	return $value;
}

/**
 * Keep the custom global colors that have a CSS-safe slug, a valid color and a text label.
 *
 * @param mixed $value Submitted or stored custom colors.
 * @return array<string, array{label: string, val: string}>
 */
function neve_sanitize_global_custom_colors( $value ): array {
	if ( ! is_array( $value ) ) {
		return [];
	}
	// `flag` only triggers the Customizer change on deep edits.
	unset( $value['flag'] );

	$clean = [];
	foreach ( array_slice( $value, 0, \Neve\Customizer\Options\Colors_Background::CUSTOM_COLOR_LIMIT ) as $slug => $options ) {
		if ( ! is_array( $options ) || ! isset( $options['label'] ) || ! is_string( $options['label'] ) ) {
			continue;
		}
		$color = neve_sanitize_colors( $options['val'] ?? '' );
		if ( '' === $color || sanitize_key( (string) $slug ) !== $slug ) {
			continue;
		}
		$clean[ $slug ] = [
			'label' => substr( sanitize_text_field( $options['label'] ), 0, \Neve\Customizer\Options\Colors_Background::CUSTOM_COLOR_LABEL_MAX_LENGTH ),
			'val'   => $color,
		];
	}

	return $clean;
}

/**
 * Check whether a value is a single rgb(), rgba(), hsl() or hsla() color.
 *
 * @param string $value Value to check.
 *
 * @return bool
 */
function neve_is_css_function_color( string $value ): bool {
	return (bool) preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*(?:' . neve_get_css_function_color_args() . ')\s*\)$/i', trim( $value ) );
}

/**
 * Sanitize a color control value.
 *
 * @param mixed $value Color value: CSS variable, gradient, rgb(), rgba(), hsl(), hsla() or hex.
 *
 * @return string
 */
function neve_sanitize_colors( $value ) {
	if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
		return '';
	}

	$value = (string) $value;

	if ( neve_is_css_var( $value ) ) {
		return trim( $value );
	}

	if ( neve_is_css_gradient( $value ) ) {
		return trim( $value );
	}

	// Before the rgba parser, which only reads rgba(int,int,int,float).
	if ( neve_is_css_function_color( $value ) ) {
		return trim( $value );
	}

	// Is this an rgba color or a hex?
	$mode = ( false === strpos( $value, 'rgba' ) ) ? 'hex' : 'rgba';
	if ( 'rgba' === $mode ) {
		return neve_sanitize_rgba( $value );
	}

	$hex_color = sanitize_hex_color( $value );

	return null === $hex_color ? '' : $hex_color;
}

/**
 * Sanitize rgba color.
 *
 * @param mixed $value Color in rgba format.
 *
 * @return string Normalized rgba() color, or '' when the color is incomplete.
 */
function neve_sanitize_rgba( $value ) {
	if ( ! is_string( $value ) ) {
		return 'rgba(0,0,0,0)';
	}

	$parts = sscanf( str_replace( ' ', '', $value ), 'rgba(%d,%d,%d,%f)' );
	if ( ! is_array( $parts ) || in_array( null, $parts, true ) || ! is_finite( $parts[3] ) ) {
		return '';
	}

	list( $red, $green, $blue, $alpha ) = $parts;

	return 'rgba(' . $red . ',' . $green . ',' . $blue . ',' . $alpha . ')';
}

/**
 * Sanitize checkbox output.
 *
 * @param bool $value value to be sanitized.
 *
 * @return bool
 */
function neve_sanitize_checkbox( $value ) {
	return true === (bool) $value;
}

/**
 * Check if a string is in json format
 *
 * @param string $string Input.
 *
 * @return bool
 * @since 1.1.38
 */
function neve_is_json( $string ) {
	return is_string( $string ) && is_array( json_decode( $string, true ) );
}

/**
 * Sanitize values for range inputs.
 *
 * @param string $input Control input.
 *
 * @return string|float Returns json string or float.
 */
function neve_sanitize_range_value( $input ) {
	if ( ! neve_is_json( $input ) ) {
		return floatval( $input );
	}
	$range_value            = json_decode( $input, true );
	$range_value['desktop'] = isset( $range_value['desktop'] ) && is_numeric( $range_value['desktop'] ) ? floatval( $range_value['desktop'] ) : '';
	$range_value['tablet']  = isset( $range_value['tablet'] ) && is_numeric( $range_value['tablet'] ) ? floatval( $range_value['tablet'] ) : '';
	$range_value['mobile']  = isset( $range_value['mobile'] ) && is_numeric( $range_value['mobile'] ) ? floatval( $range_value['mobile'] ) : '';
	return wp_json_encode( $range_value );
}

/**
 * Sanitize font weight values.
 *
 * @param string $value font-weight value.
 *
 * @return string
 */
function neve_sanitize_font_weight( $value ) {
	$allowed = array( '100', '200', '300', '400', '500', '600', '700', '800', '900' );

	if ( ! in_array( (string) $value, $allowed, true ) ) {
		return '300';
	}

	return $value;
}

/**
 * Sanitize font weight values.
 *
 * @param string $value font-weight value.
 *
 * @return string
 */
function neve_sanitize_text_transform( $value ) {
	$allowed = array( 'none', 'capitalize', 'uppercase', 'lowercase' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'none';
	}

	return $value;
}

/**
 * Sanitize the background control.
 *
 * @param array $value input value.
 *
 * @return WP_Error | array
 */
function neve_sanitize_background( $value ) {
	if ( ! is_array( $value ) ) {
		return new WP_Error();
	}

	if ( ! isset( $value['type'] ) || ! in_array( $value['type'], array( 'image', 'color' ), true ) ) {
		return new WP_Error();
	}

	if ( ! isset( $value['focusPoint'] ) ) {
		$value['focusPoint'] = [
			'x' => 0.5,
			'y' => 0.5,
		];
	}

	foreach ( $value['focusPoint'] as $coordinate => $val ) {
		if ( is_numeric( $val ) ) {
			continue;
		}

		$val = 0;

		$value['focusPoint'][ $coordinate ] = $val;
	}


	$value['imageUrl']          = esc_url( $value['imageUrl'] ?? '' );
	$value['colorValue']        = neve_sanitize_colors( $value['colorValue'] ?? '' );
	$value['overlayColorValue'] = neve_sanitize_colors( $value['overlayColorValue'] ?? '' );

	$value['overlayOpacity'] = (int) ( $value['overlayOpacity'] ?? 0 );
	if ( $value['overlayOpacity'] > 100 || $value['overlayOpacity'] < 0 ) {
		$value['overlayOpacity'] = 50;
	}

	$value['fixed']       = (bool) ( $value['fixed'] ?? false );
	$value['useFeatured'] = (bool) ( $value['useFeatured'] ?? false );

	return $value;
}

/**
 * Sanitize the values of a CSS dimension array: sides, responsive sizes and their units.
 *
 * Nested arrays are sanitized recursively; any other value is kept only when it is a number,
 * a boolean, empty, a plain word or unit (`px`, `auto`) or the controls' `—` "no unit" choice, and is otherwise cleared.
 *
 * @param array<mixed> $value Dimension array.
 *
 * @return array<mixed>
 */
function neve_sanitize_css_dimensions( array $value ) {
	foreach ( $value as $key => $item ) {
		if ( is_array( $item ) ) {
			$value[ $key ] = neve_sanitize_css_dimensions( $item );
			continue;
		}

		if ( is_string( $item ) && ! is_numeric( $item ) && ! preg_match( '/^(?:[a-z%-]*|—)$/iu', $item ) ) {
			$value[ $key ] = '';
		}
	}

	return $value;
}

/**
 * Sanitize a font family name, rejecting anything that could close its CSS declaration.
 *
 * @param mixed $value Font family.
 *
 * @return string The sanitized font family, or '' when it is not a font family name.
 */
function neve_sanitize_font_family( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	// Checked after sanitize_text_field(), which turns a lone `<` into `&lt;`.
	$value = sanitize_text_field( $value );

	return preg_match( '/[;{}()<>]|\/\*/', $value ) ? '' : $value;
}

/**
 * Sanitize the button appearance control.
 *
 * @param mixed $value the control value.
 *
 * @return array<string, mixed>|string The value with every color field sanitized ('' when invalid), or '' when it is not an array or JSON object.
 */
function neve_sanitize_button_appearance( $value ) {
	if ( is_string( $value ) ) {
		$value = json_decode( $value, true );
	}

	if ( ! is_array( $value ) ) {
		return '';
	}

	foreach ( array( 'background', 'text', 'backgroundHover', 'textHover', 'shadowColor', 'shadowColorHover' ) as $field ) {
		if ( isset( $value[ $field ] ) ) {
			$value[ $field ] = neve_sanitize_colors( $value[ $field ] );
		}
	}

	foreach ( [ 'borderRadius', 'borderWidth', 'shadowProperties', 'shadowPropertiesHover' ] as $dimension ) {
		if ( isset( $value[ $dimension ] ) && is_array( $value[ $dimension ] ) ) {
			$value[ $dimension ] = neve_sanitize_css_dimensions( $value[ $dimension ] );
		}
	}

	return $value;
}

/**
 * Sanitize the typography control.
 *
 * @param array $value the control value.
 *
 * @return array
 */
function neve_sanitize_typography_control( $value ) {
	$keys = [
		'lineHeight',
		'letterSpacing',
		'fontWeight',
		'fontSize',
		'textTransform',
	];

	// Approve Keys.
	foreach ( $value as $key => $values ) {
		if ( ! in_array( $key, $keys, true ) ) {
			unset( $value[ $key ] );
		}
	}

	// Font Weight.
	if ( ! in_array( $value['fontWeight'], [ '100', '200', '300', '400', '500', '600', '700', '800', '900' ], true ) ) {
		$value['fontWeight'] = '300';
	}
	// Text Transform.
	if ( ! in_array( $value['textTransform'], [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ) {
		$value['textTransform'] = 'none';
	}

	// Make sure we deal with arrays.
	foreach ( [ 'letterSpacing', 'lineHeight', 'fontSize' ] as $value_type ) {
		$value[ $value_type ] = is_array( $value[ $value_type ] ) ? neve_sanitize_css_dimensions( $value[ $value_type ] ) : [];
	}

	return $value;
}

/**
 * Sanitize alignment.
 *
 * @param array $input alignment responsive array.
 *
 * @return array
 */
function neve_sanitize_alignment( $input ) {
	$default = [
		'mobile'  => 'left',
		'tablet'  => 'left',
		'desktop' => 'left',
	];
	$allowed = [ 'left', 'center', 'right', 'justify' ];

	if ( ! is_array( $input ) ) {
		return $default;
	}

	foreach ( $input as $device => $alignment ) {
		if ( ! in_array( $alignment, $allowed ) ) {
			$input[ $device ] = 'left';
		}
	}

	return $input;
}

/**
 * Sanitize position.
 *
 * @param array $input alignment responsive array.
 *
 * @return array
 */
function neve_sanitize_position( $input ) {
	$default = [
		'mobile'  => 'center',
		'tablet'  => 'center',
		'desktop' => 'center',
	];
	$allowed = [ 'flex-start', 'center', 'flex-end' ];

	if ( ! is_array( $input ) ) {
		return $default;
	}

	foreach ( $input as $device => $alignment ) {
		if ( ! in_array( $alignment, $allowed ) ) {
			$input[ $device ] = 'center';
		}
	}

	return $input;
}

/**
 * Sanitize meta order control.
 *
 * @param string $value Control input.
 */
function neve_sanitize_meta_ordering( $value ) {
	$allowed = array(
		'author',
		'category',
		'date',
		'comments',
		'reading',
	);

	if ( empty( $value ) ) {
		return wp_json_encode( $allowed );
	}

	$decoded = json_decode( $value, true );

	foreach ( $decoded as $val ) {
		if ( ! in_array( $val, $allowed, true ) ) {
			return wp_json_encode( $allowed );
		}
	}

	return $value;
}

/**
 * Sanitize meta repeater control.
 *
 * @param string $value Control input.
 */
function neve_sanitize_meta_repeater( $value ) {

	$sanitized_value = [];

	$allowed_slugs = [
		'author',
		'category',
		'date',
		'comments',
		'reading',
	];

	$allowed_properties = [
		'slug',
		'title',
		'visibility',
		'blocked',
		'hide_on_mobile',
		'meta_type',
		'field',
		'format',
		'fallback',
		'__kbKey',
	];

	if ( empty( $value ) ) {
		return wp_json_encode( $sanitized_value );
	}

	$decoded = json_decode( $value, true );

	foreach ( $decoded as $val ) {
		if ( isset( $val->slug ) && ! in_array( $val->slug, $allowed_slugs, true ) ) {
			return wp_json_encode( $sanitized_value );
		}

		foreach ( $val as $property => $value ) {
			if ( ! in_array( $property, $allowed_properties, true ) ) {
				return wp_json_encode( $sanitized_value );
			}
			$val[ $property ] = wp_kses_post( $value );
		}

		$sanitized_value[] = $val;
	}

	return wp_json_encode( $sanitized_value );
}

/**
 * Sanitize the social icons repeater control.
 *
 * Unknown properties are dropped and items with a network that core can't render are removed.
 *
 * @param string|array<int, mixed> $value Control input.
 *
 * @return string
 */
function neve_sanitize_social_icons( $value ) {
	$decoded = is_string( $value ) ? json_decode( $value, true ) : $value;

	if ( ! is_array( $decoded ) ) {
		return wp_json_encode( [] );
	}

	$networks        = \HFG\Core\Components\SocialIcons::get_networks();
	$sanitized_value = [];

	foreach ( $decoded as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['network'] ) || ! is_string( $item['network'] ) || ! isset( $networks[ $item['network'] ] ) ) {
			continue;
		}

		$sanitized_item = [
			'title'      => isset( $item['title'] ) && is_string( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
			'network'    => $item['network'],
			'url'        => isset( $item['url'] ) && is_string( $item['url'] ) ? esc_url_raw( $item['url'] ) : '',
			'visibility' => isset( $item['visibility'] ) && $item['visibility'] === 'no' ? 'no' : 'yes',
		];

		// The repeater control stores this key to keep keyboard sorting stable.
		if ( isset( $item['__kbKey'] ) && is_string( $item['__kbKey'] ) ) {
			$sanitized_item['__kbKey'] = sanitize_text_field( $item['__kbKey'] );
		}

		$sanitized_value[] = $sanitized_item;
	}

	return wp_json_encode( $sanitized_value );
}

/**
 * Sanitize blend mode option.
 *
 * @param string $input Control input.
 *
 * @return string
 */
function neve_sanitize_blend_mode( $input ) {
	$blend_mode_options = [ 'normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'saturation', 'color', 'difference', 'exclusion', 'hue', 'luminosity' ];
	if ( ! in_array( $input, $blend_mode_options, true ) ) {
		return 'normal';
	}
	return $input;
}

/**
 * Sanitize the container layout value
 *
 * @param string $value value from the control.
 *
 * @return string
 */
function neve_sanitize_container_layout( $value ) {
	$allowed_values = array( 'contained', 'full-width' );
	if ( ! in_array( $value, $allowed_values, true ) ) {
		return 'contained';
	}

	return esc_html( $value );
}

/**
 * Sanitize Button Type option.
 *
 * @param string $value the control value.
 *
 * @return string
 */
function neve_sanitize_button_type( $value ) {
	if ( ! in_array( $value, [ 'primary', 'secondary' ], true ) ) {
		return 'primary';
	}

	return $value;
}

/**
 * Sanitize VSpacing type.
 *
 * @param string $value the control value.
 *
 * @return string
 */
function neve_sanitize_vspace_type( $value ) {
	return ! in_array( $value, [ 'inherit', 'specific' ], true ) ? 'inherit' : $value;
}

/**
 * Sanitize font variants.
 *
 * @param string[] $value the incoming value.
 *
 * @return string[]
 */
function neve_sanitize_font_variants( $value ) {
	$allowed = [
		'100',
		'200',
		'300',
		'400',
		'500',
		'600',
		'700',
		'800',
		'900',
		'100italic',
		'200italic',
		'300italic',
		'400italic',
		'500italic',
		'600italic',
		'700italic',
		'800italic',
		'900italic',
	];
	if ( ! is_array( $value ) ) {
		return [];
	}

	foreach ( $value as $variant ) {
		if ( in_array( $variant, $allowed, true ) ) {
			continue;
		}
		$key = array_search( $variant, $value );
		unset( $value[ $key ] );
	}

	return $value;
}
