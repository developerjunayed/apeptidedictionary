<?php
/**
 * Section: Titration Phases
 * Title, description, phase cards grid.
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'titration' );
$phases  = ! empty( $section['phases'] ) && is_array( $section['phases'] ) ? $section['phases'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section space-y-4' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'trending-up' ); ?>

	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p class="text-sm"><?php echo wp_kses_post( $section['description'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $phases ) ) : ?>
		<div class="grid sm:grid-cols-3 gap-4 text-xs font-medium">
			<?php foreach ( $phases as $phase ) : ?>
				<div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50 space-y-1">
					<span class="font-bold text-slate-900 text-sm block">
						<?php echo esc_html( $phase['label'] ?? '' ); ?>
					</span>
					<p class="text-brand-600 font-bold font-mono">
						<?php echo esc_html( $phase['dose'] ?? '' ); ?>
					</p>
					<p class="text-slate-500">
						<?php echo esc_html( $phase['draw'] ?? '' ); ?>
					</p>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</section>
