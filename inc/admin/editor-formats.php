<?php
/**
 * Classic editor enhancements (TinyMCE + Quicktags).
 *
 * Adds superscript / subscript controls to all classic editors, including
 * the section-builder rich fields.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add superscript and subscript to the primary TinyMCE toolbar.
 *
 * @param array $buttons Toolbar buttons.
 * @return array
 */
function peptide_mce_buttons_superscript( $buttons ) {
	$insert_at = array_search( 'italic', $buttons, true );
	if ( false === $insert_at ) {
		$insert_at = array_search( 'bold', $buttons, true );
	}
	if ( false !== $insert_at ) {
		array_splice( $buttons, $insert_at + 1, 0, array( 'superscript', 'subscript' ) );
	} else {
		$buttons[] = 'superscript';
		$buttons[] = 'subscript';
	}
	return $buttons;
}
add_filter( 'mce_buttons', 'peptide_mce_buttons_superscript' );

/**
 * Ensure TinyMCE keeps <sup> / <sub>.
 *
 * @param array $init TinyMCE init settings.
 * @return array
 */
function peptide_tiny_mce_before_init( $init ) {
	if ( empty( $init['extended_valid_elements'] ) ) {
		$init['extended_valid_elements'] = 'sup[*],sub[*]';
	} else {
		$init['extended_valid_elements'] .= ',sup[*],sub[*]';
	}
	return $init;
}
add_filter( 'tiny_mce_before_init', 'peptide_tiny_mce_before_init' );

/**
 * Quicktags: Text-mode buttons for superscript / subscript.
 */
function peptide_quicktags_superscript() {
	if ( ! wp_script_is( 'quicktags', 'done' ) && ! wp_script_is( 'quicktags', 'enqueued' ) ) {
		return;
	}
	?>
	<script>
	(function () {
		if ( typeof QTags === 'undefined' ) return;
		QTags.addButton( 'pd_sup', 'sup', '<sup>', '</sup>', 's', 'Superscript', 120 );
		QTags.addButton( 'pd_sub', 'sub', '<sub>', '</sub>', '', 'Subscript', 121 );
	}());
	</script>
	<?php
}
add_action( 'admin_print_footer_scripts', 'peptide_quicktags_superscript' );
