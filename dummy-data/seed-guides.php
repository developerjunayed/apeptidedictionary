<?php
/**
 * Dummy Blog / Guides Seeder
 *
 * Inserts sample posts for:
 *   • Guides category  → homepage “Essential Reconstitution Guides”
 *   • Research category → homepage “Latest Articles” + /blog/
 *
 * Safe to re-run (skips titles that already exist). Does not delete Hello World.
 *
 * Usage:
 *   http://yoursite.local/wp-content/themes/peptide-dictionary/dummy-data/seed-guides.php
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

require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

/**
 * Ensure a post category exists by name.
 *
 * @param string $name Category name.
 * @return int Term ID.
 */
function pd_seed_blog_cat( $name ) {
	$cat_id = get_cat_ID( $name );
	if ( ! $cat_id ) {
		$cat_id = wp_create_category( $name, 0 );
	}
	return (int) $cat_id;
}

$guides_cat   = pd_seed_blog_cat( 'Guides' );
$research_cat = pd_seed_blog_cat( 'Research' );

$posts = array(

	// ══ GUIDES (homepage guides strip) ═══════════════════════════════════════

	array(
		'category' => $guides_cat,
		'title'    => "Beginner's Guide to Peptide Reconstitution",
		'excerpt'  => 'Everything you need to know about reconstituting lyophilized peptide powder with bacteriostatic water — step by step, with no chemistry background required.',
		'content'  => '<h2>What is Reconstitution?</h2>
<p>Lyophilized (freeze-dried) peptides arrive as a dry powder. Before use, you dissolve that powder in a sterile liquid — almost always bacteriostatic water (BAC water) — to create an injectable solution.</p>

<h2>What You Need</h2>
<ul>
<li>Peptide vial (lyophilized powder)</li>
<li>Bacteriostatic water (0.9% benzyl alcohol)</li>
<li>U-100 insulin syringes</li>
<li>Alcohol wipes</li>
</ul>

<h2>Step-by-Step Process</h2>
<ol>
<li>Wipe the rubber stopper of both vials with an alcohol swab.</li>
<li>Draw the desired volume of BAC water into the syringe (typically 1–2 mL).</li>
<li>Insert the needle into the peptide vial and slowly inject the water down the glass wall — do not aim directly at the powder.</li>
<li>Gently swirl (do not shake) until the powder is fully dissolved.</li>
<li>Store reconstituted peptide at 2°C–8°C.</li>
</ol>

<h2>Storage</h2>
<p>Reconstituted peptides stored with BAC water typically remain stable for about 28 days when refrigerated. Lyophilized powder can often be stored frozen for longer periods — always follow your product documentation.</p>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $guides_cat,
		'title'    => 'Syringe & Units Conversion Guide for Peptides',
		'excerpt'  => 'Understand U-100, U-50, and U-30 insulin syringes, and how to convert between units, mL, mg, and mcg accurately.',
		'content'  => '<h2>The Syringe Confusion Problem</h2>
<p>Peptide doses are often written in micrograms (mcg) or milligrams (mg) — but insulin syringes are marked in Units. This guide connects those scales.</p>

<h2>Key Conversion: 1 mg = 1,000 mcg</h2>
<p>Work in micrograms when calculating small doses. A 5 mg vial contains 5,000 mcg.</p>

<h2>U-100 Syringe Explained</h2>
<p>A U-100 syringe holds 1.0 mL = 100 Units. Each Unit mark equals 0.01 mL.</p>

<h2>Calculating Your Syringe Draw</h2>
<p>Once you know concentration (mg/mL or mcg/mL), divide your dose by concentration to get mL, then multiply by 100 for U-100 units.</p>
<p>Example: 5 mg vial + 2 mL BAC water → 2.5 mg/mL. A 250 mcg (0.25 mg) dose → 0.10 mL → <strong>10 Units</strong>.</p>

<h2>Quick Reference</h2>
<table>
<thead><tr><th>Syringe</th><th>Capacity</th><th>1 Unit =</th></tr></thead>
<tbody>
<tr><td>U-100</td><td>1.0 mL</td><td>0.01 mL</td></tr>
<tr><td>U-50</td><td>0.5 mL</td><td>0.01 mL</td></tr>
<tr><td>U-30</td><td>0.3 mL</td><td>0.01 mL</td></tr>
</tbody>
</table>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $guides_cat,
		'title'    => 'Peptide Storage: Cold Chain and Stability Guide',
		'excerpt'  => 'How to store lyophilized and reconstituted peptides — temperature, light, freeze-thaw cycles, and shelf-life basics.',
		'content'  => '<h2>Why Storage Matters</h2>
<p>Peptides are fragile molecules. Heat, light, and repeated freeze-thaw cycles can reduce potency. A simple cold-chain habit protects your research materials.</p>

<h2>Lyophilized (Dry Powder) Storage</h2>
<ul>
<li><strong>Short-term:</strong> Refrigerator at 2°C–8°C</li>
<li><strong>Longer-term:</strong> Freezer at −20°C or lower when appropriate for the compound</li>
<li>Protect from light and moisture</li>
<li>Let the vial warm slightly before opening to reduce condensation</li>
</ul>

<h2>Reconstituted (Liquid) Storage</h2>
<ul>
<li>Refrigerate at 2°C–8°C — do not freeze reconstituted solution in most protocols</li>
<li>BAC water supports multi-draw use better than plain sterile water</li>
<li>Discard if cloudy, discolored, or particulate matter appears</li>
</ul>

<h2>Light Sensitivity</h2>
<p>Some peptides are light-sensitive. Prefer opaque storage when product guidance calls for it.</p>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	// ══ RESEARCH ARTICLES (blog / homepage articles) ═════════════════════════

	array(
		'category' => $research_cat,
		'title'    => 'How Peptide Calculators Turn Vial Math Into Syringe Units',
		'excerpt'  => 'A plain-language walkthrough of concentration, draw volume, and U-100 units — the three numbers every reconstitution calculator solves.',
		'content'  => '<h2>Three Numbers, One Draw</h2>
<p>Every reconstitution problem reduces to three values: how much peptide is in the vial, how much bacteriostatic water you add, and how large a dose you want. From those, a calculator derives concentration, milliliters to draw, and insulin-syringe units.</p>

<h2>Concentration First</h2>
<p>Concentration = peptide amount ÷ water volume. Add 2 mL of water to a 5 mg vial and you have 2.5 mg/mL (2,500 mcg/mL). Change the water and the concentration moves — the total peptide does not.</p>

<h2>Dose → Volume → Units</h2>
<p>Divide the target dose by concentration to get milliliters. On a U-100 scale, multiply milliliters by 100 to get units. That is why a 0.10 mL draw is 10 units on every U-100 barrel size.</p>

<h2>Why Barrel Size Still Matters</h2>
<p>30-, 50-, and 100-unit syringes share the same unit math, but mark spacing differs. Smaller barrels make tiny draws easier to hit precisely.</p>

<p>Use the on-site calculator to experiment with water volumes until your dose lands on a clean mark.</p>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $research_cat,
		'title'    => 'GLP-1 Research Peptides: Semaglutide, Tirzepatide, and Beyond',
		'excerpt'  => 'An overview of incretin-pathway research peptides, weekly titration logic, and why reconstitution tables belong next to each protocol.',
		'content'  => '<h2>Why Incretin Peptides Are Everywhere</h2>
<p>GLP-1 (and dual GIP/GLP-1) receptor agonists dominate modern metabolic research conversations. Semaglutide and tirzepatide are the best-known examples, with large clinical programmes documenting glycemic and body-composition endpoints.</p>

<h2>Weekly Titration Is the Pattern</h2>
<p>Because gastrointestinal effects are often dose-related, research protocols typically start low and step up every few weeks. That schedule should appear in both narrative sections and reconstitution tables so writers and readers share one source of truth.</p>

<h2>Vial Size Changes the Draw Math</h2>
<p>A 5 mg vial and a 10 mg vial are not interchangeable without rebuilding concentration. Always pair each published protocol with its vial size, water volume, and unit draws.</p>

<h2>What Belongs on a Protocol Page</h2>
<ul>
<li>Overview with cautious, citation-backed language</li>
<li>Titration phases when the compound uses stepped dosing</li>
<li>Reconstitution table with U-100 draws</li>
<li>Storage cards and references</li>
</ul>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $research_cat,
		'title'    => 'BPC-157 and TB-500: Complementary Tissue-Repair Research',
		'excerpt'  => 'How these two research peptides are commonly discussed together — local repair signalling versus broader actin/angiogenesis themes.',
		'content'  => '<h2>Two Tools, Different Emphases</h2>
<p>BPC-157 is frequently discussed in the context of local tissue and gastrointestinal cytoprotection models. TB-500 (a thymosin β4 fragment theme) is more often framed around actin dynamics, cell migration, and broader regenerative signalling.</p>

<h2>Why Stacks Appear in Protocol Libraries</h2>
<p>Writers often publish a blend or stack page when two compounds are studied or discussed together. Keep dosing tables per compound clear — never blur which vial the units belong to.</p>

<h2>What Readers Need</h2>
<ul>
<li>Separate reconstitution math for each vial</li>
<li>Frequency differences called out explicitly</li>
<li>Linked base peptide articles for mechanism context</li>
<li>Primary literature in the References section</li>
</ul>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $research_cat,
		'title'    => 'Reading PubMed Papers for Peptide Protocol Pages',
		'excerpt'  => 'A practical checklist for writers: what to pull from a paper, what not to overclaim, and how to format References cards.',
		'content'  => '<h2>Start With Primary Sources</h2>
<p>Protocol pages should cite peer-reviewed work whenever claims touch efficacy, safety, or mechanisms. PubMed links keep readers one click from the abstract.</p>

<h2>Writer Checklist</h2>
<ol>
<li>Record authors, year, and a one-line finding for each reference card.</li>
<li>Prefer human clinical data when available; label preclinical models clearly.</li>
<li>Do not invent doses that the paper does not support — use research-community conventions only with cautious wording.</li>
<li>Separate “what the paper measured” from “what a reconstitution table shows.”</li>
</ol>

<h2>Reference Card Format</h2>
<p>Use the References section type: name, short info line, and URL. Keep the shared button label as “View Source” unless your style guide says otherwise.</p>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $research_cat,
		'title'    => 'Choosing BAC Water Volume: Accuracy vs Concentration',
		'excerpt'  => 'More water makes draws larger and easier to measure; less water concentrates the vial. How to pick a volume that fits your syringe.',
		'content'  => '<h2>Water Does Not Change Total Peptide</h2>
<p>Adding more bacteriostatic water dilutes the solution. The vial still holds the same milligrams of peptide — each unit simply carries less.</p>

<h2>When to Use More Water</h2>
<p>Small target doses (for example low-microgram research ranges) often benefit from more water so the plunger travels farther and lands on a readable mark.</p>

<h2>When Less Water Helps</h2>
<p>Larger milligram doses can exceed a 100-unit barrel if the solution is too dilute. Concentrating keeps the draw inside one syringe.</p>

<h2>Practical Workflow</h2>
<ol>
<li>Enter vial size and dose in the calculator.</li>
<li>Try 1 mL, 2 mL, and 3 mL water.</li>
<li>Pick the volume that lands nearest a clean mark on your barrel.</li>
</ol>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),

	array(
		'category' => $research_cat,
		'title'    => 'GH Secretagogues Explained: Ipamorelin, CJC-1295, and GHRP-2',
		'excerpt'  => 'A concise map of GHRH analogues and GHRPs — why combinations appear in blend protocols and what belongs on each page.',
		'content'  => '<h2>Two Levers on the GH Axis</h2>
<p>GHRH analogues (such as mod-GRF / CJC-1295 no-DAC themes) amplify stimulatory signalling. GHRPs (ipamorelin, GHRP-2, hexarelin) act through ghrelin pathways and can reduce somatostatin tone. Combined protocols are common in research libraries because the pulse can be larger than either alone.</p>

<h2>What to Document</h2>
<ul>
<li>Whether the GHRH analogue is DAC or no-DAC — half-life language differs</li>
<li>Empty-stomach timing notes when relevant to GH pulse research</li>
<li>Side-effect differences (appetite, cortisol/prolactin signals with older GHRPs)</li>
</ul>

<h2>Blends vs Singles</h2>
<p>Publish monotherapy pages first, then a blend page that references both. Cross-link with Related Links so readers can move between contexts.</p>

<p><em>Educational and research framing only. Not medical advice.</em></p>',
	),
);

$inserted = 0;
$skipped  = 0;
$failed   = 0;

echo '<h2>Blog / Guides Seeder</h2><pre>';

foreach ( $posts as $p ) {
	$existing = post_exists( $p['title'], '', '', 'post' );
	if ( $existing ) {
		printf( "⏭  Skip   : %s\n", $p['title'] );
		$skipped++;
		continue;
	}

	$pid = wp_insert_post(
		array(
			'post_title'    => $p['title'],
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_excerpt'  => $p['excerpt'],
			'post_content'  => $p['content'],
			'post_category' => array( (int) $p['category'] ),
		),
		true
	);

	if ( ! $pid || is_wp_error( $pid ) ) {
		printf( "✗  Fail   : %s\n", $p['title'] );
		$failed++;
		continue;
	}

	printf( "✅ Insert : %s (ID %d)\n", $p['title'], $pid );
	$inserted++;
}

printf(
	"\nDone. Inserted %d · Skipped %d · Failed %d\n",
	$inserted,
	$skipped,
	$failed
);
printf( "Guides category ID   : %d\n", $guides_cat );
printf( "Research category ID : %d\n", $research_cat );
echo "\nHomepage: Guides → Guides category · Articles → Research (and other non-Guides posts).\n";
echo "Optional: trash the default Hello World post under Posts → All Posts.\n";
echo '</pre>';
