<?php
/**
 * Primary Navigation Walker
 *
 * Renders the desktop header nav. Supports two special mega-menu triggers
 * that admins set by adding a CSS class to a menu item in Appearance → Menus
 * (enable "CSS Classes" via Screen Options on the menus editor page):
 *
 *   mega-peptides  → renders the Protocols / Blends & Stacks panel
 *   mega-blog      → renders the Blog categories + recent-posts panel
 *   cta-button     → renders the item as the solid Request Protocol button
 *
 * All other top-level items are rendered as plain nav pills.
 *
 * Children added to a mega-peptides or mega-blog item in the menu editor are
 * IGNORED — those columns are always populated from live WP_Query results.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Primary_Nav_Walker extends Walker_Nav_Menu {

	/* ── Walker overrides ─────────────────────────────────────────────── */

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		// Suppress default <ul> wrapper — we render sub-items ourselves.
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		// Only render top-level items (depth 0). Children are pulled dynamically.
		if ( $depth > 0 ) {
			return;
		}

		$item    = $data_object;
		$classes = empty( $item->classes ) ? array() : array_map( 'trim', (array) $item->classes );

		$is_current       = in_array( 'current-menu-item', $classes, true )
		                 || in_array( 'current_page_item', $classes, true )
		                 || in_array( 'current-menu-parent', $classes, true );
		$is_mega_peptides = in_array( 'mega-peptides', $classes, true );
		$is_mega_blog     = in_array( 'mega-blog', $classes, true );
		$is_cta           = in_array( 'cta-button', $classes, true );

		if ( $is_mega_peptides ) {
			$output .= self::render_mega_peptides( $item );
		} elseif ( $is_mega_blog ) {
			$output .= self::render_mega_blog( $item );
		} elseif ( $is_cta ) {
			$output .= self::render_cta_button( $item );
		} else {
			$output .= self::render_plain_link( $item, $is_current );
		}
	}

	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {}

	/* ── Render helpers ───────────────────────────────────────────────── */

	public static function render_plain_link( $item, bool $is_current ): string {
		$active = $is_current ? 'text-brand-600 bg-brand-50' : 'text-slate-700';
		$label  = $item->label ?? $item->title ?? '';
		return sprintf(
			'<a href="%s" class="px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all text-sm font-semibold %s"%s>%s</a>',
			esc_url( $item->url ),
			esc_attr( $active ),
			$is_current ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}

	public static function render_cta_button( $item ): string {
		$label = $item->label ?? $item->title ?? '';
		return sprintf(
			'<a href="%s" class="pd-solid-brand-btn flex items-center gap-2 px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-sm font-bold shadow-sm transition-all" style="color:#fff!important;">%s</a>',
			esc_url( $item->url ),
			esc_html( $label )
		);
	}

	public static function render_mega_peptides( $item ): string {
		$archive_url = get_post_type_archive_link( 'peptide_protocol' ) ?: home_url( '/protocols/' );
		$blend_url   = get_post_type_archive_link( 'peptide_blend' )    ?: home_url( '/blends/' );

		$col1_label = isset( $item->col1_label ) ? $item->col1_label : __( 'Single Peptides', 'peptide-dictionary' );
		$col1_count = isset( $item->col1_count ) ? (int) $item->col1_count : 6;
		$col2_label = isset( $item->col2_label ) ? $item->col2_label : __( 'Blends &amp; Stacks', 'peptide-dictionary' );
		$col2_count = isset( $item->col2_count ) ? (int) $item->col2_count : 6;
		$cta_title  = isset( $item->cta_title  ) ? $item->cta_title  : __( 'Need Specific Math?', 'peptide-dictionary' );
		$cta_desc   = isset( $item->cta_desc   ) ? $item->cta_desc   : __( 'Calculate custom concentration ratios and volumetric draw in seconds.', 'peptide-dictionary' );
		$cta_btn    = isset( $item->cta_btn    ) ? $item->cta_btn    : __( 'Open Calculator →', 'peptide-dictionary' );
		$cta_url    = isset( $item->cta_url    ) ? $item->cta_url    : PD_Theme_Pages::calculator_permalink();

		$singles = get_posts( array(
			'post_type'        => 'peptide_protocol',
			'posts_per_page'   => $col1_count,
			'post_status'      => 'publish',
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		) );

		$blends = get_posts( array(
			'post_type'        => array( 'peptide_blend', 'peptide_stack' ),
			'posts_per_page'   => $col2_count,
			'post_status'      => 'publish',
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		) );

		ob_start();
		?>
		<div class="relative" @mouseenter="activeMegaMenu = 'peptides'">
			<button class="flex items-center space-x-1.5 px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all border-0 bg-transparent cursor-pointer font-semibold text-sm text-slate-700"
			        :class="activeMegaMenu === 'peptides' ? 'text-brand-600 bg-brand-50' : ''">
				<a href="<?php echo esc_url( $item->url ?: $archive_url ); ?>" class="text-inherit no-underline"><?php echo esc_html( $item->label ?? $item->title ?? '' ); ?></a>
				<i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform shrink-0"
				   :class="activeMegaMenu === 'peptides' ? 'rotate-180 text-brand-500' : ''"></i>
			</button>

			<div x-show="activeMegaMenu === 'peptides'"
			     x-transition:enter="transition ease-out duration-150"
			     x-transition:enter-start="opacity-0 translate-y-2"
			     x-transition:enter-end="opacity-100 translate-y-0"
			     class="pd-mega-dropdown absolute top-full -left-12 w-[680px] bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 z-50 mt-1"
			     style="display:none;">
				<div class="grid grid-cols-3 gap-6">

					<!-- Col 1: Single Protocols -->
					<div>
						<div class="text-xs font-extrabold uppercase tracking-wider text-brand-600 mb-3 flex items-center gap-1.5 border-l-[3px] border-brand-500 pl-2">
							<i data-lucide="flask-conical" class="w-4 h-4"></i>
							<?php echo esc_html( $col1_label ); ?>
						</div>
						<div class="space-y-1">
							<?php foreach ( (array) $singles as $sp ) :
								printf(
									'<a href="%s" @click="activeMegaMenu = null" class="block p-2 rounded-lg hover:bg-brand-50 text-xs font-medium text-slate-700 hover:text-brand-700 transition-colors leading-snug">%s</a>',
									esc_url( get_permalink( $sp->ID ) ),
									esc_html( $sp->post_title )
								);
							endforeach; ?>
							<a href="<?php echo esc_url( $archive_url ); ?>" @click="activeMegaMenu = null"
							   class="pd-mega-brand-link block p-2 rounded-lg hover:bg-brand-50 text-xs mt-1">
								<?php esc_html_e( 'Browse all protocols →', 'peptide-dictionary' ); ?>
							</a>
						</div>
					</div>

					<!-- Col 2: Blends & Stacks -->
					<div>
						<div class="text-xs font-extrabold uppercase tracking-wider text-brand-600 mb-3 flex items-center gap-1.5 border-l-[3px] border-brand-500 pl-2">
							<i data-lucide="layers" class="w-4 h-4"></i>
							<?php echo esc_html( $col2_label ); ?>
						</div>
						<div class="space-y-1">
							<?php if ( $blends ) :
								foreach ( (array) $blends as $bl ) :
									printf(
										'<a href="%s" @click="activeMegaMenu = null" class="block p-2 rounded-lg hover:bg-brand-50 text-xs font-medium text-slate-700 hover:text-brand-700 transition-colors leading-snug">%s</a>',
										esc_url( get_permalink( $bl->ID ) ),
										esc_html( $bl->post_title )
									);
								endforeach;
							else : ?>
								<p class="px-2 py-1 text-xs text-slate-400 italic">
									<?php esc_html_e( 'No blends or stacks yet.', 'peptide-dictionary' ); ?>
								</p>
							<?php endif; ?>
							<a href="<?php echo esc_url( $blend_url ); ?>" @click="activeMegaMenu = null"
							   class="pd-mega-brand-link block p-2 rounded-lg hover:bg-brand-50 text-xs mt-1">
								<?php esc_html_e( 'Browse blends →', 'peptide-dictionary' ); ?>
							</a>
						</div>
					</div>

					<!-- Col 3: Calculator CTA -->
					<div class="bg-gradient-to-br from-brand-50 to-brand-100/60 p-4 rounded-xl border border-brand-200/80 flex flex-col gap-3 self-start">
						<div>
							<div class="text-xs font-bold text-brand-900 mb-1">
								<?php echo esc_html( $cta_title ); ?>
							</div>
							<?php if ( $cta_desc ) : ?>
							<p class="text-[11px] text-slate-600 leading-relaxed">
								<?php echo esc_html( $cta_desc ); ?>
							</p>
							<?php endif; ?>
						</div>
						<a href="<?php echo esc_url( $cta_url ); ?>"
						   class="pd-mega-cta w-full py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-lg text-center shadow-sm transition-all block">
							<?php echo esc_html( $cta_btn ); ?>
						</a>
					</div>

				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_mega_blog( $item ): string {
		return pd_render_blog_mega_menu( $item );
	}

	/**
	 * Renders the nav from the custom Navigation Builder config.
	 * Falls back to the hardcoded default if no config has been saved.
	 * This replaces wp_nav_menu() — called directly in header.php.
	 */
	public static function render_from_config(): void {
		if ( class_exists( 'PD_Mega_Menu_Admin' ) ) {
			$items = PD_Mega_Menu_Admin::get_config();
		} else {
			$items = array();
		}

		$is_current_page_url = function( $url ) {
			return trailingslashit( home_url( $_SERVER['REQUEST_URI'] ?? '' ) ) === trailingslashit( $url );
		};

		foreach ( $items as $item ) {
			if ( empty( $item['enabled'] ) ) {
				continue;
			}
			$obj        = (object) $item;
			$is_current = $is_current_page_url( $item['url'] ?? '' );

			switch ( $item['type'] ?? 'link' ) {
				case 'mega-peptides':
					echo self::render_mega_peptides( $obj );
					break;
				case 'mega-blog':
					echo pd_render_blog_mega_menu( $obj );
					break;
				case 'cta-button':
					echo self::render_cta_button( $obj );
					break;
				default:
					echo self::render_plain_link( $obj, $is_current );
			}
		}
	}
}

/**
 * Render the Blog mega-menu panel (used by both the Walker and the hardcoded fallback).
 *
 * @param object|null $item  WP nav menu item (or null for fallback).
 */
function pd_render_blog_mega_menu( $item = null ): string {
	$blog_url    = get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' );
	$label       = $item ? esc_html( $item->label ?? $item->title ?? 'Blog' ) : __( 'Blog', 'peptide-dictionary' );
	$href        = ( $item && ! empty( $item->url ) && $item->url !== '#' ) ? $item->url : $blog_url;
	$cat_count   = isset( $item->cat_count )   ? (int) $item->cat_count   : 6;
	$posts_count = isset( $item->posts_count ) ? (int) $item->posts_count : 3;

	$categories = get_categories( array(
		'number'     => $cat_count,
		'orderby'    => 'count',
		'order'      => 'DESC',
		'hide_empty' => true,
	) );

	$recent_posts = get_posts( array(
		'posts_per_page' => $posts_count,
		'post_status'    => 'publish',
		'orderby'        => 'date',
		'order'          => 'DESC',
		'suppress_filters' => false,
	) );

	ob_start();
	?>
	<div class="relative" @mouseenter="activeMegaMenu = 'blog'">
		<button class="flex items-center space-x-1.5 px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all border-0 bg-transparent cursor-pointer font-semibold text-sm text-slate-700"
		        :class="activeMegaMenu === 'blog' ? 'text-brand-600 bg-brand-50' : ''">
			<a href="<?php echo esc_url( $href ); ?>" class="text-inherit no-underline"><?php echo $label; ?></a>
			<i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform shrink-0"
			   :class="activeMegaMenu === 'blog' ? 'rotate-180 text-brand-500' : ''"></i>
		</button>

		<div x-show="activeMegaMenu === 'blog'"
		     x-transition:enter="transition ease-out duration-150"
		     x-transition:enter-start="opacity-0 translate-y-2"
		     x-transition:enter-end="opacity-100 translate-y-0"
		     class="pd-mega-dropdown absolute top-full -left-32 w-[760px] bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 z-50 mt-1"
		     style="display:none;">
			<div class="grid grid-cols-3 gap-8">

				<!-- Col 1: Categories -->
				<div>
					<div class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3 border-l-[3px] border-brand-500 pl-2">
						<?php esc_html_e( 'Topics', 'peptide-dictionary' ); ?>
					</div>
				<div class="space-y-1">
					<?php foreach ( (array) $categories as $cat ) :
						printf(
							'<a href="%s" @click="activeMegaMenu = null" class="flex items-center justify-between p-2 rounded-lg hover:bg-brand-50 text-xs font-medium text-slate-700 hover:text-brand-700 transition-colors"><span>%s</span><span class="text-[10px] font-bold bg-slate-100 text-slate-400 rounded-full px-1.5 py-0.5 ml-2">%d</span></a>',
							esc_url( get_category_link( $cat->term_id ) ),
							esc_html( $cat->name ),
							(int) $cat->count
						);
					endforeach; ?>
						<a href="<?php echo esc_url( $blog_url ); ?>" @click="activeMegaMenu = null"
						   class="pd-mega-brand-link block p-2 rounded-lg hover:bg-brand-50 text-xs mt-1 flex items-center gap-1">
							<?php esc_html_e( 'View All Articles →', 'peptide-dictionary' ); ?>
						</a>
					</div>
				</div>

				<!-- Col 2-3: Recent posts -->
				<div class="col-span-2">
					<div class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3 border-l-[3px] border-brand-500 pl-2">
						<?php esc_html_e( 'Latest Articles', 'peptide-dictionary' ); ?>
					</div>
					<div class="space-y-3">
						<?php foreach ( (array) $recent_posts as $rp ) :
							$thumb = get_the_post_thumbnail_url( $rp->ID, 'thumbnail' );
						?>
						<a href="<?php echo esc_url( get_permalink( $rp->ID ) ); ?>" @click="activeMegaMenu = null"
						   class="flex items-start gap-3 p-2 rounded-lg hover:bg-slate-50 group transition-colors">
							<?php if ( $thumb ) : ?>
							<img src="<?php echo esc_url( $thumb ); ?>" alt="" class="w-12 h-12 rounded-lg object-cover shrink-0" loading="lazy">
							<?php else : ?>
							<div class="w-12 h-12 rounded-lg bg-brand-100 flex items-center justify-center shrink-0">
								<i data-lucide="file-text" class="w-5 h-5 text-brand-400"></i>
							</div>
							<?php endif; ?>
							<div class="min-w-0">
								<div class="text-xs font-semibold text-slate-800 group-hover:text-brand-700 leading-snug line-clamp-2 transition-colors">
									<?php echo esc_html( $rp->post_title ); ?>
								</div>
								<div class="text-[10px] text-slate-400 mt-0.5">
									<?php echo esc_html( get_the_date( 'M j, Y', $rp ) ); ?>
								</div>
							</div>
						</a>
						<?php endforeach; ?>
					</div>
				</div>

			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Footer Navigation Walker
 *
 * Outputs each menu item as a plain <a> block styled for the dark footer,
 * without any <ul>/<li> wrappers.
 */
class PD_Footer_Nav_Walker extends Walker_Nav_Menu {

	public function start_lvl( &$output, $depth = 0, $args = null ): void {}
	public function end_lvl( &$output, $depth = 0, $args = null ): void {}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$url     = $item->url ?: '#';
		$label   = $item->title;
		$target  = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel     = ! empty( $item->xfn )    ? ' rel="' . esc_attr( $item->xfn ) . '"'       : '';
		$current = in_array( 'current-menu-item', (array) $item->classes, true ) ? ' text-white' : '';

		$output .= sprintf(
			'<a href="%s"%s%s class="block text-slate-400 text-sm footer-link%s">%s</a>',
			esc_url( $url ),
			$target,
			$rel,
			$current,
			esc_html( $label )
		);
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ): void {}
}

/**
 * Helper: render a footer nav column.
 * Falls back to $fallback_html if no menu is assigned to $location.
 */
function pd_footer_nav( string $location, string $fallback_html ): void {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array(
			'theme_location' => $location,
			'walker'         => new PD_Footer_Nav_Walker(),
			'container'      => false,
			'items_wrap'     => '%3$s',
			'depth'          => 1,
			'fallback_cb'    => false,
		) );
	} else {
		echo $fallback_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
