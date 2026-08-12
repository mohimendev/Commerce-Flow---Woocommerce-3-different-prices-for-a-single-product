<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Cart {

	/**
	 * Student Verification Page
	 */
	const VERIFICATION_URL =
		'https://systempalace.com/student-verification/';

	/**
	 * Constructor
	 */
	public function __construct() {

		/**
		 * Apply selected price to cart.
		 */
		add_action(
			'woocommerce_before_calculate_totals',
			array( $this, 'change_cart_price' ),
			20
		);

		/**
		 * Show selected price type.
		 */
		add_filter(
			'woocommerce_get_item_data',
			array( $this, 'display_price_type' ),
			10,
			2
		);

		/**
		 * Validate price and MOQ.
		 */
		add_filter(
			'woocommerce_add_to_cart_validation',
			array( $this, 'validate_cart_item' ),
			10,
			3
		);

		/**
		 * Set minimum quantity on product page.
		 */
		add_filter(
			'woocommerce_quantity_input_args',
			array( $this, 'set_b2b_minimum_quantity' ),
			10,
			2
		);

		/**
		 * Validate quantity when cart is updated.
		 */
		add_filter(
			'woocommerce_update_cart_validation',
			array( $this, 'validate_cart_quantity' ),
			10,
			4
		);
	}

	/**
	 * Change Cart Price
	 */
	public function change_cart_price( $cart ) {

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

		$student = new CF_Student();
		$b2b     = new CF_B2B();

		foreach ( $cart->get_cart() as $cart_item ) {

			if ( empty( $cart_item['data'] ) ) {
				continue;
			}

			$product = $cart_item['data'];

			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$product_id = $product->get_id();

			/**
			 * B2B Price
			 *
			 * B2B takes priority.
			 */
			if ( $b2b->is_b2b_customer() ) {

				$b2b_price = $b2b->get_b2b_price(
					$product_id
				);

				if ( '' !== $b2b_price ) {

					$product->set_price(
						(float) $b2b_price
					);
				}

				continue;
			}

			/**
			 * No price type.
			 */
			if ( empty( $cart_item['cf_price_type'] ) ) {
				continue;
			}

			$price_type = $cart_item['cf_price_type'];

			/**
			 * Student Price
			 */
			if ( 'student' === $price_type ) {

				if ( ! $student->can_use_student_price() ) {

					$regular_price = $product->get_regular_price();

					if ( '' !== $regular_price ) {

						$product->set_price(
							(float) $regular_price
						);
					}

					continue;
				}

				$student_price = get_post_meta(
					$product_id,
					'_cf_student_price',
					true
				);

				if ( '' !== $student_price ) {

					$product->set_price(
						(float) $student_price
					);
				}

				continue;
			}

			/**
			 * Regular Price
			 */
			if ( 'regular' === $price_type ) {

				$regular_price = $product->get_regular_price();

				if ( '' !== $regular_price ) {

					$product->set_price(
						(float) $regular_price
					);
				}
			}
		}
	}

	/**
	 * Display Selected Price Type.
	 */
	public function display_price_type(
		$item_data,
		$cart_item
	) {

		$b2b = new CF_B2B();

		/**
		 * B2B customer always shows B2B Price.
		 */
		if ( $b2b->is_b2b_customer() ) {

			$label = 'B2B Price';

		} elseif (
			! empty( $cart_item['cf_price_type'] )
			&&
			'student' === $cart_item['cf_price_type']
		) {

			$label = 'Student Price';

		} else {

			$label = 'Regular Price';
		}

		$item_data[] = array(
			'key'   => 'Price Type',
			'value' => $label,
		);

		return $item_data;
	}

	/**
	 * Set B2B minimum quantity.
	 */
	public function set_b2b_minimum_quantity(
		$args,
		$product
	) {

		$b2b = new CF_B2B();

		if ( ! $b2b->is_b2b_customer() ) {
			return $args;
		}

		if ( ! $product instanceof WC_Product ) {
			return $args;
		}

		$moq = $b2b->get_b2b_moq(
			$product->get_id()
		);

		if ( $moq > 1 ) {

			$args['min_value'] = $moq;

			if (
				empty( $args['input_value'] )
				||
				$args['input_value'] < $moq
			) {
				$args['input_value'] = $moq;
			}
		}

		return $args;
	}

	/**
	 * Validate Add to Cart.
	 */
	public function validate_cart_item(
		$passed,
		$product_id,
		$quantity
	) {

		$b2b = new CF_B2B();

		/**
		 * B2B validation.
		 */
		if ( $b2b->is_b2b_customer() ) {

			$b2b_enabled = get_post_meta(
				$product_id,
				'_cf_enable_b2b',
				true
			);

			$b2b_price = $b2b->get_b2b_price(
				$product_id
			);

			/**
			 * B2B pricing must be available.
			 */
			if (
				'yes' !== $b2b_enabled
				||
				'' === $b2b_price
			) {

				wc_add_notice(
					'B2B pricing is not available for this product.',
					'error'
				);

				return false;
			}

			/**
			 * Minimum Order Quantity.
			 */
			$moq = $b2b->get_b2b_moq(
				$product_id
			);

			if ( $quantity < $moq ) {

				wc_add_notice(
					sprintf(
						'B2B customers must order at least %d units of this product.',
						$moq
					),
					'error'
				);

				return false;
			}

			return $passed;
		}

		/**
		 * No price type submitted.
		 */
		if ( ! isset( $_POST['cf_price_type'] ) ) {
			return $passed;
		}

		$price_type = sanitize_text_field(
			wp_unslash( $_POST['cf_price_type'] )
		);

		/**
		 * Allowed price types.
		 */
		if (
			! in_array(
				$price_type,
				array( 'regular', 'student' ),
				true
			)
		) {

			wc_add_notice(
				'Invalid price selection.',
				'error'
			);

			return false;
		}

		/**
		 * Regular Price.
		 */
		if ( 'regular' === $price_type ) {
			return $passed;
		}

		/**
		 * Student Price.
		 */
		if ( 'student' === $price_type ) {

			$student = new CF_Student();

			if ( ! $student->can_use_student_price() ) {

				$this->redirect_to_student_verification(
					$product_id
				);
			}

			$student_price = get_post_meta(
				$product_id,
				'_cf_student_price',
				true
			);

			if ( '' === $student_price ) {

				wc_add_notice(
					'Student pricing is not available for this product.',
					'error'
				);

				return false;
			}
		}

		return $passed;
	}

	/**
	 * Validate Cart Quantity.
	 */
	public function validate_cart_quantity(
		$passed,
		$cart_item_key,
		$values,
		$quantity
	) {

		$b2b = new CF_B2B();

		if ( ! $b2b->is_b2b_customer() ) {
			return $passed;
		}

		if ( empty( $values['data'] ) ) {
			return $passed;
		}

		$product = $values['data'];

		if ( ! $product instanceof WC_Product ) {
			return $passed;
		}

		$moq = $b2b->get_b2b_moq(
			$product->get_id()
		);

		if ( $quantity < $moq ) {

			wc_add_notice(
				sprintf(
					'B2B customers must order at least %d units of "%s".',
					$moq,
					$product->get_name()
				),
				'error'
			);

			return false;
		}

		return $passed;
	}

	/**
	 * Redirect to Student Verification Page.
	 */
	private function redirect_to_student_verification(
		$product_id
	) {

		$url = add_query_arg(
			array(
				'product_id' => absint( $product_id ),
				'price_type' => 'student',
			),
			self::VERIFICATION_URL
		);

		wp_safe_redirect( $url );
		exit;
	}
}