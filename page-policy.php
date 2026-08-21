<?php
/**
 * Template Name: Policy Page
 *
 * Informational pages: Editorial Policy, Terms of Service, Research Policy.
 * Renders a branded hero + max-width article with proper typography.
 *
 * @package Peptide_Dictionary
 */

get_header();

$post_title = get_the_title();
$updated    = get_the_modified_date( 'F j, Y' );
?>

<!-- ── Hero ──────────────────────────────────────────────────────────────── -->
<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14 px-4 sm:px-6 lg:px-8">
	<div class="max-w-3xl mx-auto">
		<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-4">
			<i data-lucide="file-text" class="w-4 h-4" aria-hidden="true"></i>
			<?php esc_html_e( 'aPeptideDictionary', 'peptide-dictionary' ); ?>
		</div>
		<h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white leading-tight mb-3">
			<?php echo esc_html( $post_title ); ?>
		</h1>
		<p class="text-slate-400 text-sm">
			<?php
			printf(
				/* translators: date string */
				esc_html__( 'Last updated: %s', 'peptide-dictionary' ),
				esc_html( $updated )
			);
			?>
		</p>
	</div>
</div>

<!-- ── Body ──────────────────────────────────────────────────────────────── -->
<div class="bg-white py-12 px-4 sm:px-6 lg:px-8">
	<div class="max-w-3xl mx-auto">

		<?php
		// Build a quick table of contents from h2 headings in the content.
		$content = get_the_content();
		preg_match_all( '/<h2[^>]*?(?:id="([^"]*)")?[^>]*>(.*?)<\/h2>/is', $content, $headings, PREG_SET_ORDER );

		if ( count( $headings ) > 2 ) : ?>
		<nav class="bg-brand-50 border border-brand-200 rounded-2xl p-5 mb-10"
		     aria-label="<?php esc_attr_e( 'Table of contents', 'peptide-dictionary' ); ?>">
			<p class="text-xs font-black text-brand-700 uppercase tracking-widest mb-3 flex items-center gap-1.5">
				<i data-lucide="list" class="w-3.5 h-3.5" aria-hidden="true"></i>
				<?php esc_html_e( 'Contents', 'peptide-dictionary' ); ?>
			</p>
			<ol class="space-y-1.5 list-none m-0 p-0">
				<?php foreach ( $headings as $h ) :
					$raw_text = strip_tags( $h[2] );
					// Use explicit id if present, otherwise generate from text.
					$anchor   = $h[1] ?: sanitize_title( $raw_text );
				?>
				<li>
					<a href="#<?php echo esc_attr( $anchor ); ?>"
					   class="text-xs font-semibold text-brand-700 hover:text-brand-900 hover:underline transition-colors flex items-start gap-1.5">
						<i data-lucide="chevron-right" class="w-3 h-3 mt-0.5 shrink-0" aria-hidden="true"></i>
						<?php echo esc_html( $raw_text ); ?>
					</a>
				</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php endif; ?>

		<!-- Article content -->
		<article class="pd-policy-body">
			<?php
			// Inject id attributes on h2 tags that don't already have one,
			// so table-of-contents anchor links work.
			$processed = preg_replace_callback(
				'/<h2([^>]*)>(.*?)<\/h2>/is',
				static function ( $m ) {
					// Skip if id already present.
					if ( strpos( $m[1], 'id=' ) !== false ) {
						return $m[0];
					}
					$id = sanitize_title( strip_tags( $m[2] ) );
					return '<h2' . $m[1] . ' id="' . esc_attr( $id ) . '">' . $m[2] . '</h2>';
				},
				apply_filters( 'the_content', $content )
			);
			echo wp_kses_post( $processed );
			?>
		</article>

		<!-- Back link -->
		<div class="mt-12 pt-8 border-t border-slate-100 flex justify-between items-center">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"
			   class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-brand-600 transition-colors">
				<i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
				<?php esc_html_e( 'Back to Home', 'peptide-dictionary' ); ?>
			</a>
			<span class="text-[11px] text-slate-400">
				<?php printf( esc_html__( 'Updated %s', 'peptide-dictionary' ), esc_html( $updated ) ); ?>
			</span>
		</div>

	</div>
</div>

<?php get_footer(); ?>
