<?php
/**
 * Archive: Protocol Directory
 *
 * Unified archive for peptide_protocol, peptide_blend, and peptide_stack.
 * The filter toolbar is PHP-rendered; every filter/sort/page interaction fires
 * an AJAX request to pd_protocol_archive — only the current page's rows are
 * ever fetched from the database.
 *
 * URL: /peptide-protocols/
 *
 * @package Peptide_Dictionary
 */

get_header();

$archive_url  = get_post_type_archive_link( 'peptide_protocol' );
$all_types    = array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' );
$type_labels  = array(
	'peptide_protocol' => 'Single Protocol',
	'peptide_blend'    => 'Blend',
	'peptide_stack'    => 'Stack',
);

$total_indexed = array_sum( array_map(
	static function ( $pt ) { return (int) wp_count_posts( $pt )->publish; },
	$all_types
) );

$all_categories = get_terms( array(
	'taxonomy'   => 'peptide_category',
	'hide_empty' => true,
	'orderby'    => 'name',
	'order'      => 'ASC',
) );
if ( is_wp_error( $all_categories ) ) {
	$all_categories = array();
}
?>

<div x-data="peptideArchive()" x-init="init()">

<!-- ── Hero ──────────────────────────────────────────────────────────────── -->
<section class="bg-gradient-to-br from-slate-900 via-slate-800 to-brand-900 text-white py-14">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<nav class="flex items-center space-x-2 text-xs font-medium text-slate-400 mb-4" aria-label="Breadcrumb">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-white transition-colors">Home</a>
			<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-600 flex-shrink-0" aria-hidden="true"></i>
			<span class="text-slate-200 font-bold">Protocol Directory</span>
		</nav>

		<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
			<div class="max-w-3xl">
				<div class="flex items-center gap-2 text-brand-300 text-xs font-bold uppercase tracking-widest mb-3">
					<i data-lucide="book-marked" class="w-4 h-4" aria-hidden="true"></i>
					<span>Dosage Reference Database — Updated <?php echo esc_html( gmdate( 'Y' ) ); ?></span>
				</div>
				<h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-tight mb-2">
					Peptide Protocol Directory
				</h1>
				<p class="text-slate-400 text-sm sm:text-base leading-relaxed">
					Search and filter peer-reviewed administration schedules, half-life parameters, reconstitution ratios, and reference citations.
				</p>
			</div>

			<div class="flex items-center space-x-4 shrink-0 bg-slate-800/60 p-3.5 rounded-2xl border border-slate-700">
				<div class="text-center px-3 border-r border-slate-700">
					<div class="text-xl font-black font-mono text-brand-400"><?php echo esc_html( $total_indexed ); ?></div>
					<div class="text-[10px] font-bold text-slate-400 uppercase">Indexed</div>
				</div>
				<div class="text-center px-3 border-r border-slate-700">
					<div class="text-xl font-black font-mono text-white">100%</div>
					<div class="text-[10px] font-bold text-slate-400 uppercase">Cited</div>
				</div>
				<div class="text-center px-3">
					<div class="text-xl font-black font-mono text-brand-400">U-100</div>
					<div class="text-[10px] font-bold text-slate-400 uppercase">Standard</div>
				</div>
			</div>
		</div>

		<!-- ── Filter Toolbar ─────────────────────────────────────────────── -->
		<div class="mt-8 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-sm space-y-4">

			<!-- Top row: search + sort + view toggle -->
			<div class="flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">

				<!-- Search -->
				<div class="relative flex-1">
					<i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
					<input type="text"
					       x-model="search"
					       @input.debounce.400ms="resetAndFetch()"
					       placeholder="Search by protocol name or alias…"
					       class="w-full bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 font-medium focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 transition-all"
					       style="padding: 0.875rem 2.5rem 0.875rem 2.75rem !important;"
					       aria-label="Search protocols">
					<button x-show="search.length > 0"
					        @click="search = ''; resetAndFetch()"
					        class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
					        aria-label="Clear search">
						<i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
					</button>
				</div>

				<div class="flex items-center space-x-3 shrink-0">

					<!-- Sort -->
					<div class="flex items-center space-x-2">
						<label class="text-xs font-bold text-slate-500 uppercase tracking-wider hidden sm:inline" for="pd-archive-sort">Sort:</label>
						<select id="pd-archive-sort"
						        x-model="sort"
						        @change="resetAndFetch()"
						        class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-brand-500">
							<option value="name">Alphabetical (A–Z)</option>
							<option value="featured">Featured First</option>
							<option value="newest">Newest First</option>
							<option value="type">By Type</option>
						</select>
					</div>

					<!-- Grid / Table toggle -->
					<div class="flex bg-slate-100 p-1 gap-1 rounded-xl border border-slate-200" role="group" aria-label="View mode">
						<button type="button"
						        @click="setView('grid')"
						        :class="viewMode === 'grid' ? 'bg-white text-brand-600 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
						        class="p-2 rounded-lg transition-all" title="Grid view" aria-label="Grid view">
							<i data-lucide="layout-grid" class="w-4 h-4" aria-hidden="true"></i>
						</button>
						<button type="button"
						        @click="setView('table')"
						        :class="viewMode === 'table' ? 'bg-white text-brand-600 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
						        class="p-2 rounded-lg transition-all" title="Table view" aria-label="Table view">
							<i data-lucide="table" class="w-4 h-4" aria-hidden="true"></i>
						</button>
					</div>
				</div>
			</div>

		<!-- Filter rows: Category + Type in separate labeled rows -->
		<div class="pt-3 border-t border-slate-100 space-y-3">

			<!-- Row 1: Category filters -->
			<div class="space-y-1.5">
				<span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Filter by Category:</span>
				<div class="flex flex-wrap gap-1.5" role="group" aria-label="Category filters">
					<button @click="category = 'all'; resetAndFetch()"
					        :class="category === 'all' ? 'bg-brand-500 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
					        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
						All Categories
					</button>
					<?php foreach ( $all_categories as $cat ) : ?>
					<button @click="category = '<?php echo esc_js( $cat->slug ); ?>'; resetAndFetch()"
					        :class="category === '<?php echo esc_js( $cat->slug ); ?>' ? 'bg-brand-500 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
					        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
						<?php echo esc_html( $cat->name ); ?>
					</button>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Row 2: Type filters -->
			<div class="space-y-1.5">
				<div class="flex flex-wrap items-center justify-between gap-2">
					<span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Filter by Type:</span>
					<!-- Result count -->
					<div class="text-xs font-medium text-slate-500 shrink-0">
						<span x-show="!isLoading && found > 0">
							Showing
							<strong class="text-slate-900 font-mono" x-text="pageStart + '–' + pageEnd"></strong>
							of
							<strong class="text-slate-900 font-mono" x-text="found"></strong>
							entries
						</span>
						<span x-show="!isLoading && found === 0">No results</span>
						<span x-show="isLoading" class="animate-pulse">Loading…</span>
					</div>
				</div>
				<div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Type filters">
					<button @click="type = 'all'; resetAndFetch()"
					        :class="type === 'all' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
					        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
						All Types
					</button>
					<?php foreach ( $type_labels as $type_slug => $type_label ) : ?>
					<button @click="type = '<?php echo esc_js( $type_slug ); ?>'; resetAndFetch()"
					        :class="type === '<?php echo esc_js( $type_slug ); ?>' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
					        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
						<?php echo esc_html( $type_label ); ?>
					</button>
					<?php endforeach; ?>

					<!-- Clear all -->
					<button x-show="search || category !== 'all' || type !== 'all'"
					        @click="search = ''; category = 'all'; type = 'all'; resetAndFetch()"
					        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-red-50 text-red-600 hover:bg-red-100 border border-red-200 flex items-center gap-1">
						<i data-lucide="x" class="w-3 h-3" aria-hidden="true"></i>
						Clear
					</button>
				</div>
			</div>

		</div>
		</div>

	</div>
