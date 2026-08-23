<?php
/**
 * Homepage Template
 *
 * All sections driven by Customizer settings (Appearance → Customize →
 * "Homepage Sections"). Every section has a show/hide toggle.
 *
 * @package Peptide_Dictionary
 */

get_header();

// ─── Customizer values ─────────────────────────────────────────────────────
$show_hero      = (bool) pd_mod( 'pd_hero_show' );
$show_calc      = (bool) pd_mod( 'pd_calc_show' );
$show_dir       = (bool) pd_mod( 'pd_directory_show' );
$show_articles  = (bool) pd_mod( 'pd_articles_show' );
$show_guides    = (bool) pd_mod( 'pd_guides_show' );
$show_cta       = (bool) pd_mod( 'pd_cta_show' );
$show_faq       = (bool) pd_mod( 'pd_faq_show' );
$show_subscribe = (bool) pd_mod( 'pd_subscribe_show' );

$dir_count      = max( 1, (int) pd_mod( 'pd_directory_count' ) );
$articles_count = max( 1, (int) pd_mod( 'pd_articles_count' ) );
$guides_count   = max( 1, (int) pd_mod( 'pd_guides_count' ) );

// ─── Hero Slider data ──────────────────────────────────────────────────────
$slider_enabled  = (bool) pd_mod( 'pd_slider_enabled' );
$slider_count    = max( 1, (int) pd_mod( 'pd_slider_count' ) );
$slider_duration = max( 1000, (int) pd_mod( 'pd_slider_duration' ) );
$slider_raw      = pd_mod( 'pd_slider_sources' );
$slider_sources  = json_decode( $slider_raw ?: '[]', true );
if ( ! is_array( $slider_sources ) || empty( $slider_sources ) ) {
	$slider_sources = array( 'peptide_protocol', 'peptide_blend', 'post' );
}

$slide_posts = array();
if ( $slider_enabled ) {
	/*
	 * Run one query per selected source so sources can't override each other.
	 * Collect all results then trim to $slider_count, sorted by date DESC.
	 */
	$type_badge_map = array(
		'peptide_protocol' => array( 'label' => 'Protocol',       'cta' => 'View protocol →' ),
		'peptide_blend'    => array( 'label' => 'Blend',           'cta' => 'View blend →' ),
		'peptide_stack'    => array( 'label' => 'Stack',           'cta' => 'View stack →' ),
		'post'             => array( 'label' => 'Research Article', 'cta' => 'Read article →' ),
		'guides'           => array( 'label' => 'Guide',           'cta' => 'Read guide →' ),
	);

	$per_source = max( 1, (int) ceil( $slider_count / max( 1, count( $slider_sources ) ) ) );
	$guides_cat_id_s = get_cat_ID( 'Guides' );

	foreach ( $slider_sources as $src ) {
		if ( $src === 'guides' ) {
			// Posts in the Guides category.
			if ( ! $guides_cat_id_s ) continue;
			$q = new WP_Query( array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => $per_source,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'category__in'   => array( $guides_cat_id_s ),
				'no_found_rows'  => true,
			) );
		} elseif ( $src === 'post' ) {
			// Blog posts — exclude Guides category.
			$q = new WP_Query( array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'posts_per_page'   => $per_source,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'category__not_in' => $guides_cat_id_s ? array( $guides_cat_id_s ) : array(),
				'no_found_rows'    => true,
			) );
		} else {
			// CPTs: peptide_protocol, peptide_blend, peptide_stack.
			$q = new WP_Query( array(
				'post_type'      => $src,
				'post_status'    => 'publish',
				'posts_per_page' => $per_source,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			) );
		}

		if ( $q->have_posts() ) {
			$badge_key = $src === 'post' ? 'post' : $src;
			$badge     = $type_badge_map[ $badge_key ] ?? array( 'label' => ucfirst( $src ), 'cta' => 'View →' );
			while ( $q->have_posts() ) {
				$q->the_post();
				$slide_posts[] = array(
					'id'      => get_the_ID(),
					'title'   => get_the_title(),
					'url'     => get_permalink(),
					'excerpt' => wp_trim_words( get_the_excerpt() ?: strip_tags( get_the_content() ), 15, '…' ),
					'thumb'   => get_the_post_thumbnail_url( get_the_ID(), 'medium_large' ) ?: '',
					'badge'   => $badge['label'],
					'cta'     => $badge['cta'],
					'date'    => get_the_date( 'Y-m-d' ),
				);
			}
			wp_reset_postdata();
		}
	}

	// Sort merged results by date DESC and trim to slider_count.
	usort( $slide_posts, fn( $a, $b ) => strcmp( $b['date'], $a['date'] ) );
	$slide_posts = array_slice( $slide_posts, 0, $slider_count );
}

