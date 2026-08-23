<?php
/**
 * AJAX handler for the "Request a Protocol" form.
 *
 * - Validates and sanitises all fields.
 * - Saves the submission as a private 'pd_protocol_req' custom post.
 * - Sends a notification email to the site admin.
 * - Sends a confirmation email to the submitting user.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ── Register AJAX action (logged-in users only) ────────────────────────── */

add_action( 'wp_ajax_pd_submit_protocol_request', 'pd_handle_protocol_request' );

/* ── Localize JS for the request page ──────────────────────────────────── */

add_action( 'wp_enqueue_scripts', 'pd_localize_request_script' );

function pd_localize_request_script() {
	// Only on the request-protocol page template.
	if ( ! is_page_template( 'page-request-protocol.php' ) ) {
		return;
	}
	wp_localize_script(
		'peptide-dictionary-navigation',
		'pdRequest',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		)
	);
}

/* ── Handler ────────────────────────────────────────────────────────────── */

function pd_handle_protocol_request() {
	// Must be logged in (wp_ajax_ already enforces this, but double-check).
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'You must be logged in to submit a request.', 'peptide-dictionary' ) ) );
	}

	// Nonce check.
	if ( ! check_ajax_referer( 'pd_protocol_request', 'pd_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'peptide-dictionary' ) ) );
	}

	// ── Sanitise inputs ─────────────────────────────────────────────────
	$peptide_name = sanitize_text_field( wp_unslash( $_POST['peptide_name'] ?? '' ) );
	$cas_number   = sanitize_text_field( wp_unslash( $_POST['cas_number']   ?? '' ) );
	$application  = sanitize_key( wp_unslash( $_POST['application']         ?? '' ) );
	$pubmed_ids   = sanitize_text_field( wp_unslash( $_POST['pubmed_ids']   ?? '' ) );
	$notes        = sanitize_textarea_field( wp_unslash( $_POST['notes']    ?? '' ) );
	$agree        = ! empty( $_POST['agree'] );

	// ── Validate ────────────────────────────────────────────────────────
	$field_errors = array();

	if ( ! $peptide_name ) {
		$field_errors['peptide_name'] = __( 'Please enter the peptide name.', 'peptide-dictionary' );
	}

	$allowed_applications = array( 'reconstitution', 'titration', 'pharmacokinetics', 'stability', 'blend', 'other' );
	if ( ! in_array( $application, $allowed_applications, true ) ) {
		$field_errors['application'] = __( 'Please select a research application.', 'peptide-dictionary' );
	}

	if ( ! $agree ) {
		wp_send_json_error( array( 'message' => __( 'You must agree to the submission terms.', 'peptide-dictionary' ) ) );
	}

	if ( $field_errors ) {
		wp_send_json_error( array( 'fields' => $field_errors ) );
	}

	// ── Save as a custom post ────────────────────────────────────────────
	$current_user = wp_get_current_user();
	$post_title   = sprintf( 'Protocol Request: %s', $peptide_name );

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'pd_protocol_req',
			'post_title'  => $post_title,
			'post_status' => 'private',
			'post_author' => get_current_user_id(),
		)
	);

	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_pd_req_peptide_name', $peptide_name );
		update_post_meta( $post_id, '_pd_req_cas_number',   $cas_number );
		update_post_meta( $post_id, '_pd_req_application',  $application );
		update_post_meta( $post_id, '_pd_req_pubmed_ids',   $pubmed_ids );
		update_post_meta( $post_id, '_pd_req_notes',        $notes );
		update_post_meta( $post_id, '_pd_req_user_email',   $current_user->user_email );
		update_post_meta( $post_id, '_pd_req_user_name',    $current_user->display_name ?: $current_user->user_login );
		update_post_meta( $post_id, '_pd_req_submitted_at', current_time( 'mysql' ) );
	}

	// ── Shared data ──────────────────────────────────────────────────────
	$site_name   = get_bloginfo( 'name' );
	$admin_email = function_exists( 'pd_email_settings' ) ? pd_email_settings()['from_email'] : get_option( 'admin_email' );
	$user_name   = $current_user->display_name ?: $current_user->user_login;
	$admin_url   = $post_id ? admin_url( 'post.php?post=' . $post_id . '&action=edit' ) : admin_url( 'admin.php?page=pd-customers' );

	$application_labels = array(
		'reconstitution'   => 'Reconstitution Guide',
		'titration'        => 'Titration / Dosing Schedule',
		'pharmacokinetics' => 'Pharmacokinetic Reference',
		'stability'        => 'Stability & Storage Data',
		'blend'            => 'Blend / Stack Protocol',
		'other'            => 'Other',
	);
	$application_label = $application_labels[ $application ] ?? $application;

	// ── Helper: one data row for the summary table ────────────────────────
	$row = function( string $label, string $value ): string {
		return '<tr>
			<td style="padding:6px 12px 6px 0;font-size:13px;color:#64748b;white-space:nowrap;vertical-align:top;">' . esc_html( $label ) . '</td>
			<td style="padding:6px 0;font-size:13px;color:#1e293b;vertical-align:top;">' . esc_html( $value ) . '</td>
		</tr>';
	};

	$summary_rows =
		$row( 'Peptide Name',  $peptide_name )
		. $row( 'CAS Number',  $cas_number ?: '—' )
		. $row( 'Application', $application_label )
		. ( $pubmed_ids ? $row( 'References', $pubmed_ids ) : '' )
		. ( $notes      ? $row( 'Notes',      $notes )      : '' );

	$summary_table = '<table style="width:100%;border-collapse:collapse;margin:12px 0 4px;">' . $summary_rows . '</table>';

	// ── Resolve email settings ────────────────────────────────────────────
	$es = function_exists( 'pd_email_settings' ) ? pd_email_settings() : array();

	$req_extra = array(
		'{{user_name}}'        => $user_name,
		'{{user_email}}'       => $current_user->user_email,
		'{{peptide_name}}'     => $peptide_name,
		'{{cas_number}}'       => $cas_number ?: '—',
		'{{application}}'      => $application_label,
		'{{references_line}}'  => $pubmed_ids ? "References: $pubmed_ids" : '',
		'{{notes_line}}'       => $notes      ? "Notes: $notes\n"         : '',
		'{{admin_url}}'        => $admin_url,
	);

	// ── Admin notification ────────────────────────────────────────────────
	$admin_subject = isset( $es['req_admin_subject'] )
		? pd_replace_placeholders( $es['req_admin_subject'], $req_extra )
		: sprintf( '[%s] New Protocol Request: %s', $site_name, $peptide_name );

	$admin_plain = isset( $es['req_admin_body'] )
		? pd_replace_placeholders( $es['req_admin_body'], $req_extra )
		: sprintf( "New protocol request on %s.\n\nPeptide: %s\nCAS: %s\nApplication: %s\n\nSubmitted by: %s <%s>\n\nView: %s",
			$site_name, $peptide_name, $cas_number ?: '—', $application_label,
			$user_name, $current_user->user_email, $admin_url );

	if ( function_exists( 'pd_send_mail' ) && function_exists( 'pd_email_html_template' ) && function_exists( 'pd_email_button' ) ) {
		$admin_inner = '
<p style="margin:0 0 4px;font-size:18px;font-weight:800;color:#1e293b;">New Protocol Request</p>
<p style="margin:0 0 16px;color:#64748b;font-size:13px;">Submitted by <strong>' . esc_html( $user_name ) . '</strong> (' . esc_html( $current_user->user_email ) . ')</p>'
			. $summary_table
			. pd_email_button( $admin_url, 'Review in Admin →' );
		pd_send_mail( $admin_email, $admin_subject, $admin_plain, 'system', pd_email_html_template( $admin_subject, $admin_inner ) );
	} else {
		wp_mail( $admin_email, $admin_subject, $admin_plain );
	}

	// ── User confirmation ─────────────────────────────────────────────────
	$user_subject = isset( $es['req_user_subject'] )
		? pd_replace_placeholders( $es['req_user_subject'], $req_extra )
		: sprintf( '[%s] Your Protocol Request Has Been Received', $site_name );

	$user_plain = isset( $es['req_user_body'] )
		? pd_replace_placeholders( $es['req_user_body'], $req_extra )
		: sprintf( "Hi %s,\n\nThank you for your protocol request on %s.\n\nPeptide: %s\nApplication: %s\n\n— The %s Editorial Team",
			$user_name, $site_name, $peptide_name, $application_label, $site_name );

	$user_plain_html = isset( $es['req_user_body'] )
		? pd_replace_placeholders( $es['req_user_body'], $req_extra, true )
		: esc_html( $user_plain );

	$user_sent = false;
	if ( function_exists( 'pd_send_mail' ) && function_exists( 'pd_email_html_template' ) ) {
		$user_inner = '
<p style="margin:0 0 8px;font-size:18px;font-weight:800;color:#1e293b;">Request Received</p>'
			. '<p style="margin:0 0 16px;color:#1e293b;font-size:15px;line-height:1.7;">' . wp_kses_post( nl2br( $user_plain_html ) ) . '</p>';
		$user_footer = '<p style="margin:0;font-size:12px;">You received this because you submitted a protocol request on <a href="' . esc_url( home_url() ) . '" style="color:#1a7a4e;">' . esc_html( $site_name ) . '</a>.</p>';
		$user_sent = pd_send_mail( $current_user->user_email, $user_subject, $user_plain, 'system', pd_email_html_template( $user_subject, $user_inner, $user_footer ) );
	} else {
		$user_sent = (bool) wp_mail( $current_user->user_email, $user_subject, $user_plain );
	}

	if ( $post_id && ! is_wp_error( $post_id ) ) {
		pd_req_append_message(
			(int) $post_id,
			array(
				'direction' => 'outbound',
				'subject'   => $user_subject,
				'body'      => $user_plain,
				'sent_by'   => 'system',
				'success'   => $user_sent,
			)
		);
	}

	wp_send_json_success( array( 'message' => __( 'Request submitted successfully.', 'peptide-dictionary' ) ) );
}

