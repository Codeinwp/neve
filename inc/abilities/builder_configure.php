<?php
/**
 * Shared header/footer builder mutation helpers.
 *
 * Reads and writes the `hfg_{builder}_layout_v2` theme_mod as a structured
 * place/move/remove surface so callers never hand-edit the nested JSON.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

use HFG\Core\Builder\Abstract_Builder;

/**
 * Trait Builder_Configure
 *
 * @package Neve\Abilities
 */
trait Builder_Configure {

	/**
	 * Standard v2 slots.
	 *
	 * @var string[]
	 */
	private static $builder_slots = array( 'left', 'c-left', 'center', 'c-right', 'right' );

	/**
	 * Fetch the live builder instance.
	 *
	 * @param string $builder_id "header" or "footer".
	 * @return Abstract_Builder|null
	 */
	protected function get_builder( $builder_id ) {
		if ( ! class_exists( '\HFG\Main' ) ) {
			return null;
		}

		$builder = \HFG\Main::get_instance()->get_builder( $builder_id );

		return $builder instanceof Abstract_Builder ? $builder : null;
	}

	/**
	 * Theme_mod key holding the builder layout.
	 *
	 * @param string $builder_id Builder id.
	 * @return string
	 */
	protected function layout_mod( $builder_id ) {
		return 'hfg_' . $builder_id . '_layout_v2';
	}

	/**
	 * Read the saved layout as a nested array, normalizing devices/rows.
	 *
	 * @param Abstract_Builder $builder The builder instance.
	 * @return array<mixed>
	 */
	protected function read_layout( $builder ) {
		return $builder->refresh_layout_data();
	}

	/**
	 * Valid component ids for the builder.
	 *
	 * @param object $builder The builder instance.
	 * @return string[]
	 */
	protected function component_ids( $builder ) {
		$ids = array();
		foreach ( $builder->get_components() as $component ) {
			$ids[] = $component->get_id();
		}

		return $ids;
	}

	/**
	 * Place a component into a row/slot for a device.
	 *
	 * @param array<mixed> $layout    Reference to the layout.
	 * @param string       $component Component id.
	 * @param string       $row       Row key (or "mobile-sidebar").
	 * @param string       $slot      Slot key.
	 * @param string       $device    Device key.
	 * @return void
	 */
	protected function place( array &$layout, $component, $row, $slot, $device ) {
		// The sidebar belongs to the mobile layout, whatever device was sent.
		if ( 'mobile-sidebar' === $row ) {
			$device = 'mobile';
		}

		// Avoid duplicating the same component within the same target.
		$this->remove_from_device( $layout, $component, $device );

		if ( 'mobile-sidebar' === $row ) {
			if ( ! isset( $layout['mobile']['sidebar'] ) || ! is_array( $layout['mobile']['sidebar'] ) ) {
				$layout['mobile']['sidebar'] = array();
			}
			$layout['mobile']['sidebar'][] = array( 'id' => $component );
			return;
		}

		if ( ! isset( $layout[ $device ][ $row ][ $slot ] ) || ! is_array( $layout[ $device ][ $row ][ $slot ] ) ) {
			$layout[ $device ][ $row ][ $slot ] = array();
		}
		$layout[ $device ][ $row ][ $slot ][] = array( 'id' => $component );
	}

	/**
	 * Remove a component from a device (or every device when null).
	 *
	 * @param array<mixed> $layout    Reference to the layout.
	 * @param string       $component Component id.
	 * @param string|null  $device    Device key, or null for all.
	 * @return void
	 */
	protected function remove( array &$layout, $component, $device = null ) {
		$devices = null === $device ? array_keys( $layout ) : array( $device );
		foreach ( $devices as $dev ) {
			$this->remove_from_device( $layout, $component, $dev );
		}
	}

	/**
	 * Remove a component from one device's rows/slots.
	 *
	 * @param array<mixed> $layout    Reference to the layout.
	 * @param string       $component Component id.
	 * @param string       $device    Device key.
	 * @return void
	 */
	private function remove_from_device( array &$layout, $component, $device ) {
		if ( ! isset( $layout[ $device ] ) || ! is_array( $layout[ $device ] ) ) {
			return;
		}

		foreach ( $layout[ $device ] as $row => &$slots ) {
			if ( ! is_array( $slots ) ) {
				continue;
			}

			// Flat row (mobile sidebar).
			if ( isset( $slots[0] ) ) {
				$slots = array_values(
					array_filter(
						$slots,
						function ( $item ) use ( $component ) {
							return ! ( isset( $item['id'] ) && $item['id'] === $component );
						}
					)
				);
				continue;
			}

			foreach ( $slots as $slot => &$items ) {
				if ( ! is_array( $items ) ) {
					continue;
				}
				$items = array_values(
					array_filter(
						$items,
						function ( $item ) use ( $component ) {
							return ! ( isset( $item['id'] ) && $item['id'] === $component );
						}
					)
				);
			}
			unset( $items );
		}
		unset( $slots );
	}

