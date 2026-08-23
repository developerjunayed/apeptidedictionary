<?php
/**
 * Writer Exemplars Seeder
 *
 * Creates two “golden” posts that intentionally use every section type so
 * client writers can learn the builder by example:
 *
 *   1. peptide_protocol — [Exemplar] Semaglutide Protocol (5 mg)
 *      Uses ALL section types (including protocol-only ones).
 *
 *   2. peptide — [Exemplar] BPC-157 Peptide
 *      Uses every section type available on the peptide CPT, with rich
 *      Contents blocks (titles, descriptions, images, alerts, lists).
 *
 * Visual guides live in assets/images/seed-guides/ and are referenced via
 * image_url (no media library required). Card grids use the same SVGs.
 *
 * Usage (admin logged in):
 *   /wp-content/themes/peptide-dictionary/dummy-data/seed-exemplars.php
 *   Add ?update=1 to force-refresh existing exemplars.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once dirname( __DIR__, 4 ) . '/wp-load.php';
}

if ( ! defined( 'ABSPATH' ) ) {
	die( 'WordPress failed to load.' );
}

if ( ! defined( 'PD_SEED_BUNDLE' ) ) {
	if ( ! defined( 'WP_CLI' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorised. Log in as an administrator first.' );
	}
}

require_once ABSPATH . 'wp-admin/includes/post.php';

if ( ! isset( $force_update ) ) {
	$force_update = isset( $_GET['update'] ) && '1' === $_GET['update'];
}

/**
 * Theme-relative guide image URL.
 *
 * @param string $file Filename inside assets/images/seed-guides/.
 * @return string
 */
function pd_exemplar_img( $file ) {
	return trailingslashit( get_template_directory_uri() ) . 'assets/images/seed-guides/' . ltrim( $file, '/' );
}

/**
 * Ensure a peptide_category term exists.
 *
 * @param string $name Term name.
 * @return int Term ID or 0.
 */
function pd_exemplar_term( $name ) {
	$term = term_exists( $name, 'peptide_category' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'peptide_category' );
	}
	return is_wp_error( $term ) ? 0 : (int) ( is_array( $term ) ? $term['term_id'] : $term );
}

/**
 * Insert or update a post by exact title + type.
 *
 * @param array $args Keys: title, type, excerpt, status, sections (array), category, vial_sizes, badges, linked_peptides.
 * @return array{id:int, action:string}
 */
function pd_exemplar_upsert( array $args ) {
	global $force_update;

	$title  = $args['title'];
	$type   = $args['type'];
	$status = ! empty( $args['status'] ) ? $args['status'] : 'publish';
	$existing_id = post_exists( $title, '', '', $type );

	if ( $existing_id && ! $force_update ) {
		return array( 'id' => (int) $existing_id, 'action' => 'skipped' );
	}

	$postarr = array(
		'post_title'   => $title,
		'post_type'    => $type,
		'post_status'  => $status,
		'post_excerpt' => isset( $args['excerpt'] ) ? $args['excerpt'] : '',
		'post_content' => '',
	);

	if ( $existing_id ) {
		$postarr['ID'] = $existing_id;
		$pid           = wp_update_post( $postarr, true );
		$action        = 'updated';
	} else {
		$pid    = wp_insert_post( $postarr, true );
		$action = 'inserted';
	}

	if ( ! $pid || is_wp_error( $pid ) ) {
		return array( 'id' => 0, 'action' => 'failed', 'error' => is_wp_error( $pid ) ? $pid->get_error_message() : 'unknown' );
	}

	if ( ! empty( $args['sections'] ) && is_array( $args['sections'] ) ) {
		update_post_meta( $pid, '_protocol_sections', wp_slash( wp_json_encode( $args['sections'] ) ) );
	}

	if ( ! empty( $args['badges'] ) ) {
		update_post_meta( $pid, '_protocol_badges', $args['badges'] );
	}

	if ( isset( $args['vial_sizes'] ) ) {
		update_post_meta( $pid, '_vial_sizes', wp_json_encode( $args['vial_sizes'] ) );
		// Keep legacy key readable for older archive extractors.
		$labels = array();
		foreach ( (array) $args['vial_sizes'] as $v ) {
			if ( ! empty( $v['label'] ) ) {
				$labels[] = $v['label'];
			}
		}
		if ( $labels ) {
			update_post_meta( $pid, '_vial_size', implode( ', ', $labels ) );
		}
	}

	if ( isset( $args['linked_peptides'] ) ) {
		update_post_meta( $pid, '_linked_peptides', array_map( 'absint', (array) $args['linked_peptides'] ) );
	}

	if ( ! empty( $args['category'] ) ) {
		$tid = pd_exemplar_term( $args['category'] );
		if ( $tid ) {
			wp_set_object_terms( $pid, $tid, 'peptide_category' );
		}
	}

	return array( 'id' => (int) $pid, 'action' => $action );
}