</section>

<!-- ── Main Content ───────────────────────────────────────────────────────── -->
<main class="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

	<!-- Loading skeleton -->
	<div x-show="isLoading" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
		<template x-for="n in perPage" :key="n">
			<div class="bg-white rounded-2xl border border-slate-200 p-6 animate-pulse">
				<div class="h-4 bg-slate-200 rounded w-1/3 mb-4"></div>
				<div class="h-5 bg-slate-200 rounded w-3/4 mb-2"></div>
				<div class="h-3 bg-slate-200 rounded w-1/2 mb-6"></div>
				<div class="grid grid-cols-2 gap-2">
					<div class="h-8 bg-slate-100 rounded"></div>
					<div class="h-8 bg-slate-100 rounded"></div>
					<div class="h-8 bg-slate-100 rounded"></div>
					<div class="h-8 bg-slate-100 rounded"></div>
				</div>
			</div>
		</template>
	</div>

	<!-- GRID VIEW -->
	<div x-show="!isLoading && viewMode === 'grid'"
	     class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6"
	     x-html="gridHtml">
	</div>

	<!-- TABLE VIEW -->
	<div x-show="!isLoading && viewMode === 'table'" x-cloak
	     class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
		<div class="overflow-x-auto">
			<table class="w-full text-left border-collapse text-xs">
				<thead>
					<tr class="bg-slate-900 text-slate-300 font-bold uppercase tracking-wider text-[11px]">
						<th class="p-4 border-b border-slate-800">Protocol</th>
						<th class="p-4 border-b border-slate-800">Category / Type</th>
						<th class="p-4 border-b border-slate-800">Vial</th>
						<th class="p-4 border-b border-slate-800">Ref. Dose</th>
						<th class="p-4 border-b border-slate-800">Frequency</th>
						<th class="p-4 border-b border-slate-800">Half-Life</th>
						<th class="p-4 border-b border-slate-800 text-right">Actions</th>
					</tr>
				</thead>
				<tbody class="divide-y divide-slate-100" x-html="tableHtml">
				</tbody>
			</table>
		</div>
	</div>

	<!-- Empty state -->
	<div x-show="!isLoading && found === 0" x-cloak
	     class="text-center py-16 bg-white rounded-3xl border border-slate-200">
		<i data-lucide="search-x" class="w-12 h-12 text-slate-300 mx-auto mb-3" aria-hidden="true"></i>
		<h3 class="text-lg font-bold text-slate-800">No protocol entries match your search</h3>
		<p class="text-xs text-slate-500 mt-1 mb-6">Try broadening your search or clearing the filters.</p>
		<button @click="search = ''; category = 'all'; type = 'all'; resetAndFetch()"
		        class="px-5 py-2.5 bg-brand-500 text-white font-bold text-xs rounded-xl shadow-md">
			Reset All Filters
		</button>
	</div>

	<!-- Pagination -->
	<nav x-show="!isLoading && totalPages > 1" x-cloak
	     class="mt-10 flex flex-wrap items-center justify-center gap-2"
	     aria-label="Pagination">

		<!-- Prev -->
		<button @click="goToPage(page - 1)"
		        :disabled="page === 1"
		        :class="page === 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200'"
		        class="flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 transition-all">
			<i data-lucide="chevron-left" class="w-3.5 h-3.5" aria-hidden="true"></i>
			Prev
		</button>

		<template x-for="p in pageNumbers" :key="p">
			<button @click="p !== '…' && goToPage(p)"
			        :class="{
			            'bg-brand-500 text-white shadow-sm pointer-events-none': p === page,
			            'bg-slate-100 text-slate-700 hover:bg-slate-200': p !== page && p !== '…',
			            'cursor-default text-slate-400 bg-transparent': p === '…'
			        }"
			        class="min-w-[2.25rem] h-9 flex items-center justify-center rounded-xl text-xs font-bold transition-all"
			        :aria-current="p === page ? 'page' : false"
			        x-text="p">
			</button>
		</template>

		<!-- Next -->
		<button @click="goToPage(page + 1)"
		        :disabled="page === totalPages"
		        :class="page === totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200'"
		        class="flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 transition-all">
			Next
			<i data-lucide="chevron-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
		</button>
	</nav>

