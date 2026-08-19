<?php
/**
 * Section: Dosage Table
 * Title, description, data table, optional footnote.
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'dosage-table' );

$rows    = ! empty( $section['table'] ) && is_array( $section['table'] ) ? $section['table'] : array();
$headers = ! empty( $section['table_headers'] ) && is_array( $section['table_headers'] ) ? $section['table_headers'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'grid' ); ?>

	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p class="text-sm"><?php echo wp_kses_post( $section['description'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $headers ) || ! empty( $rows ) ) : ?>
		<?php Peptide_Section_Renderer::data_table( $headers, $rows ); ?>
	<?php endif; ?>

	<?php if ( ! empty( $section['footnote'] ) ) : ?>
		<p class="text-xs text-slate-500 italic"><?php echo esc_html( $section['footnote'] ); ?></p>
	<?php endif; ?>

</section>
