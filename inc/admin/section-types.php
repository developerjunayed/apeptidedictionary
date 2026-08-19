<?php
/**
 * Section Types Configuration
 *
 * Field types:
 *   text             – single-line input
 *   rich_textarea    – full TinyMCE editor (bold, links, lists, inline citations)
 *   textarea         – plain multi-line (for structured data like "Label|URL" format)
 *   repeatable_text  – list of plain text rows (e.g. bullet items, numbered steps)
 *   repeatable_group – list of grouped sub-fields
 *   table            – grid of text cells with editable column headers
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function peptide_get_section_types() {
	return array(

		// ── 1. Overview + Bullets ─────────────────────────────────────────────
		// The "Dosage Chart" opening section. Contains intro text, bullet list,
		// second paragraph with inline citations, and the Related Research callout
		// — all in one block, matching the structure seen on peptidedosages.com.
		'overview_bullets' => array(
			'label'       => 'Overview + Bullets (Dosage Chart)',
			'icon'        => 'dashicons-list-view',
			'description' => 'Main dosage-chart intro: title, opening paragraph, bullet list, a second paragraph with inline citations, and an optional "Related research" callout box — all inside one section.',
			'fields'      => array(
				array(
					'key'         => 'title',
					'label'       => 'Section Title',
					'type'        => 'text',
					'placeholder' => 'e.g. BPC-157 + TB-500 Dosage Chart',
				),
				array(
					'key'         => 'intro',
					'label'       => 'Opening Paragraph',
					'type'        => 'rich_textarea',
					'placeholder' => 'e.g. The BPC-157 + TB-500 peptide blend is dosed at 250 mcg daily…',
				),
				array(
					'key'         => 'bullets',
					'label'       => 'Bullet Items',
					'type'        => 'repeatable_text',
					'placeholder' => 'e.g. Reconstitute: Add 2.0 mL bacteriostatic water → 5 mg/mL.',
				),
				array(
					'key'         => 'body_text',
					'label'       => 'Body Paragraph (with inline citations)',
					'type'        => 'rich_textarea',
					'placeholder' => 'e.g. This synergistic blend combines… BPC-157 promotes angiogenesis<sup><a href="#">[1]</a></sup>…',
				),
				// ── Related Research Callout (inline, not a separate section) ──
				array(
					'key'         => 'research_label',
					'label'       => 'Research Box Label',
					'type'        => 'text',
					'placeholder' => 'Related research:',
				),
				array(
					'key'         => 'research_body',
					'label'       => 'Research Box Body (use bold + links)',
					'type'        => 'rich_textarea',
					'placeholder' => 'For compound evidence, read <a href="#">BPC-157 Peptide</a>, and <a href="#">TB-500 Peptide</a>.',
				),
				array(
					'key'         => 'research_disclaimer',
					'label'       => 'Research Box Disclaimer (optional)',
					'type'        => 'text',
					'placeholder' => 'These links are comparisons only; compounds are not interchangeable.',
				),
			),
		),

		// ── 2. Dosage Table ───────────────────────────────────────────────────
		'dosage_table' => array(
			'label'       => 'Dosage Table',
			'icon'        => 'dashicons-grid-view',
			'description' => 'Title, intro text, a data table, and an optional footnote. Use for reference-conversion or reconstitution tables.',
			'fields'      => array(
				array( 'key' => 'title',       'label' => 'Section Title',             'type' => 'text',         'placeholder' => 'e.g. Subcutaneous Protocol (2 mL = 5 mg/mL)' ),
				array( 'key' => 'description', 'label' => 'Description / Intro',       'type' => 'rich_textarea','placeholder' => 'Short explanation above the table…' ),
				array(
					'key'        => 'table',
					'label'      => 'Table Data',
					'type'       => 'table',
					'table_cols' => array( 'Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5' ),
				),
				array( 'key' => 'footnote', 'label' => 'Footnote / Info Note', 'type' => 'text', 'placeholder' => 'Optional note shown below the table…' ),
			),
		),

		// ── 3. Reconstitution Box ─────────────────────────────────────────────
		'reconstitution_box' => array(
			'label'       => 'Reconstitution Box',
			'icon'        => 'dashicons-admin-tools',
			'description' => 'Title, dosage table, frequency note, and numbered reconstitution steps. The all-in-one box for a single reconstitution scenario.',
			'fields'      => array(
				array( 'key' => 'title',       'label' => 'Section Title',           'type' => 'text',         'placeholder' => 'e.g. Standard / Gradual Approach (3 mL reconstitution)' ),
				array( 'key' => 'subtitle',    'label' => 'Concentration Subtitle',  'type' => 'text',         'placeholder' => 'e.g. Concentration after reconstitution: 5 mg/mL' ),
				array( 'key' => 'description', 'label' => 'Description / Intro',     'type' => 'rich_textarea','placeholder' => 'Short intro before the table…' ),
				array(
					'key'        => 'table',
					'label'      => 'Dosage Table',
					'type'       => 'table',
					'table_cols' => array( 'Phase / Week', 'Daily Dose', 'Units (mL)' ),
				),
				array( 'key' => 'frequency',            'label' => 'Frequency Note',        'type' => 'rich_textarea','placeholder' => 'Inject once daily subcutaneously, preferably in the morning…' ),
				array( 'key' => 'reconstitution_steps', 'label' => 'Reconstitution Steps',  'type' => 'repeatable_text','placeholder' => 'e.g. Draw 3.0 mL bacteriostatic water with a sterile syringe.' ),
				array( 'key' => 'syringe_math',         'label' => 'Syringe Math Items',    'type' => 'repeatable_text','placeholder' => 'e.g. 10 units (0.10 mL) = 200 mcg AOD + 100 mcg CJC' ),
				array( 'key' => 'info_note',            'label' => 'Info Note (optional)',  'type' => 'text',        'placeholder' => 'e.g. Solution should be clear; do not shake.' ),
			),
		),

		// ── 4. Titration Phases ───────────────────────────────────────────────
		'titration_phases' => array(
			'label'       => 'Titration Phases',
			'icon'        => 'dashicons-chart-line',
			'description' => 'Title, description, and phase cards (e.g. Weeks 1–4 / Weeks 5–8). Use for gradual or aggressive escalation protocols.',
			'fields'      => array(
				array( 'key' => 'title',       'label' => 'Section Title', 'type' => 'text',         'placeholder' => 'e.g. Standard / Gradual Approach' ),
				array( 'key' => 'description', 'label' => 'Description',   'type' => 'rich_textarea','placeholder' => 'Explain this titration approach…' ),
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
		),

		// ── 5. Supplies Needed ────────────────────────────────────────────────
		'supplies_grid' => array(
			'label'       => 'Supplies Needed',
			'icon'        => 'dashicons-cart',
			'description' => 'Title and a list of supply items. Use for listing required vials, syringes, water, and swabs.',
			'fields'      => array(
				array( 'key' => 'title', 'label' => 'Section Title', 'type' => 'text',            'placeholder' => 'e.g. Supplies Needed' ),
				array( 'key' => 'intro', 'label' => 'Intro Text',    'type' => 'rich_textarea',   'placeholder' => 'Plan based on an 8–16 week daily protocol…' ),
				array( 'key' => 'items', 'label' => 'Supply Items',  'type' => 'repeatable_text', 'placeholder' => 'e.g. Peptide Blend Vials (12 mg each): 4 vials for 8 weeks' ),
			),
		),

		// ── 6. Text Block ─────────────────────────────────────────────────────
		'text_block' => array(
			'label'       => 'Text Block',
			'icon'        => 'dashicons-text-page',
			'description' => 'Heading + rich body text. Use for How This Works, Lifestyle Factors, Injection Technique, etc.',
			'fields'      => array(
				array( 'key' => 'title',   'label' => 'Section Title', 'type' => 'text',         'placeholder' => 'e.g. How This Works' ),
				array( 'key' => 'content', 'label' => 'Content',       'type' => 'rich_textarea','placeholder' => 'Write the body text with links, bold text, and lists…' ),
			),
		),

		// ── 7. Numbered Steps ─────────────────────────────────────────────────
		'numbered_steps' => array(
			'label'       => 'Numbered Steps',
			'icon'        => 'dashicons-editor-ol',
			'description' => 'Title, optional intro, then an ordered list of steps. Use for Dosing Protocol or Injection Procedure.',
			'fields'      => array(
				array( 'key' => 'title',       'label' => 'Section Title',                 'type' => 'text',            'placeholder' => 'e.g. Dosing Protocol' ),
				array( 'key' => 'description', 'label' => 'Description (optional)',         'type' => 'rich_textarea',   'placeholder' => 'Optional intro before the steps…' ),
				array( 'key' => 'steps',       'label' => 'Steps (one per row)',            'type' => 'repeatable_text', 'placeholder' => 'e.g. Sanitize the rubber septum with a fresh alcohol wipe.' ),
			),
		),

		// ── 8. Key-Value List ─────────────────────────────────────────────────
		'key_value_list' => array(
			'label'       => 'Key–Value List',
			'icon'        => 'dashicons-editor-ul',
			'description' => 'Title and label: value pairs in a clean summary card. Use for Protocol Overview, Dosing Protocol summary, or Storage summary.',
			'fields'      => array(
				array( 'key' => 'title', 'label' => 'Section Title', 'type' => 'text', 'placeholder' => 'e.g. Protocol Overview' ),
				array( 'key' => 'intro', 'label' => 'Intro Text (optional)', 'type' => 'rich_textarea', 'placeholder' => 'Concise summary of the regimen…' ),
				array(
					'key'          => 'pairs',
					'label'        => 'Key–Value Pairs',
					'type'         => 'repeatable_group',
					'group_fields' => array(
						array( 'key' => 'key',   'label' => 'Key',   'type' => 'text', 'placeholder' => 'e.g. Goal' ),
						array( 'key' => 'value', 'label' => 'Value', 'type' => 'text', 'placeholder' => 'e.g. Support metabolic efficiency through NNMT inhibition.' ),
					),
				),
			),
		),

		// ── 9. Two-Column Cards ───────────────────────────────────────────────
		'two_column_cards' => array(
			'label'       => 'Two-Column Info Cards',
			'icon'        => 'dashicons-layout',
			'description' => 'Title and two side-by-side cards, each with a label and rich body text. Use for Storage Instructions.',
			'fields'      => array(
				array( 'key' => 'title',       'label' => 'Section Title', 'type' => 'text',         'placeholder' => 'e.g. Storage Instructions' ),
				array( 'key' => 'card1_label', 'label' => 'Card 1 Label',  'type' => 'text',         'placeholder' => 'e.g. Lyophilized Powder' ),
				array( 'key' => 'card1_body',  'label' => 'Card 1 Body',   'type' => 'rich_textarea','placeholder' => 'e.g. Store in a freezer at −20 °C (−4 °F)…' ),
				array( 'key' => 'card2_label', 'label' => 'Card 2 Label',  'type' => 'text',         'placeholder' => 'e.g. Reconstituted Solution' ),
				array( 'key' => 'card2_body',  'label' => 'Card 2 Body',   'type' => 'rich_textarea','placeholder' => 'e.g. Refrigerate between 2 °C–8 °C; use within 28 days…' ),
			),
		),

		// ── 10. Benefits & Side Effects ───────────────────────────────────────
		'benefits_side_effects' => array(
			'label'       => 'Benefits & Side Effects',
			'icon'        => 'dashicons-heart',
			'description' => 'Title, then two columns: a green benefits list and a red side-effects list.',
			'fields'      => array(
				array( 'key' => 'title',           'label' => 'Section Title',           'type' => 'text',            'placeholder' => 'e.g. Potential Benefits & Side Effects' ),
				array( 'key' => 'intro',           'label' => 'Intro Text (optional)',   'type' => 'rich_textarea',   'placeholder' => 'Observations from preclinical and clinical literature.' ),
				array( 'key' => 'benefits_header', 'label' => 'Benefits Card Title',     'type' => 'text',            'placeholder' => 'e.g. Potential Benefits' ),
				array( 'key' => 'benefits',        'label' => 'Benefits (one per row)',  'type' => 'repeatable_text', 'placeholder' => 'e.g. Supports reduction in fat mass and enhancement of lipolysis[1][5].' ),
				array( 'key' => 'effects_header',  'label' => 'Side Effects Card Title', 'type' => 'text',            'placeholder' => 'e.g. Possible Side Effects' ),
				array( 'key' => 'side_effects',    'label' => 'Side Effects (one per row)', 'type' => 'repeatable_text', 'placeholder' => 'e.g. Mild injection-site reactions (redness, itching).' ),
			),
		),

		// ── 11. Warning Box ───────────────────────────────────────────────────
		'warning_box' => array(
			'label'       => 'Warning Box',
			'icon'        => 'dashicons-warning',
			'description' => 'Amber warning box with a header and bullet list. Use for Important Notes, critical safety warnings.',
			'fields'      => array(
				array( 'key' => 'title',  'label' => 'Section Title',   'type' => 'text',            'placeholder' => 'e.g. Important Notes' ),
				array( 'key' => 'header', 'label' => 'Warning Header',  'type' => 'text',            'placeholder' => 'e.g. Practical considerations for consistency and safety.' ),
				array( 'key' => 'items',  'label' => 'Warning Items',   'type' => 'repeatable_text', 'placeholder' => 'e.g. Use new sterile insulin syringes for each injection.' ),
			),
		),

		// ── 12. Disclaimer Note ───────────────────────────────────────────────
		'disclaimer_note' => array(
			'label'       => 'Disclaimer Note',
			'icon'        => 'dashicons-info',
			'description' => 'A single gray information box for legal/academic disclaimers.',
			'fields'      => array(
				array( 'key' => 'title',   'label' => 'Section Title',   'type' => 'text',         'placeholder' => 'e.g. Important Note' ),
				array( 'key' => 'content', 'label' => 'Disclaimer Text', 'type' => 'rich_textarea','placeholder' => 'This content is intended for educational purposes only and does not constitute medical advice…' ),
			),
		),

		// ── 13. References ────────────────────────────────────────────────────
		'references' => array(
			'label'       => 'References',
			'icon'        => 'dashicons-book-alt',
			'description' => 'Numbered list of academic references. Each item is plain text.',
			'fields'      => array(
				array( 'key' => 'title', 'label' => 'Section Title', 'type' => 'text',            'placeholder' => 'e.g. References' ),
				array( 'key' => 'items', 'label' => 'References',    'type' => 'repeatable_text', 'placeholder' => 'e.g. Jastreboff AM, et al. N Engl J Med. 2023;389(6):514–526.' ),
			),
		),

		// ── 14. Related Links ─────────────────────────────────────────────────
		'related_links' => array(
			'label'       => 'Related Links',
			'icon'        => 'dashicons-admin-links',
			'description' => 'Title, optional intro, and grouped link cards. Use at the bottom of a page for cross-linking.',
			'fields'      => array(
				array( 'key' => 'title', 'label' => 'Section Title',         'type' => 'text',         'placeholder' => 'e.g. Related Research, Protocols, and Guides' ),
				array( 'key' => 'intro', 'label' => 'Intro Text (optional)', 'type' => 'rich_textarea','placeholder' => 'Explore available research context, protocol variants, and practical guides.' ),
				array(
					'key'          => 'groups',
					'label'        => 'Link Groups',
					'type'         => 'repeatable_group',
					'group_fields' => array(
						array( 'key' => 'group_label', 'label' => 'Group Heading',  'type' => 'text',    'placeholder' => 'e.g. Research overview' ),
						// Plain textarea — structured "Label|URL" data, not rich text.
						array( 'key' => 'links', 'label' => 'Links (one per line: Label|URL)', 'type' => 'textarea', 'placeholder' => "BPC-157 Research Overview|https://…\nTB-500 50mg Vial Protocol|https://…" ),
					),
				),
			),
		),

	);
}
