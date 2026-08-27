<?php
/**
 * Single Peptide — Article Layout
 *
 * Matches the reference design (peptidedosages.com/5-amino-1mq-peptide/):
 *  1. Dark hero with centred title + meta-pill row
 *  2. Light content area: left sticky TOC | right article column
 *     - Featured image/cover card at the very top of the article column
 *     - Section content flows below
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_id = get_the_ID();

	// Render sections; read TOC afterwards.
	ob_start();
	Peptide_Section_Renderer::render( $post_id, 'peptide' );
	$sections_output = ob_get_clean();
	$toc_items       = Peptide_Section_Renderer::get_toc();

	// Reading-time estimate (words / 200 wpm, minimum 1 min).
	$word_count   = str_word_count( wp_strip_all_tags( $sections_output ) );
	$reading_mins = max( 1, (int) round( $word_count / 200 ) );

	// Taxonomy terms.
	$terms = get_the_terms( $post_id, 'peptide_category' );

	// Linked protocols (protocols that selected this peptide in Linked Peptides).
	// Meta is a serialized int array — exact meta_value match never finds it.
	$linked = get_posts(
		array(
			'post_type'      => array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
			'posts_per_page' => 12,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post_status'    => 'publish',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_linked_peptides',
					'value'   => sprintf( 'i:%d;', (int) $post_id ),
					'compare' => 'LIKE',
				),
			),
		)
	);
	$pt_labels = array(
		'peptide_protocol' => 'Single Protocol',
		'peptide_blend'    => 'Blend',
		'peptide_stack'    => 'Stack',
	);

	$published = get_the_date();
	$modified  = get_the_modified_date();
?>

<!-- ════════════════════════════════════════════════════════════════════════
     DARK HERO
════════════════════════════════════════════════════════════════════════ -->
<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">

		<!-- Breadcrumb -->
		<nav class="flex items-center gap-x-2 text-xs font-medium text-slate-400 mb-6" aria-label="Breadcrumb">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="text-slate-400 hover:text-slate-200 transition-colors">Home</a>
			<span class="text-slate-600">›</span>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide' ) ); ?>" class="text-slate-400 hover:text-slate-200 transition-colors">Peptide Library</a>
			<span class="text-slate-600">›</span>
			<span class="text-slate-200 line-clamp-1"><?php the_title(); ?></span>
		</nav>

		<!-- Title -->
		<h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-tight mb-4 max-w-3xl">
			<?php the_title(); ?>
		</h1>

		<!-- Meta pills row -->
		<div class="flex flex-wrap items-center gap-2 text-xs font-semibold">

			<span class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
				<i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-500" aria-hidden="true"></i>
				Published <?php echo esc_html( $published ); ?>
			</span>

			<?php if ( $modified && $modified !== $published ) : ?>
			<span class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
				<i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-slate-500" aria-hidden="true"></i>
				Updated <?php echo esc_html( $modified ); ?>
			</span>
			<?php endif; ?>

			<span class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
				<i data-lucide="clock" class="w-3.5 h-3.5 text-slate-500" aria-hidden="true"></i>
				<?php echo esc_html( $reading_mins ); ?> min read
			</span>

			<?php if ( $terms && ! is_wp_error( $terms ) ) :
				foreach ( $terms as $term ) : ?>
				<a href="<?php echo esc_url( get_term_link( $term ) ); ?>"
				   class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-600 hover:bg-brand-500 text-white border border-brand-500 transition-colors">
					<i data-lucide="tag" class="w-3.5 h-3.5" aria-hidden="true"></i>
					<?php echo esc_html( $term->name ); ?>
				</a>
				<?php endforeach;
			endif; ?>

		</div><!-- /meta -->

	</div>
</div><!-- /dark hero -->

<!-- ════════════════════════════════════════════════════════════════════════
     CONTENT AREA
════════════════════════════════════════════════════════════════════════ -->
<div class="bg-slate-50 min-h-screen" x-data="peptideTocTracker()" x-init="init()">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

	<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

		<!-- ── LEFT: Sticky TOC ───────────────────────────────────────── -->
		<?php if ( ! empty( $toc_items ) ) : ?>
		<aside class="hidden lg:block lg:col-span-3 sticky top-28 pt-[10px]">
			<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col max-h-[calc(100vh-10rem)]">
				<div class="flex items-center gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50 shrink-0">
					<i data-lucide="list" class="w-4 h-4 text-brand-500 shrink-0" aria-hidden="true"></i>
					<span class="text-xs font-extrabold uppercase tracking-wider text-slate-600">Contents</span>
				</div>
				<nav class="pd-toc-nav py-2 overflow-y-auto">
					<?php foreach ( $toc_items as $toc ) :
						$tid = esc_attr( $toc['id'] );
					?>
					<a href="#<?php echo $tid; ?>"
					   :class="activeId === '<?php echo esc_js( $toc['id'] ); ?>'
					       ? 'text-secondary-700 bg-secondary-50 border-l-2 border-secondary-500'
					       : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 border-l-2 border-transparent'"
					   class="pd-toc-link flex items-center gap-2 px-4 py-2.5 my-0.5 mx-1 rounded-r-lg text-xs font-semibold transition-colors duration-150 leading-snug group">
						<i data-lucide="chevron-right"
						   class="w-3 h-3 shrink-0 transition-colors"
						   :class="activeId === '<?php echo esc_js( $toc['id'] ); ?>' ? 'text-secondary-500' : 'text-slate-300 group-hover:text-slate-500'"
						   aria-hidden="true"></i>
						<span class="min-w-0"><?php echo esc_html( $toc['label'] ); ?></span>
					</a>
					<?php endforeach; ?>
				</nav>
			</div>
		</aside>
		<?php endif; ?>

		<!-- ── RIGHT: Article ─────────────────────────────────────────── -->
		<div class="<?php echo ! empty( $toc_items ) ? 'lg:col-span-9' : 'lg:col-span-12'; ?> space-y-6">

			<!-- Article card: featured image and body share one continuous surface -->
			<article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden text-slate-700 leading-relaxed">

				<?php if ( has_post_thumbnail() ) : ?>
					<div class="relative">
						<?php
						// 'full' serves the original upload; WordPress adds srcset so
						// high-DPI screens get a sharp image instead of an upscaled one.
						the_post_thumbnail( 'full', array(
							'class' => 'w-full h-auto block',
							'sizes' => '(max-width: 1024px) 100vw, 900px',
						) );
						?>
						<!-- Fades the image bottom into the card so there is no hard edge. -->
						<div class="pd-featured-fade" aria-hidden="true"></div>
					</div>
				<?php endif; ?>

				<div class="p-6 sm:p-10">

					<?php if ( has_excerpt() ) : ?>
						<p class="text-base text-slate-600 leading-relaxed mb-6">
							<?php echo wp_kses_post( get_the_excerpt() ); ?>
						</p>
					<?php endif; ?>

					<?php if ( $sections_output ) : ?>
						<?php echo $sections_output; ?>
					<?php else : ?>
						<div class="py-6 text-center">
							<i data-lucide="file-text" class="w-10 h-10 text-slate-300 mx-auto mb-3" aria-hidden="true"></i>
							<p class="text-slate-400 text-sm">No content yet — add sections in the editor.</p>
						</div>
					<?php endif; ?>

					<?php peptide_render_evidence_footer(); ?>

				</div>
			</article>

			<!-- Linked Protocols -->
			<?php if ( ! empty( $linked ) ) : ?>
			<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
				<h2 class="text-lg font-bold text-slate-900 mb-1">Matching Dosage Protocols</h2>
				<p class="text-sm text-slate-500 mb-5">Vial-specific reconstitution, concentration, and measurement guides.</p>
				<div class="grid sm:grid-cols-2 gap-3">
					<?php foreach ( $linked as $proto ) :
						$pt       = $proto->post_type;
						$pt_label = $pt_labels[ $pt ] ?? ucfirst( $pt );
						$vial_raw_sp = get_post_meta( $proto->ID, '_vial_sizes', true );
					if ( empty( $vial_raw_sp ) ) {
						$vial_raw_sp = get_post_meta( $proto->ID, '_vial_size', true );
					}
					$vial = '';
					if ( ! empty( $vial_raw_sp ) ) {
						$vial_dec = json_decode( $vial_raw_sp, true );
						if ( is_array( $vial_dec ) && ! empty( $vial_dec ) ) {
							$first_v = reset( $vial_dec );
							$vial    = is_array( $first_v ) ? (string) ( $first_v['label'] ?? '' ) : trim( (string) $first_v );
						} elseif ( is_string( $vial_raw_sp ) ) {
							$vial = trim( $vial_raw_sp );
						}
					}
					?>
					<a href="<?php echo esc_url( get_permalink( $proto ) ); ?>"
					   class="group flex items-center gap-3 p-4 rounded-xl border border-slate-200 hover:border-brand-300 hover:shadow-sm bg-white transition-all">
						<span class="shrink-0 w-9 h-9 rounded-xl bg-brand-50 flex items-center justify-center">
							<i data-lucide="flask-conical" class="w-4 h-4 text-brand-500" aria-hidden="true"></i>
						</span>
						<div class="min-w-0 flex-1">
							<span class="block text-[10px] font-bold uppercase tracking-wider text-brand-600 mb-0.5">
								<?php echo esc_html( $pt_label ); ?><?php if ( $vial ) : ?> &middot; <?php echo esc_html( $vial ); ?><?php endif; ?>
							</span>
							<span class="block text-sm font-semibold text-slate-800 group-hover:text-brand-700 transition-colors truncate">
								<?php echo esc_html( $proto->post_title ); ?>
							</span>
						</div>
						<i data-lucide="arrow-right" class="shrink-0 w-4 h-4 text-slate-400 group-hover:text-brand-500 transition-colors" aria-hidden="true"></i>
					</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

		</div><!-- /right -->
	</div><!-- /grid -->
</div><!-- /inner -->
</div><!-- /content area -->

<script>
function peptideTocTracker() {
	return {
		activeId: '',
		_obs: null,
		init() {
			const secs = document.querySelectorAll( '.pd-article-section[id]' );
			if ( ! secs.length ) return;
			this.activeId = secs[0].id;
			this._obs = new IntersectionObserver( entries => {
				entries.forEach( e => { if ( e.isIntersecting ) this.activeId = e.target.id; } );
			}, { rootMargin: '-15% 0px -65% 0px', threshold: 0 } );
			secs.forEach( el => this._obs.observe( el ) );
		},
	};
}
</script>

<?php
endwhile;
get_footer();
