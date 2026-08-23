<?php
/**
 * Shortcode: [peptide_calculator]
 *
 * Renders the full interactive peptide dosage & reconstitution calculator widget.
 * Supports optional pre-fill attributes:
 *
 *   [peptide_calculator default_mg="5" default_ml="2" default_dose="250"]
 *
 * Multiple instances on one page are independent (scoped by UID).
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the shortcode on init.
 */
add_action( 'init', function () {
	add_shortcode( 'peptide_calculator', 'pd_shortcode_calculator' );
} );

/**
 * Shortcode handler for [peptide_calculator].
 *
 * @param array $atts Shortcode attributes.
 * @return string HTML output.
 */
function pd_shortcode_calculator( $atts ) {
	$atts = shortcode_atts(
		array(
			'default_mg'   => 10,
			'default_ml'   => 2,
			'default_dose' => 250,
		),
		$atts,
		'peptide_calculator'
	);

	$default_mg   = floatval( $atts['default_mg'] );
	$default_ml   = floatval( $atts['default_ml'] );
	$default_dose = floatval( $atts['default_dose'] );

	// Unique ID per instance — safe for multiple calculators on one page.
	$uid = 'calc-' . substr( md5( 'sc-' . wp_rand() ), 0, 8 );

	// Enqueue CSS + JS (deferred — safe to call during content rendering).
	wp_enqueue_style(
		'pd-calculator',
		get_template_directory_uri() . '/assets/css/calculator.css',
		array(),
		peptide_asset_version( 'assets/css/calculator.css' )
	);
	wp_enqueue_script(
		'pd-calculator',
		get_template_directory_uri() . '/assets/js/calculator.js',
		array(),
		peptide_asset_version( 'assets/js/calculator.js' ),
		true
	);

	// Queue the init call after the pd-calculator script — bypasses kses filtering.
	wp_add_inline_script(
		'pd-calculator',
		'document.addEventListener("DOMContentLoaded",function(){initPeptideCalculator("' . esc_js( $uid ) . '");});'
	);

	ob_start();
	pd_calculator_widget_html( $uid, $default_mg, $default_ml, $default_dose );
	return ob_get_clean();
}

/**
 * Output the full calculator widget HTML.
 *
 * Extracted here so it can be called from both the shortcode and
 * the calculator section template part if needed.
 *
 * @param string $uid          Unique instance ID (data-calc-uid attribute).
 * @param float  $default_mg   Default peptide vial size in mg.
 * @param float  $default_ml   Default bacteriostatic water volume in ml.
 * @param float  $default_dose Default target dose in mcg.
 */
