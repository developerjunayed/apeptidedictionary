<?php
/**
 * Peptide Dictionary — Subscriber Management Admin
 *
 * Registers a full-featured "Subscribers" page under the PD admin menu with:
 *   - WP_List_Table listing all subscribers (sortable, searchable, bulk-actionable)
 *   - Individual subscriber view with full sent-email log, clear-log, delete buttons
 *   - Compose window for sending an email to one or multiple subscribers
 *   - Email Settings tab (from address, BCC, confirmation template, admin alert template)
 *
 * Data structures (all in wp_options):
 *   pd_subscribers        array  [ { id, email, date, ip, confirmed, status } ]
 *   pd_email_log          array  { "email@x.com": [ { subject, message, date, sent_by } ] }
 *   pd_email_settings     array  { from_name, from_email, bcc, reply_to,
 *                                  confirm_subject, confirm_body,
 *                                  notify_subject, notify_body }
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ── Small helpers ──────────────────────────────────────────────────────── */

function pd_sub_get_all(): array {
	$data = get_option( 'pd_subscribers', array() );
	return is_array( $data ) ? $data : array();
}

function pd_sub_save_all( array $list ): void {
	update_option( 'pd_subscribers', array_values( $list ), false );
}

function pd_sub_find( string $email ): ?array {
	foreach ( pd_sub_get_all() as $s ) {
		if ( $s['email'] === $email ) return $s;
	}
	return null;
}