	/**
	 * Apply the "remove" input. Run it before place_components(), or it takes out what that call placed.
	 *
	 * @param array<mixed>         $layout Reference to the layout.
	 * @param array<string, mixed> $input  The ability input.
	 * @return void
	 */
	protected function remove_components( array &$layout, array $input ) {
		$entries = isset( $input['remove'] ) && is_array( $input['remove'] ) ? $input['remove'] : array();

		foreach ( $entries as $entry ) {
			if ( ! isset( $entry['component'] ) ) {
				continue;
			}
			$this->remove( $layout, $entry['component'], isset( $entry['device'] ) ? $entry['device'] : null );
		}
	}

	/**
	 * Apply the "place" input.
	 *
	 * @param array<mixed>         $layout  Reference to the layout.
	 * @param array<string, mixed> $input   The ability input.
	 * @param string[]             $valid   Component ids of the builder.
	 * @return list<string> Warnings for components that were skipped.
	 */
	protected function place_components( array &$layout, array $input, array $valid ) {
		$entries  = isset( $input['place'] ) && is_array( $input['place'] ) ? $input['place'] : array();
		$warnings = array();

		foreach ( $entries as $entry ) {
			if ( ! isset( $entry['component'], $entry['row'], $entry['slot'] ) ) {
				continue;
			}
			if ( ! in_array( $entry['component'], $valid, true ) ) {
				$warnings[] = sprintf( 'Unknown component "%s"; skipped.', $entry['component'] );
				continue;
			}
			$device = isset( $entry['device'] ) ? $entry['device'] : 'desktop';
			$this->place( $layout, $entry['component'], $entry['row'], $entry['slot'], $device );
		}

		return $warnings;
	}

	/**
	 * Apply per-row style settings (height / background / text color).
	 *
	 * @param Abstract_Builder $builder The builder instance.
	 * @param string           $row     Row key.
	 * @param array<mixed>     $style   Style block.
	 * @return list<string> Warnings for fields that were not saved.
	 */
	protected function apply_row_style( Abstract_Builder $builder, $row, array $style ) {
		$prefix   = 'hfg_' . $builder->get_id() . '_layout_' . $row;
		$warnings = array();

		$style = self::without_empty_objects( $style );
		if ( isset( $style['height'] ) && is_array( $style['height'] ) ) {
			if ( 'sidebar' === $row ) {
				$warnings[] = 'Skipped "row_style.sidebar.height": the sidebar has no height setting.';
			} else {
				$this->apply_row_height( $builder, $prefix . '_height', $style['height'] );
			}
		}
		$style_mods = array(
			'background' => $prefix . '_background',
			'text_color' => $prefix . '_new_text_color',
		);
		foreach ( $style_mods as $field => $key ) {
			if ( ! isset( $style[ $field ] ) ) {
				continue;
			}

			$value = $this->sanitize_style_mod( $key, map_deep( $style[ $field ], 'sanitize_text_field' ) );
			if ( null === $value ) {
				$warnings[] = sprintf(
					'Invalid value for "%s".',
					'row_style.' . $row . '.' . $field
				);
				continue;
			}

			set_theme_mod( $key, $value );
		}

		return $warnings;
	}

	/**
	 * Merge the sent devices and units onto a row's current height, and save it when that changes it.
	 *
	 * @param Abstract_Builder $builder The builder instance.
	 * @param string           $mod     Theme mod name.
	 * @param array<mixed>     $height  Height as sent.
	 * @return void
	 */
	private function apply_row_height( Abstract_Builder $builder, $mod, array $height ) {
		// Without a saved height, every device is 0: the row sizes to its content.
		$current = $builder->sanitize_responsive_int_json( get_theme_mod( $mod ) );
		$devices = array_filter( array_diff_key( $height, array( 'suffix' => true ) ), 'is_numeric' );
		$merged  = array_merge( json_decode( $current, true ), $devices );

		if ( isset( $height['suffix'] ) && is_array( $height['suffix'] ) ) {
			$units = array_filter(
				$height['suffix'],
				static function ( $unit ) {
					return in_array( $unit, array( 'px', 'em', 'rem', '%' ), true );
				}
			);
			if ( ! empty( $units ) ) {
				$merged['suffix'] = array_merge( isset( $merged['suffix'] ) ? $merged['suffix'] : array(), $units );
			}
		}

		$merged = $builder->sanitize_responsive_int_json( $merged );
		if ( $merged !== $current ) {
			set_theme_mod( $mod, $merged );
		}
	}

