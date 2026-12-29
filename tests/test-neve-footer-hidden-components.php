<?php
/**
 * Tests that migrated and imported footers keep their components in columns the row shows.
 *
 * @package neve
 */

use Neve\Core\Builder_Migrator;

/**
 * Class TestNeveFooterHiddenComponents
 */
class TestNeveFooterHiddenComponents extends WP_UnitTestCase {

	/**
	 * Theme mods before the test.
	 *
	 * @var array<string, mixed>
	 */
	private $theme_mods = array();

	/**
	 * Start from a site that uses the current builder and saved no footer.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->theme_mods = (array) get_theme_mods();
		remove_theme_mods();
		set_theme_mod( 'neve_new_skin', 'new' );
	}

	/**
	 * Put the theme mods back.
	 */
	public function tear_down(): void {
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $this->theme_mods );

		parent::tear_down();
	}

	/**
	 * Legacy items, one per component id.
	 *
	 * @param list<string> $ids Component ids.
	 * @return list<array{id: string, x: int, width: int}>
	 */
	private function legacy_items( array $ids ): array {
		$items = array();
		foreach ( $ids as $index => $id ) {
			$items[] = array(
				'id'    => $id,
				'x'     => $index,
				'width' => 1,
			);
		}

		return $items;
	}

	/**
	 * Component ids by device and slot of the main row, without the empty slots.
	 *
	 * @param string $layout Footer layout, as saved.
	 * @return array<string, array<string, list<string>>>
	 */
	private function main_row( string $layout ): array {
		$rows = array();
		foreach ( json_decode( $layout, true ) as $device => $device_rows ) {
			foreach ( array_filter( $device_rows['main'] ) as $slot => $items ) {
				$rows[ $device ][ $slot ] = array_column( $items, 'id' );
			}
		}

		return $rows;
	}

	/**
	 * The column count fits the device with the most components, whichever is migrated last.
	 *
	 * @testWith [4, 1, 4]
	 *           [1, 4, 4]
	 *           [7, 2, 5]
	 *
	 * @param int $desktop Number of desktop components.
	 * @param int $mobile  Number of mobile components.
	 * @param int $columns Expected number of columns.
	 */
	public function test_migration_shows_the_components_of_every_device( int $desktop, int $mobile, int $columns ): void {
		$ids = array( 'a', 'b', 'c', 'd', 'e', 'f', 'g' );
		set_theme_mod(
			'hfg_footer_layout',
			wp_json_encode(
				array(
					'desktop' => array( 'main' => $this->legacy_items( array_slice( $ids, 0, $desktop ) ) ),
					'mobile'  => array( 'main' => $this->legacy_items( array_slice( $ids, 0, $mobile ) ) ),
				)
			)
		);

		( new Builder_Migrator() )->run();

		$this->assertSame( $columns, get_theme_mod( 'hfg_footer_layout_main_columns_number' ) );
		$visible = array_slice( array( 'left', 'c-left', 'center', 'c-right', 'right' ), 0, $columns );
		$rows    = $this->main_row( get_theme_mod( 'hfg_footer_layout_v2' ) );
		foreach ( array( 'desktop' => $desktop, 'mobile' => $mobile ) as $device => $count ) {
			$this->assertSame( array(), array_diff( array_keys( $rows[ $device ] ), $visible ), $device );
			$this->assertSame( array_slice( $ids, 0, $count ), array_merge( ...array_values( $rows[ $device ] ) ), $device );
		}
	}

	/**
	 * A footer whose last component sits in the fifth slot, on both devices.
	 */
	private function footer_with_hidden_menu(): string {
		$row = array(
			'main' => array(
				'left'    => array(),
				'c-left'  => array( array( 'id' => 'footer_copyright' ) ),
				'center'  => array(),
				'c-right' => array(),
				'right'   => array( array( 'id' => 'footer-menu' ) ),
			),
		);

		return (string) wp_json_encode(
			array(
				'desktop' => $row,
				'mobile'  => $row,
			)
		);
	}

	/**
	 * An imported footer is changed only when its row has too few columns.
	 */
	public function test_import_moves_hidden_components_to_the_last_column(): void {
		$layout  = $this->footer_with_hidden_menu();
		$columns = 'hfg_footer_layout_main_columns_number';
		$both    = static function ( array $slots ): array {
			return array(
				'desktop' => $slots,
				'mobile'  => $slots,
			);
		};

		$two = apply_filters( 'ti_tpc_theme_mods_pre_import', array( 'hfg_footer_layout_v2' => $layout, $columns => 2 ) );
		$this->assertSame( $both( array( 'c-left' => array( 'footer_copyright', 'footer-menu' ) ) ), $this->main_row( $two['hfg_footer_layout_v2'] ) );

		$default = apply_filters( 'ti_tpc_theme_mods_pre_import', array( 'hfg_footer_layout_v2' => $layout ) );
		$this->assertSame(
			$both(
				array(
					'c-left' => array( 'footer_copyright' ),
					'center' => array( 'footer-menu' ),
				)
			),
			$this->main_row( $default['hfg_footer_layout_v2'] )
		);

		$five = apply_filters( 'ti_tpc_theme_mods_pre_import', array( 'hfg_footer_layout_v2' => $layout, $columns => 5 ) );
		$this->assertSame( $layout, $five['hfg_footer_layout_v2'] );
	}

	/**
	 * An import that only lowers the column count keeps the saved footer visible.
	 */
	public function test_import_of_a_column_count_fits_the_saved_footer(): void {
		set_theme_mod( 'hfg_footer_layout_v2', $this->footer_with_hidden_menu() );
		set_theme_mod( 'hfg_footer_layout_main_columns_number', 5 );

		$untouched = apply_filters( 'ti_tpc_theme_mods_pre_import', array( 'neve_container_width' => 1000 ) );
		$this->assertArrayNotHasKey( 'hfg_footer_layout_v2', $untouched );

		$mods = apply_filters( 'ti_tpc_theme_mods_pre_import', array( 'hfg_footer_layout_main_columns_number' => 1 ) );
		$this->assertSame( array( 'footer_copyright', 'footer-menu' ), $this->main_row( $mods['hfg_footer_layout_v2'] )['desktop']['left'] );
	}
}