function pd_email_settings(): array {
	$site = get_bloginfo( 'name' );
	$defaults = array(
		// ── Sender identity ───────────────────────────────────────────────
		'from_name'              => $site,
		'from_email'             => get_option( 'admin_email' ),
		'bcc'                    => '',
		'reply_to'               => '',

		// ── Subscriber newsletter emails ──────────────────────────────────
		'confirm_subject'        => 'You are now subscribed to ' . $site,
		'confirm_body'           => "Hi,\n\nThank you for subscribing to {{site_name}}! You will now receive notifications about new peptide protocols and research guides.\n\nStay curious,\nThe {{site_name}} Team\n\n{{site_url}}",
		'notify_subject'         => '[{{site_name}}] New Research Subscriber',
		'notify_body'            => "A new subscriber just signed up:\n\nEmail: {{subscriber_email}}\nDate:  {{date}}\n\nView all subscribers: {{subscribers_url}}",

		// ── Auth: email verification ──────────────────────────────────────
		'verify_subject'         => '[{{site_name}}] Please verify your email address',
		'verify_body'            => "Hi {{user_name}},\n\nThank you for registering. Please verify your email address by clicking the link below. This link expires in 24 hours.\n\n{{verify_url}}\n\nIf you did not create an account, you can safely ignore this email.\n\n— The {{site_name}} Team",

		// ── Auth: password setup (sent after verification) ────────────────
		'password_setup_subject' => '[{{site_name}}] Set your password',
		'password_setup_body'    => "Hi {{user_name}},\n\nYour email address has been verified. Click the link below to choose a password and complete your account setup. This link expires in 24 hours.\n\n{{reset_url}}\n\n— The {{site_name}} Team",

		// ── Auth: forgot password ─────────────────────────────────────────
		'forgot_subject'         => '[{{site_name}}] Reset your password',
		'forgot_body'            => "Hi {{user_name}},\n\nWe received a request to reset the password for your account. Click the link below to set a new password. This link expires in 24 hours.\n\n{{reset_url}}\n\nIf you did not request a password reset, you can safely ignore this email.\n\n— The {{site_name}} Team",

		// ── Protocol request: user confirmation ───────────────────────────
		'req_user_subject'       => '[{{site_name}}] Your Protocol Request Has Been Received',
		'req_user_body'          => "Hi {{user_name}},\n\nThank you for submitting a protocol request to {{site_name}}. Our editorial team will review your submission and respond within 5–10 business days.\n\nPeptide: {{peptide_name}}\nApplication: {{application}}\n{{references_line}}\n{{notes_line}}\nIf you have additional information to share, simply reply to this email.\n\n— The {{site_name}} Editorial Team",

		// ── Protocol request: admin notification ──────────────────────────
		'req_admin_subject'      => '[{{site_name}}] New Protocol Request: {{peptide_name}}',
		'req_admin_body'         => "New protocol request submitted on {{site_name}}.\n\nPeptide: {{peptide_name}}\nCAS: {{cas_number}}\nApplication: {{application}}\n{{references_line}}\n{{notes_line}}\nSubmitted by: {{user_name}} <{{user_email}}>\n\nView in admin: {{admin_url}}",
	);
	$saved = get_option( 'pd_email_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Build a fully branded HTML email wrapper.
 *
 * @param string $title         Pre-header / email title (shown in inbox preview)
 * @param string $content_html  Inner HTML: paragraphs, buttons, etc.
 * @param string $footer_extra  Optional extra HTML appended above the footer (e.g. "Why did I get this?")
 * @return string Complete HTML email
 */
function pd_email_html_template( string $title, string $content_html, string $footer_extra = '' ): string {
	$site_name = esc_html( get_bloginfo( 'name' ) );
	$site_url  = esc_url( home_url( '/' ) );
	$year      = gmdate( 'Y' );

	/* Brand colours (inline-safe hex values matching the theme palette) */
	$brand       = '#1a7a4e'; /* brand-500 — medium green   */
	$brand_dark  = '#15613c'; /* brand-700 — button hover   */
	$brand_light = '#f0faf5'; /* brand-50  — tinted bg      */
	$text        = '#1e293b'; /* slate-900                  */
	$muted       = '#64748b'; /* slate-500                  */
	$border      = '#e2e8f0'; /* slate-200                  */
	$secondary   = '#3498db'; /* secondary blue — links     */

	ob_start();
	?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title><?php echo esc_html( $title ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
<!-- Preheader (hidden preview text) -->
<span style="display:none;font-size:0;line-height:0;max-height:0;max-width:0;opacity:0;overflow:hidden;"><?php echo esc_html( wp_strip_all_tags( $content_html ) ); ?></span>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
  <tr>
    <td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

        <!-- ── Header ───────────────────────────────────────────────── -->
        <tr>
          <td style="background:<?php echo $brand; ?>;border-radius:16px 16px 0 0;padding:28px 32px;text-align:center;">
            <a href="<?php echo $site_url; ?>" style="text-decoration:none;">
              <span style="font-size:22px;font-weight:900;color:#ffffff;letter-spacing:-0.5px;">
                <?php echo $site_name; ?>
              </span>
            </a>
            <p style="margin:6px 0 0;font-size:12px;color:rgba(255,255,255,.7);letter-spacing:.5px;text-transform:uppercase;">
              <?php esc_html_e( 'Research-grade peptide protocols', 'peptide-dictionary' ); ?>
            </p>
          </td>
        </tr>

        <!-- ── Body ─────────────────────────────────────────────────── -->
        <tr>
          <td style="background:#ffffff;padding:36px 40px;color:<?php echo $text; ?>;font-size:15px;line-height:1.7;">
            <?php echo $content_html; // Already-trusted HTML — callers are responsible for escaping ?>
          </td>
        </tr>

        <?php if ( $footer_extra ) : ?>
        <!-- ── Footer extra ──────────────────────────────────────────── -->
        <tr>
          <td style="background:<?php echo $brand_light; ?>;padding:16px 40px;font-size:12px;color:<?php echo $muted; ?>;border-top:1px solid <?php echo $border; ?>;">
            <?php echo $footer_extra; ?>
          </td>
        </tr>
        <?php endif; ?>

        <!-- ── Footer ───────────────────────────────────────────────── -->
        <tr>
          <td style="background:#f1f5f9;border-radius:0 0 16px 16px;padding:24px 40px;text-align:center;border-top:1px solid <?php echo $border; ?>;">
            <p style="margin:0 0 8px;font-size:13px;font-weight:700;color:<?php echo $text; ?>;">
              <a href="<?php echo $site_url; ?>" style="color:<?php echo $brand; ?>;text-decoration:none;"><?php echo $site_name; ?></a>
            </p>
            <p style="margin:0;font-size:11px;color:<?php echo $muted; ?>;line-height:1.6;">
              <?php
              echo wp_kses(
                  sprintf(
                      /* translators: 1: year, 2: site name */
                      __( '&copy; %1$s %2$s. For research purposes only. Not intended as medical advice.', 'peptide-dictionary' ),
                      $year,
                      esc_html( get_bloginfo( 'name' ) )
                  ),
                  array( 'a' => array( 'href' => array(), 'style' => array() ) )
              );
              ?>
            </p>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
</body>
</html>
	<?php
	return ob_get_clean();
}

/**
 * Render a large CTA button for use inside pd_email_html_template content.
 */
function pd_email_button( string $url, string $label ): string {
	return '<p style="text-align:center;margin:28px 0;">'
		. '<a href="' . esc_url( $url ) . '" '
		. 'style="display:inline-block;background:#1a7a4e;color:#ffffff;font-size:15px;font-weight:700;'
		. 'text-decoration:none;padding:14px 36px;border-radius:50px;letter-spacing:.3px;">'
		. esc_html( $label )
		. '</a></p>';
}

/**
 * Send a branded HTML email and log it.
 *
 * @param string $to        Recipient address.
 * @param string $subject   Email subject.
 * @param string $body      Plain-text body OR HTML body (detected automatically).
 * @param string $sent_by   Log label ('admin'|'system'|user email).
 * @param string $html_body Optional explicit HTML override; if set, $body is only used for logging.
 */
function pd_send_mail( string $to, string $subject, string $body, string $sent_by = 'admin', string $html_body = '' ): bool {
	$settings = pd_email_settings();
	$headers  = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: ' . $settings['from_name'] . ' <' . $settings['from_email'] . '>',
	);
	if ( ! empty( $settings['reply_to'] ) ) {
		$headers[] = 'Reply-To: ' . $settings['reply_to'];
	}
	if ( ! empty( $settings['bcc'] ) ) {
		$headers[] = 'Bcc: ' . $settings['bcc'];
	}

	// If no explicit HTML body provided, auto-wrap plain text.
	if ( $html_body ) {
		$send_body = $html_body;
	} else {
		$inner_html = pd_email_plain_to_html( $body );
		$send_body  = pd_email_html_template( $subject, $inner_html );
	}

	$ok = wp_mail( $to, $subject, $send_body, $headers );

	// Log (always store readable plain text).
	$log        = get_option( 'pd_email_log', array() );
	$log[ $to ] = $log[ $to ] ?? array();
	$log[ $to ][] = array(
		'subject'  => $subject,
		'message'  => $body ?: wp_strip_all_tags( $html_body ),
		'date'     => current_time( 'mysql' ),
		'sent_by'  => $sent_by,
		'success'  => $ok,
	);
	update_option( 'pd_email_log', $log, false );

	return $ok;
}

/**
 * Returns the site/brand name wrapped in bold+brand-color HTML for use inside email bodies.
 */
function pd_brand_html(): string {
	return '<strong style="color:#1a7a4e;font-weight:700;">' . esc_html( get_bloginfo( 'name' ) ) . '</strong>';
}

/**
 * Convert a plain-text email body to branded HTML paragraphs.
 * Site name occurrences are rendered in bold brand green.
 */
function pd_email_plain_to_html( string $body ): string {
	$site_name  = get_bloginfo( 'name' );
	$paragraphs = array_filter( array_map( 'trim', explode( "\n\n", $body ) ) );

	return implode(
		"\n",
		array_map(
			function ( $paragraph ) use ( $site_name ) {
				$html = esc_html( $paragraph );
				if ( $site_name ) {
					$html = str_replace( esc_html( $site_name ), pd_brand_html(), $html );
				}
				return '<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">'
					. nl2br( $html )
					. '</p>';
			},
			$paragraphs
		)
	);
}

/**
 * Replaces {{placeholders}} in an email template string.
 *
 * @param string $text   Template text.
 * @param array  $extra  Additional placeholder => value pairs (values should already be HTML-safe when $html = true).
 * @param bool   $html   When true, {{site_name}} is rendered as a bold+brand-colour HTML tag instead of plain text.
 */
function pd_replace_placeholders( string $text, array $extra = array(), bool $html = false ): string {
	$site_name = $html ? pd_brand_html() : esc_html( get_bloginfo( 'name' ) );

	$map = array_merge( array(
		'{{site_name}}'       => $site_name,
		'{{site_url}}'        => home_url(),
		'{{subscribers_url}}' => admin_url( 'admin.php?page=pd-subscribers' ),
		'{{date}}'            => current_time( 'mysql' ),
	), $extra );
	return str_replace( array_keys( $map ), array_values( $map ), $text );
}

/* ══════════════════════════════════════════════════════════════════════════
   WP_LIST_TABLE
══════════════════════════════════════════════════════════════════════════ */

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class PD_Subscriber_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'subscriber',
			'plural'   => 'subscribers',
			'ajax'     => false,
		) );
	}

	public function get_columns(): array {
		return array(
			'cb'        => '<input type="checkbox">',
			'email'     => __( 'Email Address', 'peptide-dictionary' ),
			'confirmed' => __( 'Status', 'peptide-dictionary' ),
			'emails_sent' => __( 'Emails Sent', 'peptide-dictionary' ),
			'date'      => __( 'Subscribed', 'peptide-dictionary' ),
		);
	}

	public function get_sortable_columns(): array {
		return array(
			'email' => array( 'email', false ),
			'date'  => array( 'date', true ),
		);
	}

	protected function get_bulk_actions(): array {
		return array(
			'send_email' => __( 'Send Email', 'peptide-dictionary' ),
			'delete'     => __( 'Delete', 'peptide-dictionary' ),
		);
	}

	public function column_cb( $item ): string {
		return '<input type="checkbox" name="subscriber[]" value="' . esc_attr( $item['email'] ) . '">';
	}

	public function column_email( $item ): string {
		$view_url   = admin_url( 'admin.php?page=pd-subscribers&action=view&email=' . rawurlencode( $item['email'] ) );
		$delete_url = wp_nonce_url( admin_url( 'admin.php?page=pd-subscribers&action=delete_one&email=' . rawurlencode( $item['email'] ) ), 'pd_sub_delete' );
		$send_url   = admin_url( 'admin.php?page=pd-subscribers&action=compose&emails=' . rawurlencode( $item['email'] ) );

		$actions = array(
			'view'   => '<a href="' . esc_url( $view_url ) . '">' . __( 'View Details', 'peptide-dictionary' ) . '</a>',
			'send'   => '<a href="' . esc_url( $send_url ) . '">' . __( 'Send Email', 'peptide-dictionary' ) . '</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" style="color:#d63638;" onclick="return confirm(\'Delete this subscriber?\')">' . __( 'Delete', 'peptide-dictionary' ) . '</a>',
		);

		return '<strong><a href="' . esc_url( $view_url ) . '">' . esc_html( $item['email'] ) . '</a></strong>' . $this->row_actions( $actions );
	}

	public function column_confirmed( $item ): string {
		$confirmed = ! empty( $item['confirmed'] );
		$color     = $confirmed ? '#00a32a' : '#dba617';
		$label     = $confirmed ? __( '✓ Confirmed', 'peptide-dictionary' ) : __( '⏳ Pending', 'peptide-dictionary' );
		return '<span style="color:' . $color . ';font-weight:600;">' . esc_html( $label ) . '</span>';
	}

	public function column_emails_sent( $item ): string {
		$log   = get_option( 'pd_email_log', array() );
		$count = isset( $log[ $item['email'] ] ) ? count( $log[ $item['email'] ] ) : 0;
		return '<span style="font-weight:600;">' . esc_html( $count ) . '</span>';
	}

	public function column_date( $item ): string {
		return esc_html( $item['date'] ?? '—' );
	}

	public function column_default( $item, $column_name ): string {
		return esc_html( $item[ $column_name ] ?? '—' );
	}

	public function prepare_items(): void {
		$all = pd_sub_get_all();

		// Search.
		$search = sanitize_text_field( $_GET['s'] ?? '' );
		if ( $search ) {
			$all = array_filter( $all, fn( $s ) => stripos( $s['email'], $search ) !== false );
		}

		// Sort.
		$orderby = sanitize_key( $_GET['orderby'] ?? 'date' );
		$order   = strtolower( sanitize_key( $_GET['order'] ?? 'desc' ) ) === 'asc' ? 'asc' : 'desc';
		usort( $all, function( $a, $b ) use ( $orderby, $order ) {
			$va = $a[ $orderby ] ?? '';
			$vb = $b[ $orderby ] ?? '';
			$cmp = strcmp( (string) $va, (string) $vb );
			return $order === 'asc' ? $cmp : -$cmp;
		} );

		// Pagination.
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$total        = count( $all );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $per_page ) );
		$this->items = array_slice( $all, ( $current_page - 1 ) * $per_page, $per_page );

		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable );
	}
}

