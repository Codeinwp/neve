<?php
/**
 * Tests for the content width of full-width and wide blocks.
 *
 * @package neve
 */

use Neve\Core\Settings\Config;
use Neve\Core\Settings\Mods;
use Neve\Core\Styles\Frontend;

/**
 * Class TestNevePageCoverWidth
 */
class TestNevePageCoverWidth extends WP_UnitTestCase {

	/**
	 * Previous state of the theme mods cache flag.
	 *
	 * @var bool
	 */
	private bool $previous_no_cache;

	/**
	 * Read theme mods without the static cache.
	 */
	public function set_up(): void {
		parent::set_up();
		$this->previous_no_cache = Mods::$no_cache;
		Mods::$no_cache          = true;
	}

	/**
	 * Restore the theme mods and the cache flag.
	 */
	public function tear_down(): void {
		remove_theme_mod( Config::MODS_OTHERS_CONTENT_WIDTH );
		remove_theme_mod( Config::MODS_ARCHIVE_CONTENT_WIDTH );
		remove_theme_mod( Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH );
		remove_theme_mod( Config::MODS_SITEWIDE_CONTENT_WIDTH );
		remove_theme_mod( Config::MODS_SINGLE_CONTENT_WIDTH );
		remove_theme_mod( Config::MODS_CONTAINER_WIDTH );
		remove_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS );
		remove_theme_mod( 'neve_post_excerpt_length' );
		Mods::$no_cache = $this->previous_no_cache;
		parent::tear_down();
	}

	/**
	 * Get the expected width of content in a contained layout.
	 *
	 * @param int $percent Content width, in percent.
	 *
	 * @return string
	 */
	private static function contained( int $percent ): string {
		return 'calc(min(var(--container), var(--nv-viewport, 100vw)) * ' . $percent . ' / 100 - 30px)';
	}

	/**
	 * Get the expected width of content in a full-width layout.
	 *
	 * @param int $percent Content width, in percent.
	 *
	 * @return string
	 */
	private static function fluid( int $percent ): string {
		return 'calc((var(--nv-viewport, 100vw) + 30px) * ' . $percent . ' / 100 - 30px)';
	}

	/**
	 * Get the widths printed for a block in a container, base rule first, then desktop.
	 *
	 * @param string $container Selector of the container.
	 * @param string $align     Alignment class.
	 *
	 * @return list<string>
	 */
	private function get_widths( string $container, string $align = 'alignfull' ): array {
		$css      = (string) ( new Frontend() )->generate();
		$selector = ltrim( $container . ' .' . $align ) . ' > [class*="__inner-container"]';
		$widths   = [];
		preg_match_all( '/^([^{}\n]+)\{\s*max-width:([^;}]+?)[;\s]*(?:margin:auto;?\s*)?\}/m', $css, $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			if ( in_array( $selector, array_map( 'trim', explode( ', ', $match[1] ) ), true ) ) {
				$widths[] = $match[2];
			}
		}

		return $widths;
	}

	/**
	 * Containers limited by a content width setting.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function data_contained(): array {
		return [
			'page'             => [ '.container.single-page-container', Config::MODS_OTHERS_CONTENT_WIDTH ],
			'courses'          => [ 'body.post-type-archive-course .neve-main > .container.lms-container', Config::MODS_OTHERS_CONTENT_WIDTH ],
			'memberships'      => [ 'body.post-type-archive-llms_membership .neve-main > .container.lms-container', Config::MODS_OTHERS_CONTENT_WIDTH ],
			'blog and archive' => [ 'body .container.archive-container .nv-index-posts', Config::MODS_ARCHIVE_CONTENT_WIDTH ],
		];
	}

	/**
	 * Blocks follow the content width of their container.
	 *
	 * @dataProvider data_contained
	 *
	 * @param string $container Selector of the container.
	 * @param string $mod_key   Content width theme mod key.
	 */
	public function test_contained_content_follows_its_width_setting( string $container, string $mod_key ): void {
		foreach ( [ 'alignfull', 'alignwide' ] as $align ) {
			remove_theme_mod( $mod_key );
			$this->assertSame( [ self::contained( 100 ), self::contained( 100 ) ], $this->get_widths( $container, $align ) );

			set_theme_mod( $mod_key, 60 );
			$this->assertSame( [ self::contained( 100 ), self::contained( 60 ) ], $this->get_widths( $container, $align ) );
		}
	}

	/**
	 * Every container limits its blocks, whatever the content width settings are.
	 */
	public function test_every_container_limits_its_blocks(): void {
		set_theme_mod( Config::MODS_OTHERS_CONTENT_WIDTH, 60 );
		set_theme_mod( Config::MODS_ARCHIVE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ self::contained( 100 ) ], $this->get_widths( '.container' ) );
		$this->assertSame( [ 'none' ], $this->get_widths( '.layout-fullwidth .container' ) );
	}

	/**
	 * Settings of a post list whose cards show the full content.
	 *
	 * @return array<string, array{0: bool, 1: string}>
	 */
	public function data_card_lists(): array {
		return [
			'blog and search grid'                      => [ true, 'post' ],
			'blog and search grid, Advanced Layout off' => [ false, 'post' ],
			'download grid'                             => [ true, 'download' ],
		];
	}

	/**
	 * Blocks in a post card are limited by the card, not by the list column.
	 *
	 * @dataProvider data_card_lists
	 *
	 * @param bool   $advanced_layout Whether Advanced Layout is on.
	 * @param string $post_type       Post type of the cards.
	 */
	public function test_card_limits_its_blocks( bool $advanced_layout, string $post_type ): void {
		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, $advanced_layout );
		set_theme_mod( Config::MODS_ARCHIVE_CONTENT_WIDTH, 60 );
		set_theme_mod( 'neve_post_excerpt_length', 300 );
		$GLOBALS['post'] = self::factory()->post->create_and_get(
			[
				'post_type'    => $post_type,
				'post_content' => '<div class="alignfull">Card content</div>',
			]
		);
		setup_postdata( $GLOBALS['post'] );

		ob_start();
		get_template_part( 'download' === $post_type ? 'template-parts/content-download-archive' : 'template-parts/content' );
		$card = (string) ob_get_clean();
		wp_reset_postdata();

		$this->assertMatchesRegularExpression( '/<div class="excerpt-wrap[^>]*>\s*<div class="alignfull">/', $card );
		$this->assertSame( [ 'min(100%, 100cqw) !important' ], $this->get_widths( '.excerpt-wrap' ) );
		$this->assertSame( [ 'min(100%, 100cqw) !important' ], $this->get_widths( '.excerpt-wrap', 'alignwide' ) );
		$this->assertMatchesRegularExpression( '/^\s*\.excerpt-wrap:has\(\.alignfull, \.alignwide\)\s*\{\s*container-type:inline-size/m', (string) ( new Frontend() )->generate() );
	}

	/**
	 * Containers whose desktop column is narrowed by the stylesheet.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function data_stylesheet_columns(): array {
		return [
			'LifterLMS taxonomy' => [ '.neve-main > .container.lms-container' ],
			'single download'    => [ '.neve-main > #nv-single-download-container.container' ],
		];
	}

	/**
	 * Blocks follow the desktop column set by the stylesheet.
	 *
	 * @dataProvider data_stylesheet_columns
	 *
	 * @param string $container Selector of the container.
	 */
	public function test_content_follows_the_stylesheet_column( string $container ): void {
		$this->assertSame( [ self::contained( 70 ) ], $this->get_widths( $container ) );
	}

	/**
	 * Archives in a full-width container follow the width of their column.
	 */
	public function test_archive_in_full_width_container(): void {
		set_theme_mod( Config::MODS_ARCHIVE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ self::fluid( 100 ), self::fluid( 60 ) ], $this->get_widths( 'body .container-fluid.archive-container .nv-index-posts' ) );
	}

	/**
	 * The shop follows its own content width.
	 */
	public function test_shop_follows_its_width_setting(): void {
		if ( ! class_exists( 'WooCommerce', false ) ) {
			require_once __DIR__ . '/stubs/woocommerce-cart.php';
		}
		set_theme_mod( Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ self::contained( 100 ), self::contained( 60 ) ], $this->get_widths( '.archive.woocommerce .container.shop-container' ) );
		$this->assertSame( [ self::fluid( 100 ), self::fluid( 60 ) ], $this->get_widths( '.archive.woocommerce .container-fluid.shop-container' ) );
	}

	/**
	 * Wide blocks on contained products keep the contained limit.
	 */
	public function test_wide_content_on_contained_product(): void {
		if ( ! class_exists( 'WooCommerce', false ) ) {
			require_once __DIR__ . '/stubs/woocommerce-cart.php';
		}

		$this->assertSame( [ self::contained( 100 ), self::contained( 100 ) ], $this->get_widths( '.single-product .container.shop-container', 'alignwide' ) );
		$this->assertSame( [ self::fluid( 100 ), self::fluid( 100 ) ], $this->get_widths( '.single-product .container-fluid.shop-container', 'alignwide' ) );
	}

	/**
	 * Posts in a full-width container follow the width of their column.
	 */
	public function test_post_in_full_width_container(): void {
		set_theme_mod( Config::MODS_SINGLE_CONTENT_WIDTH, 60 );
		$this->go_to( (string) get_permalink( self::factory()->post->create() ) );

		$this->assertSame( [ self::fluid( 100 ), self::fluid( 60 ) ], $this->get_widths( '.container-fluid.single-post-container' ) );
	}

	/**
	 * A non-numeric container width does not break the limit.
	 */
	public function test_non_numeric_container_width_does_not_break_the_limit(): void {
		set_theme_mod( Config::MODS_CONTAINER_WIDTH, '{"mobile":748,"tablet":992,"desktop":"wide"}' );

		$this->assertSame( [ self::contained( 100 ), self::contained( 100 ) ], $this->get_widths( '.container.single-page-container' ) );
	}

	/**
	 * The sitewide limit follows the container width.
	 */
	public function test_sitewide_limit_uses_the_container_variable(): void {
		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, false );
		set_theme_mod( Config::MODS_SITEWIDE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ self::contained( 100 ), self::contained( 60 ) ], $this->get_widths( '' ) );
		$this->assertSame( [ self::contained( 100 ), self::contained( 60 ) ], $this->get_widths( '.neve-main .container .col' ) );
		$this->assertSame( [ self::fluid( 100 ), self::fluid( 60 ) ], $this->get_widths( '.neve-main .container-fluid .col' ) );
	}

	/**
	 * With Advanced Layout off, blocks outside a content column use the full container.
	 */
	public function test_sitewide_width_only_limits_content_columns(): void {
		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, false );
		set_theme_mod( Config::MODS_SITEWIDE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ self::contained( 100 ) ], $this->get_widths( '.container' ) );
		$this->assertSame( [ 'none' ], $this->get_widths( '.layout-fullwidth .container' ) );
		$this->assertSame( [ self::fluid( 100 ) ], $this->get_widths( '.container-fluid' ) );
	}

	/**
	 * Without a stored sitewide width, only contained columns are narrower than their container.
	 */
	public function test_default_sitewide_width_follows_the_column(): void {
		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, false );

		$this->assertSame( [ self::contained( 100 ), self::contained( 70 ) ], $this->get_widths( '.neve-main .container .col' ) );
		$this->assertSame( [ self::fluid( 100 ), self::fluid( 100 ) ], $this->get_widths( '.neve-main .container-fluid .col' ) );
	}

	/**
	 * The page rule is printed only with Advanced Layout on.
	 */
	public function test_page_rule_depends_on_advanced_layout(): void {
		$this->assertNotEmpty( $this->get_widths( '.container.single-page-container' ) );

		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, false );
		$this->assertStringNotContainsString( '.single-page-container', (string) ( new Frontend() )->generate() );
	}
}
