<?php
/**
 * Archive: Blend Protocols — redirects to the unified protocol archive.
 *
 * @package Peptide_Dictionary
 */
$redirect = get_post_type_archive_link( 'peptide_protocol' );
if ( $redirect ) {
	wp_redirect( $redirect, 301 );
	exit;
}
// Fallback: load the unified archive template.
require get_template_directory() . '/archive-peptide_protocol.php';