/* ── Register the custom post type for storing requests ─────────────────── */

add_action( 'init', 'pd_register_protocol_request_cpt' );

function pd_register_protocol_request_cpt() {
	register_post_type(
		'pd_protocol_req',
		array(
			'label'         => __( 'Requests', 'peptide-dictionary' ),
			'labels'        => array(
				'name'               => __( 'Requests', 'peptide-dictionary' ),
				'singular_name'      => __( 'Request', 'peptide-dictionary' ),
				'menu_name'          => __( 'Requests', 'peptide-dictionary' ),
				'all_items'          => __( 'Requests', 'peptide-dictionary' ),
				'view_item'          => __( 'View Request', 'peptide-dictionary' ),
				'edit_item'          => __( 'View Request', 'peptide-dictionary' ),
				'search_items'       => __( 'Search Requests', 'peptide-dictionary' ),
				'not_found'          => __( 'No requests found.', 'peptide-dictionary' ),
				'not_found_in_trash' => __( 'No requests found in Trash.', 'peptide-dictionary' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => 'pd-customers',
			'capability_type' => 'post',
			'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'  => true,
			'supports'      => array( 'title' ),
			'has_archive'   => false,
		)
	);
}

/** Classic (empty) block editor is useless here — all data lives in meta. */
add_filter( 'use_block_editor_for_post_type', 'pd_req_disable_block_editor', 10, 2 );

function pd_req_disable_block_editor( $use, $post_type ) {
	if ( 'pd_protocol_req' === $post_type ) {
		return false;
	}
	return $use;
}

/* ── List row actions: View (not Edit / Quick Edit) ─────────────────────── */

add_filter( 'post_row_actions', 'pd_req_row_actions', 10, 2 );

function pd_req_row_actions( $actions, $post ) {
	if ( 'pd_protocol_req' !== $post->post_type ) {
		return $actions;
	}

	$view_url = get_edit_post_link( $post->ID, 'raw' );
	$new      = array();

	if ( $view_url && current_user_can( 'edit_post', $post->ID ) ) {
		$new['view'] = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( $view_url ),
			esc_attr( sprintf( __( 'View “%s”', 'peptide-dictionary' ), $post->post_title ) ),
			esc_html__( 'View', 'peptide-dictionary' )
		);
	}

	if ( ! empty( $actions['trash'] ) ) {
		$new['trash'] = $actions['trash'];
	} elseif ( ! empty( $actions['delete'] ) ) {
		$new['delete'] = $actions['delete'];
	}

	return $new;
}

/* ── Conversation helpers ───────────────────────────────────────────────── */

/**
 * @return array<int, array{id:string,direction:string,subject:string,body:string,date:string,sent_by:string,success:bool}>
 */
function pd_req_get_thread( int $post_id ): array {
	$thread = get_post_meta( $post_id, '_pd_req_emails', true );
	return is_array( $thread ) ? $thread : array();
}

/**
 * Append a message to the request conversation thread.
 *
 * @param array{direction?:string,subject?:string,body?:string,sent_by?:string,success?:bool,date?:string} $msg Message fields.
 */
function pd_req_append_message( int $post_id, array $msg ): array {
	$thread   = pd_req_get_thread( $post_id );
	$entry    = array(
		'id'        => uniqid( 'msg_', true ),
		'direction' => in_array( $msg['direction'] ?? '', array( 'outbound', 'inbound' ), true ) ? $msg['direction'] : 'outbound',
		'subject'   => sanitize_text_field( $msg['subject'] ?? '' ),
		'body'      => sanitize_textarea_field( $msg['body'] ?? '' ),
		'date'      => ! empty( $msg['date'] ) ? sanitize_text_field( $msg['date'] ) : current_time( 'mysql' ),
		'sent_by'   => sanitize_text_field( $msg['sent_by'] ?? '' ),
		'success'   => ! empty( $msg['success'] ),
	);
	$thread[] = $entry;
	update_post_meta( $post_id, '_pd_req_emails', $thread );
	return $entry;
}

/**
 * Render one conversation message as HTML (escaped).
 *
 * @param array{direction?:string,subject?:string,body?:string,date?:string,sent_by?:string,success?:bool} $msg Message.
 */
function pd_req_message_html( array $msg ): string {
	$is_out = ( $msg['direction'] ?? 'outbound' ) === 'outbound';
	ob_start();
	?>
	<article class="pd-req-msg <?php echo $is_out ? 'pd-req-msg--outbound' : 'pd-req-msg--inbound'; ?>">
		<div class="pd-req-msg__meta">
			<span class="pd-req-msg__badge <?php echo $is_out ? 'pd-req-msg__badge--out' : 'pd-req-msg__badge--in'; ?>">
				<?php echo $is_out ? esc_html__( 'Sent', 'peptide-dictionary' ) : esc_html__( 'Customer', 'peptide-dictionary' ); ?>
			</span>
			<?php if ( $is_out && empty( $msg['success'] ) ) : ?>
				<span class="pd-req-msg__badge pd-req-msg__badge--fail"><?php esc_html_e( 'Failed', 'peptide-dictionary' ); ?></span>
			<?php endif; ?>
			<span><?php echo esc_html( $msg['date'] ?? '' ); ?></span>
			<?php if ( ! empty( $msg['sent_by'] ) ) : ?>
				<span><?php echo esc_html( $msg['sent_by'] ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $msg['subject'] ) ) : ?>
			<p class="pd-req-msg__subject"><?php echo esc_html( $msg['subject'] ); ?></p>
		<?php endif; ?>
		<pre class="pd-req-msg__body"><?php echo esc_html( $msg['body'] ?? '' ); ?></pre>
	</article>
	<?php
	return (string) ob_get_clean();
}

