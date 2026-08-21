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
	// Piggy-back on the main theme script handle (registered in functions.php).
	wp_localize_script(
		'peptide-dictionary-main', // main theme script handle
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

	if ( ! $pubmed_ids ) {
		$field_errors['pubmed_ids'] = __( 'Please provide at least one PubMed ID or DOI.', 'peptide-dictionary' );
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

	// ── Admin notification email ─────────────────────────────────────────
	$admin_email = get_option( 'admin_email' );
	$site_name   = get_bloginfo( 'name' );

	$application_labels = array(
		'reconstitution'  => 'Reconstitution Guide',
		'titration'       => 'Titration / Dosing Schedule',
		'pharmacokinetics'=> 'Pharmacokinetic Reference',
		'stability'       => 'Stability & Storage Data',
		'blend'           => 'Blend / Stack Protocol',
		'other'           => 'Other',
	);
	$application_label = $application_labels[ $application ] ?? $application;

	$admin_message = sprintf(
		"A new protocol request has been submitted on %s.\n\n" .
		"Peptide Name:  %s\n" .
		"CAS Number:    %s\n" .
		"Application:   %s\n" .
		"References:    %s\n\n" .
		"Submitted by:  %s <%s>\n" .
		"Notes:\n%s\n\n" .
		"View in admin: %s",
		$site_name,
		$peptide_name,
		$cas_number ?: '—',
		$application_label,
		$pubmed_ids,
		$current_user->display_name ?: $current_user->user_login,
		$current_user->user_email,
		$notes ?: '—',
		$post_id ? admin_url( 'post.php?post=' . $post_id . '&action=edit' ) : '—'
	);

	wp_mail(
		$admin_email,
		/* translators: site name + peptide name */
		sprintf( '[%s] New Protocol Request: %s', $site_name, $peptide_name ),
		$admin_message
	);

	// ── User confirmation email ──────────────────────────────────────────
	$user_message = sprintf(
		"Hi %s,\n\n" .
		"Thank you for submitting a protocol request on %s. " .
		"Our editorial team will review your submission and respond within 5–10 business days.\n\n" .
		"Submission Summary\n" .
		"──────────────────\n" .
		"Peptide Name:  %s\n" .
		"Application:   %s\n" .
		"References:    %s\n\n" .
		"If you have additional information to provide, simply reply to this email.\n\n" .
		"— The %s Editorial Team",
		$current_user->display_name ?: $current_user->user_login,
		$site_name,
		$peptide_name,
		$application_label,
		$pubmed_ids,
		$site_name
	);

	wp_mail(
		$current_user->user_email,
		/* translators: site name */
		sprintf( '[%s] Your Protocol Request Has Been Received', $site_name ),
		$user_message
	);

	wp_send_json_success( array( 'message' => __( 'Request submitted successfully.', 'peptide-dictionary' ) ) );
}

/* ── Register the custom post type for storing requests ─────────────────── */

add_action( 'init', 'pd_register_protocol_request_cpt' );

function pd_register_protocol_request_cpt() {
	register_post_type(
		'pd_protocol_req',
		array(
			'label'               => __( 'Protocol Requests', 'peptide-dictionary' ),
			'labels'              => array(
				'name'          => __( 'Protocol Requests', 'peptide-dictionary' ),
				'singular_name' => __( 'Protocol Request', 'peptide-dictionary' ),
				'menu_name'     => __( 'Protocol Requests', 'peptide-dictionary' ),
				'all_items'     => __( 'All Requests', 'peptide-dictionary' ),
				'view_item'     => __( 'View Request', 'peptide-dictionary' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=peptide',
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
			'supports'            => array( 'title' ),
			'has_archive'         => false,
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
