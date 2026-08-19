<?php
/**
 * Section: Disclaimer Note
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'disclaimer' );
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'info' ); ?>

	<?php if ( ! empty( $section['content'] ) ) : ?>
		<div class="p-4 bg-slate-100 rounded-xl text-xs text-slate-600 border border-slate-200">
			<?php echo wp_kses_post( nl2br( $section['content'] ) ); ?>
		</div>
	<?php endif; ?>

</section>
