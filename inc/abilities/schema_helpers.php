<?php
/**
 * Reusable JSON Schema fragments and responsive theme_mod helpers.
 *
 * Shared by the appearance abilities so the responsive typography / spacing
 * contracts stay identical across reads and writes.
 *
 * @package Neve\Abilities
 */

namespace Neve\Abilities;

/**
 * Trait Schema_Helpers
 *
 * @package Neve\Abilities
 */
trait Schema_Helpers {

	/**
	 * Responsive typeface schema (font size / line height / spacing / weight).
	 *
	 * @param string $description Description for the property.
	 * @return array<mixed>
	 */
	protected function typeface_schema( $description = 'Typography settings' ) {
		return array(
			'type'        => 'object',
			'description' => $description,
			'properties'  => array(
				'fontSize'      => $this->responsive_value_schema( 'Font size per device', true ),
				'lineHeight'    => $this->responsive_value_schema( 'Line height per device', false ),
				'letterSpacing' => $this->responsive_value_schema( 'Letter spacing per device', false ),
				'fontWeight'    => $this->font_weight_schema(),
				'textTransform' => array(
					'type' => 'string',
					'enum' => array( 'none', 'capitalize', 'uppercase', 'lowercase' ),
				),
			),
		);
	}

	/**
	 * Font weight schema; 'none' is the typeface control's default and reset value.
	 *
	 * @return array{type: 'string', enum: list<string>}
	 */
	protected function font_weight_schema() {
		return array(
			'type' => 'string',
			'enum' => array( 'none', '100', '200', '300', '400', '500', '600', '700', '800', '900' ),
		);
	}

	/**
	 * Responsive numeric value schema, optionally with a unit suffix.
	 *
	 * @param string $description    Description for the property.
	 * @param bool   $include_suffix Whether to include the px/em/rem suffix object.
	 * @return array<mixed>
	 */
	protected function responsive_value_schema( $description, $include_suffix = true ) {
		$schema = array(
			'type'        => 'object',
			'description' => $description,
			'properties'  => array(
				'mobile'  => array( 'type' => 'number' ),
				'tablet'  => array( 'type' => 'number' ),
				'desktop' => array( 'type' => 'number' ),
			),
		);

		if ( $include_suffix ) {
			$schema['properties']['suffix'] = array(
				'type'       => 'object',
				'properties' => array(
					'mobile'  => array(
						'type' => 'string',
						'enum' => array( 'px', 'em', 'rem' ),
					),
					'tablet'  => array(
						'type' => 'string',
						'enum' => array( 'px', 'em', 'rem' ),
					),
					'desktop' => array(
						'type' => 'string',
						'enum' => array( 'px', 'em', 'rem' ),
					),
				),
			);
		}

		return $schema;
	}

	/**
	 * Responsive integer schema (spacing / sizing).
	 *
	 * @param string $description Description for the property.
	 * @param int    $min         Minimum value.
	 * @param int    $max         Maximum value.
	 * @return array<mixed>
	 */
	protected function responsive_integer_schema( $description, $min = 0, $max = 3000 ) {
		return array(
			'type'        => 'object',
			'description' => $description,
			'properties'  => array(
				'mobile'  => array(
					'type'    => 'integer',
					'minimum' => $min,
					'maximum' => $max,
				),
				'tablet'  => array(
					'type'    => 'integer',
					'minimum' => $min,
					'maximum' => $max,
				),
				'desktop' => array(
					'type'    => 'integer',
					'minimum' => $min,
					'maximum' => $max,
				),
			),
		);
	}

	/**
	 * Box model schema (top / right / bottom / left).
	 *
	 * @param string $description Description for the property.
	 * @return array<mixed>
	 */
	protected function box_model_schema( $description ) {
		return array(
			'type'        => 'object',
			'description' => $description,
			'properties'  => array(
				'top'    => array( 'type' => 'number' ),
				'right'  => array( 'type' => 'number' ),
				'bottom' => array( 'type' => 'number' ),
				'left'   => array( 'type' => 'number' ),
				'unit'   => array(
					'type' => 'string',
					'enum' => array( 'px', 'em', 'rem', '%' ),
				),
			),
		);
	}

	/**
	 * Hex color schema.
	 *
	 * @param string $description Description for the property.
	 * @return array<mixed>
	 */
	protected function color_schema( $description ) {
		return array(
			'type'        => 'string',
			'description' => $description,
		);
	}

	/**
	 * The container width per device, with the theme's defaults for devices that have none saved.
	 *
	 * @return array{mobile: int, tablet: int, desktop: int}
	 */
	protected function get_container_width() {
		$defaults = array(
			'mobile'  => 748,
			'tablet'  => 992,
			'desktop' => 1170,
		);

		$saved = get_theme_mod( 'neve_container_width' );
		$saved = is_string( $saved ) ? json_decode( $saved, true ) : $saved;
		$saved = is_array( $saved ) ? array_filter( $saved, 'is_numeric' ) : array();

		return array_map( 'intval', array_merge( $defaults, array_intersect_key( $saved, $defaults ) ) );
	}
}
