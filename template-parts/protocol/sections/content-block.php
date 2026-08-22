<?php
/**
 * Section: Contents (content_block)
 *
 * Supports two formats:
 *   New — section['blocks'] is an array of composable sub-blocks (title, description,
 *         image, alert, list).
 *   Old — section['title'] + section['content'] (plain rich text). Rendered inline for
 *         full backward compatibility; new saves always use blocks[].
 *
 * @package Peptide_Dictionary
 */

$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', '' );

$has_new = isset( $section['blocks'] ) && is_array( $section['blocks'] ) && count( $section['blocks'] ) > 0;

/* ── Backward-compatible legacy format ───────────────────────────────────── */
if ( ! $has_new ) {
	$title   = isset( $section['title'] )   ? trim( $section['title'] )   : '';
	$content = isset( $section['content'] ) ? trim( $section['content'] ) : '';

	if ( ! $title && ! $content ) {
		return;
	}
	?>
	<section id="<?php echo esc_attr( $anchor ); ?>"
	         class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-article-section' ) ); ?>">

		<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'file-text' ); ?>

		<?php if ( $content ) : ?>
			<div class="pd-article-text">
				<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
			</div>
		<?php endif; ?>

	</section>
	<?php
	return;
}

/* ── New flexible-blocks format ──────────────────────────────────────────── */
?>
<section id="<?php echo esc_attr( $anchor ); ?>"
         class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-article-section pd-contents-section' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'file-text' ); ?>

	<div class="pd-contents-blocks space-y-5">
		<?php foreach ( $section['blocks'] as $block ) :
			$btype = isset( $block['btype'] ) ? $block['btype'] : 'description';

			switch ( $btype ) :

				/* ── Title ─────────────────────────────────────────────────── */
				case 'title':
					$level = isset( $block['level'] ) ? $block['level'] : 'h2';
					if ( ! in_array( $level, array( 'h2', 'h3', 'h4', 'h5' ), true ) ) $level = 'h2';
					$text  = isset( $block['text'] ) ? trim( $block['text'] ) : '';
					if ( ! $text ) break;
					$class_map = array(
						'h2' => 'text-xl font-bold text-slate-900 mt-2',
						'h3' => 'text-lg font-semibold text-slate-800',
						'h4' => 'text-base font-semibold text-slate-700',
						'h5' => 'text-sm font-semibold text-slate-600 uppercase tracking-wide',
					);
					$cls = $class_map[ $level ] ?? $class_map['h2'];
					printf(
						'<div class="pd-cb-title"><' . tag_escape( $level ) . ' class="%s">%s</' . tag_escape( $level ) . '></div>',
						esc_attr( $cls ),
						esc_html( $text )
					);
					break;

				/* ── Description ────────────────────────────────────────────── */
				case 'description':
					$content = isset( $block['content'] ) ? trim( $block['content'] ) : '';
					if ( ! $content ) break;
					?>
					<div class="pd-cb-description pd-article-text">
						<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
					</div>
					<?php
					break;

				/* ── Image ──────────────────────────────────────────────────── */
				case 'image':
					$img_id  = ! empty( $block['image_id'] )  ? absint( $block['image_id'] )  : 0;
					$img_url = ! empty( $block['image_url'] )  ? esc_url( $block['image_url'] ) : '';
					$caption = ! empty( $block['caption'] )    ? trim( $block['caption'] )      : '';
					$width   = isset( $block['width'] ) ? $block['width'] : 'full';

					if ( ! $img_id && ! $img_url ) break;

					$width_cls = 'w-full';
					if ( $width === 'half' )    $width_cls = 'max-w-md mx-auto';
					if ( $width === 'quarter' ) $width_cls = 'max-w-xs mx-auto';

					if ( $img_id ) {
						$src = wp_get_attachment_url( $img_id );
						if ( $src ) $img_url = $src;
					}
					?>
					<figure class="pd-cb-image <?php echo esc_attr( $width_cls ); ?>">
						<img src="<?php echo esc_url( $img_url ); ?>"
						     alt="<?php echo esc_attr( $caption ); ?>"
						     class="rounded-xl w-full h-auto object-cover">
						<?php if ( $caption ) : ?>
							<figcaption class="text-xs text-slate-500 text-center mt-2">
								<?php echo esc_html( $caption ); ?>
							</figcaption>
						<?php endif; ?>
					</figure>
					<?php
					break;

				/* ── Alert ──────────────────────────────────────────────────── */
				case 'alert':
					$style   = isset( $block['style'] ) ? $block['style'] : 'info';
					$heading = ! empty( $block['heading'] ) ? trim( $block['heading'] ) : '';
					$content = ! empty( $block['content'] ) ? trim( $block['content'] ) : '';
					if ( ! $content && ! $heading ) break;

					$alert_map = array(
						'info'    => array( 'icon' => 'info',           'wrap' => 'pd-alert--info',    'title_cls' => 'text-blue-700' ),
						'success' => array( 'icon' => 'check-circle',   'wrap' => 'pd-alert--success', 'title_cls' => 'text-emerald-700' ),
						'warning' => array( 'icon' => 'triangle-alert', 'wrap' => 'pd-alert--warning', 'title_cls' => 'text-amber-700' ),
						'danger'  => array( 'icon' => 'circle-x',       'wrap' => 'pd-alert--danger',  'title_cls' => 'text-red-700' ),
					);
					$a = isset( $alert_map[ $style ] ) ? $alert_map[ $style ] : $alert_map['info'];
					?>
					<div class="pd-cb-alert pd-alert <?php echo esc_attr( $a['wrap'] ); ?>">
						<i data-lucide="<?php echo esc_attr( $a['icon'] ); ?>"
						   class="pd-alert-icon" aria-hidden="true"></i>
						<div class="pd-alert-body">
							<?php if ( $heading ) : ?>
								<p class="pd-alert-heading <?php echo esc_attr( $a['title_cls'] ); ?>">
									<?php echo esc_html( $heading ); ?>
								</p>
							<?php endif; ?>
							<?php if ( $content ) : ?>
								<div class="pd-alert-content">
									<?php echo wp_kses_post( peptide_sanitize_rich_html( $content ) ); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<?php
					break;

				/* ── List ───────────────────────────────────────────────────── */
				case 'list':
					$style   = isset( $block['style'] ) ? $block['style'] : 'unordered';
					$heading = ! empty( $block['heading'] ) ? trim( $block['heading'] ) : '';
					$items   = ! empty( $block['items'] ) && is_array( $block['items'] ) ? $block['items'] : array();
					if ( empty( $items ) ) break;
					?>
					<div class="pd-cb-list pd-list pd-list--<?php echo esc_attr( $style ); ?>">
						<?php if ( $heading ) : ?>
							<p class="pd-list-heading"><?php echo esc_html( $heading ); ?></p>
						<?php endif; ?>

						<?php if ( $style === 'numbered-cards' ) : ?>
							<ol class="pd-list-numbered-cards">
					<?php foreach ( $items as $i => $item ) : ?>
								<li class="pd-numbered-card">
									<span class="pd-numbered-card-num"><?php echo $i + 1; ?></span>
									<span class="pd-numbered-card-text"><?php echo wp_kses_post( peptide_parse_markdown_links( esc_html( $item ) ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ol>

					<?php elseif ( $style === 'unordered' ) : ?>
						<ul class="pd-list-unordered">
							<?php foreach ( $items as $item ) : ?>
								<li><?php echo wp_kses_post( peptide_parse_markdown_links( esc_html( $item ) ) ); ?></li>
							<?php endforeach; ?>
						</ul>

					<?php elseif ( $style === 'ordered' ) : ?>
						<ol class="pd-list-ordered">
							<?php foreach ( $items as $item ) : ?>
								<li><?php echo wp_kses_post( peptide_parse_markdown_links( esc_html( $item ) ) ); ?></li>
							<?php endforeach; ?>
						</ol>

					<?php elseif ( $style === 'column-plain' ) : ?>
						<ul class="pd-list-column-plain">
							<?php foreach ( $items as $item ) : ?>
								<li><?php echo wp_kses_post( peptide_parse_markdown_links( esc_html( $item ) ) ); ?></li>
							<?php endforeach; ?>
						</ul>

					<?php elseif ( $style === 'opacity-bg' ) : ?>
						<ul class="pd-list-opacity-bg">
							<?php foreach ( $items as $item ) : ?>
								<li><?php echo wp_kses_post( peptide_parse_markdown_links( esc_html( $item ) ) ); ?></li>
							<?php endforeach; ?>
						</ul>

					<?php elseif ( $style === 'grid-buttons' ) : ?>
						<div class="pd-list-grid-buttons">
							<?php foreach ( $items as $item ) :
								$parsed = peptide_parse_markdown_links( esc_html( $item ) );
								// If a markdown link is found, render it as an anchor pill instead of a plain span.
								if ( false !== strpos( $parsed, '<a ' ) ) : ?>
									<span class="pd-grid-btn"><?php echo wp_kses_post( $parsed ); ?></span>
								<?php else : ?>
									<span class="pd-grid-btn"><?php echo esc_html( $item ); ?></span>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>

						<?php endif; ?>
					</div>
					<?php
					break;

			endswitch;
		endforeach; ?>
	</div>

</section>
