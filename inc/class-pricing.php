public function add_pricing_fields() {

	echo '<div class="options_group">';

	echo '<h3 style="padding:10px 12px;margin:0;font-size:14px;">CommerceFlow Pricing</h3>';

	echo '<p style="padding:0 12px 10px;color:#666;">
		Configure Student and B2B pricing for this product.
	</p>';

	woocommerce_wp_checkbox(
		array(
			'id'          => '_cf_enable_student',
			'label'       => __( 'Enable Student Pricing', 'commerceflow' ),
			'description' => __( 'Allow this product to use student pricing.', 'commerceflow' ),
		)
	);

	woocommerce_wp_text_input(
		array(
			'id'                => '_cf_student_price',
			'label'             => __( 'Student Price', 'commerceflow' ),
			'type'              => 'number',
			'desc_tip'          => true,
			'description'       => __( 'Enter the student price.', 'commerceflow' ),
			'custom_attributes' => array(
				'step' => '0.01',
				'min'  => '0',
			),
		)
	);

	echo '</div>';
}