<?php
/**
 * Section Types Configuration
 *
 * Slim set of content-based types. Generic title/description blocks
 * (supplies, how-this-works, steps, overview, disclaimer) all use
 * "Dosage Chart" — write lists and formatting in the rich editor.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Shared first field: optional TOC entry label. */
function peptide_toc_field() {
	return array(
		'key'         => 'toc_label',
		'label'       => 'TOC Label (leave blank to hide from the table of contents)',
		'type'        => 'text',
		'placeholder' => 'e.g. What Is 5-Amino-1MQ?',
	);
}

/** Shared Lucide icon picker for section titles. */
function peptide_icon_field( $default = 'file-text' ) {
	return array(
		'key'         => 'icon',
		'label'       => 'Section Icon',
		'type'        => 'icon_picker',
		'default'     => $default,
		'description' => 'Optional — leave as-is to use the default icon, or set to "none" to hide the icon entirely.',
	);
}

/**
 * Prepend TOC + icon fields to a section's field list.
 *
 * @param array  $fields       Extra fields after the shared ones.
 * @param string $icon_default Default Lucide icon name.
 * @return array
 */
function peptide_section_fields( array $fields, $icon_default = 'file-text' ) {
	return array_merge(
		array(
			peptide_toc_field(),
			peptide_icon_field( $icon_default ),
		),
		$fields
	);
}

