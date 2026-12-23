<?php
/**
 * Tests for hiding decorative SVG icons from assistive technology.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Main;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveDecorativeSvg
 */
class TestNeveDecorativeSvg extends WP_UnitTestCase {

	/**
	 * Opening tag of a hidden icon.
	 */
	const HIDDEN_SVG = '<svg aria-hidden="true" focusable="false"';

	/**
	 * Icon entered by the site owner.
	 */
	const CUSTOM_SVG = '<svg viewBox="0 0 10 10"><path d="M0 0h10v10H0z"></path></svg>';

	/**
	 * Render state to restore.
	 *
	 * @var array{builder: string|null, component: string|null, no_cache: bool}
	 */
	private $previous_state;

	/**
	 * Store the render state.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->previous_state = [
			'builder'   => Abstract_Builder::$current_builder,
			'component' => Abstract_Builder::$current_component,
			'no_cache'  => Mods::$no_cache,
		];
		Mods::$no_cache       = true;
	}

	/**
	 * Restore the render state.
	 */
	public function tear_down(): void {
		Abstract_Builder::$current_builder   = $this->previous_state['builder'];
		Abstract_Builder::$current_component = $this->previous_state['component'];
		Mods::$no_cache                      = $this->previous_state['no_cache'];

		parent::tear_down();
	}

	/**
	 * Render a header component template.
	 *
	 * @param string $component_id Component ID.
	 * @param string $template     Template name.
	 *
	 * @return string
	 */
	private function render_component( string $component_id, string $template ): string {
		Abstract_Builder::$current_builder   = 'header';
		Abstract_Builder::$current_component = $component_id;

		ob_start();
		Main::get_instance()->load( $template );

		return (string) ob_get_clean();
	}

	/**
	 * Icon markup and the expected result.
	 *
	 * @return array<string, array{string, string}>
	 */
	public function icon_markup(): array {
		return [
			'plain icon'                    => [ '<svg width="15"><path/></svg>', self::HIDDEN_SVG . ' width="15"><path/></svg>' ],
			'tag without attributes'        => [ '<svg><path/></svg>', self::HIDDEN_SVG . '><path/></svg>' ],
			'attributes on a new line'      => [ "<svg\nwidth=\"15\"></svg>", self::HIDDEN_SVG . "\nwidth=\"15\"></svg>" ],
			'explicitly exposed icon'       => [ '<svg aria-hidden="false"></svg>', '<svg focusable="false" aria-hidden="false"></svg>' ],
			'explicitly focusable icon'     => [ '<svg focusable="true"></svg>', '<svg aria-hidden="true" focusable="true"></svg>' ],
			'hidden child element'          => [ '<svg><g aria-hidden="true"/></svg>', self::HIDDEN_SVG . '><g aria-hidden="true"/></svg>' ],
			'attribute name inside a class' => [ '<svg class="a focusable b"></svg>', self::HIDDEN_SVG . ' class="a focusable b"></svg>' ],
			'already hidden icon'           => [ self::HIDDEN_SVG . '></svg>', self::HIDDEN_SVG . '></svg>' ],
			'markup without an SVG'         => [ '<img src="icon.png" alt="Icon">', '<img src="icon.png" alt="Icon">' ],
			'empty markup'                  => [ '', '' ],
		];
	}

	/**
	 * Missing attributes are added and existing ones are kept.
	 *
	 * @dataProvider icon_markup
	 *
	 * @param string $svg      Icon markup.
	 * @param string $expected Expected markup.
	 */
	public function test_decorative_svg_adds_only_missing_attributes( string $svg, string $expected ): void {
		$this->assertSame( $expected, neve_decorative_svg( $svg ) );
	}

	/**
	 * Sanitizing keeps the focusable attribute but does not hide the SVG by itself.
	 */
	public function test_svg_sanitization_keeps_focusable_without_hiding(): void {
		$this->assertSame( '<svg focusable="false"></svg>', neve_kses_svg( '<svg focusable="false"></svg>' ) );
	}

