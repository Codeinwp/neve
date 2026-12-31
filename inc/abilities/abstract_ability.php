<?php
/**
 * Base class for all Neve abilities.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

use WP_Error;

/**
 * Class Abstract_Ability
 *
 * @package Neve\Abilities
 */
abstract class Abstract_Ability {

	/**
	 * Namespace prefix shared by every Neve ability id.
	 */
	const PREFIX = 'neve';

	/**
	 * The ability slug, appended to the prefix (e.g. "site-get-state" for
	 * "neve/site-get-state"). Must match `^[a-z0-9-]+$`.
	 *
	 * @return string
	 */
	abstract protected function get_id();

	/**
	 * Human readable ability label.
	 *
	 * @return string
	 */
	abstract protected function get_label();

	/**
	 * Human readable ability description (used by the agent to pick the tool).
	 *
	 * @return string
	 */
	abstract protected function get_description();

	/**
	 * The JSON Schema describing the ability input.
	 *
	 * @return array<mixed>
	 */
	abstract protected function get_input_schema();

	/**
	 * The JSON Schema describing the ability output.
	 *
	 * @return array<mixed>
	 */
	abstract protected function get_output_schema();

	/**
	 * Run the ability.
	 *
	 * @param array<mixed> $input Validated input matching get_input_schema().
	 * @return array<mixed>|WP_Error
	 */
	abstract protected function run( array $input );

	/**
	 * MCP annotation hints (readonly / destructive / idempotent).
	 *
	 * Only non-null values are forwarded to the Abilities API. Override per
	 * ability to advertise read-only reads and destructive writes.
	 *
	 * @return array<mixed>
	 */
	protected function get_annotations() {
		return array(
			'readonly'    => null,
			'destructive' => null,
			'idempotent'  => null,
		);
	}

	/**
	 * The WordPress capability required to use the ability.
	 *
	 * @return string
	 */
	protected function get_capability() {
		return 'edit_theme_options';
	}

	/**
	 * The MCP primitive type. Everything Neve exposes is a tool.
	 *
	 * @return string
	 */
	protected function get_mcp_type() {
		return 'tool';
	}

	/**
	 * Register the ability with the WordPress Abilities API.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			self::PREFIX . '/' . $this->get_id(),
			array(
				'label'               => $this->get_label(),
				'description'         => $this->get_description(),
				'category'            => self::PREFIX,
				'input_schema'        => $this->get_filtered_input_schema(),
				'output_schema'       => $this->get_filtered_output_schema(),
				'execute_callback'    => array( $this, 'execute' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array_filter(
						$this->get_annotations(),
						function ( $value ) {
							return null !== $value;
						}
					),
					'mcp'          => array(
						'public' => true,
						'type'   => $this->get_mcp_type(),
					),
				),
			)
		);
	}

	/**
	 * Permission callback.
	 *
	 * @return bool
	 */
	public function check_permission() {
		return current_user_can( $this->get_capability() );
	}

	/**
	 * Execute callback. Normalizes input and delegates to run().
	 *
	 * @param array<mixed>|null $input The validated input.
	 * @return array<mixed>|WP_Error
	 */
	public function execute( $input = array() ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$result = $this->run( $input );

		return is_array( $result ) ? $this->prepare_properties( $result, $this->get_filtered_output_schema() ) : $result;
	}

	/**
	 * Turn every empty array within the given depth into an object, so an empty array there must stand for a map. Filled arrays, lists included, stay arrays.
	 *
	 * @param mixed $value The value.
	 * @param int   $depth Levels to convert, the value itself included.
	 * @return mixed
	 */
	public static function empty_maps_to_objects( $value, int $depth = PHP_INT_MAX ) {
		if ( ! is_array( $value ) || 0 === $depth ) {
			return $value;
		}

		foreach ( $value as $key => $item ) {
			$value[ $key ] = self::empty_maps_to_objects( $item, $depth - 1 );
		}

		return array() === $value ? new \stdClass() : $value;
	}

