<?php
/**
 * Section: Warning Box
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'warning' );
$items   = ! empty( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'alert-triangle' ); ?>

	<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-900 space-y-2">
		<?php if ( ! empty( $section['header'] ) ) : ?>
			<p class="font-bold"><?php echo esc_html( $section['header'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $items ) ) : ?>
			<ul class="list-disc list-inside space-y-1 text-amber-800">
				<?php foreach ( $items as $item ) : ?>
					<li><?php echo wp_kses_post( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

</section>
