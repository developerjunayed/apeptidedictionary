<?php
/**
 * Single Peptide Protocol template
 *
 * Matches the design of static/post.html:
 *  – Sticky TOC sidebar (auto-generated from sections)
 *  – Main content card with all protocol sections
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$vial_size  = get_post_meta( $post_id, '_vial_size', true );
	$badges_raw = get_post_meta( $post_id, '_protocol_badges', true );
	$badges     = $badges_raw ? array_filter( array_map( 'trim', explode( ',', $badges_raw ) ) ) : array();

	// Linked peptide(s).
	$linked_ids  = (array) get_post_meta( $post_id, '_linked_peptides', true );
	$linked_ids  = array_filter( $linked_ids );
	$linked_name = '';
	if ( ! empty( $linked_ids ) ) {
		$linked_post = get_post( $linked_ids[0] );
		$linked_name = $linked_post ? $linked_post->post_title : '';
	}

	// Pre-collect TOC (we need to render sections then read the TOC).
	// We buffer the sections output so we can build the TOC first.
	ob_start();
	Peptide_Section_Renderer::render( $post_id );
	$sections_output = ob_get_clean();

	$toc_items = Peptide_Section_Renderer::get_toc();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

	<!-- Breadcrumbs -->
	<nav class="flex text-xs font-semibold text-slate-500 space-x-2 mb-8" aria-label="Breadcrumb">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:underline">
			<?php esc_html_e( 'Home', 'peptide-dictionary' ); ?>
		</a>
		<span aria-hidden="true">/</span>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>" class="hover:underline">
			<?php esc_html_e( 'Protocols', 'peptide-dictionary' ); ?>
		</a>
		<?php if ( $linked_name ) : ?>
			<span aria-hidden="true">/</span>
			<span class="text-slate-700"><?php echo esc_html( $linked_name ); ?></span>
		<?php endif; ?>
		<span aria-hidden="true">/</span>
		<span class="text-slate-900"><?php the_title(); ?></span>
	</nav>

	<!-- Two-column layout: TOC + Content -->
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

		<!-- Sticky Table of Contents -->
		<?php if ( ! empty( $toc_items ) ) : ?>
		<aside class="lg:col-span-4 xl:col-span-3 lg:sticky lg:top-24 z-30 max-h-[calc(100vh-6rem)] overflow-y-auto pr-2">
			<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4"
			     x-data="{ activeId: '<?php echo esc_attr( $toc_items[0]['id'] ?? '' ); ?>' }">
				<div class="border-b border-slate-100 pb-3">
					<h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
						<?php esc_html_e( 'Table of Contents', 'peptide-dictionary' ); ?>
					</h3>
				</div>
				<nav class="space-y-1 text-xs font-medium" aria-label="On this page">
					<?php foreach ( $toc_items as $toc ) : ?>
						<a href="#<?php echo esc_attr( $toc['id'] ); ?>"
						   @click="activeId = '<?php echo esc_attr( $toc['id'] ); ?>'"
						   :class="activeId === '<?php echo esc_attr( $toc['id'] ); ?>'
						           ? 'bg-brand-50 text-brand-700 font-bold border-l-4 border-brand-600 pl-3'
						           : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 pl-4'"
						   class="flex items-center justify-between py-2 pr-3 rounded-r-lg transition-all duration-150 leading-tight group">
							<span><?php echo esc_html( $toc['label'] ); ?></span>
							<i data-lucide="chevron-right"
							   class="w-3.5 h-3.5 shrink-0 opacity-0 group-hover:opacity-100 transition-all"
							   aria-hidden="true"></i>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>
		</aside>
		<?php endif; ?>

		<!-- Main article content -->
		<main class="<?php echo ! empty( $toc_items ) ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'; ?> space-y-10">

			<!-- Article header -->
			<div class="space-y-4 border-b border-slate-200 pb-8">

				<!-- Date + author meta -->
				<div class="text-xs text-slate-500 space-x-3">
					<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>">
						<?php /* translators: %s = human-readable date */ printf( esc_html__( 'Published %s', 'peptide-dictionary' ), esc_html( get_the_date() ) ); ?>
					</time>
					<span>·</span>
					<span><?php the_modified_date( null, esc_html__( 'Updated ', 'peptide-dictionary' ) ); ?></span>
				</div>

				<!-- Badges -->
				<?php if ( ! empty( $badges ) || $vial_size ) : ?>
					<div class="flex flex-wrap items-center gap-2">
						<?php if ( $vial_size ) : ?>
							<span class="px-3 py-0.5 rounded-md text-xs font-bold bg-slate-200 text-slate-800">
								<?php echo esc_html( $vial_size ); ?>
							</span>
						<?php endif; ?>
						<?php foreach ( $badges as $badge ) : ?>
							<span class="px-3 py-0.5 rounded-md text-xs font-bold bg-brand-100 text-brand-800">
								<?php echo esc_html( $badge ); ?>
							</span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight leading-tight">
					<?php the_title(); ?>
				</h1>

				<?php if ( has_excerpt() ) : ?>
					<p class="text-slate-600 text-base sm:text-lg leading-relaxed">
						<?php the_excerpt(); ?>
					</p>
				<?php endif; ?>
			</div>

			<!-- All protocol sections (buffered output from renderer) -->
			<article class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 shadow-sm space-y-12 text-slate-700 leading-relaxed">
				<?php echo $sections_output; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</article>

		</main>
	</div>

</div>

<?php
endwhile;

get_footer();
