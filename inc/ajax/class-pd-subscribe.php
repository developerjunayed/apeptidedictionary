<?php
/**
 * Email Subscribe AJAX Handler
 *
 * Stores subscribers in the `pd_subscribers` option (JSON array) and
 * sends a notification e-mail to the site admin.
 *
 * Front-end posts to admin-ajax.php with:
 *   action  = pd_subscribe
 *   email   = researcher@example.com
 *   nonce   = (pd_subscribe_nonce)
 *
 * Returns JSON: { success: true|false, message: '...' }
 *
 * Admin can view subscribers at Tools → Subscribers or export via the
 * helper function pd_export_subscribers_url().
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Subscribe {

	const OPTION_KEY  = 'pd_subscribers';
	const NONCE_KEY   = 'pd_subscribe_nonce';
	const ACTION      = 'pd_subscribe';

	public static function init(): void {
		add_action( 'wp_ajax_'        . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'localize' ) );
	}

	/* ── Localize nonce for front-end ────────────────────────────────────── */

	public static function localize(): void {
		wp_add_inline_script(
			'peptide-dictionary-navigation',
			'window.pdSubscribe = ' . wp_json_encode( array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_KEY ),
				'action'  => self::ACTION,
			) ) . ';',
			'before'
		);
	}

	/* ── AJAX handler ────────────────────────────────────────────────────── */

	public static function handle(): void {
		check_ajax_referer( self::NONCE_KEY, 'nonce' );

		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'peptide-dictionary' ) ) );
		}

		$subscribers = self::get_all();

		// Check duplicate.
		foreach ( $subscribers as $sub ) {
			if ( $sub['email'] === $email ) {
				wp_send_json_success( array( 'message' => __( 'You are already subscribed!', 'peptide-dictionary' ) ) );
			}
		}

		// Store.
		$subscribers[] = array(
			'id'        => uniqid( 'sub_', true ),
			'email'     => $email,
			'date'      => current_time( 'mysql' ),
			'ip'        => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
			'confirmed' => false,
			'status'    => 'active',
		);
		update_option( self::OPTION_KEY, $subscribers, false );

		// Load email settings (use pd_email_settings() if available, otherwise fallback).
		if ( function_exists( 'pd_email_settings' ) && function_exists( 'pd_send_mail' ) && function_exists( 'pd_replace_placeholders' ) ) {
			$settings  = pd_email_settings();
			$site_name = get_bloginfo( 'name' );
			$extra     = array( '{{subscriber_email}}' => $email );

			// 1. Branded confirmation email to subscriber.
			$confirm_subject = pd_replace_placeholders( $settings['confirm_subject'], $extra );
			$confirm_plain   = pd_replace_placeholders( $settings['confirm_body'],    $extra );
			$confirm_html    = pd_replace_placeholders( $settings['confirm_body'],    $extra, true );

			$html_body = null;
			if ( function_exists( 'pd_email_html_template' ) && function_exists( 'pd_email_button' ) ) {
				$inner = '
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#1e293b;">You\'re subscribed!</p>
<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">'
				. wp_kses_post( nl2br( $confirm_html ) )
				. '</p>'
				. pd_email_button( home_url( '/' ), 'Browse protocols →' );
				$html_body = pd_email_html_template( $confirm_subject, $inner );
			}

			pd_send_mail( $email, $confirm_subject, $confirm_plain, 'system', $html_body ?? '' );

			// Mark confirmed after sending.
			$all = self::get_all();
			foreach ( $all as &$s ) {
				if ( $s['email'] === $email ) { $s['confirmed'] = true; break; }
			}
			unset( $s );
			update_option( self::OPTION_KEY, $all, false );

			// 2. Admin notification (plain text is fine here).
			$notify_subject = pd_replace_placeholders( $settings['notify_subject'], $extra );
			$notify_body    = pd_replace_placeholders( $settings['notify_body'],    $extra );
			pd_send_mail( $settings['from_email'], $notify_subject, $notify_body, 'system' );
		} else {
			// Fallback simple mail.
			wp_mail(
				get_option( 'admin_email' ),
				sprintf( '[%s] New Research Subscriber', get_bloginfo( 'name' ) ),
				sprintf( "New subscriber: %s\nDate: %s", $email, current_time( 'mysql' ) )
			);
		}

		wp_send_json_success( array( 'message' => __( 'Thank you! You are subscribed. Check your email for a confirmation.', 'peptide-dictionary' ) ) );
	}

	/* ── Admin subscribers page ──────────────────────────────────────────── */

	public static function admin_page(): void {
		add_submenu_page(
			'tools.php',
			__( 'Subscribers', 'peptide-dictionary' ),
			__( 'PD Subscribers', 'peptide-dictionary' ),
			'manage_options',
			'pd-subscribers',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function render_admin_page(): void {
		$subscribers = self::get_all();

		// Handle CSV export.
		if ( isset( $_GET['export'] ) && check_admin_referer( 'pd_export_subs' ) ) {
			self::export_csv( $subscribers );
			return;
		}

		// Handle delete all.
		if ( isset( $_POST['delete_all'] ) && check_admin_referer( 'pd_delete_subs' ) ) {
			delete_option( self::OPTION_KEY );
			$subscribers = array();
		}

		$export_url = wp_nonce_url( admin_url( 'tools.php?page=pd-subscribers&export=1' ), 'pd_export_subs' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Research Subscribers', 'peptide-dictionary' ); ?>
				<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action">
					<?php esc_html_e( 'Export CSV', 'peptide-dictionary' ); ?>
				</a>
			</h1>
			<p><?php printf( esc_html__( '%d subscriber(s) total.', 'peptide-dictionary' ), count( $subscribers ) ); ?></p>

			<?php if ( ! empty( $subscribers ) ) : ?>
			<table class="widefat striped fixed">
				<thead>
					<tr>
						<th><?php esc_html_e( '#', 'peptide-dictionary' ); ?></th>
						<th><?php esc_html_e( 'Email', 'peptide-dictionary' ); ?></th>
						<th><?php esc_html_e( 'Date', 'peptide-dictionary' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $subscribers as $i => $sub ) : ?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td><?php echo esc_html( $sub['email'] ); ?></td>
						<td><?php echo esc_html( $sub['date'] ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<form method="post" style="margin-top:20px;" onsubmit="return confirm('Delete all subscribers?')">
				<?php wp_nonce_field( 'pd_delete_subs' ); ?>
				<button name="delete_all" class="button button-secondary" style="color:#d63638; border-color:#d63638;">
					<?php esc_html_e( 'Delete All Subscribers', 'peptide-dictionary' ); ?>
				</button>
			</form>
			<?php else : ?>
			<p><?php esc_html_e( 'No subscribers yet.', 'peptide-dictionary' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ── CSV export ──────────────────────────────────────────────────────── */

	private static function export_csv( array $subscribers ): void {
		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="pd-subscribers-' . date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Email', 'Date' ) );
		foreach ( $subscribers as $sub ) {
			fputcsv( $out, array( $sub['email'], $sub['date'] ) );
		}
		fclose( $out );
		exit;
	}

	/* ── Get all subscribers ─────────────────────────────────────────────── */

	public static function get_all(): array {
		$data = get_option( self::OPTION_KEY, array() );
		return is_array( $data ) ? $data : array();
	}
}
