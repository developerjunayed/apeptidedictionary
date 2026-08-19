<?php
/**
 * Section: Supplies Grid
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'supplies' );
$items   = ! empty( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'package' ); ?>

	<?php if ( ! empty( $items ) ) : ?>
		<div class="grid sm:grid-cols-2 gap-4 text-xs font-semibold">
			<?php foreach ( $items as $item ) : ?>
				<div class="flex items-center space-x-3 p-3 bg-slate-50 rounded-xl border border-slate-200">
					<span class="w-2.5 h-2.5 rounded-full bg-brand-500 flex-shrink-0"></span>
					<span><?php echo wp_kses_post( $item ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</section>
