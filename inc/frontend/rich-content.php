<?php
/**
 * Rich content helpers — mobile-safe editor HTML.
 *
 * Pulls images out of paragraphs so text sits before/after a full-width
 * media block. Images never float beside body copy on the front end.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert simple [text](url) Markdown links in plain-text list items to HTML anchors.
 * Called before wp_kses_post() so the generated <a> tag survives sanitisation.
 *
 * @param string $text Raw item string (already esc_html'd).
 * @return string HTML with links expanded; everything else unchanged.
 */
function peptide_parse_markdown_links( $text ) {
	if ( ! is_string( $text ) || false === strpos( $text, '](' ) ) {
		return $text;
	}
	return preg_replace_callback(
		'/\[([^\]]+)\]\(([^)]+)\)/',
		static function ( $m ) {
			$label = esc_html( $m[1] );
			$url   = esc_url( trim( $m[2] ) );
			if ( ! $url ) {
				return esc_html( $m[0] );
			}
			return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
		},
		$text
	);
}

/**
 * Normalize rich HTML from the section builder.
 *
 * @param string $html Raw HTML.
 * @return string
 */
function peptide_sanitize_rich_html( $html ) {
	if ( ! is_string( $html ) || '' === trim( $html ) ) {
		return '';
	}

	// Strip inline floats (editor often sets style="float:right").
	$html = preg_replace_callback(
		'/\sstyle=(["\'])(.*?)\1/is',
		static function ( $matches ) {
			$style = preg_replace( '/\bfloat\s*:\s*[^;]+;?/i', '', $matches[2] );
			$style = preg_replace( '/\s*;\s*;+/', ';', $style );
			$style = trim( $style, " \t\n\r\0\x0B;" );
			if ( '' === $style ) {
				return '';
			}
			return ' style=' . $matches[1] . $style . $matches[1];
		},
		$html
	);

	if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
		return is_string( $html ) ? $html : '';
	}

	if ( ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}

	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$dom->loadHTML(
		'<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="pd-rich-root">' . $html . '</div></body></html>'
	);
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$root = $dom->getElementById( 'pd-rich-root' );
	if ( ! $root ) {
		return $html;
	}

	// Convert 2-column "text | image" tables into stacked blocks.
	peptide_unwrap_image_tables( $root );

	$xpath = new DOMXPath( $dom );
	$imgs  = $xpath->query( './/img', $root );
	if ( ! $imgs || 0 === $imgs->length ) {
		$out = '';
		foreach ( $root->childNodes as $child ) {
			$out .= $dom->saveHTML( $child );
		}
		return $out;
	}

	$targets = array();
	foreach ( $imgs as $img ) {
		if ( $img instanceof DOMElement ) {
			$targets[] = $img;
		}
	}

	foreach ( $targets as $img ) {
		$probe = $img->parentNode;
		while ( $probe && $probe instanceof DOMElement ) {
			if ( false !== strpos( ' ' . $probe->getAttribute( 'class' ) . ' ', ' pd-rich-media ' ) ) {
				continue 2;
			}
			$probe = $probe->parentNode;
		}
		peptide_extract_rich_image( $img );
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}

	return $out;
}

/**
 * Turn simple 2-cell tables (text + image) into stacked blocks.
 *
 * @param DOMElement $root Root wrapper.
 */