$storage_powder = '<ul><li>Short-term (&lt;3 months): Refrigerate at 2°C–8°C</li><li>Long-term: Freeze at −20°C or lower</li><li>Protect from light and moisture</li><li>Allow vial to reach room temperature before opening to reduce condensation</li></ul>';
$storage_recon  = '<ul><li>Refrigerate at 2°C–8°C — do not freeze reconstituted solution</li><li>Use within 28 days when reconstituted with bacteriostatic water</li><li>Always use sterile technique when drawing doses</li><li>Discard if cloudy, discolored, or particulate matter appears</li></ul>';

// ═══════════════════════════════════════════════════════════════════════════
// 1) PROTOCOL EXEMPLAR — Semaglutide (every section type)
// ═══════════════════════════════════════════════════════════════════════════

$sema_sections = array(

	// 1 — Dosage Chart + related callout
	array(
		'type'            => 'article_section',
		'toc_label'       => 'Dosage Overview',
		'icon'            => 'syringe',
		'heading_level'   => 'h2',
		'title'           => 'Semaglutide Dosage Chart (5 mg Vial)',
		'content'         => '<p><strong>Semaglutide</strong> is a long-acting GLP-1 receptor agonist. In clinical research it slows gastric emptying, increases satiety signalling, and improves glucose-dependent insulin secretion. Because of its extended half-life, protocols are typically <strong>once weekly</strong> subcutaneous injections with slow titration.</p><p>This exemplar page is intentionally dense: it demonstrates every protocol section type your writers can use in the section builder. Replace numbers and wording with your editorial content after launch — keep the structure.</p><p>Concentration example used throughout: <strong>5 mg peptide + 2 mL BAC water → 2.5 mg/mL</strong> (2,500 mcg/mL). On a U-100 syringe, <strong>0.25 mg = 10 Units</strong>.</p>',
		'callout_label'   => 'Related dosage pages (example callout)',
		'callout_content' => '<p>Link sibling vial sizes here once published — e.g. <em>Semaglutide 10 mg</em> and <em>Semaglutide 20 mg</em>. Writers: fill <code>callout_label</code> + <code>callout_content</code> on any Dosage Chart section.</p>',
	),

	// 2 — Contents (flexible blocks + visual guides)
	array(
		'type'      => 'content_block',
		'toc_label' => 'How to Reconstitute',
		'icon'      => 'book-open',
		'title'     => 'How to Reconstitute &amp; Measure (Visual Guide)',
		'blocks'    => array(
			array(
				'btype' => 'title',
				'level' => 'h3',
				'text'  => 'Step-by-step reconstitution',
			),
			array(
				'btype'   => 'description',
				'content' => '<p>Writers can mix <strong>titles</strong>, <strong>rich text</strong>, <strong>images</strong>, <strong>alerts</strong>, and <strong>lists</strong> inside one Contents section. Below is the pattern to copy for any peptide that needs a visual how-to.</p>',
			),
			array(
				'btype'     => 'image',
				'image_url' => pd_exemplar_img( 'reconstitution-flow.svg' ),
				'caption'   => 'Figure 1 — Powder vial → BAC water → swirl → draw dose',
				'width'     => 'full',
			),
			array(
				'btype'   => 'list',
				'style'   => 'numbered-cards',
				'heading' => 'Reconstitution checklist',
				'items'   => array(
					'Wash hands; wipe vial stopper with alcohol',
					'Draw 2.0 mL bacteriostatic water into a sterile syringe',
					'Inject water slowly down the vial wall — do not blast the powder cake',
					'Gently swirl until clear; do not vigorously shake',
					'Label vial with reconstitution date; refrigerate 2°C–8°C',
				),
			),
			array(
				'btype' => 'title',
				'level' => 'h3',
				'text'  => 'Reading the U-100 syringe',
			),
			array(
				'btype'     => 'image',
				'image_url' => pd_exemplar_img( 'syringe-units-guide.svg' ),
				'caption'   => 'Figure 2 — Example draw mark at 10 units (0.10 mL) for a 0.25 mg dose at 2.5 mg/mL',
				'width'     => 'full',
			),
			array(
				'btype'   => 'alert',
				'style'   => 'warning',
				'heading' => 'Measurement tip',
				'content' => '<p>If a dose lands between marks on a 100-unit barrel, either use a <strong>30-unit syringe</strong> (finer marks) or change BAC water volume so the draw hits a clean line. The Dosage Calculator section below is pre-filled for this vial.</p>',
			),
			array(
				'btype'   => 'list',
				'style'   => 'opacity-bg',
				'heading' => 'Quick conversions for this exemplar vial',
				'items'   => array(
					'0.25 mg weekly → 10 Units (0.10 mL)',
					'0.50 mg weekly → 20 Units (0.20 mL)',
					'1.00 mg weekly → 40 Units (0.40 mL)',
					'Concentration: 2.5 mg/mL after 2 mL BAC water',
				),
			),
			array(
				'btype'   => 'alert',
				'style'   => 'info',
				'heading' => 'Writer note',
				'content' => '<p>Images in Contents blocks can use the media library (<code>image_id</code>) or a direct URL (<code>image_url</code>). This exemplar uses theme SVG guides so it works without uploading media.</p>',
			),
		),
	),

	// 3 — Titration phases
	array(
		'type'        => 'titration_phases',
		'toc_label'   => 'Titration Schedule',
		'icon'        => 'trending-up',
		'title'       => 'Standard / Gradual Titration Approach',
		'description' => '<p>Raise the weekly dose only if the previous step was tolerated for a full 4 weeks. Gastrointestinal effects in GLP-1 research are strongly dose-related — slower is usually better.</p><p><img src="' . esc_url( pd_exemplar_img( 'titration-timeline.svg' ) ) . '" alt="Titration timeline" style="max-width:100%;height:auto;border-radius:12px;" /></p>',
		'phases'      => array(
			array( 'label' => 'Weeks 1–4', 'dose' => '0.25 mg / week', 'draw' => 'Draw 10 Units (0.10 mL)' ),
			array( 'label' => 'Weeks 5–8', 'dose' => '0.5 mg / week', 'draw' => 'Draw 20 Units (0.20 mL)' ),
			array( 'label' => 'Weeks 9–12', 'dose' => '1.0 mg / week', 'draw' => 'Draw 40 Units (0.40 mL)' ),
			array( 'label' => 'Maintenance*', 'dose' => '1.7–2.4 mg / week', 'draw' => 'Recalculate — may need more water or larger vial' ),
		),
	),

	// 4 — Reconstitution Guide (archive meta keys included)
	array(
		'type'        => 'dosage_table',
		'toc_label'   => 'Reconstitution Table',
		'icon'        => 'flask-conical',
		'dose'        => '0.25–1.0 mg',
		'frequency'   => 'Once weekly',
		'half_life'   => '~7 days',
		'title'       => 'Dosing &amp; Reconstitution Guide',
		'subtitle'    => 'Subcutaneous · once weekly · Half-life ≈ 7 days',
		'table_title' => 'Reconstitution Table (2 mL BAC water → 5 mg = 2.5 mg/mL)',
		'table'       => array(
			array( 'Phase', 'Weekly Dose', 'Units (U-100)', 'Volume' ),
			array( 'Start', '0.25 mg', '10 Units', '0.10 mL' ),
			array( 'Titrate', '0.5 mg', '20 Units', '0.20 mL' ),
			array( 'Step-up', '1.0 mg', '40 Units', '0.40 mL' ),
			array( 'High*', '2.0 mg', '80 Units', '0.80 mL' ),
		),
		'description' => '<p><strong>Frequency:</strong> Inject once weekly, same day each week, subcutaneously (abdomen, thigh, or upper arm). Rotate sites.</p><p><strong>Math:</strong> concentration (mg/mL) = vial mg ÷ water mL. Units = (dose mg ÷ concentration) × 100.</p><p>For doses above ~1 mg at this concentration, verify the draw still fits the syringe you stock — or increase BAC water and rebuild the table.</p>',
		'footnote'    => '<p><strong>Important:</strong> This exemplar is for educational / research framing only and is not medical advice. Match local regulatory language before publishing client-facing pages.</p>',
	),

	// 5 — In-protocol calculator
	array(
		'type'                 => 'calculator',
		'toc_label'            => 'Calculator',
		'icon'                 => 'calculator',
		'title'                => 'Dosage Calculator (Pre-filled for This Vial)',
		'intro'                => '<p>Defaults match this exemplar: <strong>5 mg</strong> vial, <strong>2 mL</strong> water, <strong>250 mcg</strong> (0.25 mg) target dose. Writers: set these three fields per protocol so the syringe visual opens on the correct draw.</p>',
		'default_peptide_mg'   => '5',
		'default_water_ml'     => '2',
		'default_dose'         => '250',
	),

	// 6 — Benefits & side effects
	array(
		'type'            => 'benefits_side_effects',
		'toc_label'       => 'Benefits &amp; Side Effects',
		'icon'            => 'scale',
		'title'           => 'Potential Benefits &amp; Side Effects',
		'intro'           => '<p>Observations summarised from major clinical programmes (e.g. STEP, SUSTAIN). This is not medical advice — writers should cite primary papers in References.</p>',
		'benefits_header' => 'Potential Benefits (research context)',
		'benefits'        => array(
			'Appetite reduction and lower energy intake in obesity trials',
			'Improved glycemic markers in type 2 diabetes studies',
			'Documented mean body-weight reduction with lifestyle support',
			'Once-weekly schedule vs daily older GLP-1 analogues',
			'Cardiovascular outcome data in labeled product programmes',
		),
		'effects_header'  => 'Possible Side Effects',
		'side_effects'    => array(
			'Nausea, vomiting, diarrhea — often early in titration',
			'Constipation or abdominal discomfort',
			'Injection-site reactions',
			'Gallbladder-related events reported in some programmes',
			'Labelled product warnings may include thyroid C-cell tumour risk in rodents — follow local regulatory framing',
		),
	),

	// 7 — Storage
	array(
		'type'        => 'two_column_cards',
		'toc_label'   => 'Storage',
		'icon'        => 'thermometer',
		'title'       => 'Storage Instructions',
		'card1_label' => 'Lyophilized Powder',
		'card1_body'  => $storage_powder,
		'card2_label' => 'Reconstituted Solution',
		'card2_body'  => $storage_recon,
	),

	// 8 — Supplies card grid (visual)
	array(
		'type'      => 'card_grid',
		'toc_label' => 'Supplies',
		'icon'      => 'shopping-cart',
		'title'     => 'Supplies Needed',
		'content'   => '<p>Example <strong>Cards</strong> section. Each card can use a media library image or a direct <code>image_url</code>. Button label is shared across all cards.</p>',
		'link_text' => 'View Supply Notes',
		'cards'     => array(
			array(
				'image_url' => pd_exemplar_img( 'supply-vial.svg' ),
				'link'      => home_url( '/glossary/' ),
			),
			array(
				'image_url' => pd_exemplar_img( 'supply-bac-water.svg' ),
				'link'      => home_url( '/how-to-reconstitute/' ),
			),
			array(
				'image_url' => pd_exemplar_img( 'supply-syringe.svg' ),
				'link'      => home_url( '/syringe-guide/' ),
			),
			array(
				'image_url' => pd_exemplar_img( 'supply-alcohol.svg' ),
				'link'      => home_url( '/storage/' ),
			),
		),
	),

	// 9 — Related links
	array(
		'type'      => 'related_links',
		'toc_label' => 'Related',
		'icon'      => 'link-2',
		'title'     => 'Related Protocols and Guides',
		'intro'     => '<p>Cross-link other protocols, blends, and educational guides. Format each line as <code>Label|URL</code>.</p>',
		'groups'    => array(
			array(
				'group_label' => 'Matching metabolic protocols',
				'links'       => "Tirzepatide (10 mg Vial) Protocol|" . home_url( '/' ) . "\nAOD-9604 Fat Loss Protocol|" . home_url( '/' ),
			),
			array(
				'group_label' => 'Practical guides',
				'links'       => "How to Reconstitute|" . home_url( '/how-to-reconstitute/' ) . "\nSyringe & Measurement Guide|" . home_url( '/syringe-guide/' ) . "\nPeptide Storage Guide|" . home_url( '/storage/' ),
			),
		),
	),

	// 10 — References
	array(
		'type'       => 'references',
		'toc_label'  => 'References',
		'icon'       => 'quote',
		'title'      => 'References',
		'link_text'  => 'View Source',
		'references' => array(
			array(
				'name' => 'Wilding JPH et al. (2021)',
				'info' => 'Once-Weekly Semaglutide in Adults with Overweight or Obesity (STEP 1)',
				'link' => 'https://pubmed.ncbi.nlm.nih.gov/33567185/',
			),
			array(
				'name' => 'Marso SP et al. (2016)',
				'info' => 'Semaglutide and Cardiovascular Outcomes in Patients with Type 2 Diabetes (SUSTAIN-6)',
				'link' => 'https://pubmed.ncbi.nlm.nih.gov/27633186/',
			),
			array(
				'name' => 'Davies M et al. (2021)',
				'info' => 'Semaglutide 2.4 mg once a week in adults with overweight or obesity, and type 2 diabetes (STEP 2)',
				'link' => 'https://pubmed.ncbi.nlm.nih.gov/33667417/',
			),
		),
	),

	// 11 — Warning
	array(
		'type'      => 'warning_box',
		'toc_label' => '',
		'icon'      => 'info',
		'title'     => 'Important Note — Writer Exemplar',
		'content'   => '<p>This page is a <strong>developer/writer exemplar</strong>. It shows every protocol section type with coherent Semaglutide-related sample data and visual guides. Replace copy with your expert-written content before treating it as a finished client page. Educational and research framing only — not medical advice.</p>',
	),
);

