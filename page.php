<?php
/**
 * The template for displaying all pages.
 *
 * Layout: dark hero → max-w-7xl two-column (sticky TOC left | article card right).
 * Calculator page gets a full-width max-w-7xl layout with no card/sidebar.
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_title   = get_the_title();
	$updated      = get_the_modified_date( 'F j, Y' );
	$raw_content  = get_the_content();
	$pd_page_type = get_post_meta( get_the_ID(), '_pd_theme_page', true );
	$is_calc_page = ( 'calculator' === $pd_page_type ) || is_page( 'calculator' );

	// Calculator: full width, no sidebar, no card wrapper.
	if ( $is_calc_page ) :
		$filtered = apply_filters( 'the_content', $raw_content );
		?>

		<!-- ── Calculator Hero ────────────────────────────────────────────── -->
		<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14">
			<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
				<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
					<i data-lucide="calculator" class="w-4 h-4" aria-hidden="true"></i>
					<?php bloginfo( 'name' ); ?>
				</div>
				<h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white leading-tight mb-3">
					<?php echo esc_html( $post_title ); ?>
				</h1>
				<?php if ( $updated ) : ?>
				<p class="text-slate-400 text-sm">
					<?php printf( esc_html__( 'Last updated: %s', 'peptide-dictionary' ), esc_html( $updated ) ); ?>
				</p>
				<?php endif; ?>
			</div>
		</div>

		<!-- ── Calculator Body ────────────────────────────────────────────── -->
		<div class="bg-white py-12">
			<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'pd-policy-body' ); ?>>
					<?php echo $filtered; // Already kses-filtered on save. ?>
				</article>
			</div>
		</div>

	<?php
	else :
		// Standard informational page (policy, terms, etc.)

		// Process content and inject heading IDs.
		$filtered = apply_filters( 'the_content', $raw_content );
		$processed_content = preg_replace_callback(
			'/<h2([^>]*)>(.*?)<\/h2>/is',
			static function ( $m ) {
				if ( strpos( $m[1], 'id=' ) !== false ) {
					return $m[0];
				}
				return '<h2' . $m[1] . ' id="' . esc_attr( sanitize_title( strip_tags( $m[2] ) ) ) . '">' . $m[2] . '</h2>';
			},
			$filtered
		);

		// Build TOC items from h2 tags (after IDs injected).
		preg_match_all( '/<h2[^>]*?id="([^"]*)"[^>]*>(.*?)<\/h2>/is', $processed_content, $headings, PREG_SET_ORDER );
		$toc_items = array();
		foreach ( $headings as $h ) {
			$toc_items[] = array(
				'id'    => $h[1],
				'label' => strip_tags( $h[2] ),
			);
		}
		$has_toc = count( $toc_items ) >= 2;
		?>

		<!-- ── Hero ──────────────────────────────────────────────────────── -->
		<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14">
			<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
				<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
					<i data-lucide="file-text" class="w-4 h-4" aria-hidden="true"></i>
					<?php bloginfo( 'name' ); ?>
				</div>
				<h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white leading-tight mb-3 max-w-3xl">
					<?php echo esc_html( $post_title ); ?>
				</h1>
				<?php if ( $updated ) : ?>
				<p class="text-slate-400 text-sm">
					<?php printf( esc_html__( 'Last updated: %s', 'peptide-dictionary' ), esc_html( $updated ) ); ?>
				</p>
				<?php endif; ?>
			</div>
		</div>

		<!-- ── Body ──────────────────────────────────────────────────────── -->
		<div class="bg-slate-50 min-h-screen" <?php if ( $has_toc ) : ?>x-data="pdTocTracker()" x-init="init()"<?php endif; ?>>
		<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
		<div class="grid grid-cols-1 <?php echo $has_toc ? 'lg:grid-cols-12' : ''; ?> gap-8 items-start">

			<!-- ── LEFT: Sticky TOC ───────────────────────────────────────── -->
			<?php if ( $has_toc ) : ?>
			<aside class="hidden lg:block lg:col-span-3 sticky top-28 pt-[10px]">
				<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col max-h-[calc(100vh-10rem)]">
					<div class="flex items-center gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50 shrink-0">
						<i data-lucide="list" class="w-4 h-4 text-brand-500 shrink-0" aria-hidden="true"></i>
						<span class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
							<?php esc_html_e( 'Contents', 'peptide-dictionary' ); ?>
						</span>
					</div>
					<nav class="pd-toc-nav py-2 overflow-y-auto">
						<?php foreach ( $toc_items as $toc ) : ?>
						<a href="#<?php echo esc_attr( $toc['id'] ); ?>"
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
			<div class="<?php echo $has_toc ? 'lg:col-span-9' : 'max-w-3xl mx-auto w-full'; ?>">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-10 text-slate-700 leading-relaxed pd-policy-body' ); ?>>
					<?php echo $processed_content; // Already kses-filtered on save. ?>
					<?php wp_link_pages( array(
						'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'peptide-dictionary' ),
						'after'  => '</div>',
					) ); ?>
				</article>

				<!-- Footer strip -->
				<div class="mt-8 flex justify-between items-center flex-wrap gap-3">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"
					   class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-brand-600 transition-colors">
						<i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
						<?php esc_html_e( 'Back to Home', 'peptide-dictionary' ); ?>
					</a>
					<?php if ( get_edit_post_link() ) : ?>
					<a href="<?php echo esc_url( get_edit_post_link() ); ?>"
					   class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-600 transition-colors">
						<i data-lucide="pencil" class="w-3.5 h-3.5" aria-hidden="true"></i>
						<?php esc_html_e( 'Edit this page', 'peptide-dictionary' ); ?>
					</a>
					<?php endif; ?>
				</div>
			</div>

		</div>
		</div>
		</div>

		<?php if ( $has_toc ) : ?>
		<script>
		function pdTocTracker() {
			return {
				activeId: '',
				_obs: null,
				init() {
					const secs = document.querySelectorAll( 'article h2[id]' );
					if ( ! secs.length ) return;
					this.activeId = secs[0].id;
					this._obs = new IntersectionObserver( entries => {
						entries.forEach( e => { if ( e.isIntersecting ) this.activeId = e.target.id; } );
					}, { rootMargin: '-10% 0px -70% 0px', threshold: 0 } );
					secs.forEach( el => this._obs.observe( el ) );
				},
			};
		}
		</script>
		<?php endif; ?>

	<?php
	endif;
endwhile;

get_footer();
