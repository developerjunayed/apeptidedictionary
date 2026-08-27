<?php
/**
 * Register all Custom Post Types and Taxonomies for the Peptide Dictionary theme.
 *
 * Post-type relationships:
 *   peptide            – Base peptide entity (BPC-157, Retatrutide, …)
 *   peptide_protocol   – Single-peptide dosage protocol; linked to one peptide + vial size
 *   peptide_blend      – Blend protocol; two or more peptides in one pre-mixed vial
 *   peptide_stack      – Stack protocol; researcher combines multiple single peptides themselves
 *
 * All four post types share the `peptide_category` taxonomy.
 * Protocols (protocol / blend / stack) share the flexible section builder meta box.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Peptide_CPTs {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ), 5 );
		add_action( 'init', array( __CLASS__, 'register_peptide' ), 10 );
		add_action( 'init', array( __CLASS__, 'register_protocol' ), 10 );
		add_action( 'init', array( __CLASS__, 'register_blend' ), 10 );
		add_action( 'init', array( __CLASS__, 'register_stack' ), 10 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'updated_messages' ) );
		add_action( 'admin_head', array( __CLASS__, 'admin_menu_icon_styles' ) );
	}

	/**
	 * Colorful peptide-chain SVG for the admin menu.
	 *
	 * @return string
	 */
	public static function menu_icon_url() {
		$path = get_template_directory() . '/assets/images/admin/peptide-menu-icon.svg';
		$ver  = file_exists( $path ) ? (string) filemtime( $path ) : '1';
		return add_query_arg( 'v', $ver, get_template_directory_uri() . '/assets/images/admin/peptide-menu-icon.svg' );
	}

	/**
	 * Keep the custom SVG fully opaque (WP dims .wp-menu-image img by default).
	 */
	public static function admin_menu_icon_styles() {
		echo '<style id="peptide-admin-menu-icon">
			#adminmenu #menu-posts-peptide .wp-menu-image img {
				width: 20px;
				height: 20px;
				padding: 7px 0 0;
				opacity: 1 !important;
			}
			#adminmenu #menu-posts-peptide:hover .wp-menu-image img,
			#adminmenu #menu-posts-peptide.wp-has-current-submenu .wp-menu-image img,
			#adminmenu #menu-posts-peptide.current .wp-menu-image img {
				opacity: 1 !important;
			}
		</style>';
	}

	// ─── Taxonomy ────────────────────────────────────────────────────────────────

	public static function register_taxonomy() {
		$labels = array(
			'name'              => _x( 'Peptide Categories', 'taxonomy general name', 'peptide-dictionary' ),
			'singular_name'     => _x( 'Peptide Category', 'taxonomy singular name', 'peptide-dictionary' ),
			'search_items'      => __( 'Search Categories', 'peptide-dictionary' ),
			'all_items'         => __( 'All Categories', 'peptide-dictionary' ),
			'parent_item'       => __( 'Parent Category', 'peptide-dictionary' ),
			'parent_item_colon' => __( 'Parent Category:', 'peptide-dictionary' ),
			'edit_item'         => __( 'Edit Category', 'peptide-dictionary' ),
			'update_item'       => __( 'Update Category', 'peptide-dictionary' ),
			'add_new_item'      => __( 'Add New Category', 'peptide-dictionary' ),
			'new_item_name'     => __( 'New Category Name', 'peptide-dictionary' ),
			'menu_name'         => __( 'Categories', 'peptide-dictionary' ),
		);

		register_taxonomy(
			'peptide_category',
			array( 'peptide', 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
			array(
				'hierarchical'      => true,
				'labels'            => $labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'peptide-category' ),
				'show_in_rest'      => true,
			)
		);
	}

	// ─── Peptide (base entity) ────────────────────────────────────────────────────

	public static function register_peptide() {
		$labels = array(
			'name'                  => _x( 'Peptides', 'Post Type General Name', 'peptide-dictionary' ),
			'singular_name'         => _x( 'Peptide', 'Post Type Singular Name', 'peptide-dictionary' ),
			'menu_name'             => __( 'Peptides', 'peptide-dictionary' ),
			'name_admin_bar'        => __( 'Peptide', 'peptide-dictionary' ),
			'archives'              => __( 'Peptide Library', 'peptide-dictionary' ),
			'attributes'            => __( 'Peptide Attributes', 'peptide-dictionary' ),
			'parent_item_colon'     => __( 'Parent Peptide:', 'peptide-dictionary' ),
			'all_items'             => __( 'All Peptides', 'peptide-dictionary' ),
			'add_new_item'          => __( 'Add New Peptide', 'peptide-dictionary' ),
			'add_new'               => __( 'Add New', 'peptide-dictionary' ),
			'new_item'              => __( 'New Peptide', 'peptide-dictionary' ),
			'edit_item'             => __( 'Edit Peptide', 'peptide-dictionary' ),
			'update_item'           => __( 'Update Peptide', 'peptide-dictionary' ),
			'view_item'             => __( 'View Peptide', 'peptide-dictionary' ),
			'view_items'            => __( 'View Peptides', 'peptide-dictionary' ),
			'search_items'          => __( 'Search Peptides', 'peptide-dictionary' ),
			'not_found'             => __( 'No peptides found.', 'peptide-dictionary' ),
			'not_found_in_trash'    => __( 'No peptides in trash.', 'peptide-dictionary' ),
			'featured_image'        => __( 'Vial / Product Image', 'peptide-dictionary' ),
			'set_featured_image'    => __( 'Set vial image', 'peptide-dictionary' ),
			'remove_featured_image' => __( 'Remove vial image', 'peptide-dictionary' ),
			'use_featured_image'    => __( 'Use as vial image', 'peptide-dictionary' ),
			'insert_into_item'      => __( 'Insert into peptide', 'peptide-dictionary' ),
			'uploaded_to_this_item' => __( 'Uploaded to this peptide', 'peptide-dictionary' ),
			'items_list'            => __( 'Peptides list', 'peptide-dictionary' ),
			'items_list_navigation' => __( 'Peptides list navigation', 'peptide-dictionary' ),
			'filter_items_list'     => __( 'Filter peptides list', 'peptide-dictionary' ),
		);

		register_post_type(
			'peptide',
			array(
				'label'               => __( 'Peptide', 'peptide-dictionary' ),
				'description'         => __( 'Base peptide entities (BPC-157, Retatrutide, etc.)', 'peptide-dictionary' ),
				'labels'              => $labels,
				// No 'editor' — content is managed via the section builder meta box.
				'supports'            => array( 'title', 'thumbnail', 'excerpt', 'revisions' ),
				'taxonomies'          => array( 'peptide_category' ),
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'menu_position'       => 20,
				'menu_icon'           => self::menu_icon_url(),
				'show_in_admin_bar'   => true,
				'show_in_nav_menus'   => true,
				'can_export'          => true,
				'has_archive'         => 'peptide-library',
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'rewrite'             => array( 'slug' => 'peptide', 'with_front' => false ),
				'capability_type'     => 'post',
				'show_in_rest'        => true,
			)
		);
	}

	// ─── Single-Peptide Protocol ──────────────────────────────────────────────────

	public static function register_protocol() {
		$labels = array(
			'name'                  => _x( 'Protocols', 'Post Type General Name', 'peptide-dictionary' ),
			'singular_name'         => _x( 'Protocol', 'Post Type Singular Name', 'peptide-dictionary' ),
			'menu_name'             => __( 'Single Protocols', 'peptide-dictionary' ),
			'all_items'             => __( 'All Protocols', 'peptide-dictionary' ),
			'add_new_item'          => __( 'Add New Protocol', 'peptide-dictionary' ),
			'add_new'               => __( 'Add New', 'peptide-dictionary' ),
			'new_item'              => __( 'New Protocol', 'peptide-dictionary' ),
			'edit_item'             => __( 'Edit Protocol', 'peptide-dictionary' ),
			'update_item'           => __( 'Update Protocol', 'peptide-dictionary' ),
			'view_item'             => __( 'View Protocol', 'peptide-dictionary' ),
			'search_items'          => __( 'Search Protocols', 'peptide-dictionary' ),
			'not_found'             => __( 'No protocols found.', 'peptide-dictionary' ),
			'not_found_in_trash'    => __( 'No protocols in trash.', 'peptide-dictionary' ),
		);

		register_post_type(
			'peptide_protocol',
			array(
				'label'               => __( 'Protocol', 'peptide-dictionary' ),
				'description'         => __( 'Single-peptide dosage protocols (one peptide, one vial size)', 'peptide-dictionary' ),
				'labels'              => $labels,
				'supports'            => array( 'title', 'thumbnail', 'excerpt', 'revisions', 'page-attributes' ),
				'taxonomies'          => array( 'peptide_category' ),
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=peptide',
				'show_in_admin_bar'   => true,
				'show_in_nav_menus'   => true,
				'can_export'          => true,
				'has_archive'         => 'peptide-protocols',
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'rewrite'             => array( 'slug' => 'peptide-protocol', 'with_front' => false ),
				'capability_type'     => 'post',
				'show_in_rest'        => true,
			)
		);
	}

	// ─── Blend Protocol ──────────────────────────────────────────────────────────

	public static function register_blend() {
		$labels = array(
			'name'                  => _x( 'Blends', 'Post Type General Name', 'peptide-dictionary' ),
			'singular_name'         => _x( 'Blend', 'Post Type Singular Name', 'peptide-dictionary' ),
			'menu_name'             => __( 'Blend Protocols', 'peptide-dictionary' ),
			'all_items'             => __( 'All Blends', 'peptide-dictionary' ),
			'add_new_item'          => __( 'Add New Blend', 'peptide-dictionary' ),
			'add_new'               => __( 'Add New', 'peptide-dictionary' ),
			'new_item'              => __( 'New Blend', 'peptide-dictionary' ),
			'edit_item'             => __( 'Edit Blend', 'peptide-dictionary' ),
			'update_item'           => __( 'Update Blend', 'peptide-dictionary' ),
			'view_item'             => __( 'View Blend', 'peptide-dictionary' ),
			'search_items'          => __( 'Search Blends', 'peptide-dictionary' ),
			'not_found'             => __( 'No blends found.', 'peptide-dictionary' ),
			'not_found_in_trash'    => __( 'No blends in trash.', 'peptide-dictionary' ),
		);

		register_post_type(
			'peptide_blend',
			array(
				'label'               => __( 'Blend', 'peptide-dictionary' ),
				'description'         => __( 'Blend protocols — multiple peptides pre-mixed in one vial', 'peptide-dictionary' ),
				'labels'              => $labels,
				'supports'            => array( 'title', 'thumbnail', 'excerpt', 'revisions' ),
				'taxonomies'          => array( 'peptide_category' ),
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=peptide',
				'show_in_admin_bar'   => true,
				'show_in_nav_menus'   => true,
				'can_export'          => true,
				'has_archive'         => 'peptide-blends',
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'rewrite'             => array( 'slug' => 'peptide-blend', 'with_front' => false ),
				'capability_type'     => 'post',
				'show_in_rest'        => true,
			)
		);
	}

	// ─── Stack Protocol ───────────────────────────────────────────────────────────

	public static function register_stack() {
		$labels = array(
			'name'                  => _x( 'Stacks', 'Post Type General Name', 'peptide-dictionary' ),
			'singular_name'         => _x( 'Stack', 'Post Type Singular Name', 'peptide-dictionary' ),
			'menu_name'             => __( 'Stack Protocols', 'peptide-dictionary' ),
			'all_items'             => __( 'All Stacks', 'peptide-dictionary' ),
			'add_new_item'          => __( 'Add New Stack', 'peptide-dictionary' ),
			'add_new'               => __( 'Add New', 'peptide-dictionary' ),
			'new_item'              => __( 'New Stack', 'peptide-dictionary' ),
			'edit_item'             => __( 'Edit Stack', 'peptide-dictionary' ),
			'update_item'           => __( 'Update Stack', 'peptide-dictionary' ),
			'view_item'             => __( 'View Stack', 'peptide-dictionary' ),
			'search_items'          => __( 'Search Stacks', 'peptide-dictionary' ),
			'not_found'             => __( 'No stacks found.', 'peptide-dictionary' ),
			'not_found_in_trash'    => __( 'No stacks in trash.', 'peptide-dictionary' ),
		);

		register_post_type(
			'peptide_stack',
			array(
				'label'               => __( 'Stack', 'peptide-dictionary' ),
				'description'         => __( 'Stack protocols — researcher combines multiple single-peptide vials', 'peptide-dictionary' ),
				'labels'              => $labels,
				'supports'            => array( 'title', 'thumbnail', 'excerpt', 'revisions' ),
				'taxonomies'          => array( 'peptide_category' ),
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=peptide',
				'show_in_admin_bar'   => true,
				'show_in_nav_menus'   => true,
				'can_export'          => true,
				'has_archive'         => 'peptide-stacks',
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'rewrite'             => array( 'slug' => 'peptide-stack', 'with_front' => false ),
				'capability_type'     => 'post',
				'show_in_rest'        => true,
			)
		);
	}

	// ─── Admin messages ──────────────────────────────────────────────────────────

	public static function updated_messages( $messages ) {
		$post      = get_post();
		$post_type = get_post_type( $post );

		$map = array(
			'peptide'          => array( 'Peptide', 'peptide-library' ),
			'peptide_protocol' => array( 'Protocol', 'peptide-protocols' ),
			'peptide_blend'    => array( 'Blend', 'peptide-blends' ),
			'peptide_stack'    => array( 'Stack', 'peptide-stacks' ),
		);

		if ( ! isset( $map[ $post_type ] ) ) {
			return $messages;
		}

		list( $label, $archive ) = $map[ $post_type ];

		$messages[ $post_type ] = array(
			0  => '',
			1  => sprintf( __( '%s updated. <a href="%s">View %s</a>', 'peptide-dictionary' ), $label, esc_url( get_permalink( $post ) ), $label ),
			2  => __( 'Custom field updated.', 'peptide-dictionary' ),
			3  => __( 'Custom field deleted.', 'peptide-dictionary' ),
			4  => sprintf( __( '%s updated.', 'peptide-dictionary' ), $label ),
			5  => isset( $_GET['revision'] ) ? sprintf( __( '%s restored to revision from %s.', 'peptide-dictionary' ), $label, wp_post_revision_title( (int) $_GET['revision'], false ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification
			6  => sprintf( __( '%s published. <a href="%s">View %s</a>', 'peptide-dictionary' ), $label, esc_url( get_permalink( $post ) ), $label ),
			7  => sprintf( __( '%s saved.', 'peptide-dictionary' ), $label ),
			8  => sprintf( __( '%s submitted. <a target="_blank" href="%s">Preview %s</a>', 'peptide-dictionary' ), $label, esc_url( add_query_arg( 'preview', 'true', get_permalink( $post ) ) ), $label ),
			9  => sprintf( __( '%s scheduled for: <strong>%s</strong>. <a target="_blank" href="%s">Preview %s</a>', 'peptide-dictionary' ), $label, date_i18n( __( 'M j, Y @ G:i', 'peptide-dictionary' ), strtotime( $post->post_date ) ), esc_url( get_permalink( $post ) ), $label ),
			10 => sprintf( __( '%s draft updated. <a target="_blank" href="%s">Preview %s</a>', 'peptide-dictionary' ), $label, esc_url( add_query_arg( 'preview', 'true', get_permalink( $post ) ) ), $label ),
		);

		return $messages;
	}
}

Peptide_CPTs::init();