</main>

</div><!-- /x-data -->

<script>
function peptideArchive() {
	const cfg = window.pdArchive || {};

	return {
		/* ── filter state ── */
		search:   '',
		category: 'all',
		type:     'all',
		sort:     'name',
		page:     1,

		/* ── UI state ── */
		viewMode: localStorage.getItem( 'pd-archive-view' ) || 'grid',
		isLoading: true,
		perPage:   cfg.perPage || 12,

		/* ── result state ── */
		gridHtml:   '',
		tableHtml:  '',
		found:      0,
		totalPages: 1,
		pageStart:  0,
		pageEnd:    0,

		/* ── computed: smart page number list with ellipsis ── */
		get pageNumbers() {
			const total = this.totalPages;
			const cur   = this.page;
			if ( total <= 7 ) {
				return Array.from( { length: total }, ( _, i ) => i + 1 );
			}
			const pages = [ 1 ];
			if ( cur > 3 )         pages.push( '…' );
			const start = Math.max( 2, cur - 1 );
			const end   = Math.min( total - 1, cur + 1 );
			for ( let i = start; i <= end; i++ ) pages.push( i );
			if ( cur < total - 2 ) pages.push( '…' );
			pages.push( total );
			return pages;
		},

		init() {
			const params = new URLSearchParams( window.location.search );
			const allowedTypes = [ 'peptide_protocol', 'peptide_blend', 'peptide_stack' ];
			const urlType = params.get( 'type' );
			const urlCat  = params.get( 'category' );
			const urlSort = params.get( 'sort' );
			const urlQ    = params.get( 's' ) || params.get( 'q' ) || params.get( 'search' );

			if ( urlType && allowedTypes.includes( urlType ) ) {
				this.type = urlType;
			}
			if ( urlCat ) {
				this.category = urlCat;
			}
			if ( urlSort && [ 'name', 'featured', 'newest', 'type' ].includes( urlSort ) ) {
				this.sort = urlSort;
			}
			if ( urlQ ) {
				this.search = urlQ;
			}

			this.fetch();
		},

		syncUrl() {
			const params = new URLSearchParams();
			if ( this.search ) {
				params.set( 'search', this.search );
			}
			if ( this.category && this.category !== 'all' ) {
				params.set( 'category', this.category );
			}
			if ( this.type && this.type !== 'all' ) {
				params.set( 'type', this.type );
			}
			if ( this.sort && this.sort !== 'name' ) {
				params.set( 'sort', this.sort );
			}
			const qs = params.toString();
			const next = window.location.pathname + ( qs ? '?' + qs : '' );
			window.history.replaceState( {}, '', next );
		},

		setView( mode ) {
			this.viewMode = mode;
			localStorage.setItem( 'pd-archive-view', mode );
			// Re-render Lucide icons that may have been injected via x-html.
			this.$nextTick( () => { if ( window.lucide ) lucide.createIcons(); } );
		},

		resetAndFetch() {
			this.page = 1;
			this.syncUrl();
			this.fetch();
		},

		goToPage( p ) {
			if ( p < 1 || p > this.totalPages || p === '…' ) return;
			this.page = p;
			this.fetch();
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		},

		async fetch() {
			this.isLoading = true;

			const body = new FormData();
			body.append( 'action',   'pd_protocol_archive' );
			body.append( 'nonce',    cfg.nonce || '' );
			body.append( 'search',   this.search );
			body.append( 'category', this.category );
			body.append( 'type',     this.type );
			body.append( 'sort',     this.sort );
			body.append( 'page',     this.page );

			try {
				const res  = await fetch( cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
					method: 'POST',
					body,
				} );
				const json = await res.json();

				if ( json.success ) {
					const d          = json.data;
					this.gridHtml    = d.grid_html;
					this.tableHtml   = d.table_html;
					this.found       = d.found;
					this.totalPages  = d.total_pages;
					this.pageStart   = d.page_start;
					this.pageEnd     = d.page_end;
				}
			} catch ( e ) {
				console.error( 'Protocol archive fetch failed:', e );
			}

			this.isLoading = false;
			// Re-initialise Lucide icons injected via x-html.
			this.$nextTick( () => { if ( window.lucide ) lucide.createIcons(); } );
		},
	};
}
</script>

<?php get_footer(); ?>
