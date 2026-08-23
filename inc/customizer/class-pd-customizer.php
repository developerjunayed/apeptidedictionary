<?php
/**
 * Peptide Dictionary — WP Customizer Registration
 *
 * Registers a "Homepage" panel with one section per homepage section, plus a
 * "Footer Identity" section. Every section has a visibility toggle so the admin
 * can show or hide individual blocks without touching code.
 *
 * Repeatable fields (FAQ items, CTA links) are stored as JSON strings and
 * managed by the PD_Repeat_Control custom control.
 *
 * Default values live in pd_customizer_default() so front-page.php can call
 * them without repeating the defaults inline.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the default value for a customizer setting key.
 */
function pd_customizer_default( string $key ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = array(
			// ── Visibility toggles ─────────────────────────────────────────
			'pd_hero_show'       => true,
			'pd_calc_show'       => true,
			'pd_directory_show'  => true,
			'pd_articles_show'   => true,
			'pd_guides_show'     => true,
			'pd_cta_show'        => true,
			'pd_faq_show'        => true,
			'pd_subscribe_show'  => true,

			// ── Hero ───────────────────────────────────────────────────────
			'pd_hero_heading'   => 'a Peptide Dictionary, Backed by Research',
			'pd_hero_subtext'   => 'Practical peptide dosage charts, reconstitution guides, and research protocols — every guide sourced from peer-reviewed literature.',
			'pd_hero_btn1_text' => 'Browse Protocols',
			'pd_hero_btn1_url'  => '',
			'pd_hero_btn2_text' => 'Latest Articles',
			'pd_hero_btn2_url'  => '#articles',

			// ── Hero Slider ────────────────────────────────────────────────
			'pd_slider_enabled'  => true,
			'pd_slider_sources'  => '["peptide_protocol","peptide_blend","post"]',
			'pd_slider_count'    => 6,
			'pd_slider_duration' => 4000,

			// ── Protocol Directory ─────────────────────────────────────────
			'pd_directory_title'    => 'Peptide Protocol Directory',
			'pd_directory_subtitle' => 'Select any protocol to view full research literature, reconstitution math, and dosage charts.',
			'pd_directory_count'    => 3,

			// ── Latest Articles ────────────────────────────────────────────
			'pd_articles_title' => 'Latest Research Publications',
			'pd_articles_count' => 3,

			// ── Guides ────────────────────────────────────────────────────
			'pd_guides_title'    => 'Essential Reconstitution Guides',
			'pd_guides_subtitle' => 'Master sterile reconstitution, syringe conversions, and peptide storage.',
			'pd_guides_count'    => 3,

			// ── CTA Banner ────────────────────────────────────────────────
			'pd_cta_heading' => 'Ready to Explore More?',
			'pd_cta_subtext' => "Browse all our protocols, start with the beginner's guide, or read the latest research on the blog.",
			'pd_cta_links'   => wp_json_encode( array(
				array( 'label' => 'Protocols',  'url' => '#directory',  'style' => 'primary' ),
				array( 'label' => 'Calculator', 'url' => '#calculator', 'style' => 'outline' ),
				array( 'label' => 'Blog',       'url' => '#articles',   'style' => 'outline' ),
			) ),

			// ── FAQ ────────────────────────────────────────────────────────
			'pd_faq_title' => 'Frequently Asked Questions',
			'pd_faq_items' => wp_json_encode( array(
				array(
					'q' => 'How much Bacteriostatic (BAC) Water should I add to my vial?',
					'a' => 'Adding 2 mL or 3 mL of BAC water is standard because it makes measuring smaller micro-doses on a standard U-100 insulin syringe very straightforward and less prone to user error.',
				),
				array(
					'q' => 'What is the difference between IU (Units) and mcg/mg?',
					'a' => 'Milligrams (mg) and micrograms (mcg) measure weight/mass (1 mg = 1,000 mcg). IU or Units on an insulin syringe represent volume markings (100 units = 1.0 mL).',
				),
				array(
					'q' => 'How long do reconstituted peptides remain stable?',
					'a' => 'When reconstituted with Bacteriostatic Water and stored at 2°C–8°C (refrigerated), most peptide solutions remain stable for 28 to 60 days depending on compound sensitivity.',
				),
			) ),

			// ── Subscribe ─────────────────────────────────────────────────
			'pd_subscribe_heading' => 'Need a Protocol Breakdown Not Listed Here?',
			'pd_subscribe_subtext' => 'Request a custom protocol breakdown or sign up to receive newly published peptide guides directly.',
			'pd_subscribe_btn'     => 'Subscribe',

			// ── Footer Identity ────────────────────────────────────────────
			'pd_footer_brand'     => 'aPeptide<span>Dictionary</span>',
			'pd_footer_tagline'   => 'Empowering researchers with transparent, evidence-backed peptide dosage protocols and accurate reconstitution chemistry.',
			'pd_footer_copyright' => 'aPeptideDictionary Reference Portal. All rights reserved.',

			// ── Footer Disclaimer ──────────────────────────────────────────
			'pd_footer_disclaimer_show' => true,
			'pd_footer_disclaimer_text' => 'All information, dosage schedules, reconstitution calculators, and guides provided on aPeptideDictionary are strictly for educational and laboratory research purposes. Statements made on this platform have not been evaluated by the Food and Drug Administration (FDA). None of these guides are intended to diagnose, treat, cure, or prevent any medical disease or health condition. Always consult a qualified physician or healthcare professional before making health decisions.',
		);
	}
	return $defaults[ $key ] ?? '';
}

