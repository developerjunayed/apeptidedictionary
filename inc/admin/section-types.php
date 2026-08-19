<?php
/**
 * Section Types Configuration
 *
 * Each type has an optional 'context' key:
 *   'protocol' – shown only on peptide_protocol / peptide_blend / peptide_stack editors
 *   'peptide'  – shown only on the peptide CPT editor
 *   'all'      – shown on every supported post type (default when key is absent)
 *
 * Every section type begins with a 'toc_label' text field.
 * If filled, the section appears in the on-page Table of Contents with that label.
 * Leave blank to hide the section from the TOC.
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

function peptide_get_section_types() {
	return array(

		// ════════════════════════════════════════════════════════════════════════
		// SHARED — context: 'all'
		// ════════════════════════════════════════════════════════════════════════

		'article_section' => array(
			'label'       => 'Title + Description',
			'icon'        => 'dashicons-text-page',
			'context'     => 'all',
			'description' => 'Heading (H2/H3/H4) + rich-text description. Use the editor toolbar to add bullets, bold, links, and inline citations. Stack as many as needed.',
			'fields'      => array(
				peptide_toc_field(),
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
					'placeholder' => 'e.g. What Is 5-Amino-1MQ?',
				),
				array(
					'key'         => 'content',
					'label'       => 'Description',
					'type'        => 'rich_textarea',
					'placeholder' => 'Write paragraphs, bullet lists, bold text, links, and inline citations…',
				),
				array(
					'key'         => 'callout_label',
					'label'       => 'Callout Label (optional — leave blank to hide the callout box)',
					'type'        => 'text',
					'placeholder' => 'e.g. Related dosage pages:',
				),
				array(
					'key'         => 'callout_content',
					'label'       => 'Callout Body',
					'type'        => 'rich_textarea',
					'placeholder' => 'e.g. For vial-specific concentration examples, see <a href="…">5-Amino-1MQ (10 mg Vial) Dosage Protocol</a>…',
				),
			),
		),

		'dosage_table' => array(
			'label'       => 'Table',
			'icon'        => 'dashicons-grid-view',
			'context'     => 'all',
			'description' => 'Title, intro text, a data table, and an optional footnote.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',       'label' => 'Section Title',       'type' => 'text',          'placeholder' => 'e.g. Evidence-Graded Overview' ),
				array( 'key' => 'description', 'label' => 'Description / Intro', 'type' => 'rich_textarea', 'placeholder' => 'Short explanation above the table…' ),
				array(
					'key'        => 'table',
					'label'      => 'Table Data',
					'type'       => 'table',
					'table_cols' => array( 'Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5' ),
				),
				array( 'key' => 'footnote', 'label' => 'Footnote / Info Note', 'type' => 'text', 'placeholder' => 'Optional note shown below the table…' ),
			),
		),

		'related_links' => array(
			'label'       => 'Related Links',
			'icon'        => 'dashicons-admin-links',
			'context'     => 'all',
			'description' => 'Title, optional intro, and grouped link cards.',
			'fields'      => array(
				peptide_toc_field(),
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
		),

		'references' => array(
			'label'       => 'References',
			'icon'        => 'dashicons-book-alt',
			'context'     => 'all',
			'description' => 'Numbered list of academic references.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title', 'label' => 'Section Title', 'type' => 'text',            'placeholder' => 'e.g. References' ),
				array( 'key' => 'items', 'label' => 'References',    'type' => 'repeatable_text', 'placeholder' => 'e.g. Neelakantan H, et al. Biochemical Pharmacology. 2018;147:141–152.' ),
			),
		),

		// ════════════════════════════════════════════════════════════════════════
		// PROTOCOL-ONLY — context: 'protocol'
		// ════════════════════════════════════════════════════════════════════════

		'overview_bullets' => array(
			'label'       => 'Overview + Bullets (Dosage Chart)',
			'icon'        => 'dashicons-list-view',
			'context'     => 'protocol',
			'description' => 'Main dosage-chart intro: title, opening paragraph, bullet list, body paragraph with inline citations, and optional "Related research" callout.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',               'label' => 'Section Title',                     'type' => 'text',            'placeholder' => 'e.g. BPC-157 + TB-500 Dosage Chart' ),
				array( 'key' => 'intro',               'label' => 'Opening Paragraph',                 'type' => 'rich_textarea',   'placeholder' => 'e.g. The BPC-157 + TB-500 peptide blend is dosed at 250 mcg daily…' ),
				array( 'key' => 'bullets',             'label' => 'Bullet Items',                      'type' => 'repeatable_text', 'placeholder' => 'e.g. Reconstitute: Add 2.0 mL bacteriostatic water → 5 mg/mL.' ),
				array( 'key' => 'body_text',           'label' => 'Body Paragraph (inline citations)', 'type' => 'rich_textarea',   'placeholder' => 'e.g. BPC-157 promotes angiogenesis<sup><a href="#">[1]</a></sup>…' ),
				array( 'key' => 'research_label',      'label' => 'Research Box Label',                'type' => 'text',            'placeholder' => 'Related research:' ),
				array( 'key' => 'research_body',       'label' => 'Research Box Body',                 'type' => 'rich_textarea',   'placeholder' => 'For compound evidence, read <a href="#">BPC-157 Peptide</a>…' ),
				array( 'key' => 'research_disclaimer', 'label' => 'Research Box Disclaimer',           'type' => 'text',            'placeholder' => 'These links are comparisons only; compounds are not interchangeable.' ),
			),
		),

		'reconstitution_box' => array(
			'label'       => 'Reconstitution Box',
			'icon'        => 'dashicons-admin-tools',
			'context'     => 'protocol',
			'description' => 'Title, dosage table, frequency note, and numbered reconstitution steps.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',                'label' => 'Section Title',          'type' => 'text',            'placeholder' => 'e.g. Standard / Gradual Approach (3 mL reconstitution)' ),
				array( 'key' => 'subtitle',             'label' => 'Concentration Subtitle', 'type' => 'text',            'placeholder' => 'e.g. Concentration after reconstitution: 5 mg/mL' ),
				array( 'key' => 'description',          'label' => 'Description / Intro',    'type' => 'rich_textarea',   'placeholder' => 'Short intro before the table…' ),
				array( 'key' => 'table',                'label' => 'Dosage Table',           'type' => 'table',           'table_cols' => array( 'Phase / Week', 'Daily Dose', 'Units (mL)' ) ),
				array( 'key' => 'frequency',            'label' => 'Frequency Note',         'type' => 'rich_textarea',   'placeholder' => 'Inject once daily subcutaneously…' ),
				array( 'key' => 'reconstitution_steps', 'label' => 'Reconstitution Steps',   'type' => 'repeatable_text', 'placeholder' => 'e.g. Draw 3.0 mL bacteriostatic water with a sterile syringe.' ),
				array( 'key' => 'syringe_math',         'label' => 'Syringe Math Items',     'type' => 'repeatable_text', 'placeholder' => 'e.g. 10 units (0.10 mL) = 200 mcg AOD + 100 mcg CJC' ),
				array( 'key' => 'info_note',            'label' => 'Info Note (optional)',   'type' => 'text',            'placeholder' => 'e.g. Solution should be clear; do not shake.' ),
			),
		),

		'titration_phases' => array(
			'label'       => 'Titration Phases',
			'icon'        => 'dashicons-chart-line',
			'context'     => 'protocol',
			'description' => 'Title, description, and phase cards (e.g. Weeks 1–4 / Weeks 5–8).',
			'fields'      => array(
				peptide_toc_field(),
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
		),

		'supplies_grid' => array(
			'label'       => 'Supplies Needed',
			'icon'        => 'dashicons-cart',
			'context'     => 'protocol',
			'description' => 'Title and a list of supply items.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title', 'label' => 'Section Title', 'type' => 'text',            'placeholder' => 'e.g. Supplies Needed' ),
				array( 'key' => 'intro', 'label' => 'Intro Text',    'type' => 'rich_textarea',   'placeholder' => 'Plan based on an 8–16 week daily protocol…' ),
				array( 'key' => 'items', 'label' => 'Supply Items',  'type' => 'repeatable_text', 'placeholder' => 'e.g. Peptide Blend Vials (12 mg each): 4 vials for 8 weeks' ),
			),
		),

		'text_block' => array(
			'label'       => 'Text Block',
			'icon'        => 'dashicons-align-left',
			'context'     => 'protocol',
			'description' => 'Heading + rich body text. Use for How This Works, Lifestyle Factors, etc.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',   'label' => 'Section Title', 'type' => 'text',          'placeholder' => 'e.g. How This Works' ),
				array( 'key' => 'content', 'label' => 'Content',       'type' => 'rich_textarea', 'placeholder' => 'Write the body text with links, bold text, and lists…' ),
			),
		),

		'numbered_steps' => array(
			'label'       => 'Numbered Steps',
			'icon'        => 'dashicons-editor-ol',
			'context'     => 'protocol',
			'description' => 'Title, optional intro, then an ordered list of steps.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',       'label' => 'Section Title',          'type' => 'text',            'placeholder' => 'e.g. Dosing Protocol' ),
				array( 'key' => 'description', 'label' => 'Description (optional)', 'type' => 'rich_textarea',   'placeholder' => 'Optional intro before the steps…' ),
				array( 'key' => 'steps',       'label' => 'Steps (one per row)',     'type' => 'repeatable_text', 'placeholder' => 'e.g. Sanitize the rubber septum with a fresh alcohol wipe.' ),
			),
		),

		'key_value_list' => array(
			'label'       => 'Key–Value List',
			'icon'        => 'dashicons-editor-ul',
			'context'     => 'protocol',
			'description' => 'Title and label: value pairs. Use for Protocol Overview or Storage summary.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title', 'label' => 'Section Title',         'type' => 'text',          'placeholder' => 'e.g. Protocol Overview' ),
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

		'two_column_cards' => array(
			'label'       => 'Two-Column Info Cards',
			'icon'        => 'dashicons-layout',
			'context'     => 'protocol',
			'description' => 'Title and two side-by-side cards. Use for Storage Instructions.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',       'label' => 'Section Title', 'type' => 'text',          'placeholder' => 'e.g. Storage Instructions' ),
				array( 'key' => 'card1_label', 'label' => 'Card 1 Label',  'type' => 'text',          'placeholder' => 'e.g. Lyophilized Powder' ),
				array( 'key' => 'card1_body',  'label' => 'Card 1 Body',   'type' => 'rich_textarea', 'placeholder' => 'e.g. Store in a freezer at −20 °C…' ),
				array( 'key' => 'card2_label', 'label' => 'Card 2 Label',  'type' => 'text',          'placeholder' => 'e.g. Reconstituted Solution' ),
				array( 'key' => 'card2_body',  'label' => 'Card 2 Body',   'type' => 'rich_textarea', 'placeholder' => 'e.g. Refrigerate between 2 °C–8 °C; use within 28 days…' ),
			),
		),

		'benefits_side_effects' => array(
			'label'       => 'Benefits & Side Effects',
			'icon'        => 'dashicons-heart',
			'context'     => 'protocol',
			'description' => 'Title, then two columns: a green benefits list and a red side-effects list.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',           'label' => 'Section Title',             'type' => 'text',            'placeholder' => 'e.g. Potential Benefits & Side Effects' ),
				array( 'key' => 'intro',           'label' => 'Intro Text (optional)',     'type' => 'rich_textarea',   'placeholder' => 'Observations from preclinical and clinical literature.' ),
				array( 'key' => 'benefits_header', 'label' => 'Benefits Card Title',       'type' => 'text',            'placeholder' => 'e.g. Potential Benefits' ),
				array( 'key' => 'benefits',        'label' => 'Benefits (one per row)',    'type' => 'repeatable_text', 'placeholder' => 'e.g. Supports reduction in fat mass…' ),
				array( 'key' => 'effects_header',  'label' => 'Side Effects Card Title',  'type' => 'text',            'placeholder' => 'e.g. Possible Side Effects' ),
				array( 'key' => 'side_effects',    'label' => 'Side Effects (one per row)','type' => 'repeatable_text', 'placeholder' => 'e.g. Mild injection-site reactions.' ),
			),
		),

		'warning_box' => array(
			'label'       => 'Warning Box',
			'icon'        => 'dashicons-warning',
			'context'     => 'protocol',
			'description' => 'Amber warning box with a header and bullet list.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',  'label' => 'Section Title',  'type' => 'text',            'placeholder' => 'e.g. Important Notes' ),
				array( 'key' => 'header', 'label' => 'Warning Header', 'type' => 'text',            'placeholder' => 'e.g. Practical considerations for consistency and safety.' ),
				array( 'key' => 'items',  'label' => 'Warning Items',  'type' => 'repeatable_text', 'placeholder' => 'e.g. Use new sterile insulin syringes for each injection.' ),
			),
		),

		'disclaimer_note' => array(
			'label'       => 'Disclaimer Note',
			'icon'        => 'dashicons-info',
			'context'     => 'protocol',
			'description' => 'A single gray information box for legal/academic disclaimers.',
			'fields'      => array(
				peptide_toc_field(),
				array( 'key' => 'title',   'label' => 'Section Title',   'type' => 'text',          'placeholder' => 'e.g. Important Note' ),
				array( 'key' => 'content', 'label' => 'Disclaimer Text', 'type' => 'rich_textarea', 'placeholder' => 'This content is intended for educational purposes only…' ),
			),
		),

	);
}
