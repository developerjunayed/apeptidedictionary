<?php
/**
 * Section: Two-Column Info Cards
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'two-col' );
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section space-y-4' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'layout' ); ?>

	<div class="grid sm:grid-cols-2 gap-4 text-xs">

		<?php if ( ! empty( $section['card1_label'] ) || ! empty( $section['card1_body'] ) ) : ?>
			<div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50 space-y-1">
				<?php if ( ! empty( $section['card1_label'] ) ) : ?>
					<span class="font-bold text-slate-900 text-sm block">
						<?php echo esc_html( $section['card1_label'] ); ?>
					</span>
				<?php endif; ?>
				<?php if ( ! empty( $section['card1_body'] ) ) : ?>
					<p class="text-slate-600"><?php echo wp_kses_post( nl2br( $section['card1_body'] ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $section['card2_label'] ) || ! empty( $section['card2_body'] ) ) : ?>
			<div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50 space-y-1">
				<?php if ( ! empty( $section['card2_label'] ) ) : ?>
					<span class="font-bold text-slate-900 text-sm block">
						<?php echo esc_html( $section['card2_label'] ); ?>
					</span>
				<?php endif; ?>
				<?php if ( ! empty( $section['card2_body'] ) ) : ?>
					<p class="text-slate-600"><?php echo wp_kses_post( nl2br( $section['card2_body'] ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

	</div>

</section>
