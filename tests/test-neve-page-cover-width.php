<?php
/**
 * Tests for the content width of aligned Cover blocks on pages.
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

	const CONTAINED = '.single-page-container .alignfull > .wp-block-cover__inner-container, .single-page-container .alignwide > .wp-block-cover__inner-container';
	const FLUID     = '.container-fluid.single-page-container .alignfull > .wp-block-cover__inner-container, .container-fluid.single-page-container .alignwide > .wp-block-cover__inner-container';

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
		remove_theme_mod( Config::MODS_CONTAINER_WIDTH );
		remove_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS );
		Mods::$no_cache = $this->previous_no_cache;
		parent::tear_down();
	}

	/**
	 * Get the declarations printed for a selector, in mobile, tablet, desktop order.
	 *
	 * @param string $selector CSS selector.
	 *
	 * @return list<string>
	 */
	private function get_declarations( string $selector ): array {
		$css = (string) ( new Frontend() )->generate();
		preg_match_all( '/^' . preg_quote( $selector, '/' ) . '\{([^}]*)\}/m', $css, $matches );

		return array_map(
			static function ( string $declarations ): string {
				return trim( $declarations, " \n;" );
			},
			$matches[1]
		);
	}

	/**
	 * Covers use the container width minus its padding on every device.
	 */
	public function test_cover_content_uses_container_width(): void {
		$this->assertSame(
			[ 'max-width:718px', 'max-width:962px', 'max-width:1140px' ],
			$this->get_declarations( self::CONTAINED )
		);
	}

	/**
	 * Covers follow the content width set for pages.
	 */
	public function test_cover_content_follows_pages_content_width(): void {
		set_theme_mod( Config::MODS_OTHERS_CONTENT_WIDTH, 70 );

		$this->assertSame(
			[ 'max-width:718px', 'max-width:962px', 'max-width:789px' ],
			$this->get_declarations( self::CONTAINED )
		);
	}

	/**
	 * Pages with a full-width container are not limited to the contained width.
	 */
	public function test_cover_content_in_full_width_container(): void {
		$this->assertSame( [ 'max-width:calc(100% + 15px)' ], $this->get_declarations( self::FLUID ) );
	}

	/**
	 * A non-numeric container width prints no limit for that device.
	 */
	public function test_non_numeric_container_width_prints_no_limit(): void {
		set_theme_mod( Config::MODS_CONTAINER_WIDTH, '{"mobile":748,"tablet":992,"desktop":"wide"}' );

		$this->assertSame(
			[ 'max-width:718px', 'max-width:962px' ],
			$this->get_declarations( self::CONTAINED )
		);
	}

	/**
	 * The page rule is not printed when the sitewide layout rules apply.
	 */
	public function test_no_page_rule_without_advanced_layout(): void {
		set_theme_mod( Config::MODS_ADVANCED_LAYOUT_OPTIONS, false );

		$this->assertStringNotContainsString( '.single-page-container', (string) ( new Frontend() )->generate() );
	}
}
