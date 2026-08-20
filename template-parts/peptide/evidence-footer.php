<?php
/**
 * Evidence footer — shown at the bottom of peptide content pages.
 *
 * @package Peptide_Dictionary
 */

$policy_url = class_exists( 'Peptide_Settings' ) ? Peptide_Settings::get_editorial_policy_url() : '';
?>
<aside class="pd-evidence-footer" aria-label="<?php esc_attr_e( 'Evidence and editorial standards', 'peptide-dictionary' ); ?>">
	<p class="pd-evidence-footer-text">
		<strong><?php esc_html_e( 'Evidence:', 'peptide-dictionary' ); ?></strong>
		<?php esc_html_e( 'Dosing and safety sources are linked', 'peptide-dictionary' ); ?>
		<span class="pd-evidence-footer-sep" aria-hidden="true">&middot;</span>
		<?php if ( $policy_url ) : ?>
			<a href="<?php echo esc_url( $policy_url ); ?>" class="pd-evidence-footer-link">
				<?php esc_html_e( 'Editorial standards & corrections', 'peptide-dictionary' ); ?>
			</a>
		<?php else : ?>
			<span class="pd-evidence-footer-muted">
				<?php esc_html_e( 'Editorial standards & corrections', 'peptide-dictionary' ); ?>
			</span>
		<?php endif; ?>
	</p>
</aside>