/**
 * Shorthand to get a customizer value with built-in default fallback.
 */
function pd_mod( string $key ) {
	$val = get_theme_mod( $key, null );
	if ( null === $val || '' === $val ) {
		return pd_customizer_default( $key );
	}
	return $val;
}

class PD_Customizer {

	public static function init(): void {
		add_action( 'customize_register', array( __CLASS__, 'register' ) );
		add_action( 'customize_preview_init', array( __CLASS__, 'preview_js' ) );
		add_action( 'customize_controls_enqueue_scripts', array( __CLASS__, 'controls_assets' ) );
	}

	/* ── Assets ──────────────────────────────────────────────────────────── */

	public static function controls_assets(): void {
		wp_enqueue_style(
			'pd-customizer-controls',
			get_template_directory_uri() . '/assets/css/admin/customizer/controls.css',
			array(),
			peptide_asset_version( 'assets/css/admin/customizer/controls.css' )
		);
		wp_enqueue_script(
			'pd-customizer-controls',
			get_template_directory_uri() . '/assets/js/admin/customizer/controls.js',
			array( 'customize-controls' ),
			peptide_asset_version( 'assets/js/admin/customizer/controls.js' ),
			true
		);
	}

	public static function preview_js(): void {
		wp_enqueue_script(
			'pd-customizer-preview',
			get_template_directory_uri() . '/assets/js/admin/customizer/preview.js',
			array( 'customize-preview' ),
			peptide_asset_version( 'assets/js/admin/customizer/preview.js' ),
			true
		);
	}

	/* ── Registration ────────────────────────────────────────────────────── */

	public static function register( WP_Customize_Manager $wp_customize ): void {
		require_once get_template_directory() . '/inc/customizer/class-pd-repeat-control.php';

		// ── Homepage Panel ─────────────────────────────────────────────────
		$wp_customize->add_panel( 'pd_homepage', array(
			'title'       => __( 'Homepage Sections', 'peptide-dictionary' ),
			'description' => __( 'Control every section of the homepage — content, visibility, and ordering.', 'peptide-dictionary' ),
			'priority'    => 30,
		) );

		self::section_hero( $wp_customize );
		self::section_calculator( $wp_customize );
		self::section_directory( $wp_customize );
		self::section_articles( $wp_customize );
		self::section_guides( $wp_customize );
		self::section_cta( $wp_customize );
		self::section_faq( $wp_customize );
		self::section_subscribe( $wp_customize );
		self::section_footer( $wp_customize );
	}

	/* ── Helper: add a checkbox toggle ──────────────────────────────────── */

	private static function toggle( WP_Customize_Manager $c, string $id, string $section, string $label, int $priority = 1 ): void {
		$c->add_setting( $id, array(
			'default'           => pd_customizer_default( $id ),
			'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
			'transport'         => 'refresh',
		) );
		$c->add_control( $id, array(
			'type'     => 'checkbox',
			'label'    => $label,
			'section'  => $section,
			'priority' => $priority,
		) );
	}

	/* ── Helper: add a text setting + control ─────────────────────────────── */

