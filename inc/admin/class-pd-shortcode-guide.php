<?php
/**
 * Shortcode Reference Guide admin page.
 *
 * Visual reference for every custom shortcode: SVG icons, copyable examples,
 * and a live rendered preview so writers see the front-end output.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PD_Shortcode_Guide {

	const PAGE_SLUG = 'pd-shortcode-guide';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function register_page(): void {
		add_submenu_page(
			'edit.php?post_type=peptide',
			__( 'Shortcode Reference', 'peptide-dictionary' ),
			__( 'Shortcode Guide', 'peptide-dictionary' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Load calculator + Lucide on this admin page so live previews render correctly.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ): void {
		if ( false === strpos( $hook, self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'pd-calculator',
			get_template_directory_uri() . '/assets/css/calculator.css',
			array(),
			peptide_asset_version( 'assets/css/calculator.css' )
		);
		wp_enqueue_script(
			'pd-calculator',
			get_template_directory_uri() . '/assets/js/calculator.js',
			array(),
			peptide_asset_version( 'assets/js/calculator.js' ),
			true
		);
		wp_enqueue_script(
			'lucide',
			'https://unpkg.com/lucide@latest',
			array(),
			null,
			true
		);
		wp_add_inline_script(
			'lucide',
			'document.addEventListener("DOMContentLoaded",function(){if(window.lucide&&lucide.createIcons){lucide.createIcons();}});'
		);
	}

	/**
	 * Inline SVG icon by key.
	 *
	 * @param string $key Icon key.
	 * @return string
	 */
	private static function svg_icon( $key ): string {
		$icons = array(
			'calculator' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="8.01" y2="10"/><line x1="12" y1="10" x2="12.01" y2="10"/><line x1="16" y1="10" x2="16.01" y2="10"/><line x1="8" y1="14" x2="8.01" y2="14"/><line x1="12" y1="14" x2="12.01" y2="14"/><line x1="16" y1="14" x2="16.01" y2="14"/><line x1="8" y1="18" x2="8.01" y2="18"/><line x1="12" y1="18" x2="12.01" y2="18"/><line x1="16" y1="18" x2="16.01" y2="18"/></svg>',
			'info'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>',
			'alert'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
			'steps'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"/><path d="M4 12h10"/><path d="M4 18h6"/><circle cx="18" cy="12" r="2"/><circle cx="14" cy="18" r="2"/></svg>',
			'links'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>',
			'book'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>',
			'eye'        => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
			'bulb'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 017 7c0 2.38-1.19 4.47-3 5.74V17H8v-2.26C6.19 13.47 5 11.38 5 9a7 7 0 017-7z"/></svg>',
		);

		return isset( $icons[ $key ] ) ? $icons[ $key ] : $icons['info'];
	}

	/**
	 * Shortcode definitions for the guide.
	 *
	 * @return array
	 */
	private static function get_shortcodes(): array {
		return array(
			array(
				'tag'          => '[peptide_calculator]',
				'title'        => 'Peptide Calculator',
				'icon'         => 'calculator',
				'icon_color'   => '#1a7a4e',
				'description'  => 'Embeds the full interactive reconstitution and dosage calculator widget. Use on any page or post via the Gutenberg Shortcode block.',
				'preview_note' => 'Live interactive widget — same output visitors see on the front end.',
				'variants'     => array(
					array(
						'label'   => 'Basic',
						'code'    => '[peptide_calculator]',
						'preview' => '', // same widget — preview shown on pre-filled variant
					),
					array(
						'label'   => 'With pre-filled values (live preview below)',
						'code'    => '[peptide_calculator default_mg="5" default_ml="2" default_dose="250"]',
						'preview' => '[peptide_calculator default_mg="5" default_ml="2" default_dose="250"]',
					),
				),
				'params'       => array(
					'default_mg'   => 'Pre-fill the peptide vial amount (mg). Default: empty.',
					'default_ml'   => 'Pre-fill the bacteriostatic water volume (mL). Default: empty.',
					'default_dose' => 'Pre-fill the target dose (mcg). Default: empty.',
				),
			),
			array(
				'tag'         => '[pd_info]',
				'title'       => 'Info Callout',
				'icon'        => 'info',
				'icon_color'  => '#3498db',
				'description' => 'Renders a blue information callout box with a left accent border and an info icon. Use for key definitions or summaries.',
				'variants'    => array(
					array(
						'label'   => 'Default label',
						'code'    => '[pd_info]A peptide calculator converts a lyophilized vial and bacteriostatic water into an exact syringe draw.[/pd_info]',
						'preview' => '[pd_info]A peptide calculator converts a lyophilized vial and bacteriostatic water into an exact syringe draw.[/pd_info]',
					),
					array(
						'label'   => 'Custom label',
						'code'    => '[pd_info label="Key point:"]Always match your BAC water volume to the syringe you will use so the draw lands on a clean mark.[/pd_info]',
						'preview' => '[pd_info label="Key point:"]Always match your BAC water volume to the syringe you will use so the draw lands on a clean mark.[/pd_info]',
					),
				),
				'params'      => array(
					'label' => 'Bold prefix shown before the body text. Default: "In short:".',
				),
			),
			array(
				'tag'         => '[pd_alert]',
				'title'       => 'Alert / Warning Box',
				'icon'        => 'alert',
				'icon_color'  => '#e53e3e',
				'description' => 'Renders a coloured warning callout. Supports three colour types: warning (red), danger (orange), success (green).',
				'variants'    => array(
					array(
						'label'   => 'Warning (default)',
						'code'    => '[pd_alert]This content is for research and educational use only and is not medical advice.[/pd_alert]',
						'preview' => '[pd_alert]This content is for research and educational use only and is not medical advice.[/pd_alert]',
					),
					array(
						'label'   => 'Custom label + danger',
						'code'    => '[pd_alert type="danger" label="Important:"]Do not shake reconstituted vials vigorously — swirl gently until clear.[/pd_alert]',
						'preview' => '[pd_alert type="danger" label="Important:"]Do not shake reconstituted vials vigorously — swirl gently until clear.[/pd_alert]',
					),
					array(
						'label'   => 'Success',
						'code'    => '[pd_alert type="success" label="Note:"]Your draw lands on a clean syringe mark — good measurement accuracy.[/pd_alert]',
						'preview' => '[pd_alert type="success" label="Note:"]Your draw lands on a clean syringe mark — good measurement accuracy.[/pd_alert]',
					),
				),
				'params'      => array(
					'label' => 'Bold prefix shown before the body. Default: "For research and educational use only."',
					'type'  => 'Colour style: <code>warning</code> (red), <code>danger</code> (orange), <code>success</code> (green). Default: warning.',
				),
			),
			array(
				'tag'         => '[pd_steps]',
				'title'       => 'Numbered Steps',
				'icon'        => 'steps',
				'icon_color'  => '#1a7a4e',
				'description' => 'Renders a vertical list of numbered step cards with green circle badges. Each line must start with a number, a period, and optionally a bold title in double asterisks.',
				'variants'    => array(
					array(
						'label'   => 'Steps with bold title + body',
						'code'    => "[pd_steps]\n1. **Enter the vial amount.** Type the peptide milligrams printed on the vial.\n2. **Add bacteriostatic water.** Choose a volume that makes the draw easy to read.\n3. **Read your draw.** Pull the plunger to the unit mark shown in the results panel.\n[/pd_steps]",
						'preview' => "[pd_steps]\n1. **Enter the vial amount.** Type the peptide milligrams printed on the vial.\n2. **Add bacteriostatic water.** Choose a volume that makes the draw easy to read.\n3. **Read your draw.** Pull the plunger to the unit mark shown in the results panel.\n[/pd_steps]",
					),
					array(
						'label'   => 'Plain numbered list (no bold title)',
						'code'    => "[pd_steps]\n1. Wash hands and wipe the vial stopper.\n2. Inject BAC water slowly down the vial wall.\n3. Gently swirl until the solution is clear.\n[/pd_steps]",
						'preview' => "[pd_steps]\n1. Wash hands and wipe the vial stopper.\n2. Inject BAC water slowly down the vial wall.\n3. Gently swirl until the solution is clear.\n[/pd_steps]",
					),
				),
				'params'      => array(
					'(content)' => 'One numbered line per step. Format: <code>N. **Bold title.** Optional body text.</code>',
				),
			),
			array(
				'tag'         => '[pd_links]',
				'title'       => 'Button-Style Resource Links',
				'icon'        => 'links',
				'icon_color'  => '#3498db',
				'description' => 'Renders a row of pill-shaped link buttons with Lucide icons. Each line in the content must be pipe-separated: icon|url|Label.',
				'variants'    => array(
					array(
						'label'   => 'Resource link row',
						'code'    => "[pd_links]\nbook-open|/how-to-reconstitute/|How to Reconstitute Peptides\nsyringe|/syringe-guide/|Syringe Guide\nsnowflake|/storage/|Peptide Storage Guide\n[/pd_links]",
						'preview' => "[pd_links]\nbook-open|/how-to-reconstitute/|How to Reconstitute Peptides\nsyringe|/syringe-guide/|Syringe Guide\nsnowflake|/storage/|Peptide Storage Guide\n[/pd_links]",
					),
				),
				'params'      => array(
					'(content)' => 'One link per line. Format: <code>lucide-icon-name|/url/|Button label</code>. Browse Lucide icons at lucide.dev.',
				),
			),
		);
	}

	public static function render(): void {
		$shortcodes = self::get_shortcodes();
		?>
		<style>
		.pd-guide-wrap { max-width: 960px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
		.pd-sc-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; margin: 0 0 28px; overflow: hidden; box-shadow: 0 1px 2px rgb(15 23 42 / .04); }
		.pd-sc-head { display: flex; align-items: center; gap: 14px; padding: 18px 22px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
		.pd-sc-icon {
			width: 40px; height: 40px; border-radius: 10px;
			display: inline-flex; align-items: center; justify-content: center;
			background: #fff; border: 1px solid #e2e8f0; flex-shrink: 0;
		}
		.pd-sc-icon svg { width: 20px; height: 20px; }
		.pd-sc-title { font-size: 16px; font-weight: 700; color: #0f172a; }
		.pd-sc-tag { font-size: 12px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; background: #1a7a4e; color: #fff; padding: 2px 8px; border-radius: 20px; margin-left: 6px; }
		.pd-sc-body { padding: 18px 22px 22px; }
		.pd-sc-desc { color: #475569; font-size: 13px; margin: 0 0 16px; line-height: 1.6; }
		.pd-sc-section { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #94a3b8; margin: 18px 0 8px; display: flex; align-items: center; gap: 8px; }
		.pd-sc-section::after { content: ""; flex: 1; height: 1px; background: #f1f5f9; }
		.pd-sc-variant { margin: 0 0 18px; padding-bottom: 4px; }
		.pd-sc-variant-label { font-size: 12px; font-weight: 600; color: #64748b; margin: 0 0 6px; }
		.pd-sc-code-wrap { position: relative; }
		.pd-sc-code {
			display: block; background: #0f172a; color: #86efac;
			font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px;
			padding: 12px 14px; border-radius: 8px; white-space: pre-wrap; word-break: break-word;
			padding-right: 80px; margin: 0;
		}
		.pd-sc-copy {
			position: absolute; top: 8px; right: 8px; background: #1a7a4e; color: #fff; border: none;
			padding: 4px 10px; border-radius: 6px; font-size: 11px; cursor: pointer;
		}
		.pd-sc-copy:hover { background: #15613c; }
		.pd-sc-preview {
			margin-top: 10px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px;
			padding: 14px 16px; overflow: auto;
		}
		.pd-sc-preview-label {
			display: inline-flex; align-items: center; gap: 6px;
			font-size: 10px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
			color: #1a7a4e; background: #ecfdf5; border: 1px solid #bbf7d0;
			padding: 3px 8px; border-radius: 999px; margin-bottom: 12px;
		}
		.pd-sc-preview-label svg { width: 12px; height: 12px; }
		.pd-sc-preview-note { font-size: 11px; color: #94a3b8; margin: -4px 0 10px; }
		.pd-sc-preview .pd-calculator-widget { max-width: 100%; }
		.pd-sc-preview a { pointer-events: none; }
		.pd-sc-params { border-collapse: collapse; width: 100%; margin: 10px 0 0; font-size: 12px; }
		.pd-sc-params th { text-align: left; background: #f1f5f9; padding: 7px 10px; color: #475569; font-weight: 600; }
		.pd-sc-params td { padding: 7px 10px; border-top: 1px solid #f1f5f9; color: #334155; }
		.pd-sc-params td code { background: #f1f5f9; padding: 1px 5px; border-radius: 4px; font-size: 11px; }
		.pd-sc-params td:first-child { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; color: #1a7a4e; white-space: nowrap; }
		.pd-guide-hero-icon {
			display: inline-flex; align-items: center; justify-content: center;
			width: 36px; height: 36px; border-radius: 10px; background: #ecfdf5; color: #1a7a4e;
			vertical-align: middle; margin-right: 10px;
		}
		.pd-guide-hero-icon svg { width: 18px; height: 18px; }
		.pd-guide-tip {
			display: flex; gap: 12px; align-items: flex-start;
			background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px;
			padding: 16px 20px; font-size: 13px; color: #166534;
		}
		.pd-guide-tip-icon {
			width: 28px; height: 28px; border-radius: 8px; background: #fff;
			display: inline-flex; align-items: center; justify-content: center;
			color: #16a34a; flex-shrink: 0; border: 1px solid #bbf7d0;
		}
		.pd-guide-tip-icon svg { width: 16px; height: 16px; }
		</style>

		<div class="wrap pd-guide-wrap">
			<h1 style="margin-bottom:6px;display:flex;align-items:center;">
				<span class="pd-guide-hero-icon" aria-hidden="true"><?php echo self::svg_icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php esc_html_e( 'Shortcode Reference', 'peptide-dictionary' ); ?>
			</h1>
			<p style="color:#64748b;font-size:13px;margin:0 0 28px;line-height:1.6;">
				<?php esc_html_e( 'All custom shortcodes available in this theme. Each card shows the code to paste and a live preview of the front-end output. Use them inside the Gutenberg Shortcode block or any text/HTML widget.', 'peptide-dictionary' ); ?>
			</p>

			<?php foreach ( $shortcodes as $sc ) : ?>
			<div class="pd-sc-card">
				<div class="pd-sc-head">
					<span class="pd-sc-icon" style="color:<?php echo esc_attr( $sc['icon_color'] ); ?>;" aria-hidden="true">
						<?php echo self::svg_icon( $sc['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<div>
						<span class="pd-sc-title"><?php echo esc_html( $sc['title'] ); ?></span>
						<span class="pd-sc-tag"><?php echo esc_html( $sc['tag'] ); ?></span>
					</div>
				</div>
				<div class="pd-sc-body">
					<p class="pd-sc-desc"><?php echo esc_html( $sc['description'] ); ?></p>

					<?php if ( ! empty( $sc['variants'] ) ) : ?>
					<div class="pd-sc-section"><?php esc_html_e( 'Usage + live preview', 'peptide-dictionary' ); ?></div>
					<?php
					$preview_note_shown = false;
					foreach ( $sc['variants'] as $v ) :
						$preview_code = array_key_exists( 'preview', $v ) ? $v['preview'] : $v['code'];
						$show_preview = ( '' !== $preview_code && null !== $preview_code );
						?>
					<div class="pd-sc-variant">
						<?php if ( ! empty( $v['label'] ) ) : ?>
						<div class="pd-sc-variant-label"><?php echo esc_html( $v['label'] ); ?></div>
						<?php endif; ?>

						<div class="pd-sc-code-wrap">
							<pre class="pd-sc-code"><?php echo esc_html( $v['code'] ); ?></pre>
							<button type="button" class="pd-sc-copy" onclick="
								navigator.clipboard.writeText(this.previousElementSibling.textContent);
								this.textContent='Copied!';
								setTimeout(()=>this.textContent='Copy',1500);
							"><?php esc_html_e( 'Copy', 'peptide-dictionary' ); ?></button>
						</div>

						<?php if ( $show_preview ) : ?>
						<div class="pd-sc-preview">
							<div class="pd-sc-preview-label" aria-hidden="true">
								<?php echo self::svg_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php esc_html_e( 'Preview', 'peptide-dictionary' ); ?>
							</div>
							<?php if ( ! empty( $sc['preview_note'] ) && ! $preview_note_shown ) : ?>
							<p class="pd-sc-preview-note"><?php echo esc_html( $sc['preview_note'] ); ?></p>
							<?php
								$preview_note_shown = true;
							endif;
							?>
							<div class="pd-sc-preview-output">
								<?php
								// Shortcode handlers escape their own markup.
								echo do_shortcode( $preview_code ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								?>
							</div>
						</div>
						<?php endif; ?>
					</div>
					<?php endforeach; ?>
					<?php endif; ?>

					<?php if ( ! empty( $sc['params'] ) ) : ?>
					<div class="pd-sc-section"><?php esc_html_e( 'Parameters', 'peptide-dictionary' ); ?></div>
					<table class="pd-sc-params">
						<thead><tr><th><?php esc_html_e( 'Attribute', 'peptide-dictionary' ); ?></th><th><?php esc_html_e( 'Description', 'peptide-dictionary' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $sc['params'] as $param => $desc ) : ?>
						<tr>
							<td><?php echo esc_html( $param ); ?></td>
							<td><?php echo wp_kses( $desc, array( 'code' => array() ) ); ?></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php endif; ?>
				</div>
			</div>
			<?php endforeach; ?>

			<div class="pd-guide-tip">
				<span class="pd-guide-tip-icon" aria-hidden="true">
					<?php echo self::svg_icon( 'bulb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
				<div>
					<strong><?php esc_html_e( 'Tip:', 'peptide-dictionary' ); ?></strong>
					<?php esc_html_e( 'In the Gutenberg editor, add a Shortcode block and paste any example above. The Preview panel shows the same front-end styling visitors will see.', 'peptide-dictionary' ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}

PD_Shortcode_Guide::init();
