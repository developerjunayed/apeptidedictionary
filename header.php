<?php
/**
 * Site Header
 *
 * @package Peptide_Dictionary
 */

// Must be declared before the HTML output below calls it.
if ( ! function_exists( 'pd_get_post_excerpt' ) ) {
	function pd_get_post_excerpt( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		return $post->post_excerpt
			?: wp_trim_words( strip_shortcodes( $post->post_content ), 20, '…' );
	}
}
?>
<!doctype html>
<html <?php language_attributes(); ?> class="scroll-smooth">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

<!-- Tailwind CSS v3 (browser CDN) -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                mono: ['JetBrains Mono', 'monospace'],
            },
            colors: {
                brand: {
                    50:  '#F0F7F4',
                    100: '#DDF0E6',
                    200: '#BDDFC2',
                    300: '#8FC7AA',
                    400: '#5BA98A',
                    500: '#307055',
                    600: '#265A44',
                    700: '#1D4534',
                    800: '#143024',
                    900: '#0B1B14',
                },
                secondary: {
                    50:  '#EBF5FB',
                    100: '#D6EAF8',
                    200: '#AED6F1',
                    300: '#85C1E9',
                    400: '#5DADE2',
                    500: '#3498db',
                    600: '#2980b9',
                    700: '#1F6AA5',
                    800: '#1A5276',
                    900: '#154360',
                }
            },
            boxShadow: {
                'glow': '0 0 25px -5px rgba(48,112,85,0.25)',
                'card': '0 4px 20px -2px rgba(0,0,0,0.05)',
            }
        }
    }
}
</script>

<!-- Alpine.js -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest"></script>

<style>
[x-cloak] { display: none !important; }

