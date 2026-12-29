<?php
/**
 * Tests that footer-configure places components only in the slots a footer row shows.
 *
 * @package neve
 */

use HFG\Core\Builder\Abstract_Builder;
use HFG\Main;
use Neve\Abilities\Footer_Configure;
use Neve\Abilities\Header_Configure;
use Neve\Core\Settings\Mods;

/**
 * Class TestNeveFooterColumnsAbility
 */
class TestNeveFooterColumnsAbility extends WP_UnitTestCase {

	/**
	 * Layouts the builders had cached, put back after each test.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $cached_layouts = array();

	/**
	 * Read theme mods uncached.
	 */
	public function set_up(): void {
		parent::set_up();

		foreach ( array( 'header', 'footer' ) as $builder_id ) {
			$this->cached_layouts[ $builder_id ] = $this->layout_cache()->getValue( Main::get_instance()->get_builder( $builder_id ) );
		}
		Mods::$no_cache = true;
	}

	/**
	 * Remove what the tests stored.
	 */
	public function tear_down(): void {
		remove_theme_mod( 'hfg_header_layout_v2' );
		remove_theme_mod( 'hfg_footer_layout_v2' );
		remove_theme_mod( 'hfg_footer_layout_main_columns_number' );
		foreach ( $this->cached_layouts as $builder_id => $layout ) {
			$this->layout_cache()->setValue( Main::get_instance()->get_builder( $builder_id ), $layout );
		}
		Mods::$no_cache = false;

		parent::tear_down();
	}

	/**
	 * Save a footer with the menu in the first column of the main row, on both devices.
	 */
	private function seed_footer(): void {
		$row = array( 'main' => array( 'left' => array( array( 'id' => 'footer-menu' ) ) ) );
		set_theme_mod(
			'hfg_footer_layout_v2',
			wp_json_encode(
				array(
					'desktop' => $row,
					'mobile'  => $row,
				)
			)
		);
		$this->layout_cache()->setValue( Main::get_instance()->get_builder( 'footer' ), array() );
	}

	/**
	 * Accessible reflection of the layout a builder caches.
	 */
	private function layout_cache(): ReflectionProperty {
		$property = new ReflectionProperty( Abstract_Builder::class, 'layout_data' );
		$property->setAccessible( true );

		return $property;
	}

	/**
	 * Place the footer menu in the main row.
	 *
	 * @param string               $slot   The slot.
	 * @param 'desktop'|'mobile'   $device The device.
	 * @param array<string, mixed> $extra  Other input.
	 * @return array{layout_summary: array{rows: array<string, array<string, array<string, list<string>>>>}, warnings: list<string>}
	 */
	private function place_footer_menu( string $slot, string $device = 'desktop', array $extra = array() ): array {
		$entry = array(
			'component' => 'footer-menu',
			'row'       => 'main',
			'slot'      => $slot,
			'device'    => $device,
		);

		return ( new Footer_Configure() )->execute( array_merge( array( 'place' => array( $entry ) ), $extra ) );
	}

	/**
	 * Column counts of a row, with the slots it shows. Null: the count was never set.
	 *
	 * @return array<string, array{0: int|null, 1: list<string>}>
	 */
	public function footer_columns(): array {
		return array(
			'default' => array( null, array( 'left', 'c-left', 'center' ) ),
			'two'     => array( 2, array( 'left', 'c-left' ) ),
			'five'    => array( 5, array( 'left', 'c-left', 'center', 'c-right', 'right' ) ),
		);
	}

	/**
	 * A slot is accepted when the row has a column for it; otherwise the component stays where it was and a warning names the slots that show.
	 *
	 * @dataProvider footer_columns
	 *
	 * @param int|null     $columns The number of columns.
	 * @param list<string> $visible The slots the row shows.
	 */
	public function test_a_footer_slot_needs_a_column( ?int $columns, array $visible ): void {
		if ( null !== $columns ) {
			set_theme_mod( 'hfg_footer_layout_main_columns_number', $columns );
		}

		foreach ( array( 'desktop', 'mobile' ) as $device ) {
			foreach ( array( 'left', 'c-left', 'center', 'c-right', 'right' ) as $slot ) {
				$this->seed_footer();
				$result = $this->place_footer_menu( $slot, $device );
				$shown  = in_array( $slot, $visible, true );

				$this->assertSame(
					array( ( $shown ? $slot : 'left' ) => array( 'footer-menu' ) ),
					$result['layout_summary']['rows'][ $device ]['main'],
					"$device $slot"
				);
				$this->assertCount( $shown ? 0 : 1, $result['warnings'], "$device $slot" );
				if ( ! $shown ) {
					$this->assertStringContainsString( '"footer-menu"', $result['warnings'][0] );
					$this->assertStringContainsString( ': ' . implode( ', ', $visible ) . '.', $result['warnings'][0] );
				}
			}
		}
	}

