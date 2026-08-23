<?php
/**
 * Homepage Template
 *
 * Converts the static/index.html design into a live WordPress template.
 * Sections:
 *   1. Top bar + Header — handled by get_header()
 *   2. Hero
 *   3. Reconstitution Calculator (Alpine.js, fully client-side)
 *   4. Protocol Directory (live WP query, Alpine.js filter tabs)
 *   5. Latest Articles (live WP posts query)
 *   6. Reconstitution Guides (static cards)
 *   7. CTA Banner
 *   8. FAQ Accordion
 *   9. Subscribe / Protocol Request
 *  10. Footer — handled by get_footer()
 *
 * @package Peptide_Dictionary
 */

get_header();

// ─── Live Queries ──────────────────────────────────────────────────────────────

// Protocol directory: latest 3 across all protocol types.
$protocol_query = new WP_Query( array(
	'post_type'      => array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
	'post_status'    => 'publish',
	'posts_per_page' => 3,
	'orderby'        => 'date',
	'order'          => 'DESC',
) );

// Latest blog articles — exclude the "guides" category so they don't
// overlap with the Reconstitution Guides section above.
$guides_cat_id  = get_cat_ID( 'Guides' );
$articles_query = new WP_Query( array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 3,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'category__not_in' => $guides_cat_id ? array( $guides_cat_id ) : array(),
) );

// Map post type slug → human-readable label for cards.
$type_labels = array(
	'peptide_protocol' => array( 'label' => 'Single Peptide' ),
	'peptide_blend'    => array( 'label' => 'Peptide Blend' ),
	'peptide_stack'    => array( 'label' => 'Peptide Stack' ),
);
?>

<main id="primary" class="site-main" x-data="{
	activeFaq: null,
	subscribed: false,
	showToast: false,
	toastMessage: '',
	triggerToast(msg) {
		this.toastMessage = msg;
		this.showToast = true;
		setTimeout(() => { this.showToast = false; }, 3500);
	}
}">

<!-- ════════════════════════════════════════════════════════════════════════════
     HERO
══════════════════════════════════════════════════════════════════════════════ -->
<section class="hero-gradient relative overflow-hidden">
	<div class="absolute inset-0 opacity-10"
	     style="background-image: radial-gradient(circle, #fff 1px, transparent 1px); background-size: 24px 24px;"></div>

	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-24 lg:pt-20 lg:pb-28 relative">
		<div class="grid lg:grid-cols-2 gap-12 items-center">

			<div class="text-white">
				<h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight tracking-tight">
					<strong class="text-[#e85d4c]">a Peptide</strong> Dictionary,<br>
					Backed by Research
				</h1>
				<p class="mt-6 text-lg sm:text-xl text-green-100 max-w-xl leading-relaxed">
					Practical peptide dosage charts, reconstitution guides, and research protocols — every guide sourced from peer-reviewed literature.
				</p>
				<div class="mt-8 flex flex-wrap gap-4">
					<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>"
					   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#e85d4c] hover:bg-[#d14a3a] text-white font-semibold shadow-lg transition">
						<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
						</svg>
						<?php esc_html_e( 'Browse Protocols', 'peptide-dictionary' ); ?>
					</a>
					<a href="#articles"
					   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-semibold backdrop-blur border border-white/20 transition">
						<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
						</svg>
						<?php esc_html_e( 'Latest Articles', 'peptide-dictionary' ); ?>
					</a>
				</div>
			</div>

			<div class="relative">
				<div class="relative rounded-2xl overflow-hidden shadow-2xl bg-white/10 backdrop-blur border border-white/20 aspect-[4/3] max-w-lg mx-auto flex items-center justify-center p-8">
					<div class="text-center">
						<div class="w-24 h-24 mx-auto mb-4 rounded-full bg-gradient-to-br from-brand-400 to-brand-500 flex items-center justify-center">
							<svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
								<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
							</svg>
						</div>
						<div class="inline-block px-3 py-1 rounded-md bg-[#e85d4c] text-white text-xs font-bold mb-2">
							<?php esc_html_e( "BEGINNER'S GUIDE", 'peptide-dictionary' ); ?>
						</div>
						<h3 class="text-white text-xl font-bold"><?php esc_html_e( 'How to Use Peptides', 'peptide-dictionary' ); ?></h3>
						<p class="text-green-100 text-sm mt-1"><?php esc_html_e( 'STEP-BY-STEP', 'peptide-dictionary' ); ?></p>
					</div>
				</div>
			</div>

		</div>
	</div>

	<div class="absolute bottom-0 left-0 right-0">
		<svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">
			<path d="M0 80V40C240 10 480 0 720 20C960 40 1200 70 1440 50V80H0Z" fill="#f9fafb"></path>
		</svg>
	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     RECONSTITUTION CALCULATOR