.glass-header {
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

.hero-gradient {
    background: linear-gradient(135deg, #1a3c32 0%, #307055 45%, #3d8a6a 100%);
}

.footer-links a {
    display: block;
    padding: 2px 0;
    transition: color 0.15s;
}
.footer-links a:visited {
    color: inherit;
}
.footer-links a::before {
    content: "▸";
    color: #307055;
    margin-right: 5px;
    transition: transform 0.2s;
    display: inline-block;
}
.footer-links a:hover { color: #fff; }
.footer-links a:hover::before { transform: translateX(3px); }
.footer-label {
    position: relative;
    padding-bottom: 10px;
}
.footer-label::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 40px;
    height: 3px;
    background: #307055;
    border-radius: 2px;
}

body {
    font-family: 'Inter', sans-serif;
    -webkit-font-smoothing: antialiased;
}

/* Rich editor images:
 *  - Mobile / tablet (<1024): always full-width, stacked (no text beside image)
 *  - Desktop: honor Align left / center / right from the editor
 */
.pd-rich-media {
    display: block !important;
    float: none !important;
    clear: both !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 1rem 0 1.25rem !important;
    box-sizing: border-box !important;
}
.pd-rich-media img,
.pd-rich-media-img {
    display: block !important;
    float: none !important;
    width: 100% !important;
    max-width: 100% !important;
    height: auto !important;
    margin: 0 !important;
}
.pd-article-text .alignleft,
.pd-article-text .alignright,
.pd-article-text .aligncenter,
.pd-article-text .wp-caption {
    float: none !important;
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 1rem 0 !important;
}

@media screen and (min-width: 1024px) {
    .pd-rich-media--right {
        float: right !important;
        clear: right !important;
        width: 38% !important;
        max-width: 280px !important;
        margin: 0.15rem 0 1.25rem 1.25rem !important;
    }
    .pd-rich-media--left {
        float: left !important;
        clear: left !important;
        width: 38% !important;
        max-width: 280px !important;
        margin: 0.15rem 1.25rem 1.25rem 0 !important;
    }
    .pd-rich-media--center {
        float: none !important;
        width: auto !important;
        max-width: 420px !important;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    .pd-rich-media--none {
        float: none !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    .pd-article-text::after {
        content: "";
        display: table;
        clear: both;
    }
}

/* Push sticky header below WP admin bar when logged in */
body.admin-bar #masthead {
    top: 32px;
}
@media screen and (max-width: 782px) {
    body.admin-bar #masthead {
        top: 46px;
    }
}

/* Strip browser/theme default button chrome inside the nav */
#masthead button {
    border: none !important;
    background: transparent;
    outline: none;
    font-family: inherit;
    font-weight: inherit;
    color: inherit;
    cursor: pointer;
}
</style>

<?php wp_head(); ?>
</head>

<body <?php body_class( 'bg-slate-50 text-slate-800 antialiased font-sans' ); ?>>
<?php wp_body_open(); ?>
<div id="page" class="site" x-data="{
    mobileMenuOpen: false,
    activeMegaMenu: null
}">

    <!-- ── Top Announcement Bar ─────────────────────────────────────────── -->
    <div class="bg-slate-900 text-slate-200 text-xs py-2 px-4 border-b border-slate-800">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:justify-between items-start sm:items-center gap-2 text-left">
            <div class="flex items-start sm:items-center gap-2 text-left w-full sm:w-auto">
                <span class="bg-brand-500 text-white font-extrabold px-2 py-0.5 rounded text-[10px] tracking-wider uppercase shrink-0">
                    PubMed Verified
                </span>
                <span class="text-slate-300 font-medium text-left">
                    <?php esc_html_e( 'All reconstitution &amp; dosage charts sourced directly from published medical literature.', 'peptide-dictionary' ); ?>
                </span>
            </div>
            <a href="#disclaimer" class="text-brand-300 hover:text-white underline font-semibold transition-colors inline-flex items-center gap-1 text-left">
                <?php esc_html_e( 'Academic Policy &amp; Disclaimer', 'peptide-dictionary' ); ?>
                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
        </div>
    </div>

    <!-- ── Sticky Header ────────────────────────────────────────────────── -->
    <header id="masthead" class="sticky top-0 z-50 glass-header border-b border-slate-200/80 shadow-sm" @mouseleave="activeMegaMenu = null">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">

                <!-- Logo -->
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-2 group shrink-0">
                    <?php if ( has_custom_logo() ) : ?>
                        <?php the_custom_logo(); ?>
                    <?php else : ?>
                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                            </svg>
                        </div>
                        <span class="text-xl font-bold tracking-tight">
                            <span class="text-brand-500">aPeptide</span><span class="text-gray-800">Dictionary</span>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Desktop Navigation -->
                <nav class="hidden xl:flex items-center space-x-1 font-semibold text-slate-700 text-sm" aria-label="<?php esc_attr_e( 'Primary', 'peptide-dictionary' ); ?>">
                    <?php
                    wp_nav_menu( array(
                        'theme_location' => 'primary-nav',
                        'walker'         => new PD_Primary_Nav_Walker(),
                        'container'      => false,
                        'items_wrap'     => '%3$s',
                        'depth'          => 2,
                        'fallback_cb'    => array( 'PD_Primary_Nav_Walker', 'fallback_nav' ),
                    ) );
                    ?>
                </nav>

                <!-- Desktop Navigation LEGACY (kept for reference — unreachable) -->
                <?php if ( false ) : // phpcs:ignore ?>
                <nav class="hidden">

                    <!-- ── Peptide Library mega-menu ───────────────────── -->
                    <div class="relative" @mouseenter="activeMegaMenu = 'peptides'">
                        <button class="flex items-center space-x-1.5 px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all border-0 bg-transparent cursor-pointer"
                                :class="activeMegaMenu === 'peptides' ? 'text-brand-600 bg-brand-50' : ''">
                            <span><?php esc_html_e( 'Peptide Library', 'peptide-dictionary' ); ?></span>
                            <i data-lucide="chevron-down"
                               class="w-4 h-4 text-slate-400 transition-transform duration-200"
                               :class="activeMegaMenu === 'peptides' ? 'rotate-180 text-brand-500' : ''"></i>
                        </button>

                        <div x-show="activeMegaMenu === 'peptides'"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="pd-mega-dropdown absolute top-full -left-12 w-[680px] bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 z-50 mt-1"
                             style="display:none;">
                            <div class="grid grid-cols-3 gap-6">

                               <!-- Col 1: Single Peptide Protocols -->
                               <div>
                                   <div class="text-xs font-extrabold uppercase tracking-wider text-brand-600 mb-3 flex items-center gap-1.5 border-l-[3px] border-brand-500 pl-2">
                                       <i data-lucide="flask-conical" class="w-4 h-4"></i>
                                       <?php esc_html_e( 'Single Peptides', 'peptide-dictionary' ); ?>
                                   </div>
                                    <div class="space-y-1">
                                        <?php
                                        $pd_singles = get_posts( array(
                                            'post_type'      => 'peptide_protocol',
                                            'posts_per_page' => 6,
                                            'post_status'    => 'publish',
                                            'orderby'        => 'title',
                                            'order'          => 'ASC',
                                            'suppress_filters' => false,
                                        ) );
                                        foreach ( (array) $pd_singles as $sp ) {
                                            printf(
                                                '<a href="%s" @click="activeMegaMenu = null" class="block p-2 rounded-lg hover:bg-brand-50 text-xs font-medium text-slate-700 hover:text-brand-700 transition-colors leading-snug">%s</a>',
                                                esc_url( get_permalink( $sp->ID ) ),
                                                esc_html( $sp->post_title )
                                            );
                                        }
                                        ?>
                                        <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>"
                                           @click="activeMegaMenu = null"
                                           class="pd-mega-brand-link block p-2 rounded-lg hover:bg-brand-50 text-xs mt-1">
                                            <?php esc_html_e( 'Browse all protocols →', 'peptide-dictionary' ); ?>
                                        </a>
                                    </div>
                                </div>

                               <!-- Col 2: Blends & Stacks -->
                               <div>
                                   <div class="text-xs font-extrabold uppercase tracking-wider text-brand-600 mb-3 flex items-center gap-1.5 border-l-[3px] border-brand-500 pl-2">
                                       <i data-lucide="layers" class="w-4 h-4"></i>
                                       <?php esc_html_e( 'Blends &amp; Stacks', 'peptide-dictionary' ); ?>
                                    </div>
                                    <div class="space-y-1">
                                        <?php
                                        $pd_blends = get_posts( array(
                                            'post_type'      => array( 'peptide_blend', 'peptide_stack' ),
                                            'posts_per_page' => 6,
                                            'post_status'    => 'publish',
                                            'orderby'        => 'title',
                                            'order'          => 'ASC',
                                            'suppress_filters' => false,
                                        ) );
                                        foreach ( (array) $pd_blends as $bl ) {
                                            printf(
                                                '<a href="%s" @click="activeMegaMenu = null" class="block p-2 rounded-lg hover:bg-brand-50 text-xs font-medium text-slate-700 hover:text-brand-700 transition-colors leading-snug">%s</a>',
                                                esc_url( get_permalink( $bl->ID ) ),
                                                esc_html( $bl->post_title )
                                            );
                                        }
                                        if ( empty( $pd_blends ) ) :
                                        ?>
                                        <p class="px-2 py-1 text-xs text-slate-400 italic">
                                            <?php esc_html_e( 'No blends or stacks yet.', 'peptide-dictionary' ); ?>
                                        </p>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_blend' ) ); ?>"
                                           @click="activeMegaMenu = null"
                                           class="pd-mega-brand-link block p-2 rounded-lg hover:bg-brand-50 text-xs mt-1">
                                            <?php esc_html_e( 'Browse blends →', 'peptide-dictionary' ); ?>
                                        </a>
                                    </div>
                                </div>

                               <!-- Col 3: CTA card -->
                               <div class="bg-gradient-to-br from-brand-50 to-brand-100/60 p-4 rounded-xl border border-brand-200/80 flex flex-col gap-3 self-start">
                                    <div>
                                        <div class="text-xs font-bold text-brand-900 mb-1">
                                            <?php esc_html_e( 'Need Specific Math?', 'peptide-dictionary' ); ?>
                                        </div>
                                        <p class="text-[11px] text-slate-600 leading-relaxed mb-3">
                                            <?php esc_html_e( 'Calculate custom concentration ratios and volumetric draw in seconds.', 'peptide-dictionary' ); ?>
                                        </p>
                                    </div>
                                    <a href="<?php echo esc_url( PD_Theme_Pages::calculator_permalink() ); ?>"
                                       class="pd-mega-cta w-full py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-lg text-center shadow-sm transition-all block">
                                        <?php esc_html_e( 'Open Calculator →', 'peptide-dictionary' ); ?>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- ── Blog mega-menu ─────────────────────────────── -->
                    <div class="relative" @mouseenter="activeMegaMenu = 'blog'">
                        <button class="flex items-center space-x-1.5 px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all border-0 bg-transparent cursor-pointer"
                                :class="activeMegaMenu === 'blog' ? 'text-brand-600 bg-brand-50' : ''">
                            <span><?php esc_html_e( 'Blog', 'peptide-dictionary' ); ?></span>
                            <i data-lucide="chevron-down"
                               class="w-4 h-4 text-slate-400 transition-transform duration-200"
                               :class="activeMegaMenu === 'blog' ? 'rotate-180 text-brand-500' : ''"></i>
                        </button>

                        <div x-show="activeMegaMenu === 'blog'"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="pd-mega-dropdown absolute top-full -left-32 w-[760px] bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 z-50 mt-1"
                             style="display:none;">
                            <div class="grid grid-cols-12 gap-6">

                                <!-- Left: Research Categories (live from WP) -->
                                <div class="col-span-4 border-r border-slate-100 pr-4 space-y-3">
                                    <div class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                        <?php esc_html_e( 'Research Categories', 'peptide-dictionary' ); ?>
                                    </div>
                                    <?php
                                    // Cycle of icon/color pairs for each category.
                                    $pd_cat_styles = array(
                                        array( 'icon' => 'file-text',   'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700' ),
                                        array( 'icon' => 'flask-round', 'bg' => 'bg-blue-100',    'text' => 'text-blue-700' ),
                                        array( 'icon' => 'activity',    'bg' => 'bg-amber-100',   'text' => 'text-amber-700' ),
                                    );
                                    $pd_cats = get_categories( array(
                                        'hide_empty' => false,
                                        'exclude'    => array( get_option( 'default_category' ) ), // skip Uncategorized
                                        'number'     => 3,
                                        'orderby'    => 'count',
                                        'order'      => 'DESC',
                                    ) );
                                    foreach ( $pd_cats as $idx => $cat ) :
                                        $style = $pd_cat_styles[ $idx % 3 ];
                                    ?>
                                    <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>"
                                       @click="activeMegaMenu = null"
                                       class="flex items-center p-2 rounded-xl hover:bg-brand-50 group transition-all">
                                        <div class="w-8 h-8 rounded-lg <?php echo esc_attr( $style['bg'] . ' ' . $style['text'] ); ?> flex items-center justify-center mr-3 group-hover:bg-brand-500 group-hover:text-white transition-colors shrink-0">
                                            <i data-lucide="<?php echo esc_attr( $style['icon'] ); ?>" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <div class="text-xs font-bold text-slate-800 group-hover:text-brand-600">
                                                <?php echo esc_html( $cat->name ); ?>
                                            </div>
                                            <div class="text-[10px] text-slate-500">
                                                <?php echo esc_html( $cat->count . ' ' . _n( 'article', 'articles', $cat->count, 'peptide-dictionary' ) ); ?>
                                            </div>
                                        </div>
                                    </a>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Right: Featured Article + View All -->
                                <div class="col-span-8 space-y-3">
                                    <div class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                        <?php esc_html_e( 'Featured Study Breakdown', 'peptide-dictionary' ); ?>
                                    </div>
                                    <?php
                                    $pd_featured = get_posts( array(
                                        'post_type'      => 'post',
                                        'posts_per_page' => 1,
                                        'post_status'    => 'publish',
                                        'orderby'        => 'date',
                                        'order'          => 'DESC',
                                    ) );
                                    if ( $pd_featured ) {
                                        $fp = $pd_featured[0];
                                        printf(
                                            '<a href="%s" @click="activeMegaMenu = null"
                                               class="block p-4 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-brand-300 hover:shadow-md transition-all group">
                                                <div class="flex items-center space-x-2 text-[10px] font-bold text-brand-600 mb-1.5">
                                                    <span class="bg-brand-100 px-2 py-0.5 rounded">NEW PUBLICATION</span>
                                                </div>
                                                <h4 class="text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors">%s</h4>
                                                <p class="text-xs text-slate-600 line-clamp-2 mt-1">%s</p>
                                            </a>',
                                            esc_url( get_permalink( $fp->ID ) ),
                                            esc_html( $fp->post_title ),
                                            esc_html( wp_trim_words( pd_get_post_excerpt( $fp->ID ), 20, '…' ) )
                                        );
                                    }
                                    ?>
                                    <div class="flex justify-between items-center pt-2">
                                        <span class="text-xs text-slate-500 font-medium">
                                            <?php esc_html_e( 'Peer-reviewed articles indexed.', 'peptide-dictionary' ); ?>
                                        </span>
                                        <?php
                                        $pfp_id       = (int) get_option( 'page_for_posts' );
                                        $all_posts_url = $pfp_id > 0 ? get_permalink( $pfp_id ) : home_url( '/blog/' );
                                        ?>
                                        <a href="<?php echo esc_url( $all_posts_url ); ?>"
                                           @click="activeMegaMenu = null"
                                           class="pd-mega-brand-link text-xs flex items-center gap-1">
                                            <?php esc_html_e( 'View All Articles', 'peptide-dictionary' ); ?>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <a href="<?php echo esc_url( PD_Theme_Pages::calculator_permalink() ); ?>"
                       class="px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all">
                        <?php esc_html_e( 'Calculator', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/#guides' ) ); ?>"
                       class="px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all">
                        <?php esc_html_e( 'Reconstitution Guides', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"
                       class="px-3.5 py-2.5 rounded-xl hover:text-brand-600 hover:bg-slate-100/70 transition-all">
                        <?php esc_html_e( 'FAQ', 'peptide-dictionary' ); ?>
                    </a>
                </nav>
                <?php endif; // end legacy fallback ?>

                <!-- Right Actions -->
                <div class="flex items-center gap-3">

                    <?php if ( is_user_logged_in() ) : ?>

                        <!-- Logged-in: Request Protocol CTA -->
                        <a href="<?php echo esc_url( PD_Custom_Auth::request_url() ); ?>"
                           class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition shadow-sm">
                            <?php esc_html_e( 'Request a Protocol', 'peptide-dictionary' ); ?>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>

                        <!-- Logged-in: Avatar dropdown -->
                        <?php
                        $current_user   = wp_get_current_user();
                        $display_name   = $current_user->display_name ?: $current_user->user_login;
                        $initials       = mb_strtoupper( mb_substr( $display_name, 0, 1 ) );
                        $avatar_url     = get_avatar_url( $current_user->ID, array( 'size' => 36, 'default' => '404' ) );
                        $has_gravatar   = ! empty( $avatar_url ) && false === strpos( $avatar_url, '404' );
                        ?>
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button @click="open = !open"
                                    class="w-9 h-9 rounded-full border-2 border-brand-300 overflow-hidden focus:outline-none focus:ring-2 focus:ring-brand-500 transition"
                                    :aria-expanded="open.toString()"
                                    aria-label="<?php echo esc_attr( $display_name ); ?> — account menu">
                                <?php if ( $has_gravatar ) : ?>
                                    <img src="<?php echo esc_url( $avatar_url ); ?>"
                                         alt="<?php echo esc_attr( $display_name ); ?>"
                                         class="w-full h-full object-cover">
                                <?php else : ?>
                                    <span class="w-full h-full flex items-center justify-center bg-brand-500 text-white text-xs font-black">
                                        <?php echo esc_html( $initials ); ?>
                                    </span>
                                <?php endif; ?>
                            </button>

                            <!-- Dropdown -->
                            <div x-show="open" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 class="absolute right-0 mt-2 w-52 bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden">

                                <!-- User info -->
                                <div class="px-4 py-3 border-b border-slate-100">
                                    <p class="text-xs font-bold text-slate-800 truncate"><?php echo esc_html( $display_name ); ?></p>
                                    <p class="text-[11px] text-slate-400 truncate"><?php echo esc_html( $current_user->user_email ); ?></p>
                                </div>

                                <!-- Menu items -->
                                <div class="py-1 pd-user-dropdown">
                                    <a href="<?php echo esc_url( PD_Custom_Auth::request_url() ); ?>"
                                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700 transition-colors">
                                        <i data-lucide="file-plus-2" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                                        <?php esc_html_e( 'Request a Protocol', 'peptide-dictionary' ); ?>
                                    </a>
                                    <?php if ( current_user_can( 'edit_posts' ) ) : ?>
                                    <a href="<?php echo esc_url( admin_url() ); ?>"
                                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                        <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                                        <?php esc_html_e( 'Dashboard', 'peptide-dictionary' ); ?>
                                    </a>
                                    <?php endif; ?>
                                </div>

                                <!-- Sign out -->
                                <div class="border-t border-slate-100 py-1 pd-user-dropdown">
                                    <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"
                                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors">
                                        <i data-lucide="log-out" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                                        <?php esc_html_e( 'Sign Out', 'peptide-dictionary' ); ?>
                                    </a>
                                </div>
                            </div>
                        </div>

                    <?php else : ?>

                        <!-- Guest: Sign in CTA -->
                        <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"
                           class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition shadow-sm">
                            <?php esc_html_e( 'Sign In to Request a Protocol', 'peptide-dictionary' ); ?>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>

                        <!-- Guest: User icon -->
                        <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"
                           class="w-9 h-9 rounded-full border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition"
                           aria-label="<?php esc_attr_e( 'Sign in', 'peptide-dictionary' ); ?>">
                            <i data-lucide="user" class="w-5 h-5"></i>
                        </a>

                    <?php endif; ?>

                    <!-- Mobile hamburger -->
                    <button type="button"
                            class="xl:hidden p-2 text-gray-600"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            :aria-expanded="mobileMenuOpen.toString()"
                            aria-label="<?php esc_attr_e( 'Toggle menu', 'peptide-dictionary' ); ?>">
                        <i data-lucide="menu" x-show="!mobileMenuOpen" class="w-6 h-6"></i>
                        <i data-lucide="x"    x-show="mobileMenuOpen"  class="w-6 h-6" style="display:none;"></i>
                    </button>
                </div>

            </div><!-- .flex -->
        </div><!-- .max-w-7xl -->

        <!-- Mobile Dropdown -->
        <div x-show="mobileMenuOpen" x-transition
             class="xl:hidden border-t border-slate-200 bg-white px-5 pt-4 pb-6 space-y-1"
             style="display:none;">
            <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>"
               @click="mobileMenuOpen = false"
               class="block py-2 text-sm font-semibold text-slate-800 hover:text-brand-600">
                <?php esc_html_e( 'Peptide Library', 'peptide-dictionary' ); ?>
            </a>
            <a href="<?php echo esc_url( PD_Theme_Pages::calculator_permalink() ); ?>"
               @click="mobileMenuOpen = false"
               class="block py-2 text-sm font-semibold text-slate-800 hover:text-brand-600">
                <?php esc_html_e( 'Reconstitution Calculator', 'peptide-dictionary' ); ?>
            </a>
            <?php $pfp_id_m = (int) get_option( 'page_for_posts' ); ?>
            <a href="<?php echo esc_url( $pfp_id_m > 0 ? get_permalink( $pfp_id_m ) : home_url( '/blog/' ) ); ?>"
               @click="mobileMenuOpen = false"
               class="block py-2 text-sm font-semibold text-slate-800 hover:text-brand-600">
                <?php esc_html_e( 'Blog &amp; Research', 'peptide-dictionary' ); ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/#guides' ) ); ?>"
               @click="mobileMenuOpen = false"
               class="block py-2 text-sm font-semibold text-slate-800 hover:text-brand-600">
                <?php esc_html_e( 'Educational Guides', 'peptide-dictionary' ); ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"
               @click="mobileMenuOpen = false"
               class="block py-2 text-sm font-semibold text-slate-800 hover:text-brand-600">
                <?php esc_html_e( 'FAQ', 'peptide-dictionary' ); ?>
            </a>
            <div class="pt-3 border-t border-slate-100 space-y-2">
                <?php if ( is_user_logged_in() ) : ?>
                    <?php $mu = wp_get_current_user(); ?>
                    <div class="flex items-center gap-2 px-1 py-1 mb-2">
                        <span class="w-8 h-8 rounded-full bg-brand-500 text-white text-xs font-black flex items-center justify-center shrink-0">
                            <?php echo esc_html( mb_strtoupper( mb_substr( $mu->display_name ?: $mu->user_login, 0, 1 ) ) ); ?>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-slate-800"><?php echo esc_html( $mu->display_name ?: $mu->user_login ); ?></p>
                            <p class="text-[10px] text-slate-400"><?php echo esc_html( $mu->user_email ); ?></p>
                        </div>
                    </div>
                    <a href="<?php echo esc_url( PD_Custom_Auth::request_url() ); ?>"
                       @click="mobileMenuOpen = false"
                       class="flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition shadow-sm">
                        <?php esc_html_e( 'Request a Protocol', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"
                       class="flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold transition">
                        <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                        <?php esc_html_e( 'Sign Out', 'peptide-dictionary' ); ?>
                    </a>
                <?php else : ?>
                    <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"
                       @click="mobileMenuOpen = false"
                       class="flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition shadow-sm">
                        <?php esc_html_e( 'Sign In to Request a Protocol', 'peptide-dictionary' ); ?>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </header><!-- #masthead -->

