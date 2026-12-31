<?php
/**
 * Ability: neve/footer-configure.
 *
 * Footer counterpart to header-configure. Rows/slots are driven by discovery
 * (the footer builder is not symmetric to the header). Editing copyright is a
 * Pro feature.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

use HFG\Core\Builder\Abstract_Builder;

/**
 * Class Footer_Configure
 *
 * @package Neve\Abilities
 */
class Footer_Configure extends Abstract_Ability {
	use Builder_Configure;

	/**
	 * {@inheritDoc}
	 */
	protected function get_id() {
		return 'footer-configure';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_label() {
		return __( 'Configure footer', 'neve' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_description() {
		/* translators: Keep "header-list-components" and "builder=footer" untranslated; they are an ability name and a parameter. */
		return __( 'Place or remove footer components, style rows and edit the copyright (Pro). Get component ids from header-list-components (builder=footer).', 'neve' )
			// Read by agents only, so not translated.
			. ' Also changes component settings (menu colors, alignment, spacing) through "components"; header-list-components lists their keys.';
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
			'default'    => array(),
			'properties' => array(
				'place'      => array(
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
								'enum' => array( 'top', 'main', 'bottom' ),
							),
							'slot'      => array(
								'type'        => 'string',
								'enum'        => self::$builder_slots,
								'description' => 'A row shows only its first slots, in this order: as many as it has columns (3 unless changed in the Customizer).',
							),
							'device'    => array(
								'type'    => 'string',
								'enum'    => array( 'desktop', 'mobile' ),
								'default' => 'desktop',
							),
						),
					),
				),
				'remove'     => array(
					'type'        => 'array',
					'description' => 'Components to remove. Applied before "place", so a component in both is moved.',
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
				'row_style'  => array(
					'type'        => 'array',
					'description' => 'Per-row styling.',
					'items'       => array(
						'type'       => 'object',
						'required'   => array( 'row' ),
						'properties' => array(
							'row'        => array(
								'type' => 'string',
								'enum' => array( 'top', 'main', 'bottom' ),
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
				'components' => $this->components_schema(),
				'copyright'  => array(
					'type'        => 'string',
					'description' => 'Footer copyright text (Pro).',
				),
				'dry_run'    => array(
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
				'components'     => array(
					'type'                 => 'object',
					'description'          => 'The settings sent, by component and key, as saved.',
					'additionalProperties' => true,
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
		$builder = $this->get_builder( 'footer' );
		if ( null === $builder ) {
			return $this->error( 'hfg_unavailable', 'The header/footer builder is not available.', 501 );
		}

		$valid   = $this->component_ids( $builder );
		$current = $this->read_layout( $builder );
		$layout  = $current;
		$dry_run = ! empty( $input['dry_run'] );

		// Editing the copyright is a Neve Pro feature. Check it before anything
		// is saved so the request fails as a whole.
		if ( isset( $input['copyright'] ) ) {
			$available = $this->handle_pro_field( 'copyright', $input['copyright'], true );
			if ( is_wp_error( $available ) ) {
				return $available;
			}
		}

		$warnings = array();
		$input    = $this->drop_hidden_placements( $builder, $input, $valid, $warnings );
		$this->remove_components( $layout, $input );
		$warnings = array_merge( $warnings, $this->place_components( $layout, $input, $valid ) );

		if ( ! $dry_run && ! empty( $input['row_style'] ) && is_array( $input['row_style'] ) ) {
			foreach ( $input['row_style'] as $style ) {
				if ( isset( $style['row'] ) ) {
					$warnings = array_merge( $warnings, $this->apply_row_style( $builder, $style['row'], $style ) );
				}
			}
		}

		if ( ! $dry_run && isset( $input['copyright'] ) ) {
			$applied = $this->handle_pro_field( 'copyright', $input['copyright'] );
			if ( is_wp_error( $applied ) ) {
				return $applied;
			}
			if ( ! $this->layout_has_component( $layout, 'footer_copyright' ) ) {
				$warnings[] = sprintf(
					'Copyright saved, but it won\'t show until %s is placed in a footer row.',
					'footer_copyright'
				);
			}
		}

		$components = $this->apply_components( $builder, $input, $layout, $dry_run, $warnings );

		// Saving an unchanged layout would pin the default one.
		if ( ! $dry_run && $layout !== $current ) {
			set_theme_mod( $this->layout_mod( 'footer' ), wp_json_encode( $layout ) );
		}

		return array_merge(
			array(
				'layout_summary' => array( 'rows' => $this->summarize( $layout ) ),
				'warnings'       => $warnings,
			),
			$components
		);
	}

	/**
	 * Take out of the input the placements in a slot their row does not show.
	 *
	 * The removals of the same component go too, so a move that cannot be done leaves the component where it is.
	 *
	 * @param Abstract_Builder     $builder  The footer builder.
	 * @param array<string, mixed> $input    The ability input.
	 * @param string[]             $valid    Component ids of the builder.
	 * @param string[]             $warnings Reference to the warnings; each dropped placement is named there.
	 * @return array<string, mixed> The input without them.
	 */
	private function drop_hidden_placements( Abstract_Builder $builder, array $input, array $valid, array &$warnings ): array {
		$entries = isset( $input['place'] ) && is_array( $input['place'] ) ? $input['place'] : array();

		foreach ( $entries as $index => $entry ) {
			if ( ! isset( $entry['component'], $entry['row'], $entry['slot'] ) || ! in_array( $entry['component'], $valid, true ) ) {
				continue;
			}

			$slots = $builder->get_row_slots( $entry['row'] );
			if ( in_array( $entry['slot'], $slots, true ) ) {
				continue;
			}

			$warnings[] = sprintf(
				'The placement of "%1$s" in the "%3$s" slot was skipped: the "%2$s" row does not show that slot. Slots it shows: %4$s. The number of columns is set in the Customizer.',
				$entry['component'],
				$entry['row'],
				$entry['slot'],
				implode( ', ', $slots )
			);
			unset( $input['place'][ $index ] );
			$input = $this->keep_component( $input, $entry['component'], isset( $entry['device'] ) ? $entry['device'] : 'desktop' );
		}

		return $input;
	}

	/**
	 * Take out of the input the removals of a component that cover a device.
	 *
	 * @param array<string, mixed> $input     The ability input.
	 * @param string               $component Component id.
	 * @param string               $device    Device key.
	 * @return array<string, mixed> The input without them.
	 */
	private function keep_component( array $input, string $component, string $device ): array {
		if ( ! isset( $input['remove'] ) || ! is_array( $input['remove'] ) ) {
			return $input;
		}

		$input['remove'] = array_filter(
			$input['remove'],
			static function ( $entry ) use ( $component, $device ): bool {
				return ! isset( $entry['component'] ) || $entry['component'] !== $component || ( isset( $entry['device'] ) && $entry['device'] !== $device );
			}
		);

		return $input;
	}

	/**
	 * Whether a footer layout currently contains a given component.
	 *
	 * @param array<mixed> $layout       Builder layout.
	 * @param string       $component_id Component id to search for.
	 * @return bool
	 */
	private function layout_has_component( array $layout, $component_id ) {
		$found = false;
		$rows  = $this->summarize( $layout );

		array_walk_recursive(
			$rows,
			function ( $value ) use ( $component_id, &$found ) {
				if ( $component_id === $value ) {
					$found = true;
				}
			}
		);

		return $found;
	}
}
