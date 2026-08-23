<?php
/**
 * Custom styled shortcodes for page content blocks.
 *
 * Usage in the Gutenberg Shortcode block:
 *
 *   [pd_info label="In short:"]Your explanation here...[/pd_info]
 *
 *   [pd_alert label="For research use only."]Disclaimer text...[/pd_alert]
 *
 *   [pd_steps]
 *   1. **Step title.** Step description text.
 *   2. **Step title.** Step description text.
 *   [/pd_steps]
 *
 *   [pd_links]
 *   calculator|/calculator/|Open Calculator
 *   book-open|/how-to-reconstitute/|How to Reconstitute Peptides
 *   [/pd_links]
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ── Info callout ───────────────────────────────────────────────────────── */

add_shortcode( 'pd_info', 'pd_shortcode_info' );

function pd_shortcode_info( $atts, $content = '' ): string {
	$a     = shortcode_atts( array( 'label' => 'In short:' ), $atts );
	$label = esc_html( $a['label'] );
	$body  = wp_kses_post( wpautop( do_shortcode( $content ) ) );

	return '<div class="pd-block-info" style="
		display:flex;gap:14px;background:#eff6ff;border-left:4px solid #3498db;
		border-radius:0 10px 10px 0;padding:16px 18px;margin:20px 0;
	">
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
		     stroke="#3498db" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
		     style="width:20px;height:20px;flex-shrink:0;margin-top:2px;">
			<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>
		</svg>
		<div style="font-size:14px;line-height:1.7;color:#1e3a5f;">
			' . ( $label ? '<strong style="color:#1a5fa8;">' . $label . '</strong> ' : '' ) . $body . '
		</div>
	</div>';
}

/* ── Alert / warning callout ────────────────────────────────────────────── */

add_shortcode( 'pd_alert', 'pd_shortcode_alert' );

function pd_shortcode_alert( $atts, $content = '' ): string {
	$a     = shortcode_atts( array(
		'label' => 'For research and educational use only.',
		'type'  => 'warning', // warning | danger | success
	), $atts );

	$colors = array(
		'warning' => array( 'bg' => '#fef2f2', 'border' => '#e53e3e', 'icon_stroke' => '#e53e3e', 'text' => '#7f1d1d', 'label_color' => '#b91c1c' ),
		'danger'  => array( 'bg' => '#fff7ed', 'border' => '#ea580c', 'icon_stroke' => '#ea580c', 'text' => '#7c2d12', 'label_color' => '#c2410c' ),
		'success' => array( 'bg' => '#f0fdf4', 'border' => '#16a34a', 'icon_stroke' => '#16a34a', 'text' => '#14532d', 'label_color' => '#15803d' ),
	);

	$c    = $colors[ $a['type'] ] ?? $colors['warning'];
	$body = wp_kses_post( wpautop( do_shortcode( $content ) ) );

	return '<div class="pd-block-alert" style="
		display:flex;gap:14px;background:' . $c['bg'] . ';border-left:4px solid ' . $c['border'] . ';
		border-radius:0 10px 10px 0;padding:16px 18px;margin:20px 0;
	">
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
		     stroke="' . $c['icon_stroke'] . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
		     style="width:20px;height:20px;flex-shrink:0;margin-top:2px;">
			<path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
			<line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
		</svg>
		<div style="font-size:13px;line-height:1.7;color:' . $c['text'] . ';">
			' . ( $a['label'] ? '<strong style="color:' . $c['label_color'] . ';">' . esc_html( $a['label'] ) . '</strong> ' : '' ) . $body . '
		</div>
	</div>';
}

/* ── Numbered steps ─────────────────────────────────────────────────────── */

add_shortcode( 'pd_steps', 'pd_shortcode_steps' );

/**
 * Parses numbered markdown-style lines:
 *   1. **Bold title.** Supporting description text.
 *   2. **Bold title.** Supporting description text.
 */
