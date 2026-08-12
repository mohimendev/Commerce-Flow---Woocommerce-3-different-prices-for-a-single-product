<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}




class CF_B2B {

	/**
	 * Supported B2B User Roles
	 */
	const B2B_ROLES = array(
		'b2b',
		'b2b_customer',
	);

	/**
	 * B2B Price Meta Key
	 */
	const B2B_PRICE_META = '_cf_b2b_price';

	/**
	 * B2B MOQ Meta Key
	 */
	const B2B_MOQ_META = '_cf_b2b_moq';

	/**
	 * Constructor
	 */
	public function __construct() {

		add_filter(
			'woocommerce_product_get_price',
			array( $this, 'filter_product_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_product_get_regular_price',
			array( $this, 'filter_product_regular_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_product_variation_get_price',
			array( $this, 'filter_product_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_product_variation_get_regular_price',
			array( $this, 'filter_product_regular_price' ),
			20,
			2
		);

		add_action(
			'woocommerce_before_calculate_totals',
			array( $this, 'apply_cart_b2b_price' ),
			20
		);

	}

	/**
	 * Check whether current user is B2B customer.
	 */
	public function is_b2b_customer() {

		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return false;
		}

		foreach ( self::B2B_ROLES as $role ) {

			if (
				in_array(
					$role,
					(array) $user->roles,
					true
				)
			) {
				return true;
			}

		}

		return false;
	}

	/**
	 * Get B2B Price.
	 */
	public function get_b2b_price( $product_id ) {

		$price = get_post_meta(
			$product_id,
			self::B2B_PRICE_META,
			true
		);

		if ( '' === $price || null === $price ) {
			return '';
		}

		return (float) $price;
	}

	/**
	 * Get B2B Minimum Order Quantity.
	 */
	public function get_b2b_moq( $product_id ) {

		$moq = get_post_meta(
			$product_id,
			self::B2B_MOQ_META,
			true
		);

		if ( '' === $moq || null === $moq ) {
			return 1;
		}

		return max( 1, absint( $moq ) );
	}

	/**
	 * Filter Product Price.
	 */
	public function filter_product_price(
		$price,
		$product
	) {

		if ( ! $this->is_b2b_customer() ) {
			return $price;
		}

		if ( ! $product instanceof WC_Product ) {
			return $price;
		}

		$b2b_enabled = get_post_meta(
			$product->get_id(),
			'_cf_enable_b2b',
			true
		);

		if ( 'yes' !== $b2b_enabled ) {
			return $price;
		}

		$b2b_price = $this->get_b2b_price(
			$product->get_id()
		);

		if ( '' === $b2b_price ) {
			return $price;
		}

		return $b2b_price;
	}

	/**
	 * Filter Regular Price.
	 */
	public function filter_product_regular_price(
		$price,
		$product
	) {

		if ( ! $this->is_b2b_customer() ) {
			return $price;
		}

		if ( ! $product instanceof WC_Product ) {
			return $price;
		}

		$b2b_enabled = get_post_meta(
			$product->get_id(),
			'_cf_enable_b2b',
			true
		);

		if ( 'yes' !== $b2b_enabled ) {
			return $price;
		}

		$b2b_price = $this->get_b2b_price(
			$product->get_id()
		);

		if ( '' === $b2b_price ) {
			return $price;
		}

		return $b2b_price;
	}

	/**
	 * Apply B2B Price to Cart.
	 */
	public function apply_cart_b2b_price( $cart ) {

		if (
			is_admin()
			&&
			! defined( 'DOING_AJAX' )
		) {
			return;
		}

		if ( ! $cart || $cart->is_empty() ) {
			return;
		}

		if ( ! $this->is_b2b_customer() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {

			if ( empty( $cart_item['data'] ) ) {
				continue;
			}

			$product = $cart_item['data'];

			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$b2b_price = $this->get_b2b_price(
				$product->get_id()
			);

			if ( '' === $b2b_price ) {
				continue;
			}

			$product->set_price(
				(float) $b2b_price
			);
		}
	}
}