	/**
	 * Turn the maps a schema declares into objects where JSON would encode them as arrays, e.g. when empty.
	 *
	 * @param array<mixed> $values Values to prepare.
	 * @param array<mixed> $schema Their JSON schema.
	 * @return array<mixed>
	 */
	private function prepare_properties( array $values, array $schema ): array {
		$properties = isset( $schema['properties'] ) ? $schema['properties'] : array();

		foreach ( $properties as $name => $property ) {
			$types = isset( $property['type'] ) ? (array) $property['type'] : array();
			if ( ! isset( $values[ $name ] ) || ! is_array( $values[ $name ] ) || ! in_array( 'object', $types, true ) || in_array( 'array', $types, true ) ) {
				continue;
			}

			$value           = $this->prepare_properties( $values[ $name ], $property );
			$values[ $name ] = array_values( $value ) === $value ? (object) $value : $value;
		}

		return $values;
	}

	/**
	 * Build a WP_Error with a namespaced code and an HTTP-ish status.
	 *
	 * @param string $code    Short error code (namespaced automatically).
	 * @param string $message Human readable message.
	 * @param int    $status  HTTP status code.
	 * @return WP_Error
	 */
	protected function error( $code, $message, $status = 400 ) {
		return new WP_Error( 'neve_ability_' . $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Build an invalid value error.
	 *
	 * @param string $field Input field name.
	 * @param string $code  Short error code (namespaced automatically).
	 * @return WP_Error
	 */
	protected function invalid_value( $field, $code = 'invalid_value' ) {
		return $this->error(
			$code,
			sprintf(
				'Invalid value for "%s".',
				$field
			)
		);
	}

	/**
	 * Build the "requires Neve Pro" error, carrying the upgrade link both in
	 * the message and in the error data.
	 *
	 * @param string $message Human readable message, without the link.
	 * @param string $area    Gated field or element, used as the UTM campaign.
	 * @return WP_Error
	 */
	public static function pro_required_error( $message, $area ) {
		$area        = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $area ) ), '-' );
		$upgrade_url = tsdk_translate_link( tsdk_utmify( 'https://themeisle.com/themes/neve/upgrade/', $area, 'mcp' ) );

