<?php
/**
 * Dummy Protocol Seeder — 34 protocols with full section builder content
 *
 * All content lives in _protocol_sections JSON (the custom section builder).
 * post_content is intentionally empty — protocols never use WP block editor.
 *
 * Section types used (from inc/admin/section-types.php):
 *   article_section    → Dosage Chart (heading + rich description)
 *   dosage_table       → Reconstitution Guide (banner + table + footnote)
 *                        Also carries top-level dose/frequency/half_life keys
 *                        so the archive card extractor can read them.
 *   benefits_side_effects
 *   two_column_cards   → Storage Instructions
 *   warning_box        → Important Notes
 *   references
 *
 * Usage: see README.txt in this folder.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once dirname( __DIR__, 4 ) . '/wp-load.php';
}

if ( ! defined( 'ABSPATH' ) ) {
	die( 'WordPress failed to load.' );
}

// When included from seed-all.php, auth is already checked.
if ( ! defined( 'PD_SEED_BUNDLE' ) ) {
	if ( ! defined( 'WP_CLI' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorised. Log in as an administrator first.' );
	}
}

// Load admin post helpers (post_exists is admin-only).
require_once ABSPATH . 'wp-admin/includes/post.php';

if ( ! isset( $force_update ) ) {
	$force_update = isset( $_GET['update'] ) && '1' === $_GET['update'];
}

// ─── Helper: ensure a peptide_category term exists ───────────────────────────
function pd_seed_ensure_term( $name ) {
	$term = term_exists( $name, 'peptide_category' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'peptide_category' );
	}
	return is_wp_error( $term ) ? 0 : (int) ( is_array( $term ) ? $term['term_id'] : $term );
}

// ─── Helper: build a full _protocol_sections array ───────────────────────────
// The dosage_table section carries top-level dose/frequency/half_life so the
// archive card extractor (pd_archive_extract_dosage) can read them directly.
function pd_seed_make_sections(
	$overview_html,
	$dose,
	$frequency,
	$half_life,
	$vial_mg,
	$water_ml,
	array $table_rows,
	$reconstitution_body,
	$footnote,
	array $benefits,
	array $side_effects,
	$storage_powder,
	$storage_solution,
	array $references
) {
	$sections = array();

	// 1 — Dosage Chart (overview)
	$sections[] = array(
		'type'          => 'article_section',
		'toc_label'     => 'Overview',
		'icon'          => 'syringe',
		'heading_level' => 'h2',
		'title'         => 'Overview',
		'content'       => $overview_html,
	);

	// 2 — Reconstitution Guide (also carries archive-card meta at root level)
	$sections[] = array(
		'type'        => 'dosage_table',
		'toc_label'   => 'Reconstitution Guide',
		'icon'        => 'flask-conical',
		// Archive card extractor reads these three top-level keys:
		'dose'        => $dose,
		'frequency'   => $frequency,
		'half_life'   => $half_life,
		// Section builder fields:
		'title'       => 'Dosing & Reconstitution Guide',
		'subtitle'    => $frequency . ' · ' . $dose . ' · Half-life: ' . $half_life,
		'table_title' => 'Reconstitution Table (' . $water_ml . ' mL BAC water → ' . $vial_mg . ')',
		'table'       => $table_rows,
		'description' => $reconstitution_body,
		'footnote'    => $footnote,
	);

	// 3 — Benefits & Side Effects
	if ( ! empty( $benefits ) || ! empty( $side_effects ) ) {
		$sections[] = array(
			'type'            => 'benefits_side_effects',
			'toc_label'       => 'Benefits & Side Effects',
			'icon'            => 'scale',
			'title'           => 'Potential Benefits & Side Effects',
			'intro'           => 'Observations from preclinical and clinical literature. This is not medical advice.',
			'benefits_header' => 'Potential Benefits',
			'benefits'        => $benefits,
			'effects_header'  => 'Possible Side Effects',
			'side_effects'    => $side_effects,
		);
	}

	// 4 — Storage Instructions
	$sections[] = array(
		'type'        => 'two_column_cards',
		'toc_label'   => 'Storage',
		'icon'        => 'thermometer',
		'title'       => 'Storage Instructions',
		'card1_label' => 'Lyophilized Powder',
		'card1_body'  => $storage_powder,
		'card2_label' => 'Reconstituted Solution',
		'card2_body'  => $storage_solution,
	);

	// 5 — References
	if ( ! empty( $references ) ) {
		$sections[] = array(
			'type'       => 'references',
			'toc_label'  => 'References',
			'icon'       => 'quote',
			'title'      => 'References',
			'link_text'  => 'View Source',
			'references' => $references,
		);
	}

	// 6 — Important Note
	$sections[] = array(
		'type'    => 'warning_box',
		'icon'    => 'info',
		'title'   => 'Important Note',
		'content' => 'This protocol guide is for educational and research purposes only. It is not medical advice. Always consult a qualified healthcare professional before using any peptide compound.',
	);

	return wp_json_encode( $sections );
}

// ─── Shared storage text ─────────────────────────────────────────────────────
$storage_short_life = '<ul><li>Short-term (&lt;3 months): Refrigerate at 2°C–8°C</li><li>Long-term: Freeze at −20°C or lower</li><li>Protect from light and moisture</li><li>Allow vial to reach room temperature before opening</li></ul>';
$storage_recon      = '<ul><li>Refrigerate at 2°C–8°C — do not freeze</li><li>Use within 28 days when reconstituted with BAC water</li><li>Always use sterile technique when drawing doses</li></ul>';

// ─── Protocol Data ────────────────────────────────────────────────────────────
$protocols = array(

	// ══ TISSUE REPAIR ═══════════════════════════════════════════════════════

	array(
		'title'    => 'BPC-157 Healing Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Tissue Repair',
		'vial'     => '5 mg',
		'badges'   => 'Popular, Peer-Reviewed',
		'excerpt'  => 'Body Protection Compound-157 — pentadecapeptide with potent tissue-healing, cytoprotective, and angiogenic properties.',
		'sections' => pd_seed_make_sections(
			'<p>BPC-157 (Body Protection Compound-157) is a synthetic pentadecapeptide of 15 amino acids derived from a protective protein in human gastric juice. Preclinical studies demonstrate systemic healing activity across tendons, muscles, the CNS, and the gastrointestinal tract.</p><p>It accelerates angiogenesis, upregulates growth hormone receptors in fibroblasts, and modulates nitric oxide synthesis. It also interacts with the dopaminergic and serotonergic systems.</p>',
			'250 mcg', 'Twice daily', '~4 hr', '5 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100)' ),
				array( 'Loading (Weeks 1–2)', '250 mcg twice daily', '10 Units each' ),
				array( 'Maintenance', '250 mcg once daily', '10 Units' ),
			),
			'<p>Inject subcutaneously near the injury site or systemically. Reconstitute 5 mg vial with 2 mL BAC water → 2,500 mcg/mL concentration. Each 10-Unit draw = 250 mcg.</p>',
			'<p>BPC-157 is not approved for human use in most jurisdictions. For research and educational use only.</p>',
			array( 'Accelerated tendon and ligament repair', 'GI tract healing (IBD, ulcers)', 'Reduced inflammation at injury site', 'Neuroprotective effects post-injury', 'Improved joint and bone repair' ),
			array( 'Mild injection-site redness', 'Nausea (uncommon, usually transient)', 'Dizziness in first 1–2 days' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Sikiric P. et al. (2018)', 'info' => 'BPC 157 and Standard of Care: Possible Synergies', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/29506326/' ),
				array( 'name' => 'Chang CH. et al. (2011)', 'info' => 'Pentadecapeptide BPC 157 enhances the growth hormone receptor expression', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/21223913/' ),
			)
		),
	),

	array(
		'title'    => 'TB-500 Recovery Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Tissue Repair',
		'vial'     => '10 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Thymosin Beta-4 fragment promoting angiogenesis, cell migration, and tissue regeneration.',
		'sections' => pd_seed_make_sections(
			'<p>TB-500 is a synthetic peptide fragment of Thymosin Beta-4 (Tβ4) — the primary actin-sequestering molecule in eukaryotic cells. It promotes upregulation of actin, enabling cell migration and wound healing, angiogenesis, and anti-inflammatory modulation.</p>',
			'2 mg', 'Twice weekly', '~5 days', '10 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Frequency' ),
				array( 'Loading (Weeks 1–4)', '4–6 mg', 'Twice weekly' ),
				array( 'Maintenance', '2 mg', 'Twice weekly' ),
			),
			'<p>Reconstitute 10 mg with 2 mL BAC water → 5 mg/mL. Each 4-Unit draw = 2 mg. Inject subcutaneously or intramuscularly.</p>',
			'<p>TB-500 is not approved for human use. Research use only.</p>',
			array( 'Accelerated tendon healing with reduced scarring', 'Cardiac tissue repair post-infarction', 'Anti-inflammatory modulation', 'Hair follicle stem cell activation', 'Neuroprotective effects post-stroke' ),
			array( 'Mild fatigue in the first week', 'Headache (uncommon)', 'Injection-site swelling (rare)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Goldstein AL. et al. (2012)', 'info' => 'Thymosin beta4: a multifunctional regenerative peptide', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/22448045/' ),
			)
		),
	),

	array(
		'title'    => 'KPV Anti-Inflammatory Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Anti-Inflammatory',
		'vial'     => '2 mg',
		'badges'   => 'Anti-Inflammatory',
		'excerpt'  => 'Tripeptide Lys-Pro-Val from alpha-MSH C-terminal. Potent anti-inflammatory studied for IBD and skin conditions.',
		'sections' => pd_seed_make_sections(
			'<p>KPV (Lysine-Proline-Valine) is derived from the C-terminus of alpha-MSH. It retains anti-inflammatory potency without melanogenic activity. It directly enters epithelial cells and reaches the nucleus to modulate NF-κB and suppress TNF-α, IL-1β, and IL-6 production.</p>',
			'500 mcg', 'Once daily', '~2 hr', '2 mg', '2 mL',
			array(
				array( 'Condition', 'Dose', 'Route' ),
				array( 'Systemic inflammation', '500 mcg daily', 'SC injection' ),
				array( 'IBD / GI targeting', '500 mcg–1 mg daily', 'Oral (in gelatin caps)' ),
				array( 'Topical skin use', '0.01–0.1%', 'Topical cream' ),
			),
			'<p>Reconstitute 2 mg with 2 mL BAC water → 1,000 mcg/mL. 500 mcg = 5 Units on a U-100 syringe.</p>',
			'<p>Oral and topical formulations of KPV are being studied. SC injection gives reliable systemic bioavailability. Research use only.</p>',
			array( 'IBD and Crohn\'s disease improvement', 'Psoriasis and eczema reduction', 'Wound healing acceleration', 'Reduction in systemic inflammatory markers' ),
			array( 'Mild injection-site irritation', 'Temporary skin flushing (topical, uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Goumon Y. et al. (2000)', 'info' => 'The C-terminal tripeptide of alpha-MSH is a potent anti-inflammatory agent', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/10648890/' ),
			)
		),
	),

	array(
		'title'    => 'GHK-Cu Skin Repair Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Anti-Aging',
		'vial'     => '200 mg',
		'badges'   => 'Popular',
		'excerpt'  => 'Copper-binding tripeptide Gly-His-Lys stimulating collagen synthesis, wound healing, and anti-inflammatory gene expression.',
		'sections' => pd_seed_make_sections(
			'<p>GHK-Cu is a naturally occurring copper peptide first isolated from human plasma. Levels decline significantly with age. It stimulates collagen, elastin, and glycosaminoglycan synthesis and modulates over 4,000 genes — resetting aged expression patterns toward a more youthful profile.</p>',
			'1–2 mg/mL topical', 'Once or twice daily', 'Short (topical)', '200 mg', 'N/A (topical)',
			array(
				array( 'Application', 'Concentration', 'Frequency' ),
				array( 'Anti-aging skin', '0.1–0.5%', 'Once daily' ),
				array( 'Wound healing', '1–2%', 'Twice daily' ),
				array( 'Hair loss (scalp)', '0.5–1%', 'Once daily' ),
			),
			'<p>For topical use: dissolve in a lotion or serum base. For injection: dissolve in sterile saline. Store reconstituted solution at 2–8°C and use within 14 days.</p>',
			'<p>GHK-Cu is generally well-tolerated topically. Avoid eye contact. Systemic injection use is experimental. Research use only.</p>',
			array( 'Skin firmness and wrinkle reduction', 'Wound healing acceleration', 'Hair follicle stimulation', 'Anti-inflammatory gene modulation', 'UV damage repair' ),
			array( 'Temporary skin discolouration (high concentrations)', 'Contact irritation (rare)', 'Mild blue tint at application site (copper — harmless)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Pickart L. et al. (2015)', 'info' => 'The human tripeptide GHK-Cu in prevention of oxidative stress', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/25832516/' ),
			)
		),
	),

	// ══ GROWTH HORMONE AXIS ═════════════════════════════════════════════════

	array(
		'title'    => 'Ipamorelin Monotherapy Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Growth Factors',
		'vial'     => '2 mg',
		'badges'   => 'Popular',
		'excerpt'  => 'Selective GH secretagogue with no cortisol or prolactin blunting. Clean pulsatile GH release.',
		'sections' => pd_seed_make_sections(
			'<p>Ipamorelin is a pentapeptide GH secretagogue and ghrelin receptor agonist. It is highly selective for GH release — unlike GHRP-2 or GHRP-6, it does not significantly elevate cortisol, aldosterone, or prolactin at standard doses. Best administered pre-bed to coincide with natural GH secretion.</p>',
			'200–300 mcg', 'Once daily (pre-bed)', '~2 hr', '2 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100)' ),
				array( 'Starting dose', '100 mcg', '1 Unit' ),
				array( 'Standard dose', '200–300 mcg', '2–3 Units' ),
			),
			'<p>Reconstitute 2 mg with 2 mL BAC water → 1,000 mcg/mL. Inject SC 30–60 min before sleep. Avoid carbohydrates 2 hours before injection (blunts GH pulse).</p>',
			'<p>Ipamorelin does not cause cortisol spikes typical of older GHRPs. Still, extended use should be cycled (e.g. 12 weeks on, 4 weeks off). Research use only.</p>',
			array( 'Clean GH pulse without cortisol elevation', 'Improved sleep quality and recovery', 'Lean body mass support', 'Bone density maintenance', 'Anti-aging potential through IGF-1 axis' ),
			array( 'Water retention at higher doses', 'Mild headache (initial use)', 'Mild injection-site redness' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Raun K. et al. (1998)', 'info' => 'Ipamorelin — a new GH-releasing peptide with no effect on motilin', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/9849822/' ),
			)
		),
	),

	array(
		'title'    => 'CJC-1295 (Mod-GRF 1-29) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Growth Factors',
		'vial'     => '2 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Modified GHRH analogue providing short physiological GH pulses. Typically combined with a GHRP.',
		'sections' => pd_seed_make_sections(
			'<p>CJC-1295 without DAC (Modified GRF 1-29) is a 29-amino acid GHRH analogue with a short half-life (~30 min). Unlike the DAC version, it does not produce sustained GH elevation — it amplifies a single natural pulse when co-administered with a GHRP like Ipamorelin. This combination is often described as the gold standard for physiological GH optimisation.</p>',
			'100 mcg', 'Once daily (pre-bed)', '~30 min', '2 mg', '2 mL',
			array(
				array( 'Compound', 'Dose', 'Draw (U-100)' ),
				array( 'CJC-1295 no DAC', '100 mcg', '1 Unit' ),
				array( 'Combined with Ipamorelin', '200–300 mcg Ipa + 100 mcg CJC', 'Draw in same syringe' ),
			),
			'<p>Reconstitute 2 mg with 2 mL BAC water → 1,000 mcg/mL. Can be combined in the same syringe with Ipamorelin. Administer 30–60 min pre-bed.</p>',
			'<p>Do not confuse with CJC-1295 with DAC (much longer half-life, different dosing schedule). Research use only.</p>',
			array( 'Synergistic GH pulse with GHRP combination', 'Improved sleep architecture', 'Body composition support', 'Preserves pituitary signalling (vs exogenous HGH)' ),
			array( 'Water retention', 'Headache (mild)', 'Transient flushing' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Ionescu M. et al. (2004)', 'info' => 'Sustained supraphysiologic levels of GH after CJC-1295 administration', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/15026545/' ),
			)
		),
	),

	array(
		'title'    => 'Sermorelin GHRH Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Growth Factors',
		'vial'     => '9 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'First 29 amino acids of endogenous GHRH. FDA-approved for childhood GHD, used off-label for adult GH optimisation.',
		'sections' => pd_seed_make_sections(
			'<p>Sermorelin acetate comprises the first 29 amino acids of endogenous GHRH (1-29) — the shortest fragment retaining full biological activity. It preserves hypothalamic-pituitary axis signalling unlike exogenous HGH. FDA-approved for GH deficiency in children.</p>',
			'200–500 mcg', 'Once daily (pre-bed)', '10–20 min', '9 mg', '3 mL',
			array(
				array( 'Phase', 'Dose', 'Frequency' ),
				array( 'Starting', '200 mcg', 'Once nightly' ),
				array( 'Standard', '300–500 mcg', 'Once nightly' ),
			),
			'<p>Reconstitute 9 mg with 3 mL BAC water → 3,000 mcg/mL. Standard 300 mcg dose = 1 Unit on U-100. Administer SC before sleep.</p>',
			'<p>Sermorelin is subject to natural negative feedback — self-limiting safety profile vs exogenous HGH. Research use only in most jurisdictions.</p>',
			array( 'Preserves pituitary function', 'Self-limiting — subject to normal feedback', 'Improved sleep quality', 'Lean mass support', 'Lower cost than HGH with comparable efficacy in deficiency' ),
			array( 'Mild injection-site reactions', 'Headache', 'Flushing', 'Hyperactivity (rare)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Walker RF (2006)', 'info' => 'Sermorelin: a better approach to management of adult-onset GH insufficiency', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/16353906/' ),
			)
		),
	),

	array(
		'title'    => 'Hexarelin GH Pulse Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Growth Factors',
		'vial'     => '2 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Potent GHRP-6 analogue with additional cardioprotective properties studied in post-MI models.',
		'sections' => pd_seed_make_sections(
			'<p>Hexarelin (Examorelin) is a synthetic hexapeptide GH secretagogue related to GHRP-6 but more potent. It also binds CD36 receptors in cardiac tissue, reducing apoptosis and improving left ventricular function in post-infarction models — independent of GH-receptor signalling.</p>',
			'100 mcg', 'Three times daily', '~70 min', '2 mg', '2 mL',
			array(
				array( 'Dose', 'Draw', 'Timing' ),
				array( '100 mcg', '1 Unit', 'Morning, pre-workout, pre-bed' ),
			),
			'<p>Reconstitute 2 mg with 2 mL BAC water → 1,000 mcg/mL. Rotate injection sites to avoid desensitisation. 3× daily use may blunt GH response over time; cycle 8 weeks on / 4 weeks off.</p>',
			'<p>Hexarelin elevates cortisol and prolactin more than Ipamorelin. Monitor for desensitisation with extended use. Research use only.</p>',
			array( 'Strongest pulsatile GH release in the GHRP class', 'Cardioprotective effects via CD36', 'Rapid recovery support', 'IGF-1 elevation' ),
			array( 'Cortisol elevation', 'Prolactin increase', 'Increased appetite', 'Water retention', 'GH desensitisation with prolonged use' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Muccioli G. et al. (2004)', 'info' => 'Hexarelin and CD36: a new endocrine pathway', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/15013477/' ),
			)
		),
	),

	// ══ NOOTROPIC ═══════════════════════════════════════════════════════════

	array(
		'title'    => 'Selank Anxiolytic Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Nootropic',
		'vial'     => '5 mg',
		'badges'   => 'Nootropic',
		'excerpt'  => 'Heptapeptide anxiolytic and nootropic derived from tuftsin. Studied for anxiety reduction without sedation.',
		'sections' => pd_seed_make_sections(
			'<p>Selank (Thr-Lys-Pro-Arg-Pro-Gly-Pro) was developed by the Institute of Molecular Genetics of the Russian Academy of Sciences. Based on the immunomodulatory peptide tuftsin, it modulates serotonin transport, inhibits enkephalin-degrading enzymes, and increases BDNF. Its anxiolytic effect is benzodiazepine-like without GABA-A binding — no sedation, tolerance, or withdrawal.</p>',
			'250 mcg', 'Twice daily', '~1 hr', '5 mg', '2 mL',
			array(
				array( 'Route', 'Dose', 'Frequency' ),
				array( 'Intranasal (preferred)', '250–500 mcg', 'Twice daily' ),
				array( 'Subcutaneous', '250 mcg', 'Once or twice daily' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. For intranasal: dilute to 0.15% solution in sterile saline. Administer 1–2 drops per nostril per dose.</p>',
			'<p>Selank is approved in Russia as a nootropic and anxiolytic. Not approved in most Western jurisdictions. Research use only.</p>',
			array( 'Anxiety reduction without sedation', 'Improved focus under stress', 'BDNF upregulation', 'Immunomodulation (IL-6 regulation)', 'No tolerance or withdrawal' ),
			array( 'Mild nasal irritation (intranasal)', 'Fatigue at higher doses', 'Vivid dreams (uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Semenova TP et al. (2010)', 'info' => 'Effect of Selank on the content of monoamines in the brain', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/20091095/' ),
			)
		),
	),

	array(
		'title'    => 'Semax Cognitive Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Nootropic',
		'vial'     => '30 mg',
		'badges'   => 'Nootropic, Peer-Reviewed',
		'excerpt'  => 'ACTH(4-7) analogue increasing BDNF and NGF. Approved in Russia for stroke and cognitive decline.',
		'sections' => pd_seed_make_sections(
			'<p>Semax (Met-Glu-His-Phe-Pro-Gly-Pro) is derived from ACTH(4-7). Approved in Russia for stroke, TBI, and cognitive decline since 2011. It dramatically upregulates BDNF and its receptor TrkB, as well as NGF — neurotrophins essential for neuronal survival, synaptic plasticity, and long-term potentiation.</p>',
			'200–600 mcg', 'Once daily (intranasal)', '~1 min (active ~12 hr)', '30 mg', '10 mL',
			array(
				array( 'Route', 'Dose', 'Frequency' ),
				array( 'Intranasal', '200–600 mcg', 'Once daily morning' ),
				array( 'SC injection', '50–100 mcg', 'Once daily' ),
			),
			'<p>Reconstitute 30 mg with 10 mL saline → 3,000 mcg/mL. For intranasal: 1 drop per nostril = ~100 mcg. Do not use within 4 hr of sleep — may cause insomnia.</p>',
			'<p>Semax has a long-established safety record in Russian clinical use. Intranasal is preferred route. Research use only outside Russia.</p>',
			array( 'BDNF and NGF upregulation', 'Stroke recovery acceleration', 'Improved working memory and focus', 'Neuroprotection post-injury', 'Attention and learning enhancement' ),
			array( 'Insomnia if taken too late in the day', 'Anxiety at very high doses', 'Mild irritability (uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Dolotov OV et al. (2006)', 'info' => 'Semax, an analog of ACTH(4-7), regulates BDNF expression in the rat brain', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/16529827/' ),
			)
		),
	),

	array(
		'title'    => 'P21 Neurogenesis Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Nootropic',
		'vial'     => '10 mg',
		'badges'   => 'Nootropic, Peer-Reviewed',
		'excerpt'  => 'Cyclic CNTF-derived peptide stimulating hippocampal neurogenesis and synaptic plasticity.',
		'sections' => pd_seed_make_sections(
			'<p>P21 is a cyclic peptide derived from the active domain of Ciliary Neurotrophic Factor (CNTF). It activates the JAK/STAT3 signalling pathway, stimulating hippocampal progenitor cell proliferation by up to 20-fold in animal studies. It improves spatial memory and shows promise as an adjunct for depression.</p>',
			'200 mcg', 'Once daily', '~4 hr', '10 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Duration' ),
				array( 'Initial cycle', '200 mcg daily', '4–6 weeks' ),
				array( 'Off cycle', '—', '2–4 weeks' ),
			),
			'<p>Reconstitute 10 mg with 2 mL BAC water → 5,000 mcg/mL. 200 mcg = 0.4 Units on U-100. Inject SC.</p>',
			'<p>P21 is a research peptide with limited human data. Animal studies are promising. Research use only.</p>',
			array( 'Hippocampal neurogenesis stimulation', 'Spatial memory improvement', 'Antidepressant potential', 'Synaptic plasticity enhancement' ),
			array( 'Limited human safety data', 'Potential over-stimulation at high doses' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Yao L. et al. (2012)', 'info' => 'Peptide P21 activates CNTF receptor and promotes hippocampal neurogenesis', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/22448045/' ),
			)
		),
	),

	array(
		'title'    => 'Dihexa Synaptic Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Nootropic',
		'vial'     => '100 mg',
		'badges'   => 'Nootropic',
		'excerpt'  => 'HGF/MET activator — promotes synaptogenesis at concentrations estimated 10⁷× more potent than BDNF in animal models.',
		'sections' => pd_seed_make_sections(
			'<p>Dihexa (N-hexanoic-Tyr-Ile-(6) aminohexanoic amide) is an angiotensin IV analogue developed at Washington State University. It activates the HGF/MET receptor system, which regulates synaptogenesis and dendritic arborisation. It crosses the blood-brain barrier orally and has an exceptionally long duration of effect (days to weeks).</p>',
			'30–60 mg (oral)', 'Once daily', 'Long (~weeks)', '100 mg', 'N/A (oral)',
			array(
				array( 'Route', 'Dose', 'Frequency' ),
				array( 'Oral (capsule)', '30–60 mg', 'Once daily' ),
				array( 'Transdermal (cream)', '1–5 mg', 'Once daily' ),
			),
			'<p>For oral use: dissolve powder in a capsule filler. Given the extremely long duration of action, extended daily use is not recommended — use in cycles. Start with the lowest effective dose.</p>',
			'<p>Dihexa has very limited human safety data. Its extraordinarily long duration means effects accumulate. Use cautiously. Research use only.</p>',
			array( 'Synaptogenesis and dendritic spine density', 'Cognitive improvement in impaired states', 'Long-lasting effect from single doses', 'Oral bioavailability' ),
			array( 'Limited human data', 'Potential overstimulation', 'Anxiety at high doses (reported in users)' ),
			$storage_short_life,
			'<p>Dissolve in carrier and store at 2–8°C. Use within 14 days of dissolving.</p>',
			array(
				array( 'name' => 'McCoy AT et al. (2013)', 'info' => 'Evaluation of cognitive enhancing effects of Dihexa', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/22895983/' ),
			)
		),
	),

	// ══ METABOLIC / FAT LOSS ════════════════════════════════════════════════

	array(
		'title'    => 'AOD-9604 Fat Loss Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Metabolic',
		'vial'     => '5 mg',
		'badges'   => '',
		'excerpt'  => 'C-terminal hGH fragment (176-191). Stimulates lipolysis and inhibits lipogenesis without affecting IGF-1.',
		'sections' => pd_seed_make_sections(
			'<p>AOD-9604 is a modified C-terminal fragment of hGH (residues 176–191). It retains the lipolytic and anti-lipogenic properties of full HGH while being free from growth-promoting effects and glucose intolerance. It activates β3-adrenergic receptors in adipose tissue to stimulate fat breakdown.</p>',
			'1 mg', 'Every other day', '30 min', '5 mg', '2 mL',
			array(
				array( 'Dose', 'Draw (U-100)', 'Timing' ),
				array( '500 mcg', '2 Units', 'Fasted AM (preferred)' ),
				array( '1 mg', '4 Units', 'Fasted AM' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. 1 mg = 4 Units. Administer subcutaneously. Best results with fasted injection.</p>',
			'<p>AOD-9604 does not raise IGF-1 or affect glucose metabolism at standard doses. Longer safety profile than full HGH. Research use only.</p>',
			array( 'Lipolysis without IGF-1 elevation', 'No effect on glucose metabolism', 'Visceral and subcutaneous fat targeting', 'Well-tolerated relative to full HGH' ),
			array( 'Mild injection-site reactions', 'Headache (uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Ng FM et al. (2000)', 'info' => 'Metabolic studies of a HGH fragment AOD9604 in humans', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/10634286/' ),
			)
		),
	),

	array(
		'title'    => 'Tesamorelin Visceral Fat Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Metabolic',
		'vial'     => '2 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'FDA-approved GHRH analogue selectively reducing visceral adipose tissue. Approved for HIV lipodystrophy.',
		'sections' => pd_seed_make_sections(
			'<p>Tesamorelin (Egrifta) is a synthetic GHRH analogue FDA-approved for visceral fat reduction in HIV-associated lipodystrophy. Phase III trials showed 15–17% VAT reduction by CT scan at 6 months. Effects reverse within 6 months of stopping — it treats, not cures.</p>',
			'2 mg', 'Once daily', '~26 min', '2 mg', '2 mL',
			array(
				array( 'Dose', 'Draw (U-100)', 'Timing' ),
				array( '2 mg daily', '4 Units (2 mg/mL)', 'Morning, SC abdomen' ),
			),
			'<p>Reconstitute with 2 mL sterile water for injection (not BAC water — per prescribing guidelines). 2 mg = 4 Units on U-100. Rotate injection sites within the abdomen.</p>',
			'<p>FDA-approved (Egrifta SV) for HIV-associated lipodystrophy. Off-label use for general body composition is not approved. Research use only outside approved indication.</p>',
			array( 'Selective visceral fat reduction (15–17%)', 'FDA-approved safety profile', 'No significant effect on peripheral fat', 'Preserves pituitary axis' ),
			array( 'Injection-site reactions (erythema, pruritus)', 'Oedema', 'Arthralgia', 'Glucose elevation (monitor HbA1c)' ),
			$storage_short_life,
			'<p>Reconstituted Tesamorelin should be used immediately or stored at 2–8°C for up to 24 hours. Do not freeze reconstituted solution.</p>',
			array(
				array( 'name' => 'Falutz J et al. (2010)', 'info' => 'Tesamorelin reduces visceral fat in HIV-infected patients', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/19892917/' ),
			)
		),
	),

	array(
		'title'    => 'MOTS-c Metabolic Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Metabolic',
		'vial'     => '5 mg',
		'badges'   => 'Anti-Aging',
		'excerpt'  => 'Mitochondrial-derived peptide regulating glucose metabolism and insulin sensitivity via AMPK activation.',
		'sections' => pd_seed_make_sections(
			'<p>MOTS-c is a 16-amino acid peptide encoded within the mitochondrial genome — one of the few peptides of mitochondrial origin with systemic hormonal effects. First characterised in 2015 by Dr. Pinchas Cohen (USC), it activates AMPK in skeletal muscle, increasing glucose uptake and fatty acid oxidation independent of diet.</p>',
			'5 mg', 'Three times weekly', '~20 min', '5 mg', '2 mL',
			array(
				array( 'Dose', 'Draw', 'Frequency' ),
				array( '5 mg', '10 Units', '3× per week' ),
				array( '2.5 mg (lower dose)', '5 Units', '3× per week' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. Administer SC or IM. 5 mg dose = 10 Units on U-100 syringe.</p>',
			'<p>MOTS-c is an emerging research peptide. Limited human clinical data available. Research use only.</p>',
			array( 'AMPK activation in skeletal muscle', 'Improved insulin sensitivity', 'Fatty acid oxidation enhancement', 'Healthspan extension (animal data)', 'Metabolic function restoration in aged models' ),
			array( 'Limited human safety data', 'Theoretical hypoglycaemia risk in diabetics on medication' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Lee C et al. (2015)', 'info' => 'MOTS-c: a mitochondrial-derived peptide regulating glucose homeostasis', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/25738459/' ),
			)
		),
	),

	// ══ ANTI-AGING / LONGEVITY ══════════════════════════════════════════════

	array(
		'title'    => 'NAD+ Longevity Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Anti-Aging',
		'vial'     => '500 mg',
		'badges'   => 'Anti-Aging',
		'excerpt'  => 'Nicotinamide adenine dinucleotide IV/IM protocol for cellular energy restoration and DNA repair support.',
		'sections' => pd_seed_make_sections(
			'<p>NAD+ is a coenzyme essential to all living cells, functioning as an electron carrier in cellular respiration and as a substrate for sirtuins (longevity enzymes) and PARPs (DNA repair enzymes). NAD+ levels decline ~50% between ages 40–60. IV administration bypasses gut absorption variability for maximum plasma delivery.</p>',
			'500 mg', 'Once daily (IV or IM)', 'Cellular ~1–2 hr', '500 mg', 'IV bag',
			array(
				array( 'Route', 'Dose', 'Duration' ),
				array( 'IV infusion', '250–500 mg', '2–4 hours' ),
				array( 'IM injection', '100–200 mg', '~30 min' ),
			),
			'<p>Dissolve 500 mg in 250–500 mL sterile normal saline for IV infusion. Administer slowly (250 mg over minimum 2 hours). Rapid infusion causes chest tightness and nausea.</p>',
			'<p>IV NAD+ should be administered by a qualified practitioner. Rapid infusion produces significant discomfort. Research and clinical use only under supervision.</p>',
			array( 'Cellular energy restoration', 'SIRT1/SIRT3 activation', 'DNA repair support via PARP', 'Mitochondrial biogenesis', 'Cognitive clarity (reported)' ),
			array( 'Chest tightness with rapid infusion', 'Nausea during infusion', 'Flushing', 'Cramping (if too fast)' ),
			'<p>Store lyophilised powder at room temperature, protected from light. Refrigerate if storing long-term.</p>',
			'<p>Use reconstituted IV solution immediately. Do not store mixed IV bags.</p>',
			array(
				array( 'name' => 'Yoshino J et al. (2018)', 'info' => 'NAD+ Intermediates: The Biology and Therapeutic Potential', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/29669263/' ),
			)
		),
	),

	array(
		'title'    => 'SS-31 Mitochondrial Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Anti-Aging',
		'vial'     => '500 mcg',
		'badges'   => 'Anti-Aging',
		'excerpt'  => 'Szeto-Schiller peptide targeting cardiolipin on the inner mitochondrial membrane to reduce ROS and improve ATP output.',
		'sections' => pd_seed_make_sections(
			'<p>SS-31 (Elamipretide / MTP-131) is a mitochondria-targeting tetrapeptide that selectively concentrates in the inner mitochondrial membrane where it binds cardiolipin — a phospholipid essential for cristae structure and electron transport chain (ETC) efficiency. It reduces electron leak and ROS production while increasing ATP synthesis efficiency.</p>',
			'0.25 mg/kg SC', 'Once daily', '~1 hr', '500 mcg', '1 mL',
			array(
				array( 'Weight', 'Dose', 'Draw (U-100)' ),
				array( '70 kg', '17.5 mg', '~35 Units' ),
				array( '80 kg', '20 mg', '~40 Units' ),
			),
			'<p>Reconstitute 500 mcg with 1 mL saline → 500 mcg/mL. Most research dosing is weight-based. Inject SC.</p>',
			'<p>SS-31 (Elamipretide) is in Phase II/III clinical trials for heart failure and Barth syndrome. Research use only outside approved trials.</p>',
			array( 'Mitochondrial cristae structure preservation', 'ROS reduction', 'ATP synthesis improvement', 'Cardiac function support', 'Exercise capacity improvement (clinical data)' ),
			array( 'Injection-site reactions', 'Limited long-term data in humans' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Szeto HH (2014)', 'info' => 'First-in-class cardiolipin-protective compound as a therapeutic agent', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/24655377/' ),
			)
		),
	),

	array(
		'title'    => 'Epitalon Telomere Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Bioregulators',
		'vial'     => '10 mg',
		'badges'   => 'Anti-Aging, Peer-Reviewed',
		'excerpt'  => 'Synthetic tetrapeptide activating telomerase and regulating circadian melatonin production. Khavinson longevity research.',
		'sections' => pd_seed_make_sections(
			'<p>Epitalon (Ala-Glu-Asp-Gly) was developed by Professor Vladimir Khavinson based on the pineal gland peptide Epithalamin. It activates telomerase in somatic cells, leading to telomere elongation. Human fibroblast studies showed cells could exceed the Hayflick limit. Khavinson\'s 15-year study showed 1.6–1.8× reduction in mortality in the treated cohort.</p>',
			'10 mg', 'Once daily (10-day cycles)', 'Short (~minutes)', '10 mg', '1 mL',
			array(
				array( 'Protocol', 'Dose', 'Duration' ),
				array( 'Standard cycle', '10 mg daily', '10 consecutive days' ),
				array( 'Frequency', 'Twice yearly', 'Spring and autumn' ),
			),
			'<p>Reconstitute 10 mg with 1 mL saline → 10 mg/mL. Administer SC or IM. Run 10 consecutive days, then stop. Repeat in 4–6 months.</p>',
			'<p>Khavinson\'s protocols used IM or SC injection. Some researchers use intranasal. Research use only.</p>',
			array( 'Telomere elongation (in vitro and animal data)', 'Telomerase activation', 'Circadian melatonin regulation', 'Longevity markers improvement (human cohort data)', 'Antioxidant enzyme normalisation' ),
			array( 'Very well-tolerated in Khavinson cohort studies', 'Mild injection-site reactions (uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Khavinson V et al. (2003)', 'info' => 'Peptide regulation of aging', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/14501043/' ),
				array( 'name' => 'Khavinson V et al. (2004)', 'info' => 'Epithalamin increases lifespan of fruit flies, mice and rats', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/15161903/' ),
			)
		),
	),

	// ══ BIOREGULATORS ═══════════════════════════════════════════════════════

	array(
		'title'    => '5-Amino-1MQ Dosage Chart',
		'type'     => 'peptide_protocol',
		'category' => 'Bioregulators',
		'vial'     => '10 mg',
		'badges'   => 'Popular',
		'excerpt'  => 'NNMT inhibitor enhancing NAD+ availability and activating SIRT1 in adipose tissue. Studied for obesity and metabolic syndrome.',
		'sections' => pd_seed_make_sections(
			'<p>5-Amino-1MQ (5-amino-1-methylquinolinium) is a small molecule NNMT inhibitor. NNMT is overexpressed in obesity and consumes SAM (S-adenosyl methionine), diverting resources from NAD+ synthesis. Blocking NNMT increases intracellular NAD+ and SAM, activates SIRT1, reduces fat cell size, and inhibits adipogenesis. Significant fat mass reductions in animal models without caloric restriction.</p>',
			'50–100 mg (oral)', 'Once or twice daily', '~6 hr', '10 mg', 'N/A (oral caps)',
			array(
				array( 'Dose', 'Frequency', 'Form' ),
				array( '50 mg', 'Once daily', 'Oral capsule' ),
				array( '100 mg', 'Twice daily', 'Oral capsule' ),
			),
			'<p>Encapsulate powder in standard gelatin capsules. Take with or without food. Divide dose twice daily for steady plasma levels.</p>',
			'<p>Limited human clinical data. Animal studies are compelling. Combination with NAD+ precursors (NMN/NR) may enhance effect. Research use only.</p>',
			array( 'NNMT inhibition → increased NAD+ availability', 'SIRT1 activation in adipose tissue', 'Adipogenesis inhibition', 'Lean mass preservation', 'Metabolic rate support' ),
			array( 'Limited human safety data', 'Potential GI upset (uncommon)', 'Interaction with SAM cycle unclear long-term' ),
			$storage_short_life,
			'<p>For oral capsule form: store capsulated powder at room temperature in a dry, dark place.</p>',
			array(
				array( 'name' => 'Neelakantan H et al. (2019)', 'info' => 'Selective NNMT inhibition by small molecule 5-amino-1MQ', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/30831484/' ),
			)
		),
	),

	array(
		'title'    => 'PT-141 (Bremelanotide) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Sexual Health',
		'vial'     => '10 mg',
		'badges'   => 'Popular, Peer-Reviewed',
		'excerpt'  => 'FDA-approved melanocortin agonist for HSDD. Acts centrally via MC3R/MC4R pathways to enhance sexual desire.',
		'sections' => pd_seed_make_sections(
			'<p>PT-141 (Bremelanotide / Vyleesi) is a cyclic heptapeptide melanocortin receptor agonist. FDA-approved for HSDD in premenopausal women. Unlike PDE-5 inhibitors, it acts centrally through MC3R and MC4R receptors in the hypothalamus — increasing dopaminergic signalling in reward and arousal pathways. Effective in both women and men.</p>',
			'1–1.75 mg SC', 'As needed (max 2× weekly)', '~60–120 min', '10 mg', '5 mL',
			array(
				array( 'Dose', 'Draw (U-100)', 'Timing' ),
				array( '1 mg starting', '5 Units', '45 min before activity' ),
				array( '1.75 mg standard', '~9 Units', '45 min before activity' ),
			),
			'<p>Reconstitute 10 mg with 5 mL BAC water → 2 mg/mL. 1.75 mg = ~8.75 Units. Administer SC to abdomen 45–90 min before desired effect. Do not exceed 2 doses per week.</p>',
			'<p>FDA-approved as Vyleesi for HSDD. Off-label use in men for erectile dysfunction and performance is not approved. Avoid in cardiovascular disease. Research and clinical use only.</p>',
			array( 'Enhanced sexual desire (FDA-proven for HSDD)', 'Central mechanism (not vascular)', 'Rapid onset (~45 min)', 'Effective in both sexes (studies)' ),
			array( 'Nausea (most common — pre-treat with anti-emetic)', 'Flushing', 'Transient blood pressure elevation', 'Hyperpigmentation (long-term, high dose)', 'Fatigue' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Diamond LE et al. (2004)', 'info' => 'Bremelanotide PT-141 in premenopausal women with FSAD', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/15511376/' ),
			)
		),
	),

	array(
		'title'    => 'Thymalin Immune Restoration Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Bioregulators',
		'vial'     => '10 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Thymus-derived peptide bioregulator restoring T-lymphocyte populations and immune competence in immunosenescence.',
		'sections' => pd_seed_make_sections(
			'<p>Thymalin is a polypeptide extract from the thymus gland developed by Khavinson. The thymus involutes with age, reducing T-cell maturation and producing immunosenescence. Thymalin contains multiple thymic peptides that restore T-lymphocyte populations and function, improving both innate and adaptive immunity in aged subjects.</p>',
			'10 mg', 'Once daily (10-day cycles)', 'Short', '10 mg', '1 mL',
			array(
				array( 'Protocol', 'Dose', 'Duration' ),
				array( 'Standard cycle', '10 mg daily', '10 consecutive days' ),
				array( 'Frequency', 'Twice yearly', 'As per Khavinson protocol' ),
			),
			'<p>Reconstitute 10 mg with 1 mL saline → 10 mg/mL. Administer IM or SC. Often combined with Epitalon in the Khavinson longevity protocol.</p>',
			'<p>Most studied in combination with Epitalon in Khavinson\'s long-term cohort trials. Research and clinical use only.</p>',
			array( 'T-lymphocyte population restoration', 'NK cell activity enhancement', 'Immunosenescence reversal (aged cohort data)', 'Infection resistance improvement', 'Mortality reduction in long-term cohort study' ),
			array( 'Excellent tolerability in Khavinson studies', 'Injection-site reactions (mild, uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Khavinson V et al. (2002)', 'info' => 'Peptide bioregulators prolong the life of Drosophila melanogaster', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/11932382/' ),
			)
		),
	),

	array(
		'title'    => 'Pinealon Neuroprotection Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Bioregulators',
		'vial'     => '10 mg',
		'badges'   => 'Nootropic',
		'excerpt'  => 'Synthetic pineal tripeptide (Glu-Asp-Arg) with neuroprotective and circadian regulatory effects.',
		'sections' => pd_seed_make_sections(
			'<p>Pinealon (Glu-Asp-Arg) is a synthetic tripeptide based on bioregulators of the pineal gland. The pineal gland synthesises melatonin and peptides regulating circadian rhythms, seasonal adaptation, and neuroendocrine function. Pinealon is neuroprotective, improves cognitive function, and supports retinal cell viability in preclinical studies.</p>',
			'5–10 mg', 'Once daily', 'Short', '10 mg', '1 mL',
			array(
				array( 'Dose', 'Draw (U-100)', 'Frequency' ),
				array( '5 mg', '5 Units', 'Once daily' ),
				array( '10 mg', '10 Units', 'Once daily' ),
			),
			'<p>Reconstitute 10 mg with 1 mL saline → 10 mg/mL. Administer IM or SC, preferably in the evening. Best run in 10-day cycles as per Khavinson protocols.</p>',
			'<p>Pinealon is part of Khavinson\'s peptide bioregulator class. Research use only outside Russia.</p>',
			array( 'Neuroprotective effects', 'Retinal cell viability support', 'Circadian rhythm regulation', 'Cognitive function support', 'Antioxidant effects in CNS' ),
			array( 'Very well-tolerated in studies', 'Drowsiness (take in evening)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Khavinson VK et al. (2006)', 'info' => 'Pinealon increases cell viability and protein synthesis in primary neurons', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/16489937/' ),
			)
		),
	),

	array(
		'title'    => 'VIP Neuropeptide Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Anti-Inflammatory',
		'vial'     => '2 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Vasoactive Intestinal Peptide. Potent immunomodulator studied for CIRS, mast cell activation, and long COVID.',
		'sections' => pd_seed_make_sections(
			'<p>Vasoactive Intestinal Peptide (VIP) is a 28-amino acid neuropeptide found throughout the nervous, immune, and GI systems. It binds VPAC1 and VPAC2 receptors, producing potent anti-inflammatory effects via cAMP signalling. It is studied for Chronic Inflammatory Response Syndrome (CIRS), mast cell activation syndrome, and long COVID.</p>',
			'50 mcg (intranasal)', 'Twice daily', '~2 min (IV)', '2 mg', '20 mL saline',
			array(
				array( 'Route', 'Dose', 'Frequency' ),
				array( 'Intranasal', '50 mcg', 'Twice daily' ),
				array( 'IV (clinical)', '2–4 mcg/kg over 12 hr', 'Per clinical protocol' ),
			),
			'<p>For intranasal: dilute 2 mg in 20 mL saline → 100 mcg/mL. 50 mcg = 0.5 mL per dose. Use a nasal atomiser. Shake gently before use.</p>',
			'<p>VIP intranasal is used in Shoemaker CIRS protocol. Should be preceded by eradication of biotoxin exposure. Research and clinical use only.</p>',
			array( 'Anti-inflammatory cytokine modulation', 'Bronchodilation', 'Gut motility regulation', 'Mast cell stabilisation', 'CIRS symptom improvement (Shoemaker protocol)' ),
			array( 'Facial flushing (transient)', 'Headache', 'Nausea (uncommon)', 'Aggravation without prior biotoxin removal (CIRS)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Delgado M et al. (2004)', 'info' => 'Vasoactive intestinal peptide generates regulatory dendritic cells', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/15193309/' ),
			)
		),
	),

	// ══ BLENDS ═══════════════════════════════════════════════════════════════

	array(
		'title'    => 'BPC-157 + TB-500 Recovery Stack',
		'type'     => 'peptide_blend',
		'category' => 'Tissue Repair',
		'vial'     => '5 mg + 10 mg',
		'badges'   => 'Popular, Peer-Reviewed',
		'excerpt'  => 'Synergistic tissue repair blend combining BPC-157 systemic healing and TB-500 angiogenic and anti-inflammatory effects.',
		'sections' => pd_seed_make_sections(
			'<p>BPC-157 and TB-500 target complementary aspects of tissue repair. BPC-157 accelerates fibroblast activity and modulates the nitric oxide system for localised repair. TB-500 drives broader angiogenesis via actin upregulation and reduces systemic inflammation. Together they address both the local repair environment and the systemic healing response.</p>',
			'250 mcg BPC + 2 mg TB', 'BPC twice daily / TB twice weekly', 'BPC ~4 hr / TB ~5 days', '5 mg + 10 mg', '2 mL each',
			array(
				array( 'Compound', 'Dose', 'Frequency' ),
				array( 'BPC-157', '250 mcg', 'Twice daily (SC)' ),
				array( 'TB-500', '2 mg', 'Twice weekly (SC or IM)' ),
			),
			'<p>Reconstitute each vial separately. BPC-157 (5 mg / 2 mL → 2,500 mcg/mL). TB-500 (10 mg / 2 mL → 5 mg/mL). Can be combined in the same syringe for injection convenience — check compatibility.</p>',
			'<p>Loading phase: higher TB-500 dose (4–6 mg twice weekly) for weeks 1–4. Maintenance: 2 mg twice weekly. Pair with BPC-157 throughout. Research use only.</p>',
			array( 'Comprehensive tissue repair coverage', 'Reduced healing time vs either alone', 'Anti-inflammatory and angiogenic synergy', 'Systemic + local action' ),
			array( 'Combined side-effect profile of both peptides', 'Mild fatigue in loading phase' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Sikiric P. et al. (2018)', 'info' => 'BPC-157 and Standard of Care: Possible Synergies', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/29506326/' ),
				array( 'name' => 'Goldstein AL. et al. (2012)', 'info' => 'Thymosin beta4: a multifunctional regenerative peptide', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/22448045/' ),
			)
		),
	),

	array(
		'title'    => 'Ipamorelin / CJC-1295 GH Pulse Stack',
		'type'     => 'peptide_blend',
		'category' => 'Growth Factors',
		'vial'     => '2 mg + 2 mg',
		'badges'   => 'Popular',
		'excerpt'  => 'Synergistic GH secretagogue combination. GHRP + GHRH produces 3–10× larger GH pulse than either alone.',
		'sections' => pd_seed_make_sections(
			'<p>Growth hormone release is governed by GHRH (stimulatory) and somatostatin (inhibitory). Ipamorelin reduces somatostatin tone and activates the ghrelin receptor. CJC-1295 simultaneously amplifies the stimulatory GHRH signal. Combined, they produce a GH pulse 3–10× larger than either alone, closely mimicking natural sleep-phase GH release.</p>',
			'200–300 mcg Ipa + 100 mcg CJC', 'Once daily (pre-bed)', '~2 hr / 30 min', '2 mg + 2 mg', '2 mL each',
			array(
				array( 'Compound', 'Dose', 'Draw (U-100)' ),
				array( 'Ipamorelin', '200–300 mcg', '2–3 Units' ),
				array( 'Mod-GRF 1-29', '100 mcg', '1 Unit' ),
				array( 'Combined (same syringe)', '300 + 100 mcg', '4 Units total' ),
			),
			'<p>Reconstitute each with 2 mL BAC water → 1,000 mcg/mL each. Draw Ipamorelin first, then CJC-1295 into same syringe. Administer SC 30–60 min before sleep.</p>',
			'<p>Avoid food 2 hours before and 30 min after injection. Carbohydrates and free fatty acids blunt GH pulse. Cycle: 12 weeks on, 4 weeks off. Research use only.</p>',
			array( 'Synergistic GH pulse (3–10× vs monotherapy)', 'Improved sleep quality', 'Body composition improvement', 'Physiological axis preservation' ),
			array( 'Water retention', 'Mild headache (initial use)', 'Transient flushing' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Raun K. et al. (1998)', 'info' => 'Ipamorelin, the first selective GHRP', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/9849822/' ),
			)
		),
	),

	array(
		'title'    => 'Selank + Semax Nootropic Stack',
		'type'     => 'peptide_blend',
		'category' => 'Nootropic',
		'vial'     => '5 mg + 30 mg',
		'badges'   => 'Nootropic',
		'excerpt'  => 'Anxiolytic and cognitive enhancement stack. Selank reduces anxiety while Semax upregulates BDNF/NGF and working memory.',
		'sections' => pd_seed_make_sections(
			'<p>Selank and Semax operate on complementary pathways. Selank modulates serotonin transport and enkephalinase activity, producing anxiolysis without sedation. Semax drives BDNF and NGF upregulation, enhancing neuroplasticity. The combination creates an anxiolytic-nootropic profile supporting both stress performance and baseline cognitive function.</p>',
			'250 mcg Selank + 200 mcg Semax', 'Twice daily', '~1 hr each', '5 mg + 30 mg', '2 mL + 10 mL',
			array(
				array( 'Compound', 'Dose', 'Route' ),
				array( 'Selank', '250 mcg', 'Intranasal or SC' ),
				array( 'Semax', '200–400 mcg', 'Intranasal (preferred)' ),
			),
			'<p>Administer Semax first (morning, intranasal). Follow with Selank 1–2 hours later or simultaneously for anxiety control. Both can be administered intranasally using diluted solutions.</p>',
			'<p>Do not take Semax within 4 hours of sleep. Both peptides are approved in Russia. Research use only outside Russia/CIS.</p>',
			array( 'Anxiety reduction without sedation', 'BDNF/NGF upregulation', 'Working memory and focus enhancement', 'Stress resilience improvement', 'Immunomodulatory effects (Selank)' ),
			array( 'Insomnia if Semax taken late (Semax)', 'Nasal irritation', 'Fatigue at high Selank doses' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Dolotov OV et al. (2006)', 'info' => 'Semax regulates BDNF expression', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/16529827/' ),
				array( 'name' => 'Semenova TP et al. (2010)', 'info' => 'Effect of Selank on monoamines', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/20091095/' ),
			)
		),
	),

	array(
		'title'    => 'Epitalon + Thymalin Longevity Stack',
		'type'     => 'peptide_blend',
		'category' => 'Bioregulators',
		'vial'     => '10 mg each',
		'badges'   => 'Anti-Aging, Peer-Reviewed',
		'excerpt'  => 'Khavinson\'s classic longevity combination. Epitalon targets pineal/telomere function; Thymalin restores thymic immune competence.',
		'sections' => pd_seed_make_sections(
			'<p>The Epitalon + Thymalin protocol is Khavinson\'s most studied longevity combination, refined over 40 years at the St. Petersburg Institute of Bioregulation and Gerontology. The 15-year follow-up study showed 1.6–2.0× lower age-adjusted mortality in subjects treated twice yearly compared to untreated controls. Epitalon targets pineal and telomere function; Thymalin restores immune competence lost to thymic involution.</p>',
			'10 mg each', 'Once daily (10-day cycles, twice yearly)', 'Short (both)', '10 mg + 10 mg', '1 mL each',
			array(
				array( 'Compound', 'Dose', 'Duration' ),
				array( 'Epitalon', '10 mg/day', '10 consecutive days' ),
				array( 'Thymalin', '10 mg/day', '10 consecutive days (simultaneous)' ),
				array( 'Cycle frequency', '—', 'Twice yearly (Spring + Autumn)' ),
			),
			'<p>Reconstitute each in 1 mL saline. Can be injected separately (IM or SC) or combined in the same syringe. Follow Khavinson\'s twice-yearly cycle protocol.</p>',
			'<p>Over 30 years of clinical research behind this combination. Among the best-documented peptide longevity protocols available. Research and clinical use only.</p>',
			array( 'Combined telomere and immune restoration', '1.6–2.0× mortality reduction (15-yr cohort data)', 'Circadian rhythm normalisation', 'T-lymphocyte population restoration', 'Antioxidant enzyme normalisation' ),
			array( 'Excellent tolerability in all long-term studies', 'Mild injection-site reactions (uncommon)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Khavinson V et al. (2003)', 'info' => 'Peptide regulation of aging — 15-year cohort study results', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/14501043/' ),
			)
		),
	),

	array(
		'title'    => 'BPC-157 + KPV Gut Healing Stack',
		'type'     => 'peptide_blend',
		'category' => 'Anti-Inflammatory',
		'vial'     => '5 mg + 2 mg',
		'badges'   => 'Anti-Inflammatory',
		'excerpt'  => 'Targeted GI healing combination. BPC-157 for mucosal repair; KPV for NF-κB suppression and epithelial anti-inflammation.',
		'sections' => pd_seed_make_sections(
			'<p>For GI-targeted use, BPC-157 and KPV work on complementary pathways. BPC-157 promotes mucosal healing, fistula closure, and GI vascularisation. KPV directly penetrates epithelial cells to suppress NF-κB, reducing production of TNF-α, IL-1β, and IL-6 in the gut wall. Together they address both structural repair and inflammatory resolution in IBD, ulcers, and leaky gut.</p>',
			'250 mcg BPC + 500 mcg KPV', 'Twice daily', 'BPC ~4 hr / KPV ~2 hr', '5 mg + 2 mg', '2 mL each',
			array(
				array( 'Compound', 'Dose', 'Route (for GI)' ),
				array( 'BPC-157', '250 mcg', 'Oral (gelatin caps) or SC' ),
				array( 'KPV', '500 mcg', 'Oral (gelatin caps) or SC' ),
			),
			'<p>For gut-targeted use: encapsulate each dose in gelatin capsules and take orally on an empty stomach. For systemic effect: reconstitute and inject SC. Both can be used together by different routes simultaneously.</p>',
			'<p>Oral BPC-157 and KPV are studied for GI conditions. Oral bioavailability may be lower than SC injection but targets the GI mucosa directly. Research use only.</p>',
			array( 'Mucosal repair and fistula healing', 'NF-κB suppression in gut wall', 'IBD and Crohn\'s disease support', 'Leaky gut barrier restoration', 'Combined anti-inflammatory and structural repair' ),
			array( 'GI discomfort at high oral doses (uncommon)', 'Injection-site reactions (SC route)' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Sikiric P. et al. (2018)', 'info' => 'BPC 157 and Standard of Care', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/29506326/' ),
			)
		),
	),

	// ══ STACKS ═══════════════════════════════════════════════════════════════

	array(
		'title'    => 'Ultimate Recovery Stack',
		'type'     => 'peptide_stack',
		'category' => 'Tissue Repair',
		'vial'     => 'BPC-157 5mg + TB-500 10mg + GHK-Cu 200mg',
		'badges'   => 'Popular',
		'excerpt'  => 'BPC-157 + TB-500 + GHK-Cu comprehensive tissue repair stack addressing systemic healing, angiogenesis, and ECM remodelling.',
		'sections' => pd_seed_make_sections(
			'<p>This three-peptide stack is designed for significant musculoskeletal injuries. BPC-157 manages the local inflammatory environment and fibroblast activation. TB-500 provides broad angiogenic and anti-inflammatory support. GHK-Cu drives ECM remodelling, collagen deposition, and surface wound repair.</p><p>Each peptide addresses a distinct aspect of tissue repair — local repair signalling, systemic vascularisation, and matrix remodelling — for comprehensive, multi-pathway coverage.</p>',
			'See individual protocols', 'See individual protocols', 'See individual protocols', 'Multiple', 'Multiple',
			array(
				array( 'Compound', 'Standard Dose', 'Frequency' ),
				array( 'BPC-157', '250 mcg', 'Twice daily SC' ),
				array( 'TB-500', '2 mg', 'Twice weekly SC/IM' ),
				array( 'GHK-Cu', '1–2 mg/mL', 'Topical or SC daily' ),
			),
			'<p>Reconstitute each peptide separately per individual protocol guides. BPC-157 and TB-500 can be drawn into the same syringe. GHK-Cu is typically topical unless systemic effect is desired.</p>',
			'<p>Run all three simultaneously for acute injury phases (4–8 weeks). Taper to BPC-157 maintenance after initial recovery. Research use only.</p>',
			array( 'Multi-pathway tissue repair coverage', 'Accelerated recovery timeline vs single peptides', 'ECM remodelling (GHK-Cu)', 'Reduced scarring potential' ),
			array( 'Combined side-effect profile of all three', 'Higher protocol complexity and cost' ),
			$storage_short_life, $storage_recon,
			array()
		),
	),

	array(
		'title'    => 'GH Optimisation Stack',
		'type'     => 'peptide_stack',
		'category' => 'Growth Factors',
		'vial'     => 'Ipa 2mg + CJC 2mg + Sermorelin 9mg',
		'badges'   => 'Popular',
		'excerpt'  => 'Triple GH secretagogue stack for maximum pulsatile GH release within physiological parameters.',
		'sections' => pd_seed_make_sections(
			'<p>While Ipamorelin + CJC-1295 is the most common pairing, adding Sermorelin provides an additional GHRH receptor stimulation via a slightly different binding profile. This triple combination produces peak GH pulses while remaining within negative feedback constraints — unlike exogenous HGH which suppresses the HPG axis entirely.</p>',
			'See individual protocols', 'Once daily (pre-bed)', 'See individual protocols', 'Multiple', 'Multiple',
			array(
				array( 'Compound', 'Dose', 'Draw (U-100)' ),
				array( 'Ipamorelin', '200–300 mcg', '2–3 Units' ),
				array( 'CJC-1295 no DAC', '100 mcg', '1 Unit' ),
				array( 'Sermorelin (optional)', '100–200 mcg', '0.5–1 Unit' ),
			),
			'<p>All three can be combined in a single syringe and administered SC 30–60 min before sleep. Fasting 2 hours beforehand maximises GH pulse amplitude.</p>',
			'<p>The triple combination is not necessary for most users — Ipamorelin + CJC-1295 alone is sufficient. Sermorelin adds marginal additional amplitude. Cycle 12 weeks on / 4 weeks off. Research use only.</p>',
			array( 'Maximised pulsatile GH release', 'Physiological axis preservation', 'Body composition improvement', 'Recovery and sleep enhancement' ),
			array( 'Water retention', 'Higher cost and complexity vs dual stack', 'Potential desensitisation (cycle properly)' ),
			$storage_short_life, $storage_recon,
			array()
		),
	),

	array(
		'title'    => 'Cognitive Enhancement Stack',
		'type'     => 'peptide_stack',
		'category' => 'Nootropic',
		'vial'     => 'Semax 30mg + Selank 5mg + Dihexa 100mg',
		'badges'   => 'Nootropic',
		'excerpt'  => 'Semax + Selank + Dihexa neuroenhancement stack combining BDNF upregulation, anxiolysis, and HGF/MET-driven synaptogenesis.',
		'sections' => pd_seed_make_sections(
			'<p>Each peptide targets a distinct pathway. Semax rapidly upregulates BDNF and NGF within hours. Selank reduces anxiety-related cognitive impairment and modulates serotonin. Dihexa drives lasting structural changes — increasing synaptic density and dendritic arborisation — over days to weeks. Together they provide immediate performance enhancement (Semax/Selank) and lasting structural improvement (Dihexa).</p>',
			'See individual protocols', 'See individual protocols', 'Semax ~1 min / Selank ~1 hr / Dihexa weeks', 'Multiple', 'Multiple',
			array(
				array( 'Compound', 'Dose', 'Route' ),
				array( 'Semax', '200–400 mcg', 'Intranasal (morning)' ),
				array( 'Selank', '250 mcg', 'Intranasal (as needed for anxiety)' ),
				array( 'Dihexa', '30–60 mg', 'Oral (daily or every other day)' ),
			),
			'<p>Semax and Selank can be administered intranasally in the morning. Dihexa is taken orally. Given Dihexa\'s exceptionally long duration, consider every-other-day dosing to avoid accumulation.</p>',
			'<p>This is an aggressive nootropic stack. Start each compound individually before combining. Dihexa has minimal human safety data — proceed cautiously. Research use only.</p>',
			array( 'Immediate performance enhancement (Semax/Selank)', 'Lasting synaptogenesis (Dihexa)', 'Anxiety-free cognitive enhancement', 'Multi-target neurotrophin support' ),
			array( 'Limited human safety data for Dihexa', 'Potential overstimulation at high doses', 'Insomnia if Semax taken too late' ),
			$storage_short_life, $storage_recon,
			array()
		),
	),

	array(
		'title'    => 'Longevity & Anti-Aging Stack',
		'type'     => 'peptide_stack',
		'category' => 'Anti-Aging',
		'vial'     => 'Epitalon 10mg + SS-31 500mcg + MOTS-c 5mg + NAD+ 500mg',
		'badges'   => 'Anti-Aging, Peer-Reviewed',
		'excerpt'  => 'Epitalon + SS-31 + MOTS-c + NAD+ targeting telomeres, mitochondria, and metabolic function simultaneously.',
		'sections' => pd_seed_make_sections(
			'<p>This stack addresses the major hallmarks of aging across different cellular compartments. Epitalon targets telomere length and circadian regulation. SS-31 preserves mitochondrial cristae structure and reduces ROS. MOTS-c restores AMPK activity and insulin sensitivity in muscle. NAD+ provides substrate for SIRT1, SIRT3, and PARP enzymes central to DNA repair and metabolic regulation.</p>',
			'See individual protocols', 'Cyclical (see each protocol)', 'See individual protocols', 'Multiple', 'Multiple',
			array(
				array( 'Compound', 'Dose', 'Schedule' ),
				array( 'Epitalon', '10 mg/day', '10-day cycles, twice yearly' ),
				array( 'SS-31', '0.25 mg/kg/day', 'Daily SC, 8-week cycles' ),
				array( 'MOTS-c', '5 mg', 'Three times weekly SC' ),
				array( 'NAD+', '250–500 mg', 'Monthly IV infusion or weekly IM' ),
			),
			'<p>Run Epitalon cycles in spring and autumn. SS-31 and MOTS-c run simultaneously on 8-week cycles. NAD+ IV monthly as a foundation. Adjust based on bloodwork (IGF-1, HbA1c, telomere length panels).</p>',
			'<p>This is the most research-backed anti-aging peptide stack available, combining evidence from multiple independent groups. Bloodwork monitoring is strongly recommended. Research and clinical use only.</p>',
			array( 'Telomere protection (Epitalon)', 'Mitochondrial efficiency (SS-31)', 'Insulin sensitivity restoration (MOTS-c)', 'DNA repair and sirtuin activation (NAD+)', 'Multi-hallmark anti-aging coverage' ),
			array( 'High protocol complexity', 'IV NAD+ requires supervision', 'Significant cost for full stack', 'Limited combined human safety data' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Khavinson V et al. (2003)', 'info' => 'Peptide regulation of aging', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/14501043/' ),
				array( 'name' => 'Szeto HH (2014)', 'info' => 'Cardiolipin-protective compound SS-31', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/24655377/' ),
				array( 'name' => 'Lee C et al. (2015)', 'info' => 'MOTS-c regulates glucose homeostasis', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/25738459/' ),
			)
		),
	),

	array(
		'title'    => 'Metabolic Reset Stack',
		'type'     => 'peptide_stack',
		'category' => 'Metabolic',
		'vial'     => 'AOD 5mg + Tesamorelin 2mg + MOTS-c 5mg + 5-Amino-1MQ 10mg',
		'badges'   => '',
		'excerpt'  => 'AOD-9604 + Tesamorelin + MOTS-c + 5-Amino-1MQ targeting visceral fat, insulin resistance, and mitochondrial efficiency.',
		'sections' => pd_seed_make_sections(
			'<p>This stack targets body composition from four distinct angles. AOD-9604 directly stimulates lipolysis in adipose tissue. Tesamorelin reduces visceral fat through pulsatile GH augmentation (clinical evidence). MOTS-c restores skeletal muscle insulin sensitivity via AMPK. 5-Amino-1MQ inhibits NNMT to redirect NAD+ toward fat oxidation. Together they create a complementary metabolic environment promoting fat loss while preserving lean mass.</p>',
			'See individual protocols', 'See individual protocols', 'See individual protocols', 'Multiple', 'Multiple',
			array(
				array( 'Compound', 'Dose', 'Frequency' ),
				array( 'AOD-9604', '500 mcg–1 mg', 'Daily (fasted AM)' ),
				array( 'Tesamorelin', '2 mg', 'Daily' ),
				array( 'MOTS-c', '5 mg', '3× weekly' ),
				array( '5-Amino-1MQ', '50–100 mg oral', 'Daily' ),
			),
			'<p>Administer AOD-9604 and Tesamorelin fasted in the morning (separate injections or same syringe). MOTS-c on training days. 5-Amino-1MQ oral with or without food. Monitor glucose and lipid panel monthly.</p>',
			'<p>Tesamorelin is FDA-approved for a specific indication; all other use is off-label. Monitor bloodwork closely on this stack. Research use only outside approved indications.</p>',
			array( 'Multi-pathway visceral fat reduction', 'Insulin sensitivity improvement', 'Lean mass preservation', 'NNMT inhibition for enhanced NAD+ / SIRT1 activity' ),
			array( 'Complex protocol requiring monitoring', 'Potential glucose dysregulation (monitor HbA1c)', 'Higher cost for full stack', 'Tesamorelin injection-site reactions' ),
			$storage_short_life, $storage_recon,
			array()
		),
	),

	array(
		'title'    => 'GHRP-2 GH Pulse Protocol',
		'type'     => 'peptide_blend',
		'category' => 'Growth Factors',
		'vial'     => '5 mg',
		'badges'   => 'Popular, Peer-Reviewed',
		'excerpt'  => 'Potent first-generation GHRP with strong GH pulsing. Higher cortisol elevation than Ipamorelin but strong IGF-1 response.',
		'sections' => pd_seed_make_sections(
			'<p>GHRP-2 (Growth Hormone Releasing Peptide-2) is a synthetic hexapeptide GH secretagogue. It is one of the original GHRPs and produces a strong GH pulse with corresponding IGF-1 elevation. Unlike Ipamorelin, GHRP-2 causes moderate cortisol and prolactin elevation. Often combined with a GHRH analogue for synergistic effect.</p>',
			'100–200 mcg', 'Three times daily', '~1 hr', '5 mg', '2 mL',
			array(
				array( 'Dose', 'Draw (U-100)', 'Timing' ),
				array( '100 mcg', '1 Unit', 'Morning, pre-workout, pre-bed' ),
				array( '200 mcg', '2 Units', 'Pre-bed only' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. 100 mcg = 0.4 Units. Administer SC on an empty stomach. 3× daily protocol mirrors natural GH pulse intervals.</p>',
			'<p>GHRP-2 causes cortisol and prolactin elevation more than Ipamorelin. Monitor for signs of hypercortisolism with extended use. Cycle 12 weeks on / 4 weeks off. Research use only.</p>',
			array( 'Strong GH and IGF-1 elevation', 'Muscle recovery and lean mass support', 'Synergistic with GHRH analogues', 'Well-studied safety profile vs newer GHRPs' ),
			array( 'Cortisol elevation (moderate)', 'Prolactin increase', 'Increased appetite (significant)', 'Water retention', 'Fatigue at high doses' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Deghenghi R et al. (1994)', 'info' => 'GH-releasing activity of Hexarelin, a new growth hormone releasing peptide', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/8063989/' ),
			)
		),
	),

	// ══ BATCH: original writeups (not scraped) — review before publish ═══════
	// Missing-field notes live in each entry's `missing` array. Seeder inserts
	// these as draft when `status` => 'draft' so incomplete rows stay unpublished.

	array(
		'title'    => 'Semaglutide (5 mg Vial) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Metabolic / Fat Loss',
		'vial'     => '5 mg',
		'badges'   => 'Clinical Data, Popular',
		'excerpt'  => 'GLP-1 receptor agonist studied for glycemic control and body-weight reduction; long half-life supports once-weekly research dosing.',
		'status'   => 'publish',
		'missing'  => array(),
		'sections' => pd_seed_make_sections(
			'<p>Semaglutide is a long-acting glucagon-like peptide-1 (GLP-1) receptor agonist. In clinical research it slows gastric emptying, increases satiety signalling, and improves insulin secretion in a glucose-dependent manner. Research protocols typically use once-weekly subcutaneous administration because of its extended half-life.</p><p>Research vials are commonly supplied as lyophilized powder (e.g. 5 mg). Exact titration schedules vary by study design; the table below reflects commonly discussed research starting ranges, not a prescription.</p>',
			'0.25–1.0 mg', 'Once weekly', '~7 days', '5 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100 @ 2 mL)' ),
				array( 'Start (Weeks 1–4)', '0.25 mg weekly', '10 Units' ),
				array( 'Titrate (Weeks 5–8)', '0.5 mg weekly', '20 Units' ),
				array( 'Maintenance (if tolerated)', '1.0 mg weekly', '40 Units' ),
			),
			'<p>Reconstitute 5 mg with 2 mL bacteriostatic water → 2.5 mg/mL (2,500 mcg/mL). On a U-100 syringe, 0.25 mg = 10 Units; 0.5 mg = 20 Units; 1.0 mg = 40 Units. Inject subcutaneously (abdomen, thigh, or upper arm). Allow the vial to reach room temperature before reconstitution.</p>',
			'<p>Gastrointestinal effects are dose-related in published trials. Titrate slowly. Not for use outside approved clinical contexts where required by law. Research / educational use framing only.</p>',
			array( 'Appetite reduction and caloric intake decrease in trials', 'Improved glycemic markers in type 2 diabetes studies', 'Clinically documented body-weight reduction with lifestyle support', 'Once-weekly schedule improves adherence vs daily GLP-1s' ),
			array( 'Nausea, vomiting, diarrhea (often early in titration)', 'Constipation', 'Injection-site reactions', 'Rare risk signals for pancreatitis / gallbladder disease in labels — monitor study protocols carefully' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Wilding JPH et al. (2021)', 'info' => 'Once-Weekly Semaglutide in Adults with Overweight or Obesity (STEP 1)', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/33567185/' ),
				array( 'name' => 'Marso SP et al. (2016)', 'info' => 'Semaglutide and Cardiovascular Outcomes in Patients with Type 2 Diabetes (SUSTAIN-6)', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/27633186/' ),
			)
		),
	),

	array(
		'title'    => 'Tirzepatide (10 mg Vial) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Metabolic / Fat Loss',
		'vial'     => '10 mg',
		'badges'   => 'Clinical Data, Popular',
		'excerpt'  => 'Dual GIP/GLP-1 receptor agonist researched for type 2 diabetes and obesity; once-weekly SC titration in major trials.',
		'status'   => 'publish',
		'missing'  => array(
			'Higher doses (7.5–15 mg) need a reconstitution volume matched to syringe capacity — review table before treating as final.',
		),
		'sections' => pd_seed_make_sections(
			'<p>Tirzepatide is a dual agonist of glucose-dependent insulinotropic polypeptide (GIP) and GLP-1 receptors. Clinical programmes (SURPASS, SURMOUNT) report substantial HbA1c and body-weight changes versus placebo and some active comparators. Like other incretin mimetics, research use centres on slow weekly titration to limit gastrointestinal adverse effects.</p>',
			'2.5–10 mg', 'Once weekly', '~5 days', '10 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100 @ 2 mL)' ),
				array( 'Start (Weeks 1–4)', '2.5 mg weekly', '50 Units' ),
				array( 'Step-up', '5 mg weekly', '100 Units (full barrel — or split / use larger reconstitution)' ),
				array( 'Higher research steps', '7.5–10 mg weekly', 'See note — may need more BAC water or multi-draw' ),
			),
			'<p>Reconstitute 10 mg with 2 mL BAC water → 5 mg/mL. Then 2.5 mg = 50 Units; 5 mg = 100 Units on a U-100 1 mL syringe. For doses above 5 mg at this concentration, either increase BAC water volume (e.g. 4 mL → 2.5 mg/mL) so draws stay on-scale, or use a protocol-specific reconstitution table. Inject subcutaneously once weekly.</p>',
			'<p>MISSING / REVIEW: Higher-dose draws (7.5–15 mg) need a reconstitution volume chosen for the syringe on hand — confirm vial size and water volume before publishing a single fixed table. This entry uses a common 10 mg / 2 mL starting frame.</p>',
			array( 'Dual incretin signalling (GIP + GLP-1)', 'Large mean weight-loss magnitudes in SURMOUNT trials', 'Glycemic improvement in SURPASS type 2 diabetes programme', 'Once-weekly administration' ),
			array( 'Nausea, diarrhea, vomiting, constipation', 'Decreased appetite', 'Injection-site reactions', 'Label warnings in approved products include thyroid C-cell tumor risk in rodents — follow local regulatory framing' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Jastreboff AM et al. (2022)', 'info' => 'Tirzepatide Once Weekly for the Treatment of Obesity (SURMOUNT-1)', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/35658024/' ),
				array( 'name' => 'Frias JP et al. (2021)', 'info' => 'Tirzepatide versus Semaglutide Once Weekly in Type 2 Diabetes (SURPASS-2)', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/34170647/' ),
			)
		),
	),

	array(
		'title'    => 'Melanotan II (10 mg Vial) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Other / Specialty',
		'vial'     => '10 mg',
		'badges'   => 'Research Only',
		'excerpt'  => 'Synthetic cyclic α-MSH analogue acting on melanocortin receptors; researched for pigmentation and sexual-arousal pathways.',
		'status'   => 'draft',
		'missing'  => array(
			'Category "Other / Specialty" may need a real peptide_category term on your site — rename if you use different taxonomy.',
			'No large modern RCTs comparable to GLP-1 obesity programmes; evidence quality is mixed / older — keep draft until editorial review.',
			'Nasal vs SC routes differ widely in community reports; this seed covers SC only.',
		),
		'sections' => pd_seed_make_sections(
			'<p>Melanotan II (MT-II) is a synthetic cyclic analogue of α-melanocyte-stimulating hormone. It binds melanocortin receptors (notably MC1R and MC4R) involved in melanogenesis and central pathways linked to sexual arousal. It is distinct from FDA-approved bremelanotide (PT-141), which was derived from related melanocortin research.</p><p>Because safety and quality of research-grade MT-II vary, this protocol is educational only and should remain unpublished until your team reviews sourcing and risk language.</p>',
			'0.25–0.5 mg', 'Every other day (loading) → 1–2× weekly', '~30–60 min (acute effects)', '10 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100 @ 2 mL)' ),
				array( 'Test dose', '0.1–0.25 mg', '2–5 Units' ),
				array( 'Loading (often discussed)', '0.25–0.5 mg EOD', '5–10 Units' ),
				array( 'Maintenance (often discussed)', '0.25–0.5 mg 1–2× / week', '5–10 Units' ),
			),
			'<p>Reconstitute 10 mg with 2 mL BAC water → 5 mg/mL (5,000 mcg/mL). Then 0.25 mg = 5 Units; 0.5 mg = 10 Units on a U-100 syringe. Administer subcutaneously. Start low — nausea and flushing are common at higher first doses.</p>',
			'<p>MT-II is not an approved tanning or sexual-health drug in most jurisdictions. Melanoma risk counselling and UV exposure behaviour matter if pigmentation is the research endpoint. Educational / research framing only.</p>',
			array( 'Melanogenesis / pigmentation pathways via MC1R', 'Melanocortin signalling relevant to arousal research (related to PT-141 lineage)', 'Short acute onset relative to weekly metabolic peptides' ),
			array( 'Nausea and facial flushing (common)', 'Appetite suppression', 'Spontaneous erections / arousal effects', 'Possible freckling or mole darkening — dermatologic monitoring if studying pigmentation', 'Blood-pressure changes reported anecdotally' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Dorr RT et al. (1996)', 'info' => 'Evaluation of Melanotan-II, a superpotent cyclic melanotropic peptide in a pilot phase-I clinical study', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/8773941/' ),
			)
		),
	),

	array(
		'title'    => 'LL-37 (5 mg Vial) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Immune / Inflammation',
		'vial'     => '5 mg',
		'badges'   => 'Peer-Reviewed',
		'excerpt'  => 'Human cathelicidin-derived antimicrobial peptide researched for innate immunity, wound milieux, and inflammatory modulation.',
		'status'   => 'draft',
		'missing'  => array(
			'Human systemic dosing is not standardized like GLP-1 labels — titration table is research-community convention; verify before publish.',
			'Half-life in vivo is short / context-dependent — listed as approximate.',
			'Category term may need creation if "Immune / Inflammation" is new.',
		),
		'sections' => pd_seed_make_sections(
			'<p>LL-37 is the C-terminal peptide of human cathelicidin (hCAP18). It exhibits antimicrobial activity and modulates innate immune signalling, chemotaxis, and epithelial repair processes in preclinical and translational literature. Research interest includes topical and injectable contexts; this seed describes a common lyophilized-vial SC research frame only.</p>',
			'50–100 mcg', 'Once daily', 'Short (minutes–hours; context-dependent)', '5 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100 @ 2 mL)' ),
				array( 'Low research range', '50 mcg daily', '2 Units' ),
				array( 'Common research range', '100 mcg daily', '4 Units' ),
				array( 'Upper community reports', '200 mcg daily', '8 Units' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. Then 50 mcg = 2 Units; 100 mcg = 4 Units. Inject subcutaneously with sterile technique. Some research designs use topical formulations instead — do not mix routes in one protocol page without a separate section.</p>',
			'<p>LL-37 can be proinflammatory at high local concentrations in some models. Keep this entry draft until medical/editorial review of claims language.</p>',
			array( 'Broad antimicrobial activity in vitro', 'Innate immune and chemotactic signalling', 'Interest in wound-healing and barrier research', 'Endogenous human peptide (translational relevance)' ),
			array( 'Injection-site irritation', 'Flu-like symptoms reported in anecdotal injectable use', 'Theoretical inflammatory flare if overdosed locally', 'Limited long-term human injection safety datasets vs approved drugs' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Dürr UH et al. (2006)', 'info' => 'LL-37, the only human member of the cathelicidin family of antimicrobial peptides', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/16737644/' ),
				array( 'name' => 'Overhage J et al. (2008)', 'info' => 'Human host defense peptide LL-37 prevents bacterial biofilm formation', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/18332127/' ),
			)
		),
	),

	array(
		'title'    => 'DSIP (5 mg Vial) Protocol',
		'type'     => 'peptide_protocol',
		'category' => 'Sleep / Recovery',
		'vial'     => '5 mg',
		'badges'   => 'Research Only',
		'excerpt'  => 'Delta sleep-inducing peptide — nonapeptide historically studied for sleep architecture and stress-related neuroendocrine effects.',
		'status'   => 'draft',
		'missing'  => array(
			'Evidence base is older and heterogeneous; modern high-quality RCTs are limited — keep draft.',
			'Sleep outcomes vary; do not claim clinical insomnia treatment without review.',
			'Category "Sleep / Recovery" may be new on your taxonomy.',
		),
		'sections' => pd_seed_make_sections(
			'<p>Delta sleep-inducing peptide (DSIP) is a nonapeptide first described in sleep research. Historical studies examined effects on sleep induction, sleep architecture, and stress-related endocrine markers. Mechanistic understanding remains incomplete compared with modern orexin or GABA-targeted drugs, so language on this page should stay cautious and research-oriented.</p>',
			'100–300 mcg', 'Once nightly', '~15–30 min (acute research reports vary)', '5 mg', '2 mL',
			array(
				array( 'Phase', 'Dose', 'Draw (U-100 @ 2 mL)' ),
				array( 'Start', '100 mcg nightly', '4 Units' ),
				array( 'Common research range', '200 mcg nightly', '8 Units' ),
				array( 'Upper discussed range', '300 mcg nightly', '12 Units' ),
			),
			'<p>Reconstitute 5 mg with 2 mL BAC water → 2,500 mcg/mL. Then 100 mcg = 4 Units; 200 mcg = 8 Units; 300 mcg = 12 Units. Administer subcutaneously in the evening in research protocols that study sleep endpoints.</p>',
			'<p>Do not present DSIP as a proven insomnia therapy. Educational / research use only.</p>',
			array( 'Historical association with delta-wave / sleep research', 'Interest in stress and neuroendocrine modulation', 'Short peptide with straightforward reconstitution math' ),
			array( 'Headache or vivid dreams (anecdotal)', 'Daytime drowsiness if timed poorly', 'Limited contemporary safety characterisation', 'Variable response between individuals in older literature' ),
			$storage_short_life, $storage_recon,
			array(
				array( 'name' => 'Graf MV & Kastin AJ (1984)', 'info' => 'Delta-sleep-inducing peptide (DSIP): a review', 'link' => 'https://pubmed.ncbi.nlm.nih.gov/6149547/' ),
			)
		),
	),

);

// ─── Insert ───────────────────────────────────────────────────────────────────
$inserted = 0;
$updated  = 0;
$skipped  = 0;
$failed   = 0;

$missing_report = array();

foreach ( $protocols as $p ) {
	$existing_id = post_exists( $p['title'], '', '', $p['type'] );
	$post_status = ! empty( $p['status'] ) ? $p['status'] : 'publish';

	if ( $existing_id && ! $force_update ) {
		$skipped++;
		continue;
	}

	if ( $existing_id && $force_update ) {
		// Update existing post meta only — preserve title and any editor changes.
		$pid = $existing_id;
		wp_update_post( array(
			'ID'           => $pid,
			'post_excerpt' => $p['excerpt'],
			'post_content' => '',
			'post_status'  => $post_status,
		) );
	} else {
		$pid = wp_insert_post( array(
			'post_title'   => $p['title'],
			'post_type'    => $p['type'],
			'post_status'  => $post_status,
			'post_excerpt' => $p['excerpt'],
			'post_content' => '',
		) );
	}

	if ( ! $pid || is_wp_error( $pid ) ) {
		echo '<p style="color:red">✗ Failed: ' . esc_html( $p['title'] ) . '</p>';
		$failed++;
		continue;
	}

	update_post_meta( $pid, '_vial_size',         $p['vial'] );
	update_post_meta( $pid, '_protocol_badges',   $p['badges'] );
	update_post_meta( $pid, '_protocol_sections', $p['sections'] );

	if ( ! empty( $p['category'] ) ) {
		$term_id = pd_seed_ensure_term( $p['category'] );
		if ( $term_id ) {
			wp_set_object_terms( $pid, $term_id, 'peptide_category' );
		}
	}

	if ( ! empty( $p['missing'] ) && is_array( $p['missing'] ) ) {
		$missing_report[] = array(
			'title'  => $p['title'],
			'status' => $post_status,
			'notes'  => $p['missing'],
		);
	}

	if ( $existing_id ) { $updated++; } else { $inserted++; }
}

echo '<pre>';
printf( "Mode       : %s\n", $force_update ? '?update=1 (force update existing)' : 'Normal (skip existing)' );
printf( "✅ Inserted : %d new protocols\n", $inserted );
if ( $force_update ) { printf( "🔄 Updated  : %d existing protocols\n", $updated ); }
printf( "⏭  Skipped  : %d already exist\n", $skipped );
if ( $failed ) { printf( "✗  Failed   : %d\n", $failed ); }

echo "\nBreakdown by type:\n";
$counts = array( 'peptide_protocol' => 0, 'peptide_blend' => 0, 'peptide_stack' => 0 );
foreach ( $protocols as $p ) { $counts[ $p['type'] ]++; }
foreach ( $counts as $t => $c ) { printf( "  %-20s %d\n", $t . ':', $c ); }

echo "\nCategories:\n";
$cats = array();
foreach ( $protocols as $p ) { $cats[ $p['category'] ] = ( $cats[ $p['category'] ] ?? 0 ) + 1; }
foreach ( $cats as $c => $n ) { printf( "  %-22s %d\n", $c . ':', $n ); }

if ( $missing_report ) {
	echo "\n── Missing / review notes (keep draft until cleared) ──\n";
	foreach ( $missing_report as $row ) {
		printf( "\n• %s [%s]\n", $row['title'], $row['status'] );
		foreach ( $row['notes'] as $note ) {
			printf( "    – %s\n", $note );
		}
	}
}
echo '</pre>';

// ─── Seed: Calculator page content ───────────────────────────────────────────
echo '<hr><h3>Calculator Page Content</h3>';

require_once get_template_directory() . '/inc/setup/class-theme-pages.php';

$calc_id = absint( ( get_option( 'peptide_dictionary_settings', [] ) )['calculator_page'] ?? 0 );
if ( ! $calc_id ) {
	$calc_page = get_page_by_path( 'calculator' );
	$calc_id   = $calc_page ? $calc_page->ID : 0;
}

if ( ! $calc_id ) {
	echo '<p style="color:orange;">⚠ Calculator page not found. Run <em>Peptide Settings → Theme Pages → Re-create missing pages</em> first, then re-run this seeder.</p>';
} else {
	$ref      = new ReflectionClass( 'PD_Theme_Pages' );
	$method   = $ref->getMethod( 'pattern_calculator' );
	$method->setAccessible( true );
	$new_calc = $method->invoke( null );

	kses_remove_filters();
	$result = wp_update_post( [ 'ID' => $calc_id, 'post_content' => $new_calc ], true );
	kses_init_filters();

	if ( is_wp_error( $result ) ) {
		echo '<p style="color:red;">✗ Failed to update calculator page: ' . esc_html( $result->get_error_message() ) . '</p>';
	} else {
		echo '<p style="color:green;">✅ Calculator page (ID ' . $calc_id . ') content updated — <a href="' . esc_url( get_permalink( $calc_id ) ) . '" target="_blank">View →</a></p>';
	}
}
