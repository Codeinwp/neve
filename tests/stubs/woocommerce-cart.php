<?php
/**
 * Minimal WooCommerce stubs for the cart markup tests.
 *
 * `WooCommerce::$cart` starts out null, reproducing the "plugin loaded, cart
 * missing" state; tests that need a usable cart assign a `WC_Cart` themselves.
 *
 * @package neve
 */

if ( ! defined( 'NEVE_TESTS_WC_CART_STUB' ) ) {
	define( 'NEVE_TESTS_WC_CART_STUB', true );
}

if ( ! class_exists( 'WooCommerce', false ) ) {
	/**
	 * Stand-in for the WooCommerce main class, with no cart object.
	 */
	class WooCommerce {
		/**
		 * The cart instance, null until a test assigns one.
		 *
		 * @var \WC_Cart|null
		 */
		public $cart = null;
	}
}

if ( ! class_exists( 'WC_Cart', false ) ) {
	/**
	 * Stand-in for the cart, carrying just the contents count and totals.
	 */
	class WC_Cart {
		/**
		 * Number of items in the cart.
		 *
		 * @var int
		 */
		private $count;

		/**
		 * Cart total, unformatted.
		 *
		 * @var string
		 */
		private $total;

		/**
		 * Constructor.
		 *
		 * @param int    $count number of items in the cart.
		 * @param string $total cart total, unformatted.
		 */
		public function __construct( $count = 0, $total = '0' ) {
			$this->count = $count;
			$this->total = $total;
		}

		/**
		 * Cart contents count.
		 *
		 * @return int
		 */
		public function get_cart_contents_count() {
			return $this->count;
		}

		/**
		 * Cart contents total, unformatted.
		 *
		 * @return string
		 */
		public function get_cart_contents_total() {
			return $this->total;
		}

		/**
		 * Cart total, formatted with the currency symbol.
		 *
		 * @return string
		 */
		public function get_cart_total() {
			return '$' . $this->total;
		}
	}
}

if ( ! class_exists( 'WC_Widget_Cart', false ) ) {
	/**
	 * Stand-in for the mini cart widget rendered inside the cart icon component.
	 */
	class WC_Widget_Cart extends WP_Widget {
		/**
		 * Constructor.
		 */
		public function __construct() {
			parent::__construct( 'neve_tests_wc_widget_cart', 'Cart', array( 'classname' => 'widget_shopping_cart' ) );
		}

		/**
		 * Output the widget.
		 *
		 * @param array $args     widget arguments.
		 * @param array $instance widget instance settings.
		 */
		public function widget( $args, $instance ) {
			echo '<div class="widget_shopping_cart_content"></div>';
		}
	}
}

if ( ! function_exists( 'WC' ) ) {
	/**
	 * Return the stubbed WooCommerce instance.
	 *
	 * @return \WooCommerce
	 */
	function WC() {
		static $instance = null;

		if ( $instance === null ) {
			$instance = new WooCommerce();
		}

		return $instance;
	}
}

if ( ! function_exists( 'wc_get_cart_url' ) ) {
	/**
	 * Cart permalink stub.
	 *
	 * @return string
	 */
	function wc_get_cart_url() {
		return home_url( '/cart/' );
	}
}

if ( ! function_exists( 'is_cart' ) ) {
	/**
	 * The cart page is never the current request in these tests.
	 *
	 * @return bool
	 */
	function is_cart() {
		return false;
	}
}

if ( ! function_exists( 'is_checkout' ) ) {
	/**
	 * The checkout page is never the current request in these tests.
	 *
	 * @return bool
	 */
	function is_checkout() {
		return false;
	}
}

if ( ! function_exists( 'is_shop' ) ) {
	/**
	 * Stand-in for the shop page conditional.
	 *
	 * The `WooCommerce` class above stays declared for the rest of the run, so any code
	 * gated on `class_exists( 'WooCommerce' )` reaches this too.
	 *
	 * @return bool
	 */
	function is_shop() {
		return false;
	}
}

if ( ! function_exists( 'wc_get_page_id' ) ) {
	/**
	 * Stand-in for the WooCommerce page id lookup.
	 *
	 * @param string $page the page slug.
	 *
	 * @return int
	 */
	function wc_get_page_id( $page ) {
		return -1;
	}
}

if ( ! function_exists( 'is_woocommerce' ) ) {
	/**
	 * Stand-in for the WooCommerce page conditional tag.
	 *
	 * @return bool
	 */
	function is_woocommerce() {
		return false;
	}
}

if ( ! function_exists( 'is_product' ) ) {
	/**
	 * Stand-in for the single product conditional tag.
	 *
	 * @return bool
	 */
	function is_product() {
		return false;
	}
}

if ( ! function_exists( 'is_product_category' ) ) {
	/**
	 * Stand-in for the product category conditional tag.
	 *
	 * @return bool
	 */
	function is_product_category() {
		return false;
	}
}

if ( ! function_exists( 'is_account_page' ) ) {
	/**
	 * Stand-in for the account page conditional tag.
	 *
	 * @return bool
	 */
	function is_account_page() {
		return false;
	}
}
