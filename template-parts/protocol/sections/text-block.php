<?php
/**
 * Section: Text Block
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'text-block' );
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'file-text' ); ?>

	<?php if ( ! empty( $section['content'] ) ) : ?>
		<div class="text-sm leading-relaxed text-slate-700 space-y-3">
			<?php echo wp_kses_post( nl2br( $section['content'] ) ); ?>
		</div>
	<?php endif; ?>

</section>