// ─── Protocol directory query ──────────────────────────────────────────────
$protocol_query = new WP_Query( array(
	'post_type'      => array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
	'post_status'    => 'publish',
	'posts_per_page' => $dir_count,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );

// ─── Latest articles query ────────────────────────────────────────────────
$guides_cat_id  = get_cat_ID( 'Guides' );
$articles_query = new WP_Query( array(
	'post_type'        => 'post',
	'post_status'      => 'publish',
	'posts_per_page'   => $articles_count,
	'orderby'          => 'date',
	'order'            => 'DESC',
	'category__not_in' => $guides_cat_id ? array( $guides_cat_id ) : array(),
	'no_found_rows'    => true,
) );

// ─── Guides query ─────────────────────────────────────────────────────────
$guides_query = new WP_Query( array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => $guides_count,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'category_name'  => 'guides',
	'no_found_rows'  => true,
) );

// ─── FAQ items ────────────────────────────────────────────────────────────
$faq_items_raw = pd_mod( 'pd_faq_items' );
$faq_items = json_decode( $faq_items_raw ?: '[]', true );
if ( ! is_array( $faq_items ) ) $faq_items = array();

// ─── CTA links ────────────────────────────────────────────────────────────
$cta_links_raw = pd_mod( 'pd_cta_links' );
$cta_links = json_decode( $cta_links_raw ?: '[]', true );
if ( ! is_array( $cta_links ) ) $cta_links = array();

// ─── Type labels ──────────────────────────────────────────────────────────
$type_labels = array(
	'peptide_protocol' => array( 'label' => 'Single Peptide' ),
	'peptide_blend'    => array( 'label' => 'Peptide Blend' ),
	'peptide_stack'    => array( 'label' => 'Peptide Stack' ),
);
?>

<main id="primary" class="site-main" x-data="{
	activeFaq: null,
	subscribed: false,
	subscribing: false,
	subEmail: '',
	subscribeMsg: '',
	showToast: false,
	toastMessage: '',
	triggerToast(msg) {
		this.toastMessage = msg;
		this.showToast = true;
		setTimeout(() => { this.showToast = false; }, 3500);
	},
	async handleSubscribe(email) {
		if (!email) { this.triggerToast('Please enter your email.'); return; }
		this.subscribing = true;
		const fd = new FormData();
		fd.append('action', window.pdSubscribe?.action || 'pd_subscribe');
		fd.append('nonce', window.pdSubscribe?.nonce || '');
		fd.append('email', email);
		try {
			const r = await fetch(window.pdSubscribe?.ajaxUrl || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd });
			const d = await r.json();
			if (d.success) { this.subscribed = true; this.subscribeMsg = d.data?.message || ''; this.triggerToast(this.subscribeMsg); }
			else { this.triggerToast(d.data?.message || 'Something went wrong.'); }
		} catch(e) { this.triggerToast('Network error. Please try again.'); }
		this.subscribing = false;
	}
}">


