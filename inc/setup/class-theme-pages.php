<?php
/**
 * Theme Pages Manager
 *
 * - Registers a block pattern for every managed page (available in Gutenberg editor).
 * - Auto-creates required WP pages on theme activation and populates them with
 *   the block-pattern content using kses_remove_filters() so block comments survive.
 * - Assigns created page IDs to theme settings automatically.
 * - Adds a "Peptide Dictionary" post-state badge in the admin Pages list.
 * - Registers a "Theme Pages" settings section with page-select dropdowns.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Theme_Pages {

	const META_KEY         = '_pd_theme_page';
	const PATTERN_CATEGORY = 'peptide-dictionary';

	/* ── Boot ────────────────────────────────────────────────────────────── */

	public static function init() {
		// Register block patterns + pattern category.
		add_action( 'init', array( __CLASS__, 'register_patterns' ) );

		// Create pages when the theme is switched on.
		add_action( 'after_switch_theme', array( __CLASS__, 'create_pages' ) );

		// Auto-sync page templates whenever the definition checksum changes.
		add_action( 'wp_loaded', array( __CLASS__, 'maybe_sync_templates' ) );

		// "Re-create missing pages" button handler.
		add_action( 'admin_post_pd_recreate_pages', array( __CLASS__, 'handle_recreate_action' ) );

		// Admin Pages list: badge + column.
		add_filter( 'display_post_states',       array( __CLASS__, 'add_post_state'  ), 10, 2 );
		add_filter( 'manage_pages_columns',       array( __CLASS__, 'add_column'      ) );
		add_action( 'manage_pages_custom_column', array( __CLASS__, 'render_column'   ), 10, 2 );

		// Additional settings fields (Theme Pages section).
		add_action( 'admin_init', array( __CLASS__, 'register_settings_fields' ), 20 );
	}

	/**
	 * Sync _wp_page_template for all managed pages whenever the template
	 * assignments change (detected via a hash of slug→template pairs).
	 * Uses a transient so the DB lookup only runs once per day at most.
	 */
	public static function maybe_sync_templates() {
		$map = array();
		foreach ( self::definitions() as $slug => $def ) {
			if ( $def['template'] ) {
				$map[ $slug ] = $def['template'];
			}
		}

		$hash        = md5( wp_json_encode( $map ) );
		$stored_hash = get_transient( 'pd_template_sync_hash' );

		if ( $stored_hash !== $hash ) {
			// Hash changed (or first run): sync every managed page's template.
			foreach ( $map as $slug => $template ) {
				$pages = get_posts(
					array(
						'name'           => $slug,
						'post_type'      => 'page',
						'post_status'    => array( 'publish', 'draft', 'private' ),
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				if ( $pages ) {
					update_post_meta( $pages[0], '_wp_page_template', $template );
				}
			}

			set_transient( 'pd_template_sync_hash', $hash, DAY_IN_SECONDS );
		}

		// Always ensure the blog page exists and is wired to page_for_posts.
		self::maybe_sync_blog_page();
	}

	/**
	 * Ensure the "blog" page exists and is configured as WordPress's Posts page.
	 * Uses a transient so the DB work runs at most once per hour.
	 */
	private static function maybe_sync_blog_page() {
		if ( get_transient( 'pd_blog_page_synced' ) ) {
			return;
		}

		$opts    = get_option( Peptide_Settings::OPTION_KEY, array() );
		$blog_id = absint( $opts['blog_page'] ?? 0 );

		// If no blog_page setting yet, find or create the page.
		if ( ! $blog_id || 'publish' !== get_post_status( $blog_id ) ) {
			$existing = get_posts( array(
				'name'           => 'blog',
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			) );

			if ( $existing ) {
				$blog_id = $existing[0];
			} else {
				$blog_id = wp_insert_post( array(
					'post_title'  => __( 'Blog & Research', 'peptide-dictionary' ),
					'post_name'   => 'blog',
					'post_status' => 'publish',
					'post_type'   => 'page',
					'post_author' => 1,
				) );
			}

			if ( $blog_id && ! is_wp_error( $blog_id ) ) {
				if ( ! is_array( $opts ) ) {
					$opts = array();
				}
				$opts['blog_page'] = $blog_id;
				update_option( Peptide_Settings::OPTION_KEY, $opts );
			}
		}

		// Sync page_for_posts — only update when it actually differs.
		if ( $blog_id && ! is_wp_error( $blog_id ) && (int) get_option( 'page_for_posts' ) !== (int) $blog_id ) {
			update_option( 'page_for_posts', (int) $blog_id );
			flush_rewrite_rules( false );
		}

		// Ensure page_on_front points at the managed "home" page.
		$front_id = (int) get_option( 'page_on_front' );
		if ( ! $front_id || 'publish' !== get_post_status( $front_id ) ) {
			$home_pages = get_posts( array(
				'name'           => 'home',
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			) );
			if ( $home_pages ) {
				$front_id = $home_pages[0];
				update_option( 'page_on_front', $front_id );
				// Also persist into theme opts so the settings dropdown shows correctly.
				if ( ! isset( $opts['home_page'] ) || absint( $opts['home_page'] ) !== $front_id ) {
					$opts['home_page'] = $front_id;
					update_option( Peptide_Settings::OPTION_KEY, $opts );
				}
			}
		}

		// Set show_on_front = 'page' only when both IDs resolve to published pages.
		if ( $blog_id && $front_id
			&& 'publish' === get_post_status( (int) $blog_id )
			&& 'publish' === get_post_status( (int) $front_id )
		) {
			update_option( 'show_on_front', 'page' );
		}

		set_transient( 'pd_blog_page_synced', 1, HOUR_IN_SECONDS );
	}

	/* ── Page definitions ────────────────────────────────────────────────── */

	/**
	 * Canonical list of managed pages.
	 *
	 * Keys: slug → definition array.
	 * 'content' is the block-pattern content string (Gutenberg block markup).
	 *
	 * @return array[]
	 */
	public static function definitions() {
		return array(

			// Static front page — WordPress uses front-page.php for this.
			'home' => array(
				'title'       => __( 'Home', 'peptide-dictionary' ),
				'template'    => '',
				'setting_key' => 'home_page',
				'label'       => __( 'Homepage', 'peptide-dictionary' ),
				'description' => __( 'Static front page. WordPress uses front-page.php to render it.', 'peptide-dictionary' ),
				'content'     => '',
			),

			// Custom page template — no block content needed.
			'auth' => array(
				'title'       => __( 'Auth', 'peptide-dictionary' ),
				'template'    => 'page-auth.php',
				'setting_key' => 'auth_page',
				'label'       => __( 'Auth Portal', 'peptide-dictionary' ),
				'description' => __( 'Login & registration page. All wp_login_url() links point here.', 'peptide-dictionary' ),
				'content'     => '',
			),

			// Custom page template with request form — no block content.
			'request-protocol' => array(
				'title'       => __( 'Request a Protocol', 'peptide-dictionary' ),
				'template'    => 'page-request-protocol.php',
				'setting_key' => 'request_protocol_page',
				'label'       => __( 'Protocol Request', 'peptide-dictionary' ),
				'description' => __( 'Destination of the "Request a Protocol" button for logged-in users.', 'peptide-dictionary' ),
				'content'     => '',
			),

			'editorial-policy' => array(
				'title'       => __( 'Editorial Policy', 'peptide-dictionary' ),
				'template'    => '',
				'setting_key' => 'editorial_policy_page',
				'label'       => __( 'Editorial Policy', 'peptide-dictionary' ),
				'description' => __( 'Linked from "Editorial standards & corrections" in the evidence footer.', 'peptide-dictionary' ),
				'content'     => self::pattern_editorial_policy(),
			),

			'terms' => array(
				'title'       => __( 'Terms of Service', 'peptide-dictionary' ),
				'template'    => '',
				'setting_key' => 'terms_page',
				'label'       => __( 'Terms of Service', 'peptide-dictionary' ),
				'description' => __( 'Linked from the auth portal footer.', 'peptide-dictionary' ),
				'content'     => self::pattern_terms(),
			),

			'research-policy' => array(
				'title'       => __( 'Research Policy', 'peptide-dictionary' ),
				'template'    => '',
				'setting_key' => 'research_policy_page',
				'label'       => __( 'Research Policy', 'peptide-dictionary' ),
				'description' => __( 'Linked from the auth portal footer.', 'peptide-dictionary' ),
				'content'     => self::pattern_research_policy(),
			),

		// Peptide Reconstitution Calculator — dedicated calculator page.
		'calculator' => array(
			'title'       => __( 'Peptide Reconstitution Calculator', 'peptide-dictionary' ),
			'template'    => '',
			'setting_key' => 'calculator_page',
			'label'       => __( 'Calculator', 'peptide-dictionary' ),
			'description' => __( 'Reconstitution calculator page. Linked from the nav and protocol pages.', 'peptide-dictionary' ),
			'content'     => self::pattern_calculator(),
		),

		// Blog — WordPress "Posts page" (page_for_posts).
		'blog' => array(
			'title'       => __( 'Blog & Research', 'peptide-dictionary' ),
			'template'    => '',
			'setting_key' => 'blog_page',
			'label'       => __( 'Blog Page', 'peptide-dictionary' ),
			'description' => __( 'WordPress Posts page — shows all blog posts (guides, research). Saving this also sets it as page_for_posts.', 'peptide-dictionary' ),
			'content'     => '',
		),
	);
	}

	/* ── Block pattern content builders ─────────────────────────────────── */

	private static function pattern_editorial_policy() {
		return <<<'BLOCK'
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Editorial Policy</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>aPeptideDictionary publishes peptide dosage protocols, reconstitution guides, and pharmacokinetic data exclusively for academic and laboratory research reference. Every piece of content on this platform is subject to the editorial standards described below. Our goal is to provide researchers with the most accurate, current, and transparently sourced information available.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Content Standards</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All dosage charts, reconstitution ratios, vial concentration tables, and titration schedules published on aPeptideDictionary are derived exclusively from peer-reviewed studies indexed in PubMed, ClinicalTrials.gov, or equivalent academic databases. We do not publish anecdotal dosing data, vendor-sourced figures, or community-aggregated reports as primary evidence.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Where multiple peer-reviewed studies report conflicting values, we present all cited figures, note the discrepancy explicitly, and recommend consulting a qualified researcher or healthcare professional before drawing conclusions.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Source Attribution</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every protocol and reconstitution guide includes inline citations with PubMed IDs (PMIDs) or DOI links. Readers can verify any figure independently by following the source links provided. If a source is behind a paywall, we note the journal, volume, and page number so the study can be located through institutional access.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Review Process</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>New protocols submitted by registered researchers are reviewed by our editorial team before publication. Review criteria include: (1) the presence of at least one peer-reviewed primary source, (2) consistency of the dosage data with the cited literature, and (3) appropriate framing as research reference rather than clinical guidance. Protocols that do not meet these criteria are returned to the submitter with feedback.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2,"anchor":"updates-and-corrections"} -->
<h2 class="wp-block-heading" id="updates-and-corrections">Updates &amp; Corrections</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Scientific understanding of peptide pharmacology evolves rapidly. We monitor newly published literature and update existing protocols when new peer-reviewed data emerges. Material updates are noted with a revision timestamp and a brief summary of what changed and why.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>If you identify an error, outdated figure, or missing citation on any page, please use the feedback link at the bottom of that page or contact our editorial team directly. Verified corrections are published within 5 business days. We thank the research community for helping maintain the accuracy of this resource.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Independence &amp; Conflicts of Interest</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>aPeptideDictionary does not accept sponsored content, vendor advertising, or affiliate arrangements that could influence the objectivity of published protocols. Editorial decisions are made solely on the basis of scientific merit and source quality. We do not link to or endorse specific peptide suppliers, compounding pharmacies, or research chemical vendors.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Medical &amp; Legal Disclaimer</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All information published on aPeptideDictionary is strictly for educational and laboratory research reference purposes. Statements on this platform have not been evaluated by the Food and Drug Administration (FDA) or any equivalent regulatory authority. No content on this site is intended to diagnose, treat, cure, or prevent any medical condition. Always consult a licensed physician or qualified healthcare professional before making any health-related decision.</p>
<!-- /wp:paragraph -->
BLOCK;
	}

	private static function pattern_terms() {
		return <<<'BLOCK'
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Terms of Service</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>These Terms of Service ("Terms") govern your access to and use of aPeptideDictionary ("Platform", "we", "us"). By creating an account or accessing any content on this Platform, you agree to be bound by these Terms. If you do not agree, you must discontinue use immediately.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">1. Permitted Use</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>aPeptideDictionary is a research reference platform. All content — including dosage charts, reconstitution calculators, pharmacokinetic data, and protocol guides — is provided exclusively for academic and laboratory research purposes. You may not use any information on this Platform to make clinical decisions, self-administer substances, or advise third parties on medical treatment.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">2. Account Registration</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>To access certain features, including protocol requests, you must register for an account. You agree to provide accurate information at the time of registration and to keep your credentials confidential. You are solely responsible for all activity that occurs under your account. Notify us immediately if you suspect unauthorised access.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">3. Protocol Submissions</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Registered users may submit protocol requests for editorial review. By submitting a request you confirm that: (a) the information provided is accurate to the best of your knowledge, (b) at least one peer-reviewed primary source supports the requested data, and (c) the intended use is strictly for academic research. Submissions that do not meet editorial standards will not be published.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">4. Intellectual Property</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All original content, design, code, and editorial work on aPeptideDictionary is the intellectual property of the Platform operators. Peer-reviewed citations, study abstracts, and journal data remain the property of their respective authors and publishers. You may not reproduce, redistribute, or commercially exploit Platform content without prior written permission.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">5. Disclaimer of Warranties</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>This Platform is provided "as is" and "as available" without warranties of any kind, express or implied, including but not limited to implied warranties of merchantability, fitness for a particular purpose, or non-infringement. We do not warrant that the Platform will be uninterrupted, error-free, or free of harmful components.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">6. Limitation of Liability</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>To the fullest extent permitted by law, aPeptideDictionary and its operators shall not be liable for any indirect, incidental, special, consequential, or punitive damages arising from your use of or inability to use the Platform or its content, even if advised of the possibility of such damages.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">7. Termination</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We reserve the right to suspend or terminate your account at any time if you violate these Terms or engage in conduct we determine to be harmful to the Platform or its users. You may also delete your account at any time by contacting us.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">8. Changes to These Terms</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We may update these Terms from time to time. Material changes will be announced via a notice on the Platform. Continued use after the effective date of any revision constitutes acceptance of the updated Terms.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">9. Governing Law</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>These Terms shall be governed by and construed in accordance with applicable law. Any disputes arising under these Terms shall be subject to the exclusive jurisdiction of the courts in the applicable territory.</p>
<!-- /wp:paragraph -->
BLOCK;
	}

	private static function pattern_research_policy() {
		return <<<'BLOCK'
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Research Policy</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>aPeptideDictionary is built around a single principle: every piece of data published on this platform must be traceable to peer-reviewed scientific literature. This policy describes how we source, validate, and maintain that commitment across all content types.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Scope of This Platform</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>This platform covers synthetic and naturally occurring peptides studied in academic and pre-clinical research settings. Published protocols address reconstitution chemistry, vial concentration mathematics, titration schedules, and pharmacokinetic reference data. We do not publish clinical treatment protocols, prescription dosing guidance, or veterinary dosing recommendations.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Acceptable Primary Sources</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All data published on aPeptideDictionary must be supported by at least one of the following primary source types:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">
<li><strong>PubMed-indexed journal articles</strong> — peer-reviewed studies cited with a valid PMID.</li>
<li><strong>ClinicalTrials.gov records</strong> — registered studies cited with a valid NCT identifier.</li>
<li><strong>Pre-print servers (bioRxiv, medRxiv)</strong> — accepted only when accompanied by a peer-reviewed follow-up publication.</li>
<li><strong>Pharmacopeial monographs</strong> — official compendial references (USP, BP, EP).</li>
</ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>Vendor datasheets, community forums, bodybuilding literature, and anecdotal reports are explicitly excluded as primary evidence.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Protocol Request Policy</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Registered researchers may submit protocol requests through the platform. To be considered for publication, a submission must include:</p>
<!-- /wp:paragraph -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list">
<li>The full peptide name and, where applicable, its CAS registry number.</li>
<li>A clear description of the research application (e.g., reconstitution rationale, titration schema, half-life reference).</li>
<li>At least one PMID or DOI linking to a qualifying primary source.</li>
<li>A brief explanation of why the existing protocol library does not address the request.</li>
</ol>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>Submissions are reviewed within 5–10 business days. The editorial team may request additional sources or clarification before proceeding. Approved protocols are published with full source attribution. Rejected submissions receive feedback explaining the editorial decision.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Data Integrity</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We do not alter, cherry-pick, or aggregate data from primary sources in ways that could misrepresent the original findings. Where unit conversions or concentration calculations are derived from cited data, the derivation method is documented inline so readers can verify the arithmetic independently.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Prohibited Uses</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list">
<li>Using platform content to inform personal medical decisions or self-administration of any substance.</li>
<li>Redistributing, reselling, or commercially licensing platform content without written permission.</li>
<li>Automated scraping, crawling, or bulk downloading of content without prior agreement.</li>
<li>Submitting fabricated, plagiarised, or AI-generated citations as supporting evidence for protocol requests.</li>
<li>Any use that violates applicable laws, including controlled-substance regulations in your jurisdiction.</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Questions &amp; Reporting</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>If you have questions about this Research Policy, believe content on this platform misrepresents its primary sources, or wish to report a policy violation, please contact our editorial team. We take accuracy and policy compliance seriously and will respond to all substantive reports within 5 business days.</p>
<!-- /wp:paragraph -->
BLOCK;
	}

	private static function pattern_calculator() {
		return <<<'BLOCK'
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Peptide Dosage &amp; Reconstitution Calculator</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Use this calculator to plan a research peptide protocol: work out the reconstitution concentration after adding bacteriostatic water, then convert any target dose into insulin-syringe units — with a to-scale syringe showing exactly where to draw on a 30-, 50-, or 100-unit barrel. For educational and research use only.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[peptide_calculator]
<!-- /wp:shortcode -->

<!-- wp:shortcode -->
[pd_info label="In short:"]A peptide calculator converts a <strong>lyophilized peptide vial</strong> and a volume of <strong>bacteriostatic water</strong> into an exact reconstitution concentration, then calculates the <strong>syringe units</strong> needed for your desired dose. Enter the peptide amount, the water you plan to add, and your target dose — the calculator returns the draw volume in milliliters, the units to draw on an insulin syringe, and how many doses each vial holds.[/pd_info]
<!-- /wp:shortcode -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">What Is a Peptide Calculator?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>A peptide calculator is a tool that converts two inputs — the total amount of peptide in your vial and the volume of bacteriostatic water you add — into a precise draw measured in insulin-syringe units. Because research peptide vials arrive as a lyophilized (freeze-dried) powder rather than a ready-to-inject solution, every vial must be reconstituted before any dose can be measured, and the concentration of that solution depends entirely on how much water you add.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>This is where the calculator removes guesswork. Instead of working the conversion by hand each time, you enter the peptide amount, the water volume, and your desired dose, and the calculator returns exactly how much solution to draw. The same tool is also called a <em>peptide reconstitution calculator</em>, a <em>peptide mixing calculator</em>, or a <em>bac water calculator</em>, because reconstitution and dosage calculation are two halves of one problem: first you set a concentration, then you convert your dose into a volume you can actually measure on a syringe.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">How to Use the Peptide Calculator</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The calculator above is built around a simple two-step workflow. Follow these steps to calculate an accurate dose:</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[pd_steps]
1. **Enter the peptide in your vial.** In the Reconstitution card, type the total amount of peptide printed on the vial label — for example, 5 mg or 10 mg. Adding water never changes this total; it only changes how concentrated the solution becomes.
2. **Enter the bacteriostatic water.** Type the volume of bacteriostatic water you plan to add, in milliliters. The calculator instantly shows the resulting concentration in mg/mL and how much peptide sits in a single syringe unit.
3. **Enter your desired dose.** In the Your Dose card, enter the dose from your research protocol and choose mcg or mg. Quick-select chips (100 mcg, 250 mcg, 500 mcg, 1 mg) fill common doses in one tap.
4. **Choose your syringe size.** Select the 30-, 50-, or 100-unit insulin syringe you are using. The on-screen syringe redraws to match, and the calculator recommends a smaller barrel when it would measure your draw more precisely.
5. **Read your draw.** The results panel shows the draw volume in milliliters, the exact units to draw, and how many doses the vial holds. The visual syringe fills to the correct line, and a note reports the nearest measurable mark so your dose lands where the numbers actually are. Use the Copy protocol summary button to save the full calculation.
[/pd_steps]
<!-- /wp:shortcode -->

<!-- wp:paragraph -->
<p>Because every field updates the result in real time, you can raise or lower the water volume and immediately see how it moves the draw — a fast way to find a concentration that places your dose neatly on a syringe mark.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">What Is Peptide Reconstitution?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Peptide reconstitution is the process of dissolving a lyophilized peptide powder in a liquid to create a solution of known concentration. Manufacturers freeze-dry research peptides because removing water dramatically slows chemical degradation, allowing the dry powder to remain stable in storage far longer than a mixed solution would. The trade-off is that a lyophilized peptide cannot be measured or dosed until it is reconstituted.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>To reconstitute a peptide, sterile bacteriostatic water is added slowly to the vial and allowed to dissolve the powder without vigorous shaking. Once mixed, the peptide solution should be stored cold and protected from light, because reconstituted peptides are far less stable than their dry form and begin to degrade over days to weeks. The exact concentration of the finished solution — and therefore every dose you draw from it — is fixed the moment you decide how much water to add.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">How Much Bacteriostatic Water Should You Use?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The volume of bacteriostatic water you add does not change the total amount of peptide in the vial — it only changes the concentration. A 5 mg vial contains 5 mg of peptide whether you add 1 mL or 3 mL of water; more water simply spreads that same 5 mg across a larger volume, so each syringe unit carries less peptide.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Bacteriostatic water contains 0.9% benzyl alcohol, a preservative that suppresses microbial growth and allows a vial to be drawn from repeatedly. In practice the choice of water volume is a balance: more water produces a larger, easier-to-measure draw per dose, which improves accuracy for small doses. Less water produces a higher concentration and a smaller draw, which helps when a dose would otherwise exceed your syringe's capacity. Common volumes are 1 mL, 2 mL, and 3 mL. The calculator lets you test any value in seconds so you can choose a concentration that fits both your dose and your syringe.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Understanding Concentration: mcg, mg, and mL</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Concentration is the amount of peptide in each milliliter of solution, written as mg/mL or mcg/mL. It is the single value that connects your vial to your syringe, and it follows directly from the reconstitution math: <strong>concentration = peptide amount ÷ water volume</strong>. Adding 2 mL of bacteriostatic water to a 5 mg vial gives a concentration of 2.5 mg/mL.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Two conversions make the rest of the arithmetic straightforward. First, 1 mg equals 1,000 mcg, so doses written in micrograms and vials written in milligrams share one scale. Second, an insulin syringe on the U-100 scale holds 100 units in 1 mL, which means 1 unit equals 0.01 mL. Once you know how many milligrams sit in each milliliter, converting a desired dose into units is a matter of dividing the dose by the concentration. The peptide calculator performs every one of these conversions automatically.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Reading the Syringe: Units, Draw Volume, and Barrel Size</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>An insulin syringe on the U-100 scale holds 100 units per milliliter, so the number of units to draw equals the draw volume in milliliters multiplied by 100. A 0.1 mL draw is 10 units; a 0.05 mL draw is 5 units. The calculator reports both the volume and the unit count, and the on-screen syringe fills to the matching line so you can see where the plunger should sit.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Barrel size is where accuracy is won or lost. Insulin syringes are sold in 30-unit (0.3 mL), 50-unit (0.5 mL), and 100-unit (1 mL) barrels, all on the same U-100 scale, so a given dose is the same unit number on every one. What differs is the spacing of the graduation marks: a 30-unit syringe is graduated every half unit, a 50-unit every unit, and a 100-unit every two units. Finer marks make a small draw easier to hit precisely. The calculator applies this principle to recommend the smallest barrel that comfortably fits your draw.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Worked Example: Reconstituting a 5 mg Vial</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Suppose you have a 5 mg vial of a research peptide and you add 2 mL of bacteriostatic water. The concentration is 5 mg ÷ 2 mL = <strong>2.5 mg/mL</strong> (2,500 mcg/mL). Each insulin unit (0.01 mL) therefore contains 25 mcg of peptide.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>If your protocol calls for a 250 mcg dose, the draw volume is 250 ÷ 2,500 = 0.1 mL, which is <strong>10 units</strong> on the U-100 scale. The 5 mg vial holds 5,000 mcg ÷ 250 mcg = <strong>20 full doses</strong>. Reconstitute with 1 mL instead and the concentration doubles to 5 mg/mL — the same 250 mcg dose now draws to just 5 units. Use 3 mL and the concentration falls to ~1.67 mg/mL, pushing that same dose out to ~15 units. Nothing about the peptide changed — only the water volume — yet the number you read on the syringe moved substantially. This is exactly the relationship the calculator makes visible.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Why Accurate Dosage Calculation Matters</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Accurate reconstitution and dosage calculation keep every draw from a vial consistent with the last. Because research peptides are dosed in micrograms and drawn in fractions of a milliliter, a small measurement slip represents a large percentage of the intended dose. A calculator that reports exact units, shows the nearest measurable mark, and steers you toward the right barrel size turns an error-prone hand calculation into a repeatable, precise dosage — the entire point of measuring carefully in a research setting.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Frequently Asked Questions</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">How much bacteriostatic water should I add to a peptide vial?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>There is no single correct volume — the amount of water sets the concentration, not the dose. More water gives a larger, easier-to-measure draw; less water gives a higher concentration and a smaller draw. Enter your vial size and target dose into the calculator and adjust the water until the draw lands on a convenient syringe mark. Common choices are 1 mL, 2 mL, and 3 mL.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">How do I calculate a peptide dose in units?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Divide your desired dose by the solution's concentration to get the draw volume in milliliters, then multiply by 100 to get units on a U-100 insulin syringe. For example, a 250 mcg dose from a 2.5 mg/mL solution is 0.1 mL, or 10 units. The peptide calculator runs this conversion automatically as soon as you enter the dose.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">What syringe size is best for peptides?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Match the barrel to your draw. A 30-unit (0.3 mL) syringe has the finest marks and is most accurate for small doses; a 50-unit (0.5 mL) suits mid-range draws; a 100-unit (1 mL) fits the largest draws. All three use the same U-100 scale, so the unit number is identical — only the precision differs. The calculator recommends the smallest barrel that fits your dose.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">How long does a reconstituted peptide vial last?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Once reconstituted, a peptide solution is far less stable than the dry powder and should be kept refrigerated and away from light. Reconstituted research peptides are generally used within a few weeks, whereas lyophilized powder can remain stable in cold storage for many months. Always follow the storage guidance for your specific compound.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Can I use sterile water instead of bacteriostatic water?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Sterile water contains no preservative, so a vial reconstituted with it offers no protection against microbial growth once opened and is best suited to single-use. Bacteriostatic water contains 0.9% benzyl alcohol, which suppresses microbial growth and makes multi-dose use practical. The calculator's math is identical for either diluent.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">How do I convert mcg to mL?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>You cannot convert micrograms to milliliters without knowing the concentration, because micrograms measure mass and milliliters measure volume. Once the peptide is reconstituted, divide the dose in micrograms by the concentration in mcg/mL to get the volume in milliliters. This is exactly the calculation the peptide calculator performs for you.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[pd_alert label="For research and educational use only."]This peptide calculator and the information above support laboratory and educational reference. Research peptides are not approved for human consumption. Always confirm every calculation independently and consult a qualified professional before making decisions.[/pd_alert]
<!-- /wp:shortcode -->

<!-- wp:shortcode -->
[pd_links]
book-open|/how-to-reconstitute/|How to Reconstitute Peptides
syringe|/syringe-guide/|Syringe &amp; Measurement Guide
snowflake|/peptide-storage-guide/|Peptide Storage Guide
list|/protocols/|All Dosage Protocols
table-2|/peptide-dosage-chart/|Peptide Dosage Chart
[/pd_links]
<!-- /wp:shortcode -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">References</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list">
<li>Lau, J. L., &amp; Dunn, M. K. (2018). Therapeutic peptides: Historical perspectives, current development trends, and future directions. <em>Bioorganic &amp; Medicinal Chemistry</em>, 26(10), 2700–2707. <a href="https://doi.org/10.1016/j.bmc.2017.06.052" target="_blank" rel="noopener noreferrer">https://doi.org/10.1016/j.bmc.2017.06.052</a></li>
<li>Muttenthaler, M., King, G. F., Adams, D. J., &amp; Alewood, P. F. (2021). Trends in peptide drug discovery. <em>Nature Reviews Drug Discovery</em>, 20(4), 309–325. <a href="https://doi.org/10.1038/s41573-020-00135-8" target="_blank" rel="noopener noreferrer">https://doi.org/10.1038/s41573-020-00135-8</a></li>
<li>Manning, M. C., Patel, K., &amp; Borchardt, R. T. (1989). Stability of protein pharmaceuticals. <em>Pharmaceutical Research</em>, 6(11), 903–918. <a href="https://doi.org/10.1023/A:1015929109894" target="_blank" rel="noopener noreferrer">https://doi.org/10.1023/A:1015929109894</a></li>
<li>Stroppel, L., et al. (2023). Antimicrobial preservatives for protein and peptide formulations: An overview. <em>Pharmaceutics</em>, 15(2), 563. <a href="https://doi.org/10.3390/pharmaceutics15020563" target="_blank" rel="noopener noreferrer">https://doi.org/10.3390/pharmaceutics15020563</a></li>
<li>Roy, S., Jung, R., Kerwin, B. A., Randolph, T. W., &amp; Carpenter, J. F. (2005). Effects of benzyl alcohol on aggregation of recombinant human interleukin-1-receptor antagonist in reconstituted lyophilized formulations. <em>Journal of Pharmaceutical Sciences</em>, 94(2), 382–396. <a href="https://doi.org/10.1002/jps.20258" target="_blank" rel="noopener noreferrer">https://doi.org/10.1002/jps.20258</a></li>
<li>Jordan, M. A., et al. (2021). Development of guidelines for accurate measurement of small volume parenteral products using syringes. <em>Hospital Pharmacy</em>, 56(3), 165–171. <a href="https://doi.org/10.1177/0018578719873869" target="_blank" rel="noopener noreferrer">https://doi.org/10.1177/0018578719873869</a></li>
<li>Gnanalingham, M. G., Newland, P., &amp; Smith, C. P. (1998). Accuracy and reproducibility of low dose insulin administration using pen-injectors and syringes. <em>Archives of Disease in Childhood</em>, 79(1), 59–62. <a href="https://doi.org/10.1136/adc.79.1.59" target="_blank" rel="noopener noreferrer">https://doi.org/10.1136/adc.79.1.59</a></li>
</ol>
<!-- /wp:list -->
BLOCK;
	}

	/* ── Block pattern registration ──────────────────────────────────────── */

	/**
	 * Register a custom pattern category and one block pattern per managed page.
	 * Patterns appear in the Gutenberg pattern inserter so admins can reuse them.
	 */
	public static function register_patterns() {
		register_block_pattern_category(
			self::PATTERN_CATEGORY,
			array( 'label' => __( 'Peptide Dictionary', 'peptide-dictionary' ) )
		);

		$pattern_map = array(
			'editorial-policy' => array(
				'title'      => __( 'Editorial Policy Page', 'peptide-dictionary' ),
				'content'    => self::pattern_editorial_policy(),
			),
			'terms'            => array(
				'title'      => __( 'Terms of Service Page', 'peptide-dictionary' ),
				'content'    => self::pattern_terms(),
			),
			'research-policy'  => array(
				'title'      => __( 'Research Policy Page', 'peptide-dictionary' ),
				'content'    => self::pattern_research_policy(),
			),
		);

		foreach ( $pattern_map as $slug => $args ) {
			register_block_pattern(
				'peptide-dictionary/' . $slug,
				array(
					'title'      => $args['title'],
					'content'    => $args['content'],
					'categories' => array( self::PATTERN_CATEGORY ),
					'keywords'   => array( 'peptide', 'dictionary', $slug ),
				)
			);
		}
	}

	/* ── Page creation ───────────────────────────────────────────────────── */

	/**
	 * Create all required theme pages if they don't already exist,
	 * then auto-assign their IDs to the corresponding settings keys.
	 */
	public static function create_pages( $force_content = false ) {
		$opts = get_option( Peptide_Settings::OPTION_KEY, array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}

		foreach ( self::definitions() as $slug => $def ) {
			$page_id = self::ensure_page( $slug, $def, $force_content );
			if ( ! $page_id || empty( $def['setting_key'] ) ) {
				continue;
			}

			// Only overwrite the setting if it points to nothing or a deleted page.
			$current = absint( $opts[ $def['setting_key'] ] ?? 0 );
			if ( ! $current || 'publish' !== get_post_status( $current ) ) {
				$opts[ $def['setting_key'] ] = $page_id;
			}

			// Blog page: sync page_for_posts.
			if ( 'blog' === $slug && (int) get_option( 'page_for_posts' ) !== $page_id ) {
				update_option( 'page_for_posts', $page_id );
				delete_transient( 'pd_blog_page_synced' );
			}

			// Home page: sync page_on_front + show_on_front.
			if ( 'home' === $slug ) {
				update_option( 'page_on_front', $page_id );
				$pfp = (int) get_option( 'page_for_posts' );
				if ( $pfp && 'publish' === get_post_status( $pfp ) ) {
					update_option( 'show_on_front', 'page' );
				}
				delete_transient( 'pd_blog_page_synced' );
			}
		}

		update_option( Peptide_Settings::OPTION_KEY, $opts );
	}

	/**
	 * Ensure a single page exists; create it if needed and populate content.
	 *
	 * @param  string $slug          Post name.
	 * @param  array  $def           Page definition.
	 * @param  bool   $force_content When true, always overwrite content from the
	 *                               definition even if the page already has content
	 *                               (used by the "Re-create pages" admin action).
	 * @return int|false             Page ID on success, false on failure.
	 */
	private static function ensure_page( $slug, $def, $force_content = false ) {
		$existing = get_posts(
			array(
				'name'           => $slug,
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		if ( $existing ) {
			$page_id = $existing[0];
			// Fill content if: page is empty, OR caller requested a force-refresh.
			if ( ! empty( $def['content'] ) ) {
				$page = get_post( $page_id );
				if ( $force_content || ( $page && '' === trim( $page->post_content ) ) ) {
					self::insert_content( $page_id, $def['content'] );
				}
			}
		} else {
			// Create the page first, then insert content separately so that
			// kses_remove_filters() can be scoped tightly around the content update.
			$page_id = wp_insert_post(
				array(
					'post_title'  => $def['title'],
					'post_name'   => $slug,
					'post_status' => 'publish',
					'post_type'   => 'page',
					'post_author' => get_current_user_id() ?: 1,
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				return false;
			}

			if ( ! empty( $def['content'] ) ) {
				self::insert_content( $page_id, $def['content'] );
			}
		}

		// Always sync the template (handles existing pages with the wrong template).
		update_post_meta( $page_id, '_wp_page_template', $def['template'] ?: 'default' );
		update_post_meta( $page_id, self::META_KEY, $slug );

		return (int) $page_id;
	}

	/**
	 * Insert block content into a page.
	 *
	 * WordPress's kses filter strips HTML comments — which are Gutenberg block
	 * delimiters (<!-- wp:heading --> etc.). We remove those filters temporarily,
	 * update via wp_update_post(), then restore them.
	 *
	 * @param int    $page_id Page ID.
	 * @param string $content Block content string.
	 */
	private static function insert_content( $page_id, $content ) {
		// Remove kses content filters so block comments are preserved.
		kses_remove_filters();

		wp_update_post(
			array(
				'ID'           => absint( $page_id ),
				'post_content' => $content,
			)
		);

		// Restore kses filters for the rest of the request.
		kses_init_filters();
	}

	/* ── "Re-create pages" admin action ─────────────────────────────────── */

	public static function handle_recreate_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorised.', 'peptide-dictionary' ) );
		}
		check_admin_referer( 'pd_recreate_pages' );
		self::create_pages( true ); // force-refresh content for all managed pages
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => Peptide_Settings::PAGE_SLUG,
					'pd_pages_done' => '1',
				),
				admin_url( 'edit.php?post_type=peptide' )
			)
		);
		exit;
	}

	/* ── Admin Pages list ────────────────────────────────────────────────── */

	public static function add_post_state( array $states, $post ) {
		$role = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! $role ) {
			return $states;
		}
		$defs  = self::definitions();
		$label = isset( $defs[ $role ]['label'] ) ? $defs[ $role ]['label'] : $role;
		$states['pd_theme_page'] = sprintf(
			'<span style="display:inline-flex;align-items:center;gap:4px;padding:1px 8px;border-radius:20px;background:#e8f5ef;color:#307055;font-size:11px;font-weight:700;border:1px solid #c3ddd0;line-height:1.6;">%s &rsaquo; %s</span>',
			esc_html__( 'Peptide Dictionary', 'peptide-dictionary' ),
			esc_html( $label )
		);
		return $states;
	}

	public static function add_column( array $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pd_theme'] = '<span title="' . esc_attr__( 'Peptide Dictionary managed page', 'peptide-dictionary' ) . '">🌿</span>';
			}
		}
		return $new;
	}

	public static function render_column( $column, $post_id ) {
		if ( 'pd_theme' !== $column ) {
			return;
		}
		$role = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! $role ) {
			echo '<span style="color:#ccc;">—</span>';
			return;
		}
		$defs  = self::definitions();
		$label = isset( $defs[ $role ]['label'] ) ? $defs[ $role ]['label'] : $role;
		printf(
			'<span title="%s" style="font-size:11px;font-weight:600;color:#307055;">✓</span>',
			esc_attr( $label )
		);
	}

	/* ── Settings fields ─────────────────────────────────────────────────── */

	public static function register_settings_fields() {
		add_settings_section(
			'peptide_dictionary_pages',
			__( 'Theme Pages', 'peptide-dictionary' ),
			array( __CLASS__, 'render_section_description' ),
			Peptide_Settings::PAGE_SLUG
		);
		foreach ( self::definitions() as $slug => $def ) {
			add_settings_field(
				$def['setting_key'],
				sprintf( '%s Page', $def['label'] ),
				array( __CLASS__, 'render_page_field' ),
				Peptide_Settings::PAGE_SLUG,
				'peptide_dictionary_pages',
				array(
					'key'         => $def['setting_key'],
					'description' => $def['description'],
				)
			);
		}
	}

	public static function render_section_description() {
		$recreate_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=pd_recreate_pages' ),
			'pd_recreate_pages'
		);
		printf(
			'<p>%s &nbsp;<a href="%s" class="button button-small">%s</a></p>',
			esc_html__( 'These pages are created automatically when the theme activates.', 'peptide-dictionary' ),
			esc_url( $recreate_url ),
			esc_html__( 'Re-create missing pages', 'peptide-dictionary' )
		);
		if ( isset( $_GET['pd_pages_done'] ) ) { // phpcs:ignore
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Pages created / verified successfully.', 'peptide-dictionary' ) . '</p></div>';
		}
	}

	public static function render_page_field( $args ) {
		$key     = $args['key'];
		$current = absint( Peptide_Settings::get( $key, 0 ) );
		wp_dropdown_pages(
			array(
				'name'              => Peptide_Settings::OPTION_KEY . '[' . $key . ']',
				'id'                => 'pd_' . $key,
				'selected'          => $current,
				'show_option_none'  => __( '— Select a page —', 'peptide-dictionary' ),
				'option_none_value' => '0',
			)
		);
		if ( $current ) {
			printf(
				' <a href="%s" target="_blank">%s ↗</a>',
				esc_url( get_edit_post_link( $current ) ),
				esc_html( get_the_title( $current ) )
			);
		}
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
		if ( 'calculator_page' === $key ) {
			echo '<p class="description" style="margin-top:6px;">
				' . esc_html__( 'Embed the calculator anywhere using the shortcode:', 'peptide-dictionary' ) . '
				<code style="background:#f0f0f1;padding:2px 7px;border-radius:3px;font-size:13px;user-select:all;">[peptide_calculator]</code>
				&nbsp;
				<code style="background:#f0f0f1;padding:2px 7px;border-radius:3px;font-size:13px;color:#666;">[peptide_calculator default_mg="5" default_ml="2" default_dose="250"]</code>
			</p>';
		}
	}

	/* ── URL helpers ─────────────────────────────────────────────────────── */

	public static function auth_permalink() {
		return self::page_permalink( 'auth_page', 'auth' );
	}

	public static function request_protocol_permalink() {
		return self::page_permalink( 'request_protocol_page', 'request-protocol' );
	}

	public static function editorial_policy_permalink() {
		return self::page_permalink( 'editorial_policy_page', 'editorial-policy' );
	}

	public static function terms_permalink() {
		return self::page_permalink( 'terms_page', 'terms' );
	}

	public static function research_policy_permalink() {
		return self::page_permalink( 'research_policy_page', 'research-policy' );
	}

	private static function page_permalink( $setting_key, $fallback_slug ) {
		$page_id = absint( Peptide_Settings::get( $setting_key, 0 ) );
		if ( $page_id ) {
			$url = get_permalink( $page_id );
			if ( $url ) {
				return $url;
			}
		}
		$page = get_page_by_path( $fallback_slug );
		return $page ? get_permalink( $page ) : home_url( '/' . $fallback_slug . '/' );
	}

	/**
	 * Helper for templates: return the page ID stored in settings for a given key.
	 *
	 * @param string $setting_key  e.g. 'calculator_page', 'editorial_policy_page'
	 * @return int  0 if not set.
	 */
	public static function setting_id( $setting_key ) {
		return absint( Peptide_Settings::get( $setting_key, 0 ) );
	}

	public static function calculator_permalink() {
		return self::page_permalink( 'calculator_page', 'calculator' );
	}
}

PD_Theme_Pages::init();