/* ══════════════════════════════════════════════════════════════════════════
   ADMIN PAGE CLASS
══════════════════════════════════════════════════════════════════════════ */

class PD_Subscribers_Admin {

	const PAGE_SLUG     = 'pd-subscribers';
	const PARENT_SLUG   = 'pd-customers';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
	}

	public static function register_page(): void {
		// Position 21 = immediately after Peptides CPT (20), before Comments (25).
		add_menu_page(
			__( 'Customers', 'peptide-dictionary' ),
			__( 'Customers', 'peptide-dictionary' ),
			'manage_options',
			self::PARENT_SLUG,
			array( __CLASS__, 'router' ), // default page = subscriber list
			'dashicons-groups',
			21
		);

		// ── Subscribers ───────────────────────────────────────────────────
		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Subscribers', 'peptide-dictionary' ),
			__( 'Subscribers', 'peptide-dictionary' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'router' )
		);

		// ── Email Settings ────────────────────────────────────────────────
		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Email Settings', 'peptide-dictionary' ),
			__( 'Email Settings', 'peptide-dictionary' ),
			'manage_options',
			self::PAGE_SLUG . '-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/** Dedicated callback for the Email Settings submenu item. */
	public static function render_settings_page(): void {
		self::render_settings();
	}

	/* ── Router ──────────────────────────────────────────────────────────── */

	public static function router(): void {
		$action = sanitize_key( $_GET['action'] ?? 'list' );

		switch ( $action ) {
			case 'view':
				self::render_view();
				break;
			case 'compose':
				self::render_compose();
				break;
			case 'settings':
				self::render_settings();
				break;
			case 'delete_one':
				self::handle_delete_one();
				break;
			default:
				self::handle_bulk_actions();
				self::render_list();
		}
	}

	/* ── Handle bulk actions ──────────────────────────────────────────────── */

	private static function handle_bulk_actions(): void {
		if ( empty( $_POST['action'] ) && empty( $_POST['action2'] ) ) return;

		$bulk_action = sanitize_key( ! empty( $_POST['action'] ) && $_POST['action'] !== '-1' ? $_POST['action'] : ( $_POST['action2'] ?? '' ) );
		$emails      = array_map( 'sanitize_email', (array) ( $_POST['subscriber'] ?? array() ) );

		if ( empty( $emails ) ) return;

		if ( $bulk_action === 'delete' ) {
			check_admin_referer( 'bulk-subscribers' );
			$all = pd_sub_get_all();
			$all = array_filter( $all, fn( $s ) => ! in_array( $s['email'], $emails, true ) );
			pd_sub_save_all( $all );
			wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'deleted' => count( $emails ) ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( $bulk_action === 'send_email' ) {
			check_admin_referer( 'bulk-subscribers' );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&action=compose&emails=' . rawurlencode( implode( ',', $emails ) ) ) );
			exit;
		}
	}

	/* ── Handle single delete ─────────────────────────────────────────────── */

	private static function handle_delete_one(): void {
		check_admin_referer( 'pd_sub_delete' );
		$email = sanitize_email( $_GET['email'] ?? '' );
		$all   = pd_sub_get_all();
		$all   = array_filter( $all, fn( $s ) => $s['email'] !== $email );
		pd_sub_save_all( $all );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&deleted=1' ) );
		exit;
	}

	/* ── List view ────────────────────────────────────────────────────────── */

	private static function render_list(): void {
		$table   = new PD_Subscriber_List_Table();
		$table->prepare_items();
		$deleted = absint( $_GET['deleted'] ?? 0 );
		$sent    = absint( $_GET['sent'] ?? 0 );
		$count   = count( pd_sub_get_all() );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Research Subscribers', 'peptide-dictionary' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&action=compose&emails=all' ) ); ?>" class="page-title-action">
				<?php esc_html_e( '✉ Email All', 'peptide-dictionary' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-settings' ) ); ?>" class="page-title-action">
				<?php esc_html_e( '⚙ Email Settings', 'peptide-dictionary' ); ?>
			</a>
			<?php echo self::export_link(); ?>

			<?php if ( $deleted ) printf( '<div class="notice notice-success is-dismissible"><p>%s subscriber(s) deleted.</p></div>', esc_html( $deleted ) ); ?>
			<?php if ( $sent )    printf( '<div class="notice notice-success is-dismissible"><p>Email sent to %s recipient(s).</p></div>', esc_html( $sent ) ); ?>

			<p style="margin:8px 0 0;color:#666;"><?php printf( esc_html__( '%d total subscriber(s).', 'peptide-dictionary' ), $count ); ?></p>

			<form method="post">
				<?php
				$table->search_box( __( 'Search Subscribers', 'peptide-dictionary' ), 'search_id' );
				$table->display();
				?>
			</form>
		</div>
		<?php
	}

	/* ── Individual subscriber view ──────────────────────────────────────── */

	private static function render_view(): void {
		$email = sanitize_email( urldecode( $_GET['email'] ?? '' ) );
		$sub   = pd_sub_find( $email );

		if ( ! $sub ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>Subscriber not found.</p></div></div>';
			return;
		}

		// Handle clear-all logs.
		if ( isset( $_POST['clear_log'] ) && check_admin_referer( 'pd_clear_log_' . $email ) ) {
			$log = get_option( 'pd_email_log', array() );
			unset( $log[ $email ] );
			update_option( 'pd_email_log', $log, false );
			echo '<div class="notice notice-success"><p>Email log cleared.</p></div>';
		}

		// Handle clear single log entry.
		if ( isset( $_POST['clear_log_entry'] ) && check_admin_referer( 'pd_clear_log_' . $email ) ) {
			$idx = absint( $_POST['log_index'] ?? -1 );
			$log = get_option( 'pd_email_log', array() );
			if ( isset( $log[ $email ][ $idx ] ) ) {
				array_splice( $log[ $email ], $idx, 1 );
				update_option( 'pd_email_log', $log, false );
			}
		}

		$log     = get_option( 'pd_email_log', array() );
		$entries = $log[ $email ] ?? array();
		$send_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&action=compose&emails=' . rawurlencode( $email ) );
		$back_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		?>
		<div class="wrap">
			<h1>
				<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration:none;font-size:14px;margin-right:10px;">← <?php esc_html_e( 'Back', 'peptide-dictionary' ); ?></a>
				<?php echo esc_html( $email ); ?>
			</h1>

			<div style="display:flex;gap:16px;flex-wrap:wrap;margin:16px 0 24px;">
				<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:16px 24px;min-width:180px;">
					<div style="font-size:11px;text-transform:uppercase;color:#888;font-weight:700;margin-bottom:4px;"><?php esc_html_e( 'Subscribed', 'peptide-dictionary' ); ?></div>
					<div style="font-size:14px;font-weight:600;"><?php echo esc_html( $sub['date'] ?? '—' ); ?></div>
				</div>
				<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:16px 24px;min-width:140px;">
					<div style="font-size:11px;text-transform:uppercase;color:#888;font-weight:700;margin-bottom:4px;"><?php esc_html_e( 'Status', 'peptide-dictionary' ); ?></div>
					<div style="font-size:14px;font-weight:600;color:<?php echo ! empty( $sub['confirmed'] ) ? '#00a32a' : '#dba617'; ?>">
						<?php echo ! empty( $sub['confirmed'] ) ? '✓ Confirmed' : '⏳ Pending'; ?>
					</div>
				</div>
				<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:16px 24px;min-width:140px;">
					<div style="font-size:11px;text-transform:uppercase;color:#888;font-weight:700;margin-bottom:4px;"><?php esc_html_e( 'Emails Sent', 'peptide-dictionary' ); ?></div>
					<div style="font-size:22px;font-weight:700;"><?php echo count( $entries ); ?></div>
				</div>
			</div>

			<a href="<?php echo esc_url( $send_url ); ?>" class="button button-primary" style="margin-bottom:20px;">
				<?php esc_html_e( '+ Send Email to This Subscriber', 'peptide-dictionary' ); ?>
			</a>

			<!-- Email Log -->
			<h2 style="margin-top:24px;"><?php esc_html_e( 'Email History', 'peptide-dictionary' ); ?></h2>

			<?php if ( ! empty( $entries ) ) : ?>
			<form method="post">
				<?php wp_nonce_field( 'pd_clear_log_' . $email ); ?>
				<button name="clear_log" value="1" class="button" onclick="return confirm('Clear all email logs for this subscriber?')" style="color:#d63638;border-color:#d63638;margin-bottom:12px;">
					<?php esc_html_e( 'Clear All Logs', 'peptide-dictionary' ); ?>
				</button>
			</form>

			<table class="widefat striped" style="margin-top:0;">
				<thead>
					<tr>
						<th style="width:160px;"><?php esc_html_e( 'Date', 'peptide-dictionary' ); ?></th>
						<th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
						<th style="width:80px;"><?php esc_html_e( 'Sent By', 'peptide-dictionary' ); ?></th>
						<th style="width:60px;"><?php esc_html_e( 'OK?', 'peptide-dictionary' ); ?></th>
						<th style="width:80px;"><?php esc_html_e( 'Action', 'peptide-dictionary' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_reverse( $entries, true ) as $idx => $entry ) : ?>
					<tr>
						<td><?php echo esc_html( $entry['date'] ); ?></td>
						<td>
							<strong><?php echo esc_html( $entry['subject'] ); ?></strong>
							<p style="margin:4px 0 0;font-size:12px;color:#555;white-space:pre-wrap;"><?php echo esc_html( mb_substr( $entry['message'], 0, 200 ) . ( mb_strlen( $entry['message'] ) > 200 ? '…' : '' ) ); ?></p>
						</td>
						<td><?php echo esc_html( $entry['sent_by'] ); ?></td>
						<td><?php echo ! empty( $entry['success'] ) ? '<span style="color:#00a32a;font-weight:700;">✓</span>' : '<span style="color:#d63638;">✕</span>'; ?></td>
						<td>
							<form method="post" style="display:inline;">
								<?php wp_nonce_field( 'pd_clear_log_' . $email ); ?>
								<input type="hidden" name="log_index" value="<?php echo esc_attr( $idx ); ?>">
								<button name="clear_log_entry" value="1" class="button button-small" onclick="return confirm('Remove this log entry?')" style="color:#d63638;">
									<?php esc_html_e( '✕', 'peptide-dictionary' ); ?>
								</button>
							</form>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
			<p style="color:#888;"><?php esc_html_e( 'No emails sent to this subscriber yet.', 'peptide-dictionary' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ── Compose / Send Email ────────────────────────────────────────────── */

	private static function render_compose(): void {
		$emails_param = sanitize_text_field( urldecode( $_GET['emails'] ?? '' ) );
		$all_subs     = pd_sub_get_all();

		if ( $emails_param === 'all' ) {
			$recipient_emails = array_column( $all_subs, 'email' );
		} else {
			$recipient_emails = array_filter( array_map( 'sanitize_email', explode( ',', $emails_param ) ) );
		}

		$settings = pd_email_settings();
		$sent_count = 0;
		$error_msg  = '';

		if ( isset( $_POST['pd_send_email'] ) && check_admin_referer( 'pd_compose_send' ) ) {
			$subject = sanitize_text_field( wp_unslash( $_POST['email_subject'] ?? '' ) );
			$message = sanitize_textarea_field( wp_unslash( $_POST['email_message'] ?? '' ) );

			if ( empty( $subject ) || empty( $message ) ) {
				$error_msg = __( 'Subject and message are required.', 'peptide-dictionary' );
			} else {
				foreach ( $recipient_emails as $to ) {
					$personalised_msg = pd_replace_placeholders( $message, array( '{{subscriber_email}}' => $to ) );
					if ( pd_send_mail( $to, $subject, $personalised_msg, 'admin' ) ) {
						$sent_count++;
					}
				}
				wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&sent=' . $sent_count ) );
				exit;
			}
		}

		$back_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		?>
		<div class="wrap" style="max-width:720px;">
			<h1>
				<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration:none;font-size:14px;margin-right:10px;">← Back</a>
				<?php esc_html_e( 'Compose Email', 'peptide-dictionary' ); ?>
			</h1>

			<?php if ( $error_msg ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error_msg ); ?></p></div>
			<?php endif; ?>

			<div style="background:#f0f6ff;border:1px solid #bcd;border-radius:6px;padding:10px 14px;margin:12px 0;font-size:13px;">
				<strong><?php esc_html_e( 'To:', 'peptide-dictionary' ); ?></strong>
				<?php if ( count( $recipient_emails ) > 5 ) : ?>
					<?php printf( esc_html__( '%d recipients', 'peptide-dictionary' ), count( $recipient_emails ) ); ?>
				<?php else : ?>
					<?php echo esc_html( implode( ', ', $recipient_emails ) ); ?>
				<?php endif; ?>
			</div>

			<form method="post">
				<?php wp_nonce_field( 'pd_compose_send' ); ?>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
						<td><input type="text" name="email_subject" class="large-text" value="<?php echo esc_attr( isset( $_POST['email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['email_subject'] ) ) : '' ); ?>" required></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
						<td>
							<textarea name="email_message" rows="12" class="large-text" required><?php echo esc_textarea( isset( $_POST['email_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['email_message'] ) ) : '' ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Available placeholders: {{site_name}}, {{site_url}}, {{subscriber_email}}', 'peptide-dictionary' ); ?></p>
						</td>
					</tr>
				</table>
				<p>
					<button name="pd_send_email" value="1" class="button button-primary" style="font-size:14px;height:36px;padding:0 20px;">
						<?php printf( esc_html__( 'Send to %d Recipient(s)', 'peptide-dictionary' ), count( $recipient_emails ) ); ?>
					</button>
					<a href="<?php echo esc_url( $back_url ); ?>" class="button" style="margin-left:8px;"><?php esc_html_e( 'Cancel', 'peptide-dictionary' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/* ── Email Settings ──────────────────────────────────────────────────── */

	private static function render_settings(): void {
		$saved = false;
		if ( isset( $_POST['pd_save_email_settings'] ) && check_admin_referer( 'pd_email_settings_save' ) ) {
			$new = array(
				'from_name'              => sanitize_text_field( wp_unslash( $_POST['from_name']              ?? '' ) ),
				'from_email'             => sanitize_email( wp_unslash( $_POST['from_email']                  ?? '' ) ),
				'bcc'                    => sanitize_email( wp_unslash( $_POST['bcc']                         ?? '' ) ),
				'reply_to'               => sanitize_email( wp_unslash( $_POST['reply_to']                    ?? '' ) ),
				'confirm_subject'        => sanitize_text_field( wp_unslash( $_POST['confirm_subject']        ?? '' ) ),
				'confirm_body'           => sanitize_textarea_field( wp_unslash( $_POST['confirm_body']       ?? '' ) ),
				'notify_subject'         => sanitize_text_field( wp_unslash( $_POST['notify_subject']         ?? '' ) ),
				'notify_body'            => sanitize_textarea_field( wp_unslash( $_POST['notify_body']        ?? '' ) ),
				'verify_subject'         => sanitize_text_field( wp_unslash( $_POST['verify_subject']         ?? '' ) ),
				'verify_body'            => sanitize_textarea_field( wp_unslash( $_POST['verify_body']        ?? '' ) ),
				'password_setup_subject' => sanitize_text_field( wp_unslash( $_POST['password_setup_subject'] ?? '' ) ),
				'password_setup_body'    => sanitize_textarea_field( wp_unslash( $_POST['password_setup_body'] ?? '' ) ),
				'forgot_subject'         => sanitize_text_field( wp_unslash( $_POST['forgot_subject']              ?? '' ) ),
				'forgot_body'            => sanitize_textarea_field( wp_unslash( $_POST['forgot_body']             ?? '' ) ),
				'req_user_subject'       => sanitize_text_field( wp_unslash( $_POST['req_user_subject']           ?? '' ) ),
				'req_user_body'          => sanitize_textarea_field( wp_unslash( $_POST['req_user_body']          ?? '' ) ),
				'req_admin_subject'      => sanitize_text_field( wp_unslash( $_POST['req_admin_subject']          ?? '' ) ),
				'req_admin_body'         => sanitize_textarea_field( wp_unslash( $_POST['req_admin_body']         ?? '' ) ),
			);
			update_option( 'pd_email_settings', $new );
			$saved = true;
			$s     = $new; // show saved values immediately
		} else {
			$s = pd_email_settings();
		}

		$back_url  = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$auth_tags = '<code>{{site_name}}</code>, <code>{{site_url}}</code>, <code>{{user_name}}</code>, <code>{{user_email}}</code>';
		$sub_tags  = '<code>{{site_name}}</code>, <code>{{site_url}}</code>, <code>{{subscriber_email}}</code>';
		?>
		<div class="wrap" style="max-width:820px;">
			<h1>
				<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration:none;font-size:14px;margin-right:10px;">← Back</a>
				<?php esc_html_e( 'Email Settings', 'peptide-dictionary' ); ?>
			</h1>

			<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'peptide-dictionary' ); ?></p></div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'pd_email_settings_save' ); ?>

				<!-- ── Sender Identity ─────────────────────────────────────── -->
				<?php self::settings_section_heading( __( 'Sender Identity', 'peptide-dictionary' ), __( 'Applied to every email sent by the theme.', 'peptide-dictionary' ) ); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'From Name', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="from_name" class="regular-text" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'From Email', 'peptide-dictionary' ); ?></th>
					    <td><input type="email" name="from_email" class="regular-text" value="<?php echo esc_attr( $s['from_email'] ); ?>">
					        <p class="description"><?php esc_html_e( 'Admin notifications are also sent here.', 'peptide-dictionary' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'BCC', 'peptide-dictionary' ); ?></th>
					    <td><input type="email" name="bcc" class="regular-text" value="<?php echo esc_attr( $s['bcc'] ); ?>">
					        <p class="description"><?php esc_html_e( 'Optional — BCC every outgoing email to this address.', 'peptide-dictionary' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Reply-To', 'peptide-dictionary' ); ?></th>
					    <td><input type="email" name="reply_to" class="regular-text" value="<?php echo esc_attr( $s['reply_to'] ); ?>"></td></tr>
				</table>

				<!-- ── Account: Email Verification ────────────────────────── -->
				<?php self::settings_section_heading(
					__( 'Account — Email Verification', 'peptide-dictionary' ),
					__( 'Sent when a new user registers. Contains the email-verification link.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="verify_subject" class="large-text" value="<?php echo esc_attr( $s['verify_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="verify_body" rows="8" class="large-text"><?php echo esc_textarea( $s['verify_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $auth_tags . ', <code>{{verify_url}}</code>' ); ?></p></td></tr>
				</table>

				<!-- ── Account: Password Setup ─────────────────────────────── -->
				<?php self::settings_section_heading(
					__( 'Account — Password Setup', 'peptide-dictionary' ),
					__( 'Sent automatically after email is verified. Contains the set-password link.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="password_setup_subject" class="large-text" value="<?php echo esc_attr( $s['password_setup_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="password_setup_body" rows="8" class="large-text"><?php echo esc_textarea( $s['password_setup_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $auth_tags . ', <code>{{reset_url}}</code>' ); ?></p></td></tr>
				</table>

				<!-- ── Account: Forgot Password ────────────────────────────── -->
				<?php self::settings_section_heading(
					__( 'Account — Forgot Password', 'peptide-dictionary' ),
					__( 'Sent when a user requests a password reset via the "Forgot password?" form.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="forgot_subject" class="large-text" value="<?php echo esc_attr( $s['forgot_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="forgot_body" rows="8" class="large-text"><?php echo esc_textarea( $s['forgot_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $auth_tags . ', <code>{{reset_url}}</code>' ); ?></p></td></tr>
				</table>

				<!-- ── Subscriber Confirmation ──────────────────────────────── -->
				<?php self::settings_section_heading(
					__( 'Newsletter — Subscriber Confirmation', 'peptide-dictionary' ),
					__( 'Sent to the reader immediately after they subscribe via the homepage form.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="confirm_subject" class="large-text" value="<?php echo esc_attr( $s['confirm_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="confirm_body" rows="8" class="large-text"><?php echo esc_textarea( $s['confirm_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $sub_tags ); ?></p></td></tr>
				</table>

				<!-- ── Admin Alert ──────────────────────────────────────────── -->
				<?php self::settings_section_heading(
					__( 'Newsletter — Admin Alert', 'peptide-dictionary' ),
					__( 'Sent to the From Email address when a new newsletter subscriber signs up.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="notify_subject" class="large-text" value="<?php echo esc_attr( $s['notify_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="notify_body" rows="8" class="large-text"><?php echo esc_textarea( $s['notify_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $sub_tags . ', <code>{{date}}</code>, <code>{{subscribers_url}}</code>' ); ?></p></td></tr>
				</table>

				<!-- ── Protocol Request: User Confirmation ───────────────── -->
				<?php
				$req_tags = '<code>{{site_name}}</code>, <code>{{user_name}}</code>, <code>{{user_email}}</code>, <code>{{peptide_name}}</code>, <code>{{cas_number}}</code>, <code>{{application}}</code>, <code>{{references_line}}</code>, <code>{{notes_line}}</code>, <code>{{admin_url}}</code>';
				self::settings_section_heading(
					__( 'Protocol Request — User Confirmation', 'peptide-dictionary' ),
					__( 'Sent to the researcher immediately after they submit a protocol request.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="req_user_subject" class="large-text" value="<?php echo esc_attr( $s['req_user_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="req_user_body" rows="8" class="large-text"><?php echo esc_textarea( $s['req_user_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $req_tags ); ?></p></td></tr>
				</table>

				<!-- ── Protocol Request: Admin Notification ──────────────── -->
				<?php self::settings_section_heading(
					__( 'Protocol Request — Admin Notification', 'peptide-dictionary' ),
					__( 'Sent to the From Email address when a new protocol request is submitted.', 'peptide-dictionary' )
				); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></th>
					    <td><input type="text" name="req_admin_subject" class="large-text" value="<?php echo esc_attr( $s['req_admin_subject'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></th>
					    <td><textarea name="req_admin_body" rows="8" class="large-text"><?php echo esc_textarea( $s['req_admin_body'] ); ?></textarea>
					        <p class="description"><?php echo wp_kses_post( $req_tags ); ?></p></td></tr>
				</table>

				<p style="margin-top:24px;">
					<button name="pd_save_email_settings" value="1" class="button button-primary" style="font-size:14px;height:36px;padding:0 24px;">
						<?php esc_html_e( 'Save All Settings', 'peptide-dictionary' ); ?>
					</button>
				</p>
			</form>
		</div>
		<?php
	}

	private static function settings_section_heading( string $title, string $desc = '' ): void {
		echo '<h2 style="border-bottom:1px solid #ddd;padding-bottom:8px;margin-top:32px;">' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p class="description" style="margin-bottom:12px;">' . esc_html( $desc ) . '</p>';
		}
	}

	/* ── CSV export link ──────────────────────────────────────────────────── */

	private static function export_link(): string {
		if ( isset( $_GET['export'] ) ) {
			check_admin_referer( 'pd_export_subs' );
			$subs = pd_sub_get_all();
			header( 'Content-Type: text/csv' );
			header( 'Content-Disposition: attachment; filename="pd-subscribers-' . date( 'Y-m-d' ) . '.csv"' );
			$out = fopen( 'php://output', 'w' );
			fputcsv( $out, array( 'Email', 'Date', 'Confirmed', 'IP' ) );
			foreach ( $subs as $s ) {
				fputcsv( $out, array( $s['email'], $s['date'] ?? '', ! empty( $s['confirmed'] ) ? 'yes' : 'no', $s['ip'] ?? '' ) );
			}
			fclose( $out );
			exit;
		}
		$url = wp_nonce_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&export=1' ), 'pd_export_subs' );
		return '<a href="' . esc_url( $url ) . '" class="page-title-action">' . esc_html__( '⬇ Export CSV', 'peptide-dictionary' ) . '</a>';
	}
}
