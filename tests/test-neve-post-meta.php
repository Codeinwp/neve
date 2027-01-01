<?php
/**
 * Tests the post meta rendering partial.
 *
 * @package neve
 */

use Neve\Views\Partials\Post_Meta;

/**
 * Class TestNevePostMeta
 */
class TestNevePostMeta extends WP_UnitTestCase {

	/**
	 * Render meta list for a post.
	 *
	 * @param array $order   Meta order items.
	 * @param int   $post_id Post id.
	 * @param bool  $as_list Render as list or inline span.
	 *
	 * @return string
	 */
	private function render_meta( array $order, int $post_id, bool $as_list = true ): string {
		ob_start();
		( new Post_Meta() )->render_meta_list( $order, $as_list, $post_id );

		return (string) ob_get_clean();
	}

	/**
	 * Hidden meta items must not leave an empty list wrapper in the markup.
	 */
	public function test_all_hidden_meta_suppresses_wrapper(): void {
		$post_id = self::factory()->post->create();

		$order = array(
			(object) array(
				'slug'       => 'author',
				'visibility' => 'no',
			),
			(object) array(
				'slug'       => 'date',
				'visibility' => 'no',
			),
			(object) array(
				'slug'       => 'category',
				'visibility' => 'no',
			),
			(object) array(
				'slug'       => 'comments',
				'visibility' => 'no',
			),
		);

		$this->assertSame( '', $this->render_meta( $order, $post_id ) );
		$this->assertSame( '', $this->render_meta( $order, $post_id, false ) );
	}

	/**
	 * A visible meta item still renders the list wrapper around its markup.
	 */
	public function test_visible_meta_renders_wrapper(): void {
		$post_id = self::factory()->post->create();

		$order = array(
			(object) array(
				'slug'       => 'date',
				'visibility' => 'yes',
			),
		);

		$output = $this->render_meta( $order, $post_id );

		$this->assertStringContainsString( '<ul class="nv-meta-list">', $output );
		$this->assertStringContainsString( 'class="meta date posted-on', $output );
		$this->assertStringEndsWith( '</ul>', $output );
	}

	/**
	 * A visible item that produces no output must not leave an empty wrapper.
	 */
	public function test_meta_without_output_suppresses_wrapper(): void {
		$post_id = self::factory()->post->create();

		$order = array(
			(object) array(
				'slug'       => 'comments',
				'visibility' => 'yes',
			),
		);

		$this->assertSame( '', $this->render_meta( $order, $post_id ) );
	}
}
