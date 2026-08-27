<?php
/**
 * Archive: Stack Protocols — redirects to the unified protocol archive filtered by Stack.
 *
 * @package Peptide_Dictionary
 */
$base = get_post_type_archive_link( 'peptide_protocol' );
if ( $base ) {
	wp_safe_redirect( add_query_arg( 'type', 'peptide_stack', $base ), 301 );
	exit;
}
// Fallback: load the unified archive template.
require get_template_directory() . '/archive-peptide_protocol.php';
