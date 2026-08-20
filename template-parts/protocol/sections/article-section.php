<?php
/**
 * Article Section: Dosage Chart (title + description + optional callout)
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section',        array() );
$anchor  = get_query_var( 'peptide_section_anchor', '' );

$title   = isset( $section['title'] )   ? trim( $section['title'] )   : '';
$content = isset( $section['content'] ) ? trim( $section['content'] ) : '';

$callout_label   = isset( $section['callout_label'] )   ? trim( $section['callout_label'] )   : '';
$callout_content = isset( $section['callout_content'] ) ? trim( $section['callout_content'] ) : '';
$has_callout     = ( '' !== $callout_label || '' !== $callout_content );

if ( ! $title && ! $content && ! $has_callout ) {
	return;
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-article-section' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'syringe' ); ?>

	<?php if ( $content ) : ?>
		<div class="pd-article-text">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_callout ) : ?>
		<aside class="pd-callout">
			<?php if ( $callout_label ) : ?>
				<strong class="pd-callout-label"><?php echo esc_html( $callout_label ); ?></strong>
			<?php endif; ?>
			<?php if ( $callout_content ) : ?>
				<?php echo wp_kses_post( peptide_sanitize_rich_html( $callout_content ) ); ?>
			<?php endif; ?>
		</aside>
	<?php endif; ?>

</section>
