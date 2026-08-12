<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Loader {

	/**
	 * Plugin Instance
	 *
	 * @var CF_Loader|null
	 */
	private static $instance = null;

	/**
	 * Get Plugin Instance
	 *
	 * @return CF_Loader
	 */
	public static function instance() {

		if ( self::$instance === null ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {

		$this->includes();

	}

	/**
	 * Load Plugin Files
	 */
	private function includes() {

		/**
		 * Product Fields
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-product-fields.php';

		new CF_Product_Fields();


		/**
		 * Frontend Pricing
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-frontend.php';

		new CF_Frontend();


		/**
		 * Price Selector
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-price-selector.php';

		new CF_Price_Selector();


		/**
		 * Cart
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-cart.php';

		new CF_Cart();


		/**
		 * Student
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-student.php';

		new CF_Student();


		/**
		 * Student Admin
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-student-admin.php';

		new CF_Student_Admin();


		/**
		 * B2B
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-b2b.php';

		new CF_B2B();


		/**
		 * B2B Admin
		 */
		require_once CF_PLUGIN_PATH . 'inc/class-b2b-admin.php';

		new CF_B2B_Admin();

	}

}