══════════════════════════════════════════════════════════════════════════════ -->
<section id="calculator" class="py-20 bg-white border-b border-slate-200" x-data="{
	vialAmount: 10,
	vialUnit: 'mg',
	bacWater: 2,
	desiredDose: 250,
	doseUnit: 'mcg',
	syringeType: '100',
	get totalMcg() {
		const val = parseFloat(this.vialAmount);
		if (isNaN(val) || val <= 0) return 0;
		return this.vialUnit === 'mg' ? val * 1000 : val;
	},
	get targetDoseMcg() {
		const val = parseFloat(this.desiredDose);
		if (isNaN(val) || val <= 0) return 0;
		return this.doseUnit === 'mg' ? val * 1000 : val;
	},
	get mcgPerMl() {
		const water = parseFloat(this.bacWater);
		return (water > 0) ? (this.totalMcg / water) : 0;
	},
	get mlPerDose() {
		return (this.mcgPerMl > 0) ? (this.targetDoseMcg / this.mcgPerMl) : 0;
	},
	get syringeUnits() {
		const u = this.mlPerDose * parseFloat(this.syringeType || 100);
		return isNaN(u) || !isFinite(u) || u <= 0 ? '0.0' : u.toFixed(1);
	},
	get totalDoses() {
		if (this.targetDoseMcg <= 0) return 0;
		const d = Math.floor(this.totalMcg / this.targetDoseMcg);
		return isNaN(d) || !isFinite(d) || d <= 0 ? 0 : d;
	}
}">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="max-w-3xl mx-auto text-center mb-12">
			<span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-brand-50 text-brand-600 border border-brand-200 uppercase tracking-wider">
				<?php esc_html_e( 'Interactive Reconstitution Calculator', 'peptide-dictionary' ); ?>
			</span>
			<h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-3 mb-4">
				<?php esc_html_e( 'Peptide Dosage & Volume Calculator', 'peptide-dictionary' ); ?>
			</h2>
			<p class="text-slate-600 text-sm sm:text-base leading-relaxed">
				<?php esc_html_e( 'Calculate exact syringe units, fluid volume in mL, concentration per mL, and total dosage yield per vial cleanly and accurately.', 'peptide-dictionary' ); ?>
			</p>
		</div>

		<div class="grid lg:grid-cols-12 gap-8 items-stretch">

			<!-- Input card -->
			<div class="lg:col-span-7 bg-slate-50 p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6 flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
						<h3 class="text-lg font-bold text-slate-900 flex items-center">
							<i data-lucide="sliders" class="w-5 h-5 text-brand-500 mr-2"></i>
							<?php esc_html_e( 'Vial Parameters', 'peptide-dictionary' ); ?>
						</h3>
						<span class="text-xs font-bold text-brand-600 bg-brand-100/60 px-2.5 py-1 rounded-lg">
							<?php esc_html_e( 'Instant Calculation', 'peptide-dictionary' ); ?>
						</span>
					</div>

					<div class="grid sm:grid-cols-2 gap-5">
						<!-- Vial amount -->
						<div class="sm:col-span-2">
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider">
									<?php esc_html_e( '1. Total Peptide Amount in Vial', 'peptide-dictionary' ); ?>
								</label>
								<div class="flex bg-slate-200/80 p-0.5 rounded-lg text-xs font-bold">
									<button @click="vialUnit = 'mg'" :class="vialUnit === 'mg' ? 'bg-brand-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-md transition-all">mg</button>
									<button @click="vialUnit = 'mcg'" :class="vialUnit === 'mcg' ? 'bg-brand-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-md transition-all">mcg</button>
								</div>
							</div>
							<div class="relative">
								<input type="number" step="any" x-model="vialAmount" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all">
								<span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400 uppercase" x-text="vialUnit">mg</span>
							</div>
							<p class="text-[11px] text-slate-500 mt-1"><?php esc_html_e( 'Stated mass on vial label (e.g. 5mg, 10mg, or 15mg).', 'peptide-dictionary' ); ?></p>
						</div>

						<!-- BAC water -->
						<div class="sm:col-span-2">
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider">
									<?php esc_html_e( '2. Bacteriostatic (BAC) Water Added', 'peptide-dictionary' ); ?>
								</label>
								<div class="flex space-x-1">
									<button @click="bacWater = 1" :class="bacWater == 1 ? 'bg-brand-500 text-white border-brand-500' : 'text-brand-600 hover:bg-brand-50 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">1 mL</button>
									<button @click="bacWater = 2" :class="bacWater == 2 ? 'bg-brand-500 text-white border-brand-500' : 'text-brand-600 hover:bg-brand-50 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">2 mL</button>
									<button @click="bacWater = 3" :class="bacWater == 3 ? 'bg-brand-500 text-white border-brand-500' : 'text-brand-600 hover:bg-brand-50 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">3 mL</button>
								</div>
							</div>
							<div class="relative">
								<input type="number" step="0.1" x-model="bacWater" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all">
								<span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400">mL</span>
							</div>
						</div>

						<!-- Target dose -->
						<div>
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider">
									<?php esc_html_e( '3. Target Dose', 'peptide-dictionary' ); ?>
								</label>
								<div class="flex bg-slate-200/80 p-0.5 rounded-lg text-xs font-bold">
									<button @click="doseUnit = 'mcg'" :class="doseUnit === 'mcg' ? 'bg-brand-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-0.5 rounded-md transition-all">mcg</button>
									<button @click="doseUnit = 'mg'" :class="doseUnit === 'mg' ? 'bg-brand-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-0.5 rounded-md transition-all">mg</button>
								</div>
							</div>
							<div class="relative">
								<input type="number" step="any" x-model="desiredDose" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all">
								<span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400 uppercase" x-text="doseUnit">mcg</span>
							</div>
						</div>

						<!-- Syringe type -->
						<div>
							<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
								<?php esc_html_e( '4. Syringe Type', 'peptide-dictionary' ); ?>
							</label>
							<select x-model="syringeType" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-medium text-sm focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all">
								<option value="100"><?php esc_html_e( 'U-100 (1.0 mL = 100 IU)', 'peptide-dictionary' ); ?></option>
								<option value="50"><?php esc_html_e( 'U-50 (0.5 mL = 50 IU)', 'peptide-dictionary' ); ?></option>
								<option value="30"><?php esc_html_e( 'U-30 (0.3 mL = 30 IU)', 'peptide-dictionary' ); ?></option>
							</select>
						</div>
					</div>
				</div>

				<div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
					<span><?php esc_html_e( 'Standard conversion: 1 mg = 1,000 mcg', 'peptide-dictionary' ); ?></span>
					<button @click="vialAmount=10; vialUnit='mg'; bacWater=2; desiredDose=250; doseUnit='mcg'; triggerToast('<?php esc_attr_e( 'Calculator reset to defaults', 'peptide-dictionary' ); ?>')" class="text-brand-600 font-bold hover:underline">
						<?php esc_html_e( 'Reset Values', 'peptide-dictionary' ); ?>
					</button>
				</div>
			</div>

			<!-- Results card -->
			<div class="lg:col-span-5 bg-gradient-to-br from-slate-900 via-brand-700 to-slate-900 text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-brand-800 flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between pb-4 border-b border-brand-800/80 mb-6">
						<span class="text-xs font-extrabold tracking-widest uppercase text-brand-300">
							<?php esc_html_e( 'Exact Syringe Draw', 'peptide-dictionary' ); ?>
						</span>
						<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-500/20 text-brand-300 border border-brand-500/30">
							<span x-text="'U-' + syringeType">U-100</span> Syringe Standard
						</span>
					</div>

					<div class="text-center py-6 bg-brand-900/40 rounded-2xl border border-brand-800/80 my-2">
						<div class="text-xs text-brand-300 font-bold uppercase tracking-wider mb-1">
							<?php esc_html_e( 'Pull Plunger To:', 'peptide-dictionary' ); ?>
						</div>
						<div class="text-5xl sm:text-6xl font-black font-mono text-white tracking-tight">
							<span x-text="syringeUnits">5.0</span>
							<span class="text-2xl font-bold text-brand-400 ml-1"><?php esc_html_e( 'Units', 'peptide-dictionary' ); ?></span>
						</div>
						<div class="text-xs font-medium text-slate-300 mt-3">
							<?php esc_html_e( 'Volume:', 'peptide-dictionary' ); ?>
							<strong class="text-white font-mono" x-text="mlPerDose > 0 ? mlPerDose.toFixed(3) : '0.000'">0.050</strong> mL
						</div>
					</div>

					<div class="grid grid-cols-2 gap-3 mt-6">
						<div class="bg-slate-900/60 p-4 rounded-xl border border-brand-800/60 text-center">
							<div class="text-xs text-slate-400 font-medium"><?php esc_html_e( 'Total Doses per Vial', 'peptide-dictionary' ); ?></div>
							<div class="text-2xl font-bold font-mono text-white mt-1" x-text="totalDoses">40</div>
						</div>
						<div class="bg-slate-900/60 p-4 rounded-xl border border-brand-800/60 text-center">
							<div class="text-xs text-slate-400 font-medium"><?php esc_html_e( 'Concentration Ratio', 'peptide-dictionary' ); ?></div>
							<div class="text-xl font-bold font-mono text-white mt-1">
								<span x-text="Math.round(mcgPerMl)">5000</span>
								<span class="text-xs font-normal text-slate-400">mcg/mL</span>
							</div>
						</div>
					</div>
				</div>

				<div class="pt-6 border-t border-brand-800/80 mt-4">
					<a href="<?php echo esc_url( home_url( '/calculator/' ) ); ?>"
					   class="block text-center text-sm font-semibold text-brand-300 hover:underline hover:text-white">
						<?php esc_html_e( 'Open the full calculator →', 'peptide-dictionary' ); ?>
					</a>
				</div>
			</div>

		</div>
	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     PROTOCOL DIRECTORY