	/**
	 * The default and custom cart icons are hidden.
	 */
	public function test_cart_icons_are_hidden(): void {
		$this->assertStringContainsString( self::HIDDEN_SVG, (string) neve_cart_icon() );
		$this->assertStringContainsString( self::HIDDEN_SVG, (string) neve_cart_icon( false, 15, 'custom', self::CUSTOM_SVG ) );
	}

	/**
	 * The search icon is hidden and its button keeps the accessible name.
	 */
	public function test_search_icon_is_hidden(): void {
		$output = (string) neve_search_icon( true );

		$this->assertStringContainsString( self::HIDDEN_SVG, $output );
		$this->assertStringContainsString( 'aria-label="Search"', $output );
	}

	/**
	 * The custom menu icon is hidden and the toggle keeps its accessible name.
	 */
	public function test_custom_menu_icon_is_hidden(): void {
		set_theme_mod( 'nav-icon_menu_icon', 'svg' );
		set_theme_mod( 'nav-icon_svg_menu_icon', self::CUSTOM_SVG );

		$output = $this->render_component( 'nav-icon', 'components/component-menu-icon' );

		$this->assertStringContainsString( self::HIDDEN_SVG, $output );
		$this->assertStringContainsString( 'aria-label="Navigation Menu"', $output );
	}

	/**
	 * The custom palette switch icon is hidden and the button keeps its accessible name.
	 */
	public function test_custom_palette_switch_icon_is_hidden(): void {
		set_theme_mod( 'header_palette_switch_toggle_icon', 'custom' );
		set_theme_mod( 'header_palette_switch_toggle_icon_custom', self::CUSTOM_SVG );

		$output = $this->render_component( 'header_palette_switch', 'components/component-palette-switch' );

		$this->assertStringContainsString( self::HIDDEN_SVG, $output );
		$this->assertStringContainsString( '<path d="M0 0h10v10H0z"', $output );
		$this->assertStringContainsString( 'aria-label="Palette Switch"', $output );
	}

	/**
	 * The external link icon is hidden and the link keeps its text.
	 */
	public function test_external_link_icon_is_hidden(): void {
		$output = neve_external_link( 'https://example.com', 'Docs' );

		$this->assertMatchesRegularExpression( '/Docs <svg [^>]*aria-hidden="true" focusable="false"/', $output );
		$this->assertStringNotContainsString( 'role="img"', $output );
	}

	/**
	 * The documentation link icon of both builder panels is hidden.
	 */
	public function test_builder_documentation_link_icons_are_hidden(): void {
		foreach ( [ 'header', 'footer' ] as $builder ) {
			$description = Main::get_instance()->get_builder( $builder )->get_property( 'description' );

			$this->assertMatchesRegularExpression( '/<svg [^>]*aria-hidden="true" focusable="false"/', $description, $builder );
			$this->assertStringNotContainsString( 'role="img"', $description, $builder );
		}
	}

	/**
	 * The store link icon in the dashboard license card is hidden.
	 */
	public function test_dashboard_store_link_icon_is_hidden(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';

		$dashboard = new \Neve\Admin\Dashboard\Main();
		$dashboard->setup_config();
		$method = new ReflectionMethod( $dashboard, 'get_localization' );
		$method->setAccessible( true );
		$data = $method->invoke( $dashboard );

		$this->assertStringContainsString( self::HIDDEN_SVG, $data['strings']['licenseCardDescription'] );
	}

	/**
	 * Every icon in the starter content is hidden.
	 */
	public function test_starter_content_icons_are_hidden(): void {
		$posts = ( new \Neve\Compatibility\Starter_Content() )->get()['posts'];
		$html  = implode( '', array_column( $posts, 'post_content' ) );

		$this->assertGreaterThan( 0, substr_count( $html, '<svg' ) );
		$this->assertSame( substr_count( $html, '<svg' ), substr_count( $html, self::HIDDEN_SVG ) );
	}
}
