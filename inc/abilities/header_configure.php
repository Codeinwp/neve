<?php
/**
 * Ability: neve/header-configure.
 *
 * Structural header builder edit. Component ids are validated against
 * header-list-components. Sticky/transparent and Pro components require Neve Pro.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

use HFG\Core\Components\Button;
use HFG\Core\Settings\Manager as SettingsManager;

/**
 * Class Header_Configure
 *
 * @package Neve\Abilities
 */
class Header_Configure extends Abstract_Ability {
	use Builder_Configure;

	/**
	 * Header button fields, by input name: the Button component's setting id
	 * and the sanitize callback its Customizer setting declares
	 * (header-footer-grid/Core/Components/Button.php), so a value is stored
	 * exactly as the Customizer stores it.
	 */
	const BUTTON_FIELDS = array(
		'link'    => array( Button::LINK_ID, 'wp_filter_nohtml_kses' ),
		'text'    => array( Button::TEXT_ID, 'wp_filter_nohtml_kses' ),
		'new_tab' => array( Button::OPEN_NEW_TAB, 'absint' ),
	);

	/**
	 * {@inheritDoc}
	 */
	protected function get_id() {
		return 'header-configure';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_label() {
		return __( 'Configure header', 'neve' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_description() {
		/* translators: Keep "header-list-components" untranslated; it is an ability name. */
		return __( 'Place or remove header components, set the header button link and text, style rows and toggle sticky/transparent header. Get component ids from header-list-components first.', 'neve' );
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
	 * {@inheritDoc}
	 */
	protected function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'place'       => array(
					'type'        => 'array',
					'description' => 'Components to place.',
					'items'       => array(
						'type'                 => 'object',
						'required'             => array( 'component', 'row', 'slot' ),
						'additionalProperties' => false,
						'properties'           => array(
							'component' => array( 'type' => 'string' ),
							'row'       => array(
								'type' => 'string',
								'enum' => array( 'top', 'main', 'bottom', 'mobile-sidebar' ),
							),
							'slot'      => array(
								'type' => 'string',
								'enum' => self::$builder_slots,
							),
							'device'    => array(
								'type'    => 'string',
								'enum'    => array( 'desktop', 'mobile' ),
								'default' => 'desktop',
							),
						),
					),
				),
				'remove'      => array(
					'type'        => 'array',
					'description' => 'Components to remove.',
					'items'       => array(
						'type'       => 'object',
						'required'   => array( 'component' ),
						'properties' => array(
							'component' => array( 'type' => 'string' ),
							'device'    => array(
								'type' => 'string',
								'enum' => array( 'desktop', 'mobile' ),
							),
						),
					),
				),
				'row_style'   => array(
					'type'        => 'array',
					'description' => 'Per-row styling.',
					'items'       => array(
						'type'       => 'object',
						'required'   => array( 'row' ),
						'properties' => array(
							'row'        => array(
								'type' => 'string',
								'enum' => array( 'top', 'main', 'bottom', 'sidebar' ),
							),
							'height'     => array(
								'type'                 => 'object',
								'additionalProperties' => true,
							),
							'background' => array(
								'type'                 => 'object',
								'additionalProperties' => true,
							),
							'text_color' => array( 'type' => 'string' ),
						),
					),
				),
				'button'      => array(
					'type'                 => 'object',
					'description'          => 'The header button (component "button_base"). Only the keys you send are changed.',
					'additionalProperties' => false,
					'properties'           => array(
						'link'    => array(
							'type'        => 'string',
							'description' => 'Where the button points. Accepts dynamic tags.',
						),
						'text'    => array(
							'type'        => 'string',
							'description' => 'The button label, without HTML. An empty text hides the button.',
						),
						'new_tab' => array(
							'type'        => 'boolean',
							'description' => 'Open the link in a new browser tab.',
						),
					),
				),
				'sticky'      => array(
					'type'        => 'boolean',
					'description' => 'Make the main header row sticky (Pro).',
				),
				'transparent' => array(
					'type'        => 'boolean',
					'description' => 'Enable transparent header (Pro).',
				),
				'dry_run'     => array(
					'type'        => 'boolean',
					'description' => 'Preview the resulting layout without saving.',
					'default'     => false,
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
				'layout_summary' => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
				'button'         => array(
					'type'       => 'object',
					'properties' => array(
						'link'    => array( 'type' => 'string' ),
						'text'    => array(
							'type'        => 'string',
							'description' => 'The button text as the page shows it.',
						),
						'new_tab' => array( 'type' => 'boolean' ),
					),
				),
				'warnings'       => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected function run( array $input ) {
		$builder = $this->get_builder( 'header' );
		if ( null === $builder ) {
			return $this->error( 'hfg_unavailable', __( 'The header/footer builder is not available.', 'neve' ), 501 );
		}

		$warnings = array();
		$valid    = $this->component_ids( $builder );
		$layout   = $this->read_layout( $builder );
		$dry_run  = ! empty( $input['dry_run'] );

		// Sticky and transparent headers are Neve Pro features. Check them before
		// anything is saved so the request fails as a whole.
		foreach ( array( 'sticky', 'transparent' ) as $pro_field ) {
			if ( ! isset( $input[ $pro_field ] ) ) {
				continue;
			}
			$available = $this->handle_pro_field( $pro_field, (bool) $input[ $pro_field ], true );
			if ( is_wp_error( $available ) ) {
				return $available;
			}
		}

		if ( ! empty( $input['place'] ) && is_array( $input['place'] ) ) {
			foreach ( $input['place'] as $entry ) {
				if ( ! isset( $entry['component'], $entry['row'], $entry['slot'] ) ) {
					continue;
				}
				if ( ! in_array( $entry['component'], $valid, true ) ) {
					$warnings[] = sprintf(
						/* translators: %s: component id */
						__( 'Unknown component "%s"; skipped.', 'neve' ),
						$entry['component']
					);
					continue;
				}
				$device = isset( $entry['device'] ) ? $entry['device'] : 'desktop';
				$this->place( $layout, $entry['component'], $entry['row'], $entry['slot'], $device );
			}
		}

		if ( ! empty( $input['remove'] ) && is_array( $input['remove'] ) ) {
			foreach ( $input['remove'] as $entry ) {
				if ( ! isset( $entry['component'] ) ) {
					continue;
				}
				$this->remove( $layout, $entry['component'], isset( $entry['device'] ) ? $entry['device'] : null );
			}
		}

		if ( ! $dry_run && ! empty( $input['row_style'] ) && is_array( $input['row_style'] ) ) {
			foreach ( $input['row_style'] as $style ) {
				if ( ! isset( $style['row'] ) ) {
					continue;
				}
				$warnings = array_merge( $warnings, $this->apply_row_style( $builder, $style['row'], $style ) );
			}
		}

		if ( ! $dry_run ) {
			foreach ( array( 'transparent', 'sticky' ) as $pro_field ) {
				if ( ! isset( $input[ $pro_field ] ) ) {
					continue;
				}
				$applied = $this->handle_pro_field( $pro_field, (bool) $input[ $pro_field ] );
				if ( is_wp_error( $applied ) ) {
					return $applied;
				}
			}
		}

		$button = null;
		if ( isset( $input['button'] ) && is_array( $input['button'] ) ) {
			$button = $this->apply_button( $input['button'], $dry_run, $warnings );
			if ( ! $this->is_placed( $layout, Button::COMPONENT_ID ) ) {
				/* translators: Keep "button_base" and "place" untranslated; they are an id and an input field. */
				$warnings[] = __( 'The button is not placed in the header, so it is not shown. Place "button_base" with "place" to show it.', 'neve' );
			}
		}

		if ( ! $dry_run ) {
			set_theme_mod( $this->layout_mod( 'header' ), wp_json_encode( $layout ) );
		}

		$result = array(
			'layout_summary' => array( 'rows' => $this->summarize( $layout ) ),
			'warnings'       => $warnings,
		);
		if ( null !== $button ) {
			$result['button'] = $button;
		}

		return $result;
	}

	/**
	 * Save the header button fields that were sent, sanitized as the Customizer does.
	 *
	 * @param array<mixed> $fields   The "button" input.
	 * @param bool         $dry_run  Only report the result when true.
	 * @param string[]     $warnings Reference to the warnings; a field of the wrong type is named there and not saved.
	 * @return array{link: string, text: string, new_tab: bool} The button after the call, its text as the page shows it.
	 */
	private function apply_button( array $fields, $dry_run, array &$warnings ) {
		$button = array();
		foreach ( self::BUTTON_FIELDS as $field => $setting ) {
			list( $setting_id, $sanitize ) = $setting;

			$key   = Button::COMPONENT_ID . '_' . $setting_id;
			$value = SettingsManager::get_instance()->get( $key );
			if ( array_key_exists( $field, $fields ) ) {
				$sent = $fields[ $field ];
				if ( 'new_tab' === $field ? ! is_bool( $sent ) : ! is_string( $sent ) ) {
					$warnings[] = sprintf(
						/* translators: %s: input field name */
						__( 'Invalid value for "%s".', 'neve' ),
						'button.' . $field
					);
				} else {
					$value = call_user_func( $sanitize, $sent );
					if ( ! $dry_run ) {
						set_theme_mod( $key, $value );
					}
				}
			}

			$button[ $field ] = 'new_tab' === $field ? (bool) $value : (string) $value;
		}
		// The stored text is slashed (wp_filter_nohtml_kses); report it as the template prints it.
		$button['text'] = stripcslashes( $button['text'] );

		return $button;
	}

	/**
	 * Whether a component is placed anywhere in a layout.
	 *
	 * @param array<mixed> $layout    The layout.
	 * @param string       $component Component id.
	 * @return bool
	 */
	private function is_placed( array $layout, $component ) {
		foreach ( $this->summarize( $layout ) as $rows ) {
			foreach ( $rows as $slots ) {
				// A slotted row maps slots to ids; the mobile sidebar is a flat list of ids.
				foreach ( $slots as $items ) {
					if ( in_array( $component, (array) $items, true ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}
}
