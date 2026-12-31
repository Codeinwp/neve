<?php
/**
 * The settings of header and footer builder components, as abilities read and write them.
 *
 * Every component registers its settings with the HFG settings manager on
 * `init`, whether or not the Customizer loads, with the sanitize callback the
 * Customizer applies. This class reads that registry, so a component added by
 * a later version or by Neve Pro is covered without a list kept here, and a
 * value is stored the way the Customizer stores it.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

use HFG\Core\Components\Utility\SearchIconButton;
use HFG\Core\Settings\Manager as SettingsManager;

/**
 * Class Component_Settings
 *
 * @package Neve\Abilities
 *
 * @phpstan-type Setting array{id: string, label: string, tab: string, kind: 'boolean'|'number'|'object'|'string', json: bool, default: mixed, callback: callable, choices: list<string>, set_with: string}
 */
class Component_Settings {

	/**
	 * Control types that only arrange the Customizer screen and hold no value of their own.
	 */
	const UI_ONLY_TYPES = array(
		'hidden',
		'Neve\Customizer\Controls\Heading',
		'Neve\Customizer\Controls\Button',
		'Neve\Customizer\Controls\React\Instructions_Control',
	);

	/**
	 * Theme mods another ability writes, by the ability and field that write them, so each has one write path.
	 */
	const OWNED_ELSEWHERE = array(
		'logo_show_title'          => 'neve/appearance-update (identity.display_site_title)',
		'logo_display'             => 'neve/appearance-update (identity.display_site_title)',
		'logo_show_tagline'        => 'neve/appearance-update (identity.display_tagline)',
		'footer_copyright_content' => 'neve/footer-configure (copyright)',
	);

	/**
	 * Sanitize callbacks whose values are text or markup printed in HTML, never in CSS.
	 */
	const TEXT_CALLBACKS = array(
		'wp_filter_nohtml_kses',
		'sanitize_text_field',
		'wp_kses_post',
		'neve_kses_svg',
		'sanitize_key',
		'absint',
	);

	/**
	 * Sanitize callbacks that store an object whatever the default holds: the button appearance registers none, and on sites
	 * that kept the legacy builder the alignment default is one word, which neve_sanitize_alignment() replaces with its own.
	 */
	const OBJECT_CALLBACKS = array( 'neve_sanitize_button_appearance', 'neve_sanitize_alignment' );

	/**
	 * The options of radio buttons that name their set with "is_for", by that name. The Customizer script defines them
	 * (assets/apps/customizer-controls/src/radio-buttons/RadioButtonsComponent.js); a test keeps the two equal.
	 */
	const RADIO_CHOICES = array(
		'logo'              => array( 'default', 'logoTitle', 'titleLogo', 'logoTopTitle' ),
		'menu'              => array( 'style-plain', 'style-full-height', 'style-border-bottom', 'style-border-top' ),
		'account_component' => array( 'user_icon_style1', 'user_icon_style2', 'user_icon_style3', 'user_icon_style4', 'user_icon_style5', 'user_icon_style6', 'user_avatar', 'none' ),
		'cart_component'    => array( 'cart-icon-style1', 'cart-icon-style2', 'cart-icon-style3', 'cart-icon-style4', 'cart-icon-style5', 'cart-icon-style6' ),
		'palette_switch'    => array( 'contrast', 'night', 'toggle', 'accessibility' ),
		'scroll_to_top'     => array( 'stt-icon-style-1', 'stt-icon-style-2', 'stt-icon-style-3', 'stt-icon-style-4', 'stt-icon-style-5', 'stt-icon-style-6' ),
		'menu_caret'        => array( 'mc-icon-style-1', 'mc-icon-style-2', 'mc-icon-style-3', 'mc-icon-style-4', 'mc-icon-style-5', 'mc-icon-style-6' ),
		'search_icon'       => array( SearchIconButton::DEFAULT_ICON, 'hfgs-icon-style-2', 'hfgs-icon-style-3', 'hfgs-icon-style-4', 'hfgs-icon-style-5', SearchIconButton::CUSTOM_ICON ),
	);

