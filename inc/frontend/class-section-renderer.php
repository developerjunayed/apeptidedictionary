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
	 * @param int    $post_id
	 * @param string $post_type  Optional: pass the post type so the renderer can
	 *                           look in the correct template folder. If omitted it
	 *                           is fetched via get_post_type().
	 */
	public static function render( $post_id, $post_type = '' ) {
		self::$toc_entries = array();

		if ( ! $post_type ) {
			$post_type = get_post_type( $post_id );
		}

		$raw      = get_post_meta( $post_id, '_protocol_sections', true );
		$sections = array();

		if ( $raw ) {
			// Try plain decode first (new save format — no wp_slash).
			$decoded = json_decode( $raw, true );
			// Fallback: old saves used wp_slash, so try unslashing if decode failed.
			if ( ! is_array( $decoded ) ) {
				$decoded = json_decode( wp_unslash( $raw ), true );
			}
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
			self::render_section( $section, $index, $post_type );
		}
	}

	/**
	 * Dispatch a single section to its template part.
	 *
	 * Template lookup order:
	 *   1. template-parts/{post-type-slug}/sections/{type-slug}.php  (e.g. peptide/)
	 *   2. template-parts/protocol/sections/{type-slug}.php          (shared)
	 *
	 * @param array  $section    The section data array.
	 * @param int    $index      Position in the sections array.
	 * @param string $post_type  Current post type.
	 */
	private static function render_section( array $section, $index, $post_type = '' ) {
		$type = sanitize_key( $section['type'] );
		$slug = str_replace( '_', '-', $type );

		// Use the admin-entered TOC label as the anchor source (most specific).
		// Fall back to the section title, then a positional ID.
		$toc_label = isset( $section['toc_label'] ) ? trim( $section['toc_label'] ) : '';
		$title     = isset( $section['title'] )     ? trim( $section['title'] )     : '';

		$anchor_source = $toc_label ?: ( $title ?: 'section-' . $index );
		$anchor        = sanitize_title( $anchor_source );

		// Deduplicate anchors.
		$base = $anchor;
		$n    = 1;
		$used = array_column( self::$toc_entries, 'id' );
		while ( in_array( $anchor, $used, true ) ) {
			$anchor = $base . '-' . $n++;
		}

		// Add a TOC entry only when the admin explicitly filled in the toc_label field.
		if ( $toc_label ) {
			self::$toc_entries[] = array(
				'id'    => $anchor,
				'label' => $toc_label,
			);
		}

		$base_dir = get_template_directory() . '/template-parts/';

		// 1. Post-type-specific template.
		$pt_slug  = str_replace( '_', '-', $post_type );
		$template = $base_dir . $pt_slug . '/sections/' . $slug . '.php';

		// 2. Shared protocol template.
		if ( ! file_exists( $template ) ) {
			$template = $base_dir . 'protocol/sections/' . $slug . '.php';
		}

		if ( file_exists( $template ) ) {
			set_query_var( 'peptide_section',        $section );
			set_query_var( 'peptide_section_anchor', $anchor );
			set_query_var( 'peptide_section_index',  $index );
			load_template( $template, false );
		} else {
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
	 * Wrapper classes for a section. Adds scroll-mt only when a title/heading exists.
	 *
	 * @param array  $section Section data.
	 * @param string $classes Extra classes.
	 * @return string
	 */
	public static function section_wrap_class( array $section, $classes = '' ) {
		$classes = trim( (string) $classes );
		$has_heading = ! empty( $section['title'] )
		               || ( isset( $section['blocks'] ) && is_array( $section['blocks'] ) && count( $section['blocks'] ) > 0 );

		if ( $has_heading ) {
			$classes .= ' scroll-mt-24';
		} else {
			$classes .= ' pd-section--no-heading';
		}

		return trim( preg_replace( '/\s+/', ' ', $classes ) );
	}

	/**
	 * Get the section heading HTML for a given section array.
	 * Uses the section's Lucide icon (from the icon picker) with a fallback.
	 * Pass icon "none" or empty string to hide the icon.
	 *
	 * @param array  $section
	 * @param string $anchor
	 * @param string $fallback_icon Lucide icon name, e.g. 'table'
	 */
	public static function section_heading( array $section, $anchor, $fallback_icon = 'circle' ) {
		if ( empty( $section['title'] ) ) {
			return;
		}

		// Explicit 'none' → hide icon. Empty string → inherit fallback. Missing key → use fallback.
		if ( array_key_exists( 'icon', $section ) ) {
			$icon = trim( (string) $section['icon'] );
			if ( 'none' === $icon ) {
				$icon = ''; // Intentionally hidden.
			} elseif ( '' === $icon ) {
				$icon = $fallback_icon; // Not set — fall back to the section type default.
			} else {
				$icon = sanitize_title( $icon );
			}
		} else {
			$icon = $fallback_icon;
		}

		$level = isset( $section['heading_level'] ) ? $section['heading_level'] : 'h2';
		if ( ! in_array( $level, array( 'h2', 'h3', 'h4' ), true ) ) {
			$level = 'h2';
		}
		?>
		<header class="pd-section-head">
			<?php
			printf(
				'<%1$s class="pd-section-title%2$s">',
				tag_escape( $level ),
				$icon ? '' : ' pd-section-title--no-icon'
			);
			?>
				<?php if ( $icon ) : ?>
					<i data-lucide="<?php echo esc_attr( $icon ); ?>" class="pd-section-icon" aria-hidden="true"></i>
				<?php endif; ?>
				<span><?php echo esc_html( $section['title'] ); ?></span>
			<?php printf( '</%s>', tag_escape( $level ) ); ?>
			<?php if ( $icon ) : ?>
				<span class="pd-section-accent" aria-hidden="true"></span>
			<?php endif; ?>
			<span class="pd-section-rule" aria-hidden="true"></span>
		</header>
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
		if ( empty( $headers ) && empty( $rows ) ) {
			return;
		}

		// Drop blank rows (common cause of a tall empty last row).
		$rows = array_values( array_filter( $rows, function ( $row ) {
			foreach ( (array) $row as $cell ) {
				if ( '' !== trim( wp_strip_all_tags( (string) $cell ) ) ) {
					return true;
				}
			}
			return false;
		} ) );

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
							<?php foreach ( (array) $row as $ci => $cell ) :
								// Strip empty TinyMCE paragraphs that inflate cell height.
								$cell = preg_replace( '/<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>/i', '', (string) $cell );
								$cell = trim( $cell );
							?>
								<td class="py-3 px-4 <?php echo 0 === $ci ? 'font-bold text-slate-900' : ''; ?>">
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
