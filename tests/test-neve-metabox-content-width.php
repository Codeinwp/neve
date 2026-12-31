<?php
/**
 * Tests for the per-post content width meta.
 *
 * @package neve
 */

use Neve\Core\Settings\Mods;
use Neve\Views\Pluggable\Metabox_Settings;

/**
 * Class TestNeveMetaboxContentWidth
 */
class TestNeveMetaboxContentWidth extends WP_UnitTestCase {

	/**
	 * Page carrying the content width meta.
	 *
	 * @var int
	 */
	private $page_id;

	/**
	 * Global post in place before the test replaced it.
	 *
	 * @var WP_Post|null
	 */
	private $previous_post;

	/**
	 * Global post type in place before the test replaced it.
	 *
	 * @var string|null
	 */
	private $previous_post_type;

	/**
	 * Previous state of the theme mods cache flag.
	 *
	 * @var bool
	 */
	private bool $previous_no_cache;

	/**
	 * Setup.
	 */
	public function setUp(): void {
		global $post, $post_type;

		parent::setUp();

		$this->previous_post      = $post;
		$this->previous_post_type = $post_type;
		$this->previous_no_cache  = Mods::$no_cache;
		Mods::$no_cache           = true;

		// The test case unregisters every meta key on teardown.
		$manager = new \Neve\Admin\Metabox\Manager();
		$manager->neve_register_meta();

		$this->page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$post      = get_post( $this->page_id );
		$post_type = 'page';

		wp_register_style( 'neve-gutenberg-style', false, array(), '1' );
		wp_register_style( 'neve-style', false, array(), '1' );
	}

	/**
	 * Teardown.
	 */
	public function tearDown(): void {
		global $post, $post_type;

		$post      = $this->previous_post;
		$post_type = $this->previous_post_type;

		remove_theme_mod( 'neve_other_pages_content_width' );
		remove_theme_mod( 'neve_sitewide_content_width' );
		remove_theme_mod( 'neve_advanced_layout_options' );
		Mods::$no_cache = $this->previous_no_cache;

		wp_deregister_style( 'neve-gutenberg-style' );
		wp_deregister_style( 'neve-style' );

		parent::tearDown();
	}

	/**
	 * Store a meta value the way it sits in the database, without the registered sanitizer.
	 *
	 * @param string $key the meta key.
	 * @param string $value the raw meta value.
	 */
	private function store_raw_meta( string $key, string $value ): void {
		global $wpdb;

		$wpdb->insert(
			$wpdb->postmeta,
			array(
				'post_id'    => $this->page_id,
				'meta_key'   => $key,
				'meta_value' => $value,
			)
		);
		wp_cache_delete( $this->page_id, 'post_meta' );
	}

	/**
	 * Render the editor width styles for the test page.
	 *
	 * @param string $container the container layout of the page.
	 * @param string $width the stored content width.
	 *
	 * @return string
	 */
	private function render_editor_styles( string $container, string $width ): string {
		update_post_meta( $this->page_id, Metabox_Settings::CONTAINER, $container );
		update_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, 'on' );
		$this->store_raw_meta( Metabox_Settings::CONTENT_WIDTH, $width );

