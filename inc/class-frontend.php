<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Frontend {

	/**
	 * Constructor
	 */
    public function __construct() {
    
    	add_shortcode(
    		'cf_pricing_cards',
    		array( $this, 'pricing_cards' )
    	);
    
    	add_filter(
    		'body_class',
    		array( $this, 'add_b2b_body_class' )
    	);
    
    }
    
        /**
     * Add B2B body class.
     */
    public function add_b2b_body_class( $classes ) {
    
    	if (
    		class_exists( 'CF_B2B' )
    		&&
    		( new CF_B2B() )->is_b2b_customer()
    	) {
    
    		$classes[] = 'cf-b2b-user';
    
    	}
    
    	return $classes;
    }

	/**
	 * Pricing Cards Shortcode
	 */
	public function pricing_cards() {

		global $product;

		/**
		 * Fallback
		 */
		if ( ! $product ) {

			global $post;

			if ( isset( $post->ID ) ) {

				$product = wc_get_product(
					$post->ID
				);

			}

		}

		/**
		 * Product not found
		 */
		if ( ! $product ) {
			return 'Product Not Found';
		}

		/**
		 * Product ID
		 */
		$product_id = $product->get_id();

		/**
		 * RAW Regular Price
		 *
		 * We intentionally get this directly
		 * from post meta so our B2B logic can
		 * decide what to display.
		 */
		$regular_price = get_post_meta(
			$product_id,
			'_regular_price',
			true
		);

		/**
		 * Student Price
		 */
		$student_price = get_post_meta(
			$product_id,
			'_cf_student_price',
			true
		);

		/**
		 * B2B Price
		 */
		$b2b_price = get_post_meta(
			$product_id,
			'_cf_b2b_price',
			true
		);

		/**
		 * Check B2B customer
		 */
		$is_b2b_customer = false;

		if (
			class_exists( 'CF_B2B' )
		) {

			$b2b = new CF_B2B();

			$is_b2b_customer =
				$b2b->is_b2b_customer();

		}

		/**
		 * Decide display price
		 */
		$display_price = $regular_price;

		/**
		 * If B2B customer and B2B price exists,
		 * replace regular price with B2B price.
		 */
		if (
			$is_b2b_customer
			&&
			'' !== $b2b_price
		) {

			$display_price = $b2b_price;

		}

		ob_start();

		?>

		<div
			class="cf-pricing-selector
			<?php echo $is_b2b_customer ? 'cf-b2b-active' : ''; ?>"
		>

			<!--
			==================================================
			MAIN PRICE CARD
			==================================================
			-->

			<label
				class="cf-price-card active"
				data-price-type="<?php echo $is_b2b_customer ? 'b2b' : 'regular'; ?>"
			>

				<input
					type="radio"
					name="price_type"
					value="<?php echo $is_b2b_customer ? 'b2b' : 'regular'; ?>"
					checked
				>

				<div class="cf-card-content">

					<div class="cf-card-header">

						<span class="cf-title cf-regular-title">

							<?php if (
								$is_b2b_customer
								&&
								'' !== $b2b_price
							) : ?>

								B2B Price

							<?php else : ?>

								Regular Price

							<?php endif; ?>

						</span>


						<?php if (
							$is_b2b_customer
							&&
							'' !== $b2b_price
						) : ?>

							<span class="cf-badge b2b">

								B2B Customer

							</span>

						<?php endif; ?>

					</div>


					<div class="cf-price cf-regular-price">

						<?php

						if ( '' !== $display_price ) {

							echo wc_price(
								$display_price
							);

						} else {

							echo '-';

						}

						?>

					</div>


					<div class="cf-desc cf-regular-desc">

						<?php if (
							$is_b2b_customer
							&&
							'' !== $b2b_price
						) : ?>

							Exclusive B2B customer pricing

						<?php else : ?>

							Standard retail purchase

						<?php endif; ?>

					</div>

				</div>

			</label>


			<!--
			==================================================
			STUDENT PRICE CARD
			==================================================
			-->

			<label
				class="cf-price-card"
				data-price-type="student"
			>

				<input
					type="radio"
					name="price_type"
					value="student"
				>

				<div class="cf-card-content">

					<div class="cf-card-header">

						<span class="cf-title cf-student-title">

							Student Price

						</span>

						<span class="cf-badge student">

							Student Only

						</span>

					</div>


					<div class="cf-price cf-student-price">

						<?php

						if ( ! empty( $student_price ) ) {

							echo wc_price(
								$student_price
							);

						} else {

							echo '-';

						}

						?>

					</div>


					<div class="cf-desc cf-student-desc">

						Student verification required

					</div>

				</div>

			</label>

		</div>

		<?php

		return ob_get_clean();

	}

}