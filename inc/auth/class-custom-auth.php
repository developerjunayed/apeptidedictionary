<?php
/**
 * Custom Authentication Handler
 *
 * - Redirects wp-login.php → custom auth page
 * - Blocks non-admins from wp-admin (redirects to home)
 * - Hides the WP admin bar for subscribers
 * - Handles login / register / logout form POSTs
 * - Redirects to home (not dashboard) after login / registration
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Custom_Auth {

	/** Slug of the WP page that uses the Auth Portal template. */
	const AUTH_SLUG = 'auth';

	public static function init() {
		// ── URL overrides ──────────────────────────────────────────────────
		add_filter( 'login_url',          array( __CLASS__, 'filter_login_url'          ), 10, 3 );
		add_filter( 'register_url',       array( __CLASS__, 'filter_register_url'       ) );
		add_filter( 'logout_url',         array( __CLASS__, 'filter_logout_url'         ), 10, 2 );
		add_filter( 'lostpassword_url',   array( __CLASS__, 'filter_lostpassword_url'   ), 10, 2 );
		add_filter( 'lostpassword_redirect', array( __CLASS__, 'after_lostpassword_redirect' ) );

		// ── After-auth redirects ───────────────────────────────────────────
		add_filter( 'login_redirect',        array( __CLASS__, 'after_login_redirect'    ), 10, 3 );
		add_filter( 'registration_redirect', array( __CLASS__, 'after_register_redirect' ) );
		add_action( 'after_password_reset', array( __CLASS__, 'after_password_reset' ) );

		// ── Admin access ───────────────────────────────────────────────────
		add_action( 'admin_init',      array( __CLASS__, 'block_subscriber_admin' ) );
		add_filter( 'show_admin_bar',  array( __CLASS__, 'hide_admin_bar'         ) );

		// ── Form handlers (run early on init) ─────────────────────────────
		add_action( 'init', array( __CLASS__, 'handle_login'             ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_register'          ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_logout'            ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_verify_email'      ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_resend_verify'     ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_forgot_password'   ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_reset_password'    ), 1 );

		// ── Block login for unverified users ──────────────────────────────
		add_filter( 'authenticate', array( __CLASS__, 'block_unverified_login' ), 30, 3 );

		// ── Ensure WP registration is open (needed for our register form) ─
		add_filter( 'option_users_can_register', '__return_true' );

		// ── Suppress WordPress's default new-user password email ──────────
		// We send our own branded verification email instead.
		add_filter( 'wp_new_user_notification_email', array( __CLASS__, 'suppress_wp_user_email' ), 10, 3 );

		// ── Post-registration: send verification email ────────────────────
		add_action( 'user_register', array( __CLASS__, 'send_verification_email' ), 20 );
		add_action( 'user_register', array( __CLASS__, 'save_display_name'       ), 10 );
	}

	/* ── URL Helpers ─────────────────────────────────────────────────────── */

	/**
	 * Permalink of the custom auth page, with optional mode / redirect_to params.
	 * Resolves via PD_Theme_Pages settings if available.
	 *
	 * @param string $mode        'login' | 'register'
	 * @param string $redirect_to URL to redirect to after auth
	 * @return string
	 */
	public static function auth_url( $mode = 'login', $redirect_to = '' ) {
		if ( class_exists( 'PD_Theme_Pages' ) ) {
			$base = PD_Theme_Pages::auth_permalink();
		} else {
			$page = get_page_by_path( self::AUTH_SLUG );
			$base = $page ? get_permalink( $page ) : home_url( '/' . self::AUTH_SLUG . '/' );
		}

		$args = array();
		if ( 'register' === $mode ) {
			$args['mode'] = 'register';
		}
		if ( $redirect_to ) {
			$args['redirect_to'] = $redirect_to;
		}

		return $args ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * URL for the "Request a Protocol" CTA.
	 * Resolves via PD_Theme_Pages settings if available, then filterable.
	 *
	 * @return string
	 */
	public static function request_url() {
		if ( class_exists( 'PD_Theme_Pages' ) ) {
			$url = PD_Theme_Pages::request_protocol_permalink();
		} else {
			$url = home_url( '/request-protocol/' );
		}
		return apply_filters( 'pd_request_protocol_url', $url );
	}

	/* ── Filter callbacks ────────────────────────────────────────────────── */

	public static function filter_login_url( $login_url, $redirect, $force_reauth ) {
		$url = self::auth_url( 'login' );
		if ( $redirect ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url );
		}
		return $url;
	}

	public static function filter_register_url( $register_url ) {
		return self::auth_url( 'register' );
	}

	public static function filter_logout_url( $logout_url, $redirect ) {
		$redirect = $redirect ?: home_url( '/' );
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'      => 'logout',
					'redirect_to' => rawurlencode( $redirect ),
				),
				site_url( 'wp-login.php' )
			),
			'log-out'
		);
	}

	public static function filter_lostpassword_url( $url, $redirect ) {
		return add_query_arg( 'mode', 'forgotpassword', self::auth_url() );
	}

	public static function after_lostpassword_redirect( $redirect ) {
		return self::auth_url();
	}

	public static function after_password_reset( $user ) {
		// Called after WP processes a reset — nothing to do here (we handle our own reset).
	}

	/** Build the custom reset-password URL used in the set-password email. */
	public static function reset_password_url( string $key, string $login ): string {
		// Do NOT pre-encode — add_query_arg() handles encoding internally.
		return add_query_arg(
			array(
				'mode'  => 'resetpassword',
				'rp_key'   => $key,
				'rp_login' => $login,
			),
			self::auth_url()
		);
	}

	public static function after_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
		if ( is_wp_error( $user ) ) {
			return $redirect_to;
		}
		// Admins may go wherever they want; others go home (or requested destination).
		if ( user_can( $user, 'manage_options' ) ) {
			return $redirect_to ?: admin_url();
		}
		$safe = $requested_redirect_to && wp_validate_redirect( $requested_redirect_to )
			? $requested_redirect_to
			: home_url( '/' );
		return $safe;
	}

	public static function after_register_redirect( $redirect_to ) {
		return home_url( '/' );
	}

	/* ── Admin access control ────────────────────────────────────────────── */

	public static function block_subscriber_admin() {
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}
		// Only administrators (manage_options) may access wp-admin.
		if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}

	public static function hide_admin_bar( $show ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		// Admin bar only for administrators.
		return current_user_can( 'manage_options' ) ? $show : false;
	}

	/* ── Form handlers ───────────────────────────────────────────────────── */

	public static function handle_login() {
		if ( empty( $_POST['pd_login_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pd_login_nonce'] ) ), 'pd_login' ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_nonce', self::auth_url() ) );
			exit;
		}

		$username    = sanitize_user( wp_unslash( $_POST['log'] ?? '' ) );
		$password    = wp_unslash( $_POST['pwd'] ?? '' ); // password — intentionally not sanitized
		$remember    = ! empty( $_POST['rememberme'] );
		$redirect_to = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';

		$creds = array(
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		);

		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			wp_safe_redirect( add_query_arg( 'pd_error', rawurlencode( $code ), self::auth_url() ) );
			exit;
		}

		// Successful login.
		$go = ( $redirect_to && wp_validate_redirect( $redirect_to ) )
			? $redirect_to
			: home_url( '/' );

		if ( user_can( $user, 'manage_options' ) ) {
			$go = $redirect_to ?: admin_url();
		}

		wp_safe_redirect( $go );
		exit;
	}

	public static function handle_register() {
		if ( empty( $_POST['pd_register_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pd_register_nonce'] ) ), 'pd_register' ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_nonce', self::auth_url( 'register' ) ) );
			exit;
		}

		// Research-use agreement must be accepted.
		if ( empty( $_POST['pd_agree'] ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'agree_required', self::auth_url( 'register' ) ) );
			exit;
		}

		$username = sanitize_user( wp_unslash( $_POST['user_login'] ?? '' ) );
		$email    = sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) );

		// Derive username from email if blank.
		if ( ! $username && $email ) {
			$username = sanitize_user( strstr( $email, '@', true ) );
		}

		$result = register_new_user( $username, $email );

		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			wp_safe_redirect( add_query_arg( 'pd_error', rawurlencode( $code ), self::auth_url( 'register' ) ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pd_registered', '1', self::auth_url() ) );
		exit;
	}

	public static function handle_logout() {
		if ( empty( $_GET['action'] ) || 'logout' !== $_GET['action'] ) {
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'log-out' ) ) {
			return;
		}
		$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : home_url( '/' );
		wp_logout();
		wp_safe_redirect( $redirect_to );
		exit;
	}

	/**
	 * After a user registers via our form, update their display_name if provided.
	 *
	 * @param int $user_id New user ID.
	 */
	public static function save_display_name( $user_id ) {
		if ( empty( $_POST['pd_register_nonce'] ) ) {
			return;
		}
		$display_name = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
		if ( $display_name ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $display_name,
					'first_name'   => strstr( $display_name, ' ', true ) ?: $display_name,
					'last_name'    => strstr( $display_name, ' ' ) ? trim( strstr( $display_name, ' ' ) ) : '',
				)
			);
		}
	}

	/* ── Email verification ──────────────────────────────────────────────── */

	/**
	 * Redirect WP's default new-user notification email away so it is never
	 * delivered — we send our own branded verification email instead.
	 */
	public static function suppress_wp_user_email( $email, $user, $blogname ) {
		// Set 'to' to empty string so wp_mail silently discards it.
		$email['to'] = '';
		return $email;
	}

	/**
	 * Generates a token, stores it, and sends the verification email.
	 * Called via user_register hook and also manually on resend.
	 */
	public static function send_verification_email( int $user_id ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) return;

		// Admins skip verification.
		if ( user_can( $user_id, 'manage_options' ) ) {
			update_user_meta( $user_id, '_pd_email_verified', 1 );
			return;
		}

		$token   = wp_generate_password( 48, false, false );
		$expires = time() + DAY_IN_SECONDS; // 24-hour window
		update_user_meta( $user_id, '_pd_verify_token',   $token );
		update_user_meta( $user_id, '_pd_verify_expires', $expires );
		update_user_meta( $user_id, '_pd_email_verified', 0 );

		// The verification link goes to the auth page with the token params.
		$verify_url = add_query_arg(
			array(
				'pd_action' => 'verify',
				'token'     => $token,
				'uid'       => $user_id,
			),
			self::auth_url()
		);

		$site_name = get_bloginfo( 'name' );
		$name      = $user->display_name ?: $user->user_login;
		$extra     = array(
			'{{user_name}}'  => $name,
			'{{user_email}}' => $user->user_email,
			'{{verify_url}}' => $verify_url,
		);

		if ( function_exists( 'pd_email_settings' ) && function_exists( 'pd_replace_placeholders' ) ) {
			$s          = pd_email_settings();
			$subject    = pd_replace_placeholders( $s['verify_subject'], $extra );
			$plain      = pd_replace_placeholders( $s['verify_body'],    $extra );
			$body_html  = pd_replace_placeholders( $s['verify_body'],    $extra, true );
		} else {
			$subject   = sprintf( '[%s] Please verify your email address', $site_name );
			$plain     = sprintf( "Hi %s,\n\nVerify here: %s\n\n— The %s Team", $name, $verify_url, $site_name );
			$body_html = esc_html( $plain );
		}

		// ── HTML body ─────────────────────────────────────────────────────
		$inner_html = '
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#1e293b;">Confirm your email address</p>
<p style="margin:0 0 20px;color:#64748b;font-size:13px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;">' . esc_html( $site_name ) . ' — Researcher Portal</p>
<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">Hi <strong>' . esc_html( $name ) . '</strong>,</p>'
. '<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">' . wp_kses_post( nl2br( $body_html ) ) . '</p>'
. '<p style="margin:0 0 4px;color:#64748b;font-size:13px;text-align:center;">This link expires in <strong>24&nbsp;hours</strong>.</p>'
. ( function_exists( 'pd_email_button' ) ? pd_email_button( $verify_url, 'Verify my email address' ) : '<p><a href="' . esc_url( $verify_url ) . '">' . esc_url( $verify_url ) . '</a></p>' )
. '<p style="margin:16px 0 0;color:#94a3b8;font-size:12px;line-height:1.6;">If the button does not work, copy and paste this URL:<br><a href="' . esc_url( $verify_url ) . '" style="color:#3498db;word-break:break-all;">' . esc_url( $verify_url ) . '</a></p>';

		$footer_note = '<p style="margin:0;font-size:12px;">You received this because someone registered with this address on <a href="' . esc_url( home_url() ) . '" style="color:#1a7a4e;">' . esc_html( $site_name ) . '</a>.</p>';

		if ( function_exists( 'pd_send_mail' ) && function_exists( 'pd_email_html_template' ) ) {
			pd_send_mail( $user->user_email, $subject, $plain, 'system', pd_email_html_template( $subject, $inner_html, $footer_note ) );
		} else {
			wp_mail( $user->user_email, $subject, $plain );
		}
	}

	/**
	 * Handles ?pd_action=verify&token=TOKEN&uid=UID
	 */
	public static function handle_verify_email(): void {
		if ( empty( $_GET['pd_action'] ) || 'verify' !== $_GET['pd_action'] ) return;

		$token  = sanitize_text_field( $_GET['token'] ?? '' );
		$uid    = absint( $_GET['uid'] ?? 0 );

		if ( ! $token || ! $uid ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_verification', self::auth_url() ) );
			exit;
		}

		$stored_token   = get_user_meta( $uid, '_pd_verify_token',   true );
		$stored_expires = (int) get_user_meta( $uid, '_pd_verify_expires', true );

		if ( $stored_token !== $token ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_verification', self::auth_url() ) );
			exit;
		}

		if ( time() > $stored_expires ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'verification_expired', self::auth_url( 'register', '' ) ) );
			exit;
		}

		// Mark verified.
		update_user_meta( $uid, '_pd_email_verified', 1 );
		delete_user_meta( $uid, '_pd_verify_token' );
		delete_user_meta( $uid, '_pd_verify_expires' );

		// Send a password-setup email so the user can actually log in.
		$user = get_userdata( $uid );
		if ( $user ) {
			self::send_password_setup_email( $user );
		}

		wp_safe_redirect( add_query_arg( array( 'pd_verified' => '1', 'pd_pw_sent' => '1' ), self::auth_url() ) );
		exit;
	}

	/**
	 * Generates a WP password-reset key and sends a branded "Set your password" email.
	 */
	public static function send_password_setup_email( \WP_User $user, string $key = '' ): void {
		if ( ! $key ) {
			$key = get_password_reset_key( $user );
		}
		if ( is_wp_error( $key ) ) {
			return;
		}

		$reset_url = self::reset_password_url( $key, $user->user_login );
		$site_name = get_bloginfo( 'name' );
		$name      = $user->display_name ?: $user->user_login;
		$extra     = array(
			'{{user_name}}'  => $name,
			'{{user_email}}' => $user->user_email,
			'{{reset_url}}'  => $reset_url,
		);

		if ( function_exists( 'pd_email_settings' ) && function_exists( 'pd_replace_placeholders' ) ) {
			$s         = pd_email_settings();
			$subject   = pd_replace_placeholders( $s['password_setup_subject'], $extra );
			$plain     = pd_replace_placeholders( $s['password_setup_body'],    $extra );
			$body_html = pd_replace_placeholders( $s['password_setup_body'],    $extra, true );
		} else {
			$subject   = sprintf( '[%s] Set your password', $site_name );
			$plain     = sprintf( "Hi %s,\n\nSet your password: %s\n\nThis link expires in 24 hours.\n\n— The %s Team", $name, $reset_url, $site_name );
			$body_html = esc_html( $plain );
		}

		$inner_html = '
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#1e293b;">Set your password</p>
<p style="margin:0 0 20px;color:#64748b;font-size:13px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;">' . esc_html( $site_name ) . ' — Researcher Portal</p>
<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">Hi <strong>' . esc_html( $name ) . '</strong>,</p>'
		. '<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">' . wp_kses_post( nl2br( $body_html ) ) . '</p>'
		. '<p style="margin:0 0 4px;color:#64748b;font-size:13px;text-align:center;">This link expires in <strong>24&nbsp;hours</strong>.</p>'
		. ( function_exists( 'pd_email_button' ) ? pd_email_button( $reset_url, 'Set my password' ) : '<p><a href="' . esc_url( $reset_url ) . '">' . esc_url( $reset_url ) . '</a></p>' )
		. '<p style="margin:16px 0 0;color:#94a3b8;font-size:12px;line-height:1.6;">If the button does not work, copy and paste this URL:<br><a href="' . esc_url( $reset_url ) . '" style="color:#3498db;word-break:break-all;">' . esc_url( $reset_url ) . '</a></p>';

		$footer_note = '<p style="margin:0;font-size:12px;">You received this because your email was just verified on <a href="' . esc_url( home_url() ) . '" style="color:#1a7a4e;">' . esc_html( $site_name ) . '</a>.</p>';

		if ( function_exists( 'pd_send_mail' ) && function_exists( 'pd_email_html_template' ) ) {
			pd_send_mail( $user->user_email, $subject, $plain, 'system', pd_email_html_template( $subject, $inner_html, $footer_note ) );
		} else {
			wp_mail( $user->user_email, $subject, $plain );
		}
	}

	/**
	 * Handles resend verification: ?pd_action=resend_verify&uid=UID&nonce=NONCE
	 */
	public static function handle_resend_verify(): void {
		if ( empty( $_GET['pd_action'] ) || 'resend_verify' !== $_GET['pd_action'] ) return;

		$uid   = absint( $_GET['uid'] ?? 0 );
		$nonce = sanitize_text_field( $_GET['nonce'] ?? '' );

		if ( ! $uid || ! wp_verify_nonce( $nonce, 'pd_resend_' . $uid ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_nonce', self::auth_url() ) );
			exit;
		}

		self::send_verification_email( $uid );
		wp_safe_redirect( add_query_arg( 'pd_resent', '1', self::auth_url() ) );
		exit;
	}

	/**
	 * Generates a resend-verification URL for a given user.
	 */
	public static function resend_url( int $user_id ): string {
		return add_query_arg( array(
			'pd_action' => 'resend_verify',
			'uid'       => $user_id,
			'nonce'     => wp_create_nonce( 'pd_resend_' . $user_id ),
		), self::auth_url() );
	}

	/* ── Forgot / Reset password handlers ───────────────────────────────── */

	/**
	 * Handles the "Forgot password" form submission: sends WP reset email.
	 */
	public static function handle_forgot_password(): void {
		if ( empty( $_POST['pd_forgot_nonce'] ) ) return;
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pd_forgot_nonce'] ) ), 'pd_forgot' ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_nonce', add_query_arg( 'mode', 'forgotpassword', self::auth_url() ) ) );
			exit;
		}

		$email_or_login = sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) );
		if ( ! $email_or_login ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'empty_username', add_query_arg( 'mode', 'forgotpassword', self::auth_url() ) ) );
			exit;
		}

		$user = is_email( $email_or_login )
			? get_user_by( 'email', $email_or_login )
			: get_user_by( 'login', $email_or_login );

		if ( ! $user ) {
			// Return a generic success message to avoid user enumeration.
			wp_safe_redirect( add_query_arg( 'pd_forgot_sent', '1', add_query_arg( 'mode', 'forgotpassword', self::auth_url() ) ) );
			exit;
		}

		$key = get_password_reset_key( $user );
		if ( ! is_wp_error( $key ) ) {
			self::send_forgot_password_email( $user, $key );
		}

		wp_safe_redirect( add_query_arg( 'pd_forgot_sent', '1', add_query_arg( 'mode', 'forgotpassword', self::auth_url() ) ) );
		exit;
	}

	/**
	 * Sends a "reset your password" email using the configurable forgot_subject/forgot_body template.
	 */
	public static function send_forgot_password_email( \WP_User $user, string $key ): void {
		$reset_url = self::reset_password_url( $key, $user->user_login );
		$site_name = get_bloginfo( 'name' );
		$name      = $user->display_name ?: $user->user_login;
		$extra     = array(
			'{{user_name}}'  => $name,
			'{{user_email}}' => $user->user_email,
			'{{reset_url}}'  => $reset_url,
		);

		if ( function_exists( 'pd_email_settings' ) && function_exists( 'pd_replace_placeholders' ) ) {
			$s         = pd_email_settings();
			$subject   = pd_replace_placeholders( $s['forgot_subject'], $extra );
			$plain     = pd_replace_placeholders( $s['forgot_body'],    $extra );
			$body_html = pd_replace_placeholders( $s['forgot_body'],    $extra, true );
		} else {
			$subject   = sprintf( '[%s] Reset your password', $site_name );
			$plain     = sprintf( "Hi %s,\n\nReset your password: %s\n\nThis link expires in 24 hours.\n\n— The %s Team", $name, $reset_url, $site_name );
			$body_html = esc_html( $plain );
		}

		$inner_html = '
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#1e293b;">Reset your password</p>
<p style="margin:0 0 20px;color:#64748b;font-size:13px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;">' . esc_html( $site_name ) . ' — Researcher Portal</p>
<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">Hi <strong>' . esc_html( $name ) . '</strong>,</p>'
		. '<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">' . wp_kses_post( nl2br( $body_html ) ) . '</p>'
		. '<p style="margin:0 0 4px;color:#64748b;font-size:13px;text-align:center;">This link expires in <strong>24&nbsp;hours</strong>.</p>'
		. ( function_exists( 'pd_email_button' ) ? pd_email_button( $reset_url, 'Reset my password' ) : '<p><a href="' . esc_url( $reset_url ) . '">' . esc_url( $reset_url ) . '</a></p>' )
		. '<p style="margin:16px 0 0;color:#94a3b8;font-size:12px;line-height:1.6;">If the button does not work, copy and paste this URL:<br><a href="' . esc_url( $reset_url ) . '" style="color:#3498db;word-break:break-all;">' . esc_url( $reset_url ) . '</a></p>';

		$footer_note = '<p style="margin:0;font-size:12px;">If you did not request a reset, ignore this email. Your account is safe.</p>';

		if ( function_exists( 'pd_send_mail' ) && function_exists( 'pd_email_html_template' ) ) {
			pd_send_mail( $user->user_email, $subject, $plain, 'system', pd_email_html_template( $subject, $inner_html, $footer_note ) );
		} else {
			wp_mail( $user->user_email, $subject, $plain );
		}
	}

	/**
	 * Handles the "Set new password" form submission.
	 */
	public static function handle_reset_password(): void {
		if ( empty( $_POST['pd_reset_nonce'] ) ) return;
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pd_reset_nonce'] ) ), 'pd_reset' ) ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_nonce', self::auth_url() ) );
			exit;
		}

		$key      = wp_unslash( $_POST['rp_key']   ?? '' ); // raw — reset keys contain special chars // phpcs:ignore
		$login    = sanitize_user( wp_unslash( $_POST['rp_login'] ?? '' ) );
		$pass1    = wp_unslash( $_POST['pass1'] ?? '' );
		$pass2    = wp_unslash( $_POST['pass2'] ?? '' );

		if ( ! $key || ! $login ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'invalid_reset_key', self::auth_url() ) );
			exit;
		}

		if ( $pass1 !== $pass2 ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'password_mismatch', self::reset_password_url( $key, $login ) ) );
			exit;
		}

		if ( strlen( $pass1 ) < 8 ) {
			wp_safe_redirect( add_query_arg( 'pd_error', 'password_too_short', self::reset_password_url( $key, $login ) ) );
			exit;
		}

		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			wp_safe_redirect( add_query_arg( 'pd_error',
				'expired_key' === $code ? 'reset_key_expired' : 'invalid_reset_key',
				self::auth_url() ) );
			exit;
		}

		// Set the new password and auto-sign the user in.
		reset_password( $user, $pass1 );

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, false );

		wp_safe_redirect( add_query_arg( 'pd_password_set', '1', self::auth_url() ) );
		exit;
	}

	/**
	 * Blocks login for users who have not verified their email.
	 * Hooked into 'authenticate' at priority 30.
	 */
	public static function block_unverified_login( $user, $username, $password ) {
		if ( ! ( $user instanceof WP_User ) ) return $user;

		// Admins are never blocked.
		if ( $user->has_cap( 'manage_options' ) ) return $user;

		$verified = (int) get_user_meta( $user->ID, '_pd_email_verified', true );
		if ( $verified ) return $user; // All good.

		// Not verified — build resend URL and return error.
		$resend_url = self::resend_url( $user->ID );
		return new WP_Error(
			'email_not_verified',
			sprintf(
				'<strong>%s</strong><br>%s <a href="%s">%s</a>',
				esc_html__( 'Email not verified.', 'peptide-dictionary' ),
				esc_html__( 'Please check your inbox for the verification link.', 'peptide-dictionary' ),
				esc_url( $resend_url ),
				esc_html__( 'Resend verification email.', 'peptide-dictionary' )
			)
		);
	}
}

PD_Custom_Auth::init();
