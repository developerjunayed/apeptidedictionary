<?php
/**
 * Section: References
 *
 * Title + shared View Source label + reference cards (name, info, link).
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'references' );

$title     = isset( $section['title'] ) ? trim( $section['title'] ) : '';
$link_text = isset( $section['link_text'] ) ? trim( $section['link_text'] ) : '';
$refs      = ! empty( $section['references'] ) && is_array( $section['references'] ) ? $section['references'] : array();

// Legacy: plain-text items → name-only cards.
if ( empty( $refs ) && ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
	foreach ( $section['items'] as $item ) {
		$text = trim( wp_strip_all_tags( (string) $item ) );
		if ( '' !== $text ) {
			$refs[] = array(
				'name' => $text,
				'info' => '',
				'link' => '',
			);
		}
	}
}

$refs = array_values( array_filter( $refs, function ( $r ) {
	return ! empty( $r['name'] ) || ! empty( $r['info'] ) || ! empty( $r['link'] );
} ) );

if ( ! $title && empty( $refs ) ) {
	return;
}

if ( ! $link_text ) {
	$link_text = __( 'View Source', 'peptide-dictionary' );
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section pd-references' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'quote' ); ?>

	<?php if ( ! empty( $refs ) ) : ?>
		<div class="pd-ref-list">
			<?php foreach ( $refs as $ref ) :
				$name = isset( $ref['name'] ) ? trim( (string) $ref['name'] ) : '';
				$info = isset( $ref['info'] ) ? trim( (string) $ref['info'] ) : '';
				$link = isset( $ref['link'] ) ? trim( (string) $ref['link'] ) : '';
				if ( ! $name && ! $info && ! $link ) {
					continue;
				}
			?>
				<article class="pd-ref-card">
					<div class="pd-ref-card-body">
						<div class="pd-ref-card-top">
							<span class="pd-ref-quote" aria-hidden="true">
								<i data-lucide="quote" class="pd-ref-quote-icon"></i>
							</span>
							<?php if ( $name ) : ?>
								<h3 class="pd-ref-name"><?php echo esc_html( $name ); ?></h3>
							<?php endif; ?>
						</div>
						<?php if ( $info ) : ?>
							<p class="pd-ref-info">
								<span class="pd-ref-dash" aria-hidden="true">&mdash;</span>
								<?php echo esc_html( $info ); ?>
							</p>
						<?php endif; ?>
						<?php if ( $link ) : ?>
							<a href="<?php echo esc_url( $link ); ?>"
							   class="pd-ref-btn"
							   target="_blank" rel="noopener noreferrer">
								<?php echo esc_html( $link_text ); ?>
							</a>
						<?php else : ?>
							<span class="pd-ref-btn pd-ref-btn--disabled"><?php echo esc_html( $link_text ); ?></span>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</section>
