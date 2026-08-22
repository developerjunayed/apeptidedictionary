<?php
/**
 * Site Footer
 *
 * @package Peptide_Dictionary
 */
?>

    <footer id="colophon" class="bg-slate-900 text-slate-400 pt-16 pb-12 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Academic Disclaimer -->
            <div id="disclaimer" class="bg-red-800/10 border border-amber-500/30 rounded-2xl p-6 mb-12 text-slate-300 leading-relaxed">
                <div class="flex items-center space-x-2 text-amber-400 font-bold uppercase tracking-wider mb-2 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span><?php esc_html_e( 'Important Research &amp; Educational Disclaimer', 'peptide-dictionary' ); ?></span>
                </div>
                <p>
                    <?php esc_html_e( 'All information, dosage schedules, reconstitution calculators, and guides provided on aPeptideDictionary are strictly for educational and laboratory research purposes. Statements made on this platform have not been evaluated by the Food and Drug Administration (FDA). None of these guides are intended to diagnose, treat, cure, or prevent any medical disease or health condition. Always consult a qualified physician or healthcare professional before making health decisions.', 'peptide-dictionary' ); ?>
                </p>
            </div>

            <!-- Footer Columns -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-8 pb-12 border-b border-slate-800">

                <!-- Brand -->
                <div class="col-span-2 space-y-3">
                    <div class="flex items-center space-x-2 text-white font-black text-xl">
                        <div class="w-8 h-8 rounded-lg bg-brand-500 text-white flex items-center justify-center font-bold">P</div>
                        <span>aPeptide<span class="text-brand-400">Dictionary</span></span>
                    </div>
                    <p class="text-slate-400 text-xs leading-relaxed max-w-sm">
                        <?php esc_html_e( 'Empowering researchers with transparent, evidence-backed peptide dosage protocols and accurate reconstitution chemistry.', 'peptide-dictionary' ); ?>
                    </p>
                </div>

                <!-- Library -->
                <div class="space-y-2.5 footer-links">
                    <p class="text-slate-200 font-bold text-xs uppercase tracking-wider mb-4">
                        <?php esc_html_e( 'Library', 'peptide-dictionary' ); ?>
                    </p>
                    <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_protocol' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Single Peptides', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_blend' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Peptide Blends', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( get_post_type_archive_link( 'peptide_stack' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Peptide Stacks', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/#calculator' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Reconstitution Math', 'peptide-dictionary' ); ?>
                    </a>
                </div>

                <!-- Research -->
                <div class="space-y-2.5 footer-links">
                    <p class="text-slate-200 font-bold text-xs uppercase tracking-wider mb-4">
                        <?php esc_html_e( 'Research', 'peptide-dictionary' ); ?>
                    </p>
                    <?php $pfp_id_f = (int) get_option( 'page_for_posts' ); ?>
                    <a href="<?php echo esc_url( $pfp_id_f > 0 ? get_permalink( $pfp_id_f ) : home_url( '/blog/' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Blog Archive', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/#guides' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( "Beginner's Guide", 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/#calculator' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Reconstitution Science', 'peptide-dictionary' ); ?>
                    </a>
                </div>

                <!-- Company -->
                <div class="space-y-2.5 footer-links">
                    <p class="text-slate-200 font-bold text-xs uppercase tracking-wider mb-4">
                        <?php esc_html_e( 'Company', 'peptide-dictionary' ); ?>
                    </p>
                    <a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'About Us', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( PD_Theme_Pages::editorial_policy_permalink() ); ?>" class="block text-slate-400 text-sm footer-link">
                        <?php esc_html_e( 'Editorial Policy', 'peptide-dictionary' ); ?>
                    </a>
                    <?php if ( has_nav_menu( 'footer-menu' ) ) : ?>
                        <?php wp_nav_menu( array(
                            'theme_location' => 'footer-menu',
                            'container'      => false,
                            'items_wrap'     => '%3$s',
                            'depth'          => 1,
                        ) ); ?>
                    <?php endif; ?>
                </div>

            </div><!-- .grid -->

            <!-- Copyright -->
            <div class="mt-12 pt-8 border-t border-slate-800 flex flex-col sm:flex-row justify-between items-center text-slate-500 text-xs gap-4">
                <div>
                    &copy; <?php echo esc_html( date( 'Y' ) ); ?>
                    <?php esc_html_e( 'aPeptideDictionary Reference Portal. All rights reserved.', 'peptide-dictionary' ); ?>
                </div>
                <div class="flex space-x-6">
                    <a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>" class="hover:text-slate-300 transition-colors">
                        <?php esc_html_e( 'Privacy Policy', 'peptide-dictionary' ); ?>
                    </a>
                    <a href="<?php echo esc_url( PD_Theme_Pages::terms_permalink() ); ?>" class="hover:text-slate-300 transition-colors">
                        <?php esc_html_e( 'Terms of Service', 'peptide-dictionary' ); ?>
                    </a>
                </div>
            </div>

        </div><!-- .max-w-7xl -->
    </footer><!-- #colophon -->

</div><!-- #page -->

<script>
// Init Lucide icons after DOM is ready.
document.addEventListener('DOMContentLoaded', function () {
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>

<?php wp_footer(); ?>
</body>
</html>