<?php if ( $show_hero ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     HERO
════════════════════════════════════════════════════════════════════════ -->
<section class="hero-gradient relative overflow-hidden">
	<div class="absolute inset-0 opacity-10"
	     style="background-image:radial-gradient(circle,#fff 1px,transparent 1px);background-size:24px 24px;"></div>

	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-24 lg:pt-20 lg:pb-28 relative">
		<div class="grid lg:grid-cols-2 gap-12 items-center">

			<!-- Left: text -->
			<div class="text-white">
				<h1 id="pd-hero-heading" class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight tracking-tight">
					<?php echo wp_kses_post( pd_mod( 'pd_hero_heading' ) ); ?>
				</h1>
				<p id="pd-hero-subtext" class="mt-6 text-lg sm:text-xl text-green-100 max-w-xl leading-relaxed">
					<?php echo esc_html( pd_mod( 'pd_hero_subtext' ) ); ?>
				</p>
				<div class="mt-8 flex flex-wrap gap-4">
					<?php
					$btn1_url = pd_mod( 'pd_hero_btn1_url' ) ?: get_post_type_archive_link( 'peptide_protocol' );
					$btn2_url = pd_mod( 'pd_hero_btn2_url' ) ?: '#articles';
					?>
					<a href="<?php echo esc_url( $btn1_url ); ?>"
					   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#e85d4c] hover:bg-[#d14a3a] text-white font-semibold shadow-lg transition">
						<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
						</svg>
						<span id="pd-hero-btn1-text"><?php echo esc_html( pd_mod( 'pd_hero_btn1_text' ) ); ?></span>
					</a>
					<a href="<?php echo esc_url( $btn2_url ); ?>"
					   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-semibold backdrop-blur border border-white/20 transition">
						<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
						</svg>
						<span id="pd-hero-btn2-text"><?php echo esc_html( pd_mod( 'pd_hero_btn2_text' ) ); ?></span>
					</a>
				</div>
			</div>

			<!-- Right: Content Slider -->
			<div class="relative">
			<?php if ( $slider_enabled && ! empty( $slide_posts ) ) : ?>
			<?php
			$slides_json = wp_json_encode( $slide_posts );
			$dur = (int) $slider_duration;
			?>
			<div class="relative rounded-2xl overflow-hidden shadow-2xl border border-white/20"
			     style="height: 280px;"
			     x-data="pdHeroSlider( <?php echo esc_attr( $slides_json ); ?>, <?php echo $dur; ?> )">

				<!-- All slides are stacked absolutely; only the active one is visible -->
				<template x-for="(slide, i) in slides" :key="i">
					<div x-show="current === i"
					     x-transition:enter="transition ease-out duration-500"
					     x-transition:enter-start="opacity-0 scale-[1.02]"
					     x-transition:enter-end="opacity-100 scale-100"
					     x-transition:leave="transition ease-in duration-300"
					     x-transition:leave-start="opacity-100 scale-100"
					     x-transition:leave-end="opacity-0 scale-[0.98]"
					     class="absolute inset-0 bg-white/10 backdrop-blur flex overflow-hidden">

						<!-- Thumbnail (right column, shown when thumb available) -->
						<template x-if="slide.thumb">
							<div class="w-28 sm:w-36 shrink-0 overflow-hidden rounded-r-none">
								<img :src="slide.thumb" :alt="slide.title"
								     class="w-full h-full object-cover rounded-tl-2xl rounded-bl-2xl opacity-80">
							</div>
						</template>

						<!-- Text content -->
						<div class="flex flex-col justify-between p-5 sm:p-6 flex-1 min-w-0">
							<div>
								<div class="inline-flex items-center px-2.5 py-1 rounded-md bg-[#e85d4c] text-white text-[11px] font-bold mb-3 uppercase tracking-wider">
									<span x-text="slide.badge"></span>
								</div>
								<h3 class="text-white text-base sm:text-lg font-bold leading-snug mb-2 line-clamp-2" x-text="slide.title"></h3>
								<p class="text-green-100/80 text-xs leading-relaxed line-clamp-3" x-text="slide.excerpt"></p>
							</div>
							<a :href="slide.url"
							   class="inline-flex items-center gap-1 mt-3 text-xs font-bold text-white underline underline-offset-2 decoration-white/40 hover:decoration-white self-start"
							   x-text="slide.cta || '<?php echo esc_js( __( 'View →', 'peptide-dictionary' ) ); ?>'"></a>
						</div>
					</div>
				</template>

				<!-- Dots — sit at the bottom edge -->
				<div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-10 pointer-events-none">
					<template x-for="(slide, i) in slides" :key="i">
						<button @click="jumpTo(i)"
						        :class="current === i ? 'bg-white w-5' : 'bg-white/40 w-2'"
						        class="h-2 rounded-full transition-all duration-300 border-0 pointer-events-auto cursor-pointer"></button>
					</template>
				</div>
			</div>

			<?php else : ?>
			<!-- Fallback static card when slider off or no content -->
			<div class="relative rounded-2xl overflow-hidden shadow-2xl bg-white/10 backdrop-blur border border-white/20 aspect-[4/3] max-w-lg mx-auto flex items-center justify-center p-8">
				<div class="text-center">
					<div class="w-24 h-24 mx-auto mb-4 rounded-full bg-gradient-to-br from-brand-400 to-brand-500 flex items-center justify-center">
						<svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
						</svg>
					</div>
					<div class="inline-block px-3 py-1 rounded-md bg-[#e85d4c] text-white text-xs font-bold mb-2">
						<?php esc_html_e( "BEGINNER'S GUIDE", 'peptide-dictionary' ); ?>
					</div>
					<h3 class="text-white text-xl font-bold"><?php esc_html_e( 'How to Use Peptides', 'peptide-dictionary' ); ?></h3>
					<p class="text-green-100 text-sm mt-1"><?php esc_html_e( 'STEP-BY-STEP', 'peptide-dictionary' ); ?></p>
				</div>
			</div>
			<?php endif; ?>
			</div>

		</div>
	</div>

	<div class="absolute bottom-0 left-0 right-0">
		<svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">
			<path d="M0 80V40C240 10 480 0 720 20C960 40 1200 70 1440 50V80H0Z" fill="#f9fafb"/>
		</svg>
	</div>
</section>
<?php endif; // show_hero ?>


<?php if ( $show_calc ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     RECONSTITUTION CALCULATOR
════════════════════════════════════════════════════════════════════════ -->
<section id="calculator" class="py-20 bg-white border-b border-slate-200" x-data="{
	vialAmount: 10, vialUnit: 'mg', bacWater: 2, desiredDose: 250, doseUnit: 'mcg', syringeType: '100',
	get totalMcg() { const v=parseFloat(this.vialAmount); return isNaN(v)||v<=0?0:this.vialUnit==='mg'?v*1000:v; },
	get targetDoseMcg() { const v=parseFloat(this.desiredDose); return isNaN(v)||v<=0?0:this.doseUnit==='mg'?v*1000:v; },
	get mcgPerMl() { const w=parseFloat(this.bacWater); return w>0?this.totalMcg/w:0; },
	get mlPerDose() { return this.mcgPerMl>0?this.targetDoseMcg/this.mcgPerMl:0; },
	get syringeUnits() { const u=this.mlPerDose*parseFloat(this.syringeType||100); return isNaN(u)||!isFinite(u)||u<=0?'0.0':u.toFixed(1); },
	get totalDoses() { if(this.targetDoseMcg<=0)return 0; const d=Math.floor(this.totalMcg/this.targetDoseMcg); return isNaN(d)||!isFinite(d)||d<=0?0:d; }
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
				<?php esc_html_e( 'Calculate exact syringe units, fluid volume in mL, concentration per mL, and total dosage yield per vial.', 'peptide-dictionary' ); ?>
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
						<span class="text-xs font-bold text-brand-600 bg-brand-100/60 px-2.5 py-1 rounded-lg"><?php esc_html_e( 'Instant Calculation', 'peptide-dictionary' ); ?></span>
					</div>
					<div class="grid sm:grid-cols-2 gap-5">
						<div class="sm:col-span-2">
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider"><?php esc_html_e( '1. Total Peptide Amount in Vial', 'peptide-dictionary' ); ?></label>
								<div class="flex gap-1.5 text-xs font-bold">
									<button type="button" @click="vialUnit='mg'"  :class="vialUnit==='mg'  ?'bg-brand-500 text-white':'bg-white text-slate-600 border border-slate-200'" class="px-3 py-1 rounded-md transition-all shadow-none">mg</button>
									<button type="button" @click="vialUnit='mcg'" :class="vialUnit==='mcg' ?'bg-brand-500 text-white':'bg-white text-slate-600 border border-slate-200'" class="px-3 py-1 rounded-md transition-all shadow-none">mcg</button>
								</div>
							</div>
							<div class="relative"><input type="number" step="any" x-model="vialAmount" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 transition-all"><span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400 uppercase" x-text="vialUnit"></span></div>
						</div>
						<div class="sm:col-span-2">
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider"><?php esc_html_e( '2. Bacteriostatic (BAC) Water Added', 'peptide-dictionary' ); ?></label>
								<div class="flex space-x-1">
									<button @click="bacWater=1" :class="bacWater==1?'bg-brand-500 text-white border-brand-500':'text-brand-600 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">1 mL</button>
									<button @click="bacWater=2" :class="bacWater==2?'bg-brand-500 text-white border-brand-500':'text-brand-600 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">2 mL</button>
									<button @click="bacWater=3" :class="bacWater==3?'bg-brand-500 text-white border-brand-500':'text-brand-600 border-brand-200'" class="text-[11px] font-bold px-2 py-0.5 rounded border transition-all">3 mL</button>
								</div>
							</div>
							<div class="relative"><input type="number" step="0.1" x-model="bacWater" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 transition-all"><span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400">mL</span></div>
						</div>
						<div>
							<div class="flex justify-between items-center mb-2">
								<label class="text-xs font-bold text-slate-700 uppercase tracking-wider"><?php esc_html_e( '3. Target Dose', 'peptide-dictionary' ); ?></label>
								<div class="flex gap-1.5 text-xs font-bold">
									<button type="button" @click="doseUnit='mcg'" :class="doseUnit==='mcg'?'bg-brand-500 text-white':'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-0.5 rounded-md transition-all shadow-none">mcg</button>
									<button type="button" @click="doseUnit='mg'"  :class="doseUnit==='mg' ?'bg-brand-500 text-white':'bg-white text-slate-600 border border-slate-200'" class="px-2.5 py-0.5 rounded-md transition-all shadow-none">mg</button>
								</div>
							</div>
							<div class="relative"><input type="number" step="any" x-model="desiredDose" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-mono font-bold text-lg focus:outline-none focus:border-brand-500 transition-all"><span class="absolute right-4 top-3.5 text-xs font-extrabold text-slate-400 uppercase" x-text="doseUnit"></span></div>
						</div>
						<div>
							<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2"><?php esc_html_e( '4. Syringe Type', 'peptide-dictionary' ); ?></label>
							<select x-model="syringeType" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-slate-900 font-medium text-sm focus:outline-none focus:border-brand-500 transition-all">
								<option value="100"><?php esc_html_e( 'U-100 (1.0 mL = 100 IU)', 'peptide-dictionary' ); ?></option>
								<option value="50"><?php esc_html_e( 'U-50 (0.5 mL = 50 IU)', 'peptide-dictionary' ); ?></option>
								<option value="30"><?php esc_html_e( 'U-30 (0.3 mL = 30 IU)', 'peptide-dictionary' ); ?></option>
							</select>
						</div>
					</div>
				</div>
				<div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500 shadow-none" style="box-shadow:none!important;">
					<span><?php esc_html_e( 'Standard conversion: 1 mg = 1,000 mcg', 'peptide-dictionary' ); ?></span>
					<button type="button" @click="vialAmount=10;vialUnit='mg';bacWater=2;desiredDose=250;doseUnit='mcg';triggerToast('<?php esc_attr_e( 'Calculator reset to defaults', 'peptide-dictionary' ); ?>')" class="text-brand-600 font-bold hover:underline bg-transparent border-0 shadow-none p-0 cursor-pointer" style="box-shadow:none!important;"><?php esc_html_e( 'Reset Values', 'peptide-dictionary' ); ?></button>
				</div>
			</div>
			<!-- Results card -->
			<div class="lg:col-span-5 bg-gradient-to-br from-slate-900 via-brand-700 to-slate-900 text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-brand-800 flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between pb-4 border-b border-brand-800/80 mb-6">
						<span class="text-xs font-extrabold tracking-widest uppercase text-brand-300"><?php esc_html_e( 'Exact Syringe Draw', 'peptide-dictionary' ); ?></span>
						<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-500/20 text-brand-300 border border-brand-500/30"><span x-text="'U-'+syringeType">U-100</span> Syringe Standard</span>
					</div>
					<div class="text-center py-6 bg-brand-900/40 rounded-2xl border border-brand-800/80 my-2">
						<div class="text-xs text-brand-300 font-bold uppercase tracking-wider mb-1"><?php esc_html_e( 'Pull Plunger To:', 'peptide-dictionary' ); ?></div>
						<div class="text-5xl sm:text-6xl font-black font-mono text-white tracking-tight"><span x-text="syringeUnits">5.0</span><span class="text-2xl font-bold text-brand-400 ml-1"><?php esc_html_e( 'Units', 'peptide-dictionary' ); ?></span></div>
						<div class="text-xs font-medium text-slate-300 mt-3"><?php esc_html_e( 'Volume:', 'peptide-dictionary' ); ?> <strong class="text-white font-mono" x-text="mlPerDose>0?mlPerDose.toFixed(3):'0.000'">0.050</strong> mL</div>
					</div>
					<div class="grid grid-cols-2 gap-3 mt-6">
						<div class="bg-slate-900/60 p-4 rounded-xl border border-brand-800/60 text-center"><div class="text-xs text-slate-400 font-medium"><?php esc_html_e( 'Total Doses per Vial', 'peptide-dictionary' ); ?></div><div class="text-2xl font-bold font-mono text-white mt-1" x-text="totalDoses">40</div></div>
						<div class="bg-slate-900/60 p-4 rounded-xl border border-brand-800/60 text-center"><div class="text-xs text-slate-400 font-medium"><?php esc_html_e( 'Concentration Ratio', 'peptide-dictionary' ); ?></div><div class="text-xl font-bold font-mono text-white mt-1"><span x-text="Math.round(mcgPerMl)">5000</span><span class="text-xs font-normal text-slate-400"> mcg/mL</span></div></div>
					</div>
				</div>
				<div class="pt-6 border-t border-brand-800/80 mt-4">
					<a href="<?php echo esc_url( PD_Theme_Pages::calculator_permalink() ); ?>" class="block text-center text-sm font-semibold text-brand-300 hover:underline hover:text-white">
						<?php esc_html_e( 'Open the full calculator →', 'peptide-dictionary' ); ?>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>
<?php endif; // show_calc ?>


<?php if ( $show_dir ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     PROTOCOL DIRECTORY
════════════════════════════════════════════════════════════════════════ -->
<section id="directory" class="py-20 bg-emerald-50/40">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
		<div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
			<div>
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider"><?php esc_html_e( 'Literature Sourced', 'peptide-dictionary' ); ?></span>
				<h2 id="pd-directory-title" class="text-3xl font-bold text-gray-900 mt-1"><?php echo esc_html( pd_mod( 'pd_directory_title' ) ); ?></h2>
				<p id="pd-directory-subtitle" class="text-sm text-gray-600 mt-1"><?php echo esc_html( pd_mod( 'pd_directory_subtitle' ) ); ?></p>
			</div>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ?: home_url( '/protocols/' ) ); ?>"
			   style="color:#fff !important;"
			   class="pd-solid-brand-btn shrink-0 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all">
				<?php esc_html_e( 'Browse full archive', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4"></i>
			</a>
		</div>

		<?php if ( $protocol_query->have_posts() ) : ?>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
			<?php while ( $protocol_query->have_posts() ) : $protocol_query->the_post();
				$ptype       = get_post_type();
				$type_info   = $type_labels[ $ptype ] ?? array( 'label' => ucfirst( str_replace( 'peptide_', '', $ptype ) ) );
				$type_label  = $type_info['label'];
				$badges_raw  = get_post_meta( get_the_ID(), '_protocol_badges', true );
				$tags        = $badges_raw ? array_map( 'trim', explode( ',', $badges_raw ) ) : array();
				$is_featured = get_post_meta( get_the_ID(), '_is_featured', true );
				$vial_raw_fp = get_post_meta( get_the_ID(), '_vial_sizes', true ) ?: get_post_meta( get_the_ID(), '_vial_size', true );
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
						<span class="px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide uppercase bg-emerald-50 text-brand-700 border border-emerald-200/60"><?php echo esc_html( $type_label ); ?></span>
						<?php if ( $is_featured ) : ?>
						<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">★ <?php esc_html_e( 'Featured', 'peptide-dictionary' ); ?></span>
						<?php endif; ?>
					</div>
					<h3 class="text-xl font-bold text-gray-900 mb-3 group-hover:text-brand-600 transition-colors">
						<a href="<?php the_permalink(); ?>" class="hover:text-brand-600 transition-colors" style="color:inherit;text-decoration:none;"><?php the_title(); ?></a>
					</h3>
					<?php if ( ! empty( $tags ) ) : ?>
					<div class="flex flex-wrap gap-1.5 mb-4">
						<?php foreach ( $tags as $tag ) : ?>
						<span class="px-2 py-0.5 rounded text-xs text-gray-600 bg-gray-100"><?php echo esc_html( $tag ); ?></span>
						<?php endforeach; ?>
					</div>
					<?php else : ?>
					<div class="mb-4"></div>
					<?php endif; ?>
					<div class="space-y-2 text-xs text-gray-600 border-t border-emerald-100/60 pt-4 mb-4">
						<?php $first_vial_label = ! empty( $vial_variants ) ? $vial_variants[0]['label'] : ''; if ( $first_vial_label ) : ?>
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
								   style="color:#fff!important;"><?php echo esc_html( $vv['label'] ); ?></a>
								<?php endforeach; ?>
							</div>
						</div>
						<?php elseif ( get_the_excerpt() ) : ?>
						<div class="text-gray-500 line-clamp-2"><?php the_excerpt(); ?></div>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( empty( $vial_variants ) ) : ?>
				<a href="<?php the_permalink(); ?>" style="color:#fff !important;"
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
<?php endif; // show_dir ?>


<?php if ( $show_articles ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     LATEST ARTICLES
════════════════════════════════════════════════════════════════════════ -->
<section id="articles" class="py-20 bg-white border-b border-slate-200">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
		<div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12">
			<div>
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider"><?php esc_html_e( 'Peer-Reviewed Blog', 'peptide-dictionary' ); ?></span>
				<h2 id="pd-articles-title" class="text-3xl font-black text-slate-900 mt-1"><?php echo esc_html( pd_mod( 'pd_articles_title' ) ); ?></h2>
			</div>
			<a href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ) ); ?>"
			   class="mt-4 sm:mt-0 text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center">
				<?php esc_html_e( 'View All Blog Publications', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4 ml-1"></i>
			</a>
		</div>
		<?php if ( $articles_query->have_posts() ) : ?>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
			<?php while ( $articles_query->have_posts() ) : $articles_query->the_post();
				$cats      = get_the_category();
				$cat_label = ! empty( $cats ) ? strtoupper( $cats[0]->name ) : 'RESEARCH';
				$read_time = max( 1, (int) ceil( str_word_count( get_the_content() ) / 200 ) );
			?>
			<article class="bg-slate-50 rounded-2xl border border-slate-200 overflow-hidden hover:shadow-md transition-all flex flex-col justify-between">
				<?php pd_post_card_thumbnail( 'medium_large', '', 'file-text' ); ?>
				<div class="p-6 flex flex-col flex-1">
					<div class="flex items-center space-x-2 text-[11px] font-semibold text-slate-400 mb-3">
						<span class="text-brand-600 font-bold bg-brand-100 px-2 py-0.5 rounded"><?php echo esc_html( $cat_label ); ?></span>
						• <span><?php echo esc_html( $read_time ); ?> <?php esc_html_e( 'min read', 'peptide-dictionary' ); ?></span>
					</div>
					<h3 class="text-base font-bold text-slate-900 mb-2 hover:text-brand-600 transition-colors leading-snug"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p class="text-xs text-slate-600 line-clamp-3 mb-4 leading-relaxed flex-1"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28, '…' ) ); ?></p>
				</div>
				<div class="px-6 pb-6 pt-0 border-t border-slate-200/50">
					<a href="<?php the_permalink(); ?>" class="text-xs font-bold text-brand-600 hover:underline inline-flex items-center mt-3"><?php esc_html_e( 'Read Study Breakdown →', 'peptide-dictionary' ); ?></a>
				</div>
			</article>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
		<?php else : ?>
		<div class="text-center py-12 text-slate-500"><p class="font-medium"><?php esc_html_e( 'No articles published yet.', 'peptide-dictionary' ); ?></p></div>
		<?php endif; ?>
	</div>
</section>
<?php endif; // show_articles ?>


<?php if ( $show_guides && $guides_query->have_posts() ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     RECONSTITUTION GUIDES
════════════════════════════════════════════════════════════════════════ -->
<section id="guides" class="py-20 bg-slate-50 border-b border-slate-200">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
		<div class="flex flex-col sm:flex-row sm:items-end justify-between mb-14">
			<div class="text-center sm:text-left max-w-2xl">
				<span class="text-xs font-bold text-brand-600 uppercase tracking-wider"><?php esc_html_e( 'Educational Fundamentals', 'peptide-dictionary' ); ?></span>
				<h2 id="pd-guides-title" class="text-3xl font-black text-slate-900 mt-1 mb-2"><?php echo esc_html( pd_mod( 'pd_guides_title' ) ); ?></h2>
				<p id="pd-guides-subtitle" class="text-slate-600 text-sm"><?php echo esc_html( pd_mod( 'pd_guides_subtitle' ) ); ?></p>
			</div>
			<?php $guides_cat = get_category_by_slug( 'guides' ); if ( $guides_cat ) : ?>
			<a href="<?php echo esc_url( get_category_link( $guides_cat->term_id ) ); ?>" class="mt-4 sm:mt-0 shrink-0 text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
				<?php esc_html_e( 'View all guides', 'peptide-dictionary' ); ?>
				<i data-lucide="arrow-right" class="w-4 h-4"></i>
			</a>
			<?php endif; ?>
		</div>
		<div class="grid md:grid-cols-3 gap-8">
			<?php while ( $guides_query->have_posts() ) : $guides_query->the_post();
				$read_time = max( 1, (int) ceil( str_word_count( get_the_content() ) / 200 ) );
			?>
			<div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group">
				<?php pd_post_card_thumbnail( 'medium_large', 'group-hover:scale-105 transition-transform duration-300', 'book-open' ); ?>
				<div class="p-6 flex flex-col flex-1">
					<div class="flex items-center gap-2 text-[11px] font-semibold text-slate-400 mb-3">
						<span class="text-brand-600 font-bold bg-brand-50 px-2 py-0.5 rounded uppercase"><?php esc_html_e( 'Guide', 'peptide-dictionary' ); ?></span>
						• <span><?php echo esc_html( $read_time ); ?> <?php esc_html_e( 'min read', 'peptide-dictionary' ); ?></span>
					</div>
					<h3 class="text-base font-bold text-slate-900 mb-2 group-hover:text-brand-600 transition-colors leading-snug">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h3>
					<p class="text-xs text-slate-600 line-clamp-2 leading-relaxed mb-4 flex-1"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, '…' ) ); ?></p>
					<a href="<?php the_permalink(); ?>" class="inline-flex items-center text-xs font-bold text-brand-600 hover:text-brand-700 mt-auto pt-1">
						<?php esc_html_e( 'Read guide', 'peptide-dictionary' ); ?>
						<i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
					</a>
				</div>
			</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
	</div>
