<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Price_Selector {

	/**
	 * Constructor
	 */
	public function __construct() {

		add_action(
			'wp_enqueue_scripts',
			array( $this, 'enqueue_scripts' )
		);

		add_action(
			'woocommerce_before_add_to_cart_button',
			array( $this, 'hidden_field' )
		);

		add_filter(
			'woocommerce_add_cart_item_data',
			array( $this, 'add_price_type_to_cart' ),
			10,
			2
		);

	}

	/**
	 * Enqueue Scripts & Styles
	 */
	public function enqueue_scripts() {

		if ( ! is_product() ) {
			return;
		}

		wp_enqueue_style(
			'cf-frontend',
			CF_PLUGIN_URL . 'assets/css/style.css',
			array(),
			CF_VERSION
		);

        wp_enqueue_script(
        	'cf-price-selector',
        	CF_PLUGIN_URL . 'assets/js/app.js',
        	array( 'jquery' ),
        	CF_VERSION,
        	true
        );
        
        wp_localize_script(
        	'cf-price-selector',
        	'CFStudentData',
        	array(
        		'is_logged_in' => is_user_logged_in(),
        		'is_approved' => (
        			is_user_logged_in()
        			&& ( new CF_Student() )->can_use_student_price()
        		),
        		'verification_url' => 'https://systempalace.com/student-verification/',
        	)
        );

	}

	/**
	 * Hidden Field
	 */
	public function hidden_field() {

		?>

		<input
			type="hidden"
			name="cf_price_type"
			id="cf_price_type"
			value="regular"
		>

		<?php

	}

	/**
	 * Save Selected Price Type
	 */
	public function add_price_type_to_cart( $cart_item_data, $product_id ) {

		if ( isset( $_POST['cf_price_type'] ) ) {

			$price_type = sanitize_text_field(
				wp_unslash( $_POST['cf_price_type'] )
			);

			if ( in_array( $price_type, array( 'regular', 'student' ), true ) ) {

				$cart_item_data['cf_price_type'] = $price_type;

			}

		}

		return $cart_item_data;

	}

}