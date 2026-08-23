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
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Peptide Reconstitution Calculator</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Enter your vial size, the volume of bacteriostatic water you are adding, and your target dose. The calculator instantly shows the resulting concentration, exactly how far to draw the syringe plunger, and how many doses your vial contains — all for research reference only.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[peptide_calculator]
<!-- /wp:shortcode -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">How to Use the Calculator</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list">
<li><strong>Enter the peptide vial amount</strong> — this is the milligram figure printed on the vial label (e.g. 2 mg, 5 mg, 10 mg).</li>
<li><strong>Set the bacteriostatic water volume</strong> — the amount in mL you will inject into the vial to reconstitute. A common starting point is 1–2 mL per 5 mg vial.</li>
<li><strong>Enter your target dose</strong> — in mcg or mg, as listed in the protocol you are following. Protocol pages on this site show the research-cited dose range.</li>
<li><strong>Choose your syringe size</strong> — 30-, 50-, or 100-unit insulin syringes are supported. The calculator tells you which syringe gives a mark-landing draw.</li>
<li><strong>Read the results</strong> — the animated syringe diagram shows the exact plunger position. The nearest-mark tip helps you adjust water volume for cleaner, reproducible draws.</li>
</ol>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Reconstitution Best Practices</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Proper reconstitution preserves peptide integrity and ensures consistent dosing across a vial. Follow these steps for every vial:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">
<li><strong>Inject bacteriostatic water slowly down the side</strong> of the vial — not directly onto the lyophilised powder. Direct force can break fragile peptide chains and reduce potency.</li>
<li><strong>Swirl gently, never shake.</strong> Roll the vial between your palms until fully dissolved. Shaking introduces air bubbles and mechanical stress that degrade peptides.</li>
<li><strong>Refrigerate immediately</strong> at 2–8 °C after mixing. Reconstituted peptides stored with bacteriostatic water are typically stable for 28–30 days. Freeze only un-reconstituted lyophilised vials.</li>
<li><strong>Use a fresh syringe</strong> for every preparation. Repeated needle use causes micro-barbs that damage tissue and increase infection risk. 28–31 G insulin syringes (0.3 or 0.5 mL) are standard.</li>
<li><strong>Label each vial</strong> with the peptide name, concentration (mg/mL), date mixed, and expiry date before refrigerating.</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Understanding the Results</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The calculator outputs four key figures:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">
<li><strong>Concentration (mg/mL)</strong> — the amount of peptide per millilitre of solution after reconstitution. A 5 mg vial with 2 mL water = 2.5 mg/mL.</li>
<li><strong>Draw To (units)</strong> — the syringe unit mark to draw to for your target dose. This is the primary output; it is what you physically read off the barrel.</li>
<li><strong>Volume (mL)</strong> — the equivalent volume in millilitres. For reference and cross-checking with non-insulin syringes.</li>
<li><strong>Doses per vial</strong> — how many full doses the reconstituted vial provides at your target dose.</li>
</ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>The <strong>syringe visualiser</strong> shows an animated insulin syringe with your draw position highlighted. If the dose does not land on a printed mark, the calculator suggests adjusting water volume or switching syringe size so every draw is precise and reproducible.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Research Disclaimer</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All content on PeptideDictionary — including this calculator — is intended exclusively for laboratory and academic research reference. Peptides described on this platform are not approved by any regulatory body for human or veterinary use. Nothing on this site constitutes medical advice, diagnosis, or treatment. Always consult primary peer-reviewed literature and qualified professionals before conducting research involving bioactive compounds.</p>
<!-- /wp:paragraph -->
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
