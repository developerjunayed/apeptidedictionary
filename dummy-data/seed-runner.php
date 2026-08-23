<?php
/**
 * Shared full-site dummy seed runner.
 *
 * Used by:
 *   - dummy-data/seed-all.php (browser URL)
 *   - Peptide Settings → “Add dummy data” button
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Run the full first-time seed bundle.
 *
 * @param array $args {
 *     @type bool $force_update Force-update protocols/exemplars.
 *     @type bool $force_pages  Force-refresh managed theme page content.
 *     @type bool $echo         Echo HTML progress (default true).
 * }
 * @return true
 */
function pd_seed_run_all( array $args = array() ) {
	$force_update = ! empty( $args['force_update'] );
	$force_pages  = ! empty( $args['force_pages'] );
	$echo         = ! array_key_exists( 'echo', $args ) || ! empty( $args['echo'] );

	@set_time_limit( 300 );
	@ini_set( 'memory_limit', '256M' );

	if ( ! defined( 'PD_SEED_BUNDLE' ) ) {
		define( 'PD_SEED_BUNDLE', true );
	}

	require_once ABSPATH . 'wp-admin/includes/post.php';
	require_once ABSPATH . 'wp-admin/includes/taxonomy.php';

	$dir = get_template_directory() . '/dummy-data';

	// Expose for included seed scripts.
	$GLOBALS['force_update'] = $force_update;

	$out = function ( $html ) use ( $echo ) {
		if ( $echo ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	};

	// 1) Theme pages
	$out( '<div class="pd-seed-step"><h3>1 · Theme pages</h3><pre>' );
	if ( class_exists( 'PD_Theme_Pages' ) ) {
		PD_Theme_Pages::create_pages( $force_pages );
		$out( 'PD_Theme_Pages::create_pages( ' . ( $force_pages ? 'true' : 'false' ) . " ) — done.\n" );
	} else {
		$out( "PD_Theme_Pages not found — skipped.\n" );
	}
	$out( '</pre></div>' );

	// 2–4) Individual seeders (they echo their own reports)
	$out( '<div class="pd-seed-step"><h3>2 · Protocols / blends / stacks (+ calculator)</h3>' );
	ob_start();
	require $dir . '/seed-protocols.php';
	$out( ob_get_clean() );
	$out( '</div>' );

	$out( '<div class="pd-seed-step"><h3>3 · Writer exemplars</h3>' );
	ob_start();
	require $dir . '/seed-exemplars.php';
	$out( ob_get_clean() );
	$out( '</div>' );

	$out( '<div class="pd-seed-step"><h3>4 · Blog guides &amp; research</h3>' );
	ob_start();
	require $dir . '/seed-guides.php';
	$out( ob_get_clean() );
	$out( '</div>' );

	// 5) Reading settings
	$out( '<div class="pd-seed-step"><h3>5 · Reading settings</h3><pre>' );

	$settings = get_option( 'peptide_dictionary_settings', array() );
	$blog_id  = absint( $settings['blog_page'] ?? 0 );
	$home_id  = absint( $settings['home_page'] ?? 0 );

	if ( ! $home_id ) {
		$front_candidates = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		foreach ( $front_candidates as $page ) {
			if ( 'front-page.php' === get_post_meta( $page->ID, '_wp_page_template', true ) ) {
				$home_id = (int) $page->ID;
				break;
			}
		}
		if ( ! $home_id ) {
			foreach ( $front_candidates as $page ) {
				if ( in_array( $page->post_name, array( 'home', 'homepage', 'front-page' ), true ) ) {
					$home_id = (int) $page->ID;
					break;
				}
			}
		}
	}

	if ( ! $home_id ) {
		$home = get_page_by_path( 'home' );
		if ( ! $home ) {
			$created = wp_insert_post(
				array(
					'post_title'   => 'Home',
					'post_name'    => 'home',
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_content' => '',
				),
				true
			);
			$home_id = ( ! is_wp_error( $created ) && $created ) ? (int) $created : 0;
			if ( $home_id ) {
				$out( "Created Home page (ID {$home_id}).\n" );
			}
		} else {
			$home_id = (int) $home->ID;
		}
	}

	if ( $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
		$out( "show_on_front = page\npage_on_front = {$home_id} (" . get_the_title( $home_id ) . ")\n" );

		// Keep theme setting in sync when possible.
		$settings['home_page'] = $home_id;
		update_option( 'peptide_dictionary_settings', $settings );
	} else {
		$out( "Could not set front page automatically.\n" );
	}

	if ( ! $blog_id ) {
		$blog = get_page_by_path( 'blog' );
		if ( $blog ) {
			$blog_id = (int) $blog->ID;
		}
	}

	if ( $blog_id ) {
		update_option( 'page_for_posts', $blog_id );
		$out( "page_for_posts = {$blog_id} (" . get_the_title( $blog_id ) . ")\n" );
	} else {
		$out( "Blog page not found — set under Settings → Reading if needed.\n" );
	}

	delete_transient( 'pd_blog_page_synced' );
	$out( "Cleared pd_blog_page_synced transient.\n</pre></div>" );

	return true;
}

/**
 * Theme version string used for the dummy-import lock option.
 *
 * @return string
 */
function pd_seed_theme_version() {
	$theme = wp_get_theme( get_template() );
	$ver   = $theme->get( 'Version' );
	return $ver ? (string) $ver : '0';
}

/**
 * Option key: __dummy_imported_current_version-{$version}
 *
 * @param string|null $version Theme version; defaults to current.
 * @return string
 */
function pd_seed_dummy_imported_option_key( $version = null ) {
	if ( null === $version ) {
		$version = pd_seed_theme_version();
	}
	return '__dummy_imported_current_version-' . $version;
}

/**
 * Whether dummy data was already imported for the current theme version.
 *
 * @return bool
 */
function pd_seed_dummy_already_imported() {
	return (bool) get_option( pd_seed_dummy_imported_option_key(), false );
}

/**
 * Mark dummy data as imported for the current theme version.
 */
function pd_seed_mark_dummy_imported() {
	update_option( pd_seed_dummy_imported_option_key(), 1, false );
}
