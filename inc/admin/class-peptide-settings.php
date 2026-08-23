<?php
/**
 * Peptide Dictionary settings (under Peptides admin menu).
 *
 * Handles General and Protocol Archive settings.
 * Theme Pages settings are registered by PD_Theme_Pages (inc/setup/class-theme-pages.php).
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Peptide_Settings {

	const OPTION_KEY = 'peptide_dictionary_settings';
	const PAGE_SLUG  = 'peptide-dictionary-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_pd_import_dummy_data', array( __CLASS__, 'handle_import_dummy_data' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_dummy_import_notice' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			'edit.php?post_type=peptide',
			__( 'Peptide Settings', 'peptide-dictionary' ),
			__( 'Settings', 'peptide-dictionary' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'peptide_dictionary_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);

		// ── General section ────────────────────────────────────────────────
		add_settings_section(
			'peptide_dictionary_general',
			__( 'General', 'peptide-dictionary' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			'editorial_policy_section',
			__( 'Editorial Policy Section Hash', 'peptide-dictionary' ),
			array( __CLASS__, 'render_editorial_policy_section_field' ),
			self::PAGE_SLUG,
			'peptide_dictionary_general'
		);

		// ── Protocol Archive section ───────────────────────────────────────
		add_settings_section(
			'peptide_dictionary_archive',
			__( 'Protocol Archive', 'peptide-dictionary' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			'protocols_per_page',
			__( 'Protocols Per Page', 'peptide-dictionary' ),
			array( __CLASS__, 'render_protocols_per_page_field' ),
			self::PAGE_SLUG,
			'peptide_dictionary_archive'
		);

		// NOTE: "Theme Pages" section is registered by PD_Theme_Pages::register_settings_fields()
		//       (hooked on admin_init priority 20, after this runs at default priority 10).
	}

	/* ── Sanitization ────────────────────────────────────────────────────── */

	/**
	 * @param array $input Raw option input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$out = array();
		if ( ! is_array( $input ) ) {
			return $out;
		}

		// Theme page IDs — managed via PD_Theme_Pages dropdowns.
		foreach ( array( 'home_page', 'editorial_policy_page', 'auth_page', 'request_protocol_page', 'terms_page', 'research_policy_page', 'calculator_page', 'blog_page' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : 0;
		}

		// Sync home_page → WordPress page_on_front.
		$home_page_id = $out['home_page'];
		if ( $home_page_id > 0 && (int) get_option( 'page_on_front' ) !== $home_page_id ) {
			update_option( 'page_on_front', $home_page_id );
		}

		// Sync blog_page → WordPress page_for_posts so /blog/ resolves correctly.
		$blog_page_id = $out['blog_page'];
		if ( $blog_page_id > 0 && (int) get_option( 'page_for_posts' ) !== $blog_page_id ) {
			update_option( 'page_for_posts', $blog_page_id );
			flush_rewrite_rules( false );
		}

		// Set show_on_front = 'page' once both a front page and a posts page are set.
		if ( $home_page_id > 0 && $blog_page_id > 0
			&& 'publish' === get_post_status( $home_page_id )
			&& 'publish' === get_post_status( $blog_page_id )
		) {
			update_option( 'show_on_front', 'page' );
		}

		// Clear the blog-sync transient so the next request re-validates.
		delete_transient( 'pd_blog_page_synced' );

		$out['editorial_policy_section'] = isset( $input['editorial_policy_section'] )
			? sanitize_title( wp_unslash( $input['editorial_policy_section'] ) )
			: 'updates-and-corrections';

		$out['protocols_per_page'] = isset( $input['protocols_per_page'] )
			? max( 1, absint( $input['protocols_per_page'] ) )
			: 12;

		return $out;
	}

	/* ── Getters ─────────────────────────────────────────────────────────── */

	/**
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$opts = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $opts ) ) {
			return $default;
		}
		return array_key_exists( $key, $opts ) ? $opts[ $key ] : $default;
	}

	/**
	 * Permalink for the Editorial Policy page (with section hash), or empty string.
	 *
	 * @return string
	 */
	public static function get_editorial_policy_url() {
		$page_id = absint( self::get( 'editorial_policy_page', 0 ) );
		if ( ! $page_id ) {
			return '';
		}
		$url = get_permalink( $page_id );
		if ( ! $url ) {
			return '';
		}
		$section = sanitize_title( (string) self::get( 'editorial_policy_section', 'updates-and-corrections' ) );
		if ( $section ) {
			$url .= '#' . $section;
		}
		return $url;
	}

	/* ── Dummy data import ───────────────────────────────────────────────── */

	/**
	 * Admin-post handler: run full seed bundle once per theme version.
	 */
	public static function handle_import_dummy_data() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorised.', 'peptide-dictionary' ) );
		}
		check_admin_referer( 'pd_import_dummy_data' );

		require_once get_template_directory() . '/dummy-data/seed-runner.php';

		// Already imported for this version — just redirect.
		if ( pd_seed_dummy_already_imported() ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'              => self::PAGE_SLUG,
						'pd_dummy_imported' => 'already',
					),
					admin_url( 'edit.php?post_type=peptide' )
				)
			);
			exit;
		}

		// Suppress HTML noise in admin redirect flow.
		ob_start();
		pd_seed_run_all(
			array(
				'force_update' => false,
				'force_pages'  => false,
				'echo'         => true,
			)
		);
		ob_end_clean();

		pd_seed_mark_dummy_imported();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'              => self::PAGE_SLUG,
					'pd_dummy_imported' => '1',
				),
				admin_url( 'edit.php?post_type=peptide' )
			)
		);
		exit;
	}

	/**
	 * Success notice after dummy import.
	 */
	public static function maybe_dummy_import_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['pd_dummy_imported'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$flag = sanitize_text_field( wp_unslash( $_GET['pd_dummy_imported'] ) );
		if ( '1' === $flag ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			esc_html_e( 'Dummy data imported successfully (protocols, exemplars, guides, calculator, and reading settings).', 'peptide-dictionary' );
			echo '</p></div>';
		} elseif ( 'already' === $flag ) {
			echo '<div class="notice notice-info is-dismissible"><p>';
			esc_html_e( 'Dummy data was already imported for this theme version.', 'peptide-dictionary' );
			echo '</p></div>';
		}
	}

	/* ── Field renderers ─────────────────────────────────────────────────── */

	public static function render_editorial_policy_section_field() {
		$current = (string) self::get( 'editorial_policy_section', 'updates-and-corrections' );
		printf(
			'<input type="text" class="regular-text" id="peptide_editorial_policy_section" name="%1$s[editorial_policy_section]" value="%2$s" placeholder="updates-and-corrections" />',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $current )
		);
		echo '<p class="description">' . esc_html__( 'Section anchor (without #). Example: updates-and-corrections → /editorial-policy/#updates-and-corrections', 'peptide-dictionary' ) . '</p>';
	}

	public static function render_protocols_per_page_field() {
		$current = absint( self::get( 'protocols_per_page', 12 ) );
		printf(
			'<input type="number" class="small-text" id="peptide_protocols_per_page" name="%1$s[protocols_per_page]" value="%2$d" min="1" max="100" step="1" />',
			esc_attr( self::OPTION_KEY ),
			$current
		);
		echo '<p class="description">' . esc_html__( 'Number of protocols shown per page on the Protocol Archive (default: 12).', 'peptide-dictionary' ) . '</p>';
	}

	/* ── Settings page renderer ──────────────────────────────────────────── */

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require_once get_template_directory() . '/dummy-data/seed-runner.php';

		$guide_url      = admin_url( 'edit.php?post_type=peptide&page=pd-shortcode-guide' );
		$dummy_imported = pd_seed_dummy_already_imported();
		$dummy_version  = pd_seed_theme_version();
		$dummy_opt_key  = pd_seed_dummy_imported_option_key();
		$import_url     = wp_nonce_url(
			admin_url( 'admin-post.php?action=pd_import_dummy_data' ),
			'pd_import_dummy_data'
		);
		?>
		<div class="wrap">
			<h1 style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
				<?php esc_html_e( 'Peptide Settings', 'peptide-dictionary' ); ?>
				<a href="<?php echo esc_url( $guide_url ); ?>"
				   style="font-size:13px;font-weight:600;padding:6px 14px;background:#1a7a4e;color:#fff;border-radius:6px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
					<?php esc_html_e( 'Shortcode Reference', 'peptide-dictionary' ); ?>
				</a>
			</h1>

			<?php if ( ! $dummy_imported ) : ?>
			<div class="notice notice-info" style="padding:14px 16px;border-left-color:#1a7a4e;display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
				<div>
					<p style="margin:0 0 6px;font-size:14px;">
						<strong><?php esc_html_e( 'First-time setup', 'peptide-dictionary' ); ?></strong>
					</p>
					<p style="margin:0;color:#475569;max-width:640px;">
						<?php esc_html_e( 'Import sample protocols, writer exemplars, blog guides/articles, calculator page content, and reading settings. This button hides after a successful import for the current theme version.', 'peptide-dictionary' ); ?>
					</p>
				</div>
				<p style="margin:0;">
					<a href="<?php echo esc_url( $import_url ); ?>"
					   class="button button-primary"
					   style="background:#1a7a4e;border-color:#15613c;padding:6px 16px;height:auto;font-weight:600;"
					   onclick="return confirm('<?php echo esc_js( __( 'Import all dummy data now? This may take a minute.', 'peptide-dictionary' ) ); ?>');">
						<?php esc_html_e( 'Add dummy data', 'peptide-dictionary' ); ?>
					</a>
				</p>
			</div>
			<?php else : ?>
			<div class="notice notice-success" style="padding:12px 16px;">
				<p style="margin:0;color:#166534;">
					<?php
					printf(
						/* translators: %s: theme version */
						esc_html__( 'Dummy data already imported for theme v%s.', 'peptide-dictionary' ),
						esc_html( $dummy_version )
					);
					?>
					<code style="font-size:11px;margin-left:6px;"><?php echo esc_html( $dummy_opt_key ); ?></code>
				</p>
			</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'peptide_dictionary_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}

Peptide_Settings::init();

/**
 * Render the evidence / editorial footer used on peptide singles.
 */
function peptide_render_evidence_footer() {
	get_template_part( 'template-parts/peptide/evidence-footer' );
}