// ═══════════════════════════════════════════════════════════════════════════
// 2) PEPTIDE EXEMPLAR — BPC-157 (all peptide-CPT section types)
// ═══════════════════════════════════════════════════════════════════════════

$bpc_sections = array(

	array(
		'type'          => 'article_section',
		'toc_label'     => 'What Is BPC-157?',
		'icon'          => 'syringe',
		'heading_level' => 'h2',
		'title'         => 'What Is BPC-157?',
		'content'       => '<p><strong>BPC-157</strong> (Body Protection Compound-157) is a synthetic pentadecapeptide derived from a protective protein sequence in human gastric juice. Preclinical literature explores tissue repair, gastrointestinal cytoprotection, and angiogenesis-related pathways.</p><p>This exemplar shows how a <strong>base peptide</strong> article should look: education-first content, visual maps, supplies, calculator defaults, and links out to vial-specific dosage protocols.</p>',
		'callout_label' => 'Related research',
		'callout_content' => '<p>Pair this compound page with vial protocols (e.g. 5 mg and 10 mg) using the protocol “Linked Peptides” checkbox and Related Links sections.</p>',
	),

	array(
		'type'      => 'content_block',
		'toc_label' => 'Research Context',
		'icon'      => 'file-text',
		'title'     => 'Research Context &amp; Visual Map',
		'blocks'    => array(
			array(
				'btype'   => 'description',
				'content' => '<p>Use Contents blocks on peptide pages for long-form education: mechanism summaries, study maps, and illustrated explainers. Prefer original editorial writing — this text is a structural sample.</p>',
			),
			array(
				'btype'     => 'image',
				'image_url' => pd_exemplar_img( 'peptide-structure-bpc.svg' ),
				'caption'   => 'Figure A — High-level research focus map for BPC-157 (educational graphic)',
				'width'     => 'full',
			),
			array(
				'btype' => 'title',
				'level' => 'h3',
				'text'  => 'Common research themes',
			),
			array(
				'btype'   => 'list',
				'style'   => 'column-plain',
				'heading' => '',
				'items'   => array(
					'Tendon and ligament healing models',
					'Muscle crush / injury models',
					'GI ulcer and IBD-related models',
					'Angiogenesis and NO signalling',
					'Neuroprotective preclinical work',
					'Often stacked with TB-500 in protocols',
				),
			),
			array(
				'btype'   => 'list',
				'style'   => 'grid-buttons',
				'heading' => 'Aliases / tags writers can mirror',
				'items'   => array(
					'BPC-157',
					'Body Protection Compound',
					'PL 14736',
					'Pentadecapeptide BPC',
					'[Tissue Repair](' . home_url( '/protocols/' ) . ')',
				),
			),
			array(
				'btype'   => 'alert',
				'style'   => 'success',
				'heading' => 'Linking tip',
				'content' => '<p>After this peptide exists, open each BPC protocol → Details → check <strong>Linked Peptides</strong> → BPC-157. The peptide sidebar and front-end “Linked Protocols” list will populate.</p>',
			),
			array(
				'btype'   => 'alert',
				'style'   => 'danger',
				'heading' => 'Compliance',
				'content' => '<p>BPC-157 is not approved as a medicine in most jurisdictions. Keep claims cautious and citation-backed.</p>',
			),
			array(
				'btype'     => 'image',
				'image_url' => pd_exemplar_img( 'reconstitution-flow.svg' ),
				'caption'   => 'Figure B — Same reconstitution visual can be reused on compound pages when explaining general technique',
				'width'     => 'half',
			),
		),
	),

	array(
		'type'        => 'dosage_table',
		'toc_label'   => 'Typical Protocol Snapshot',
		'icon'        => 'flask-conical',
		'dose'        => '250 mcg',
		'frequency'   => 'Twice daily',
		'half_life'   => '~4 hr',
		'title'       => 'Typical Research Dosing Snapshot',
		'subtitle'    => 'See linked vial protocols for full reconstitution math',
		'table_title' => 'Example ranges often discussed in research protocols',
		'table'       => array(
			array( 'Context', 'Dose', 'Notes' ),
			array( 'Common SC range', '200–500 mcg', 'Often split once or twice daily' ),
			array( 'Localised interest', 'Near injury site', 'Some protocols emphasise peri-lesional SC' ),
			array( 'Cycle length', '2–6 weeks', 'Varies widely by study design' ),
		),
		'description' => '<p>Compound pages can carry a <em>snapshot</em> table. Put the full unit math on the vial-specific <strong>peptide_protocol</strong> posts (see the Semaglutide exemplar).</p>',
		'footnote'    => '<p>Snapshot only — always defer to the linked protocol page for syringe units and water volume.</p>',
	),

	array(
		'type'               => 'calculator',
		'toc_label'          => 'Quick Calculator',
		'icon'               => 'calculator',
		'title'              => 'Quick Calculator Defaults (5 mg example)',
		'intro'              => '<p>Pre-filled for a common BPC-157 research vial so writers see how calculator defaults work on a peptide article.</p>',
		'default_peptide_mg' => '5',
		'default_water_ml'   => '2',
		'default_dose'       => '250',
	),

	array(
		'type'      => 'card_grid',
		'toc_label' => 'Study Supplies',
		'icon'      => 'shopping-cart',
		'title'     => 'Typical Study Supplies',
		'content'   => '<p>Reuse the Cards section for supplies, vendors, or “similar compounds” image grids.</p>',
		'link_text' => 'Learn More',
		'cards'     => array(
			array( 'image_url' => pd_exemplar_img( 'supply-vial.svg' ), 'link' => home_url( '/protocols/' ) ),
			array( 'image_url' => pd_exemplar_img( 'supply-bac-water.svg' ), 'link' => home_url( '/how-to-reconstitute/' ) ),
			array( 'image_url' => pd_exemplar_img( 'supply-syringe.svg' ), 'link' => home_url( '/syringe-guide/' ) ),
			array( 'image_url' => pd_exemplar_img( 'supply-alcohol.svg' ), 'link' => home_url( '/storage/' ) ),
		),
	),

	array(
		'type'      => 'related_links',
		'toc_label' => 'Protocols &amp; Guides',
		'icon'      => 'link-2',
		'title'     => 'Related Protocols and Guides',
		'intro'     => '<p>Point readers to vial protocols and blends that include this compound.</p>',
		'groups'    => array(
			array(
				'group_label' => 'Dosage protocols',
				'links'       => "BPC-157 Healing Protocol|" . home_url( '/' ) . "\nBPC-157 + TB-500 Recovery Stack|" . home_url( '/' ),
			),
			array(
				'group_label' => 'Guides',
				'links'       => "How to Reconstitute|" . home_url( '/how-to-reconstitute/' ) . "\nStorage Guide|" . home_url( '/storage/' ),
			),
		),
	),

	array(
		'type'       => 'references',
		'toc_label'  => 'References',
		'icon'       => 'quote',
		'title'      => 'References',
		'link_text'  => 'View Source',
		'references' => array(
			array(
				'name' => 'Sikiric P. et al. (2018)',
				'info' => 'BPC 157 and Standard of Care: Possible Synergies',
				'link' => 'https://pubmed.ncbi.nlm.nih.gov/29506326/',
			),
			array(
				'name' => 'Chang CH. et al. (2011)',
				'info' => 'Pentadecapeptide BPC 157 enhances growth hormone receptor expression',
				'link' => 'https://pubmed.ncbi.nlm.nih.gov/21223913/',
			),
		),
	),

	array(
		'type'    => 'warning_box',
		'icon'    => 'info',
		'title'   => 'Important Note — Peptide Exemplar',
		'content' => '<p>This is a <strong>writer exemplar</strong> for the base <code>peptide</code> post type. It demonstrates Contents (with images), Dosage Chart callouts, snapshot tables, calculator defaults, Cards, Related Links, References, and Important Notes. Educational use only.</p>',
	),
);