	/**
	 * The writable settings of a component, by key (the setting id without the component prefix).
	 *
	 * @param string $component Component id.
	 * @return array<string, Setting>
	 */
	public static function catalogue( $component ) {
		$manager = SettingsManager::get_instance();
		$prefix  = $component . '_';
		$out     = array();

		foreach ( $manager->get_settings_group( $component ) as $id ) {
			$args = $manager->get_setting( $id );
			if ( ! is_array( $args ) || ! self::holds_a_value( $args ) ) {
				continue;
			}

			$choices = self::choices( $args );
			if ( null === $choices ) {
				// Options only the Customizer script knows: not offered, rather than written unchecked.
				continue;
			}

			$key = 0 === strpos( $id, $prefix ) ? substr( $id, strlen( $prefix ) ) : $id;

			$out[ $key ] = array(
				'id'       => $id,
				'label'    => isset( $args['label'] ) ? wp_strip_all_tags( (string) $args['label'] ) : '',
				'tab'      => isset( $args['tab'] ) ? (string) $args['tab'] : '',
				'kind'     => self::kind( $args ),
				'json'     => isset( $args['default'] ) && self::is_json_object( $args['default'] ),
				'default'  => isset( $args['default'] ) ? $args['default'] : null,
				'callback' => $args['sanitize_callback'],
				'choices'  => $choices,
				'set_with' => self::owner( $id ),
			);

			foreach ( self::companions( $args ) as $companion_id => $companion ) {
				$companion_key = 0 === strpos( $companion_id, $prefix ) ? substr( $companion_id, strlen( $prefix ) ) : $companion_id;

				$out[ $companion_key ] = array(
					'id'       => $companion_id,
					'label'    => $out[ $key ]['label'] . ': Custom SVG',
					'tab'      => $out[ $key ]['tab'],
					'kind'     => self::kind( $companion ),
					'json'     => false,
					'default'  => $companion['default'],
					'callback' => $companion['sanitize_callback'],
					'choices'  => array(),
					'set_with' => self::owner( $companion_id ),
				);
			}
		}

		return $out;
	}

	/**
	 * The saved value of a setting, in the form a caller sends it back; null when none is saved, so the theme default applies.
	 *
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @phpstan-param Setting $setting
	 * @return mixed
	 */
	public static function current_value( array $setting ) {
		if ( ! array_key_exists( $setting['id'], get_theme_mods() ) ) {
			return null;
		}

		return self::to_json_value( $setting, get_theme_mod( $setting['id'] ) );
	}

	/**
	 * Validate, merge and sanitize one sent value the way the Customizer would save it.
	 *
	 * @param Abstract_Ability     $ability The ability, for its shared sanitizers.
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @param mixed                $sent    The value as sent.
	 * @param array<string, mixed> $earlier Values earlier entries of the same call gave settings, by theme mod key; an object merges onto its own.
	 * @phpstan-param Setting $setting
	 * @return array{ok: false}|array{ok: true, value: mixed, adjusted: bool, changed: bool} The value to store, whether the theme changed what was sent, and whether storing it changes the current value; ok false when it is refused.
	 */
	public static function prepare( Abstract_Ability $ability, array $setting, $sent, array $earlier = array() ) {
		$refused = array( 'ok' => false );

		switch ( $setting['kind'] ) {
			case 'boolean':
				if ( ! is_bool( $sent ) ) {
					return $refused;
				}
				break;
			case 'number':
				if ( ! is_int( $sent ) && ! is_float( $sent ) ) {
					return $refused;
				}
				break;
			case 'object':
				if ( is_string( $sent ) && self::is_json_object( $sent ) ) {
					$sent = json_decode( $sent, true );
				}
				if ( ! is_array( $sent ) ) {
					return $refused;
				}
				break;
			default:
				if ( ! is_string( $sent ) ) {
					return $refused;
				}
		}

		if ( ! self::within_choices( $setting, $sent ) ) {
			return $refused;
		}

		$value   = $sent;
		$current = null;
		if ( 'object' === $setting['kind'] ) {
			// An earlier entry of this call comes first: a dry run stores nothing, and Neve's request cache of theme mods
			// (Mods::get()) does not see a write, so the stored value is read past it.
			$current = array_key_exists( $setting['id'], $earlier ) ? $earlier[ $setting['id'] ] : get_theme_mod( $setting['id'], $setting['default'] );
			$current = is_string( $current ) ? json_decode( $current, true ) : $current;
			$current = is_array( $current ) ? $current : array();
			// The Customizer's sanitizers keep any shape, and the CSS built from a value of another shape warns on every page view.
			if ( ! self::conforms( $sent, self::shape( $setting, $current ) ) ) {
				return $refused;
			}
			// Only the keys sent change, as in neve/appearance-update.
			$sent  = Abstract_Ability::without_empty_objects( $sent );
			$value = self::merge( $sent, $current );
			if ( $setting['json'] ) {
				$value = wp_json_encode( $value );
			}
		}

		$sanitized = $ability->sanitize_component_value( $setting['callback'], $value, ! in_array( $setting['callback'], self::TEXT_CALLBACKS, true ) );
		if ( null === $sanitized ) {
			return $refused;
		}

		$saved = self::for_reply( $setting, $sanitized );

		return array(
			'ok'       => true,
			'value'    => $sanitized,
			'adjusted' => ! self::keeps( $sent, $saved ),
			// A partial object is merged onto the defaults, so saving it unchanged would pin them.
			'changed'  => null === $current || ! self::keeps( $saved, $current ),
		);
	}

