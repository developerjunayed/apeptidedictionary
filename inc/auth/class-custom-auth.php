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
		add_filter( 'login_url',    array( __CLASS__, 'filter_login_url'    ), 10, 3 );
		add_filter( 'register_url', array( __CLASS__, 'filter_register_url' ) );
		add_filter( 'logout_url',   array( __CLASS__, 'filter_logout_url'   ), 10, 2 );

		// ── After-auth redirects ───────────────────────────────────────────
		add_filter( 'login_redirect',        array( __CLASS__, 'after_login_redirect'    ), 10, 3 );
		add_filter( 'registration_redirect', array( __CLASS__, 'after_register_redirect' ) );

		// ── Admin access ───────────────────────────────────────────────────
		add_action( 'admin_init',      array( __CLASS__, 'block_subscriber_admin' ) );
		add_filter( 'show_admin_bar',  array( __CLASS__, 'hide_admin_bar'         ) );

		// ── Form handlers (run early on init) ─────────────────────────────
		add_action( 'init', array( __CLASS__, 'handle_login'    ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_register' ), 1 );
		add_action( 'init', array( __CLASS__, 'handle_logout'   ), 1 );

		// ── Ensure WP registration is open (needed for our register form) ─
		add_filter( 'option_users_can_register', '__return_true' );

		// ── Save display name after registration ──────────────────────────
		add_action( 'user_register', array( __CLASS__, 'save_display_name' ) );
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
		// Keep WP's nonce-protected logout URL; just change the redirect.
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
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}

	public static function hide_admin_bar( $show ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return current_user_can( 'edit_posts' ) ? $show : false;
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
}

PD_Custom_Auth::init();