function peptide_unwrap_image_tables( DOMElement $root ) {
	$dom    = $root->ownerDocument;
	$tables = iterator_to_array( $root->getElementsByTagName( 'table' ) );

	foreach ( $tables as $table ) {
		if ( ! $table instanceof DOMElement ) {
			continue;
		}
		$rows = $table->getElementsByTagName( 'tr' );
		if ( 1 !== $rows->length ) {
			continue;
		}
		$cells = array();
		foreach ( $rows->item( 0 )->childNodes as $child ) {
			if ( $child instanceof DOMElement && in_array( strtolower( $child->nodeName ), array( 'td', 'th' ), true ) ) {
				$cells[] = $child;
			}
		}
		if ( 2 !== count( $cells ) ) {
			continue;
		}

		$img_cell  = null;
		$text_cell = null;
		foreach ( $cells as $cell ) {
			if ( $cell->getElementsByTagName( 'img' )->length > 0 ) {
				$img_cell = $cell;
			} else {
				$text_cell = $cell;
			}
		}
		if ( ! $img_cell || ! $text_cell ) {
			continue;
		}

		$parent = $table->parentNode;
		if ( ! $parent ) {
			continue;
		}

		$frag = $dom->createDocumentFragment();

		$text_html = '';
		foreach ( iterator_to_array( $text_cell->childNodes ) as $n ) {
			$text_html .= $dom->saveHTML( $n );
		}
		$text_html = trim( $text_html );
		if ( '' !== $text_html ) {
			$p = $dom->createElement( 'p' );
			peptide_append_html( $p, $text_html );
			$frag->appendChild( $p );
		}

		$figure = $dom->createElement( 'div' );
		$align  = 'none';
		foreach ( iterator_to_array( $img_cell->getElementsByTagName( 'img' ) ) as $cell_img ) {
			if ( $cell_img instanceof DOMElement ) {
				$align = peptide_get_img_alignment( $cell_img );
				peptide_clean_img_alignment( $cell_img );
			}
		}
		$figure->setAttribute( 'class', 'pd-rich-media pd-rich-media--' . $align );
		foreach ( iterator_to_array( $img_cell->childNodes ) as $n ) {
			$figure->appendChild( $n );
		}
		$frag->appendChild( $figure );

		$parent->insertBefore( $frag, $table );
		$parent->removeChild( $table );
	}
}

/**
 * @param DOMElement $el   Target element.
 * @param string     $html HTML to append.
 */
