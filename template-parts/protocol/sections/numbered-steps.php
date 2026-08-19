<?php
/**
 * Section: Numbered Steps
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'steps' );
$steps   = ! empty( $section['steps'] ) && is_array( $section['steps'] ) ? $section['steps'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'list-checks' ); ?>

	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p class="text-sm"><?php echo wp_kses_post( $section['description'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $steps ) ) : ?>
		<ol class="space-y-3 list-decimal list-inside text-sm text-slate-700">
			<?php foreach ( $steps as $step ) : ?>
				<li class="pl-2"><?php echo wp_kses_post( $step ); ?></li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>

</section>