	/**
	 * Input schema of "components": settings of the builder's components.
	 *
	 * @return array<mixed>
	 */
	protected function components_schema() {
		return array(
			'type'        => 'array',
			'description' => 'Component settings, e.g. a button\'s link and text, custom HTML content, a search placeholder, colors or spacing. header-list-components lists each component\'s setting keys, and their current values when given that component. Only the keys sent change; an object is merged into its current value and keeps its shape.',
			'items'       => array(
				'type'                 => 'object',
				'required'             => array( 'component', 'settings' ),
				'additionalProperties' => false,
				'properties'           => array(
					'component' => array( 'type' => 'string' ),
					'settings'  => array(
						'type'                 => 'object',
						'description'          => 'Setting key => value.',
						'additionalProperties' => true,
					),
				),
			),
		);
	}

	/**
	 * Save the "components" input, each setting checked and sanitized as its Customizer setting is.
	 *
	 * @param Abstract_Builder     $builder  The builder instance.
	 * @param array<string, mixed> $input    The ability input.
	 * @param array<mixed>         $layout   The layout after this call's placements.
	 * @param bool                 $dry_run  Only report the result when true.
	 * @param string[]             $warnings Reference to the warnings; each skipped or changed setting is named there.
	 * @return array{components?: array<string, array<string, mixed>>} The reply part: the settings sent, by component and key, as saved, when any was.
	 */
	protected function apply_components( Abstract_Builder $builder, array $input, array $layout, $dry_run, array &$warnings ) {
		$entries = isset( $input['components'] ) && is_array( $input['components'] ) ? $input['components'] : array();
		$valid   = $this->component_ids( $builder );
		$saved   = array();
		// The value each setting of this call will hold, so a later entry for the same setting builds on it, dry run or not.
		$values = array();

		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['component'] ) || ! is_string( $entry['component'] ) ) {
				continue;
			}
			$component = $entry['component'];
			if ( ! in_array( $component, $valid, true ) ) {
				$warnings[] = sprintf(
					'Unknown component "%s"; skipped.',
					$component
				);
				continue;
			}

			$catalogue = Component_Settings::catalogue( $component );
			$settings  = isset( $entry['settings'] ) && is_array( $entry['settings'] ) ? $entry['settings'] : array();
			foreach ( $settings as $key => $sent ) {
				$key = (string) $key;
				if ( ! isset( $catalogue[ $key ] ) ) {
					$warnings[] = sprintf(
						'Unknown setting "%1$s" of component "%2$s"; skipped. header-list-components lists its settings.',
						$key,
						$component
					);
					continue;
				}

				$setting = $catalogue[ $key ];
				if ( '' !== $setting['set_with'] ) {
					$warnings[] = sprintf(
						'"%1$s" is set with %2$s; skipped.',
						$key,
						$setting['set_with']
					);
					continue;
				}

				$prepared = Component_Settings::prepare( $this, $setting, $sent, $values );
				if ( ! $prepared['ok'] ) {
					$warnings[] = sprintf(
						'Invalid value for "%s".',
						'components.' . $component . '.' . $key
					);
					continue;
				}

				$values[ $setting['id'] ] = $prepared['value'];
				if ( ! $dry_run && $prepared['changed'] ) {
					set_theme_mod( $setting['id'], $prepared['value'] );
				}
				if ( $prepared['adjusted'] ) {
					$warnings[] = sprintf(
						'The theme changed "%s" when saving it; "components" in the reply holds the saved value.',
						'components.' . $component . '.' . $key
					);
				}
				$saved[ $component ][ $key ] = Component_Settings::to_json_value( $setting, $prepared['value'] );
			}

			if ( ! empty( $settings ) && ! $this->is_placed( $layout, $component ) ) {
				$warnings[] = sprintf(
					'Component "%s" is not placed, so its settings do not show. Place it with "place".',
					$component
				);
			}
		}

		return empty( $saved ) ? array() : array( 'components' => $saved );
	}

	/**
	 * Whether a component is placed anywhere in a layout.
	 *
	 * @param array<mixed> $layout    The layout.
	 * @param string       $component Component id.
	 * @return bool
	 */
	protected function is_placed( array $layout, $component ) {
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

	/**
	 * Reduce a layout to rows -> slots -> [component ids].
	 *
	 * @param array<mixed> $layout The layout.
	 * @return array<mixed>
	 */
	protected function summarize( array $layout ) {
		$summary = array();
		foreach ( $layout as $device => $rows ) {
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $row => $slots ) {
				if ( ! is_array( $slots ) || empty( $slots ) ) {
					continue;
				}

				if ( isset( $slots[0] ) ) {
					$ids = array();
					foreach ( $slots as $item ) {
						if ( isset( $item['id'] ) ) {
							$ids[] = $item['id'];
						}
					}
					if ( ! empty( $ids ) ) {
						$summary[ $device ][ $row ] = $ids;
					}
					continue;
				}

				foreach ( $slots as $slot => $items ) {
					if ( ! is_array( $items ) ) {
						continue;
					}
					foreach ( $items as $item ) {
						if ( isset( $item['id'] ) ) {
							$summary[ $device ][ $row ][ $slot ][] = $item['id'];
						}
					}
				}
			}
		}

		return $summary;
	}
}