// ─── Run inserts ─────────────────────────────────────────────────────────────
echo '<h2>Writer Exemplars Seeder</h2><pre>';

$peptide = pd_exemplar_upsert(
	array(
		'title'    => '[Exemplar] BPC-157 Peptide',
		'type'     => 'peptide',
		'status'   => 'publish',
		'category' => 'Tissue Repair',
		'excerpt'  => 'Writer exemplar for the base peptide CPT — research overview, visual guides, supplies, calculator defaults, and links to vial protocols.',
		'badges'   => 'Writer Exemplar, Peer-Reviewed',
		'sections' => $bpc_sections,
	)
);

printf(
	"Peptide  : %s (ID %d) — %s\n",
	'[Exemplar] BPC-157 Peptide',
	$peptide['id'],
	$peptide['action'] . ( ! empty( $peptide['error'] ) ? ' ERROR: ' . $peptide['error'] : '' )
);

$protocol = pd_exemplar_upsert(
	array(
		'title'           => '[Exemplar] Semaglutide Protocol (5 mg)',
		'type'            => 'peptide_protocol',
		'status'          => 'publish',
		'category'        => 'Metabolic / Fat Loss',
		'excerpt'         => 'Writer exemplar using EVERY protocol section type — visuals, titration, calculator, supplies cards, related links, and references.',
		'badges'          => 'Writer Exemplar, Clinical Data',
		'sections'        => $sema_sections,
		'vial_sizes'      => array(
			array( 'label' => '5 mg', 'post_id' => 0 ), // filled with self ID below
			array( 'label' => '10 mg', 'post_id' => 0 ),
		),
		'linked_peptides' => $peptide['id'] ? array( $peptide['id'] ) : array(),
	)
);

