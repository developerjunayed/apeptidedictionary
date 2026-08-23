/* Customizer Preview JS — postMessage live updates for simple text fields */
( function ( $ ) {
	'use strict';
	var bind = wp.customize;

	var textMap = {
		pd_hero_heading:         '#pd-hero-heading',
		pd_hero_subtext:         '#pd-hero-subtext',
		pd_hero_btn1_text:       '#pd-hero-btn1-text',
		pd_hero_btn2_text:       '#pd-hero-btn2-text',
		pd_directory_title:      '#pd-directory-title',
		pd_directory_subtitle:   '#pd-directory-subtitle',
		pd_articles_title:       '#pd-articles-title',
		pd_guides_title:         '#pd-guides-title',
		pd_guides_subtitle:      '#pd-guides-subtitle',
		pd_cta_heading:          '#pd-cta-heading',
		pd_cta_subtext:          '#pd-cta-subtext',
		pd_subscribe_heading:    '#pd-subscribe-heading',
		pd_subscribe_subtext:    '#pd-subscribe-subtext',
		pd_subscribe_btn:        '#pd-subscribe-btn',
		pd_footer_tagline:       '.pd-footer-tagline',
		pd_footer_copyright:     '.pd-footer-copyright',
	};

	$.each( textMap, function ( setting, selector ) {
		bind( setting, function ( value ) {
			value.bind( function ( to ) {
				$( selector ).text( to );
			} );
		} );
	} );

} )( jQuery );
