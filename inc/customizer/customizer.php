<?php
/**
 * Peptide Dictionary Theme Customizer
 *
 * @package Peptide_Dictionary
 */

/**
 * Add postMessage support for site title and description for the Theme Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function peptide_dictionary_customize_register( $wp_customize ) {
	$wp_customize->get_setting( 'blogname' )->transport         = 'postMessage';
	$wp_customize->get_setting( 'blogdescription' )->transport  = 'postMessage';
	$wp_customize->get_setting( 'header_textcolor' )->transport = 'postMessage';

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'blogname',
			array(
				'selector'        => '.site-title a',
				'render_callback' => 'peptide_dictionary_customize_partial_blogname',
			)
		);
		$wp_customize->selective_refresh->add_partial(
			'blogdescription',
			array(
				'selector'        => '.site-description',
				'render_callback' => 'peptide_dictionary_customize_partial_blogdescription',
			)
		);
	}
}
add_action( 'customize_register', 'peptide_dictionary_customize_register' );

/**
 * Render the site title for the selective refresh partial.
 *
 * @return void
 */
function peptide_dictionary_customize_partial_blogname() {
	bloginfo( 'name' );
}

/**
 * Render the site tagline for the selective refresh partial.
 *
 * @return void
 */
function peptide_dictionary_customize_partial_blogdescription() {
	bloginfo( 'description' );
}

/**
 * Binds JS handlers to make Theme Customizer preview reload changes asynchronously.
 */
function peptide_dictionary_customize_preview_js() {
	wp_enqueue_script( 'peptide-dictionary-customizer', get_template_directory_uri() . '/assets/js/customizer.js', array( 'customize-preview' ), peptide_asset_version( 'assets/js/customizer.js' ), true );
}
add_action( 'customize_preview_init', 'peptide_dictionary_customize_preview_js' );