	/**
	 * The ability and field that write a theme mod instead, or '' when the component settings do.
	 *
	 * @param string $id Theme mod key.
	 * @return string
	 */
	public static function owner( $id ) {
		if ( isset( self::OWNED_ELSEWHERE[ $id ] ) ) {
			return self::OWNED_ELSEWHERE[ $id ];
		}

		/** This filter is documented in inc/abilities/site_set_theme_mod.php */
		$allowlist = (array) apply_filters( 'neve_abilities_theme_mod_allowlist', Site_Set_Theme_Mod::ALLOWLIST );

		return in_array( $id, $allowlist, true ) ? 'neve/site-set-theme-mod' : '';
	}

	/**
	 * A value as a caller reads it: objects decoded, and the slashes wp_filter_nohtml_kses() adds removed.
	 *
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @param mixed                $value   Stored value.
	 * @phpstan-param Setting $setting
	 * @return mixed
	 */
	public static function for_reply( array $setting, $value ) {
		if ( 'object' === $setting['kind'] ) {
			$decoded = is_string( $value ) ? json_decode( $value, true ) : $value;

			return is_array( $decoded ) ? $decoded : $value;
		}
		if ( 'boolean' === $setting['kind'] ) {
			return (bool) $value;
		}
		if ( 'wp_filter_nohtml_kses' === $setting['callback'] && is_string( $value ) ) {
			return stripslashes( $value );
		}

		return $value;
	}

	/**
	 * A value as it goes into a reply: as for_reply() gives it, with empty maps as objects. A setting whose default is a list, such as a repeater, holds no map unless the filter says so.
	 *
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @param mixed                $value   Stored value.
	 * @phpstan-param Setting $setting
	 * @return mixed
	 */
	public static function to_json_value( array $setting, $value ) {
		$value = self::for_reply( $setting, $value );

		return self::filter_is_map( $setting['id'], 'object' === $setting['kind'] && ! self::is_list( $setting['default'] ) ) ? Abstract_Ability::empty_maps_to_objects( $value ) : $value;
	}

	/**
	 * Whether a theme mod holds a map, so its empty value is a JSON object.
	 *
	 * @param string $id       Theme mod key.
	 * @param bool   $fallback The answer for a key that is not a registered component setting.
	 * @return bool
	 */
	public static function holds_map( string $id, bool $fallback ): bool {
		$args   = SettingsManager::get_instance()->get_setting( $id );
		$is_map = is_array( $args ) && self::holds_a_value( $args )
			? 'object' === self::kind( $args ) && ! self::is_list( isset( $args['default'] ) ? $args['default'] : null )
			: $fallback;

		return self::filter_is_map( $id, $is_map );
	}