		return new WP_Error(
			'neve_ability_pro_required',
			sprintf( '%1$s %2$s: %3$s', $message, 'Upgrade', $upgrade_url ),
			array(
				'status'      => 403,
				'upgrade_url' => $upgrade_url,
			)
		);
	}

	/**
	 * Build a structured validation payload for clients that collapse WP_Error
	 * details into a generic transport error.
	 *
	 * @param string $code    Short validation code.
	 * @param string $message Human readable validation message.
	 * @param string $field   Optional field name tied to the validation issue.
	 * @return array<mixed>
	 */
	protected function validation_issue( $code, $message, $field = '' ) {
		$error = array(
			'code'    => $code,
			'message' => $message,
		);

		if ( '' !== $field ) {
			$error['field'] = $field;
		}

		return array(
			'success' => false,
			'error'   => $error,
		);
	}

	/**
	 * Sanitize a theme mod printed as CSS: colors, backgrounds and button appearances the way their Customizer settings do.
	 *
	 * @param string $key   Theme mod key.
	 * @param mixed  $value Incoming value.
	 * @return mixed The sanitized value. Null when a non-empty color, a background or a button appearance is invalid, or any other value could close its CSS declaration.
	 */
	protected function sanitize_style_mod( string $key, $value ) {
		if ( '_background' === substr( $key, -11 ) ) {
			return $this->sanitize_background_input( $value );
		}

		if ( '_color' === substr( $key, -6 ) ) {
			return $this->sanitize_color_input( $value );
		}

		if ( '_button_appearance' === substr( $key, -18 ) ) {
			$value = $this->sanitize_button_appearance_input( $value );
		}

		return null === $value || $this->closes_css_declaration( $value ) ? null : $value;
	}

	/**
	 * Sanitize a builder component setting the way its Customizer setting does, with the abilities' stricter color and button checks.
	 *
	 * @param callable $callback       The setting's sanitize callback.
	 * @param mixed    $value          Incoming value.
	 * @param bool     $printed_as_css Whether the value reaches CSS, so it may not close a declaration.
	 * @return mixed The sanitized value, or null when it is refused.
	 */
	public function sanitize_component_value( $callback, $value, $printed_as_css ) {
		if ( 'neve_sanitize_colors' === $callback ) {
			return $this->sanitize_color_input( $value );
		}

		if ( 'neve_sanitize_button_appearance' === $callback ) {
			$value = $this->sanitize_button_appearance_input( $value );
		} else {
			try {
				$value = call_user_func( $callback, $value );
			} catch ( \Throwable $e ) {
				return null;
			}
		}

		if ( null === $value || is_wp_error( $value ) ) {
			return null;
		}

		return $printed_as_css && $this->closes_css_declaration( $value ) ? null : $value;
	}

	/**
	 * Whether a value, or any value nested in it or in its JSON, could close a CSS declaration.
	 *
	 * @param mixed $value Incoming value.
	 * @return bool
	 */
	private function closes_css_declaration( $value ) {
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );

			return is_array( $decoded ) ? $this->closes_css_declaration( $decoded ) : (bool) preg_match( '/[;{}<>]|\/\*/', $value );
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( $this->closes_css_declaration( $item ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Sanitize a color sent to an ability the way the Customizer color controls do.
	 *
	 * @param mixed $value Incoming color.
	 * @return string|null Sanitized color ('' clears it), or null when a non-empty value is not a valid color.
	 */
	protected function sanitize_color_input( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$color = neve_sanitize_colors( $value );

		return ( '' === $color && '' !== trim( $value ) ) ? null : $color;
	}

	/**
	 * Sanitize a builder background sent to an ability the way the Customizer background control does.
	 *
	 * @param mixed $value Incoming background.
	 * @return array<string, mixed>|null Sanitized background, or null when it is invalid.
	 */
	protected function sanitize_background_input( $value ) {
		if ( ! is_array( $value ) ) {
			return null;
		}

		$value      = map_deep( $value, 'sanitize_text_field' );
		$background = neve_sanitize_background( $value );

		return is_wp_error( $background ) || $this->blanks_sent_field( $value, $background ) ? null : $background;
	}

	/**
	 * Sanitize a button appearance sent to an ability the way the Customizer button control does.
	 *
	 * @param mixed $value Incoming button appearance.
	 * @return array<string, mixed>|null Sanitized appearance, or null when a color is invalid.
	 */
	protected function sanitize_button_appearance_input( $value ) {
		if ( ! is_array( $value ) ) {
			return null;
		}

		$value      = map_deep( $value, 'sanitize_text_field' );
		$appearance = neve_sanitize_button_appearance( $value );

		return $this->blanks_sent_field( $value, $appearance ) ? null : $appearance;
	}

	/**
	 * Whether sanitizing emptied a field that was sent with a value, i.e. the sanitizer rejected it.
	 *
	 * @param array<string, mixed> $sent      Value as sent.
	 * @param array<string, mixed> $sanitized Value after the Customizer sanitizer.
	 * @return bool
	 */
	private function blanks_sent_field( array $sent, array $sanitized ) {
		foreach ( $sanitized as $field => $field_value ) {
			if ( '' === $field_value && isset( $sent[ $field ] ) && '' !== $sent[ $field ] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build a structured non-validation error payload for clients that collapse
	 * WP_Error details into a generic transport error.
	 *
	 * @param string $code    Short error code.
	 * @param string $message Human readable error message.
	 * @param string $field   Optional field tied to the error.
	 * @return array<mixed>
	 */
	protected function structured_error( $code, $message, $field = '' ) {
		$error = array(
			'code'    => $code,
			'message' => $message,
		);

		if ( '' !== $field ) {
			$error['field'] = $field;
		}

		return array(
			'success' => false,
			'error'   => $error,
		);
	}

	/**
	 * The full ability id (e.g. "neve/site-get-state").
	 *
	 * @return string
	 */
	public function get_full_id() {
		return self::PREFIX . '/' . $this->get_id();
	}

	/**
	 * Input schema, after extensions (Neve Pro) had a chance to add fields.
	 *
	 * @return array<mixed>
	 */
	protected function get_filtered_input_schema() {
		/**
		 * Filters the input schema of a Neve ability.
		 *
		 * @param array<mixed>  $schema The JSON schema.
		 * @param string $id     The ability slug, without the "neve/" prefix.
		 */
		return (array) apply_filters( 'neve_ability_input_schema', $this->get_input_schema(), $this->get_id() );
	}

	/**
	 * Output schema, after extensions had a chance to declare the fields they add to the reply.
	 *
	 * @return array<mixed>
	 */
	private function get_filtered_output_schema(): array {
		/**
		 * Filters the output schema of a Neve ability.
		 *
		 * An empty PHP array is sent as a JSON array unless its field is declared here with the type "object".
		 *
		 * @param array<mixed> $schema The JSON schema.
		 * @param string       $id     The ability slug, without the "neve/" prefix.
		 */
		return (array) apply_filters( 'neve_ability_output_schema', $this->get_output_schema(), $this->get_id() );
	}

	/**
	 * Validate or apply a field that is implemented by Neve Pro.
	 *
	 * Neve Pro answers through the `neve_ability_pro_field` filter. When nothing
	 * answers (Neve Pro is not active) a clear error is returned instead of
	 * silently dropping the field.
	 *
	 * @param string $field   Input field name.
	 * @param mixed  $value   The field value.
	 * @param bool   $dry_run When true only validate availability, persist nothing.
	 * @return string[]|WP_Error Affected setting keys, or an error.
	 */
	protected function handle_pro_field( $field, $value, $dry_run = false ) {
		/**
		 * Filters the handling of a Pro-only ability field.
		 *
		 * @param null|array|WP_Error $result  Null when unhandled, the affected keys or an error otherwise.
		 * @param string              $id      The ability slug, without the "neve/" prefix.
		 * @param string              $field   The input field name.
		 * @param mixed               $value   The field value.
		 * @param bool                $dry_run Whether to only validate.
		 */
		$result = apply_filters( 'neve_ability_pro_field', null, $this->get_id(), $field, $value, (bool) $dry_run );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! is_array( $result ) ) {
			return self::pro_required_error(
				sprintf(
					'The "%s" field requires Neve Pro.',
					$field
				),
				$field
			);
		}

		return $result;
	}

	/**
	 * Drop nested objects that hold no value, at any depth: stored, they would replace the theme default.
	 *
	 * @param array<mixed> $values Input values.
	 * @return array<mixed>
	 */
	public static function without_empty_objects( array $values ) {
		foreach ( $values as $key => $value ) {
			if ( ! is_array( $value ) ) {
				continue;
			}

			$values[ $key ] = self::without_empty_objects( $value );
			if ( empty( $values[ $key ] ) ) {
				unset( $values[ $key ] );
			}
		}

		return $values;
	}

	/**
	 * Move a unit sent inside a device's sides to the `<device>-unit` key that the theme reads, and drop empty objects.
	 *
	 * @param array<mixed> $value Input value, by device.
	 * @return array<mixed>
	 */
	public static function lift_device_units( array $value ) {
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			if ( ! isset( $value[ $device ]['unit'] ) ) {
				continue;
			}
			$value[ $device . '-unit' ] = $value[ $device ]['unit'];
			unset( $value[ $device ]['unit'] );
		}

		return self::without_empty_objects( $value );
	}

	/**
	 * Recursive wp_parse_args.
	 *
	 * @param array<mixed> $target  The values to apply.
	 * @param array<mixed> $default The values to merge into.
	 * @return array<mixed>
	 */
	protected function rec_wp_parse_args( $target, $default ) {
		$target  = (array) $target;
		$default = (array) $default;
		$result  = $default;

		foreach ( $target as $key => $value ) {
			if ( is_array( $value ) && isset( $result[ $key ] ) ) {
				$result[ $key ] = $this->rec_wp_parse_args( $value, $result[ $key ] );
			} else {
				$result[ $key ] = $value;
			}
		}

		return $result;
	}
}
