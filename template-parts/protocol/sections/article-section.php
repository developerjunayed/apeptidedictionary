<?php
/**
 * Article Section: Title + Description
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section',        array() );
$anchor  = get_query_var( 'peptide_section_anchor', '' );

$heading_level = isset( $section['heading_level'] ) ? $section['heading_level'] : 'h2';
if ( ! in_array( $heading_level, array( 'h2', 'h3', 'h4' ), true ) ) {
	$heading_level = 'h2';
}

$title   = isset( $section['title'] )   ? trim( $section['title'] )   : '';
$content = isset( $section['content'] ) ? trim( $section['content'] ) : '';

$callout_label   = isset( $section['callout_label'] )   ? trim( $section['callout_label'] )   : '';
$callout_content = isset( $section['callout_content'] ) ? trim( $section['callout_content'] ) : '';
$has_callout     = ( '' !== $callout_label || '' !== $callout_content );

if ( ! $title && ! $content && ! $has_callout ) {
	return;
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-article-section scroll-mt-24">

	<?php if ( $title ) : ?>
		<?php if ( $heading_level === 'h2' ) : ?>
			<h2 class="pd-h2"><?php echo esc_html( $title ); ?></h2>
		<?php elseif ( $heading_level === 'h3' ) : ?>
			<h3 class="pd-h3"><?php echo esc_html( $title ); ?></h3>
		<?php else : ?>
			<h4 class="pd-h4"><?php echo esc_html( $title ); ?></h4>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $content ) : ?>
		<div class="pd-article-text">
			<?php echo wp_kses_post( $content ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $has_callout ) : ?>
		<aside class="pd-callout">
			<?php if ( $callout_label ) : ?>
				<strong class="pd-callout-label"><?php echo esc_html( $callout_label ); ?></strong>
			<?php endif; ?>
			<?php if ( $callout_content ) : ?>
				<?php echo wp_kses_post( $callout_content ); ?>
			<?php endif; ?>
		</aside>
	<?php endif; ?>

</section>
