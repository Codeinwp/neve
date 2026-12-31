<?php
/**
 * Style generator based on settings.
 *
 * @package Neve\Core\Styles
 */

namespace Neve\Core\Styles;

use Neve\Core\Settings\Config;
use Neve\Core\Settings\Mods;
use Neve\Core\Styles\Css_Prop;
use Neve\Customizer\Defaults\Layout;
use Neve\Customizer\Defaults\Single_Post;
use Neve\Customizer\Options\Scroll_To_Top;

/**
 * Class Generator for Frontend.
 *
 * @package Neve\Core\Styles
 */
class Frontend extends Generator {
	use Css_Vars;
	use Single_Post;
	use Layout;

	/**
	 * Box shadow map values
	 *
	 * @var string[]
	 */
	private $box_shadow_map = [
		1 => '0 1px 3px -2px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.1)',
		2 => '0 3px 6px -5px rgba(0, 0, 0, 0.1), 0 4px 8px rgba(0, 0, 0, 0.1)',
		3 => '0 10px 20px rgba(0, 0, 0, 0.1), 0 4px 8px rgba(0, 0, 0, 0.1)',
		4 => '0 14px 28px rgba(0, 0, 0, 0.12), 0 10px 10px rgba(0, 0, 0, 0.12)',
		5 => '0 16px 38px -12px rgba(0,0,0,0.56), 0 4px 25px 0 rgba(0,0,0,0.12), 0 8px 10px -5px rgba(0,0,0,0.2)',
	];

	/**
	 * Generator constructor.
	 */
	public function __construct() {
		$this->_subscribers = [];
		$this->setup_container();
		$this->setup_blog_layout();
		$this->setup_blog_card_style();
		$this->setup_legacy_gutenberg_palette();
		$this->setup_layout_subscribers();
		$this->setup_buttons();
		$this->setup_typography();
		$this->setup_blog_meta();
		$this->setup_blog_typography();
		$this->setup_blog_colors();
		$this->setup_form_fields_style();
		$this->setup_header_style();
		$this->setup_single_post_style();
		$this->setup_content_vspacing();
		$this->setup_scroll_to_top();
	}

	/**
	 * Setup the container styles.
	 *
	 * @return void
	 */
	private function setup_container() {
		$this->_subscribers[] = [
			Dynamic_Selector::KEY_SELECTOR => ':root',
			Dynamic_Selector::KEY_RULES    => $this->get_container_rules(),
		];
	}

	/**
	 * Setup legacy gutenberg palette for old users.
	 */
	private function setup_legacy_gutenberg_palette() {
		$is_new_user           = get_option( 'neve_new_user' );
		$imported_starter_site = get_option( 'neve_imported_demo' );

		if ( $is_new_user === 'yes' && $imported_starter_site !== 'yes' ) {
			return;
		}

		$this->_subscribers['.has-neve-button-color-color']            = [
			Config::CSS_PROP_COLOR => [
				Dynamic_Selector::META_KEY       => Config::MODS_BUTTON_PRIMARY_STYLE . '.background',
				Dynamic_Selector::META_IMPORTANT => true,
				Dynamic_Selector::META_DEFAULT   => '#0366d6',
			],
		];
		$this->_subscribers['.has-neve-button-color-background-color'] = [
			Config::CSS_PROP_BACKGROUND_COLOR => [
				Dynamic_Selector::META_KEY       => Config::MODS_BUTTON_PRIMARY_STYLE . '.background',
				Dynamic_Selector::META_IMPORTANT => true,
				Dynamic_Selector::META_DEFAULT   => '#0366d6',
			],
		];
	}

	/**
	 * Add css for blog colors.
	 */
	public function setup_blog_colors() {

		$layout = get_theme_mod( 'neve_blog_archive_layout', 'grid' );
		if ( $layout === 'covers' ) {
			$this->_subscribers['.neve-main'] = [
				'--color' => 'neve_blog_covers_text_color',
			];
		}

		$thumbnail_box_shadow_meta_name                  = apply_filters( 'neve_thumbnail_box_shadow_meta_filter', 'neve_post_thumbnail_box_shadow' );
		$this->_subscribers['.neve-main']['--boxshadow'] = [
			Dynamic_Selector::META_KEY    => $thumbnail_box_shadow_meta_name,
			Dynamic_Selector::META_FILTER => function ( $css_prop, $value, $meta, $device ) {
				if ( absint( $value ) === 0 ) {
					return '';
				}

				if ( ! array_key_exists( absint( $value ), $this->box_shadow_map ) ) {
					return '';
				}

				return sprintf( '%s:%s;', $css_prop, $this->box_shadow_map[ $value ] );
			},
		];
	}

	/**
	 * Add css for blog typography.
	 */
	public function setup_blog_typography() {

		$archive_typography = [
			Config::CSS_SELECTOR_ARCHIVE_POST_TITLE        => [
				'mod'  => Config::MODS_TYPEFACE_ARCHIVE_POST_TITLE,
				'font' => Config::MODS_FONT_HEADINGS,
			],
			Config::CSS_SELECTOR_ARCHIVE_POST_EXCERPT      => [
				'mod'  => Config::MODS_TYPEFACE_ARCHIVE_POST_EXCERPT,
				'font' => Config::MODS_FONT_GENERAL,
			],
			Config::CSS_SELECTOR_ARCHIVE_POST_META         => [
				'mod'  => Config::MODS_TYPEFACE_ARCHIVE_POST_META,
				'font' => Config::MODS_FONT_GENERAL,
			],
			Config::CSS_SELECTOR_SINGLE_POST_TITLE         => [
				'mod'  => Config::MODS_TYPEFACE_SINGLE_POST_TITLE,
				'font' => Config::MODS_FONT_HEADINGS,
			],
			Config::CSS_SELECTOR_SINGLE_POST_META          => [
				'mod'  => Config::MODS_TYPEFACE_SINGLE_POST_META,
				'font' => Config::MODS_FONT_GENERAL,
			],
			Config::CSS_SELECTOR_SINGLE_POST_COMMENT_TITLE => [
				'mod'  => Config::MODS_TYPEFACE_SINGLE_POST_COMMENT_TITLE,
				'font' => Config::MODS_FONT_HEADINGS,
			],
		];
		foreach ( $archive_typography as $selector => $args ) {
			$this->_subscribers[ $selector ] = [
				'--fontsize'      => [
					Dynamic_Selector::META_KEY           => $args['mod'] . '.fontSize',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => 'px',
				],
				'--lineheight'    => [
					Dynamic_Selector::META_KEY           => $args['mod'] . '.lineHeight',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => '',
				],
				'--letterspacing' => [
					Dynamic_Selector::META_KEY           => $args['mod'] . '.letterSpacing',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => 'px',
				],
				'--fontweight'    => [
					Dynamic_Selector::META_KEY => $args['mod'] . '.fontWeight',
					'font'                     => 'mods_' . $args['font'],
				],
				'--texttransform' => $args['mod'] . '.textTransform',
			];
		}
	}

