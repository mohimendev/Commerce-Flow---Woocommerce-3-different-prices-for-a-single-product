<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Student_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {

		add_action(
			'admin_menu',
			array( $this, 'admin_menu' )
		);

		add_action(
			'admin_post_cf_approve_student',
			array( $this, 'approve_student' )
		);

		add_action(
			'admin_post_cf_reject_student',
			array( $this, 'reject_student' )
		);

		add_action(
			'admin_post_cf_view_student_id_card',
			array( $this, 'view_student_id_card' )
		);
	}

	/**
	 * Admin Menu.
	 */
	public function admin_menu() {

		add_menu_page(
			'Student Applications',
			'Student Applications',
			'manage_woocommerce',
			'cf-student-applications',
			array( $this, 'applications_page' ),
			'dashicons-id',
			56
		);
	}

	/**
	 * Applications Page.
	 */
	public function applications_page() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$status = isset( $_GET['status'] )
			? sanitize_text_field(
				wp_unslash( $_GET['status'] )
			)
			: 'pending';

		$allowed_statuses = array(
			'pending',
			'approved',
			'rejected',
		);

		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			$status = 'pending';
		}

		$users = get_users(
			array(
				'meta_key'   => CF_Student::STATUS_META,
				'meta_value' => $status,
				'orderby'    => 'registered',
				'order'      => 'DESC',
			)
		);

		?>

		<div class="wrap">

			<h1>Student Applications</h1>

			<nav class="nav-tab-wrapper">

				<a
					href="<?php echo esc_url(
						admin_url(
							'admin.php?page=cf-student-applications&status=pending'
						)
					); ?>"
					class="nav-tab <?php echo 'pending' === $status ? 'nav-tab-active' : ''; ?>"
				>
					Pending
				</a>

				<a
					href="<?php echo esc_url(
						admin_url(
							'admin.php?page=cf-student-applications&status=approved'
						)
					); ?>"
					class="nav-tab <?php echo 'approved' === $status ? 'nav-tab-active' : ''; ?>"
				>
					Approved
				</a>

				<a
					href="<?php echo esc_url(
						admin_url(
							'admin.php?page=cf-student-applications&status=rejected'
						)
					); ?>"
					class="nav-tab <?php echo 'rejected' === $status ? 'nav-tab-active' : ''; ?>"
				>
					Rejected
				</a>

			</nav>

			<br>

			<table class="widefat fixed striped">

				<thead>

					<tr>
						<th>Name</th>
						<th>Email</th>
						<th>Mobile</th>
						<th>Institution</th>
						<th>Department</th>
						<th>Student ID</th>
						<th>ID Card</th>
						<th>Action</th>
					</tr>

				</thead>

				<tbody>

				<?php if ( empty( $users ) ) : ?>

					<tr>

						<td colspan="8">

							No
							<?php echo esc_html( $status ); ?>
							student applications found.

						</td>

					</tr>

				<?php else : ?>

					<?php foreach ( $users as $user ) : ?>

						<?php

						$name = get_user_meta(
							$user->ID,
							'_cf_student_name',
							true
						);

						$mobile = get_user_meta(
							$user->ID,
							'_cf_student_mobile',
							true
						);

						$institution = get_user_meta(
							$user->ID,
							'_cf_student_institution',
							true
						);

						$department = get_user_meta(
							$user->ID,
							'_cf_student_department',
							true
						);

						$student_id = get_user_meta(
							$user->ID,
							'_cf_student_id',
							true
						);

						$id_card_url = get_user_meta(
							$user->ID,
							'_cf_student_id_card',
							true
						);

						?>

						<tr>

							<td>
								<strong>
									<?php echo esc_html(
										$name ?: $user->display_name
									); ?>
								</strong>
							</td>

							<td>
								<?php echo esc_html(
									$user->user_email
								); ?>
							</td>

							<td>
								<?php echo esc_html(
									$mobile
								); ?>
							</td>

							<td>
								<?php echo esc_html(
									$institution
								); ?>
							</td>

							<td>
								<?php echo esc_html(
									$department
								); ?>
							</td>

							<td>
								<?php echo esc_html(
									$student_id
								); ?>
							</td>

							<td>

								<?php if ( ! empty( $id_card_url ) ) : ?>

									<?php

									$preview_url = wp_nonce_url(
										admin_url(
											'admin-post.php?action=cf_view_student_id_card&user_id=' .
											absint( $user->ID )
										),
										'cf_view_student_id_card_' .
										absint( $user->ID )
									);

									?>

									<a
										href="<?php echo esc_url( $preview_url ); ?>"
										target="_blank"
										rel="noopener noreferrer"
										class="button button-secondary"
									>
										View ID Card
									</a>

								<?php else : ?>

									<span style="color:#777;">
										Not uploaded
									</span>

								<?php endif; ?>

							</td>

							<td>

								<?php if ( 'pending' === $status ) : ?>

									<a
										class="button button-primary"
										href="<?php echo esc_url(
											wp_nonce_url(
												admin_url(
													'admin-post.php?action=cf_approve_student&user_id=' .
													absint( $user->ID )
												),
												'cf_approve_student_' .
												absint( $user->ID )
											)
										); ?>"
										style="border: 1px solid #2145E6"
									>
										Approve
									</a>

									<a
										class="button"
										href="<?php echo esc_url(
											wp_nonce_url(
												admin_url(
													'admin-post.php?action=cf_reject_student&user_id=' .
													absint( $user->ID )
												),
												'cf_reject_student_' .
												absint( $user->ID )
											)
										); ?>"
										style="color:#b32d2e; margin-top: 5px; padding: 0px 24px"
									>
										Reject
									</a>

								<?php else : ?>

									<span>
										<?php echo esc_html(
											ucfirst( $status )
										); ?>
									</span>

								<?php endif; ?>

							</td>

						</tr>

					<?php endforeach; ?>

				<?php endif; ?>

				</tbody>

			</table>

		</div>

		<?php
	}

	/**
	 * View Student ID Card.
	 */
	public function view_student_id_card() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Unauthorized.' );
		}

		$user_id = isset( $_GET['user_id'] )
			? absint( $_GET['user_id'] )
			: 0;

		if ( ! $user_id ) {
			wp_die( 'Invalid user.' );
		}

		check_admin_referer(
			'cf_view_student_id_card_' . $user_id
		);

		$file_url = get_user_meta(
			$user_id,
			'_cf_student_id_card',
			true
		);

		if ( empty( $file_url ) ) {
			wp_die( 'Student ID Card not found.' );
		}

		$file_url = esc_url_raw( $file_url );

		if ( ! filter_var( $file_url, FILTER_VALIDATE_URL ) ) {
			wp_die( 'Invalid file URL.' );
		}

		$file_host = wp_parse_url(
			$file_url,
			PHP_URL_HOST
		);

		$current_host = wp_parse_url(
			home_url(),
			PHP_URL_HOST
		);

		if (
			empty( $file_host ) ||
			empty( $current_host ) ||
			strtolower( $file_host ) !== strtolower( $current_host )
		) {
			wp_die( 'Invalid file source.' );
		}

		$response = wp_remote_get(
			$file_url,
			array(
				'timeout'     => 30,
				'redirection' => 3,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_die(
				'Unable to load the Student ID Card.'
			);
		}

		$response_code = wp_remote_retrieve_response_code(
			$response
		);

		if ( 200 !== (int) $response_code ) {
			wp_die(
				'Student ID Card could not be loaded.'
			);
		}

		$file_body = wp_remote_retrieve_body(
			$response
		);

		if ( empty( $file_body ) ) {
			wp_die(
				'Student ID Card is empty.'
			);
		}

		$path = wp_parse_url(
			$file_url,
			PHP_URL_PATH
		);

		$extension = strtolower(
			pathinfo(
				$path,
				PATHINFO_EXTENSION
			)
		);

		$mime_types = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'gif'  => 'image/gif',
			'pdf'  => 'application/pdf',
		);

		if ( ! isset( $mime_types[ $extension ] ) ) {
			wp_die(
				'Unsupported Student ID Card file type.'
			);
		}

		$mime_type = $mime_types[ $extension ];

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();

		header(
			'Content-Type: ' . $mime_type
		);

		header(
			'Content-Disposition: inline; filename="student-id-card.' .
			$extension . '"'
		);

		header(
			'Content-Length: ' .
			strlen( $file_body )
		);

		header(
			'X-Content-Type-Options: nosniff'
		);

		echo $file_body;

		exit;
	}

	/**
	 * Approve Student.
	 *
	 * Changes the user role to student,
	 * marks the application as approved,
	 * generates a secure password setup link,
	 * and sends the approval email.
	 */
	public function approve_student() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Unauthorized.' );
		}

		$user_id = isset( $_GET['user_id'] )
			? absint( $_GET['user_id'] )
			: 0;

		if ( ! $user_id ) {
			wp_die( 'Invalid user.' );
		}

		check_admin_referer(
			'cf_approve_student_' . $user_id
		);

		$user = new WP_User( $user_id );

		if ( ! $user->exists() ) {
			wp_die( 'User not found.' );
		}

		/**
		 * Customer → Student.
		 */
		$user->set_role( 'student' );

		/**
		 * Set approved status.
		 */
		update_user_meta(
			$user_id,
			CF_Student::STATUS_META,
			'approved'
		);

		/**
		 * Student email.
		 */
		$student_email = $user->user_email;

		if (
			! empty( $student_email ) &&
			is_email( $student_email )
		) {

			/**
			 * Generate secure password reset key.
			 */
			$key = get_password_reset_key( $user );

			if ( ! is_wp_error( $key ) ) {

				/**
				 * Secure password setup URL.
				 */
				$reset_url = network_site_url(
					'wp-login.php?action=rp&key=' .
					rawurlencode( $key ) .
					'&login=' .
					rawurlencode( $user->user_login ),
					'login'
				);

				/**
				 * Student name.
				 */
				$student_name = get_user_meta(
					$user_id,
					'_cf_student_name',
					true
				);

				if ( empty( $student_name ) ) {
					$student_name = $user->display_name;
				}

				/**
				 * Email subject.
				 */
				$subject = 'Your System Palace Student Account Has Been Approved';

				/**
				 * Email body.
				 */
				$message  = '<p>Hello ' .
					esc_html( $student_name ) .
					',</p>';

				$message .= '<p>';
				$message .= 'Good news! Your System Palace student account ';
				$message .= 'has been approved successfully.';
				$message .= '</p>';

				$message .= '<p>';
				$message .= 'Your student account is now active and you can ';
				$message .= 'access student pricing.';
				$message .= '</p>';

				$message .= '<p>';
				$message .= '<strong>Username:</strong> ' .
					esc_html( $student_email );
				$message .= '</p>';

				$message .= '<p>';
				$message .= 'Please click the button below to create your password:';
				$message .= '</p>';

				$message .= '<p>';

				$message .= '<a href="' .
					esc_url( $reset_url ) .
					'" style="display:inline-block;padding:12px 22px;background:#2271b1;color:#ffffff;text-decoration:none;border-radius:5px;">';

				$message .= 'Set Your Password';

				$message .= '</a>';

				$message .= '</p>';

				$message .= '<p>';
				$message .= 'After setting your password, you can log in using ';
				$message .= 'your email address and your new password.';
				$message .= '</p>';

				$message .= '<p>';
				$message .= 'Regards,<br>';
				$message .= 'System Palace';
				$message .= '</p>';

				/**
				 * Brevo / Sendinblue sender.
				 *
				 * This sender matches the working
				 * email configuration.
				 */
				$headers = array(
					'Content-Type: text/html; charset=UTF-8',
					'From: System Palace <contact@systempalace.com>',
					'Reply-To: contact@systempalace.com',
				);

				/**
				 * Send approval email.
				 */
				$sent = wp_mail(
					$student_email,
					$subject,
					$message,
					$headers
				);

				/**
				 * Email result.
				 */
				if ( $sent ) {

					update_user_meta(
						$user_id,
						CF_Student::APPROVAL_EMAIL_SENT_META,
						'1'
					);

					error_log(
						'CommerceFlow Student Approval Email Sent: User ID ' .
						$user_id .
						' | To: ' .
						$student_email
					);

				} else {

					error_log(
						'CommerceFlow Student Approval Email Failed: User ID ' .
						$user_id .
						' | To: ' .
						$student_email
					);
				}

			} else {

				error_log(
					'CommerceFlow Student Password Reset Key Error: ' .
					$key->get_error_message()
				);
			}
		}

		/**
		 * Redirect to approved students.
		 */
		wp_safe_redirect(
			admin_url(
				'admin.php?page=cf-student-applications&status=approved'
			)
		);

		exit;
	}

	/**
	 * Reject Student.
	 */
	public function reject_student() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Unauthorized.' );
		}

		$user_id = isset( $_GET['user_id'] )
			? absint( $_GET['user_id'] )
			: 0;

		if ( ! $user_id ) {
			wp_die( 'Invalid user.' );
		}

		check_admin_referer(
			'cf_reject_student_' . $user_id
		);

		update_user_meta(
			$user_id,
			CF_Student::STATUS_META,
			'rejected'
		);

		wp_safe_redirect(
			admin_url(
				'admin.php?page=cf-student-applications&status=rejected'
			)
		);

		exit;
	}
}