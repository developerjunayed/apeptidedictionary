<?php
/**
 * One-time helper: set show_on_front + page_on_front correctly.
 *
 * Visit: http://peptidedictionary.local/wp-content/themes/peptide-dictionary/dummy-data/fix-front-page.php
 *
 * The script lists all pages so you can pick the right front-page ID,
 * then sets WordPress Reading settings accordingly.
 */

require_once dirname( __DIR__, 4 ) . '/wp-load.php'; // loads WP from theme dir

if ( ! current_user_can( 'manage_options' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	wp_die( 'Access denied.' );
}

// ── Optional: pass ?front_id=123 to set it ────────────────────────────────
$action_done = '';
if ( isset( $_GET['front_id'] ) ) {
	$fid = absint( $_GET['front_id'] );
	if ( $fid && 'publish' === get_post_status( $fid ) ) {
		update_option( 'page_on_front', $fid );
		update_option( 'show_on_front', 'page' );
		delete_transient( 'pd_blog_page_synced' );
		$action_done = "Set page_on_front = {$fid} and show_on_front = 'page'. Transient cleared.";
	}
}

// ── Current settings ─────────────────────────────────────────────────────
$show_on_front   = get_option( 'show_on_front' );
$page_on_front   = (int) get_option( 'page_on_front' );
$page_for_posts  = (int) get_option( 'page_for_posts' );
$front_title     = $page_on_front ? get_the_title( $page_on_front ) . " (ID {$page_on_front})" : '— not set —';
$blog_title      = $page_for_posts ? get_the_title( $page_for_posts ) . " (ID {$page_for_posts})" : '— not set —';

// ── List published pages ──────────────────────────────────────────────────
$pages = get_pages( array( 'post_status' => 'publish', 'number' => 100 ) );
?><!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Fix Front Page</title>
<style>
body{font-family:sans-serif;padding:2em;max-width:780px}
table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:6px 10px;text-align:left}
th{background:#eee}tr:nth-child(even){background:#f8f8f8}
.notice{background:#fffbe6;border:1px solid #e6b800;padding:12px;border-radius:4px;margin-bottom:1em}
.success{background:#e6f4e6;border:1px solid #4caf50}
a.btn{display:inline-block;background:#2271b1;color:#fff;padding:5px 12px;border-radius:3px;text-decoration:none;font-size:13px}
</style>
</head>
<body>
<h2>🔧 Fix WordPress Front Page Setting</h2>

<?php if ( $action_done ) : ?>
<p class="notice success"><strong>Done:</strong> <?php echo esc_html( $action_done ); ?></p>
<?php endif; ?>

<h3>Current Reading Settings</h3>
<ul>
  <li><strong>show_on_front:</strong> <?php echo esc_html( $show_on_front ); ?></li>
  <li><strong>page_on_front:</strong> <?php echo esc_html( $front_title ); ?></li>
  <li><strong>page_for_posts:</strong> <?php echo esc_html( $blog_title ); ?></li>
</ul>

<h3>Published Pages — click "Set as Front Page" to fix</h3>
<table>
<tr><th>ID</th><th>Title</th><th>Slug</th><th>Template</th><th>Action</th></tr>
<?php foreach ( $pages as $p ) :
	$tpl = get_post_meta( $p->ID, '_wp_page_template', true ) ?: 'default';
	$current = ( $p->ID === $page_on_front ) ? ' ← CURRENT' : '';
?>
<tr>
  <td><?php echo $p->ID; ?></td>
  <td><?php echo esc_html( $p->post_title . $current ); ?></td>
  <td><?php echo esc_html( $p->post_name ); ?></td>
  <td><?php echo esc_html( $tpl ); ?></td>
  <td><a class="btn" href="?front_id=<?php echo $p->ID; ?>">Set as Front Page</a></td>
</tr>
<?php endforeach; ?>
</table>

<p style="margin-top:2em;color:#666">After setting the correct page, visit <a href="<?php echo admin_url('options-reading.php'); ?>">Settings &gt; Reading</a> to verify, then resave if needed.</p>
</body>
</html>