function pd_calculator_widget_html( $uid, $default_mg = 10, $default_ml = 2, $default_dose = 250 ) {
	$uid          = esc_attr( $uid );
	$default_mg   = esc_attr( $default_mg );
	$default_ml   = esc_attr( $default_ml );
	$default_dose = esc_attr( $default_dose );
	?>
	<div class="pd-calculator-widget" data-calc-uid="<?php echo $uid; ?>">

		<!-- TOP: Reconstitution + Dose cards side by side -->
		<div class="pd-calc-grid">

			<!-- CARD 1: Reconstitution -->
			<div class="pd-calc-card">
				<div>
					<div class="pd-calc-header">
						<span class="pd-calc-step-badge">1</span>
						<span class="pd-calc-icon-wrap" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M9 3h6M9 3v7L4.5 17a2 2 0 0 0 1.8 3h11.4a2 2 0 0 0 1.8-3L15 10V3"/>
								<line x1="6.5" y1="14" x2="17.5" y2="14"/>
							</svg>
						</span>
						<h3 class="pd-calc-title"><?php esc_html_e( 'Reconstitution', 'peptide-dictionary' ); ?></h3>
					</div>
					<p class="pd-calc-desc"><?php esc_html_e( 'Enter the peptide amount in the vial and the volume of bacteriostatic or sterile water you plan to add.', 'peptide-dictionary' ); ?></p>

					<div class="pd-calc-field">
						<label class="pd-calc-widget-label" for="<?php echo $uid; ?>-peptide-mg"><?php esc_html_e( 'Peptide in vial', 'peptide-dictionary' ); ?></label>
						<div class="pd-calc-input-group">
							<input type="number" id="<?php echo $uid; ?>-peptide-mg"
							       data-field="peptide_mg"
							       value="<?php echo $default_mg; ?>"
							       step="any" min="0" />
							<span class="pd-calc-suffix">mg</span>
						</div>
					</div>

					<div class="pd-calc-field">
						<label class="pd-calc-widget-label" for="<?php echo $uid; ?>-water-ml"><?php esc_html_e( 'Bacteriostatic water added', 'peptide-dictionary' ); ?></label>
						<div class="pd-calc-input-group">
							<input type="number" id="<?php echo $uid; ?>-water-ml"
							       data-field="water_ml"
							       value="<?php echo $default_ml; ?>"
							       step="any" min="0" />
							<span class="pd-calc-suffix">mL</span>
						</div>
						<div class="pd-calc-chips">
							<button type="button" class="pd-calc-chip pd-calc-water-chip" data-val="1">1 mL</button>
							<button type="button" class="pd-calc-chip pd-calc-water-chip" data-val="2">2 mL</button>
							<button type="button" class="pd-calc-chip pd-calc-water-chip" data-val="3">3 mL</button>
							<button type="button" class="pd-calc-chip pd-calc-water-chip" data-val="5">5 mL</button>
						</div>
					</div>
				</div>

				<div class="pd-calc-conc-box">
					<div class="pd-calc-conc-main">
						<span class="pd-calc-conc-label"><?php esc_html_e( 'Concentration', 'peptide-dictionary' ); ?></span>
						<span class="pd-calc-conc-value pd-calc-disp-conc">5 mg/mL</span>
					</div>
					<div class="pd-calc-conc-row">
						<span><?php esc_html_e( 'Per 1 unit (0.01 mL)', 'peptide-dictionary' ); ?></span>
						<span class="pd-calc-disp-per1">50 mcg</span>
					</div>
					<div class="pd-calc-conc-row">
						<span><?php esc_html_e( 'Per 10 units (0.1 mL)', 'peptide-dictionary' ); ?></span>
						<span class="pd-calc-disp-per10">500 mcg</span>
					</div>
				</div>
			</div>

			<!-- CARD 2: Your Dose -->
			<div class="pd-calc-card">
				<div>
					<div class="pd-calc-header">
						<span class="pd-calc-step-badge">2</span>
						<span class="pd-calc-icon-wrap" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="m18 2 4 4"/><path d="m17 7 3-3"/>
								<path d="M19 9 8.7 19.3c-1 1-2.5 1-3.4 0l-.6-.6c-1-1-1-2.5 0-3.4L15 5"/>
								<path d="m9 11 4 4"/><path d="m5 19-3 3"/><path d="m14 4 6 6"/>
							</svg>
						</span>
						<h3 class="pd-calc-title"><?php esc_html_e( 'Your Dose', 'peptide-dictionary' ); ?></h3>
					</div>
					<p class="pd-calc-desc"><?php esc_html_e( 'Enter the dose from your protocol and pick the insulin syringe you\'re using.', 'peptide-dictionary' ); ?></p>

					<div class="pd-calc-field">
						<label class="pd-calc-widget-label" for="<?php echo $uid; ?>-target-dose"><?php esc_html_e( 'Target dose per injection', 'peptide-dictionary' ); ?></label>
						<div class="pd-calc-input-group">
							<input type="number" id="<?php echo $uid; ?>-target-dose"
							       data-field="target_dose"
							       value="<?php echo $default_dose; ?>"
							       step="any" min="0" />
							<select data-field="dose_unit" aria-label="<?php esc_attr_e( 'Dose unit', 'peptide-dictionary' ); ?>">
								<option value="mcg" selected>mcg</option>
								<option value="mg">mg</option>
							</select>
						</div>
						<div class="pd-calc-chips">
							<button type="button" class="pd-calc-chip pd-calc-dose-chip" data-val="100"  data-unit="mcg">100 mcg</button>
							<button type="button" class="pd-calc-chip pd-calc-dose-chip" data-val="250"  data-unit="mcg">250 mcg</button>
							<button type="button" class="pd-calc-chip pd-calc-dose-chip" data-val="500"  data-unit="mcg">500 mcg</button>
							<button type="button" class="pd-calc-chip pd-calc-dose-chip" data-val="1"    data-unit="mg">1 mg</button>
						</div>
					</div>

					<div class="pd-calc-field">
						<label class="pd-calc-widget-label" for="<?php echo $uid; ?>-freq">
							<?php esc_html_e( 'Injection frequency', 'peptide-dictionary' ); ?>
							<span style="font-weight:400;opacity:.6;"><?php esc_html_e( '(optional — used to estimate vial duration)', 'peptide-dictionary' ); ?></span>
						</label>
						<div class="pd-calc-input-group">
							<select id="<?php echo $uid; ?>-freq" class="pd-calc-select-full" data-field="injection_freq">
								<option value=""><?php esc_html_e( '— not set —', 'peptide-dictionary' ); ?></option>
								<option value="14"><?php esc_html_e( 'Twice daily',     'peptide-dictionary' ); ?></option>
								<option value="7"><?php  esc_html_e( 'Once daily',      'peptide-dictionary' ); ?></option>
								<option value="3.5"><?php esc_html_e( 'Every other day', 'peptide-dictionary' ); ?></option>
								<option value="3"><?php  esc_html_e( '3× per week',     'peptide-dictionary' ); ?></option>
								<option value="2"><?php  esc_html_e( '2× per week',     'peptide-dictionary' ); ?></option>
								<option value="1"><?php  esc_html_e( 'Once weekly',      'peptide-dictionary' ); ?></option>
							</select>
						</div>
					</div>

					<div>
						<span class="pd-calc-widget-label"><?php esc_html_e( 'Syringe size', 'peptide-dictionary' ); ?></span>
						<div class="pd-calc-syringe-grid">
							<button type="button" class="pd-calc-syringe-btn" data-size="30">
								<div class="pd-calc-syr-size">30</div>
								<div class="pd-calc-syr-sub">unit · 0.3 mL</div>
							</button>
							<button type="button" class="pd-calc-syringe-btn active" data-size="50">
								<div class="pd-calc-syr-size">50</div>
								<div class="pd-calc-syr-sub">unit · 0.5 mL</div>
							</button>
							<button type="button" class="pd-calc-syringe-btn" data-size="100">
								<div class="pd-calc-syr-size">100</div>
								<div class="pd-calc-syr-sub">unit · 1 mL</div>
							</button>
						</div>
					</div>
				</div>
				<p class="pd-calc-syringe-desc"><?php esc_html_e( '50-unit (0.5 mL): 1-unit marks. A good middle ground for draws of roughly 15–45 units.', 'peptide-dictionary' ); ?></p>
			</div>

		</div><!-- /.pd-calc-grid -->

		<!-- BOTTOM: Draw Results card -->
		<div class="pd-calc-card pd-calc-card--draw" style="margin-top:1.25rem;">

			<div class="pd-calc-draw-header">
				<span class="pd-calc-step-badge">3</span>
				<span class="pd-calc-icon-wrap" aria-hidden="true">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>
						<line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/>
						<line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/>
					</svg>
				</span>
				<h3 class="pd-calc-title"><?php esc_html_e( 'Your Draw', 'peptide-dictionary' ); ?></h3>
			</div>

			<!-- Stat cards -->
			<div class="pd-calc-stat-grid">
				<div class="pd-calc-stat-card primary">
					<div class="pd-calc-stat-label"><?php esc_html_e( 'Draw To', 'peptide-dictionary' ); ?></div>
					<div style="display:flex;align-items:baseline;gap:.375rem;">
						<span class="pd-calc-draw-value pd-calc-disp-draw-units">5</span>
						<span class="pd-calc-draw-unit"><?php esc_html_e( 'units', 'peptide-dictionary' ); ?></span>
					</div>
				</div>
				<div class="pd-calc-stat-card">
					<div class="pd-calc-stat-label"><?php esc_html_e( 'Volume', 'peptide-dictionary' ); ?></div>
					<div class="pd-calc-stat-value"><span class="pd-calc-disp-volume">0.05</span><span class="pd-calc-stat-unit">mL</span></div>
				</div>
				<div class="pd-calc-stat-card">
					<div class="pd-calc-stat-label"><?php esc_html_e( 'Doses / Vial', 'peptide-dictionary' ); ?></div>
					<div class="pd-calc-stat-value"><span class="pd-calc-disp-doses-per">40</span></div>
				</div>
				<div class="pd-calc-stat-card">
					<div class="pd-calc-stat-label"><?php esc_html_e( 'Vial Lasts', 'peptide-dictionary' ); ?></div>
					<div class="pd-calc-stat-value pd-calc-disp-vial-lasts" style="color:var(--calc-muted);">—</div>
				</div>
			</div>

			<!-- Syringe SVG -->
			<div class="pd-calc-syringe-wrap">
				<svg viewBox="0 0 700 130" xmlns="http://www.w3.org/2000/svg">
					<defs>
						<linearGradient id="<?php echo $uid; ?>-barrelGrad" x1="0" y1="0" x2="0" y2="1">
							<stop offset="0%"   stop-color="#F1F5F9"/>
							<stop offset="50%"  stop-color="#FFFFFF"/>
							<stop offset="100%" stop-color="#E2E8F0"/>
						</linearGradient>
						<linearGradient id="<?php echo $uid; ?>-fillGrad" x1="0" y1="0" x2="1" y2="0">
							<stop offset="0%"   stop-color="#6aaa8e" stop-opacity=".55"/>
							<stop offset="100%" stop-color="#307055" stop-opacity=".35"/>
						</linearGradient>
						<linearGradient id="<?php echo $uid; ?>-plungerGrad" x1="0" y1="0" x2="0" y2="1">
							<stop offset="0%"   stop-color="#E2E8F0"/>
							<stop offset="100%" stop-color="#94A3B8"/>
						</linearGradient>
						<linearGradient id="<?php echo $uid; ?>-hubGrad" x1="0" y1="0" x2="0" y2="1">
							<stop offset="0%"   stop-color="#94A3B8"/>
							<stop offset="100%" stop-color="#64748B"/>
						</linearGradient>
						<clipPath id="<?php echo $uid; ?>-barrelClip">
							<rect x="90" y="38" width="560" height="44" rx="5"/>
						</clipPath>
					</defs>

					<polygon points="18,60 90,54 90,66" fill="#94A3B8"/>
					<line x1="30" y1="59" x2="90" y2="55.5" stroke="#CBD5E1" stroke-width="1" opacity=".6"/>
					<rect x="82" y="48" width="14" height="24" rx="2" fill="url(#<?php echo $uid; ?>-hubGrad)" stroke="#64748B" stroke-width="1"/>
					<rect x="90" y="38" width="560" height="44" rx="6" fill="url(#<?php echo $uid; ?>-barrelGrad)" stroke="#CBD5E1" stroke-width="2.5"/>
					<rect class="pd-calc-liquid-fill" x="90" y="38" width="0" height="44" rx="0" fill="url(#<?php echo $uid; ?>-fillGrad)" clip-path="url(#<?php echo $uid; ?>-barrelClip)" style="transition:width .35s cubic-bezier(.4,0,.2,1)"/>
					<line class="pd-calc-fill-edge" x1="90" y1="38" x2="90" y2="82" stroke="#307055" stroke-width="2" opacity=".5" style="transition:transform .35s cubic-bezier(.4,0,.2,1)"/>
					<g class="pd-calc-barrel-ticks" clip-path="url(#<?php echo $uid; ?>-barrelClip)"></g>
					<rect class="pd-calc-plunger-rod" x="90" y="56" width="560" height="8" rx="2" fill="#E2E8F0" stroke="#CBD5E1" stroke-width="1" style="transition:x .35s cubic-bezier(.4,0,.2,1)"/>
					<rect x="642" y="34" width="8" height="52" rx="2" fill="url(#<?php echo $uid; ?>-plungerGrad)" stroke="#94A3B8" stroke-width="1.5"/>
					<rect x="92" y="40" width="556" height="8" rx="4" fill="white" opacity=".4"/>
					<g class="pd-calc-arrow" style="transition:transform .35s cubic-bezier(.4,0,.2,1);">
						<text class="pd-calc-arrow-label" x="0" y="20" text-anchor="middle" font-family="JetBrains Mono,monospace" font-size="11" font-weight="700" fill="#EF4444">0</text>
						<polygon points="-6,26 6,26 0,34" fill="#EF4444"/>
					</g>
					<g class="pd-calc-scale-ticks"></g>
					<text x="370" y="125" text-anchor="middle" font-family="Inter,sans-serif" font-size="9" font-weight="700" letter-spacing="2" fill="#94A3B8">UNITS · U-100 SCALE</text>
				</svg>
			</div>

			<!-- Result message -->
			<div class="pd-calc-result-msg ok">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
				<span class="pd-calc-result-text"><?php esc_html_e( 'Lands exactly on the 5.0-unit mark.', 'peptide-dictionary' ); ?></span>
			</div>

			<!-- Nearest-mark hint -->
			<div class="pd-calc-nearest-box" style="display:none;">
				<div class="pd-calc-nearest-warn">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
					<span class="pd-calc-nearest-text"></span>
				</div>
				<p class="pd-calc-nearest-tip"><?php esc_html_e( 'Tip: adjust the water volume slightly so your dose lands on a mark — marks are much easier to hit consistently than the space between them.', 'peptide-dictionary' ); ?></p>
				<div class="pd-calc-better-fit-wrap" style="display:none;">
					<button type="button" class="pd-calc-better-fit-btn">
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 2 4 4m-17 7 3-3M19 9 8.7 19.3c-1 1-2.5 1-3.4 0l-.6-.6c-1-1-1-2.5 0-3.4L15 5m-6 6 4 4"/></svg>
						<span class="pd-calc-better-fit-text"></span>
					</button>
				</div>
			</div>

		</div><!-- /.pd-calc-card (draw) -->

	</div><!-- /.pd-calculator-widget -->
	<?php
}
