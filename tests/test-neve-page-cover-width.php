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
		remove_theme_mod( Config::MODS_CONTAINER_WIDTH );
		remove_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS );
		Mods::$no_cache = $this->previous_no_cache;
		parent::tear_down();
	}

	/**
	 * Get the widths printed for a block in a container, in mobile, tablet, desktop order.
	 *
	 * @param string $container Selector of the container.
	 * @param string $align     Alignment class.
	 *
	 * @return list<string>
	 */
	private function get_widths( string $container, string $align = 'alignfull' ): array {
		$css      = (string) ( new Frontend() )->generate();
		$selector = $container . ' .' . $align . ' > [class*="__inner-container"]';
		$widths   = [];
		preg_match_all( '/^([^{}\n]+)\{\s*max-width:([^;}]+?)[;\s]*\}/m', $css, $matches, PREG_SET_ORDER );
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
			'LifterLMS'        => [ '.container.lms-container', Config::MODS_OTHERS_CONTENT_WIDTH ],
			'blog and archive' => [ 'body .container.archive-container', Config::MODS_ARCHIVE_CONTENT_WIDTH ],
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
			$this->assertSame( [ '718px', '962px', '1140px' ], $this->get_widths( $container, $align ) );

			set_theme_mod( $mod_key, 60 );
			$this->assertSame( [ '718px', '962px', '672px' ], $this->get_widths( $container, $align ) );
		}
	}

	/**
	 * Containers without a content width setting.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function data_without_width_setting(): array {
		return [
			'single download'  => [ '#nv-single-download-container.container' ],
			'download archive' => [ '#nv-edd-download-archive-container.container' ],
			'footer row'       => [ '.footer--row:not(.layout-fullwidth)' ],
		];
	}

	/**
	 * Blocks use the container width when no content width setting applies.
	 *
	 * @dataProvider data_without_width_setting
	 *
	 * @param string $container Selector of the container.
	 */
	public function test_content_without_width_setting_uses_the_container( string $container ): void {
		$this->assertSame( [ 'calc(var(--container) - 30px)' ], $this->get_widths( $container ) );
	}

	/**
	 * Single downloads follow their narrower desktop column.
	 */
	public function test_single_download_follows_its_desktop_column(): void {
		$this->assertSame( [ 'calc(var(--container) * 0.7 - 30px)' ], $this->get_widths( '.neve-main > #nv-single-download-container.container' ) );
	}

	/**
	 * Archives in a full-width container follow the setting only when no sidebar narrows the column.
	 */
	public function test_archive_in_full_width_container(): void {
		set_theme_mod( Config::MODS_ARCHIVE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ 'calc(60% + 15px)' ], $this->get_widths( 'body:not(.nv-sidebar-left):not(.nv-sidebar-right) .container-fluid.archive-container' ) );
	}

	/**
	 * The shop follows its own content width.
	 */
	public function test_shop_follows_its_width_setting(): void {
		if ( ! class_exists( 'WooCommerce', false ) ) {
			require_once __DIR__ . '/stubs/woocommerce-cart.php';
		}
		set_theme_mod( Config::MODS_SHOP_ARCHIVE_CONTENT_WIDTH, 60 );

		$this->assertSame( [ '718px', '962px', '672px' ], $this->get_widths( '.archive.woocommerce .container.shop-container' ) );
		$this->assertSame( [ 'calc(60% + 15px)' ], $this->get_widths( '.archive.woocommerce:not(.nv-sidebar-left):not(.nv-sidebar-right) .container-fluid.shop-container' ) );
	}

	/**
	 * A non-numeric container width prints no limit for that device.
	 */
	public function test_non_numeric_container_width_prints_no_limit(): void {
		set_theme_mod( Config::MODS_CONTAINER_WIDTH, '{"mobile":748,"tablet":992,"desktop":"wide"}' );

		$this->assertSame( [ '718px', '962px' ], $this->get_widths( '.container.single-page-container' ) );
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