	/**
	 * Add css for blog layout.
	 *
	 * Removed grid in new skin CSS so this should handle the grid.
	 *
	 * @return bool|void
	 * @since 3.0.0
	 */
	public function setup_blog_layout() {

		$this->_subscribers[':root'] = [
			'--postwidth' => [
				Dynamic_Selector::META_KEY           => 'neve_grid_layout',
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_DEFAULT       => $this->grid_columns_default(),
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
					$blog_layout = get_theme_mod( 'neve_blog_archive_layout', 'grid' );
					if ( ! in_array( $blog_layout, [ 'grid', 'covers' ], true ) ) {
						return sprintf( '%s:%s;', $css_prop, '100%' );
					}

					if ( $value < 1 ) {
						$value = 1;
					}

					return sprintf( '%s:%s;', $css_prop, 100 / $value . '%' );
				},
			],
		];
	}

	/**
	 * Blog Card Styles
	 */
	public function setup_blog_card_style() {
		$layout = Mods::get( 'neve_blog_archive_layout', 'grid' );

		if ( $layout !== 'covers' ) {
			$this->_subscribers['.nv-post-thumbnail-wrap img'] = [
				'aspect-ratio' => [
					'key'     => 'neve_blog_archive_aspect_ratio',
					'default' => $this->get_v4_defaults( 'neve_blog_archive_aspect_ratio', 'original' ),
					'filter'  => function ( $css_prop, $value, $meta, $device ) {
						if ( $value === 'original' ) {
							return '';
						}
						return sprintf( '%s: %s; object-fit: cover;', $css_prop, str_replace( '-', '/', $value ) );
					},
				],
			];
		}

		$content_padding_default = $this->get_v4_defaults( 'neve_blog_content_padding', $this->blog_archive_card_padding_default() );

		if ( $layout === 'grid' ) {
			// Make sure image goes to edges
			$this->_subscribers[] = [
				'selectors'     => '.layout-grid .nv-post-thumbnail-wrap',
				'rules'         => [
					'margin' => [
						'key'           => 'neve_blog_content_padding',
						'default'       => $content_padding_default,
						'is_responsive' => true,
						'filter'        => function ( $css_prop, $value, $meta, $device ) {
							$output = '';
							$unit   = Css_Prop::get_unit_responsive( $meta, $device );

							if ( isset( $value['right'] ) && ! empty( $value['right'] ) ) {
								$output .= sprintf( 'margin-right:-%1$s%2$s;', $value['right'], $unit );
							}
							if ( isset( $value['left'] ) && ! empty( $value['left'] ) ) {
								$output .= sprintf( 'margin-left:-%1$s%2$s;', $value['left'], $unit );
							}

							return $output;
						},
					],
				],
				'is_responsive' => true,
			];
		}

		$rules = [
			'--borderradius' => [
				'key'     => 'neve_blog_items_border_radius',
				'default' => $this->get_v4_defaults( 'neve_blog_items_border_radius', 0 ),
				'filter'  => function ( $css_prop, $value, $meta, $device ) {
					return sprintf( '%s:%spx;', $css_prop, $value );
				},
			],
			'--padding'      => [
				'key'              => 'neve_blog_content_padding',
				'default'          => $content_padding_default,
				'is_responsive'    => true,
				'directional-prop' => 'padding',
				'suffix'           => 'responsive_unit',
				'filter'           => function ( $css_prop, $value, $meta, $device ) {
					$output = '';
					$unit   = Css_Prop::get_unit_responsive( $meta, $device );

					$check = array_filter(
						$value,
						function ( $item ) {
							return ! empty( $item ) || $item === '0';
						} 
					);

					if ( empty( $check ) ) {
								return '';
					}

					$sides = array_map(
						function ( $side ) use ( $value ) {
							return isset( $value[ $side ] ) && $value[ $side ] !== '' ? $value[ $side ] : '0';
						},
						[ 'top', 'right', 'bottom', 'left' ]
					);

					return sprintf( $css_prop . ':%1$s%5$s %2$s%5$s %3$s%5$s %4$s%5$s;', $sides[0], $sides[1], $sides[2], $sides[3], $unit );
				},
			],
		];

		$card_style_enabled = get_theme_mod( 'neve_enable_card_style', $this->get_v4_defaults( 'neve_enable_card_style', false ) );

		if ( $card_style_enabled ) {
			$rules['--cardboxshadow'] = [
				'key'     => 'neve_blog_card_shadow',
				'default' => $this->get_v4_defaults( 'neve_blog_card_shadow', 0 ),
				'filter'  => function ( $css_prop, $value, $meta, $device ) {
					$blur    = $value * 4;
					$opacity = 0.1 + $value / 10;

					return sprintf( '%s:0 0 %spx 0 rgba(0,0,0,%s);', $css_prop, $blur, $opacity );
				},
			];

			if ( $layout !== 'covers' ) {
				$rules['--cardbgcolor'] = [
					'key'     => 'neve_blog_grid_card_bg_color',
					'default' => $this->get_v4_defaults( 'neve_blog_grid_card_bg_color', '#333333' ),
				];
				$rules['--cardcolor']   = [
					'key'     => 'neve_blog_grid_text_color',
					'default' => $this->get_v4_defaults( 'neve_blog_grid_text_color', '#ffffff' ),
				];
			}
		}

		$this->_subscribers['.nv-index-posts'] = $rules;
	}

	/**
	 * Setup typography subscribers.
	 */
	public function setup_typography() {
		$rules                = $this->get_typography_rules();
		$this->_subscribers[] = [
			Dynamic_Selector::KEY_SELECTOR => ':root',
			Dynamic_Selector::KEY_RULES    => $rules,
		];
	}

	/**
	 * Setup button subscribers.
	 */
	public function setup_buttons() {

		$rules                = $this->get_button_rules();
		$this->_subscribers[] = [
			Dynamic_Selector::KEY_SELECTOR => ':root',
			Dynamic_Selector::KEY_RULES    => $rules,
		];
	}

	/**
	 * Setup settings subscribers for layout.
	 *
	 * TODO: Exclude sidebar CSS when there is not sidebar option selected.
	 * TODO: Better exclude classes when Woo is not present, i.e shop-sidebar class is added even when Woo is not used.
	 */
	public function setup_layout_subscribers() {
		// Any container limits its blocks; the column rules below narrow this further.
		$this->add_fixed_aligned_inner_width( '.container', $this->get_contained_max_width( 100 ) );
		// The stylesheet removes the container limit in full-width builder rows.
		$this->add_fixed_aligned_inner_width( '.layout-fullwidth .container', 'max-width:none' );
		// A post card limits its blocks, whatever the width of the list column.
		$this->add_fixed_rule( '.excerpt-wrap:has(.alignfull, .alignwide)', 'container-type', 'container-type:inline-size' );
		$this->add_fixed_aligned_inner_width( '.excerpt-wrap', 'max-width:min(100%, 100cqw) !important' );

		$is_advanced_on = Mods::get( Config::MODS_ADVANCED_LAYOUT_OPTIONS, true );
		if ( ! $is_advanced_on ) {

			$this->_subscribers['#content .container .col, #content .container-fluid .col']                             = [
				Config::CSS_PROP_MAX_WIDTH => [
					Dynamic_Selector::META_KEY         => Config::MODS_SITEWIDE_CONTENT_WIDTH,
					Dynamic_Selector::META_SUFFIX      => '%',
					Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				],
			];
			$this->_subscribers['.alignfull > [class*="__inner-container"], .alignwide > [class*="__inner-container"]'] = [
				Config::CSS_PROP_MAX_WIDTH => [
					Dynamic_Selector::META_KEY           => Config::MODS_SITEWIDE_CONTENT_WIDTH,
					Dynamic_Selector::META_DEFAULT       => 70,
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
						if ( $device === Dynamic_Selector::DESKTOP ) {
							return is_numeric( $value ) ? $this->get_contained_max_width( $value ) : '';
						}

						return $device === Dynamic_Selector::MOBILE ? $this->get_contained_max_width( 100 ) . ';margin:auto' : '';
					},
				],
			];
			$this->add_fixed_aligned_inner_width( '.container-fluid', $this->get_fluid_max_width( 100 ) );
			$this->_subscribers[ $this->get_aligned_inner_selector( [ '.neve-main .container .col' ] ) ] = [
				Config::CSS_PROP_MAX_WIDTH => $this->get_inner_container_width_rule( Config::MODS_SITEWIDE_CONTENT_WIDTH, 70 ),
			];
			// Without a stored width, only contained columns are narrowed by the stylesheet.
			$this->_subscribers[ $this->get_aligned_inner_selector( [ '.neve-main .container-fluid .col' ] ) ] = [
				Config::CSS_PROP_MAX_WIDTH => $this->get_fluid_inner_container_width_rule( Config::MODS_SITEWIDE_CONTENT_WIDTH, 100 ),
			];
			$this->_subscribers['.nv-sidebar-wrap, .nv-sidebar-wrap.shop-sidebar']                             = [
				Config::CSS_PROP_MAX_WIDTH => [
					Dynamic_Selector::META_KEY         => Config::MODS_SITEWIDE_CONTENT_WIDTH,
					Dynamic_Selector::META_FILTER      => 'minus_100',
					Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
					Dynamic_Selector::META_SUFFIX      => '%',
				],
			];

			return;
		}
		// Others content width.
		$this->_subscribers['body:not(.single):not(.archive):not(.blog):not(.search):not(.error404) .neve-main > .container .col, body.post-type-archive-course .neve-main > .container .col, body.post-type-archive-llms_membership .neve-main > .container .col'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_OTHERS_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_OTHERS_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
		$this->_subscribers['body:not(.single):not(.archive):not(.blog):not(.search):not(.error404) .nv-sidebar-wrap, body.post-type-archive-course .nv-sidebar-wrap, body.post-type-archive-llms_membership .nv-sidebar-wrap']                                     = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_OTHERS_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_OTHERS_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => 'minus_100',
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
		$this->_subscribers[ $this->get_aligned_inner_selector( [ '.container.single-page-container', 'body.post-type-archive-course .neve-main > .container.lms-container', 'body.post-type-archive-llms_membership .neve-main > .container.lms-container' ] ) ]   = [
			Config::CSS_PROP_MAX_WIDTH => $this->get_inner_container_width_rule( Config::MODS_OTHERS_CONTENT_WIDTH, $this->sidebar_layout_width_default( Config::MODS_OTHERS_CONTENT_WIDTH ) ),
		];
		// The stylesheet limits these columns to 70% on desktop.
		$this->_subscribers[ $this->get_aligned_inner_selector( [ '.neve-main > .container.lms-container', '.neve-main > #nv-single-download-container.container' ] ) ] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_CONTAINER_WIDTH,
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => function ( $css_prop, $value, $meta, $device ) {
					return $this->get_contained_max_width( 70 );
				},
			],
		];
		// Archive content width.
		$this->_subscribers['.neve-main > .archive-container .nv-index-posts.col'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_ARCHIVE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_ARCHIVE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
		$this->_subscribers['.neve-main > .archive-container .nv-sidebar-wrap']    = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_ARCHIVE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_ARCHIVE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => 'minus_100',
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
		$this->add_aligned_inner_width_rules( 'body', '.archive-container .nv-index-posts', Config::MODS_ARCHIVE_CONTENT_WIDTH );
		// Single content width.
		list($context, $allowed_context) = $this->get_cpt_context( [ 'post' ] );
		$sidebar_content_width_meta      = $this->get_sidebar_content_width_meta( $context, $allowed_context );
		$sidebar_layout_width_default    = $this->sidebar_layout_width_default( $sidebar_content_width_meta );
		$this->_subscribers['.neve-main > .single-post-container .nv-single-post-wrap.col'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => $sidebar_content_width_meta,
				Dynamic_Selector::META_DEFAULT     => $sidebar_layout_width_default,
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];

		$this->_subscribers['.single-post-container .alignfull > [class*="__inner-container"], .single-post-container .alignwide > [class*="__inner-container"]']                                 = [
			Config::CSS_PROP_MAX_WIDTH => $this->get_inner_container_width_rule( $sidebar_content_width_meta, $sidebar_layout_width_default ),
		];
		$this->_subscribers['.container-fluid.single-post-container .alignfull > [class*="__inner-container"], .container-fluid.single-post-container .alignwide > [class*="__inner-container"]'] = [
			Config::CSS_PROP_MAX_WIDTH => $this->get_fluid_inner_container_width_rule( $sidebar_content_width_meta, $sidebar_layout_width_default ),
		];

		$this->_subscribers['.neve-main > .single-post-container .nv-sidebar-wrap'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => $sidebar_content_width_meta,
				Dynamic_Selector::META_DEFAULT     => $sidebar_layout_width_default,
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => 'minus_100',
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];

		// TODO provide context handler for better checks.
		if ( ! class_exists( 'WooCommerce', false ) ) {
			return;
		}

		$this->_subscribers['.archive.woocommerce .neve-main > .shop-container .nv-shop.col']     = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
		$this->_subscribers['.archive.woocommerce .neve-main > .shop-container .nv-sidebar-wrap'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => 'minus_100',
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];

		$this->add_aligned_inner_width_rules( '.archive.woocommerce', '.shop-container', Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH );

		$this->_subscribers['.single-product .neve-main > .shop-container .nv-shop.col'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_SHOP_SINGLE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_SHOP_SINGLE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];

		$this->add_aligned_inner_width_rules( '.single-product', '.shop-container', Config::MODS_SHOP_SINGLE_CONTENT_WIDTH );

		$this->_subscribers['.single-product .neve-main > .shop-container .nv-sidebar-wrap'] = [
			Config::CSS_PROP_MAX_WIDTH => [
				Dynamic_Selector::META_KEY         => Config::MODS_SHOP_SINGLE_CONTENT_WIDTH,
				Dynamic_Selector::META_DEFAULT     => $this->sidebar_layout_width_default( Config::MODS_SHOP_SINGLE_CONTENT_WIDTH ),
				Dynamic_Selector::META_DEVICE_ONLY => Dynamic_Selector::DESKTOP,
				Dynamic_Selector::META_FILTER      => 'minus_100',
				Dynamic_Selector::META_SUFFIX      => '%',
			],
		];
	}

	/**
	 * Set a width for the inner container of full-width and wide blocks that no setting changes.
	 *
	 * @param string $container   Selector of the container that holds the blocks.
	 * @param string $declaration The max-width declaration.
	 *
	 * @return void
	 */
	private function add_fixed_aligned_inner_width( string $container, string $declaration ) {
		$this->add_fixed_rule( $this->get_aligned_inner_selector( [ $container ] ), Config::CSS_PROP_MAX_WIDTH, $declaration );
	}

	/**
	 * Print a declaration that no setting changes.
	 *
	 * @param string $selector    CSS selector.
	 * @param string $property    CSS property.
	 * @param string $declaration The full declaration.
	 *
	 * @return void
	 */
	private function add_fixed_rule( string $selector, string $property, string $declaration ) {
		$this->_subscribers[ $selector ] = [
			$property => [
				Dynamic_Selector::META_KEY    => Config::MODS_CONTAINER_WIDTH,
				Dynamic_Selector::META_FILTER => function ( $css_prop, $value, $meta, $device ) use ( $declaration ) {
					return $declaration;
				},
			],
		];
	}

	/**
	 * Limit the inner container of full-width and wide blocks to a content width setting.
	 *
	 * @param string $body      Body selector.
	 * @param string $container Selector of the content column, starting with the class of its layout container.
	 * @param string $mod_key   Content width theme mod key.
	 *
	 * @return void
	 */
	private function add_aligned_inner_width_rules( string $body, string $container, string $mod_key ) {
		$default = $this->sidebar_layout_width_default( $mod_key );
		$this->_subscribers[ $this->get_aligned_inner_selector( [ $body . ' .container' . $container ] ) ]       = [
			Config::CSS_PROP_MAX_WIDTH => $this->get_inner_container_width_rule( $mod_key, $default ),
		];
		$this->_subscribers[ $this->get_aligned_inner_selector( [ $body . ' .container-fluid' . $container ] ) ] = [
			Config::CSS_PROP_MAX_WIDTH => $this->get_fluid_inner_container_width_rule( $mod_key, $default ),
		];
	}

	/**
	 * Get the selector for the inner container of full-width and wide blocks.
	 *
	 * @param string[] $containers Selectors of the containers that hold the blocks.
	 *
	 * @return string
	 */
	private function get_aligned_inner_selector( array $containers ): string {
		$selectors = [];
		foreach ( $containers as $container ) {
			$selectors[] = $container . ' .alignfull > [class*="__inner-container"]';
			$selectors[] = $container . ' .alignwide > [class*="__inner-container"]';
		}

		return implode( ', ', $selectors );
	}

	/**
	 * Get the max-width declaration for content in a contained layout.
	 *
	 * The container is never wider than the viewport.
	 *
	 * @param int|float|numeric-string $percent Content width, in percent of the container.
	 *
	 * @return string
	 */
	private function get_contained_max_width( $percent ): string {
		return sprintf( 'max-width:calc(min(var(--container), %s) * %s / 100 - %spx)', Config::CSS_VIEWPORT_WIDTH, $percent, Config::CONTENT_DEFAULT_PADDING );
	}

	/**
	 * Get the max-width declaration for content in a full-width layout.
	 *
	 * The row is wider than the viewport by the column padding.
	 *
	 * @param int|float|numeric-string $percent Content width, in percent of the row.
	 *
	 * @return string
	 */
	private function get_fluid_max_width( $percent ): string {
		return sprintf( 'max-width:calc((%1$s + %2$spx) * %3$s / 100 - %2$spx)', Config::CSS_VIEWPORT_WIDTH, Config::CONTENT_DEFAULT_PADDING, $percent );
	}

	/**
	 * Get the max-width rule for the inner container of aligned blocks in a contained layout.
	 *
	 * @param string $mod_key Content width theme mod key.
	 * @param int    $default Default content width, in percent.
	 *
	 * @return array{key: string, default: int, is_responsive: true, filter: \Closure(string, mixed, array<string, mixed>, string): string}
	 */
	private function get_inner_container_width_rule( string $mod_key, int $default ): array {
		return [
			Dynamic_Selector::META_KEY           => $mod_key,
			Dynamic_Selector::META_DEFAULT       => $default,
			Dynamic_Selector::META_IS_RESPONSIVE => true,
			Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
				if ( $device === Dynamic_Selector::DESKTOP ) {
					return is_numeric( $value ) ? $this->get_contained_max_width( $value ) : '';
				}

				return $device === Dynamic_Selector::MOBILE ? $this->get_contained_max_width( 100 ) : '';
			},
		];
	}

	/**
	 * Get the max-width rule for the inner container of aligned blocks in a full-width layout.
	 *
	 * @param string $mod_key Content width theme mod key.
	 * @param int    $default Default content width, in percent.
	 *
	 * @return array{key: string, default: int, is_responsive: true, filter: \Closure(string, mixed, array<string, mixed>, string): string}
	 */
	private function get_fluid_inner_container_width_rule( string $mod_key, int $default ): array {
		return [
			Dynamic_Selector::META_KEY           => $mod_key,
			Dynamic_Selector::META_DEFAULT       => $default,
			Dynamic_Selector::META_IS_RESPONSIVE => true,
			Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
				if ( $device === Dynamic_Selector::DESKTOP ) {
					return is_numeric( $value ) ? $this->get_fluid_max_width( $value ) : '';
				}

				return $device === Dynamic_Selector::MOBILE ? $this->get_fluid_max_width( 100 ) : '';
			},
		];
	}

	/**
	 * Adds form field styles
	 */
	private function setup_form_fields_style() {

		$border_width_default  = array_fill_keys( Config::$directional_keys, '2' );
		$border_radius_default = array_fill_keys( Config::$directional_keys, '3' );

		$this->_subscribers[] = [
			Dynamic_Selector::KEY_SELECTOR => ':root',
			Dynamic_Selector::KEY_RULES    => [
				'--formfieldborderwidth'   => [
					Dynamic_Selector::META_KEY     => Config::MODS_FORM_FIELDS_BORDER_WIDTH,
					Dynamic_Selector::META_SUFFIX  => 'px',
					Dynamic_Selector::META_DEFAULT => $border_width_default,
					'directional-prop'             => Config::CSS_PROP_BORDER_WIDTH,
				],
				'--formfieldborderradius'  => [
					Dynamic_Selector::META_KEY     => Config::MODS_FORM_FIELDS_BORDER_RADIUS,
					Dynamic_Selector::META_SUFFIX  => 'px',
					Dynamic_Selector::META_DEFAULT => $border_radius_default,
					'directional-prop'             => Config::CSS_PROP_BORDER_RADIUS,
				],
				'--formfieldbgcolor'       => [
					Dynamic_Selector::META_KEY     => Config::MODS_FORM_FIELDS_BACKGROUND_COLOR,
					Dynamic_Selector::META_DEFAULT => 'var(--nv-site-bg)',
				],
				'--formfieldbordercolor'   => [
					Dynamic_Selector::META_KEY     => Config::MODS_FORM_FIELDS_BORDER_COLOR,
					Dynamic_Selector::META_DEFAULT => '#8c8c8c',
				],
				'--formfieldcolor'         => [
					Dynamic_Selector::META_KEY     => Config::MODS_FORM_FIELDS_COLOR,
					Dynamic_Selector::META_DEFAULT => 'var(--nv-text-color)',
				],
				'--formfieldpadding'       => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_PADDING,
					Dynamic_Selector::META_DEFAULT       => Mods::get_alternative_mod_default( Config::MODS_FORM_FIELDS_PADDING ),
					Dynamic_Selector::META_SUFFIX        => 'px',
					Dynamic_Selector::META_IS_RESPONSIVE => false,
					'directional-prop'                   => Config::CSS_PROP_PADDING,
				],
				'--formfieldtexttransform' => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_TYPEFACE . '.textTransform',
					Dynamic_Selector::META_IS_RESPONSIVE => false,
				],
				'--formfieldfontsize'      => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_TYPEFACE . '.fontSize',
					Dynamic_Selector::META_SUFFIX        => 'px',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
				],
				'--formfieldlineheight'    => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_TYPEFACE . '.lineHeight',
					Dynamic_Selector::META_SUFFIX        => '',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
				],
				'--formfieldletterspacing' => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_TYPEFACE . '.letterSpacing',
					Dynamic_Selector::META_SUFFIX        => 'px',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
				],
				'--formfieldfontweight'    => [
					Dynamic_Selector::META_KEY => Config::MODS_FORM_FIELDS_TYPEFACE . '.fontWeight',
				],
				// Form Labels
				'--formlabelfontsize'      => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_LABELS_TYPEFACE . '.fontSize',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => 'px',
				],
				'--formlabellineheight'    => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_LABELS_TYPEFACE . '.lineHeight',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => '',
				],
				'--formlabelletterspacing' => [
					Dynamic_Selector::META_KEY           => Config::MODS_FORM_FIELDS_LABELS_TYPEFACE . '.letterSpacing',
					Dynamic_Selector::META_IS_RESPONSIVE => true,
				],
				'--formlabelfontweight'    => [
					Dynamic_Selector::META_KEY => Config::MODS_FORM_FIELDS_LABELS_TYPEFACE . '.fontWeight',
				],
				'--formlabeltexttransform' => [
					Dynamic_Selector::META_KEY => Config::MODS_FORM_FIELDS_LABELS_TYPEFACE . '.textTransform',
				],
			],
		];

		// Form button style. Override if needed.
		$form_buttons_type = get_theme_mod( 'neve_form_button_type', 'primary' );

		if ( $form_buttons_type === 'primary' ) {
			return;
		}

		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['background-color']       = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnbg, transparent)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['color']                  = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtncolor)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['padding']                = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnpadding, 7px 12px)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['border-radius']          = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnborderradius, 3px)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON_HOVER ]['background-color'] = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnhoverbg, transparent)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON_HOVER ]['color']            = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnhovercolor)',
		];
		$this->setup_secondary_form_button_typography();

		$mod_key_secondary = Config::MODS_BUTTON_SECONDARY_STYLE;
		$default_secondary = Mods::get_alternative_mod_default( Config::MODS_BUTTON_SECONDARY_STYLE );
		$secondary_values  = get_theme_mod( $mod_key_secondary, $default_secondary );

		if ( ! isset( $secondary_values['type'] ) || $secondary_values['type'] !== 'outline' ) {
			return;
		}

		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['border-width']       = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnborderwidth, 3px)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ]['border-color']       = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtncolor)',
		];
		$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON_HOVER ]['border-color'] = [
			'key'      => 'neve_form_button_type',
			'override' => 'var(--secondarybtnhovercolor)',
		];
	}

	/**
	 * Apply the secondary button typography to form buttons. Values that are not set print nothing.
	 *
	 * @return void
	 */
	private function setup_secondary_form_button_typography() {
		$typeface = Mods::get( Config::MODS_BUTTON_SECONDARY_CUSTOM_TYPEFACE, [] );
		$styles   = [
			'fontSize'      => [ Config::CSS_PROP_FONT_SIZE, 'var(--secondarybtnfs, var(--btnfs, var(--bodyfontsize)))' ],
			'fontWeight'    => [ Config::CSS_PROP_FONT_WEIGHT, 'var(--secondarybtnfontweight, var(--btnfontweight, 700))' ],
			'textTransform' => [ Config::CSS_PROP_TEXT_TRANSFORM, 'var(--secondarybtntexttransform, var(--btntexttransform, none))' ],
		];

		foreach ( $styles as $key => list( $css_prop, $css_value ) ) {
			if ( empty( $typeface[ $key ] ) ) {
				continue;
			}
			$this->_subscribers[ Config::CSS_SELECTOR_FORM_BUTTON ][ $css_prop ] = [
				'key'      => 'neve_form_button_type',
				'override' => $css_value,
			];
		}
	}

	/**
	 * Add form buttons selectors to the Buttons selector.
	 *
	 * @param string $selector the CSS selector received from the filter.
	 *
	 * @return string
	 */
	public function add_form_buttons( $selector ) {
		return ( $selector . ', form input[type="submit"], form button[type="submit"]' );
	}

	/**
	 * Add form buttons hover selectors to the Buttons selector.
	 *
	 * @param string $selector the CSS selector received from the filter.
	 *
	 * @return string
	 */
	public function add_form_buttons_hover( $selector ) {
		return ( $selector . ', form input[type="submit"]:hover, form button[type="submit"]:hover' );
	}

	/**
	 * Add css for blog meta.
	 */
	public function setup_blog_meta() {

		list($context, $allowed_context) = $this->get_cpt_context();
		$archive_avatar_size_meta_key    = Config::MODS_ARCHIVE_POST_META_AUTHOR_AVATAR_SIZE;
		$single_avatar_size_meta_key     = Config::MODS_SINGLE_POST_META_AUTHOR_AVATAR_SIZE;
		if ( in_array( $context, $allowed_context, true ) && is_singular( $context ) || is_post_type_archive( $context ) ) {
			$archive_avatar_size_meta_key = 'neve_' . $context . '_archive_author_avatar_size';
			$single_avatar_size_meta_key  = 'neve_single_' . $context . '_avatar_size';
		}

		$rules = [
			'--avatarsize' => [
				Dynamic_Selector::META_KEY           => $archive_avatar_size_meta_key,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'responsive_suffix',
				Dynamic_Selector::META_DEFAULT       => '{ "mobile": 20, "tablet": 20, "desktop": 20 }',
			],
		];

		$rules_single = [
			'--avatarsize' => [
				Dynamic_Selector::META_KEY           => $single_avatar_size_meta_key,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'responsive_suffix',
				Dynamic_Selector::META_DEFAULT       => Mods::get( 'neve_author_avatar_size', '{ "mobile": 20, "tablet": 20, "desktop": 20 }' ),
			],
		];

		$this->_subscribers[] = [
			'selectors' => '.nv-meta-list',
			'rules'     => $rules,
		];

		$this->_subscribers[] = [
			'selectors' => '.single .nv-meta-list',
			'rules'     => $rules_single,
		];
	}

	/**
	 * Add css for single post.
	 */
	private function setup_single_post_style() {

		$boxed_comments_rules = [
			'--padding' => [
				Dynamic_Selector::META_KEY           => Config::MODS_POST_COMMENTS_PADDING,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_DEFAULT       => $this->padding_default(),
				'directional-prop'                   => Config::CSS_PROP_PADDING,
			],
			'--bgcolor' => [
				Dynamic_Selector::META_KEY => Config::MODS_POST_COMMENTS_BACKGROUND_COLOR,
			],
			'--color'   => [
				Dynamic_Selector::META_KEY => Config::MODS_POST_COMMENTS_TEXT_COLOR,
			],
		];

		$this->_subscribers[] = [
			'selectors' => '.nv-is-boxed.nv-comments-wrap',
			'rules'     => $boxed_comments_rules,
		];

		$boxed_comment_form_rules = [
			'--padding' => [
				Dynamic_Selector::META_KEY           => Config::MODS_POST_COMMENTS_FORM_PADDING,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
				Dynamic_Selector::META_DEFAULT       => $this->padding_default(),
				'directional-prop'                   => Config::CSS_PROP_PADDING,
			],
			'--bgcolor' => [
				Dynamic_Selector::META_KEY => Config::MODS_POST_COMMENTS_FORM_BACKGROUND_COLOR,
			],
			'--color'   => [
				Dynamic_Selector::META_KEY => Config::MODS_POST_COMMENTS_FORM_TEXT_COLOR,
			],
		];

		$this->_subscribers[] = [
			'selectors' => '.nv-is-boxed.comment-respond',
			'rules'     => $boxed_comment_form_rules,
		];

		$spacing_rules = [
			'--spacing' => [
				Dynamic_Selector::META_KEY           => Config::MODS_SINGLE_POST_ELEMENTS_SPACING,
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'responsive_suffix',
			],
		];

		$this->_subscribers[] = [
			'selectors' => '.nv-single-post-wrap',
			'rules'     => $spacing_rules,
		];
		
		$this->_subscribers['.nv-thumb-wrap img'] = [
			'aspect-ratio' => [
				'key'     => 'neve_post_thumbnail_aspect_ratio',
				'default' => 'original',
				'filter'  => function ( $css_prop, $value, $meta, $device ) {
					if ( $value === 'original' ) {
						return '';
					}
					return sprintf( '%s: %s; object-fit: cover;', $css_prop, str_replace( '-', '/', $value ) );
				},
			],
		];
	}

	/**
	 * Check that all mods passed can be used for the provided context.
	 * We use this to check if we can register subscribers for the provided mods.
	 *
	 * @since 3.1.0
	 *
	 * @param string[] $mods               A list of mods.
	 * @param string   $context            A context for the mods.
	 * @param array    $allowed_context    A list of allowed contexts to be passed on.
	 *
	 * @return int
	 */
	private function can_use_mods( $mods, $context, $allowed_context ) {
		return array_reduce(
			$mods,
			function ( $carry, $item ) use ( $context, $allowed_context ) {
				if ( empty( $this->get_cover_meta( $context, $item, $allowed_context ) ) ) {
					return 0;
				}
				return $carry;
			},
			1
		);
	}

	/**
	 * Add css for post/page header.
	 */
	private function setup_header_style() {

		list($context, $allowed_context) = $this->get_cpt_context();

		$justify_map = [
			'left'   => 'flex-start',
			'center' => 'center',
			'right'  => 'flex-end',
		];

		$can_use_cover_rules = $this->can_use_mods(
			[
				Config::MODS_COVER_HEIGHT,
				Config::MODS_COVER_PADDING,
				Config::MODS_COVER_TITLE_ALIGNMENT,
				Config::MODS_COVER_TITLE_POSITION,
			],
			$context,
			$allowed_context
		);
		if ( $can_use_cover_rules ) {
			$cover_rules          = [
				'--height'    => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_HEIGHT, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_AS_JSON       => true,
					Dynamic_Selector::META_SUFFIX        => 'responsive_suffix',
					Dynamic_Selector::META_DEFAULT       => '{ "mobile": "250", "tablet": "320", "desktop": "400" }',
				],
				'--padding'   => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_PADDING, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => $this->padding_default( 'cover' ),
					Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
					'directional-prop'                   => Config::CSS_PROP_PADDING,
				],
				'--justify'   => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_TITLE_ALIGNMENT, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => self::post_title_alignment(),
					Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) use ( $justify_map ) {
						return sprintf( '%s: %s;', $css_prop, $justify_map[ $value ] );
					},
				],
				'--textalign' => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_TITLE_ALIGNMENT, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => self::post_title_alignment(),
				],
				'--valign'    => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_TITLE_POSITION, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => [
						'mobile'  => 'center',
						'tablet'  => 'center',
						'desktop' => 'center',
					],
				],
			];
			$this->_subscribers[] = [
				'selectors' => '.nv-post-cover',
				'rules'     => $cover_rules,
			];
		}

		$can_use_title_rules = $this->can_use_mods(
			[ Config::MODS_COVER_TEXT_COLOR, Config::MODS_COVER_TITLE_ALIGNMENT ],
			$context,
			$allowed_context
		);
		if ( $can_use_title_rules ) {
			$title_rules          = [
				'--color'     => [
					Dynamic_Selector::META_KEY => $this->get_cover_meta( $context, Config::MODS_COVER_TEXT_COLOR, $allowed_context ),
				],
				'--textalign' => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_TITLE_ALIGNMENT, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => self::post_title_alignment(),
				],
			];
			$this->_subscribers[] = [
				'selectors' => '.nv-post-cover .nv-title-meta-wrap, .nv-page-title-wrap, .entry-header',
				'rules'     => $title_rules,
			];
		}

		$can_use_boxed_title_rules = $this->can_use_mods(
			[ Config::MODS_COVER_BOXED_TITLE_PADDING, Config::MODS_COVER_BOXED_TITLE_BACKGROUND ],
			$context,
			$allowed_context
		);
		if ( $can_use_boxed_title_rules ) {
			$boxed_title_rules    = [
				'--padding' => [
					Dynamic_Selector::META_KEY           => $this->get_cover_meta( $context, Config::MODS_COVER_BOXED_TITLE_PADDING, $allowed_context ),
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_DEFAULT       => $this->padding_default( 'cover' ),
					Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
					'directional-prop'                   => Config::CSS_PROP_PADDING,
				],
				'--bgcolor' => [
					Dynamic_Selector::META_KEY     => $this->get_cover_meta( $context, Config::MODS_COVER_BOXED_TITLE_BACKGROUND, $allowed_context ),
					Dynamic_Selector::META_DEFAULT => 'var(--nv-dark-bg)',
				],
			];
			$this->_subscribers[] = [
				'selectors' => '.nv-is-boxed.nv-title-meta-wrap',
				'rules'     => $boxed_title_rules,
			];
		}

		$can_use_overlay_rules = $this->can_use_mods(
			[ Config::MODS_COVER_BACKGROUND_COLOR, Config::MODS_COVER_OVERLAY_OPACITY, Config::MODS_COVER_BLEND_MODE ],
			$context,
			$allowed_context
		);
		if ( $can_use_overlay_rules ) {
			$overlay_rules        = [
				'--bgcolor'   => [
					Dynamic_Selector::META_KEY => $this->get_cover_meta( $context, Config::MODS_COVER_BACKGROUND_COLOR, $allowed_context ),
				],
				'--opacity'   => [
					Dynamic_Selector::META_KEY     => $this->get_cover_meta( $context, Config::MODS_COVER_OVERLAY_OPACITY, $allowed_context ),
					Dynamic_Selector::META_DEFAULT => 50,
				],
				'--blendmode' => [
					Dynamic_Selector::META_KEY     => $this->get_cover_meta( $context, Config::MODS_COVER_BLEND_MODE, $allowed_context ),
					Dynamic_Selector::META_DEFAULT => 'normal',
				],
			];
			$this->_subscribers[] = [
				'selectors' => '.nv-overlay',
				'rules'     => $overlay_rules,
			];
		}
	}

	/**
	 * Add content vertical spacing rules.
	 */
	private function setup_content_vspacing() {
		$rules = [
			'--c-vspace' => [
				Dynamic_Selector::META_KEY              => Config::MODS_CONTENT_VSPACING,
				Dynamic_Selector::META_IS_RESPONSIVE    => true,
				Dynamic_Selector::META_SUFFIX           => 'responsive_unit',
				Dynamic_Selector::META_DEFAULT          => $this->content_vspacing_default(),
				Dynamic_Selector::META_DIRECTIONAL_PROP => Config::CSS_PROP_DIRECTIONAL_ONE_AXIS,
			],
		];

		$this->_subscribers[] = [
			'selectors' => '.single:not(.single-product), .page',
			'rules'     => $rules,
		];

		$post_inherits_vspace = Mods::get( Config::MODS_SINGLE_POST_VSPACING_INHERIT, 'inherit' ) === 'inherit';
		if ( ! $post_inherits_vspace ) {
			$default    = Mods::get( Config::MODS_CONTENT_VSPACING, $this->content_vspacing_default() );
			$post_rules = [
				'--c-vspace' => [
					Dynamic_Selector::META_KEY           => Config::MODS_SINGLE_POST_CONTENT_VSPACING,
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
					Dynamic_Selector::META_DEFAULT       => $default,
					Dynamic_Selector::META_DIRECTIONAL_PROP => Config::CSS_PROP_DIRECTIONAL_ONE_AXIS,
				],
			];

			$this->_subscribers[] = [
				'selectors' => '.single:not(.single-product) .neve-main',
				'rules'     => $post_rules,
			];
		}

		list($context)        = $this->get_cpt_context();
		$post_inherits_vspace = Mods::get( 'neve_' . $context . '_' . Config::MODS_POST_TYPE_VSPACING_INHERIT, 'inherit' ) === 'inherit';
		if ( ! $post_inherits_vspace ) {
			$rules = [
				'--c-vspace' => [
					Dynamic_Selector::META_KEY           => 'neve_' . $context . '_' . Config::MODS_POST_TYPE_VSPACING,
					Dynamic_Selector::META_IS_RESPONSIVE => true,
					Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
					Dynamic_Selector::META_DEFAULT       => $this->content_vspacing_default(),
					'directional-prop'                   => Config::CSS_PROP_DIRECTIONAL_ONE_AXIS,
				],
			];

			$selectors = $context === 'page' ? '.' . $context : '.single-' . $context;

			$this->_subscribers[] = [
				'selectors' => $selectors . ' .neve-main',
				'rules'     => $rules,
			];
		}
	}

	/**
	 * Setup scroll to top styles.
	 *
	 * @return void
	 */
	private function setup_scroll_to_top() {
		if ( ! Scroll_To_Top::is_enabled() ) {
			return;
		}

		// Add CSS variables to root
		$rules                = $this->get_scroll_to_top_rules();
		$this->_subscribers[] = [
			Dynamic_Selector::KEY_SELECTOR => '.scroll-to-top',
			Dynamic_Selector::KEY_RULES    => $rules,
		];
	}

	/**
	 * Get scroll to top CSS variables rules.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_scroll_to_top_rules() {
		$rules = [
			'--color'        => [
				Dynamic_Selector::META_KEY     => 'neve_scroll_to_top_icon_color',
				Dynamic_Selector::META_DEFAULT => empty( Mods::get( 'neve_scroll_to_top_icon_color', 'var(--nv-text-dark-bg)' ) ) ? 'transparent' : 'var(--nv-text-dark-bg)',
			],
			'--padding'      => [
				Dynamic_Selector::META_KEY           => 'neve_scroll_to_top_padding',
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_SUFFIX        => 'responsive_unit',
				'directional-prop'                   => Config::CSS_PROP_PADDING,
				Dynamic_Selector::META_DEFAULT       => array(
					'desktop'      => array(
						'top'    => 8,
						'right'  => 10,
						'bottom' => 8,
						'left'   => 10,
					),
					'tablet'       => array(
						'top'    => 8,
						'right'  => 10,
						'bottom' => 8,
						'left'   => 10,
					),
					'mobile'       => array(
						'top'    => 8,
						'right'  => 10,
						'bottom' => 8,
						'left'   => 10,
					),
					'desktop-unit' => 'px',
					'tablet-unit'  => 'px',
					'mobile-unit'  => 'px',
				),
			],
			'--borderradius' => [
				Dynamic_Selector::META_KEY     => 'neve_scroll_to_top_border_radius',
				Dynamic_Selector::META_DEFAULT => 3,
				Dynamic_Selector::META_SUFFIX  => 'px',
			],
			'--bgcolor'      => [
				Dynamic_Selector::META_KEY     => 'neve_scroll_to_top_background_color',
				Dynamic_Selector::META_DEFAULT => empty( Mods::get( 'neve_scroll_to_top_background_color', 'var(--nv-primary-accent)' ) ) ? 'transparent' : 'var(--nv-primary-accent)',
			],
			'--hovercolor'   => [
				Dynamic_Selector::META_KEY     => 'neve_scroll_to_top_icon_hover_color',
				Dynamic_Selector::META_DEFAULT => empty( Mods::get( 'neve_scroll_to_top_icon_hover_color', 'var(--nv-text-dark-bg)' ) ) ? 'transparent' : 'var(--nv-text-dark-bg)',
			],
			'--hoverbgcolor' => [
				Dynamic_Selector::META_KEY     => 'neve_scroll_to_top_background_hover_color',
				Dynamic_Selector::META_DEFAULT => empty( Mods::get( 'neve_scroll_to_top_background_hover_color', 'var(--nv-primary-accent)' ) ) ? 'transparent' : 'var(--nv-primary-accent)',
			],
			'--size'         => [
				Dynamic_Selector::META_KEY           => 'neve_scroll_to_top_icon_size',
				Dynamic_Selector::META_DEFAULT       => '{ "mobile": "16", "tablet": "16", "desktop": "16" }',
				Dynamic_Selector::META_IS_RESPONSIVE => true,
				Dynamic_Selector::META_FILTER        => function ( $css_prop, $value, $meta, $device ) {
					$value = (int) $value;
					if ( $value > 0 ) {
						$unit_suffix = Css_Prop::get_suffix_responsive( $meta, $device );
						return sprintf( '%s:%s;', $css_prop, $value . $unit_suffix );
					}
					return '';
				},
			],
		];

		$type = Mods::get( 'neve_scroll_to_top_type', 'icon' );

		if ( $type === 'image' ) {
			$rules['--bgimage'] = [
				Dynamic_Selector::META_KEY    => 'neve_scroll_to_top_image',
				Dynamic_Selector::META_FILTER => function ( $css_prop, $value, $meta, $device ) {
					return sprintf( '--bgimage:url(%s);', wp_get_attachment_url( $value ) );
				},
			];
		}

		return $rules;
	}
}