	/**
	 * A move to a slot that does not show keeps the component, on every device the removal covered.
	 */
	public function test_a_move_to_a_hidden_footer_slot_keeps_the_component(): void {
		$this->seed_footer();
		$before = json_decode( get_theme_mod( 'hfg_footer_layout_v2' ), true );

		$result = $this->place_footer_menu( 'right', 'desktop', array( 'remove' => array( array( 'component' => 'footer-menu' ) ) ) );

		$this->assertCount( 1, $result['warnings'] );
		$this->assertSame( $before, json_decode( get_theme_mod( 'hfg_footer_layout_v2' ), true ) );
	}

	/**
	 * A refused placement on one device does not stop a removal from the other.
	 */
	public function test_a_hidden_footer_slot_does_not_stop_a_removal_on_the_other_device(): void {
		$this->seed_footer();

		$result = $this->place_footer_menu(
			'right',
			'desktop',
			array(
				'remove' => array(
					array(
						'component' => 'footer-menu',
						'device'    => 'mobile',
					),
				),
			)
		);

		$this->assertSame(
			array( 'desktop' => array( 'main' => array( 'left' => array( 'footer-menu' ) ) ) ),
			$result['layout_summary']['rows']
		);
	}

	/**
	 * A refused placement does not claim that a component another entry moved stayed in place.
	 *
	 * @testWith ["c-left", "right"]
	 *           ["right", "c-left"]
	 *
	 * @param string $first  Slot of the first entry.
	 * @param string $second Slot of the second entry.
	 */
	public function test_a_refused_placement_next_to_a_valid_one( string $first, string $second ): void {
		$this->seed_footer();
		$place = array();
		foreach ( array( $first, $second ) as $slot ) {
			$place[] = array(
				'component' => 'footer-menu',
				'row'       => 'main',
				'slot'      => $slot,
			);
		}

		$result = ( new Footer_Configure() )->execute( array( 'place' => $place ) );

		$this->assertSame( array( 'c-left' => array( 'footer-menu' ) ), $result['layout_summary']['rows']['desktop']['main'] );
		$this->assertCount( 1, $result['warnings'] );
		$this->assertStringStartsWith( 'The placement of "footer-menu" in the "right" slot was skipped', $result['warnings'][0] );
	}

	/**
	 * A dry run gives the same warning and saves nothing.
	 */
	public function test_a_dry_run_reports_a_hidden_footer_slot(): void {
		$this->seed_footer();
		$before = get_theme_mod( 'hfg_footer_layout_v2' );

		$dry = $this->place_footer_menu( 'right', 'desktop', array( 'dry_run' => true ) );

		$this->assertCount( 1, $dry['warnings'] );
		$this->assertSame( $before, get_theme_mod( 'hfg_footer_layout_v2' ) );
		$this->assertSame( $dry, $this->place_footer_menu( 'right' ) );
	}

	/**
	 * The footer prints the slots get_row_slots() returns, and no other.
	 *
	 * @dataProvider footer_columns
	 *
	 * @param int|null     $columns The number of columns.
	 * @param list<string> $visible The slots the row shows.
	 */
	public function test_the_footer_shows_the_slots_of_its_columns( ?int $columns, array $visible ): void {
		if ( null !== $columns ) {
			set_theme_mod( 'hfg_footer_layout_main_columns_number', $columns );
		}
		$this->seed_footer();
		$builder = Main::get_instance()->get_builder( 'footer' );

		ob_start();
		$builder->render();
		$html = (string) ob_get_clean();

		// The first row printed is the desktop main row, up to the next row.
		$row = explode( 'class="footer--row ', $html )[1];
		preg_match_all( '/class="hfg-slot ([a-z-]+)/', $row, $slots );
		$this->assertSame( $visible, $slots[1] );
		$this->assertSame( $visible, $builder->get_row_slots( 'main' ) );
	}

	/**
	 * The header has no columns, so it takes every slot.
	 */
	public function test_every_header_slot_is_accepted(): void {
		$button = array(
			'component' => 'button_base',
			'row'       => 'main',
			'slot'      => 'right',
		);
		$result = ( new Header_Configure() )->execute( array( 'place' => array( $button ) ) );

		$this->assertSame( array(), $result['warnings'] );
		$this->assertSame( Abstract_Builder::RENDER_SLOTS, Main::get_instance()->get_builder( 'header' )->get_row_slots( 'main' ) );
	}
}