function peptide_append_html( DOMElement $el, $html ) {
	$tmp = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$tmp->loadHTML( '<!DOCTYPE html><html><body><div id="x">' . $html . '</div></body></html>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$x = $tmp->getElementById( 'x' );
	if ( ! $x ) {
		return;
	}
	foreach ( iterator_to_array( $x->childNodes ) as $child ) {
		$el->appendChild( $el->ownerDocument->importNode( $child, true ) );
	}
}

/**
 * Lift an <img> out of its paragraph: text before → full-width media → text after.
 *
 * @param DOMElement $img Image node.
 */
function peptide_extract_rich_image( DOMElement $img ) {
	$dom = $img->ownerDocument;
	if ( ! $dom ) {
		return;
	}

	$media = $img;
	$walk  = $img->parentNode;
	while ( $walk && $walk instanceof DOMElement ) {
		$name  = strtolower( $walk->nodeName );
		$class = ' ' . strtolower( $walk->getAttribute( 'class' ) ) . ' ';
		if ( 'figure' === $name || false !== strpos( $class, ' wp-caption ' ) || false !== strpos( $class, ' pd-rich-media ' ) ) {
			$media = $walk;
			break;
		}
		if ( 'a' === $name ) {
			$media = $walk;
			$walk  = $walk->parentNode;
			continue;
		}
		break;
	}

	$parent = $media->parentNode;
	if ( ! $parent || ! $parent->parentNode ) {
		return;
	}

	// Already wrapped — keep/refresh alignment modifier on the wrapper.
	if ( $parent instanceof DOMElement && false !== strpos( ' ' . $parent->getAttribute( 'class' ) . ' ', ' pd-rich-media ' ) ) {
		$align = peptide_get_img_alignment( $img );
		$class = preg_replace( '/\bpd-rich-media--(left|right|center|none)\b/', '', $parent->getAttribute( 'class' ) );
		$parent->setAttribute( 'class', trim( $class . ' pd-rich-media--' . $align ) );
		peptide_clean_img_alignment( $img );
		return;
	}

	$block_name = strtolower( $parent->nodeName );
	$align      = peptide_get_img_alignment( $img );
	$figure     = $dom->createElement( 'div' );
	$figure->setAttribute( 'class', 'pd-rich-media pd-rich-media--' . $align );
	peptide_clean_img_alignment( $img );

	// Standalone image: wrap in media block.
	if ( ! in_array( $block_name, array( 'p', 'div' ), true ) || 1 === $parent->childNodes->length ) {
		$parent->insertBefore( $figure, $media );
		$figure->appendChild( $media );
		return;
	}

	$before = array();
	$after  = array();
	$seen   = false;

	foreach ( iterator_to_array( $parent->childNodes ) as $child ) {
		if ( $child->isSameNode( $media ) || peptide_dom_contains( $child, $media ) ) {
			$seen = true;
			continue;
		}
		if ( $seen ) {
			$after[] = $child;
		} else {
			$before[] = $child;
		}
	}

	$grand = $parent->parentNode;

	if ( ! empty( $before ) ) {
		$p_before = $dom->createElement( 'div' === $block_name ? 'div' : 'p' );
		foreach ( $before as $node ) {
			$p_before->appendChild( $node );
		}
		if ( '' !== trim( $p_before->textContent ) ) {
			$grand->insertBefore( $p_before, $parent );
		}
	}

	$grand->insertBefore( $figure, $parent );
	$figure->appendChild( $media );

	if ( ! empty( $after ) ) {
		$p_after = $dom->createElement( 'div' === $block_name ? 'div' : 'p' );
		foreach ( $after as $node ) {
			$p_after->appendChild( $node );
		}
		if ( '' !== trim( $p_after->textContent ) ) {
			$grand->insertBefore( $p_after, $parent );
		}
	}

	$grand->removeChild( $parent );
}

/**
 * @param DOMNode $haystack Container.
 * @param DOMNode $needle   Node to find.
 * @return bool
 */
function peptide_dom_contains( DOMNode $haystack, DOMNode $needle ) {
	if ( $haystack->isSameNode( $needle ) ) {
		return true;
	}
	if ( ! $haystack->hasChildNodes() ) {
		return false;
	}
	foreach ( $haystack->childNodes as $child ) {
		if ( peptide_dom_contains( $child, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Read alignment from an image (class or align attribute).
 *
 * @param DOMElement $img Image element.
 * @return string left|right|center|none
 */
function peptide_get_img_alignment( DOMElement $img ) {
	$class = ' ' . strtolower( $img->getAttribute( 'class' ) ) . ' ';
	if ( false !== strpos( $class, ' alignleft ' ) ) {
		return 'left';
	}
	if ( false !== strpos( $class, ' alignright ' ) ) {
		return 'right';
	}
	if ( false !== strpos( $class, ' aligncenter ' ) ) {
		return 'center';
	}
	$align = strtolower( $img->getAttribute( 'align' ) );
	if ( in_array( $align, array( 'left', 'right', 'center' ), true ) ) {
		return $align;
	}
	return 'none';
}

/**
 * Strip float/align from the <img> itself (alignment lives on the wrapper).
 *
 * @param DOMElement $img Image element.
 */
function peptide_clean_img_alignment( DOMElement $img ) {
	$class = preg_replace( '/\balign(left|right|none|center)\b/i', '', $img->getAttribute( 'class' ) );
	$class = trim( preg_replace( '/\s+/', ' ', (string) $class ) . ' pd-rich-media-img' );
	$img->setAttribute( 'class', $class );
	foreach ( array( 'align', 'width', 'height' ) as $attr ) {
		if ( $img->hasAttribute( $attr ) ) {
			$img->removeAttribute( $attr );
		}
	}
	// Clear inline float/width that fight responsive layout.
	if ( $img->hasAttribute( 'style' ) ) {
		$style = $img->getAttribute( 'style' );
		$style = preg_replace( '/\bfloat\s*:\s*[^;]+;?/i', '', $style );
		$style = preg_replace( '/\bwidth\s*:\s*[^;]+;?/i', '', $style );
		$style = trim( $style, " \t;" );
		if ( '' === $style ) {
			$img->removeAttribute( 'style' );
		} else {
			$img->setAttribute( 'style', $style );
		}
	}
}
