<?php
/**
 * Section: Reconstitution Box
 * Title, subtitle, description, dosage table, frequency note, reconstitution steps, info note.
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'reconstitution' );

$rows    = ! empty( $section['table'] ) && is_array( $section['table'] ) ? $section['table'] : array();
$headers = ! empty( $section['table_headers'] ) && is_array( $section['table_headers'] ) ? $section['table_headers'] : array();
$steps   = ! empty( $section['reconstitution_steps'] ) && is_array( $section['reconstitution_steps'] ) ? $section['reconstitution_steps'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section space-y-4 scroll-mt-24">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'flask-conical' ); ?>

	<?php if ( ! empty( $section['subtitle'] ) ) : ?>
		<p class="text-sm font-semibold text-slate-600"><?php echo esc_html( $section['subtitle'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p class="text-sm"><?php echo wp_kses_post( $section['description'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $headers ) || ! empty( $rows ) ) : ?>
		<?php Peptide_Section_Renderer::data_table( $headers, $rows ); ?>
	<?php endif; ?>

	<?php if ( ! empty( $section['frequency'] ) ) : ?>
		<p class="text-sm text-slate-700">
			<strong><?php esc_html_e( 'Frequency:', 'peptide-dictionary' ); ?></strong>
			<?php echo wp_kses_post( $section['frequency'] ); ?>
		</p>
	<?php endif; ?>

	<?php if ( ! empty( $steps ) ) : ?>
		<div>
			<h3 class="text-base font-bold text-slate-800 mb-2"><?php esc_html_e( 'Reconstitution Steps', 'peptide-dictionary' ); ?></h3>
			<ol class="list-decimal list-inside space-y-2 text-sm text-slate-700">
				<?php foreach ( $steps as $step ) : ?>
					<li class="pl-2"><?php echo wp_kses_post( $step ); ?></li>
				<?php endforeach; ?>
			</ol>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $section['info_note'] ) ) : ?>
		<p class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-4 py-2">
			<?php echo esc_html( $section['info_note'] ); ?>
		</p>
	<?php endif; ?>

</section>
