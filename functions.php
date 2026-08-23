<?php
/**
 * Peptide Dictionary functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Cache-busting version string for a theme asset.
 *
 * Returns the file's modification time so browsers fetch a fresh copy whenever
 * the file actually changes. Falls back to the theme version if the file is
 * missing. Using a static version here would make edits invisible until a
 * manual hard-refresh.
 *
 * @param string $relative_path Path relative to the theme root,
 *                              e.g. 'assets/js/admin/section-builder.js'.
 * @return string
 */
function peptide_asset_version( $relative_path ) {
	$file = get_template_directory() . '/' . ltrim( $relative_path, '/' );

	if ( file_exists( $file ) ) {
		return (string) filemtime( $file );
	}

	return _S_VERSION;
}


/**
 * Rich content helpers (mobile-safe editor images).
 */
require get_template_directory() . '/inc/frontend/rich-content.php';

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function peptide_dictionary_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on Peptide Dictionary, use a find and replace
		* to change 'peptide-dictionary' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'peptide-dictionary', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'primary-nav'      => esc_html__( 'Primary Navigation', 'peptide-dictionary' ),
			'mobile-nav'       => esc_html__( 'Mobile Navigation', 'peptide-dictionary' ),
			'footer-library'   => esc_html__( 'Footer — Library', 'peptide-dictionary' ),
			'footer-research'  => esc_html__( 'Footer — Research', 'peptide-dictionary' ),
			'footer-company'   => esc_html__( 'Footer — Company', 'peptide-dictionary' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'peptide_dictionary_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'peptide_dictionary_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function peptide_dictionary_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'peptide_dictionary_content_width', 640 );
}
add_action( 'after_setup_theme', 'peptide_dictionary_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function peptide_dictionary_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'peptide-dictionary' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'peptide-dictionary' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'peptide_dictionary_widgets_init' );

/**
 * Enqueue scripts and styles.
 */
function peptide_dictionary_scripts() {
	wp_enqueue_style( 'peptide-dictionary-style', get_stylesheet_uri(), array(), peptide_asset_version( 'style.css' ) );
	wp_style_add_data( 'peptide-dictionary-style', 'rtl', 'replace' );

	wp_enqueue_script( 'peptide-dictionary-navigation', get_template_directory_uri() . '/assets/js/navigation.js', array(), peptide_asset_version( 'assets/js/navigation.js' ), true );

	wp_enqueue_script(
		'peptide-rich-media',
		get_template_directory_uri() . '/assets/js/rich-media.js',
		array(),
		peptide_asset_version( 'assets/js/rich-media.js' ),
		true
	);

	// Register calculator assets — only enqueued when a calculator section is actually rendered.
	wp_register_style(
		'pd-calculator',
		get_template_directory_uri() . '/assets/css/calculator.css',
		array(),
		peptide_asset_version( 'assets/css/calculator.css' )
	);
	wp_register_script(
		'pd-calculator',
		get_template_directory_uri() . '/assets/js/calculator.js',
		array(),
		peptide_asset_version( 'assets/js/calculator.js' ),
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'peptide_dictionary_scripts' );

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/integrations/jetpack.php';
}

// â”€â”€â”€ Peptide Dictionary feature files â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

/**
 * Custom Post Types: peptide, peptide_protocol, peptide_blend, peptide_stack.
 */
require get_template_directory() . '/inc/post-types/class-peptide-cpts.php';

/**
 * Section builder admin meta box + save handler.
 */
require get_template_directory() . '/inc/admin/class-section-builder.php';

/**
 * Peptide admin settings (Editorial Policy page, etc.).
 */
require get_template_directory() . '/inc/admin/class-peptide-settings.php';

/**
 * Classic editor: superscript / subscript toolbars + Quicktags.
 */
require get_template_directory() . '/inc/admin/editor-formats.php';

/**
 * Frontend section renderer (used in single-protocol templates).
 */
require get_template_directory() . '/inc/frontend/class-section-renderer.php';

/**
 * AJAX handler + render helpers for the Protocol Archive page.
 */
require get_template_directory() . '/inc/ajax-protocol-archive.php';

/**
 * Custom authentication: login/register page, admin access control.
 */
require get_template_directory() . '/inc/auth/class-custom-auth.php';

/**
 * Theme pages manager: auto-create required pages on activation,
 * admin Pages list badge, Theme Pages settings section.
 * Must load after class-peptide-settings.php.
 */
require get_template_directory() . '/inc/setup/class-theme-pages.php';

/**
 * Protocol request form AJAX handler + CPT registration.
 */
require get_template_directory() . '/inc/ajax-protocol-request.php';
require get_template_directory() . '/inc/shortcodes/shortcode-calculator.php';
require get_template_directory() . '/inc/frontend/class-primary-nav-walker.php';
require get_template_directory() . '/inc/admin/class-mega-menu-admin.php';
PD_Mega_Menu_Admin::init();

/**
 * Subscribers admin + shared email helpers (pd_send_mail, templates).
 */
require get_template_directory() . '/inc/admin/class-pd-subscribers.php';
PD_Subscribers_Admin::init();

/**
 * Inject secondary-colour link styles into every TinyMCE visual-editor pane
 * (used by the section builder rich-text fields and the Gutenberg classic block).
 */
add_filter( 'mce_css', function ( $css ) {
	$editor_css = get_template_directory_uri() . '/assets/css/admin/tinymce-content.css';
	return $css ? $css . ',' . $editor_css : $editor_css;
} );

