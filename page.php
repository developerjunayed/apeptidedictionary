<?php
/**
 * The template for displaying all pages.
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_title  = get_the_title();
	$updated     = get_the_modified_date( 'F j, Y' );
	$raw_content = get_the_content();

	// Build table of contents from h2 tags.
	preg_match_all( '/<h2[^>]*?(?:id="([^"]*)")?[^>]*>(.*?)<\/h2>/is', $raw_content, $headings, PREG_SET_ORDER );
	$show_toc = count( $headings ) >= 3;

	// Inject missing id attributes so TOC anchor links work.
	$processed_content = preg_replace_callback(
		'/<h2([^>]*)>(.*?)<\/h2>/is',
		static function ( $m ) {
			if ( strpos( $m[1], 'id=' ) !== false ) {
				return $m[0];
			}
			return '<h2' . $m[1] . ' id="' . esc_attr( sanitize_title( strip_tags( $m[2] ) ) ) . '">' . $m[2] . '</h2>';
		},
		apply_filters( 'the_content', $raw_content )
	);
	?>

	<!-- ── Hero ─────────────────────────────────────────────────────────── -->
	<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14 px-4 sm:px-6 lg:px-8">
		<div class="max-w-3xl mx-auto">
			<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
				<i data-lucide="file-text" class="w-4 h-4" aria-hidden="true"></i>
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

	<!-- ── Body ──────────────────────────────────────────────────────────── -->
	<div class="bg-white py-12 px-4 sm:px-6 lg:px-8">
		<div class="max-w-3xl mx-auto">

			<?php if ( $show_toc ) : ?>
			<!-- Table of contents -->
			<nav class="bg-brand-50 border border-brand-200 rounded-2xl p-5 mb-10"
			     aria-label="<?php esc_attr_e( 'Table of contents', 'peptide-dictionary' ); ?>">
				<p class="text-xs font-black text-brand-700 uppercase tracking-widest mb-3 flex items-center gap-1.5">
					<i data-lucide="list" class="w-3.5 h-3.5" aria-hidden="true"></i>
					<?php esc_html_e( 'Contents', 'peptide-dictionary' ); ?>
				</p>
				<ol class="space-y-1.5 list-none m-0 p-0">
					<?php foreach ( $headings as $h ) :
						$raw_text = strip_tags( $h[2] );
						$anchor   = $h[1] ?: sanitize_title( $raw_text );
					?>
					<li>
						<a href="#<?php echo esc_attr( $anchor ); ?>"
						   class="text-xs font-semibold text-brand-700 hover:text-brand-900 hover:underline transition-colors flex items-center gap-1.5">
							<i data-lucide="chevron-right" class="w-3 h-3 shrink-0" aria-hidden="true"></i>
							<?php echo esc_html( $raw_text ); ?>
						</a>
					</li>
					<?php endforeach; ?>
				</ol>
			</nav>
			<?php endif; ?>

			<!-- Article content -->
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'pd-policy-body' ); ?>>
				<?php echo wp_kses_post( $processed_content ); ?>

				<?php
				wp_link_pages(
					array(
						'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'peptide-dictionary' ),
						'after'  => '</div>',
					)
				);
				?>
			</article>

			<!-- Footer strip -->
			<div class="mt-12 pt-8 border-t border-slate-100 flex justify-between items-center flex-wrap gap-3">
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

		</div><!-- .max-w-3xl -->
	</div><!-- .bg-white -->

<?php
endwhile;

get_footer();
