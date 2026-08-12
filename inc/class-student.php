<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Student {

	/**
	 * Student status meta key.
	 */
	const STATUS_META = '_cf_student_status';

	/**
	 * Approval email sent meta key.
	 */
	const APPROVAL_EMAIL_SENT_META = '_cf_student_approval_email_sent';

	/**
	 * Elementor Form Name.
	 */
	const FORM_NAME = 'Student Verification';

	/**
	 * Constructor.
	 */
	public function __construct() {

		add_action(
			'show_user_profile',
			array( $this, 'student_status_field' )
		);

		add_action(
			'edit_user_profile',
			array( $this, 'student_status_field' )
		);

		add_action(
			'personal_options_update',
			array( $this, 'save_student_status' )
		);

		add_action(
			'edit_user_profile_update',
			array( $this, 'save_student_status' )
		);

		add_action(
			'elementor_pro/forms/new_record',
			array( $this, 'handle_elementor_submission' ),
			10,
			2
		);

	}

	/**
	 * Handle Elementor Student Form.
	 */
	public function handle_elementor_submission(
		$record,
		$ajax_handler
	) {

		$form_name = $record->get_form_settings( 'form_name' );

		if ( self::FORM_NAME !== $form_name ) {
			return;
		}

		$fields = $record->get( 'fields' );

		$name = '';

		if ( isset( $fields['name']['value'] ) ) {
			$name = sanitize_text_field(
				$fields['name']['value']
			);
		}

		$mobile = '';

		if ( isset( $fields['number']['value'] ) ) {
			$mobile = sanitize_text_field(
				$fields['number']['value']
			);
		}

		$email = '';

		if ( isset( $fields['email']['value'] ) ) {
			$email = sanitize_email(
				$fields['email']['value']
			);
		}

		$institution = '';

		if ( isset( $fields['institution']['value'] ) ) {
			$institution = sanitize_text_field(
				$fields['institution']['value']
			);
		}

		$department = '';

		if ( isset( $fields['department']['value'] ) ) {
			$department = sanitize_text_field(
				$fields['department']['value']
			);
		}

		$student_id = '';

		if ( isset( $fields['student_id']['value'] ) ) {
			$student_id = sanitize_text_field(
				$fields['student_id']['value']
			);
		}

		$student_id_card = '';

		if ( isset( $fields['student_id_card']['value'] ) ) {

			$upload_value = $fields['student_id_card']['value'];

			if ( is_array( $upload_value ) ) {
				$upload_value = reset( $upload_value );
			}

			if ( is_string( $upload_value ) ) {
				$student_id_card = esc_url_raw(
					$upload_value
				);
			}

		}

		if (
			empty( $email ) ||
			! is_email( $email )
		) {
			return;
		}

		$user = get_user_by(
			'email',
			$email
		);

		/**
		 * Create new user.
		 */
		if ( ! $user ) {

			$username = sanitize_user(
				current(
					explode( '@', $email )
				),
				true
			);

			if ( username_exists( $username ) ) {

				$username .= wp_rand(
					100,
					9999
				);

			}

			$password = wp_generate_password(
				20,
				true,
				true
			);

			$user_id = wp_insert_user(
				array(
					'user_login' => $username,
					'user_pass'  => $password,
					'user_email' => $email,
					'first_name' => $name,
					'role'       => 'customer',
				)
			);

			if ( is_wp_error( $user_id ) ) {

				error_log(
					'CommerceFlow Student User Creation Error: ' .
					$user_id->get_error_message()
				);

				return;
			}

		} else {

			$user_id = $user->ID;

		}

		update_user_meta(
			$user_id,
			'_cf_student_name',
			$name
		);

		update_user_meta(
			$user_id,
			'_cf_student_mobile',
			$mobile
		);

		update_user_meta(
			$user_id,
			'_cf_student_institution',
			$institution
		);

		update_user_meta(
			$user_id,
			'_cf_student_department',
			$department
		);

		update_user_meta(
			$user_id,
			'_cf_student_id',
			$student_id
		);

		if ( ! empty( $student_id_card ) ) {

			update_user_meta(
				$user_id,
				'_cf_student_id_card',
				$student_id_card
			);

		}

		/**
		 * New application = Pending.
		 */
		update_user_meta(
			$user_id,
			self::STATUS_META,
			'pending'
		);

		/**
		 * Allow approval email again.
		 */
		delete_user_meta(
			$user_id,
			self::APPROVAL_EMAIL_SENT_META
		);

		error_log(
			'CommerceFlow Student Application: User ID ' .
			$user_id .
			' | ID Card: ' .
			$student_id_card
		);

	}

	/**
	 * Student Status Field.
	 */
	public function student_status_field( $user ) {

		$status = get_user_meta(
			$user->ID,
			self::STATUS_META,
			true
		);

		if ( empty( $status ) ) {
			$status = 'pending';
		}

		?>

		<h2>CommerceFlow Student</h2>

		<table class="form-table">

			<tr>

				<th>
					<label for="cf_student_status">
						Student Status
					</label>
				</th>

				<td>

					<select
						name="cf_student_status"
						id="cf_student_status"
					>

						<option
							value="pending"
							<?php selected( $status, 'pending' ); ?>
						>
							Pending
						</option>

						<option
							value="approved"
							<?php selected( $status, 'approved' ); ?>
						>
							Approved
						</option>

						<option
							value="rejected"
							<?php selected( $status, 'rejected' ); ?>
						>
							Rejected
						</option>

					</select>

					<p class="description">
						CommerceFlow student verification status.
					</p>

				</td>

			</tr>

		</table>

		<?php
	}

	/**
	 * Save Student Status.
	 */
	public function save_student_status( $user_id ) {

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( ! isset( $_POST['cf_student_status'] ) ) {
			return;
		}

		$status = sanitize_text_field(
			wp_unslash(
				$_POST['cf_student_status']
			)
		);

		$allowed_statuses = array(
			'pending',
			'approved',
			'rejected',
		);

		if (
			! in_array(
				$status,
				$allowed_statuses,
				true
			)
		) {
			return;
		}

		update_user_meta(
			$user_id,
			self::STATUS_META,
			$status
		);

		/**
		 * Approved.
		 */
		if ( 'approved' === $status ) {

			$user = new WP_User( $user_id );

			if ( $user->exists() ) {
				$user->set_role( 'student' );
			}

			$email_sent = get_user_meta(
				$user_id,
				self::APPROVAL_EMAIL_SENT_META,
				true
			);

			if ( '1' !== $email_sent ) {

				$this->send_student_approval_email(
					$user_id
				);

			}

		}

		/**
		 * Rejected.
		 */
		if ( 'rejected' === $status ) {

			$user = new WP_User( $user_id );

			if ( $user->exists() ) {
				$user->set_role( 'customer' );
			}

			delete_user_meta(
				$user_id,
				self::APPROVAL_EMAIL_SENT_META
			);

		}

	}

	/**
	 * Send Student Approval Email.
	 *
	 * Public because CF_Student_Admin
	 * also uses this method.
	 */
	public function send_student_approval_email( $user_id ) {

		$user = get_userdata( $user_id );

		if (
			! $user ||
			empty( $user->user_email )
		) {
			return false;
		}

		/**
		 * Generate unique password reset key.
		 */
		$key = get_password_reset_key( $user );

		if ( is_wp_error( $key ) ) {

			error_log(
				'CommerceFlow Student Password Reset Key Error: ' .
				$key->get_error_message()
			);

			return false;
		}

		/**
		 * Password setup URL.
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

		$student_name = sanitize_text_field(
			$student_name
		);

		/**
		 * Email subject.
		 */
		$subject = 'Your System Palace Student Account Has Been Approved';

		/**
		 * HTML Email.
		 */
		$message  = '<html><body>';

		$message .= '<p>Hello ' .
			esc_html( $student_name ) .
			',</p>';

		$message .= '<p>';
		$message .= 'Good news! Your student verification has been approved.';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'Your System Palace student account is now active ';
		$message .= 'and you can access student pricing.';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'Your username/email is: ';
		$message .= '<strong>' .
			esc_html( $user->user_email ) .
			'</strong>';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'Please click the button below to create your password ';
		$message .= 'and activate your account login.';
		$message .= '</p>';

		$message .= '<p>';
		$message .= '<a href="' .
			esc_url( $reset_url ) .
			'" style="display:inline-block;padding:12px 22px;background:#2271b1;color:#ffffff;text-decoration:none;border-radius:5px;">';
		$message .= 'Set Your Password';
		$message .= '</a>';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'If the button does not work, copy and paste the following link into your browser:';
		$message .= '</p>';

		$message .= '<p>';
		$message .= '<a href="' .
			esc_url( $reset_url ) .
			'">' .
			esc_html( $reset_url ) .
			'</a>';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'After creating your password, you can log in using your email address and your new password.';
		$message .= '</p>';

		$message .= '<p>';
		$message .= 'Regards,<br>';
		$message .= 'System Palace';
		$message .= '</p>';

		$message .= '</body></html>';

		/**
		 * Send email.
		 */
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);

		$sent = wp_mail(
			$user->user_email,
			$subject,
			$message,
			$headers
		);

		if ( $sent ) {

			update_user_meta(
				$user_id,
				self::APPROVAL_EMAIL_SENT_META,
				'1'
			);

			error_log(
				'CommerceFlow Student Approval Email Sent: User ID ' .
				$user_id
			);

			return true;
		}

		error_log(
			'CommerceFlow Student Approval Email Failed: User ID ' .
			$user_id
		);

		return false;
	}

	/**
	 * Check Approved Student.
	 */
	public function is_approved_student( $user_id = 0 ) {

		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( ! $user_id ) {
			return false;
		}

		return 'approved' === get_user_meta(
			$user_id,
			self::STATUS_META,
			true
		);

	}

	/**
	 * Check Student Price Access.
	 */
	public function can_use_student_price() {

		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user = wp_get_current_user();

		if (
			! $user ||
			! $user->exists()
		) {
			return false;
		}

		if (
			! in_array(
				'student',
				(array) $user->roles,
				true
			)
		) {
			return false;
		}

		if (
			! $this->is_approved_student(
				$user->ID
			)
		) {
			return false;
		}

		return true;
	}

}