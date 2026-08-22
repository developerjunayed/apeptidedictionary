<?php
/**
 * Dummy Guides Seeder
 *
 * Inserts sample blog posts in the "Guides" category.
 * These appear in the "Essential Reconstitution Guides" homepage section.
 * Run once — safe to re-run (skips posts that already exist by title).
 *
 * Usage: see README.txt in this folder.
 *
 * @package Peptide_Dictionary
 */

// Bootstrap WordPress from theme → wp-content → root.
require_once dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! defined( 'ABSPATH' ) ) {
	die( 'WordPress failed to load.' );
}

// Restrict to admins when run via browser.
if ( ! defined( 'WP_CLI' ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( 'Unauthorised. Log in as an administrator first.' );
}

// wp_create_category() lives in wp-admin/includes/taxonomy.php.
require_once ABSPATH . 'wp-admin/includes/taxonomy.php';

// Ensure the "Guides" category exists.
$cat_id = get_cat_ID( 'Guides' );
if ( ! $cat_id ) {
	$cat_id = wp_create_category( 'Guides', 0 );
}

$guides = array(
	array(
		'title'   => "Beginner's Guide to Peptide Reconstitution",
		'excerpt' => 'Everything you need to know about reconstituting lyophilized peptide powder with Bacteriostatic Water — step by step, with no chemistry background required.',
		'content' => '<h2>What is Reconstitution?</h2>
<p>Lyophilized (freeze-dried) peptides arrive as a dry powder. Before use, you dissolve that powder in a sterile liquid — almost always Bacteriostatic Water (BAC water) — to create an injectable solution.</p>

<h2>What You Need</h2>
<ul>
<li>Peptide vial (lyophilized powder)</li>
<li>Bacteriostatic Water (BAC water with 0.9% benzyl alcohol)</li>
<li>U-100 insulin syringes</li>
<li>Alcohol wipes</li>
</ul>

<h2>Step-by-Step Process</h2>
<ol>
<li>Wipe the rubber stopper of both vials with an alcohol swab.</li>
<li>Draw the desired volume of BAC water into the syringe (typically 1–2 mL).</li>
<li>Insert the needle into the peptide vial and slowly inject the BAC water down the glass wall — do not aim directly at the powder.</li>
<li>Gently swirl (do not shake) until the powder is fully dissolved.</li>
<li>Store reconstituted peptide at 2°C–8°C.</li>
</ol>

<h2>Storage</h2>
<p>Reconstituted peptides stored with BAC water remain stable for 28–60 days when refrigerated. Lyophilized (unreconstituted) powder can be stored in a freezer for 12–24 months.</p>',
	),
	array(
		'title'   => 'Syringe & Units Conversion Guide for Peptides',
		'excerpt' => 'Understand the difference between U-100, U-50, and U-30 insulin syringes, and how to convert between IU (units), mL, mg, and mcg accurately.',
		'content' => '<h2>The Syringe Confusion Problem</h2>
<p>Peptide doses are prescribed in micrograms (mcg) or milligrams (mg) — but your syringe is marked in Units (IU). This guide eliminates the confusion.</p>

<h2>Key Conversion: 1 mg = 1,000 mcg</h2>
<p>Always work in micrograms when calculating peptide doses. A 5 mg vial contains 5,000 mcg.</p>

<h2>U-100 Syringe Explained</h2>
<p>A U-100 syringe holds 1.0 mL = 100 Units. Each Unit mark = 0.01 mL.</p>

<h2>Calculating Your Syringe Draw</h2>
<p>Formula: <strong>Draw (Units) = (Dose mcg ÷ Total mcg in vial) × BAC water mL × 100</strong></p>
<p>Example: 5 mg vial + 2 mL BAC water, target dose 250 mcg → (250 ÷ 5000) × 2 × 100 = <strong>10 Units</strong></p>

<h2>Quick Reference Table</h2>
<table>
<thead><tr><th>Syringe</th><th>Capacity</th><th>1 Unit =</th></tr></thead>
<tbody>
<tr><td>U-100</td><td>1.0 mL</td><td>0.01 mL</td></tr>
<tr><td>U-50</td><td>0.5 mL</td><td>0.01 mL</td></tr>
<tr><td>U-30</td><td>0.3 mL</td><td>0.01 mL</td></tr>
</tbody>
</table>',
	),
	array(
		'title'   => 'Peptide Storage: Cold Chain and Stability Guide',
		'excerpt' => 'How to correctly store lyophilized and reconstituted peptides to preserve potency — covering temperature, light exposure, freeze-thaw cycles, and shelf life.',
		'content' => '<h2>Why Storage Matters</h2>
<p>Peptides are fragile molecules. Improper storage causes degradation, reducing potency or rendering them inactive. This guide covers the complete cold chain from delivery to injection.</p>

<h2>Lyophilized (Dry Powder) Storage</h2>
<ul>
<li><strong>Short-term (up to 3 months):</strong> Refrigerator at 2°C–8°C</li>
<li><strong>Long-term (up to 24 months):</strong> Freezer at –20°C or lower</li>
<li>Keep away from light and moisture</li>
<li>Allow vial to reach room temperature before opening to avoid condensation</li>
</ul>

<h2>Reconstituted (Liquid) Storage</h2>
<ul>
<li>Always refrigerate at 2°C–8°C — never freeze a reconstituted vial</li>
<li>BAC water extends stability to 28–60 days depending on peptide</li>
<li>Sterile water (without preservative) reduces stability to 24–48 hours</li>
</ul>

<h2>Freeze-Thaw Cycles</h2>
<p>Repeated freeze-thaw cycles degrade peptide chains. Lyophilized stock can handle multiple cycles with minimal loss, but reconstituted solutions should never be refrozen.</p>

<h2>Light Sensitivity</h2>
<p>Many peptides are light-sensitive (particularly those containing tryptophan). Store all vials in opaque or amber containers when possible.</p>',
	),
);

$inserted = 0;
$skipped  = 0;

foreach ( $guides as $g ) {
	if ( get_page_by_title( $g['title'], OBJECT, 'post' ) ) {
		$skipped++;
		continue;
	}

	$pid = wp_insert_post( array(
		'post_title'    => $g['title'],
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_excerpt'  => $g['excerpt'],
		'post_content'  => $g['content'],
		'post_category' => array( $cat_id ),
	) );

	if ( $pid && ! is_wp_error( $pid ) ) {
		$inserted++;
	}
}

echo '<pre>';
echo "✅ Inserted : {$inserted} guide posts (category: Guides)\n";
echo "⏭  Skipped  : {$skipped} already exist\n";
echo '</pre>';
