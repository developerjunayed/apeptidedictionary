<?php
/**
 * First-time / full site seeder — ONE URL for everything.
 *
 * Usage (logged in as Administrator):
 *   /wp-content/themes/peptide-dictionary/dummy-data/seed-all.php
 *
 * Optional:
 *   ?update=1     Force-update existing protocols/exemplars
 *   ?pages=1      Force-refresh managed theme page content
 *
 * Prefer Peptide Settings → “Add dummy data” on live installs.
 *
 * @package Peptide_Dictionary
 */

require_once dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! defined( 'ABSPATH' ) ) {
	die( 'WordPress failed to load.' );
}

if ( ! defined( 'WP_CLI' ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( 'Unauthorised. Log in as an administrator first.' );
}

require_once __DIR__ . '/seed-runner.php';

$force_update = isset( $_GET['update'] ) && '1' === $_GET['update'];
$force_pages  = isset( $_GET['pages'] ) && '1' === $_GET['pages'];

header( 'Content-Type: text/html; charset=utf-8' );
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Peptide Dictionary — Full Seed</title>
	<style>
		body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; max-width: 920px; margin: 2rem auto; padding: 0 1.25rem; color: #0f172a; background: #f8fafc; }
		h1 { font-size: 1.5rem; margin: 0 0 .35rem; }
		.sub { color: #64748b; font-size: .9rem; margin: 0 0 1.5rem; }
		.pd-seed-step { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.25rem; margin: 0 0 1.25rem; }
		.pd-seed-step h3 { font-size: 1rem; margin: 0 0 .75rem; color: #1a7a4e; }
		.badge { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #166534; border: 1px solid #bbf7d0; margin-left: .5rem; }
		pre { background: #0f172a; color: #e2e8f0; padding: 12px 14px; border-radius: 8px; overflow: auto; font-size: 12px; line-height: 1.5; }
		.ok { color: #15803d; }
		.links a { color: #1a7a4e; }
	</style>
</head>
<body>
	<h1>Full site seed<?php echo $force_update ? ' <span class="badge">update=1</span>' : ''; ?><?php echo $force_pages ? ' <span class="badge">pages=1</span>' : ''; ?></h1>
	<p class="sub">Protocols · exemplars · guides/articles · calculator · theme pages · reading settings</p>

<?php
pd_seed_run_all(
	array(
		'force_update' => $force_update,
		'force_pages'  => $force_pages,
		'echo'         => true,
	)
);

// Mark imported for this theme version (same lock as Settings button).
pd_seed_mark_dummy_imported();

$home_url = home_url( '/' );
$calc_id  = absint( ( get_option( 'peptide_dictionary_settings', array() ) )['calculator_page'] ?? 0 );
$calc_url = $calc_id ? get_permalink( $calc_id ) : home_url( '/calculator/' );
?>
	<div class="pd-seed-step links">
		<h3>Done</h3>
		<p class="ok"><strong>Seed finished.</strong> Option <code><?php echo esc_html( pd_seed_dummy_imported_option_key() ); ?></code> is set — the Settings “Add dummy data” button is now hidden for theme v<?php echo esc_html( pd_seed_theme_version() ); ?>.</p>
		<ul>
			<li><a href="<?php echo esc_url( $home_url ); ?>" target="_blank" rel="noopener">View homepage →</a></li>
			<li><a href="<?php echo esc_url( $calc_url ); ?>" target="_blank" rel="noopener">View calculator →</a></li>
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=peptide&page=peptide-dictionary-settings' ) ); ?>">Peptide Settings →</a></li>
		</ul>
	</div>
</body>
</html>
