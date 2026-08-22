<?php
/**
 * Blog / Posts index template (home.php).
 *
 * WordPress loads this when a static "Posts page" (page_for_posts) is configured.
 * Uses the same dark-hero + card-grid layout as archive.php.
 *
 * @package Peptide_Dictionary
 */

get_header();

$post_count = wp_count_posts()->publish;
?>

<!-- ── Hero ──────────────────────────────────────────────────────────── -->
<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
		<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
			<i data-lucide="book-open" class="w-4 h-4" aria-hidden="true"></i>
			<?php bloginfo( 'name' ); ?>
		</div>
		<h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white leading-tight mb-3 max-w-3xl">
			<?php esc_html_e( 'Blog &amp; Research', 'peptide-dictionary' ); ?>
		</h1>
		<p class="text-slate-400 text-sm max-w-xl">
			<?php esc_html_e( 'Reconstitution guides, dosage science, and peer-reviewed research breakdowns for laboratory researchers.', 'peptide-dictionary' ); ?>
		</p>
	</div>
</div>

<!-- ── Post grid ──────────────────────────────────────────────────────── -->
<div class="bg-white py-12">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<?php if ( have_posts() ) : ?>
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
			<?php while ( have_posts() ) : the_post(); ?>

			<?php
			$categories = get_the_category();
			$cat_label  = ! empty( $categories ) ? $categories[0]->name : '';
			$cat_url    = ! empty( $categories ) ? get_category_link( $categories[0]->term_id ) : '';
			$word_count = str_word_count( strip_tags( get_the_content() ) );
			$read_time  = max( 1, (int) round( $word_count / 200 ) );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition-shadow overflow-hidden flex flex-col' ); ?>>

				<?php if ( has_post_thumbnail() ) : ?>
				<a href="<?php the_permalink(); ?>" class="block aspect-video overflow-hidden bg-slate-100" tabindex="-1" aria-hidden="true">
					<?php the_post_thumbnail( 'medium_large', array( 'class' => 'w-full h-full object-cover hover:scale-105 transition-transform duration-300' ) ); ?>
				</a>
				<?php endif; ?>

				<div class="p-6 flex flex-col flex-1">

					<?php if ( $cat_label ) : ?>
					<a href="<?php echo esc_url( $cat_url ); ?>"
					   class="inline-block text-xs font-bold uppercase tracking-widest text-brand-600 hover:text-brand-800 mb-2 transition-colors">
						<?php echo esc_html( $cat_label ); ?>
					</a>
					<?php endif; ?>

					<h2 class="text-lg font-bold text-slate-900 leading-snug mb-2">
						<a href="<?php the_permalink(); ?>" class="hover:text-brand-700 transition-colors">
							<?php the_title(); ?>
						</a>
					</h2>

					<p class="text-slate-500 text-sm leading-relaxed mb-4 flex-1">
						<?php echo esc_html( wp_trim_words( get_the_excerpt() ?: strip_tags( get_the_content() ), 20, '...' ) ); ?>
					</p>

					<div class="flex items-center justify-between text-xs text-slate-400 mt-auto pt-4 border-t border-slate-100">
						<span class="flex items-center gap-1">
							<i data-lucide="calendar" class="w-3.5 h-3.5" aria-hidden="true"></i>
							<?php echo esc_html( get_the_date( 'M j, Y' ) ); ?>
						</span>
						<span class="flex items-center gap-1">
							<i data-lucide="clock" class="w-3.5 h-3.5" aria-hidden="true"></i>
							<?php printf( esc_html__( '%d min', 'peptide-dictionary' ), $read_time ); ?>
						</span>
					</div>

				</div>
			</article>

			<?php endwhile; ?>
		</div>

		<!-- Pagination -->
		<div class="mt-10 flex justify-center">
			<?php
			the_posts_pagination( array(
				'mid_size'           => 2,
				'prev_text'          => '<span class="flex items-center gap-1"><i data-lucide="chevron-left" class="w-4 h-4"></i> ' . esc_html__( 'Previous', 'peptide-dictionary' ) . '</span>',
				'next_text'          => '<span class="flex items-center gap-1">' . esc_html__( 'Next', 'peptide-dictionary' ) . ' <i data-lucide="chevron-right" class="w-4 h-4"></i></span>',
				'class'              => 'pd-pagination',
				'screen_reader_text' => esc_html__( 'Posts navigation', 'peptide-dictionary' ),
			) );
			?>
		</div>

		<?php else : ?>
		<div class="text-center py-24 text-slate-400">
			<i data-lucide="inbox" class="w-12 h-12 mx-auto mb-4 opacity-40" aria-hidden="true"></i>
			<p class="text-lg font-semibold"><?php esc_html_e( 'No posts found.', 'peptide-dictionary' ); ?></p>
			<p class="text-sm mt-2"><?php esc_html_e( 'Check back soon — new guides and research breakdowns are added regularly.', 'peptide-dictionary' ); ?></p>
		</div>
		<?php endif; ?>

	</div>
</div>

<?php get_footer(); ?>
