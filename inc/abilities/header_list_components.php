<?php
/**
 * Ability: neve/header-list-components.
 *
 * The live component menu for the header and footer builders, and the source
 * of truth for valid component ids when calling header-configure / footer-configure.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

/**
 * Class Header_List_Components
 *
 * @package Neve\Abilities
 */
class Header_List_Components extends Abstract_Ability {

	/**
	 * Standard slots for the v2 builder rows (the mobile "sidebar" row is flat).
	 */
	const SLOTS = array( 'left', 'c-left', 'center', 'c-right', 'right' );

	/**
	 * {@inheritDoc}
	 */
	protected function get_id() {
		return 'header-list-components';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_label() {
		return __( 'List header/footer components', 'neve' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_description() {
		/* translators: Keep "header-configure" and "footer-configure" untranslated; they are ability names. */
		return __( 'List the header or footer builder components, their rows/slots and current placement. Call this before header-configure or footer-configure to get valid component ids.', 'neve' )
			// Read by agents only, so not translated.
			. ' Each component also lists its setting keys; pass "component" to get their current values too.';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_annotations() {
		return array( 'readonly' => true );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_input_schema() {
		return array(
			'type'       => 'object',
			'default'    => array(),
			'properties' => array(
				'builder'   => array(
					'type'        => 'string',
					'enum'        => array( 'header', 'footer' ),
					'default'     => 'header',
					'description' => 'Which builder to inspect.',
				),
				'component' => array(
					'type'        => 'string',
					'description' => 'Return only this component, with the current value of each of its settings.',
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
				'builder'    => array( 'type' => 'string' ),
				'rows'       => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'slots'      => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'components' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'id'               => array( 'type' => 'string' ),
							'label'            => array( 'type' => 'string' ),
							'available'        => array( 'type' => 'boolean' ),
							'requires'         => array( 'type' => 'string' ),
							'currently_placed' => array( 'type' => 'array' ),
							'settings'         => array(
								'type'        => 'array',
								'description' => 'Settings header-configure / footer-configure change through "components"; "value" only when one component is asked for (null: not set, the theme default applies). "set_with" names another ability that sets the key instead.',
								'items'       => array(
									'type'       => 'object',
									'properties' => array(
										'key'      => array( 'type' => 'string' ),
										'label'    => array( 'type' => 'string' ),
										'tab'      => array( 'type' => 'string' ),
										'type'     => array(
											'type' => 'string',
											'enum' => array( 'string', 'number', 'boolean', 'object' ),
										),
										'value'    => array(
											'type' => array( 'string', 'number', 'boolean', 'object', 'array', 'null' ),
										),
										'choices'  => array(
											'type'  => 'array',
											'items' => array( 'type' => 'string' ),
										),
										'set_with' => array( 'type' => 'string' ),
									),
								),
							),
						),
					),
				),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected function run( array $input ) {
		$builder_id = isset( $input['builder'] ) ? $input['builder'] : 'header';

		if ( ! class_exists( '\HFG\Main' ) ) {
			return $this->error( 'hfg_unavailable', 'The header/footer builder is not available.', 501 );
		}

		$builder = \HFG\Main::get_instance()->get_builder( $builder_id );

		if ( ! is_object( $builder ) ) {
			return $this->invalid_value( 'builder', 'invalid_builder' );
		}

		$layout = $builder->refresh_layout_data();
		$placed = $this->collect_placements( $layout );

		$rows = array();
		foreach ( $layout as $device_rows ) {
			if ( is_array( $device_rows ) ) {
				$rows = array_merge( $rows, array_keys( $device_rows ) );
			}
		}
		$rows = array_values( array_unique( $rows ) );

		$only       = isset( $input['component'] ) && is_string( $input['component'] ) ? $input['component'] : null;
		$components = array();
		foreach ( $builder->get_components() as $component ) {
			$settings = $component->get_settings();
			$id       = isset( $settings['id'] ) ? $settings['id'] : $component->get_id();
			if ( null !== $only && $only !== $id ) {
				continue;
			}

			$components[] = array(
				'id'               => $id,
				'label'            => isset( $settings['name'] ) ? $settings['name'] : $id,
				'available'        => true,
				'requires'         => ! empty( $settings['fromTheme'] ) ? 'free' : 'pro',
				'currently_placed' => isset( $placed[ $id ] ) ? $placed[ $id ] : array(),
				'settings'         => $this->settings_of( $id, null !== $only ),
			);
		}

		if ( null !== $only && empty( $components ) ) {
			return $this->invalid_value( 'component', 'invalid_component' );
		}

		return array(
			'builder'    => $builder_id,
			'rows'       => $rows,
			'slots'      => self::SLOTS,
			'components' => $components,
		);
	}

	/**
	 * A component's settings.
	 *
	 * @param string $component   Component id.
	 * @param bool   $with_values Whether to add each setting's current value.
	 * @return list<array<string, mixed>>
	 */
	private function settings_of( $component, $with_values ) {
		$settings = array();
		foreach ( Component_Settings::catalogue( $component ) as $key => $setting ) {
			$entry = array(
				'key'   => $key,
				'label' => $setting['label'],
				'tab'   => $setting['tab'],
				'type'  => $setting['kind'],
			);
			if ( $with_values ) {
				$entry['value'] = Component_Settings::current_value( $setting );
			}
			if ( ! empty( $setting['choices'] ) ) {
				$entry['choices'] = $setting['choices'];
			}
			if ( '' !== $setting['set_with'] ) {
				$entry['set_with'] = $setting['set_with'];
			}
			$settings[] = $entry;
		}

		return $settings;
	}

	/**
	 * Index where each component id currently sits, keyed by component id.
	 *
	 * @param array<mixed> $layout The decoded layout data ([device][row][slot] => items).
	 * @return array<string,array<int,array{device:string,row:string,slot:string}>>
	 */
	private function collect_placements( array $layout ) {
		$placed = array();

		foreach ( $layout as $device => $device_rows ) {
			if ( ! is_array( $device_rows ) ) {
				continue;
			}

			foreach ( $device_rows as $row => $slots ) {
				if ( ! is_array( $slots ) ) {
					continue;
				}

				// The mobile "sidebar" row is a flat list rather than slotted.
				$is_flat = isset( $slots[0] );

				if ( $is_flat ) {
					$this->record_items( $placed, $slots, $device, $row, '' );
					continue;
				}

				foreach ( $slots as $slot => $items ) {
					if ( is_array( $items ) ) {
						$this->record_items( $placed, $items, $device, $row, $slot );
					}
				}
			}
		}

		return $placed;
	}

	/**
	 * Append component placement entries.
	 *
	 * @param array<mixed> $placed Reference to the placement index.
	 * @param array<mixed> $items  Component items ([ ['id'=>..], .. ]).
	 * @param string       $device Device key.
	 * @param string       $row    Row key.
	 * @param string       $slot   Slot key.
	 * @return void
	 */
	private function record_items( array &$placed, array $items, $device, $row, $slot ) {
		foreach ( $items as $item ) {
			if ( ! isset( $item['id'] ) ) {
				continue;
			}

			$placed[ $item['id'] ][] = array(
				'device' => $device,
				'row'    => $row,
				'slot'   => $slot,
			);
		}
	}
}
