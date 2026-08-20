<?php
/**
 * Section: Important Notes (warning_box)
 *
 * Cream callout: icon badge + note heading + rich contents.
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'important-note' );

$title   = isset( $section['title'] )   ? trim( $section['title'] )   : '';
$content = isset( $section['content'] ) ? trim( $section['content'] ) : '';

// Explicit none / empty → no icon. Missing key → info.
if ( array_key_exists( 'icon', $section ) ) {
	$icon = trim( (string) $section['icon'] );
	if ( '' === $icon || 'none' === $icon ) {
		$icon = '';
	} else {
		$icon = sanitize_title( $icon );
	}
} else {
	$icon = 'info';
}

// Legacy saves used header + items — migrate for display if content is empty.
if ( '' === $content ) {
	$parts = array();
	if ( ! empty( $section['header'] ) ) {
		$parts[] = '<p>' . esc_html( $section['header'] ) . '</p>';
	}
	if ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
		$lis = '';
		foreach ( $section['items'] as $item ) {
			$item = trim( wp_strip_all_tags( (string) $item ) );
			if ( '' !== $item ) {
				$lis .= '<li>' . esc_html( $item ) . '</li>';
			}
		}
		if ( $lis ) {
			$parts[] = '<ul>' . $lis . '</ul>';
		}
	}
	$content = implode( '', $parts );
}

if ( ! $title && ! $content ) {
	return;
}

if ( ! $title ) {
	$title = __( 'Important Note', 'peptide-dictionary' );
}

// Important Notes always has a heading, so keep scroll offset.
$wrap = Peptide_Section_Renderer::section_wrap_class( array_merge( $section, array( 'title' => $title ) ), 'pd-section pd-important-note' );
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( $wrap ); ?>">
	<div class="pd-important-note-card">
		<div class="pd-important-note-head">
			<?php if ( $icon ) : ?>
				<span class="pd-important-note-badge" aria-hidden="true">
					<i data-lucide="<?php echo esc_attr( $icon ); ?>" class="pd-important-note-icon"></i>
				</span>
			<?php endif; ?>
			<h2 class="pd-important-note-title"><?php echo esc_html( $title ); ?></h2>
		</div>
		<?php if ( $content ) : ?>
			<div class="pd-important-note-body pd-article-text">
				<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
