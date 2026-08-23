<?php
/**
 * Peptide Dictionary — Mega Menu Builder
 *
 * Registers "Appearance → Navigation" as a fully custom admin page.
 * Stores the nav config as a JSON array in the option `pd_mega_menu_config`.
 *
 * Each item in the array has these keys:
 *   id         string   Unique item identifier.
 *   label      string   Display text in the navbar.
 *   url        string   Destination URL.
 *   type       string   link | mega-peptides | mega-blog | cta-button
 *   enabled    bool     Whether the item appears in the nav.
 *
 * Additional keys for type = mega-peptides:
 *   col1_label  string   Column 1 heading (default: 'Single Peptides')
 *   col1_count  int      Max items to show (default: 6)
 *   col2_label  string   Column 2 heading (default: 'Blends & Stacks')
 *   col2_count  int      Max items in col 2 (default: 6)
 *   cta_title   string   CTA box heading
 *   cta_desc    string   CTA box description
 *   cta_btn     string   CTA button label
 *   cta_url     string   CTA button link
 *
 * Additional keys for type = mega-blog:
 *   cat_count    int   Max categories to show (default: 6)
 *   posts_count  int   Max recent posts to show (default: 3)
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Mega_Menu_Admin {

	const OPTION_KEY  = 'pd_mega_menu_config';
	const PAGE_SLUG   = 'pd-navigation';
	const NONCE_KEY   = 'pd_mega_menu_save';

	public static function init(): void {
		add_action( 'admin_menu',            array( __CLASS__, 'register_page' ) );
		add_action( 'admin_post_pd_mega_menu_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/* ── Admin menu ──────────────────────────────────────────────────────── */

	public static function register_page(): void {
		add_theme_page(
			__( 'Navigation', 'peptide-dictionary' ),
			__( 'Navigation', 'peptide-dictionary' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/* ── Assets ──────────────────────────────────────────────────────────── */

	public static function enqueue( string $hook ): void {
		if ( strpos( $hook, self::PAGE_SLUG ) === false ) {
			return;
		}
		wp_enqueue_style(
			'pd-mega-menu-admin',
			get_template_directory_uri() . '/assets/css/admin/mega-menu-builder.css',
			array(),
			peptide_asset_version( 'assets/css/admin/mega-menu-builder.css' )
		);
		wp_enqueue_script(
			'pd-mega-menu-builder',
			get_template_directory_uri() . '/assets/js/admin/mega-menu-builder.js',
			array(),
			peptide_asset_version( 'assets/js/admin/mega-menu-builder.js' ),
			true
		);

		// Pass WP page list to JS for URL picker.
		$pages = get_pages( array( 'post_status' => 'publish', 'number' => 200 ) );
		$page_list = array();
		foreach ( $pages as $p ) {
			$page_list[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title,
				'url'   => get_permalink( $p->ID ),
				'slug'  => $p->post_name,
			);
		}
		// Add CPT archive URLs.
		$archives = array(
			array( 'title' => 'Protocols Archive', 'url' => get_post_type_archive_link( 'peptide_protocol' ) ?: home_url( '/protocols/' ) ),
			array( 'title' => 'Blends Archive',    'url' => get_post_type_archive_link( 'peptide_blend' )    ?: home_url( '/blends/' ) ),
			array( 'title' => 'Blog / Posts Page', 'url' => get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ) ),
			array( 'title' => 'Calculator Page',   'url' => PD_Theme_Pages::calculator_permalink() ),
			array( 'title' => 'Homepage',          'url' => home_url( '/' ) ),
		);

		wp_add_inline_script(
			'pd-mega-menu-builder',
			'window.pdMenuData = ' . wp_json_encode( array(
				'pages'    => $page_list,
				'archives' => $archives,
				'nonce'    => wp_create_nonce( self::NONCE_KEY ),
				'ajaxUrl'  => admin_url( 'admin-post.php' ),
				'config'   => self::get_config(),
			) ) . ';',
			'before'
		);
	}

	/* ── Save handler ────────────────────────────────────────────────────── */

	public static function handle_save(): void {
		check_admin_referer( self::NONCE_KEY );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$raw = isset( $_POST['pd_menu_json'] ) ? stripslashes( $_POST['pd_menu_json'] ) : '[]';
		$items = json_decode( $raw, true );

		if ( ! is_array( $items ) ) {
			$items = array();
		}

		$clean = array();
		foreach ( $items as $item ) {
			if ( empty( $item['id'] ) || empty( $item['label'] ) ) {
				continue;
			}
			$type = sanitize_key( $item['type'] ?? 'link' );
			$row  = array(
				'id'      => sanitize_key( $item['id'] ),
				'label'   => sanitize_text_field( $item['label'] ),
				'url'     => esc_url_raw( $item['url'] ?? '' ),
				'type'    => $type,
				'enabled' => ! empty( $item['enabled'] ),
			);

			if ( 'mega-peptides' === $type ) {
				$row['col1_label'] = sanitize_text_field( $item['col1_label'] ?? 'Single Peptides' );
				$row['col1_count'] = max( 1, absint( $item['col1_count'] ?? 6 ) );
				$row['col2_label'] = sanitize_text_field( $item['col2_label'] ?? 'Blends & Stacks' );
				$row['col2_count'] = max( 1, absint( $item['col2_count'] ?? 6 ) );
				$row['cta_title']  = sanitize_text_field( $item['cta_title'] ?? 'Need Specific Math?' );
				$row['cta_desc']   = sanitize_text_field( $item['cta_desc'] ?? '' );
				$row['cta_btn']    = sanitize_text_field( $item['cta_btn'] ?? 'Open Calculator →' );
				$row['cta_url']    = esc_url_raw( $item['cta_url'] ?? PD_Theme_Pages::calculator_permalink() );
			}

			if ( 'mega-blog' === $type ) {
				$row['cat_count']   = max( 1, absint( $item['cat_count'] ?? 6 ) );
				$row['posts_count'] = max( 1, absint( $item['posts_count'] ?? 3 ) );
			}

			$clean[] = $row;
		}

		update_option( self::OPTION_KEY, $clean );
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'saved' => 1 ), admin_url( 'themes.php' ) ) );
		exit;
	}

	/* ── Config getter ───────────────────────────────────────────────────── */

	public static function get_config(): array {
		$config = get_option( self::OPTION_KEY, null );
		if ( is_array( $config ) && ! empty( $config ) ) {
			return $config;
		}
		// Default config — mirrors the original hardcoded nav.
		return array(
			array(
				'id' => 'library', 'label' => 'Peptide Library',
				'url' => get_post_type_archive_link( 'peptide_protocol' ) ?: home_url( '/protocols/' ),
				'type' => 'mega-peptides', 'enabled' => true,
				'col1_label' => 'Single Peptides', 'col1_count' => 6,
				'col2_label' => 'Blends & Stacks',  'col2_count' => 6,
				'cta_title' => 'Need Specific Math?',
				'cta_desc'  => 'Calculate custom concentration ratios and volumetric draw in seconds.',
				'cta_btn'   => 'Open Calculator →',
				'cta_url'   => PD_Theme_Pages::calculator_permalink(),
			),
			array(
				'id' => 'blog', 'label' => 'Blog',
				'url' => get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ),
				'type' => 'mega-blog', 'enabled' => true,
				'cat_count' => 6, 'posts_count' => 3,
			),
			array(
				'id' => 'calculator', 'label' => 'Calculator',
				'url' => PD_Theme_Pages::calculator_permalink(),
				'type' => 'link', 'enabled' => true,
			),
			array(
				'id' => 'guides', 'label' => 'Reconstitution Guides',
				'url' => home_url( '/#guides' ),
				'type' => 'link', 'enabled' => true,
			),
			array(
				'id' => 'faq', 'label' => 'FAQ',
				'url' => home_url( '/#faq' ),
				'type' => 'link', 'enabled' => true,
			),
		);
	}

	/* ── Admin page render ───────────────────────────────────────────────── */

	public static function render_page(): void {
		$saved = isset( $_GET['saved'] );
		?>
		<div class="wrap pd-nav-builder-wrap">
			<h1 class="pd-nav-builder-title">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
				<?php esc_html_e( 'Navigation Builder', 'peptide-dictionary' ); ?>
			</h1>
			<p class="pd-nav-builder-desc"><?php esc_html_e( 'Build your header navigation. Drag items to reorder. Each item type configures its own panel automatically — no CSS classes needed.', 'peptide-dictionary' ); ?></p>

			<?php if ( $saved ) : ?>
			<div class="pd-nav-notice notice-success">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
				<?php esc_html_e( 'Navigation saved successfully.', 'peptide-dictionary' ); ?>
			</div>
			<?php endif; ?>

			<form id="pd-nav-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::NONCE_KEY ); ?>
				<input type="hidden" name="action" value="pd_mega_menu_save">
				<input type="hidden" id="pd-menu-json" name="pd_menu_json" value="">

				<!-- Type legend -->
				<div class="pd-type-legend">
					<div class="pd-type-chip" data-type="link">
						<span class="pd-type-icon">🔗</span>
						<span><?php esc_html_e( 'Plain Link', 'peptide-dictionary' ); ?></span>
					</div>
					<div class="pd-type-chip" data-type="mega-peptides">
						<span class="pd-type-icon">🧬</span>
						<span><?php esc_html_e( 'Protocols Mega', 'peptide-dictionary' ); ?></span>
					</div>
					<div class="pd-type-chip" data-type="mega-blog">
						<span class="pd-type-icon">📰</span>
						<span><?php esc_html_e( 'Blog Mega', 'peptide-dictionary' ); ?></span>
					</div>
					<div class="pd-type-chip" data-type="cta-button">
						<span class="pd-type-icon">🟢</span>
						<span><?php esc_html_e( 'CTA Button', 'peptide-dictionary' ); ?></span>
					</div>
				</div>

				<!-- Items list (populated by JS) -->
				<div id="pd-nav-items-list" class="pd-nav-items-list"></div>

				<!-- Add item -->
				<button type="button" id="pd-add-item-btn" class="pd-add-item-btn">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
					<?php esc_html_e( 'Add Nav Item', 'peptide-dictionary' ); ?>
				</button>

				<div class="pd-save-bar">
					<button type="submit" class="pd-save-btn">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
						<?php esc_html_e( 'Save Navigation', 'peptide-dictionary' ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
	}
}
