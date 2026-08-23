<?php
/**
 * Updates the existing Calculator page with the latest rich content.
 *
 * Run once from the browser:
 *   http://yourdomain.local/wp-content/themes/peptide-dictionary/dummy-data/update-calculator-page.php
 *
 * The script locates the page via the theme setting 'calculator_page', falls back to
 * slug 'calculator', then replaces its post_content with the canonical pattern.
 */

// Bootstrap WordPress.
$wp_root = dirname( __DIR__, 4 ); // themes/peptide-dictionary → wp-content → public → root
if ( ! file_exists( $wp_root . '/wp-load.php' ) ) {
	$wp_root = dirname( __DIR__, 5 );
}
if ( ! file_exists( $wp_root . '/wp-load.php' ) ) {
	die( 'WordPress root not found. Adjust the path in this script.' );
}
require_once $wp_root . '/wp-load.php';

if ( ! current_user_can( 'manage_options' ) ) {
	die( 'You must be logged in as an administrator to run this script.' );
}

// ── Find the calculator page ──────────────────────────────────────────────
require_once get_template_directory() . '/inc/setup/class-theme-pages.php';

$page_id = absint( get_option( 'peptide_dictionary_settings', [] )['calculator_page'] ?? 0 );

if ( ! $page_id ) {
	$page = get_page_by_path( 'calculator' );
	$page_id = $page ? $page->ID : 0;
}

if ( ! $page_id ) {
	die( 'Calculator page not found. Please use Peptide Settings → Theme Pages to assign it first.' );
}

// ── Build fresh content ───────────────────────────────────────────────────
$reflection = new ReflectionClass( 'PD_Theme_Pages' );
$method     = $reflection->getMethod( 'pattern_calculator' );
$method->setAccessible( true );
$new_content = $method->invoke( null );

// ── Update the page ───────────────────────────────────────────────────────
// Temporarily bypass kses so Gutenberg block comments survive.
kses_remove_filters();

$result = wp_update_post( array(
	'ID'           => $page_id,
	'post_content' => $new_content,
	'post_title'   => 'Peptide Reconstitution Calculator',
), true );

kses_init_filters();

if ( is_wp_error( $result ) ) {
	echo '<p style="color:red;">Error: ' . esc_html( $result->get_error_message() ) . '</p>';
} else {
	$url = get_permalink( $page_id );
	echo '<p style="font-family:sans-serif;color:green;font-size:16px;">
		✅ Calculator page (ID ' . $page_id . ') updated successfully.<br><br>
		<a href="' . esc_url( $url ) . '" style="color:#1a7a4e;">View page →</a>
		&nbsp;&nbsp;
		<a href="' . esc_url( get_edit_post_link( $page_id ) ) . '" style="color:#3498db;">Edit in admin →</a>
	</p>';
}
