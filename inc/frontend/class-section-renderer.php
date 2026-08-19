<?php
/**
 * Protocol Section Renderer
 *
 * Reads the _protocol_sections JSON from a post and dispatches each section
 * to the corresponding template part in template-parts/protocol/sections/.
 *
 * Usage:
 *   Peptide_Section_Renderer::render( get_the_ID() );
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Peptide_Section_Renderer {

	/** Sections to auto-generate TOC entries for. */
	private static $toc_entries = array();

	/**
	 * Render all sections for a given post ID.
	 *
	 * @param int $post_id
	 */
	public static function render( $post_id ) {
		self::$toc_entries = array();

		$raw      = get_post_meta( $post_id, '_protocol_sections', true );
		$sections = array();

		if ( $raw ) {
			$decoded = json_decode( wp_unslash( $raw ), true );
			if ( is_array( $decoded ) ) {
				$sections = $decoded;
			}
		}

		if ( empty( $sections ) ) {
			return;
		}

		foreach ( $sections as $index => $section ) {
			if ( empty( $section['type'] ) ) {
				continue;
			}
			self::render_section( $section, $index );
		}
	}

	/**
	 * Dispatch a single section to its template part.
	 *
	 * @param array $section  The section data array.
	 * @param int   $index    Position in the sections array.
	 */
	private static function render_section( array $section, $index ) {
		$type = sanitize_key( $section['type'] );
		$slug = str_replace( '_', '-', $type );

		// Build a clean anchor ID from the title or fallback to index.
		$anchor = ! empty( $section['title'] )
			? sanitize_title( $section['title'] )
			: 'section-' . $index;

		// Deduplicate anchors.
		$base = $anchor;
		$n    = 1;
		$used = array_column( self::$toc_entries, 'id' );
		while ( in_array( $anchor, $used, true ) ) {
			$anchor = $base . '-' . $n++;
		}

		// Register TOC entry for headings.
		$has_heading = ! empty( $section['title'] );
		if ( $has_heading ) {
			self::$toc_entries[] = array(
				'id'    => $anchor,
				'label' => $section['title'],
			);
		}

		// Path to template part.
		$template = get_template_directory() . '/template-parts/protocol/sections/' . $slug . '.php';

		if ( file_exists( $template ) ) {
			// Make $section and $anchor available to the partial.
			set_query_var( 'peptide_section',        $section );
			set_query_var( 'peptide_section_anchor', $anchor );
			set_query_var( 'peptide_section_index',  $index );
			load_template( $template, false );
		} else {
			// Fallback: generic text block so the page doesn't break.
			self::render_fallback( $section, $anchor );
		}
	}

	/**
	 * Render a generic fallback for unrecognised / missing section templates.
	 */
	private static function render_fallback( array $section, $anchor ) {
		$title = ! empty( $section['title'] ) ? $section['title'] : ucfirst( str_replace( '_', ' ', $section['type'] ) );
		?>
		<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section pd-section--fallback scroll-mt-24 space-y-4">
			<h2 class="text-2xl font-bold text-slate-900 border-b border-slate-100 pb-3">
				<?php echo esc_html( $title ); ?>
			</h2>
			<?php if ( ! empty( $section['content'] ) ) : ?>
				<p class="text-sm leading-relaxed"><?php echo wp_kses_post( $section['content'] ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Return TOC entries collected during the last render() call.
	 * Call this AFTER render().
	 *
	 * @return array  [ ['id' => '', 'label' => ''], … ]
	 */
	public static function get_toc() {
		return self::$toc_entries;
	}

	// ── Static helpers used inside section template parts ────────────────────────

	/**
	 * Get the section heading (h2) HTML for a given section array.
	 * Includes the Lucide icon placeholder (replaced by inline SVG on frontend via data-lucide).
	 *
	 * @param array  $section
	 * @param string $anchor
	 * @param string $icon   Lucide icon name, e.g. 'table'
	 */
	public static function section_heading( array $section, $anchor, $icon = 'circle' ) {
		if ( empty( $section['title'] ) ) return;
		?>
		<h2 class="text-2xl font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2.5">
			<i data-lucide="<?php echo esc_attr( $icon ); ?>" class="w-6 h-6 text-brand-500" aria-hidden="true"></i>
			<span><?php echo esc_html( $section['title'] ); ?></span>
		</h2>
		<?php
	}

	/**
	 * Render a clean bullet list from an array value stored in the section.
	 *
	 * @param array  $items
	 * @param string $class  Extra CSS classes for the <ul>
	 */
	public static function bullet_list( array $items, $class = '' ) {
		if ( empty( $items ) ) return;
		echo '<ul class="list-disc list-inside space-y-2 text-sm text-slate-600 ' . esc_attr( $class ) . '">';
		foreach ( $items as $item ) {
			echo '<li>' . wp_kses_post( $item ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Render a data table from headers (array) + rows (array of arrays).
	 *
	 * @param array $headers
	 * @param array $rows
	 */
	public static function data_table( array $headers, array $rows ) {
		if ( empty( $headers ) && empty( $rows ) ) return;
		?>
		<div class="overflow-x-auto border border-slate-200 rounded-2xl">
			<table class="w-full text-left border-collapse text-sm">
				<?php if ( ! empty( $headers ) ) : ?>
				<thead>
					<tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold text-xs uppercase tracking-wider">
						<?php foreach ( $headers as $col ) : ?>
							<th class="py-3.5 px-4"><?php echo esc_html( $col ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<?php endif; ?>
				<tbody class="divide-y divide-slate-100 font-medium text-slate-800">
					<?php foreach ( $rows as $ri => $row ) : ?>
						<tr <?php echo ( $ri % 2 === 1 ) ? 'class="bg-slate-50/50"' : ''; ?>>
							<?php foreach ( (array) $row as $ci => $cell ) : ?>
								<td class="py-3 px-4 <?php echo $ci === 0 ? 'font-bold text-slate-900' : ''; ?>">
									<?php echo wp_kses_post( $cell ); ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