</section>
<?php endif; // show_guides ?>


<?php if ( $show_cta ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     CTA BANNER
════════════════════════════════════════════════════════════════════════ -->
<section class="bg-gradient-to-r from-brand-600 to-brand-500 py-16">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
		<h2 id="pd-cta-heading" class="text-3xl sm:text-4xl font-bold text-white mb-4"><?php echo esc_html( pd_mod( 'pd_cta_heading' ) ); ?></h2>
		<p id="pd-cta-subtext" class="text-green-100 text-lg mb-8 max-w-2xl mx-auto"><?php echo esc_html( pd_mod( 'pd_cta_subtext' ) ); ?></p>
		<div class="flex flex-wrap justify-center gap-4">
			<?php foreach ( $cta_links as $link ) :
				$link_url   = esc_url( $link['url'] ?? '#' );
				$link_label = esc_html( $link['label'] ?? '' );
				$is_primary = ( $link['style'] ?? 'outline' ) === 'primary';
			?>
			<a href="<?php echo $link_url; ?>"
			   class="px-6 py-3 rounded-full font-semibold transition shadow <?php echo $is_primary ? 'bg-white text-brand-600 hover:bg-green-50' : 'bg-white/15 text-white border border-white/30 hover:bg-white/25'; ?>">
				<?php echo $link_label; ?>
			</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; // show_cta ?>


<?php if ( $show_faq && ! empty( $faq_items ) ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     FAQ ACCORDION
════════════════════════════════════════════════════════════════════════ -->
<section id="faq" class="py-20 bg-gradient-to-b from-slate-50 to-white border-b border-slate-200">
	<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

		<!-- Header -->
		<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-12">
			<div>
				<span class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 uppercase tracking-wider mb-2">
					<span class="w-4 h-px bg-brand-500 inline-block"></span>
					<?php esc_html_e( 'Clarifications', 'peptide-dictionary' ); ?>
					<span class="w-4 h-px bg-brand-500 inline-block"></span>
				</span>
				<h2 class="text-3xl sm:text-4xl font-black text-slate-900 leading-tight">
					<?php echo esc_html( pd_mod( 'pd_faq_title' ) ); ?>
				</h2>
			</div>
			<p class="text-sm text-slate-500 sm:text-right max-w-xs">
				<?php printf(
					/* translators: number of FAQ items */
					esc_html__( '%d questions answered', 'peptide-dictionary' ),
					count( array_filter( $faq_items, fn( $f ) => ! empty( $f['q'] ) ) )
				); ?>
			</p>
		</div>

		<!-- Accordion -->
		<div class="pd-faq-list">
			<?php
			$filtered = array_values( array_filter( $faq_items, fn( $f ) => ! empty( $f['q'] ) ) );
			foreach ( $filtered as $i => $faq ) :
				$n = $i + 1;
			?>
			<div class="pd-faq-item"
			     :class="activeFaq === <?php echo $n; ?> ? 'pd-faq-item--open' : ''">

				<button type="button"
				        @click="activeFaq = (activeFaq === <?php echo $n; ?> ? null : <?php echo $n; ?>)"
				        class="pd-faq-q group">
					<span class="pd-faq-num"
					      :class="activeFaq === <?php echo $n; ?> ? 'pd-faq-num--open' : ''">
						<?php echo $n; ?>
					</span>
					<span class="pd-faq-q-text"
					      :class="activeFaq === <?php echo $n; ?> ? 'text-brand-800' : 'text-slate-800'">
						<?php echo esc_html( $faq['q'] ); ?>
					</span>
					<i data-lucide="chevron-down"
					   :class="activeFaq === <?php echo $n; ?> ? 'rotate-180 text-brand-500' : 'text-slate-400'"
					   class="pd-faq-chevron"></i>
				</button>

				<div x-show="activeFaq === <?php echo $n; ?>"
				     x-transition:enter="transition ease-out duration-150"
				     x-transition:enter-start="opacity-0"
				     x-transition:enter-end="opacity-100"
				     x-transition:leave="transition ease-in duration-100"
				     x-transition:leave-end="opacity-0"
				     style="display:none;">
					<div class="pd-faq-a">
						<p><?php echo wp_kses_post( nl2br( esc_html( $faq['a'] ?? '' ) ) ); ?></p>
					</div>
				</div>

			</div>
			<?php endforeach; ?>
		</div>

	</div>
</section>
<?php endif; // show_faq ?>


<?php if ( $show_subscribe ) : ?>
<!-- ════════════════════════════════════════════════════════════════════════
     SUBSCRIBE
════════════════════════════════════════════════════════════════════════ -->
<section class="py-16 bg-gradient-to-br from-brand-50 via-white to-slate-50 border-b border-slate-200">
	<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
		<div class="bg-white p-8 sm:p-12 rounded-3xl border border-brand-200 shadow-xl relative overflow-hidden">
			<div class="max-w-2xl mx-auto">
				<span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-600 border border-brand-200 uppercase"><?php esc_html_e( 'Research Updates', 'peptide-dictionary' ); ?></span>
				<h2 id="pd-subscribe-heading" class="text-2xl sm:text-3xl font-black text-slate-900 mt-3 mb-3"><?php echo esc_html( pd_mod( 'pd_subscribe_heading' ) ); ?></h2>
				<p id="pd-subscribe-subtext" class="text-sm text-slate-600 mb-8 leading-relaxed"><?php echo esc_html( pd_mod( 'pd_subscribe_subtext' ) ); ?></p>

				<div x-show="!subscribed" class="pd-subscribe-row">
					<input type="email" x-model="subEmail"
					       placeholder="<?php esc_attr_e( 'Enter researcher email address…', 'peptide-dictionary' ); ?>"
					       class="pd-subscribe-input"
					       @keydown.enter="handleSubscribe(subEmail)">
					<button type="button" @click="handleSubscribe(subEmail)"
					        :disabled="subscribing"
					        class="pd-subscribe-btn">
						<span x-show="!subscribing" id="pd-subscribe-btn"><?php echo esc_html( pd_mod( 'pd_subscribe_btn' ) ); ?></span>
						<span x-show="subscribing">…</span>
					</button>
				</div>

				<div x-show="subscribed"
				     class="bg-emerald-50 text-emerald-800 p-4 rounded-xl border border-emerald-200 text-sm font-bold"
				     style="display:none;">
					✓ <span x-text="subscribeMsg"><?php esc_html_e( 'Thank you! You are subscribed to new research protocol releases.', 'peptide-dictionary' ); ?></span>
				</div>
			</div>
		</div>
	</div>
</section>
<?php endif; // show_subscribe ?>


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

<!-- Hero Slider Alpine Component -->
<script>
document.addEventListener('alpine:init', () => {
	Alpine.data('pdHeroSlider', (slides, duration) => ({
		slides: slides || [],
		current: 0,
		timer: null,
		init() {
			if (this.slides.length > 1) {
				this.timer = setInterval(() => {
					this.current = (this.current + 1) % this.slides.length;
				}, duration || 4000);
			}
		},
		jumpTo(i) {
			this.current = i;
			clearInterval(this.timer);
			this.timer = setInterval(() => {
				this.current = (this.current + 1) % this.slides.length;
			}, duration || 4000);
		},
		destroy() { clearInterval(this.timer); }
	}));
});
</script>

<?php get_footer(); ?>
