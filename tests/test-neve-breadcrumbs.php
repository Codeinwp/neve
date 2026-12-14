<?php
/**
 * Yoast breadcrumb compatibility through the page title hooks.
 *
 * @package neve
 */

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class TestNeveBreadcrumbs extends WP_UnitTestCase {

	/**
	 * Register the dependency's rendering contract in an isolated process.
	 */
	public function set_up(): void {
		parent::set_up();

		function yoast_breadcrumb( $before = '', $after = '', $display = true ) {
			$output = $before . 'Yoast breadcrumb' . $after;
			if ( $display ) {
				echo wp_kses_post( $output );
			}
			return $output;
		}
	}

	/**
	 * Render the actual page header with the legacy options API.
	 *
	 * @dataProvider legacy_options
	 * @param array{breadcrumbs-enable?: bool|null}|false $options Stored options, or false when absent.
	 * @param bool                                       $enabled Expected breadcrumb visibility.
	 */
	public function test_legacy_yoast_page_header( $options, bool $enabled ): void {
		class_alias( TestNeveLegacyYoastOptions::class, 'WPSEO_Options' );
		if ( false !== $options ) {
			update_option( 'wpseo_internallinks', $options );
		}

		$output = $this->render_page_header();

		$this->assertStringContainsString( '<h1>Breadcrumb fixture</h1>', $output );
		$this->assertSame( $enabled, false !== strpos( $output, 'Yoast breadcrumb' ) );
	}

	/**
	 * Modern Yoast keeps using its getter rather than the legacy option.
	 *
	 * @dataProvider enabled_values
	 * @param bool $enabled Modern setting value.
	 */
	public function test_modern_yoast_page_header( bool $enabled ): void {
		class_alias( TestNeveModernYoastOptions::class, 'WPSEO_Options' );
		TestNeveModernYoastOptions::$enabled = $enabled;
		update_option( 'wpseo_internallinks', array( 'breadcrumbs-enable' => ! $enabled ) );

		$output = $this->render_page_header();

		$this->assertStringContainsString( '<h1>Breadcrumb fixture</h1>', $output );
		$this->assertSame( $enabled, false !== strpos( $output, 'Yoast breadcrumb' ) );
	}

	/**
	 * The checked renderer still honors the modern setting.
	 *
	 * @dataProvider enabled_values
	 * @param bool $enabled Modern setting value.
	 */
	public function test_checked_renderer_honors_modern_setting( bool $enabled ): void {
		class_alias( TestNeveModernYoastOptions::class, 'WPSEO_Options' );
		TestNeveModernYoastOptions::$enabled = $enabled;

		$this->assert_checked_breadcrumbs( $enabled );
	}

	/**
	 * Disabled legacy settings must allow the WooCommerce fallback.
	 *
	 * @dataProvider disabled_legacy_options
	 * @param array{breadcrumbs-enable?: bool|null}|false $options Stored legacy options.
	 * @param bool                                       $enabled Expected breadcrumb visibility.
	 */
	public function test_checked_renderer_honors_disabled_legacy_setting( $options, bool $enabled ): void {
		class_alias( TestNeveLegacyYoastOptions::class, 'WPSEO_Options' );
		if ( false !== $options ) {
			update_option( 'wpseo_internallinks', $options );
		}

		$this->assert_checked_breadcrumbs( $enabled );
	}

	/**
	 * WordPress option overrides also reach the legacy fallback.
	 */
	public function test_legacy_option_filter_controls_breadcrumbs(): void {
		class_alias( TestNeveLegacyYoastOptions::class, 'WPSEO_Options' );
		update_option( 'wpseo_internallinks', array( 'breadcrumbs-enable' => false ) );
		add_filter( 'pre_option_wpseo_internallinks', static function () {
			return array( 'breadcrumbs-enable' => true );
		} );

		$this->assertStringContainsString( 'Yoast breadcrumb', $this->render_page_header() );
	}

	/**
	 * The theme visibility filter still suppresses enabled breadcrumbs.
	 */
	public function test_visibility_filter_suppresses_legacy_breadcrumbs(): void {
		class_alias( TestNeveLegacyYoastOptions::class, 'WPSEO_Options' );
		update_option( 'wpseo_internallinks', array( 'breadcrumbs-enable' => true ) );
		$this->assertStringContainsString( 'Yoast breadcrumb', $this->render_page_header() );
		add_filter( 'neve_show_breadcrumbs', '__return_false' );

		$this->assertStringNotContainsString( 'Yoast breadcrumb', $this->render_page_header() );
	}

	/**
	 * Post title hooks use the same legacy setting check.
	 */
	public function test_post_title_renders_legacy_breadcrumbs(): void {
		class_alias( TestNeveLegacyYoastOptions::class, 'WPSEO_Options' );
		update_option( 'wpseo_internallinks', array( 'breadcrumbs-enable' => true ) );
		$id = self::factory()->post->create();
		$this->go_to( get_permalink( $id ) );

		ob_start();
		try {
			do_action( 'neve_before_post_title' );
			$output = ob_get_contents();
		} finally {
			ob_end_clean();
		}

		$this->assertStringContainsString( 'Yoast breadcrumb', $output );
	}

	/**
	 * @return array<string, array{0: array{breadcrumbs-enable?: bool|null}|false, 1: bool}>
	 */
	public static function legacy_options(): array {
		return array(
			'enabled'        => array( array( 'breadcrumbs-enable' => true ), true ),
			'disabled'       => array( array( 'breadcrumbs-enable' => false ), false ),
			'missing key'    => array( array(), false ),
			'null flag'      => array( array( 'breadcrumbs-enable' => null ), false ),
			'missing option' => array( false, false ),
		);
	}

	/**
	 * @return array<string, array{0: bool}>
	 */
	public static function enabled_values(): array {
		return array( 'enabled' => array( true ), 'disabled' => array( false ) );
	}

	/**
	 * @return array<string, array{0: array{breadcrumbs-enable?: bool|null}|false, 1: bool}>
	 */
	public static function disabled_legacy_options(): array {
		return array_filter( self::legacy_options(), static function ( array $case ): bool {
			return false === $case[1];
		} );
	}

	/**
	 * @param bool $enabled Expected renderer result and output visibility.
	 */
	private function assert_checked_breadcrumbs( bool $enabled ): void {
		ob_start();
		try {
			$result = \Neve\Views\Breadcrumbs::maybe_render_seo_breadcrumbs( 'small', true );
			$output = ob_get_contents();
		} finally {
			ob_end_clean();
		}

		$this->assertSame( $enabled, $result );
		$this->assertSame( $enabled, false !== strpos( $output, 'Yoast breadcrumb' ) );
	}

	/**
	 * Render a visible title through the registered page-header action.
	 *
	 * @return string
	 */
	private function render_page_header(): string {
		$id = self::factory()->post->create(
			array( 'post_type' => 'page', 'post_title' => 'Breadcrumb fixture' )
		);
		update_post_meta( $id, 'neve_meta_disable_title', 'off' );
		set_theme_mod( 'neve_page_header_layout', 'normal' );
		$this->go_to( get_permalink( $id ) );

		ob_start();
		try {
			do_action( 'neve_page_header', 'single-page' );
			return ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}
}

/**
 * Legacy Yoast exposes its options class without the modern getter.
 */
class TestNeveLegacyYoastOptions {}

/**
 * Modern Yoast's getter can disagree with obsolete stored options.
 */
class TestNeveModernYoastOptions {
	public static $enabled = false;

	public static function get( $key, $default = false ) {
		return 'breadcrumbs-enable' === $key ? self::$enabled : $default;
	}
}