/* ── Read-only detail + email meta boxes on the view screen ─────────────── */

add_action( 'add_meta_boxes_pd_protocol_req', 'pd_req_register_metabox' );
add_action( 'admin_head-post.php', 'pd_req_admin_head_styles' );
add_action( 'admin_enqueue_scripts', 'pd_req_admin_enqueue' );

function pd_req_register_metabox() {
	// Read-only submissions — no Publish / Update sidebar.
	remove_meta_box( 'submitdiv', 'pd_protocol_req', 'side' );
	remove_meta_box( 'slugdiv', 'pd_protocol_req', 'normal' );

	add_meta_box(
		'pd_req_details',
		__( 'Request Details', 'peptide-dictionary' ),
		'pd_req_render_metabox',
		'pd_protocol_req',
		'normal',
		'high'
	);

	add_meta_box(
		'pd_req_conversation',
		__( 'Conversation', 'peptide-dictionary' ),
		'pd_req_render_conversation',
		'pd_protocol_req',
		'normal',
		'default'
	);

	add_meta_box(
		'pd_req_email',
		__( 'Email Customer', 'peptide-dictionary' ),
		'pd_req_render_email_metabox',
		'pd_protocol_req',
		'side',
		'high'
	);
}

function pd_req_admin_enqueue( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'pd_protocol_req' !== $screen->post_type ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $post_id ) {
		global $post;
		$post_id = ( $post instanceof WP_Post ) ? (int) $post->ID : 0;
	}
	wp_enqueue_script( 'jquery' );
	wp_add_inline_script(
		'jquery',
		'window.pdReqEmail = ' . wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'pd_req_email_' . $post_id ),
				'postId'  => $post_id,
				'i18n'    => array(
					'sending' => __( 'Sending…', 'peptide-dictionary' ),
					'send'    => __( 'Send Email', 'peptide-dictionary' ),
					'logging' => __( 'Saving…', 'peptide-dictionary' ),
					'log'     => __( 'Log Reply', 'peptide-dictionary' ),
				),
			)
		) . ';
		jQuery(function($){
			function pdReqNotify($el, ok, msg){
				$el.removeClass("notice-success notice-error is-dismissible")
					.addClass(ok ? "notice-success" : "notice-error")
					.html("<p>"+msg+"</p>").show();
			}
			function pdReqAppendMsg(html){
				var $thread = $("#pd-req-thread");
				if (!$thread.length) { return; }
				$thread.find(".pd-req-thread-empty").remove();
				$thread.append(html);
				var el = $thread.get(0);
				if (el) { el.scrollTop = el.scrollHeight; }
			}
			// Read-only request screen — never let WP save/reload this post.
			var postForm = document.getElementById("post");
			if (postForm) {
				postForm.addEventListener("submit", function(e){
					e.preventDefault();
					e.stopImmediatePropagation();
					return false;
				}, true);
			}
			$("#post").on("submit", function(e){
				e.preventDefault();
				e.stopImmediatePropagation();
				return false;
			});
			$("#pd-req-send-email, #pd-req-log-reply").on("keydown", "input", function(e){
				if (e.key === "Enter") {
					e.preventDefault();
					e.stopPropagation();
					return false;
				}
			});
			$(document).on("click", "#pd-req-send-btn", function(e){
				e.preventDefault();
				e.stopImmediatePropagation();
				var $btn = $(this), $notice = $("#pd-req-email-notice");
				var postId = pdReqEmail.postId || $("#post_ID").val();
				$btn.prop("disabled", true).text(pdReqEmail.i18n.sending);
				$.post(pdReqEmail.ajaxUrl, {
					action: "pd_req_send_email",
					nonce: pdReqEmail.nonce,
					post_id: postId,
					subject: $("#pd-req-email-subject").val(),
					body: $("#pd-req-email-body").val()
				}).done(function(res){
					if(res && res.success){
						pdReqNotify($notice, true, res.data.message);
						if (res.data.html) { pdReqAppendMsg(res.data.html); }
						$("#pd-req-email-body").val("");
					} else {
						pdReqNotify($notice, false, (res && res.data && res.data.message) || "Failed to send.");
					}
				}).fail(function(){
					pdReqNotify($notice, false, "Request failed. Please try again.");
				}).always(function(){
					$btn.prop("disabled", false).text(pdReqEmail.i18n.send);
				});
				return false;
			});
			$(document).on("click", "#pd-req-log-btn", function(e){
				e.preventDefault();
				e.stopImmediatePropagation();
				var $btn = $(this), $notice = $("#pd-req-log-notice");
				var postId = pdReqEmail.postId || $("#post_ID").val();
				$btn.prop("disabled", true).text(pdReqEmail.i18n.logging);
				$.post(pdReqEmail.ajaxUrl, {
					action: "pd_req_log_reply",
					nonce: pdReqEmail.nonce,
					post_id: postId,
					subject: $("#pd-req-log-subject").val(),
					body: $("#pd-req-log-body").val()
				}).done(function(res){
					if(res && res.success){
						pdReqNotify($notice, true, res.data.message);
						if (res.data.html) { pdReqAppendMsg(res.data.html); }
						$("#pd-req-log-body").val("");
					} else {
						pdReqNotify($notice, false, (res && res.data && res.data.message) || "Failed to save.");
					}
				}).fail(function(){
					pdReqNotify($notice, false, "Request failed. Please try again.");
				}).always(function(){
					$btn.prop("disabled", false).text(pdReqEmail.i18n.log);
				});
				return false;
			});
		});'
	);
}