function pd_shortcode_steps( $atts, $content = '' ): string {
	// Normalise wpautop HTML (br, p tags) that WordPress adds before shortcode runs.
	$content = preg_replace( '/<br\s*\/?>\s*/i', "\n", $content );
	$content = preg_replace( '/<\/?p(?:\s[^>]*)?>[\s]*/i', "\n", $content );
	$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	// Normalise line endings, strip leading/trailing whitespace.
	$raw_lines = preg_split( '/\r?\n/', trim( $content ) );
	$steps     = array();

	foreach ( $raw_lines as $line ) {
		$line = trim( $line );
		if ( ! $line ) continue;

		// Match "N. **Title.** Description" or "N. **Title** Description"
		if ( preg_match( '/^\d+\.\s+\*\*(.+?)\*\*[.\s]*(.*)$/u', $line, $m ) ) {
			$steps[] = array(
				'title' => trim( $m[1], '. ' ),
				'body'  => trim( $m[2] ),
			);
		} elseif ( preg_match( '/^\d+\.\s+(.+)$/u', $line, $m ) ) {
			// Plain numbered line with no bold title.
			$steps[] = array( 'title' => '', 'body' => trim( $m[1] ) );
		}
	}

	if ( empty( $steps ) ) return '';

	$html = '<div class="pd-block-steps" style="margin:24px 0;display:flex;flex-direction:column;gap:10px;">';
	foreach ( $steps as $i => $step ) {
		$n = $i + 1;
		$html .= '<div style="display:flex;gap:16px;align-items:flex-start;background:#fff;
		                       border:1px solid #e2e8f0;border-radius:12px;padding:18px 20px;">
			<span style="
				flex-shrink:0;width:30px;height:30px;border-radius:50%;
				background:#1a7a4e;color:#fff;font-size:12px;font-weight:800;
				display:flex;align-items:center;justify-content:center;margin-top:1px;
			">' . $n . '</span>
			<div style="font-size:14px;line-height:1.75;color:#1e293b;">';

		if ( $step['title'] ) {
			$html .= '<strong style="color:#0f172a;">' . esc_html( $step['title'] ) . '</strong>';
			if ( $step['body'] ) {
				$html .= ' <span style="color:#475569;">' . esc_html( $step['body'] ) . '</span>';
			}
		} else {
			$html .= esc_html( $step['body'] );
		}

		$html .= '</div></div>';
	}
	$html .= '</div>';
	return $html;
}

/* ── Button-style resource links ────────────────────────────────────────── */

add_shortcode( 'pd_links', 'pd_shortcode_links' );

/**
 * Parses pipe-separated lines:  icon|url|Label text
 * Uses Lucide icon names (rendered inline via data-lucide on the frontend).
 * Falls back to a generic link icon when the icon name is unknown.
 *
 * Example:
 *   [pd_links]
 *   book-open|/how-to-reconstitute/|How to Reconstitute Peptides
 *   syringe|/syringe-guide/|Syringe & Measurement Guide
 *   [/pd_links]
 */
function pd_shortcode_links( $atts, $content = '' ): string {
	// Normalise wpautop HTML before parsing.
	$content = preg_replace( '/<br\s*\/?>\s*/i', "\n", $content );
	$content = preg_replace( '/<\/?p(?:\s[^>]*)?>[\s]*/i', "\n", $content );
	$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$raw_lines = preg_split( '/\r?\n/', trim( $content ) );
	$links     = array();

	foreach ( $raw_lines as $line ) {
		$line = trim( $line );
		if ( ! $line ) continue;
		$parts = array_map( 'trim', explode( '|', $line, 3 ) );
		if ( count( $parts ) >= 3 ) {
			$links[] = array( 'icon' => $parts[0], 'url' => $parts[1], 'label' => $parts[2] );
		} elseif ( count( $parts ) === 2 ) {
			$links[] = array( 'icon' => 'link', 'url' => $parts[0], 'label' => $parts[1] );
		}
	}

	if ( empty( $links ) ) return '';

	$html = '<div class="pd-block-links" style="display:flex;flex-wrap:wrap;gap:10px;margin:20px 0;">';
	foreach ( $links as $link ) {
		$html .= '<a href="' . esc_url( $link['url'] ) . '"
		            style="display:inline-flex;align-items:center;gap:7px;
		                   padding:8px 14px;border:1px solid #3498db;border-radius:8px;
		                   color:#3498db;font-size:13px;font-weight:600;text-decoration:none;
		                   background:#fff;transition:background .15s,color .15s;"
		            onmouseover="this.style.background=\'#eff6ff\'"
		            onmouseout="this.style.background=\'#fff\'">
			<i data-lucide="' . esc_attr( $link['icon'] ) . '" style="width:14px;height:14px;flex-shrink:0;"></i>
			' . esc_html( $link['label'] ) . '
		</a>';
	}
	$html .= '</div>';
	return $html;
}