══════════════════════════════════════════════════════════════════════════════ -->
<section id="directory" class="py-20 bg-emerald-50/40">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
			<div>
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider">
					<?php esc_html_e( 'Literature Sourced', 'peptide-dictionary' ); ?>
				</span>
				<h2 class="text-3xl font-bold text-gray-900 mt-1">
					<?php esc_html_e( 'Peptide Protocol Directory', 'peptide-dictionary' ); ?>
				</h2>
				<p class="text-sm text-gray-600 mt-1">
					<?php esc_html_e( 'Select any protocol to view full research literature, reconstitution math, and dosage charts.', 'peptide-dictionary' ); ?>
				</p>
			</div>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>"
			   style="color:#fff !important;"
			   class="pd-solid-brand-btn shrink-0 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all">
				<?php esc_html_e( 'Browse full archive', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4"></i>
			</a>
		</div>

		<?php if ( $protocol_query->have_posts() ) : ?>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">

			<?php while ( $protocol_query->have_posts() ) : $protocol_query->the_post(); ?>
			<?php
			$ptype       = get_post_type();
			$type_info   = $type_labels[ $ptype ] ?? array( 'label' => ucfirst( str_replace( 'peptide_', '', $ptype ) ), 'filter' => 'single' );
			$type_label  = $type_info['label'];
			$badges_raw  = get_post_meta( get_the_ID(), '_protocol_badges', true );
			$tags        = $badges_raw ? array_map( 'trim', explode( ',', $badges_raw ) ) : array();
			$is_featured = get_post_meta( get_the_ID(), '_is_featured', true );

			// Parse vial size variants (new format: [{label, post_id}, ...]).
			$vial_raw_fp = get_post_meta( get_the_ID(), '_vial_sizes', true );
			if ( empty( $vial_raw_fp ) ) {
				$vial_raw_fp = get_post_meta( get_the_ID(), '_vial_size', true );
			}
			$vial_variants = array();
			if ( ! empty( $vial_raw_fp ) ) {
				$decoded_fp = json_decode( $vial_raw_fp, true );
				if ( is_array( $decoded_fp ) ) {
					foreach ( $decoded_fp as $vi ) {
						if ( is_array( $vi ) && isset( $vi['label'] ) ) {
							$vial_variants[] = array( 'label' => (string) $vi['label'], 'post_id' => absint( $vi['post_id'] ?? 0 ) );
						} elseif ( is_string( $vi ) && $vi !== '' ) {
							$vial_variants[] = array( 'label' => trim( $vi ), 'post_id' => 0 );
						}
					}
				} elseif ( is_string( $vial_raw_fp ) && $vial_raw_fp !== '' ) {
					$vial_variants[] = array( 'label' => trim( $vial_raw_fp ), 'post_id' => 0 );
				}
			}
			?>
			<div class="bg-white rounded-2xl border border-emerald-100 p-6 shadow-sm hover:shadow-md hover:border-brand-600/30 transition-all flex flex-col justify-between group">

				<div>
					<div class="flex items-center justify-between gap-2 mb-4">
						<span class="px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide uppercase bg-emerald-50 text-brand-700 border border-emerald-200/60">
							<?php echo esc_html( $type_label ); ?>
						</span>
						<?php if ( $is_featured ) : ?>
							<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
								★ <?php esc_html_e( 'Featured', 'peptide-dictionary' ); ?>
							</span>
						<?php endif; ?>
					</div>

			<h3 class="text-xl font-bold text-gray-900 mb-3 group-hover:text-brand-600 transition-colors">
					<a href="<?php the_permalink(); ?>" class="hover:text-brand-600 transition-colors" style="color:inherit;text-decoration:none;">
						<?php the_title(); ?>
					</a>
				</h3>

				<?php if ( ! empty( $tags ) ) : ?>
				<div class="flex flex-wrap gap-1.5 mb-4">
					<?php foreach ( $tags as $tag ) : ?>
						<span class="px-2 py-0.5 rounded text-xs text-gray-600 bg-gray-100">
							<?php echo esc_html( $tag ); ?>
						</span>
					<?php endforeach; ?>
				</div>
				<?php else : ?>
				<div class="mb-4"></div>
				<?php endif; ?>

		<div class="space-y-2 text-xs text-gray-600 border-t border-emerald-100/60 pt-4 mb-4">
			<?php
			// Show the first vial label as plain-text info (compact).
			$first_vial_label = ! empty( $vial_variants ) ? $vial_variants[0]['label'] : '';
			if ( $first_vial_label ) :
			?>
			<div class="flex items-center gap-3 text-[11px]">
				<span class="uppercase tracking-wider text-gray-400 font-semibold">Vial</span>
				<span class="font-mono font-bold text-slate-700"><?php echo esc_html( $first_vial_label ); ?></span>
			</div>
			<?php endif; ?>

			<?php if ( ! empty( $vial_variants ) ) : ?>
			<div>
				<span class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 block mb-1.5"><?php esc_html_e( 'Available Sizes', 'peptide-dictionary' ); ?></span>
				<div class="flex flex-wrap gap-1.5">
					<?php foreach ( $vial_variants as $vv ) :
						$vv_url = ( ! empty( $vv['post_id'] ) ) ? get_permalink( (int) $vv['post_id'] ) : get_permalink();
						if ( ! $vv_url ) { $vv_url = get_permalink(); }
					?>
					<a href="<?php echo esc_url( $vv_url ); ?>"
					   class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-brand-600 hover:bg-brand-700 text-white border-0 transition-all font-mono whitespace-nowrap shadow-sm"
					   style="color:#fff!important;">
						<?php echo esc_html( $vv['label'] ); ?>
					</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php elseif ( get_the_excerpt() ) : ?>
			<div class="text-gray-500 line-clamp-2"><?php the_excerpt(); ?></div>
			<?php endif; ?>
		</div>
			</div>

			<?php if ( empty( $vial_variants ) ) : ?>
			<a href="<?php the_permalink(); ?>"
			   style="color:#fff !important;"
			   class="pd-protocol-card-btn w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-700 border-0 transition-all duration-200 shadow-sm">
				<?php esc_html_e( 'View Protocol', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4 ml-1.5 group-hover:translate-x-1 transition-transform"></i>
			</a>
			<?php endif; ?>

			</div>
			<?php endwhile; wp_reset_postdata(); ?>

		</div>

		<?php else : ?>
		<div class="text-center py-16 text-slate-500">
			<i data-lucide="flask-conical" class="w-12 h-12 mx-auto mb-4 text-slate-300"></i>
			<p class="font-medium"><?php esc_html_e( 'No protocols yet. Add your first Protocol, Blend, or Stack in the WordPress admin.', 'peptide-dictionary' ); ?></p>
		</div>
		<?php endif; ?>

	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     LATEST ARTICLES
══════════════════════════════════════════════════════════════════════════════ -->
<section id="articles" class="py-20 bg-white border-b border-slate-200">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12">
			<div>
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider">
					<?php esc_html_e( 'Peer-Reviewed Blog', 'peptide-dictionary' ); ?>
				</span>
				<h2 class="text-3xl font-black text-slate-900 mt-1">
					<?php esc_html_e( 'Latest Research Publications', 'peptide-dictionary' ); ?>
				</h2>
			</div>
			<a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ) ); ?>"
			   class="mt-4 sm:mt-0 text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center">
				<?php esc_html_e( 'View All Blog Publications', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4 ml-1"></i>
			</a>
		</div>

		<?php if ( $articles_query->have_posts() ) : ?>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
			<?php while ( $articles_query->have_posts() ) : $articles_query->the_post(); ?>
			<?php
				$cats       = get_the_category();
				$cat_label  = ! empty( $cats ) ? strtoupper( $cats[0]->name ) : 'RESEARCH';
				$read_time  = max( 1, (int) ceil( str_word_count( get_the_content() ) / 200 ) );
			?>
			<article class="bg-slate-50 rounded-2xl border border-slate-200 overflow-hidden hover:shadow-md transition-all flex flex-col justify-between">
				<?php if ( has_post_thumbnail() ) : ?>
					<a href="<?php the_permalink(); ?>" class="block aspect-video overflow-hidden">
						<?php the_post_thumbnail( 'medium_large', array( 'class' => 'w-full h-full object-cover' ) ); ?>
					</a>
				<?php endif; ?>
				<div class="p-6 flex flex-col flex-1">
					<div class="flex items-center space-x-2 text-[11px] font-semibold text-slate-400 mb-3">
						<span class="text-brand-600 font-bold bg-brand-100 px-2 py-0.5 rounded">
							<?php echo esc_html( $cat_label ); ?>
						</span>
						• <span><?php echo esc_html( $read_time ); ?> <?php esc_html_e( 'min read', 'peptide-dictionary' ); ?></span>
					</div>
					<h3 class="text-base font-bold text-slate-900 mb-2 hover:text-brand-600 transition-colors flex-1">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h3>
					<p class="text-xs text-slate-600 line-clamp-3 mb-4 leading-relaxed">
						<?php the_excerpt(); ?>
					</p>
				</div>
				<div class="px-6 pb-6 pt-0 border-t border-slate-200/50">
					<a href="<?php the_permalink(); ?>" class="text-xs font-bold text-brand-600 hover:underline inline-flex items-center mt-3">
						<?php esc_html_e( 'Read Study Breakdown →', 'peptide-dictionary' ); ?>
					</a>
				</div>
			</article>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>

		<?php else : ?>
		<div class="text-center py-12 text-slate-500">
			<p class="font-medium"><?php esc_html_e( 'No articles published yet.', 'peptide-dictionary' ); ?></p>
		</div>
		<?php endif; ?>

	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     RECONSTITUTION GUIDES  (posts in the "Guides" category)
══════════════════════════════════════════════════════════════════════════════ -->
<?php
$guides_query = new WP_Query( array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 3,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'category_name'  => 'guides',
) );
?>
<?php if ( $guides_query->have_posts() ) : ?>
<section id="guides" class="py-20 bg-slate-50 border-b border-slate-200">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="flex flex-col sm:flex-row sm:items-end justify-between mb-14">
			<div class="text-center sm:text-left max-w-2xl">
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider">
					<?php esc_html_e( 'Educational Fundamentals', 'peptide-dictionary' ); ?>
				</span>
				<h2 class="text-3xl font-black text-slate-900 mt-1 mb-2">
					<?php esc_html_e( 'Essential Reconstitution Guides', 'peptide-dictionary' ); ?>
				</h2>
				<p class="text-slate-600 text-sm">
					<?php esc_html_e( 'Master sterile reconstitution, syringe conversions, and peptide storage.', 'peptide-dictionary' ); ?>
				</p>
			</div>
			<?php
			$guides_cat = get_category_by_slug( 'guides' );
			if ( $guides_cat ) :
			?>
			<a href="<?php echo esc_url( get_category_link( $guides_cat->term_id ) ); ?>"
			   class="mt-4 sm:mt-0 shrink-0 text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
				<?php esc_html_e( 'View all guides', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4"></i>
			</a>
			<?php endif; ?>
		</div>

		<div class="grid md:grid-cols-3 gap-8">
			<?php while ( $guides_query->have_posts() ) : $guides_query->the_post(); ?>
			<?php $read_time = max( 1, (int) ceil( str_word_count( get_the_content() ) / 200 ) ); ?>
			<div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden group">
				<?php if ( has_post_thumbnail() ) : ?>
				<a href="<?php the_permalink(); ?>" class="block aspect-video overflow-hidden">
					<?php the_post_thumbnail( 'medium_large', array( 'class' => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-300' ) ); ?>
				</a>
				<?php else : ?>
				<div class="aspect-video bg-gradient-to-br from-brand-50 to-emerald-100 flex items-center justify-center">
					<i data-lucide="book-open" class="w-10 h-10 text-brand-400"></i>
				</div>
				<?php endif; ?>
				<div class="p-6 flex flex-col flex-1">
					<div class="flex items-center gap-2 text-[11px] font-semibold text-slate-400 mb-3">
						<span class="text-brand-600 font-bold bg-brand-50 px-2 py-0.5 rounded uppercase">
							<?php esc_html_e( 'Guide', 'peptide-dictionary' ); ?>
						</span>
						• <span><?php echo esc_html( $read_time ); ?> <?php esc_html_e( 'min read', 'peptide-dictionary' ); ?></span>
					</div>
					<h3 class="text-base font-bold text-slate-900 mb-2 group-hover:text-brand-600 transition-colors flex-1">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h3>
					<p class="text-xs text-slate-600 line-clamp-2 mb-5 leading-relaxed"><?php the_excerpt(); ?></p>
					<a href="<?php the_permalink(); ?>" class="inline-flex items-center text-xs font-bold text-brand-600 hover:text-brand-700">
						<?php esc_html_e( 'Read guide', 'peptide-dictionary' ); ?>
						<i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
					</a>
				</div>
			</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>

	</div>
</section>
<?php endif; ?>


<!-- ════════════════════════════════════════════════════════════════════════════
     CTA BANNER
══════════════════════════════════════════════════════════════════════════════ -->
<section class="bg-gradient-to-r from-brand-600 to-brand-500 py-16">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
		<h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">
			<?php esc_html_e( 'Ready to Explore More?', 'peptide-dictionary' ); ?>
		</h2>
		<p class="text-green-100 text-lg mb-8 max-w-2xl mx-auto">
			<?php esc_html_e( 'Browse all our protocols, start with the beginner\'s guide, or read the latest research on the blog.', 'peptide-dictionary' ); ?>
		</p>
		<div class="flex flex-wrap justify-center gap-4">
			<a href="#directory" class="px-6 py-3 rounded-full bg-white text-brand-600 font-semibold hover:bg-green-50 transition shadow">
				<?php esc_html_e( 'Protocols', 'peptide-dictionary' ); ?>
			</a>
			<a href="#calculator" class="px-6 py-3 rounded-full bg-white/15 text-white font-semibold border border-white/30 hover:bg-white/25 transition">
				<?php esc_html_e( 'Calculator', 'peptide-dictionary' ); ?>
			</a>
			<a href="#articles" class="px-6 py-3 rounded-full bg-white/15 text-white font-semibold border border-white/30 hover:bg-white/25 transition">
				<?php esc_html_e( 'Blog', 'peptide-dictionary' ); ?>
			</a>
		</div>
	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     FAQ ACCORDION
══════════════════════════════════════════════════════════════════════════════ -->
<section id="faq" class="py-20 bg-white border-b border-slate-200">
	<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="text-center mb-12">
			<span class="text-xs font-bold text-brand-600 uppercase tracking-wider">
				<?php esc_html_e( 'Clarifications', 'peptide-dictionary' ); ?>
			</span>
			<h2 class="text-3xl font-black text-slate-900 mt-1">
				<?php esc_html_e( 'Frequently Asked Questions', 'peptide-dictionary' ); ?>
			</h2>
		</div>

		<?php
		$faqs = array(
			array(
				'q' => __( 'How much Bacteriostatic (BAC) Water should I add to my vial?', 'peptide-dictionary' ),
				'a' => __( 'Adding 2 mL or 3 mL of BAC water is standard because it makes measuring smaller micro-doses on a standard U-100 insulin syringe very straightforward and less prone to user error. The total peptide powder mass in the vial remains constant regardless of fluid volume added.', 'peptide-dictionary' ),
			),
			array(
				'q' => __( 'What is the difference between IU (Units) and mcg/mg?', 'peptide-dictionary' ),
				'a' => __( 'Milligrams (mg) and micrograms (mcg) measure weight/mass (1 mg = 1,000 mcg). IU or Units on an insulin syringe represent volume markings (100 units = 1.0 mL). Your syringe draw units depend entirely on your liquid concentration ratio.', 'peptide-dictionary' ),
			),
			array(
				'q' => __( 'How long do reconstituted peptides remain stable?', 'peptide-dictionary' ),
				'a' => __( 'When reconstituted with Bacteriostatic Water containing 0.9% benzyl alcohol and stored at 2°C–8°C (refrigerated), most peptide solutions remain stable for 28 to 60 days depending on compound sensitivity.', 'peptide-dictionary' ),
			),
		);
		?>

		<div class="space-y-4">
			<?php foreach ( $faqs as $i => $faq ) : $n = $i + 1; ?>
			<div class="bg-slate-50 rounded-2xl border border-slate-200 overflow-hidden">
				<button @click="activeFaq = (activeFaq === <?php echo $n; ?> ? null : <?php echo $n; ?>)"
				        class="w-full text-left px-6 py-4 font-bold text-slate-900 text-sm flex justify-between items-center focus:outline-none">
					<span><?php echo esc_html( $faq['q'] ); ?></span>
					<i data-lucide="chevron-down"
					   :class="activeFaq === <?php echo $n; ?> ? 'rotate-180 text-brand-500' : 'text-slate-400'"
					   class="w-5 h-5 transition-transform duration-200 flex-shrink-0 ml-4"></i>
				</button>
				<div x-show="activeFaq === <?php echo $n; ?>" x-transition
				     class="px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-200/60 pt-3"
				     style="display:none;">
					<?php echo esc_html( $faq['a'] ); ?>
				</div>
			</div>
			<?php endforeach; ?>
		</div>

	</div>
</section>


<!-- ════════════════════════════════════════════════════════════════════════════
     SUBSCRIBE / REQUEST
══════════════════════════════════════════════════════════════════════════════ -->
<section class="py-16 bg-gradient-to-br from-brand-50 via-white to-slate-50 border-b border-slate-200">
	<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
		<div class="bg-white p-8 sm:p-12 rounded-3xl border border-brand-200 shadow-xl relative overflow-hidden">
			<div class="max-w-2xl mx-auto">
				<span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-600 border border-brand-200 uppercase">
					<?php esc_html_e( 'Protocol Request', 'peptide-dictionary' ); ?>
				</span>
				<h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-3 mb-3">
					<?php esc_html_e( 'Need a Protocol Breakdown Not Listed Here?', 'peptide-dictionary' ); ?>
				</h2>
				<p class="text-xs sm:text-sm text-slate-600 mb-6">
					<?php esc_html_e( 'Request a custom protocol breakdown or sign up to receive newly published peptide guides directly.', 'peptide-dictionary' ); ?>
				</p>

				<div x-show="!subscribed" class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
					<input type="email" placeholder="<?php esc_attr_e( 'Enter researcher email address…', 'peptide-dictionary' ); ?>"
					       class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs focus:outline-none focus:border-brand-500">
					<button @click="subscribed = true; triggerToast('<?php esc_attr_e( 'Subscribed to research updates!', 'peptide-dictionary' ); ?>')"
					        class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-md transition-all">
						<?php esc_html_e( 'Subscribe', 'peptide-dictionary' ); ?>
					</button>
				</div>

				<div x-show="subscribed"
				     class="bg-emerald-50 text-emerald-800 p-4 rounded-xl border border-emerald-200 text-xs font-bold"
				     style="display:none;">
					✓ <?php esc_html_e( 'Thank you! You are subscribed to new research protocol releases.', 'peptide-dictionary' ); ?>
				</div>
			</div>
		</div>
	</div>
</section>


<!-- Floating Toast -->
<div x-show="showToast"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-8 scale-95"
     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
     x-transition:leave-end="opacity-0 translate-y-8 scale-95"
     class="fixed bottom-6 right-6 z-50 bg-slate-900 text-white px-5 py-3.5 rounded-2xl shadow-2xl border border-brand-500/40 flex items-center space-x-3 text-xs font-semibold"
     style="display:none;">
	<div class="w-2 h-2 rounded-full bg-brand-400 animate-pulse"></div>
	<span x-text="toastMessage"></span>
</div>

</main>

<?php get_footer(); ?>
