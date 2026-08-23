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
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Peptide Settings', 'peptide-dictionary' ); ?></h1>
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