		return $this->get_editor_styles();
	}

	/**
	 * Print the editor width styles and return them.
	 *
	 * @return string
	 */
	private function get_editor_styles(): string {
		( new Metabox_Settings() )->editor_content_width();

		return implode( '', (array) wp_styles()->get_data( 'neve-gutenberg-style', 'after' ) );
	}

	/**
	 * Metadata written outside the editor, as an import does, is stored as a number.
	 */
	public function test_imported_width_is_stored_as_integer(): void {
		add_post_meta( $this->page_id, Metabox_Settings::CONTENT_WIDTH, 'abc' );
		add_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, 'on' );

		$this->assertSame( '0', get_post_meta( $this->page_id, Metabox_Settings::CONTENT_WIDTH, true ) );
		$this->assertSame( 'on', get_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, true ) );
	}

	/**
	 * A non-numeric stored width falls back to the default width in a contained layout.
	 */
	public function test_non_numeric_width_does_not_break_contained_editor(): void {
		$styles = $this->render_editor_styles( 'contained', 'abc' );

		$this->assertMatchesRegularExpression( '/max-width: [1-9]\d*px;/', $styles );
	}

	/**
	 * A stored width carrying CSS only contributes its number in a full-width layout.
	 */
	public function test_css_in_width_is_not_printed_in_full_width_editor(): void {
		$styles = $this->render_editor_styles( 'full-width', '60;} body { display: none' );

		$this->assertStringContainsString( 'max-width: 60%;', $styles );
		$this->assertStringNotContainsString( 'display: none', $styles );
	}

	/**
	 * Content width settings and the editor width they give to normal blocks.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public function data_editor_widths(): array {
		return array(
			'contained'  => array( 'contained', '100', '1170px' ),
			'full width' => array( 'full-width', '60', '60%' ),
		);
	}

	/**
	 * Wide blocks are never narrower than normal blocks in the editor.
	 *
	 * @dataProvider data_editor_widths
	 *
	 * @param string $container the container layout of the page.
	 * @param string $width the stored content width.
	 * @param string $expected the width of normal blocks.
	 */
	public function test_wide_editor_blocks_are_not_narrower_than_normal_ones( string $container, string $width, string $expected ): void {
		$styles = $this->render_editor_styles( $container, $width );

		$this->assertStringContainsString( "max-width: max(70vw, $expected);", $styles );
	}

	/**
	 * Editor widths when neither the post nor the Customizer sets a content width.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public function data_default_editor_widths(): array {
		return array(
			'contained page'  => array( 'page', 'contained', '1170px' ),
			'contained post'  => array( 'post', 'contained', '819px' ),
			'full-width page' => array( 'page', 'full-width', '100%' ),
			'full-width post' => array( 'post', 'full-width', '70%' ),
		);
	}

	/**
	 * The editor uses the front-end default width of the post type.
	 *
	 * @dataProvider data_default_editor_widths
	 *
	 * @param string $type the post type.
	 * @param string $container the container layout of the post.
	 * @param string $expected the width of normal blocks.
	 */
	public function test_editor_uses_the_front_end_default_width( string $type, string $container, string $expected ): void {
		global $post, $post_type;

		$post      = self::factory()->post->create_and_get( array( 'post_type' => $type ) );
		$post_type = $type;
		update_post_meta( $post->ID, Metabox_Settings::CONTAINER, $container );

		$this->assertStringContainsString( "max-width: $expected;", $this->get_editor_styles() );
	}

	/**
	 * Editor widths of pages in a full-width container.
	 *
	 * @return array<string, array{0: array<string, bool|int>, 1: string}>
	 */
	public function data_full_width_page(): array {
		return array(
			'pages width'       => array( array( 'neve_other_pages_content_width' => 70 ), '100%' ),
			'sitewide width'    => array(
				array(
					'neve_advanced_layout_options' => false,
					'neve_sitewide_content_width'  => 60,
				),
				'60%',
			),
			'no sitewide width' => array( array( 'neve_advanced_layout_options' => false ), '100%' ),
		);
	}

	/**
	 * The editor only narrows a full-width page when the front end does.
	 *
	 * @dataProvider data_full_width_page
	 *
	 * @param array<string, bool|int> $theme_mods the theme mods to set.
	 * @param string                  $expected   the width of normal blocks.
	 */
	public function test_full_width_page_matches_the_front_end( array $theme_mods, string $expected ): void {
		foreach ( $theme_mods as $theme_mod => $value ) {
			set_theme_mod( $theme_mod, $value );
		}
		update_post_meta( $this->page_id, Metabox_Settings::CONTAINER, 'full-width' );

		$this->assertStringContainsString( "max-width: $expected;", $this->get_editor_styles() );
	}

	/**
	 * Values WordPress stores in the post type global when no post is edited.
	 *
	 * @return array<string, array{0: WP_Post_Type|null}>
	 */
	public function data_post_type_globals(): array {
		return array(
			'post type object' => array( get_post_type_object( 'post' ) ),
			'null'             => array( null ),
		);
	}

	/**
	 * The editor styles load when no post is edited, as on the patterns screen.
	 *
	 * @dataProvider data_post_type_globals
	 *
	 * @param WP_Post_Type|null $value the post type global.
	 */
	public function test_editor_styles_load_without_a_post( ?WP_Post_Type $value ): void {
		global $post, $post_type;
		$post      = null;
		$post_type = $value;

		$this->assertStringContainsString( 'max-width: 819px;', $this->get_editor_styles() );
	}

	/**
	 * The width rules target the container that the template renders, not the default one.
	 */
	public function test_width_targets_the_container_of_the_template(): void {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $this->page_id );
		update_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, 'on' );
		update_post_meta( $this->page_id, Metabox_Settings::CONTENT_WIDTH, 60 );
		set_theme_mod( 'neve_blog_archive_container_style', 'full-width' );
		$this->go_to( get_permalink( $this->page_id ) );
		$this->assertTrue( is_home() );

		( new Metabox_Settings() )->content_width();
		$styles = implode( '', (array) wp_styles()->get_data( 'neve-style', 'after' ) );

		$this->assertStringContainsString( '.container-fluid > .row > .col', $styles );
		$this->assertStringNotContainsString( '.container > .row > .col', $styles );
	}

	/**
	 * Full-width and wide blocks follow the container width in a contained layout.
	 */
	public function test_contained_blocks_use_the_container_variable(): void {
		update_post_meta( $this->page_id, Metabox_Settings::CONTAINER, 'contained' );
		update_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, 'on' );
		update_post_meta( $this->page_id, Metabox_Settings::CONTENT_WIDTH, 60 );

		$this->go_to( get_permalink( $this->page_id ) );
		( new Metabox_Settings() )->content_width();
		$styles = implode( '', (array) wp_styles()->get_data( 'neve-style', 'after' ) );

		$this->assertStringContainsString( 'calc(min(var(--container), var(--nv-viewport, 100vw)) * 100 / 100 - 30px)', $styles );
		$this->assertStringContainsString( 'calc(min(var(--container), var(--nv-viewport, 100vw)) * 60 / 100 - 30px)', $styles );
	}

	/**
	 * Full-width and wide blocks follow the content column in a full-width layout.
	 */
	public function test_blocks_follow_the_column_in_full_width_layout(): void {
		update_post_meta( $this->page_id, Metabox_Settings::CONTAINER, 'full-width' );
		update_post_meta( $this->page_id, Metabox_Settings::ENABLE_CONTENT_WIDTH, 'on' );
		update_post_meta( $this->page_id, Metabox_Settings::CONTENT_WIDTH, 60 );

		$this->go_to( get_permalink( $this->page_id ) );
		( new Metabox_Settings() )->content_width();
		$styles = implode( '', (array) wp_styles()->get_data( 'neve-style', 'after' ) );

		$this->assertStringContainsString( 'calc((var(--nv-viewport, 100vw) + 30px) * 60 / 100 - 30px)', $styles );
	}
}
