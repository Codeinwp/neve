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

/**
 * Class Header_Configure
 *
 * @package Neve\Abilities
 */
class Header_Configure extends Abstract_Ability {
	use Builder_Configure;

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
		return __( 'Place or remove header components, style rows and toggle sticky/transparent header. Get component ids from header-list-components first.', 'neve' )
			// Read by agents only, so not translated.
			. ' Also changes component settings (button link and text, custom HTML, search placeholder, colors, spacing) through "components"; header-list-components lists their keys.';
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
								'description'          => 'Row height per device. Not available for the sidebar.',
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
				'components'  => $this->components_schema(),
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
					'properties'           => array(
						'rows' => array(
							'type'                 => 'object',
							'additionalProperties' => true,
						),
					),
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
		$builder = $this->get_builder( 'header' );
		if ( null === $builder ) {
			return $this->error( 'hfg_unavailable', 'The header/footer builder is not available.', 501 );
		}

		$valid   = $this->component_ids( $builder );
		$current = $this->read_layout( $builder );
		$layout  = $current;
		$dry_run = ! empty( $input['dry_run'] );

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

		$this->remove_components( $layout, $input );
		$warnings = $this->place_components( $layout, $input, $valid );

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

		$components = $this->apply_components( $builder, $input, $layout, $dry_run, $warnings );

		// Saving an unchanged layout would pin the default one.
		if ( ! $dry_run && $layout !== $current ) {
			set_theme_mod( $this->layout_mod( 'header' ), wp_json_encode( $layout ) );
		}

		return array_merge(
			array(
				'layout_summary' => array( 'rows' => $this->summarize( $layout ) ),
				'warnings'       => $warnings,
			),
			$components
		);
	}
}
