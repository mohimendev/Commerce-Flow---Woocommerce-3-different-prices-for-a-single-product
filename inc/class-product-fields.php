<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Product_Fields {

	/**
	 * Constructor
	 */
	public function __construct() {

		add_action(
			'woocommerce_product_options_general_product_data',
			array( $this, 'add_pricing_fields' )
		);

		add_action(
			'woocommerce_admin_process_product_object',
			array( $this, 'save_pricing_fields' )
		);

	}

	/**
	 * Product Fields
	 */
	public function add_pricing_fields() {

		echo '<div class="options_group">';

		echo '<h3 style="padding:10px 12px;font-size:14px;margin:10px 0;">CommerceFlow Pricing</h3>';

		// Enable Student.
		woocommerce_wp_checkbox(
			array(
				'id'          => '_cf_enable_student',
				'label'       => __( 'Enable Student Pricing', 'commerceflow' ),
				'description' => __( 'Allow student pricing.', 'commerceflow' ),
			)
		);

		// Student Price.
		woocommerce_wp_text_input(
			array(
				'id'                => '_cf_student_price',
				'label'             => __( 'Student Price', 'commerceflow' ),
				'type'              => 'number',
				'desc_tip'          => true,
				'description'       => __( 'Student Price', 'commerceflow' ),
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
			)
		);

		// Enable B2B.
		woocommerce_wp_checkbox(
			array(
				'id'          => '_cf_enable_b2b',
				'label'       => __( 'Enable B2B Pricing', 'commerceflow' ),
				'description' => __( 'Allow B2B pricing.', 'commerceflow' ),
			)
		);

		// B2B Price.
		woocommerce_wp_text_input(
			array(
				'id'                => '_cf_b2b_price',
				'label'             => __( 'B2B Price', 'commerceflow' ),
				'type'              => 'number',
				'desc_tip'          => true,
				'description'       => __( 'B2B Price', 'commerceflow' ),
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
			)
		);

		// B2B Minimum Order Quantity.
		woocommerce_wp_text_input(
			array(
				'id'                => '_cf_b2b_moq',
				'label'             => __( 'Minimum Order Quantity', 'commerceflow' ),
				'type'              => 'number',
				'desc_tip'          => true,
				'description'       => __( 'Minimum quantity for B2B.', 'commerceflow' ),
				'custom_attributes' => array(
					'step' => '1',
					'min'  => '1',
				),
			)
		);

		echo '</div>';
	}

	/**
	 * Save Fields
	 */
	public function save_pricing_fields( $product ) {

		$product->update_meta_data(
			'_cf_enable_student',
			isset( $_POST['_cf_enable_student'] ) ? 'yes' : 'no'
		);

		if ( isset( $_POST['_cf_student_price'] ) ) {
			$product->update_meta_data(
				'_cf_student_price',
				sanitize_text_field(
					wp_unslash( $_POST['_cf_student_price'] )
				)
			);
		}

		$product->update_meta_data(
			'_cf_enable_b2b',
			isset( $_POST['_cf_enable_b2b'] ) ? 'yes' : 'no'
		);

		if ( isset( $_POST['_cf_b2b_price'] ) ) {
			$product->update_meta_data(
				'_cf_b2b_price',
				sanitize_text_field(
					wp_unslash( $_POST['_cf_b2b_price'] )
				)
			);
		}

		if ( isset( $_POST['_cf_b2b_moq'] ) ) {
			$product->update_meta_data(
				'_cf_b2b_moq',
				absint( $_POST['_cf_b2b_moq'] )
			);
		}

	}
}