<?php
/**
 * Section: References
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'references' );
$items   = ! empty( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'book-open' ); ?>

	<?php if ( ! empty( $items ) ) : ?>
		<ol class="list-decimal list-inside text-xs text-slate-500 space-y-1.5">
			<?php foreach ( $items as $ref ) : ?>
				<li><?php echo wp_kses_post( $ref ); ?></li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>

</section>