// Point 5 mg vial variant at this protocol itself.
if ( $protocol['id'] ) {
	update_post_meta(
		$protocol['id'],
		'_vial_sizes',
		wp_json_encode(
			array(
				array( 'label' => '5 mg', 'post_id' => (int) $protocol['id'] ),
				array( 'label' => '10 mg', 'post_id' => 0 ),
			)
		)
	);
	update_post_meta( $protocol['id'], '_vial_size', '5 mg' );
}

printf(
	"Protocol : %s (ID %d) — %s\n",
	'[Exemplar] Semaglutide Protocol (5 mg)',
	$protocol['id'],
	$protocol['action'] . ( ! empty( $protocol['error'] ) ? ' ERROR: ' . $protocol['error'] : '' )
);

// Link existing BPC-157 Healing Protocol → exemplar peptide (if present).
$bpc_protocol_id = post_exists( 'BPC-157 Healing Protocol', '', '', 'peptide_protocol' );
if ( $bpc_protocol_id && $peptide['id'] ) {
	$existing_links = get_post_meta( $bpc_protocol_id, '_linked_peptides', true );
	$existing_links = is_array( $existing_links ) ? $existing_links : array();
	if ( ! in_array( (int) $peptide['id'], array_map( 'intval', $existing_links ), true ) ) {
		$existing_links[] = (int) $peptide['id'];
		update_post_meta( $bpc_protocol_id, '_linked_peptides', $existing_links );
		echo "Linked   : BPC-157 Healing Protocol → [Exemplar] BPC-157 Peptide\n";
	} else {
		echo "Linked   : BPC-157 Healing Protocol already linked\n";
	}
} else {
	echo "Linked   : skipped (BPC-157 Healing Protocol not found or peptide failed)\n";
}

echo "\nSection coverage:\n";
echo "  Protocol exemplar → article_section, content_block (+images/alerts/lists),\n";
echo "    titration_phases, dosage_table, calculator, benefits_side_effects,\n";
echo "    two_column_cards, card_grid, related_links, references, warning_box\n";
echo "  Peptide exemplar  → article_section, content_block, dosage_table, calculator,\n";
echo "    card_grid, related_links, references, warning_box\n";
echo "    (titration_phases / two_column_cards / benefits_side_effects are protocol-only in the builder)\n";

if ( $protocol['id'] ) {
	echo "\nView protocol: " . get_permalink( $protocol['id'] ) . "\n";
}
if ( $peptide['id'] ) {
	echo 'View peptide : ' . get_permalink( $peptide['id'] ) . "\n";
}

echo "\nRe-run with ?update=1 to refresh content.\n";
echo '</pre>';
