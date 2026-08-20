<?php
/**
 * Section: Title + Description (content_block)
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', '' );

$title   = isset( $section['title'] )   ? trim( $section['title'] )   : '';
$content = isset( $section['content'] ) ? trim( $section['content'] ) : '';

if ( ! $title && ! $content ) {
	return;
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-article-section' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'file-text' ); ?>

	<?php if ( $content ) : ?>
		<div class="pd-article-text">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
		</div>
	<?php endif; ?>

</section>
