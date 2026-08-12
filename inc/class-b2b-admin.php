<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_B2B_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {

		add_action(
			'admin_menu',
			array( $this, 'admin_menu' )
		);

	}

	/**
	 * Admin Menu
	 */
	public function admin_menu() {

		add_submenu_page(
			'woocommerce',
			'B2B Customers',
			'B2B Customers',
			'manage_woocommerce',
			'cf-b2b-customers',
			array( $this, 'customers_page' )
		);

	}

	/**
	 * B2B Customers Page
	 */
	public function customers_page() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		/**
		 * Get all supported B2B roles.
		 */
		$users = get_users(
			array(
				'role__in' => CF_B2B::B2B_ROLES,
				'orderby'  => 'registered',
				'order'    => 'DESC',
			)
		);

		?>

		<div class="wrap">

			<h1>B2B Customers</h1>

			<p>
				Customers with a B2B role can access B2B pricing.
			</p>

			<table class="widefat fixed striped">

				<thead>

					<tr>

						<th>Name</th>

						<th>Username</th>

						<th>Email</th>

						<th>Role</th>

						<th>Registered</th>

					</tr>

				</thead>

				<tbody>

				<?php if ( empty( $users ) ) : ?>

					<tr>

						<td colspan="5">
							No B2B customers found.
						</td>

					</tr>

				<?php else : ?>

					<?php foreach ( $users as $user ) : ?>

						<?php

						$user_roles = array_intersect(
							(array) $user->roles,
							CF_B2B::B2B_ROLES
						);

						?>

						<tr>

							<td>

								<strong>

									<?php echo esc_html(
										$user->display_name
									); ?>

								</strong>

							</td>

							<td>

								<?php echo esc_html(
									$user->user_login
								); ?>

							</td>

							<td>

								<?php echo esc_html(
									$user->user_email
								); ?>

							</td>

							<td>

								<?php echo esc_html(
									implode(
										', ',
										$user_roles
									)
								); ?>

							</td>

							<td>

								<?php echo esc_html(
									$user->user_registered
								); ?>

							</td>

						</tr>

					<?php endforeach; ?>

				<?php endif; ?>

				</tbody>

			</table>

		</div>

		<?php
	}

}