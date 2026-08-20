<?php
/**
 * Peptide Dictionary settings (under Peptides admin menu).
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

		add_settings_section(
			'peptide_dictionary_general',
			__( 'General', 'peptide-dictionary' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			'editorial_policy_page',
			__( 'Editorial Policy Page', 'peptide-dictionary' ),
			array( __CLASS__, 'render_editorial_policy_field' ),
			self::PAGE_SLUG,
			'peptide_dictionary_general'
		);

		add_settings_field(
			'editorial_policy_section',
			__( 'Editorial Policy Section', 'peptide-dictionary' ),
			array( __CLASS__, 'render_editorial_policy_section_field' ),
			self::PAGE_SLUG,
			'peptide_dictionary_general'
		);
	}

	/**
	 * @param array $input Raw option input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$out = array();
		if ( ! is_array( $input ) ) {
			return $out;
		}
		$out['editorial_policy_page'] = isset( $input['editorial_policy_page'] )
			? absint( $input['editorial_policy_page'] )
			: 0;

		$out['editorial_policy_section'] = isset( $input['editorial_policy_section'] )
			? sanitize_title( wp_unslash( $input['editorial_policy_section'] ) )
			: 'updates-and-corrections';

		return $out;
	}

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
	 * Permalink for the selected Editorial Policy page (with section hash), or empty string.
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

	public static function render_editorial_policy_field() {
		$current = absint( self::get( 'editorial_policy_page', 0 ) );
		wp_dropdown_pages(
			array(
				'name'              => self::OPTION_KEY . '[editorial_policy_page]',
				'id'                => 'peptide_editorial_policy_page',
				'selected'          => $current,
				'show_option_none'  => __( '— Select a page —', 'peptide-dictionary' ),
				'option_none_value' => '0',
			)
		);
		echo '<p class="description">' . esc_html__( 'Linked from “Editorial standards & corrections” in the evidence footer on peptide pages.', 'peptide-dictionary' ) . '</p>';
	}

	public static function render_editorial_policy_section_field() {
		$current = (string) self::get( 'editorial_policy_section', 'updates-and-corrections' );
		printf(
			'<input type="text" class="regular-text" id="peptide_editorial_policy_section" name="%1$s[editorial_policy_section]" value="%2$s" placeholder="updates-and-corrections" />',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $current )
		);
		echo '<p class="description">' . esc_html__( 'Page section ID / hash (without #). Example: updates-and-corrections → …/editorial-policy/#updates-and-corrections', 'peptide-dictionary' ) . '</p>';
	}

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