	/**
	 * Let extensions declare what a theme mod holds.
	 *
	 * @param string $id     Theme mod key.
	 * @param bool   $is_map Whether it holds a map, as far as Neve knows.
	 * @return bool
	 */
	private static function filter_is_map( string $id, bool $is_map ): bool {
		/**
		 * Filters whether a theme_mod holds a map. An empty map is sent as a JSON object, an empty list as an array.
		 *
		 * @param bool   $is_map Whether it holds a map. False for a key Neve does not know.
		 * @param string $id     Theme mod key.
		 */
		return (bool) apply_filters( 'neve_ability_theme_mod_is_map', $is_map, $id );
	}

	/**
	 * Whether a default is a list, as an array or in JSON.
	 *
	 * @param mixed $value The default.
	 * @return bool
	 */
	private static function is_list( $value ): bool {
		$value = is_string( $value ) ? json_decode( $value, true ) : $value;

		return is_array( $value ) && array_values( $value ) === $value;
	}

	/**
	 * Whether a registered setting holds a value an ability may write.
	 *
	 * @param array<string, mixed> $args Setting arguments.
	 * @return bool
	 */
	private static function holds_a_value( array $args ) {
		if ( empty( $args['sanitize_callback'] ) || ! is_callable( $args['sanitize_callback'] ) ) {
			return false;
		}
		$type = isset( $args['type'] ) && is_string( $args['type'] ) ? ltrim( $args['type'], '\\' ) : '';

		return ! in_array( $type, self::UI_ONLY_TYPES, true );
	}

	/**
	 * A setting's fixed options, wherever its control keeps them: an empty list when it has none, null when they are a script set RADIO_CHOICES does not hold.
	 *
	 * @param array<string, mixed> $args Setting arguments.
	 * @return list<string>|null
	 */
	private static function choices( array $args ) {
		$options = isset( $args['options'] ) && is_array( $args['options'] ) ? $args['options'] : array();
		$type    = isset( $args['type'] ) && is_string( $args['type'] ) ? ltrim( $args['type'], '\\' ) : '';

		// Radio buttons named for a set take their options from the script, whatever "choices" holds.
		if ( ! empty( $options['is_for'] ) ) {
			if ( ! isset( self::RADIO_CHOICES[ $options['is_for'] ] ) ) {
				return null;
			}
			$choices = self::RADIO_CHOICES[ $options['is_for'] ];
			// The script adds a "custom" option when the control saves a custom icon beside its value (Neve Pro's palette switch).
			if ( ! empty( $args['settings']['custom'] ) ) {
				$choices[] = 'custom';
			}

			return $choices;
		}
		$field = 'Neve\Customizer\Controls\React\Inline_Select' === $type ? 'options' : 'choices';
		if ( isset( $options[ $field ] ) && is_array( $options[ $field ] ) ) {
			return array_map( 'strval', array_keys( $options[ $field ] ) );
		}

		return array();
	}

	/**
	 * The settings a control saves beside its own value, by theme mod key, with their arguments: the Customizer registers them
	 * from the control's "settings" and "setting_<name>" arguments (HFG\Core\Settings\Manager), with the same fallbacks.
	 *
	 * @param array<string, mixed> $args Setting arguments.
	 * @return array<string, array{default: mixed, sanitize_callback: callable}>
	 */
	private static function companions( array $args ) {
		if ( empty( $args['settings'] ) || ! is_array( $args['settings'] ) ) {
			return array();
		}

		$out = array();
		foreach ( $args['settings'] as $name => $id ) {
			if ( 'default' === $name || ! is_string( $id ) || '' === $id ) {
				continue;
			}
			$data     = isset( $args[ 'setting_' . $name ] ) && is_array( $args[ 'setting_' . $name ] ) ? $args[ 'setting_' . $name ] : array();
			$callback = isset( $data['sanitize_callback'] ) ? $data['sanitize_callback'] : 'wp_filter_nohtml_kses';
			if ( ! is_callable( $callback ) ) {
				continue;
			}
			$out[ $id ] = array(
				'default'           => isset( $data['default'] ) ? $data['default'] : '',
				'sanitize_callback' => $callback,
			);
		}

		return $out;
	}

