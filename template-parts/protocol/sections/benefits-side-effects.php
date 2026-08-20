<?php
/**
 * Section: Benefits & Side Effects
 */
$section     = get_query_var( 'peptide_section', array() );
$anchor      = get_query_var( 'peptide_section_anchor', 'benefits' );
$benefits    = ! empty( $section['benefits'] ) && is_array( $section['benefits'] ) ? $section['benefits'] : array();
$side_effects = ! empty( $section['side_effects'] ) && is_array( $section['side_effects'] ) ? $section['side_effects'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section space-y-4' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'activity' ); ?>

	<div class="grid sm:grid-cols-2 gap-4 text-xs">

		<?php if ( ! empty( $benefits ) ) : ?>
			<div class="p-4 bg-brand-50/60 border border-brand-200 rounded-xl space-y-2">
				<h4 class="font-bold text-brand-900 flex items-center gap-1.5">
					<i data-lucide="check-circle-2" class="w-4 h-4 text-brand-600" aria-hidden="true"></i>
					<?php echo esc_html( $section['benefits_header'] ?? __( 'Observed Benefits', 'peptide-dictionary' ) ); ?>
				</h4>
				<ul class="list-disc list-inside space-y-1 text-brand-800">
					<?php foreach ( $benefits as $item ) : ?>
						<li><?php echo wp_kses_post( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $side_effects ) ) : ?>
			<div class="p-4 bg-rose-50 border border-rose-200 rounded-xl space-y-2">
				<h4 class="font-bold text-rose-900 flex items-center gap-1.5">
					<i data-lucide="alert-circle" class="w-4 h-4 text-rose-600" aria-hidden="true"></i>
					<?php echo esc_html( $section['effects_header'] ?? __( 'Common Side Effects', 'peptide-dictionary' ) ); ?>
				</h4>
				<ul class="list-disc list-inside space-y-1 text-rose-800">
					<?php foreach ( $side_effects as $item ) : ?>
						<li><?php echo wp_kses_post( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

	</div>

</section>