	private static function text( WP_Customize_Manager $c, string $id, string $section, string $label, int $priority = 10, string $transport = 'postMessage' ): void {
		$c->add_setting( $id, array(
			'default'           => pd_customizer_default( $id ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => $transport,
		) );
		$c->add_control( $id, array(
			'type'     => 'text',
			'label'    => $label,
			'section'  => $section,
			'priority' => $priority,
		) );
	}

	/* ── Helper: add a textarea ──────────────────────────────────────────── */

	private static function textarea( WP_Customize_Manager $c, string $id, string $section, string $label, int $priority = 10 ): void {
		$c->add_setting( $id, array(
			'default'           => pd_customizer_default( $id ),
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		) );
		$c->add_control( $id, array(
			'type'     => 'textarea',
			'label'    => $label,
			'section'  => $section,
			'priority' => $priority,
		) );
	}

	/* ── Helper: add a number ────────────────────────────────────────────── */

	private static function number( WP_Customize_Manager $c, string $id, string $section, string $label, int $min, int $max, int $priority = 10 ): void {
		$c->add_setting( $id, array(
			'default'           => pd_customizer_default( $id ),
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		) );
		$c->add_control( $id, array(
			'type'        => 'number',
			'label'       => $label,
			'section'     => $section,
			'priority'    => $priority,
			'input_attrs' => array( 'min' => $min, 'max' => $max ),
		) );
	}

	/* ── Helper: add a repeat (JSON list) control ─────────────────────────── */

	private static function repeat( WP_Customize_Manager $c, string $id, string $section, string $label, string $schema, int $priority = 10 ): void {
		$c->add_setting( $id, array(
			'default'           => pd_customizer_default( $id ),
			'sanitize_callback' => array( __CLASS__, 'sanitize_json' ),
			'transport'         => 'refresh',
		) );
		$c->add_control( new PD_Repeat_Control( $c, $id, array(
			'label'    => $label,
			'section'  => $section,
			'priority' => $priority,
			'schema'   => $schema,
		) ) );
	}

	/* ── Sections ─────────────────────────────────────────────────────────── */

	private static function section_hero( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_hero', array(
			'title'    => __( '1 · Hero / Banner', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 10,
		) );

		self::toggle( $c, 'pd_hero_show', 'pd_hero', __( 'Show Hero section', 'peptide-dictionary' ), 1 );

		self::text( $c, 'pd_hero_heading',   'pd_hero', __( 'Heading',    'peptide-dictionary' ), 10 );
		self::textarea( $c, 'pd_hero_subtext', 'pd_hero', __( 'Sub-text', 'peptide-dictionary' ), 20 );
		self::text( $c, 'pd_hero_btn1_text', 'pd_hero', __( 'Button 1 label', 'peptide-dictionary' ), 30 );
		self::text( $c, 'pd_hero_btn1_url',  'pd_hero', __( 'Button 1 URL',   'peptide-dictionary' ), 40 );
		self::text( $c, 'pd_hero_btn2_text', 'pd_hero', __( 'Button 2 label', 'peptide-dictionary' ), 50 );
		self::text( $c, 'pd_hero_btn2_url',  'pd_hero', __( 'Button 2 URL',   'peptide-dictionary' ), 60 );

		// Slider sub-group
		$c->add_setting( 'pd_slider_enabled', array(
			'default'           => pd_customizer_default( 'pd_slider_enabled' ),
			'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
			'transport'         => 'refresh',
		) );
		$c->add_control( 'pd_slider_enabled', array(
			'type'        => 'checkbox',
			'label'       => __( 'Enable content slider (right panel)', 'peptide-dictionary' ),
			'section'     => 'pd_hero',
			'priority'    => 70,
		) );

		// Slider sources — multicheck via select (comma-separated)
		$c->add_setting( 'pd_slider_sources', array(
			'default'           => pd_customizer_default( 'pd_slider_sources' ),
			'sanitize_callback' => array( __CLASS__, 'sanitize_json' ),
			'transport'         => 'refresh',
		) );
		$c->add_control( new PD_Repeat_Control( $c, 'pd_slider_sources', array(
			'label'    => __( 'Slider Sources (select content types)', 'peptide-dictionary' ),
			'section'  => 'pd_hero',
			'priority' => 80,
			'schema'   => 'slider_sources',
		) ) );

		self::number( $c, 'pd_slider_count',    'pd_hero', __( 'Slider — max items to pull',    'peptide-dictionary' ), 1, 20, 90 );
		self::number( $c, 'pd_slider_duration', 'pd_hero', __( 'Slider — duration per slide (ms)', 'peptide-dictionary' ), 1000, 15000, 100 );
	}

