<?php
/**
 * Section: Key–Value List
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'key-value' );
$pairs   = ! empty( $section['pairs'] ) && is_array( $section['pairs'] ) ? $section['pairs'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'clipboard-list' ); ?>

	<?php if ( ! empty( $pairs ) ) : ?>
		<div class="bg-slate-50 border border-slate-200 rounded-xl divide-y divide-slate-100 text-sm">
			<?php foreach ( $pairs as $pair ) : ?>
				<div class="flex px-4 py-2.5 gap-4">
					<span class="font-semibold text-slate-800 min-w-[120px] flex-shrink-0">
						<?php echo esc_html( $pair['key'] ?? '' ); ?>
					</span>
					<span class="text-slate-600"><?php echo wp_kses_post( $pair['value'] ?? '' ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</section>