	/**
	 * The kind of value a setting takes: boolean, number, object or string.
	 *
	 * @param array<string, mixed> $args Setting arguments.
	 * @return 'boolean'|'number'|'object'|'string'
	 */
	private static function kind( array $args ) {
		$default = isset( $args['default'] ) ? $args['default'] : '';
		$type    = isset( $args['type'] ) && is_string( $args['type'] ) ? $args['type'] : '';

		if ( 'neve_toggle_control' === $type ) {
			return 'boolean';
		}
		if ( is_array( $default ) || self::is_json_object( $default ) || in_array( $args['sanitize_callback'], self::OBJECT_CALLBACKS, true ) ) {
			return 'object';
		}
		if ( is_int( $default ) || is_float( $default ) ) {
			return 'number';
		}

		return 'string';
	}

	/**
	 * Whether a choice setting's value, or each device's value of a responsive one, is one of its choices.
	 *
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @param mixed                $sent    The value as sent, after the kind check.
	 * @phpstan-param Setting $setting
	 * @return bool
	 */
	private static function within_choices( array $setting, $sent ) {
		if ( empty( $setting['choices'] ) ) {
			return true;
		}

		$values = is_array( $sent ) ? $sent : array( $sent );
		foreach ( $values as $value ) {
			if ( ! is_string( $value ) || ! in_array( $value, $setting['choices'], true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * The value a setting's page output reads: the current value over its default, or over the button default for a button appearance setting, which registers none.
	 *
	 * @param array<string, mixed> $setting A catalogue entry.
	 * @param array<mixed>         $current Current value.
	 * @phpstan-param Setting $setting
	 * @return array<mixed>
	 */
	private static function shape( array $setting, array $current ) {
		$default = is_string( $setting['default'] ) ? json_decode( $setting['default'], true ) : $setting['default'];
		if ( ! is_array( $default ) && 'neve_sanitize_button_appearance' === $setting['callback'] ) {
			$default = neve_get_button_appearance_default();
		}

		return is_array( $default ) ? self::merge( $current, $default ) : $current;
	}

	/**
	 * Whether each sent key the shape holds keeps its kind there: a list or object stays one, and a single value stays one.
	 *
	 * @param array<mixed> $sent  Sent value.
	 * @param array<mixed> $shape The value the sent keys must fit, from shape().
	 * @return bool
	 */
	private static function conforms( array $sent, array $shape ) {
		foreach ( $sent as $key => $value ) {
			if ( ! isset( $shape[ $key ] ) ) {
				continue;
			}
			if ( is_array( $value ) !== is_array( $shape[ $key ] ) ) {
				return false;
			}
			if ( is_array( $value ) && ! self::conforms( $value, $shape[ $key ] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Recursive merge of the sent keys over the current value.
	 *
	 * @param array<mixed> $sent    Sent value.
	 * @param array<mixed> $current Current value.
	 * @return array<mixed>
	 */
	private static function merge( array $sent, array $current ) {
		foreach ( $sent as $key => $value ) {
			$current[ $key ] = is_array( $value ) && isset( $current[ $key ] ) && is_array( $current[ $key ] ) ? self::merge( $value, $current[ $key ] ) : $value;
		}

		return $current;
	}

	/**
	 * Whether the saved value still holds everything that was sent, ignoring how text is encoded and how numbers are typed.
	 *
	 * @param mixed $sent  Sent value.
	 * @param mixed $saved Saved value, as for_reply() gives it.
	 * @return bool
	 */
	private static function keeps( $sent, $saved ) {
		if ( is_array( $sent ) ) {
			if ( ! is_array( $saved ) ) {
				return false;
			}
			foreach ( $sent as $key => $value ) {
				if ( ! array_key_exists( $key, $saved ) || ! self::keeps( $value, $saved[ $key ] ) ) {
					return false;
				}
			}

			return true;
		}
		if ( is_bool( $sent ) || is_bool( $saved ) ) {
			return (bool) $sent === (bool) $saved;
		}
		if ( is_numeric( $sent ) && is_numeric( $saved ) ) {
			return (float) $sent === (float) $saved;
		}
		if ( is_string( $sent ) && is_string( $saved ) ) {
			return html_entity_decode( $sent, ENT_QUOTES ) === html_entity_decode( $saved, ENT_QUOTES );
		}

		return $sent === $saved;
	}

	/**
	 * Whether a value is a JSON object or array in text.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_json_object( $value ) {
		return is_string( $value ) && is_array( json_decode( $value, true ) );
	}
}