	private static function section_calculator( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_calc', array(
			'title'    => __( '2 · Reconstitution Calculator', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 20,
		) );
		self::toggle( $c, 'pd_calc_show', 'pd_calc', __( 'Show Calculator section', 'peptide-dictionary' ), 1 );
	}

	private static function section_directory( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_directory', array(
			'title'    => __( '3 · Protocol Directory', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 30,
		) );
		self::toggle( $c, 'pd_directory_show', 'pd_directory', __( 'Show Protocol Directory section', 'peptide-dictionary' ), 1 );
		self::text( $c, 'pd_directory_title',    'pd_directory', __( 'Section title',    'peptide-dictionary' ), 10 );
		self::text( $c, 'pd_directory_subtitle', 'pd_directory', __( 'Section sub-text', 'peptide-dictionary' ), 20 );
		self::number( $c, 'pd_directory_count', 'pd_directory', __( 'Number of protocols to show (max)', 'peptide-dictionary' ), 1, 12, 30 );
	}

	private static function section_articles( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_articles', array(
			'title'    => __( '4 · Latest Articles', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 40,
		) );
		self::toggle( $c, 'pd_articles_show',  'pd_articles', __( 'Show Latest Articles section', 'peptide-dictionary' ), 1 );
		self::text(   $c, 'pd_articles_title', 'pd_articles', __( 'Section title', 'peptide-dictionary' ), 10 );
		self::number( $c, 'pd_articles_count', 'pd_articles', __( 'Number of articles', 'peptide-dictionary' ), 1, 12, 20 );
	}

	private static function section_guides( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_guides', array(
			'title'    => __( '5 · Reconstitution Guides', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 50,
		) );
		self::toggle( $c, 'pd_guides_show',     'pd_guides', __( 'Show Guides section', 'peptide-dictionary' ), 1 );
		self::text(   $c, 'pd_guides_title',    'pd_guides', __( 'Section title',    'peptide-dictionary' ), 10 );
		self::text(   $c, 'pd_guides_subtitle', 'pd_guides', __( 'Section sub-text', 'peptide-dictionary' ), 20 );
		self::number( $c, 'pd_guides_count',    'pd_guides', __( 'Number of guides', 'peptide-dictionary' ), 1, 9, 30 );
	}

	private static function section_cta( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_cta', array(
			'title'    => __( '6 · CTA Banner (Ready to Explore)', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 60,
		) );
		self::toggle( $c, 'pd_cta_show',    'pd_cta', __( 'Show CTA Banner section', 'peptide-dictionary' ), 1 );
		self::text(   $c, 'pd_cta_heading', 'pd_cta', __( 'Heading', 'peptide-dictionary' ), 10 );
		self::textarea( $c, 'pd_cta_subtext', 'pd_cta', __( 'Sub-text', 'peptide-dictionary' ), 20 );

		// Links CRUD
		self::repeat( $c, 'pd_cta_links', 'pd_cta', __( 'Buttons / Links', 'peptide-dictionary' ), 'cta_links', 30 );
	}

	private static function section_faq( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_faq', array(
			'title'    => __( '7 · FAQ Accordion', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 70,
		) );
		self::toggle( $c, 'pd_faq_show',  'pd_faq', __( 'Show FAQ section', 'peptide-dictionary' ), 1 );
		self::text(   $c, 'pd_faq_title', 'pd_faq', __( 'Section title', 'peptide-dictionary' ), 10 );
		self::repeat( $c, 'pd_faq_items', 'pd_faq', __( 'FAQ Items', 'peptide-dictionary' ), 'faq', 20 );
	}

	private static function section_subscribe( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_subscribe', array(
			'title'    => __( '8 · Subscribe / Protocol Request', 'peptide-dictionary' ),
			'panel'    => 'pd_homepage',
			'priority' => 80,
		) );
		self::toggle(   $c, 'pd_subscribe_show',    'pd_subscribe', __( 'Show Subscribe section', 'peptide-dictionary' ), 1 );
		self::text(     $c, 'pd_subscribe_heading', 'pd_subscribe', __( 'Heading', 'peptide-dictionary' ), 10 );
		self::textarea( $c, 'pd_subscribe_subtext', 'pd_subscribe', __( 'Sub-text', 'peptide-dictionary' ), 20 );
		self::text(     $c, 'pd_subscribe_btn',     'pd_subscribe', __( 'Button label', 'peptide-dictionary' ), 30 );
	}

	private static function section_footer( WP_Customize_Manager $c ): void {
		$c->add_section( 'pd_footer_identity', array(
			'title'    => __( 'Footer Identity', 'peptide-dictionary' ),
			'priority' => 90,
		) );
		self::text(     $c, 'pd_footer_brand',     'pd_footer_identity', __( 'Brand name (HTML allowed)', 'peptide-dictionary' ), 10 );
		self::textarea( $c, 'pd_footer_tagline',   'pd_footer_identity', __( 'Footer tagline', 'peptide-dictionary' ), 20 );
		self::text(     $c, 'pd_footer_copyright', 'pd_footer_identity', __( 'Copyright line text', 'peptide-dictionary' ), 30 );

		// Disclaimer
		self::toggle(   $c, 'pd_footer_disclaimer_show', 'pd_footer_identity', __( 'Show footer disclaimer box', 'peptide-dictionary' ), 40 );
		self::textarea( $c, 'pd_footer_disclaimer_text', 'pd_footer_identity', __( 'Disclaimer text', 'peptide-dictionary' ), 50 );
	}

	/* ── Sanitization callbacks ───────────────────────────────────────────── */

	public static function sanitize_checkbox( $value ): bool {
		return (bool) $value;
	}

	public static function sanitize_json( $value ): string {
		$decoded = json_decode( wp_unslash( $value ), true );
		return is_array( $decoded ) ? wp_json_encode( $decoded ) : '[]';
	}
}