function peptide_get_section_types() {
	return array(

		// ── Contents — flexible block builder ────────────────────────────────
		'content_block' => array(
			'label'       => 'Contents',
			'icon'        => 'dashicons-text-page',
			'context'     => 'all',
			'description' => 'Flexible content builder — compose titles, descriptions, lists, alerts, and images as individual blocks.',
			'fields'      => array(
			array(
				'key'         => 'title',
				'label'       => 'Section Title',
				'type'        => 'text',
				'placeholder' => 'e.g. How It Works',
				'description' => 'Optional — if left blank the section heading and icon are hidden on the frontend.',
			),
			peptide_toc_field(),
			peptide_icon_field( 'file-text' ),
				// Signals section-builder.js to render the dynamic blocks UI.
				array(
					'key'  => 'blocks',
					'type' => 'flexible_blocks',
				),
			),
		),

		// ── Cards — image + link grid (supplies / suppliers / similar) ────────
		'card_grid' => array(
			'label'       => 'Cards',
			'icon'        => 'dashicons-images-alt2',
			'context'     => 'all',
			'description' => 'Title, description, then a row of image cards with a shared button label (e.g. View Supplier) and per-card links.',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'         => 'title',
						'label'       => 'Title',
						'type'        => 'text',
						'placeholder' => 'e.g. Supplies Needed',
					),
					array(
						'key'         => 'content',
						'label'       => 'Description',
						'type'        => 'rich_textarea',
						'placeholder' => 'Plan based on protocol duration… Add bullet lists in the editor.',
					),
					array(
						'key'         => 'link_text',
						'label'       => 'Card Button Text (same on every card)',
						'type'        => 'text',
						'placeholder' => 'e.g. View Supplier',
					),
					array(
						'key'          => 'cards',
						'label'        => 'Cards',
						'type'         => 'repeatable_group',
						'group_fields' => array(
							array(
								'key'   => 'image_id',
								'label' => 'Image',
								'type'  => 'image',
							),
							array(
								'key'         => 'link',
								'label'       => 'Link URL',
								'type'        => 'text',
								'placeholder' => 'https://…',
							),
						),
					),
				),
				'shopping-cart'
			),
		),

		// ── Dosage Chart — dosage overview + optional callout ────────────────
		'article_section' => array(
			'label'       => 'Dosage Chart',
			'icon'        => 'dashicons-chart-bar',
			'context'     => 'all',
			'description' => 'Dosage overview: heading + rich description with optional related-pages callout.',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'     => 'heading_level',
						'label'   => 'Heading Level',
						'type'    => 'select',
						'options' => array(
							'h2' => 'H2 — Main section heading',
							'h3' => 'H3 — Sub-section heading',
							'h4' => 'H4 — Minor heading',
						),
						'default' => 'h2',
					),
					array(
						'key'         => 'title',
						'label'       => 'Heading Text (optional — leave blank to show no heading)',
						'type'        => 'text',
						'placeholder' => 'e.g. 5-Amino-1MQ Dosage Chart',
					),
					array(
						'key'         => 'content',
						'label'       => 'Description',
						'type'        => 'rich_textarea',
						'placeholder' => 'Write paragraphs, bullet lists, numbered steps, bold text, links, and inline citations…',
					),
					array(
						'key'         => 'callout_label',
						'label'       => 'Related Callout Label (optional)',
						'type'        => 'text',
						'placeholder' => 'e.g. Related dosage pages',
					),
					array(
						'key'         => 'callout_content',
						'label'       => 'Related Callout Content (optional)',
						'type'        => 'rich_textarea',
						'placeholder' => 'Links or notes about related pages…',
					),
				),
				'syringe'
			),
		),

		// ── Reconstitution Guide — banner + table ────────────────────────────
		'dosage_table' => array(
			'label'       => 'Reconstitution Guide',
			'icon'        => 'dashicons-admin-tools',
			'context'     => 'all',
			'description' => 'Blue banner (title + subtitle), table heading, dosage table, and footnote. Reuse for any similar dosing/reconstitution content.',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'         => 'title',
						'label'       => 'Banner Title',
						'type'        => 'text',
						'placeholder' => 'e.g. Dosing & Reconstitution Guide',
					),
					array(
						'key'         => 'subtitle',
						'label'       => 'Banner Subtitle',
						'type'        => 'text',
						'placeholder' => 'e.g. Subcutaneous, once or twice daily',
					),
					array(
						'key'         => 'table_title',
						'label'       => 'Table Title',
						'type'        => 'text',
						'placeholder' => 'e.g. Subcutaneous Protocol (2 mL = 5 mg/mL)',
					),
					array(
						'key'        => 'table',
						'label'      => 'Dosage Table',
						'type'       => 'table',
						'table_cols' => array( 'Phase', 'Daily Dose (mg)', 'Units (per injection) (mL)' ),
					),
					array(
						'key'         => 'description',
						'label'       => 'Body Text (shown below the table)',
						'type'        => 'rich_textarea',
						'placeholder' => 'e.g. Frequency: Inject once or twice daily… Then reconstitution steps…',
					),
					array(
						'key'         => 'footnote',
						'label'       => 'Important Note (info box at bottom)',
						'type'        => 'rich_textarea',
						'placeholder' => 'e.g. Important: This guide is for educational purposes only and is not medical advice.',
					),
				),
				'flask-conical'
			),
		),

		// ── Related Links ────────────────────────────────────────────────────
		'related_links' => array(
			'label'       => 'Related Links',
			'icon'        => 'dashicons-admin-links',
			'context'     => 'all',
			'description' => 'Grouped link cards for cross-linking protocols and guides.',
			'fields'      => peptide_section_fields(
				array(
					array( 'key' => 'title', 'label' => 'Section Title',         'type' => 'text',          'placeholder' => 'e.g. Related Protocols and Guides' ),
					array( 'key' => 'intro', 'label' => 'Intro Text (optional)', 'type' => 'rich_textarea',  'placeholder' => 'Explore available research context and practical guides.' ),
					array(
						'key'          => 'groups',
						'label'        => 'Link Groups',
						'type'         => 'repeatable_group',
						'group_fields' => array(
							array( 'key' => 'group_label', 'label' => 'Group Heading', 'type' => 'text',     'placeholder' => 'e.g. Matching dosage protocols' ),
							array( 'key' => 'links',       'label' => 'Links (Label|URL per line)', 'type' => 'textarea', 'placeholder' => "5-Amino-1MQ 10mg Vial Protocol|https://…\n5-Amino-1MQ 50mg Vial Protocol|https://…" ),
						),
					),
				),
				'link-2'
			),
		),

		// ── References ───────────────────────────────────────────────────────
		'references' => array(
			'label'       => 'References',
			'icon'        => 'dashicons-book-alt',
			'context'     => 'all',
			'description' => 'Reference cards with name, info, and a shared View Source button label.',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'         => 'title',
						'label'       => 'Title',
						'type'        => 'text',
						'placeholder' => 'e.g. References',
					),
					array(
						'key'         => 'link_text',
						'label'       => 'View Source Button Text (same on every reference)',
						'type'        => 'text',
						'placeholder' => 'e.g. View Source',
					),
					array(
						'key'          => 'references',
						'label'        => 'References',
						'type'         => 'repeatable_group',
						'group_fields' => array(
							array(
								'key'         => 'name',
								'label'       => 'Name',
								'type'        => 'text',
								'placeholder' => 'e.g. Nature Medicine (2014)',
							),
							array(
								'key'         => 'info',
								'label'       => 'Info',
								'type'        => 'text',
								'placeholder' => 'e.g. Nicotinamide N-methyltransferase knockdown protects against diet-induced obesity',
							),
							array(
								'key'         => 'link',
								'label'       => 'Link URL',
								'type'        => 'text',
								'placeholder' => 'https://…',
							),
						),
					),
				),
				'quote'
			),
		),

		// ── Titration Phases ─────────────────────────────────────────────────
		'titration_phases' => array(
			'label'       => 'Titration Phases',
			'icon'        => 'dashicons-chart-line',
			'context'     => 'protocol',
			'description' => 'Week-by-week phase cards with dose and draw amounts.',
			'fields'      => peptide_section_fields(
				array(
					array( 'key' => 'title',       'label' => 'Section Title', 'type' => 'text',          'placeholder' => 'e.g. Standard / Gradual Approach' ),
					array( 'key' => 'description', 'label' => 'Description',   'type' => 'rich_textarea', 'placeholder' => 'Explain this titration approach…' ),
					array(
						'key'          => 'phases',
						'label'        => 'Phase Cards',
						'type'         => 'repeatable_group',
						'group_fields' => array(
							array( 'key' => 'label', 'label' => 'Phase Label', 'type' => 'text', 'placeholder' => 'e.g. Weeks 1–4' ),
							array( 'key' => 'dose',  'label' => 'Dose',        'type' => 'text', 'placeholder' => 'e.g. 0.5 mg / week' ),
							array( 'key' => 'draw',  'label' => 'Draw Info',   'type' => 'text', 'placeholder' => 'e.g. Draw 10 Units (0.10 mL)' ),
						),
					),
				),
				'trending-up'
			),
		),

		// ── Storage Instructions ─────────────────────────────────────────────
		'two_column_cards' => array(
			'label'       => 'Storage Instructions',
			'icon'        => 'dashicons-layout',
			'context'     => 'protocol',
			'description' => 'Two side-by-side cards — e.g. lyophilized powder vs reconstituted solution.',
			'fields'      => peptide_section_fields(
				array(
					array( 'key' => 'title',       'label' => 'Section Title', 'type' => 'text',          'placeholder' => 'e.g. Storage Instructions' ),
					array( 'key' => 'card1_label', 'label' => 'Card 1 Label',  'type' => 'text',          'placeholder' => 'e.g. Lyophilized Powder' ),
					array( 'key' => 'card1_body',  'label' => 'Card 1 Body',   'type' => 'rich_textarea', 'placeholder' => 'e.g. Store in a freezer at −20 °C…' ),
					array( 'key' => 'card2_label', 'label' => 'Card 2 Label',  'type' => 'text',          'placeholder' => 'e.g. Reconstituted Solution' ),
					array( 'key' => 'card2_body',  'label' => 'Card 2 Body',   'type' => 'rich_textarea', 'placeholder' => 'e.g. Refrigerate between 2 °C–8 °C; use within 28 days…' ),
				),
				'layout'
			),
		),

		// ── Benefits & Side Effects ──────────────────────────────────────────
		'benefits_side_effects' => array(
			'label'       => 'Benefits & Side Effects',
			'icon'        => 'dashicons-heart',
			'context'     => 'protocol',
			'description' => 'Two columns: potential benefits and possible side effects.',
			'fields'      => peptide_section_fields(
				array(
					array( 'key' => 'title',           'label' => 'Section Title',              'type' => 'text',            'placeholder' => 'e.g. Potential Benefits & Side Effects' ),
					array( 'key' => 'intro',           'label' => 'Intro Text (optional)',      'type' => 'rich_textarea',   'placeholder' => 'Observations from preclinical and clinical literature.' ),
					array( 'key' => 'benefits_header', 'label' => 'Benefits Card Title',        'type' => 'text',            'placeholder' => 'e.g. Potential Benefits' ),
					array( 'key' => 'benefits',        'label' => 'Benefits (one per row)',     'type' => 'repeatable_text', 'placeholder' => 'e.g. Supports reduction in fat mass…' ),
					array( 'key' => 'effects_header',  'label' => 'Side Effects Card Title',    'type' => 'text',            'placeholder' => 'e.g. Possible Side Effects' ),
					array( 'key' => 'side_effects',    'label' => 'Side Effects (one per row)', 'type' => 'repeatable_text', 'placeholder' => 'e.g. Mild injection-site reactions.' ),
				),
				'scale'
			),
		),

		// ── Dosage Calculator ────────────────────────────────────────────────
		'calculator' => array(
			'label'       => 'Dosage Calculator',
			'icon'        => 'dashicons-calculator',
			'context'     => 'all',
			'description' => 'Interactive peptide dosage calculator: reconstitution, draw volume, and syringe visualisation. Pre-fill with protocol-specific defaults.',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'         => 'title',
						'label'       => 'Section Title (optional)',
						'type'        => 'text',
						'placeholder' => 'e.g. Dosage Calculator',
					),
					array(
						'key'         => 'intro',
						'label'       => 'Intro Text (optional)',
						'type'        => 'rich_textarea',
						'placeholder' => 'Pre-fill the calculator with the values from this protocol and adjust as needed.',
					),
					array(
						'key'         => 'default_peptide_mg',
						'label'       => 'Default Vial Size (mg)',
						'type'        => 'text',
						'placeholder' => '10',
					),
					array(
						'key'         => 'default_water_ml',
						'label'       => 'Default Water Volume (mL)',
						'type'        => 'text',
						'placeholder' => '2',
					),
					array(
						'key'         => 'default_dose',
						'label'       => 'Default Target Dose (mcg)',
						'type'        => 'text',
						'placeholder' => '250',
					),
				),
				'calculator'
			),
		),

		// ── Important Notes ──────────────────────────────────────────────────
		'warning_box' => array(
			'label'       => 'Important Notes',
			'icon'        => 'dashicons-warning',
			'context'     => 'all',
			'description' => 'Cream info callout: note heading + rich contents (educational disclaimer style).',
			'fields'      => peptide_section_fields(
				array(
					array(
						'key'         => 'title',
						'label'       => 'Note Heading',
						'type'        => 'text',
						'placeholder' => 'e.g. Important Note',
					),
					array(
						'key'         => 'content',
						'label'       => 'Note Contents',
						'type'        => 'rich_textarea',
						'placeholder' => 'e.g. This content is intended for therapeutic educational purposes only…',
					),
				),
				'info'
			),
		),

	);
}
