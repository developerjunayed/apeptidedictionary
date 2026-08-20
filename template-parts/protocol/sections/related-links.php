<?php
/**
 * Section: Related Links
 * Groups of categorised link cards.
 */
$section = get_query_var( 'peptide_section', array() );
$anchor  = get_query_var( 'peptide_section_anchor', 'related' );
$groups  = ! empty( $section['groups'] ) && is_array( $section['groups'] ) ? $section['groups'] : array();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="<?php echo esc_attr( Peptide_Section_Renderer::section_wrap_class( $section, 'pd-section space-y-6' ) ); ?>">

	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'link-2' ); ?>

	<?php
	$intro = isset( $section['intro'] ) ? trim( (string) $section['intro'] ) : '';
	if ( $intro ) :
		?>
		<div class="pd-article-text">
			<?php echo wp_kses_post( peptide_sanitize_rich_html( $intro ) ); ?>
		</div>
	<?php endif; ?>

	<?php foreach ( $groups as $group ) : ?>
		<?php
		$label = $group['group_label'] ?? '';
		// Links stored as "Label|URL" one per line.
		$raw_links = ! empty( $group['links'] ) ? $group['links'] : '';
		$link_lines = array_filter( array_map( 'trim', explode( "\n", $raw_links ) ) );
		?>
		<?php if ( ! empty( $label ) || ! empty( $link_lines ) ) : ?>
			<div>
				<?php if ( $label ) : ?>
					<h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">
						<?php echo esc_html( $label ); ?>
					</h4>
				<?php endif; ?>

				<div class="grid sm:grid-cols-2 gap-3 text-xs font-bold text-slate-600">
					<?php foreach ( $link_lines as $line ) : ?>
						<?php
						$parts = explode( '|', $line, 2 );
						$link_label = trim( $parts[0] ?? '' );
						$link_url   = trim( $parts[1] ?? '' );
						if ( empty( $link_label ) ) continue;
						?>
						<?php if ( $link_url ) : ?>
							<a href="<?php echo esc_url( $link_url ); ?>"
							   class="p-3 bg-slate-50 hover:bg-secondary-50 hover:text-secondary-600 border border-slate-200 rounded-xl flex items-center justify-between transition-colors">
								<span><?php echo esc_html( $link_label ); ?></span>
								<i data-lucide="arrow-right" class="w-4 h-4 flex-shrink-0" aria-hidden="true"></i>
							</a>
						<?php else : ?>
							<span class="p-3 bg-slate-50 border border-slate-200 rounded-xl block text-slate-600">
								<?php echo esc_html( $link_label ); ?>
							</span>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>

</section>