function pd_req_admin_head_styles() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'pd_protocol_req' !== $screen->post_type ) {
		return;
	}
	?>
	<style>
		/* Submission detail view — hide unused editor chrome */
		body.post-type-pd_protocol_req #postdivrich,
		body.post-type-pd_protocol_req #post-body-content .wp-editor-expand,
		body.post-type-pd_protocol_req #titlediv #edit-slug-box,
		body.post-type-pd_protocol_req #submitdiv {
			display: none !important;
		}
		body.post-type-pd_protocol_req #titlediv input#title {
			background: #f8fafc;
			pointer-events: none;
			color: #0f172a;
		}
		.pd-req-table { width: 100%; border-collapse: collapse; }
		.pd-req-table th {
			text-align: left; width: 180px; padding: 10px 12px 10px 0;
			font-size: 12px; text-transform: uppercase; letter-spacing: .04em;
			color: #64748b; vertical-align: top; font-weight: 700;
		}
		.pd-req-table td {
			padding: 10px 0; font-size: 14px; color: #0f172a; vertical-align: top;
			border-bottom: 1px solid #f1f5f9;
		}
		.pd-req-table tr:last-child td { border-bottom: none; }
		.pd-req-notes {
			white-space: pre-wrap; background: #f8fafc; border: 1px solid #e2e8f0;
			border-radius: 8px; padding: 12px 14px; margin: 0;
		}
		/* Side meta box forms — beat WP admin label/input floats */
		#pd_req_email .inside,
		#pd_req_conversation .pd-req-log-panel {
			margin: 0;
			padding-top: 8px;
		}
		.pd-req-email-form {
			margin: 0;
		}
		.pd-req-email-form .pd-req-field {
			display: flex !important;
			flex-direction: column;
			align-items: stretch;
			float: none;
			clear: both;
			margin: 0 0 14px;
			padding: 0;
			width: 100%;
			box-sizing: border-box;
			gap: 6px;
		}
		.pd-req-email-form .pd-req-field > label {
			display: block !important;
			float: none !important;
			width: auto !important;
			margin: 0 !important;
			padding: 0 !important;
			font-size: 12px;
			font-weight: 600;
			line-height: 1.3;
			color: #475569;
		}
		.pd-req-email-form input.widefat,
		.pd-req-email-form textarea.widefat,
		.pd-req-email-form input.pd-req-to-input {
			display: block !important;
			float: none !important;
			clear: both;
			width: 100% !important;
			max-width: 100% !important;
			min-width: 0 !important;
			box-sizing: border-box !important;
			margin: 0 !important;
		}
		.pd-req-email-form textarea.widefat {
			min-height: 140px;
			resize: vertical;
			line-height: 1.45;
		}
		.pd-req-email-form .pd-req-to-card {
			display: block !important;
			float: none !important;
			width: 100%;
			box-sizing: border-box;
			margin: 0;
			padding: 10px 12px;
			background: #f6f7f7;
			border: 1px solid #8c8f94;
			border-radius: 4px;
			box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
		}
		.pd-req-email-form .pd-req-to-card__name {
			display: block;
			font-size: 13px;
			font-weight: 600;
			line-height: 1.35;
			color: #1d2327;
			margin: 0 0 2px;
		}
		.pd-req-email-form .pd-req-to-card__email {
			display: block;
			font-size: 12px;
			line-height: 1.35;
			color: #50575e;
			word-break: break-all;
		}
		.pd-req-email-form .button-primary {
			width: 100%;
			text-align: center;
			height: auto;
			padding: 8px 12px;
			margin: 0;
		}
		.pd-req-thread { display: flex; flex-direction: column; gap: 12px; }
		.pd-req-msg {
			border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; background: #fff;
		}
		.pd-req-msg--outbound { border-left: 3px solid #1a7a4e; }
		.pd-req-msg--inbound { border-left: 3px solid #3498db; background: #f8fbff; }
		.pd-req-msg__meta {
			display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center;
			margin: 0 0 8px; font-size: 12px; color: #64748b;
		}
		.pd-req-msg__badge {
			display: inline-block; font-size: 10px; font-weight: 700; letter-spacing: .04em;
			text-transform: uppercase; padding: 2px 7px; border-radius: 999px;
		}
		.pd-req-msg__badge--out { background: #e8f5ef; color: #15613c; }
		.pd-req-msg__badge--in { background: #e8f4fc; color: #1d6fa5; }
		.pd-req-msg__badge--fail { background: #fef2f2; color: #b91c1c; }
		.pd-req-msg__subject { margin: 0 0 6px; font-size: 13px; font-weight: 700; color: #0f172a; }
		.pd-req-msg__body {
			margin: 0; white-space: pre-wrap; font-size: 13px; line-height: 1.55; color: #334155;
		}
		.pd-req-thread-empty { margin: 0; color: #64748b; font-size: 13px; }
		#pd-req-email-notice, #pd-req-log-notice { display: none; margin: 0 0 12px; }
		.pd-req-log-toggle { margin-top: 8px; }
		.pd-req-log-panel { display: none; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e2e8f0; }
	</style>
	<?php
}

function pd_req_render_metabox( $post ) {
	$labels = array(
		'reconstitution'   => __( 'Reconstitution Guide', 'peptide-dictionary' ),
		'titration'        => __( 'Titration / Dosing Schedule', 'peptide-dictionary' ),
		'pharmacokinetics' => __( 'Pharmacokinetic Reference', 'peptide-dictionary' ),
		'stability'        => __( 'Stability & Storage Data', 'peptide-dictionary' ),
		'blend'            => __( 'Blend / Stack Protocol', 'peptide-dictionary' ),
		'other'            => __( 'Other', 'peptide-dictionary' ),
	);

	$peptide = (string) get_post_meta( $post->ID, '_pd_req_peptide_name', true );
	$cas     = (string) get_post_meta( $post->ID, '_pd_req_cas_number', true );
	$app     = (string) get_post_meta( $post->ID, '_pd_req_application', true );
	$refs    = (string) get_post_meta( $post->ID, '_pd_req_pubmed_ids', true );
	$notes   = (string) get_post_meta( $post->ID, '_pd_req_notes', true );
	$name    = (string) get_post_meta( $post->ID, '_pd_req_user_name', true );
	$email   = (string) get_post_meta( $post->ID, '_pd_req_user_email', true );
	$when    = (string) get_post_meta( $post->ID, '_pd_req_submitted_at', true );

	$rows = array(
		__( 'Peptide Name', 'peptide-dictionary' )  => $peptide ?: '—',
		__( 'CAS Number', 'peptide-dictionary' )    => $cas ?: '—',
		__( 'Application', 'peptide-dictionary' )   => $labels[ $app ] ?? ( $app ?: '—' ),
		__( 'References', 'peptide-dictionary' )    => $refs ?: '—',
		__( 'Submitted By', 'peptide-dictionary' )  => $name ? ( $name . ( $email ? ' <' . $email . '>' : '' ) ) : ( $email ?: '—' ),
		__( 'Submitted At', 'peptide-dictionary' )  => $when ?: get_the_date( 'Y-m-d H:i', $post ),
	);
	?>
	<table class="pd-req-table">
		<?php foreach ( $rows as $label => $value ) : ?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td><?php echo esc_html( $value ); ?></td>
		</tr>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Notes', 'peptide-dictionary' ); ?></th>
			<td>
				<?php if ( $notes ) : ?>
					<pre class="pd-req-notes"><?php echo esc_html( $notes ); ?></pre>
				<?php else : ?>
					—
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<p style="margin:16px 0 0;color:#64748b;font-size:12px;">
		<?php esc_html_e( 'Protocol requests are read-only submissions. Use Trash on the list screen to remove a request.', 'peptide-dictionary' ); ?>
	</p>
	<?php
}

function pd_req_render_conversation( $post ) {
	$thread = pd_req_get_thread( (int) $post->ID );
	?>
	<div id="pd-req-thread" class="pd-req-thread">
		<?php if ( ! $thread ) : ?>
			<p class="pd-req-thread-empty">
				<?php esc_html_e( 'No emails yet. Use Email Customer on the right to start the conversation.', 'peptide-dictionary' ); ?>
			</p>
		<?php else : ?>
			<?php foreach ( $thread as $msg ) : ?>
				<?php echo pd_req_message_html( $msg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper ?>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div class="pd-req-log-toggle">
		<button type="button" class="button-link" id="pd-req-toggle-log">
			<?php esc_html_e( '+ Log a customer reply', 'peptide-dictionary' ); ?>
		</button>
	</div>
	<div class="pd-req-log-panel" id="pd-req-log-panel">
		<div id="pd-req-log-notice" class="notice"></div>
		<div id="pd-req-log-reply" class="pd-req-email-form">
			<p class="pd-req-field">
				<label for="pd-req-log-subject"><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></label>
				<input type="text" class="widefat" id="pd-req-log-subject" value="<?php echo esc_attr( 'Re: ' . $post->post_title ); ?>">
			</p>
			<p class="pd-req-field">
				<label for="pd-req-log-body"><?php esc_html_e( 'Reply text', 'peptide-dictionary' ); ?></label>
				<textarea class="widefat" id="pd-req-log-body" rows="5" placeholder="<?php esc_attr_e( 'Paste the customer’s email reply here…', 'peptide-dictionary' ); ?>"></textarea>
			</p>
			<p class="pd-req-field" style="margin-bottom:0;">
				<button type="button" class="button" id="pd-req-log-btn"><?php esc_html_e( 'Log Reply', 'peptide-dictionary' ); ?></button>
			</p>
		</div>
		<p style="margin:8px 0 0;font-size:12px;color:#64748b;">
			<?php esc_html_e( 'Inbound email is not imported automatically. Paste replies you received so the thread stays complete.', 'peptide-dictionary' ); ?>
		</p>
	</div>
	<script>
	jQuery(function($){
		$("#pd-req-toggle-log").on("click", function(){
			$("#pd-req-log-panel").slideToggle(150);
		});
	});
	</script>
	<?php
}

function pd_req_render_email_metabox( $post ) {
	$email   = (string) get_post_meta( $post->ID, '_pd_req_user_email', true );
	$name    = (string) get_post_meta( $post->ID, '_pd_req_user_name', true );
	$peptide = (string) get_post_meta( $post->ID, '_pd_req_peptide_name', true );
	$site    = get_bloginfo( 'name' );
	$default_subject = sprintf(
		/* translators: 1: site name, 2: peptide name */
		__( '[%1$s] Re: Protocol Request — %2$s', 'peptide-dictionary' ),
		$site,
		$peptide ?: $post->post_title
	);
	$default_body = sprintf(
		/* translators: 1: customer name, 2: peptide name, 3: site name */
		__( "Hi %1\$s,\n\nRegarding your protocol request for %2\$s:\n\n\n\n— The %3\$s Editorial Team", 'peptide-dictionary' ),
		$name ?: __( 'there', 'peptide-dictionary' ),
		$peptide ?: __( 'your peptide', 'peptide-dictionary' ),
		$site
	);
	?>
	<div id="pd-req-email-notice" class="notice"></div>
	<?php if ( ! $email || ! is_email( $email ) ) : ?>
		<p style="margin:0;color:#b91c1c;">
			<?php esc_html_e( 'This request has no valid customer email on file.', 'peptide-dictionary' ); ?>
		</p>
	<?php else : ?>
		<div id="pd-req-send-email" class="pd-req-email-form">
			<p class="pd-req-field">
				<label><?php esc_html_e( 'To', 'peptide-dictionary' ); ?></label>
				<span class="pd-req-to-card">
					<?php if ( $name ) : ?>
						<strong class="pd-req-to-card__name"><?php echo esc_html( $name ); ?></strong>
					<?php endif; ?>
					<span class="pd-req-to-card__email"><?php echo esc_html( $email ); ?></span>
				</span>
			</p>
			<p class="pd-req-field">
				<label for="pd-req-email-subject"><?php esc_html_e( 'Subject', 'peptide-dictionary' ); ?></label>
				<input type="text" class="widefat" id="pd-req-email-subject" value="<?php echo esc_attr( $default_subject ); ?>">
			</p>
			<p class="pd-req-field">
				<label for="pd-req-email-body"><?php esc_html_e( 'Message', 'peptide-dictionary' ); ?></label>
				<textarea class="widefat" id="pd-req-email-body" rows="8"><?php echo esc_textarea( $default_body ); ?></textarea>
			</p>
			<p class="pd-req-field" style="margin-bottom:0;">
				<button type="button" class="button button-primary button-large" id="pd-req-send-btn">
					<?php esc_html_e( 'Send Email', 'peptide-dictionary' ); ?>
				</button>
			</p>
		</div>
	<?php endif; ?>
	<?php
}

/* ── AJAX: send email / log inbound reply ───────────────────────────────── */

add_action( 'wp_ajax_pd_req_send_email', 'pd_req_ajax_send_email' );
add_action( 'wp_ajax_pd_req_log_reply', 'pd_req_ajax_log_reply' );

function pd_req_ajax_send_email() {
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $post_id || ! check_ajax_referer( 'pd_req_email_' . $post_id, 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'peptide-dictionary' ) ) );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to email this customer.', 'peptide-dictionary' ) ) );
	}

	$post = get_post( $post_id );
	if ( ! $post || 'pd_protocol_req' !== $post->post_type ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'peptide-dictionary' ) ) );
	}

	$to      = (string) get_post_meta( $post_id, '_pd_req_user_email', true );
	$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
	$body    = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );

	if ( ! $to || ! is_email( $to ) ) {
		wp_send_json_error( array( 'message' => __( 'Customer email is missing or invalid.', 'peptide-dictionary' ) ) );
	}
	if ( ! $subject || ! $body ) {
		wp_send_json_error( array( 'message' => __( 'Subject and message are required.', 'peptide-dictionary' ) ) );
	}

	$admin = wp_get_current_user();
	$sent_by = $admin->user_email ?: $admin->display_name ?: 'admin';

	$ok = false;
	if ( function_exists( 'pd_send_mail' ) ) {
		$ok = pd_send_mail( $to, $subject, $body, $sent_by );
	} else {
		$ok = (bool) wp_mail( $to, $subject, $body );
	}

	$entry = pd_req_append_message(
		$post_id,
		array(
			'direction' => 'outbound',
			'subject'   => $subject,
			'body'      => $body,
			'sent_by'   => $sent_by,
			'success'   => $ok,
		)
	);

	if ( ! $ok ) {
		wp_send_json_error(
			array(
				'message' => __( 'Email failed to send. It was still logged on this request.', 'peptide-dictionary' ),
				'html'    => pd_req_message_html( $entry ),
			)
		);
	}

	wp_send_json_success(
		array(
			'message' => __( 'Email sent and added to the conversation.', 'peptide-dictionary' ),
			'html'    => pd_req_message_html( $entry ),
		)
	);
}

