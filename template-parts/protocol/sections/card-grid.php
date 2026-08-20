<?php
/**
 * Section: Cards (card_grid)
 *
 * Title + description + image cards with a shared button label.
 * Matches supplies / supplier-style layouts.
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', '' );

$title     = isset( $section['title'] )     ? trim( $section['title'] )     : '';
$content   = isset( $section['content'] )   ? trim( $section['content'] )   : '';
$link_text = isset( $section['link_text'] ) ? trim( $section['link_text'] ) : '';
$cards     = ! empty( $section['cards'] ) && is_array( $section['cards'] ) ? $section['cards'] : array();

// Drop empty cards (no image and no link).
$cards = array_values( array_filter( $cards, function ( $c ) {
	return ! empty( $c['image_id'] ) || ! empty( $c['image_url'] ) || ! empty( $c['link'] );
} ) );

if ( ! $title && ! $content && empty( $cards ) ) {
	return;
}

if ( ! $link_text ) {
	$link_text = __( 'View', 'peptide-dictionary' );
}
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section pd-card-grid space-y-5' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'shopping-cart' ); ?>

	<?php if ( $content ) : ?>
		<div class="pd-article-text border-b border-slate-100 pb-5">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $cards ) ) : ?>
		<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
			<?php foreach ( $cards as $card ) :
				$image_id  = ! empty( $card['image_id'] ) ? absint( $card['image_id'] ) : 0;
				$image_url = ! empty( $card['image_url'] ) ? $card['image_url'] : '';
				$link      = ! empty( $card['link'] ) ? $card['link'] : '';

				if ( $image_id ) {
					$img_html = wp_get_attachment_image( $image_id, 'medium', false, array(
						'class' => 'w-full h-full object-contain',
						'alt'   => '',
					) );
				} elseif ( $image_url ) {
					$img_html = '<img src="' . esc_url( $image_url ) . '" alt="" class="w-full h-full object-contain">';
				} else {
					$img_html = '<span class="text-slate-300 text-xs">No image</span>';
				}
			?>
				<div class="pd-supply-card bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col shadow-sm">
					<div class="pd-supply-card-media flex items-center justify-center p-4 bg-white min-h-[160px]">
						<?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
					<div class="p-3 pt-0 mt-auto">
						<?php if ( $link ) : ?>
							<a href="<?php echo esc_url( $link ); ?>"
							   target="_blank" rel="noopener noreferrer"
							   class="pd-supply-card-btn block w-full text-center text-sm font-bold text-white py-2.5 px-3 rounded-md transition-colors">
								<?php echo esc_html( $link_text ); ?>
							</a>
						<?php else : ?>
							<span class="pd-supply-card-btn block w-full text-center text-sm font-bold text-white py-2.5 px-3 rounded-md opacity-70 cursor-default">
								<?php echo esc_html( $link_text ); ?>
							</span>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</section>
