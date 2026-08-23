<?php
/**
 * PD_Repeat_Control — repeatable JSON list control for WP Customizer
 *
 * Supported schemas (passed via 'schema' arg):
 *   faq           — { q, a }
 *   cta_links     — { label, url, style (primary|outline) }
 *   slider_sources — multicheck of post-type slugs (stored as JSON array)
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Repeat_Control extends WP_Customize_Control {

	public $type   = 'pd_repeat';
	public $schema = 'faq';

	public function enqueue(): void {
		// Assets already enqueued by PD_Customizer::controls_assets().
	}

	public function render_content(): void {
		$schema = esc_attr( $this->schema );
		$id     = $this->id;
		?>
		<label>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		</label>
		<div class="pd-repeat-control" data-schema="<?php echo $schema; ?>" data-setting="<?php echo esc_attr( $id ); ?>">
			<div class="pd-repeat-list"></div>
			<?php if ( 'slider_sources' !== $schema ) : ?>
			<button type="button" class="pd-repeat-add button button-secondary">
				+ <?php esc_html_e( 'Add Item', 'peptide-dictionary' ); ?>
			</button>
			<?php endif; ?>
		</div>
		<input type="hidden" id="<?php echo esc_attr( $this->get_link() ); ?>"
		       <?php $this->link(); ?>
		       class="pd-repeat-hidden"
		       value="<?php echo esc_attr( $this->value() ); ?>">
		<?php
	}
}