function pd_req_ajax_log_reply() {
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $post_id || ! check_ajax_referer( 'pd_req_email_' . $post_id, 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'peptide-dictionary' ) ) );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to update this request.', 'peptide-dictionary' ) ) );
	}

	$post = get_post( $post_id );
	if ( ! $post || 'pd_protocol_req' !== $post->post_type ) {
		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'peptide-dictionary' ) ) );
	}

	$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
	$body    = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );
	if ( ! $body ) {
		wp_send_json_error( array( 'message' => __( 'Reply text is required.', 'peptide-dictionary' ) ) );
	}

	$customer = (string) get_post_meta( $post_id, '_pd_req_user_email', true );
	$entry    = pd_req_append_message(
		$post_id,
		array(
			'direction' => 'inbound',
			'subject'   => $subject,
			'body'      => $body,
			'sent_by'   => $customer ?: 'customer',
			'success'   => true,
		)
	);

	wp_send_json_success(
		array(
			'message' => __( 'Customer reply logged.', 'peptide-dictionary' ),
			'html'    => pd_req_message_html( $entry ),
		)
	);
}

/* ── Admin columns for the request list ─────────────────────────────────── */

add_filter( 'manage_pd_protocol_req_posts_columns', 'pd_req_columns' );
add_action( 'manage_pd_protocol_req_posts_custom_column', 'pd_req_column_content', 10, 2 );

