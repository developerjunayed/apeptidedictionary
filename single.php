<?php
/**
 * The template for displaying all single blog posts (guides, research, etc.)
 *
 * Layout: dark hero → max-w-7xl two-column (sticky TOC left | article card right)
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_title  = get_the_title();
	$post_date   = get_the_date( 'F j, Y' );
	$updated     = get_the_modified_date( 'F j, Y' );
	$author_name = get_the_author();
	$raw_content = get_the_content();

	// Primary category.
	$categories = get_the_category();
	$cat_label  = ! empty( $categories ) ? $categories[0]->name : '';
	$cat_url    = ! empty( $categories ) ? get_category_link( $categories[0]->term_id ) : '';

	// Tags.
	$tags = get_the_tags();

	// Estimated read time (~200 wpm).
	$word_count = str_word_count( strip_tags( $raw_content ) );
	$read_time  = max( 1, (int) round( $word_count / 200 ) );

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

	// Build TOC items from h2 tags.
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

<!-- ── Hero ──────────────────────────────────────────────────────────── -->
<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
			<i data-lucide="book-open" class="w-4 h-4" aria-hidden="true"></i>
			<?php if ( $cat_label ) : ?>
				<a href="<?php echo esc_url( $cat_url ); ?>" class="hover:text-brand-100 transition-colors">
					<?php echo esc_html( $cat_label ); ?>
				</a>
			<?php else : ?>
				<?php bloginfo( 'name' ); ?>
			<?php endif; ?>
		</div>

		<h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white leading-tight mb-4 max-w-3xl">
			<?php echo esc_html( $post_title ); ?>
		</h1>

		<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-slate-400 text-sm">
			<?php if ( $author_name ) : ?>
			<span class="flex items-center gap-1.5">
				<i data-lucide="user" class="w-3.5 h-3.5" aria-hidden="true"></i>
				<?php echo esc_html( $author_name ); ?>
			</span>
			<?php endif; ?>
			<span class="flex items-center gap-1.5">
				<i data-lucide="calendar" class="w-3.5 h-3.5" aria-hidden="true"></i>
				<?php echo esc_html( $post_date ); ?>
			</span>
			<span class="flex items-center gap-1.5">
				<i data-lucide="clock" class="w-3.5 h-3.5" aria-hidden="true"></i>
				<?php printf( esc_html__( '%d min read', 'peptide-dictionary' ), $read_time ); ?>
			</span>
			<?php if ( $updated && $updated !== $post_date ) : ?>
			<span class="flex items-center gap-1.5 text-slate-500">
				<i data-lucide="refresh-cw" class="w-3.5 h-3.5" aria-hidden="true"></i>
				<?php printf( esc_html__( 'Updated %s', 'peptide-dictionary' ), esc_html( $updated ) ); ?>
			</span>
			<?php endif; ?>
		</div>

	</div>
</div>

<!-- ── Body ──────────────────────────────────────────────────────────── -->
<div class="bg-slate-50 min-h-screen" <?php if ( $has_toc ) : ?>x-data="pdTocTracker()" x-init="init()"<?php endif; ?>>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
<div class="grid grid-cols-1 <?php echo $has_toc ? 'lg:grid-cols-12' : ''; ?> gap-8 items-start">

	<!-- ── LEFT: Sticky TOC ───────────────────────────────────────────── -->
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

	<!-- ── RIGHT: Article ─────────────────────────────────────────────── -->
	<div class="<?php echo $has_toc ? 'lg:col-span-9' : 'max-w-3xl mx-auto w-full'; ?>">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-10 text-slate-700 leading-relaxed' ); ?>>

			<?php if ( has_post_thumbnail() ) : ?>
			<div class="mb-8 rounded-xl overflow-hidden -mx-6 sm:-mx-10 -mt-6 sm:-mt-10">
				<?php the_post_thumbnail( 'large', array( 'class' => 'w-full h-64 sm:h-80 object-cover' ) ); ?>
			</div>
			<?php endif; ?>

			<div class="pd-policy-body">
				<?php echo $processed_content; ?>
			</div>

			<?php wp_link_pages( array(
				'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'peptide-dictionary' ),
				'after'  => '</div>',
			) ); ?>

		</article>

		<!-- Tags -->
		<?php if ( $tags ) : ?>
		<div class="mt-6 flex flex-wrap gap-2">
			<?php foreach ( $tags as $tag ) : ?>
			<a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>"
			   class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-brand-100 hover:text-brand-700 transition-colors">
				#<?php echo esc_html( $tag->name ); ?>
			</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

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
				<?php esc_html_e( 'Edit this post', 'peptide-dictionary' ); ?>
			</a>
			<?php endif; ?>
		</div>

		<!-- Post navigation -->
		<?php
		$prev_post = get_previous_post();
		$next_post = get_next_post();
		if ( $prev_post || $next_post ) :
		?>
		<div class="pd-post-nav-grid mt-6">
			<?php if ( $prev_post ) : ?>
			<a href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>" class="pd-post-nav-card">
				<span class="pd-post-nav-label">
					<i data-lucide="arrow-left" class="w-3 h-3" aria-hidden="true"></i>
					<?php esc_html_e( 'Previous', 'peptide-dictionary' ); ?>
				</span>
				<span class="pd-post-nav-title"><?php echo esc_html( get_the_title( $prev_post ) ); ?></span>
			</a>
			<?php else : ?>
			<span></span>
			<?php endif; ?>

			<?php if ( $next_post ) : ?>
			<a href="<?php echo esc_url( get_permalink( $next_post ) ); ?>" class="pd-post-nav-card pd-post-nav-card--next">
				<span class="pd-post-nav-label">
					<?php esc_html_e( 'Next', 'peptide-dictionary' ); ?>
					<i data-lucide="arrow-right" class="w-3 h-3" aria-hidden="true"></i>
				</span>
				<span class="pd-post-nav-title"><?php echo esc_html( get_the_title( $next_post ) ); ?></span>
			</a>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>

</div>
</div>
</div>

<script>
function pdTocTracker() {
	return {
		activeId: '',
		_obs: null,
		init() {
			const secs = document.querySelectorAll( 'article [id], h2[id]' );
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

<?php
endwhile;

get_footer();
