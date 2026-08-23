<?php
/**
 * Single Peptide Protocol template
 *
 * Layout matches the peptide single page:
 *  1. Dark hero with centred title + meta pills (dates, vial, badges)
 *  2. Light content area: left sticky TOC | right article card
 *
 * @package Peptide_Dictionary
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();

	// Parse vial size variants — new format: [{label, post_id}, ...].
	// Falls back to legacy _vial_size key for backward compat.
	$vial_raw = get_post_meta( $post_id, '_vial_sizes', true );
	if ( empty( $vial_raw ) ) {
		$vial_raw = get_post_meta( $post_id, '_vial_size', true );
	}
	$vial_sizes = array();
	if ( ! empty( $vial_raw ) ) {
		$decoded = json_decode( $vial_raw, true );
		if ( is_array( $decoded ) ) {
			foreach ( $decoded as $item ) {
				if ( is_array( $item ) && isset( $item['label'] ) ) {
					$vial_sizes[] = array(
						'label'   => (string) $item['label'],
						'post_id' => absint( $item['post_id'] ?? 0 ),
					);
				} elseif ( is_string( $item ) && $item !== '' ) {
					$vial_sizes[] = array( 'label' => trim( $item ), 'post_id' => 0 );
				}
			}
		} elseif ( is_string( $vial_raw ) && $vial_raw !== '' ) {
			$vial_sizes[] = array( 'label' => trim( $vial_raw ), 'post_id' => 0 );
		}
	}

	$badges_raw = get_post_meta( $post_id, '_protocol_badges', true );
	$badges     = $badges_raw ? array_filter( array_map( 'trim', explode( ',', $badges_raw ) ) ) : array();

	// Linked peptide(s).
	$linked_ids  = array_filter( (array) get_post_meta( $post_id, '_linked_peptides', true ) );
	$linked_name = '';
	$linked_url  = '';
	if ( ! empty( $linked_ids ) ) {
		$linked_post = get_post( $linked_ids[0] );
		if ( $linked_post ) {
			$linked_name = $linked_post->post_title;
			$linked_url  = get_permalink( $linked_post );
		}
	}

	ob_start();
	Peptide_Section_Renderer::render( $post_id );
	$sections_output = ob_get_clean();
	$toc_items       = Peptide_Section_Renderer::get_toc();

	$word_count   = str_word_count( wp_strip_all_tags( $sections_output ) );
	$reading_mins = max( 1, (int) round( $word_count / 200 ) );
	$published    = get_the_date();
	$modified     = get_the_modified_date();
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
			<a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>" class="text-slate-400 hover:text-slate-200 transition-colors">Protocols</a>
			<?php if ( $linked_name ) : ?>
				<span class="text-slate-600">›</span>
				<?php if ( $linked_url ) : ?>
					<a href="<?php echo esc_url( $linked_url ); ?>" class="text-slate-400 hover:text-slate-200 transition-colors line-clamp-1"><?php echo esc_html( $linked_name ); ?></a>
				<?php else : ?>
					<span class="text-slate-400 line-clamp-1"><?php echo esc_html( $linked_name ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
			<span class="text-slate-600">›</span>
			<span class="text-slate-200 line-clamp-1"><?php the_title(); ?></span>
		</nav>

		<!-- Title -->
		<h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-tight mb-4 max-w-3xl">
			<?php the_title(); ?>
		</h1>

		<!-- Meta pills -->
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

	<?php if ( $linked_name && $linked_url ) : ?>
	<a href="<?php echo esc_url( $linked_url ); ?>"
	   class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-secondary-600 hover:bg-secondary-500 text-white border border-secondary-500 transition-colors"
	   style="background:#2176ae;border-color:#1a5f8a;color:#fff!important;" title="<?php esc_attr_e( 'Linked Peptide', 'peptide-dictionary' ); ?>">
		<i data-lucide="link-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
		<?php echo esc_html( $linked_name ); ?>
	</a>
	<?php endif; ?>

	<?php if ( $vial_sizes ) : ?>
	<?php foreach ( $vial_sizes as $vs_item ) :
		$vs_url = ( ! empty( $vs_item['post_id'] ) ) ? get_permalink( (int) $vs_item['post_id'] ) : false;
	?>
	<?php if ( $vs_url ) : ?>
	<a href="<?php echo esc_url( $vs_url ); ?>"
	   class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white border border-brand-500 transition-colors" style="color:#fff!important;">
		<i data-lucide="flask-conical" class="w-3.5 h-3.5" aria-hidden="true"></i>
		<?php echo esc_html( $vs_item['label'] ); ?>
	</a>
	<?php else : ?>
	<span class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-600 text-white border border-brand-500" style="color:#fff!important;">
		<i data-lucide="flask-conical" class="w-3.5 h-3.5" aria-hidden="true"></i>
		<?php echo esc_html( $vs_item['label'] ); ?>
	</span>
	<?php endif; ?>
	<?php endforeach; ?>
	<?php endif; ?>

			<?php foreach ( $badges as $badge ) : ?>
			<span class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-600 text-white border border-brand-500">
				<?php echo esc_html( $badge ); ?>
			</span>
			<?php endforeach; ?>

		</div>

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
		<div class="<?php echo ! empty( $toc_items ) ? 'lg:col-span-9' : 'lg:col-span-12'; ?>">

			<article class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-10 text-slate-700 leading-relaxed space-y-10">
				<?php if ( $sections_output ) : ?>
					<?php echo $sections_output; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php else : ?>
					<div class="py-6 text-center">
						<i data-lucide="file-text" class="w-10 h-10 text-slate-300 mx-auto mb-3" aria-hidden="true"></i>
						<p class="text-slate-400 text-sm">No content yet — add sections in the editor.</p>
					</div>
				<?php endif; ?>

				<?php peptide_render_evidence_footer(); ?>
			</article>

		</div>

	</div>
</div>
</div>

<script>
function peptideTocTracker() {
	return {
		activeId: '',
		_obs: null,
		init() {
			const secs = document.querySelectorAll( '[id].scroll-mt-24, .pd-article-section[id], .pd-section[id]' );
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

// Inline script: if ?vial=Xmg is in the URL, pre-fill the calculator's
// peptide_mg field after the calculator initialises on DOMContentLoaded.
?>
<script>
(function() {
	var params = new URLSearchParams( window.location.search );
	var vialParam = params.get( 'vial' );
	if ( ! vialParam ) return;
	// Strip everything except digits and decimal point to get the mg number.
	var mg = parseFloat( vialParam.replace( /[^0-9.]/g, '' ) );
	if ( ! mg || mg <= 0 ) return;
	function prefillCalc() {
		document.querySelectorAll( '[data-field="peptide_mg"]' ).forEach( function( inp ) {
			if ( inp.value !== String( mg ) ) {
				inp.value = mg;
				inp.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				inp.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function() {
			// Small delay ensures initPeptideCalculator() has already run first.
			setTimeout( prefillCalc, 150 );
		} );
	} else {
		setTimeout( prefillCalc, 150 );
	}
})();
</script>
<?php
get_footer();