function pd_req_columns( $cols ) {
	return array(
		'cb'               => $cols['cb'],
		'title'            => __( 'Peptide', 'peptide-dictionary' ),
		'pd_req_app'       => __( 'Application', 'peptide-dictionary' ),
		'pd_req_refs'      => __( 'References', 'peptide-dictionary' ),
		'pd_req_user'      => __( 'Submitted By', 'peptide-dictionary' ),
		'pd_req_date'      => __( 'Date', 'peptide-dictionary' ),
	);
}

function pd_req_column_content( $column, $post_id ) {
	$labels = array(
		'reconstitution'   => 'Reconstitution',
		'titration'        => 'Titration',
		'pharmacokinetics' => 'Pharmacokinetics',
		'stability'        => 'Stability',
		'blend'            => 'Blend / Stack',
		'other'            => 'Other',
	);
	switch ( $column ) {
		case 'pd_req_app':
			$app = get_post_meta( $post_id, '_pd_req_application', true );
			echo esc_html( $labels[ $app ] ?? $app );
			break;
		case 'pd_req_refs':
			echo esc_html( get_post_meta( $post_id, '_pd_req_pubmed_ids', true ) );
			break;
		case 'pd_req_user':
			$name  = get_post_meta( $post_id, '_pd_req_user_name',  true );
			$email = get_post_meta( $post_id, '_pd_req_user_email', true );
			echo esc_html( $name ) . '<br><small style="color:#777">' . esc_html( $email ) . '</small>';
			break;
		case 'pd_req_date':
			echo esc_html( get_post_meta( $post_id, '_pd_req_submitted_at', true ) );
			break;
	}
}
