<?php
/**
 * Section: Reconstitution Guide (dosage_table)
 *
 * Layout (matches reference):
 *  1. Blue banner — title + subtitle
 *  2. Table title + dosage table
 *  3. Body text (frequency, reconstitution steps, etc.)
 *  4. Important note (info callout)
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'reconstitution-guide' );

$title       = isset( $section['title'] )       ? trim( $section['title'] )       : '';
$subtitle    = isset( $section['subtitle'] )    ? trim( $section['subtitle'] )    : '';
$description = isset( $section['description'] ) ? trim( $section['description'] ) : '';
$table_title = isset( $section['table_title'] ) ? trim( $section['table_title'] ) : '';
$footnote    = isset( $section['footnote'] )    ? trim( $section['footnote'] )    : '';

$rows    = ! empty( $section['table'] ) && is_array( $section['table'] ) ? $section['table'] : array();
$headers = ! empty( $section['table_headers'] ) && is_array( $section['table_headers'] ) ? $section['table_headers'] : array();

// Drop blank / empty-paragraph rows that create extra bottom space.
$rows = array_values( array_filter( $rows, function ( $row ) {
	if ( ! is_array( $row ) ) {
		return (bool) trim( wp_strip_all_tags( (string) $row ) );
	}
	foreach ( $row as $cell ) {
		if ( trim( wp_strip_all_tags( (string) $cell ) ) !== '' ) {
			return true;
		}
	}
	return false;
} ) );

if ( ! $title && ! $subtitle && ! $description && ! $table_title && empty( $rows ) && ! $footnote ) {
	return;
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section pd-reconstitution-guide space-y-5' ) ); ?>">

	<?php if ( $title || $subtitle ) : ?>
		<div class="pd-guide-banner rounded-xl px-5 py-4 sm:px-6 sm:py-5 text-white overflow-hidden relative">
			<div class="relative z-10 flex items-start gap-3">
				<span class="pd-guide-banner-icon shrink-0" aria-hidden="true">
					<span></span><span></span>
				</span>
				<div class="min-w-0">
					<?php if ( $title ) : ?>
						<h2 class="text-lg sm:text-xl font-extrabold tracking-tight leading-snug">
							<?php echo esc_html( $title ); ?>
						</h2>
					<?php endif; ?>
					<?php if ( $subtitle ) : ?>
						<p class="mt-1 text-sm text-white/90 font-medium">
							<?php echo esc_html( $subtitle ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $table_title ) : ?>
		<h3 class="pd-table-title text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2.5">
			<span class="pd-table-title-bar" aria-hidden="true"></span>
			<span><?php echo esc_html( $table_title ); ?></span>
		</h3>
	<?php endif; ?>

	<?php if ( ! empty( $headers ) || ! empty( $rows ) ) : ?>
		<div class="pd-guide-table-wrap">
			<?php Peptide_Section_Renderer::data_table( $headers, $rows ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $description ) : ?>
		<div class="pd-article-text text-sm">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $description ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $footnote ) : ?>
		<div class="pd-info-note">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $footnote ) ); ?>
		</div>
	<?php endif; ?>

</section>
