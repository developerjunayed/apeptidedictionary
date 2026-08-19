<?php
/**
 * Section Builder Meta Box
 *
 * Registers the "Protocol Sections" meta box on all three protocol post types,
 * enqueues the JS/CSS for the builder UI, and handles save/sanitise.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/admin/section-types.php';

class Peptide_Section_Builder {

	/** Post types that use the section builder. */
	const SUPPORTED_POST_TYPES = array( 'peptide', 'peptide_protocol', 'peptide_blend', 'peptide_stack' );

	/** Meta key for storing the JSON sections array. */
	const META_KEY = '_protocol_sections';

	/** Meta key for the linked peptide(s). */
	const META_LINKED_PEPTIDES = '_linked_peptides';

	/** Meta key for vial size (protocols only). */
	const META_VIAL_SIZE = '_vial_size';

	/** Meta key for badge tags. */
	const META_BADGES = '_protocol_badges';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post',       array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	// ─── Register Meta Boxes ─────────────────────────────────────────────────────

	public static function register_meta_boxes() {
		// Details box: peptide base gets a simpler flavour.
		add_meta_box(
			'peptide-base-details',
			__( 'Peptide Info', 'peptide-dictionary' ),
			array( __CLASS__, 'render_peptide_info_meta_box' ),
			'peptide',
			'normal',
			'high'
		);

		// Details box for protocol / blend / stack.
		foreach ( array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ) as $post_type ) {
			add_meta_box(
				'protocol-details',
				__( 'Protocol Details', 'peptide-dictionary' ),
				array( __CLASS__, 'render_details_meta_box' ),
				$post_type,
				'normal',
				'high'
			);
		}

		// Section builder on all four post types.
		foreach ( self::SUPPORTED_POST_TYPES as $post_type ) {
			add_meta_box(
				'protocol-section-builder',
				'peptide' === $post_type
					? __( 'Peptide Content Sections', 'peptide-dictionary' )
					: __( 'Protocol Sections', 'peptide-dictionary' ),
				array( __CLASS__, 'render_section_builder_meta_box' ),
				$post_type,
				'normal',
				'default'
			);
		}

		// Sidebar: show what protocols link back to this peptide.
		add_meta_box(
			'peptide-protocols-list',
			__( 'Linked Protocols', 'peptide-dictionary' ),
			array( __CLASS__, 'render_linked_protocols_meta_box' ),
			'peptide',
			'side',
			'default'
		);
	}

	// ─── Enqueue Admin Assets ────────────────────────────────────────────────────

	public static function enqueue_assets( $hook ) {
		global $post;

		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		if ( ! $post || ! in_array( $post->post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return;
		}

		// Load TinyMCE + wp.editor so rich_textarea fields can use wp.editor.initialize().
		wp_enqueue_editor();

		wp_enqueue_style(
			'peptide-section-builder',
			get_template_directory_uri() . '/assets/css/admin/section-builder.css',
			array(),
			_S_VERSION
		);

		wp_enqueue_script(
			'peptide-section-builder',
			get_template_directory_uri() . '/assets/js/admin/section-builder.js',
			array( 'jquery', 'jquery-ui-sortable', 'editor', 'quicktags' ),
			_S_VERSION,
			true
		);

		// Pass section type definitions to JS.
		wp_localize_script(
			'peptide-section-builder',
			'PeptideSectionBuilder',
			array(
				'sectionTypes' => peptide_get_section_types(),
				'nonce'        => wp_create_nonce( 'peptide_section_builder' ),
				'postId'       => $post->ID,
				'i18n'         => array(
					'addSection'    => __( 'Add Section', 'peptide-dictionary' ),
					'deleteSection' => __( 'Delete', 'peptide-dictionary' ),
					'moveUp'        => __( 'Move Up', 'peptide-dictionary' ),
					'moveDown'      => __( 'Move Down', 'peptide-dictionary' ),
					'chooseType'    => __( 'Choose a Section Type', 'peptide-dictionary' ),
					'cancel'        => __( 'Cancel', 'peptide-dictionary' ),
					'addRow'        => __( '+ Add Row', 'peptide-dictionary' ),
					'removeRow'     => __( '✕', 'peptide-dictionary' ),
					'addGroup'      => __( '+ Add Item', 'peptide-dictionary' ),
					'removeGroup'   => __( 'Remove', 'peptide-dictionary' ),
					'confirmDelete' => __( 'Delete this section?', 'peptide-dictionary' ),
					'noSections'    => __( 'No sections yet. Click "Add Section" to start building your protocol.', 'peptide-dictionary' ),
				),
			)
		);
	}

	// ─── Peptide Base Info Meta Box ──────────────────────────────────────────────

	public static function render_peptide_info_meta_box( $post ) {
		wp_nonce_field( 'peptide_base_info', 'peptide_base_info_nonce' );

		$aliases         = get_post_meta( $post->ID, '_peptide_aliases', true );
		$badges          = get_post_meta( $post->ID, self::META_BADGES, true );
		$research_status = get_post_meta( $post->ID, '_research_status', true );
		?>
		<style>
			.pd-info-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
			.pd-info-grid .pd-field-full { grid-column:1/-1; }
		</style>
		<div class="pd-info-grid">
			<div class="pd-field">
				<label for="pd_aliases" style="font-weight:600;font-size:12px;text-transform:uppercase;color:#555;">
					<?php esc_html_e( 'Aliases / Common Names', 'peptide-dictionary' ); ?>
				</label>
				<input type="text" id="pd_aliases" name="pd_aliases"
				       value="<?php echo esc_attr( $aliases ); ?>"
				       placeholder="e.g. Body Protection Compound, Stable Gastric Pentadecapeptide"
				       style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:4px;font-size:13px;">
				<span style="font-size:11px;color:#888;"><?php esc_html_e( 'Comma-separated alternate names.', 'peptide-dictionary' ); ?></span>
			</div>

			<div class="pd-field">
				<label for="pd_research_status" style="font-weight:600;font-size:12px;text-transform:uppercase;color:#555;">
					<?php esc_html_e( 'Research Status', 'peptide-dictionary' ); ?>
				</label>
				<input type="text" id="pd_research_status" name="pd_research_status"
				       value="<?php echo esc_attr( $research_status ); ?>"
				       placeholder="e.g. Preclinical, Phase II, Approved"
				       style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:4px;font-size:13px;">
			</div>

			<div class="pd-field pd-field-full">
				<label for="pd_badges_peptide" style="font-weight:600;font-size:12px;text-transform:uppercase;color:#555;">
					<?php esc_html_e( 'Badge Tags', 'peptide-dictionary' ); ?>
				</label>
				<input type="text" id="pd_badges_peptide" name="pd_badges"
				       value="<?php echo esc_attr( $badges ); ?>"
				       placeholder="e.g. Tissue Repair, Gut Health, Anti-Inflammatory"
				       style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:4px;font-size:13px;">
				<span style="font-size:11px;color:#888;"><?php esc_html_e( 'Comma-separated. Shown as category pills in the page header.', 'peptide-dictionary' ); ?></span>
			</div>
		</div>
		<?php
	}

	// ─── Protocol Details Meta Box ───────────────────────────────────────────────

	public static function render_details_meta_box( $post ) {
		wp_nonce_field( 'peptide_protocol_details', 'peptide_details_nonce' );

		$vial_size  = get_post_meta( $post->ID, self::META_VIAL_SIZE, true );
		$badges     = get_post_meta( $post->ID, self::META_BADGES, true );
		$linked_raw = get_post_meta( $post->ID, self::META_LINKED_PEPTIDES, true );
		$linked_ids = is_array( $linked_raw ) ? $linked_raw : array();

		// Fetch all published peptides for the selector.
		$all_peptides = get_posts( array(
			'post_type'      => 'peptide',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post_status'    => 'publish',
		) );

		$is_blend_or_stack = in_array( $post->post_type, array( 'peptide_blend', 'peptide_stack' ), true );
		?>
		<style>
			.pd-details-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
			.pd-field { display:flex; flex-direction:column; gap:4px; }
			.pd-field label { font-weight:600; font-size:12px; text-transform:uppercase; color:#555; }
			.pd-field input[type=text], .pd-field select { width:100%; padding:6px 10px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
			.pd-field .description { font-size:11px; color:#888; margin-top:2px; }
			.pd-peptide-checkboxes { display:flex; flex-direction:column; gap:6px; max-height:200px; overflow-y:auto; border:1px solid #ddd; border-radius:4px; padding:8px; background:#fafafa; }
			.pd-peptide-checkboxes label { font-weight:normal !important; text-transform:none !important; display:flex; align-items:center; gap:6px; cursor:pointer; }
			.pd-field-full { grid-column:1/-1; }
		</style>

		<div class="pd-details-grid">
			<?php if ( ! $is_blend_or_stack ) : ?>
			<div class="pd-field">
				<label for="pd_vial_size"><?php esc_html_e( 'Vial Size', 'peptide-dictionary' ); ?></label>
				<input type="text" id="pd_vial_size" name="pd_vial_size" value="<?php echo esc_attr( $vial_size ); ?>" placeholder="e.g. 5 mg, 10 mg, 30 mg">
				<span class="description"><?php esc_html_e( 'Shown in page title and breadcrumbs.', 'peptide-dictionary' ); ?></span>
			</div>
			<?php endif; ?>

			<div class="pd-field">
				<label for="pd_badges"><?php esc_html_e( 'Badge Tags', 'peptide-dictionary' ); ?></label>
				<input type="text" id="pd_badges" name="pd_badges" value="<?php echo esc_attr( $badges ); ?>" placeholder="e.g. Triple GIP / GLP-1 / GCG Agonist, Updated 2026">
				<span class="description"><?php esc_html_e( 'Comma-separated. Shown as pills in the page header.', 'peptide-dictionary' ); ?></span>
			</div>

			<div class="pd-field pd-field-full">
				<label><?php echo esc_html( $is_blend_or_stack ? __( 'Linked Peptides (select all that apply)', 'peptide-dictionary' ) : __( 'Linked Peptide', 'peptide-dictionary' ) ); ?></label>
				<div class="pd-peptide-checkboxes">
					<?php if ( empty( $all_peptides ) ) : ?>
						<p style="font-size:12px;color:#888;"><?php esc_html_e( 'No peptides found. Create a Peptide post first.', 'peptide-dictionary' ); ?></p>
					<?php else : ?>
						<?php foreach ( $all_peptides as $p ) : ?>
							<label>
								<input type="<?php echo esc_attr( $is_blend_or_stack ? 'checkbox' : 'radio' ); ?>"
								       name="pd_linked_peptides[]"
								       value="<?php echo esc_attr( $p->ID ); ?>"
								       <?php checked( in_array( $p->ID, $linked_ids, true ) ); ?>>
								<?php echo esc_html( $p->post_title ); ?>
							</label>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
				<span class="description"><?php esc_html_e( 'Links this protocol to its base peptide entry(s).', 'peptide-dictionary' ); ?></span>
			</div>
		</div>
		<?php
	}

	// ─── Section Builder Meta Box ────────────────────────────────────────────────

	public static function render_section_builder_meta_box( $post ) {
		wp_nonce_field( 'peptide_section_builder', 'peptide_sections_nonce' );

		$sections_json = get_post_meta( $post->ID, self::META_KEY, true );
		if ( empty( $sections_json ) ) {
			$sections_json = '[]';
		}
		?>
		<div id="peptide-section-builder" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<!-- Hidden input that stores the JSON; serialised by JS on form submit -->
			<input type="hidden" id="protocol_sections_json" name="protocol_sections_json"
			       value="<?php echo esc_attr( $sections_json ); ?>">

			<!-- Toolbar -->
			<div class="psb-toolbar">
				<button type="button" id="psb-add-section" class="button button-primary">
					<span class="dashicons dashicons-plus-alt2"></span>
					<?php esc_html_e( 'Add Section', 'peptide-dictionary' ); ?>
				</button>
				<span class="psb-section-count"></span>
			</div>

			<!-- Sections list (rendered by JS) -->
			<div id="psb-sections-list"></div>

			<!-- Add-Section Modal -->
			<div id="psb-modal" class="psb-modal" style="display:none;" aria-modal="true" role="dialog">
				<div class="psb-modal-backdrop"></div>
				<div class="psb-modal-dialog">
					<div class="psb-modal-header">
						<h3><?php esc_html_e( 'Choose a Section Type', 'peptide-dictionary' ); ?></h3>
						<button type="button" class="psb-modal-close" aria-label="<?php esc_attr_e( 'Close', 'peptide-dictionary' ); ?>">✕</button>
					</div>
					<div class="psb-modal-body">
						<div id="psb-type-grid"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Linked Protocols (on peptide base) ──────────────────────────────────────

	public static function render_linked_protocols_meta_box( $post ) {
		$protocols = get_posts( array(
			'post_type'      => array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'meta_query'     => array(
				array(
					'key'     => self::META_LINKED_PEPTIDES,
					'value'   => $post->ID,
					'compare' => 'LIKE',
				),
			),
		) );

		if ( empty( $protocols ) ) {
			echo '<p style="font-size:12px;color:#888;">' . esc_html__( 'No protocols linked to this peptide yet.', 'peptide-dictionary' ) . '</p>';
			return;
		}
		echo '<ul style="margin:0;padding:0;list-style:none;">';
		foreach ( $protocols as $p ) {
			printf(
				'<li style="padding:4px 0;border-bottom:1px solid #f0f0f0;font-size:12px;"><a href="%s">%s</a> <span style="color:#888;font-size:10px;">(%s)</span></li>',
				esc_url( get_edit_post_link( $p->ID ) ),
				esc_html( $p->post_title ),
				esc_html( $p->post_type )
			);
		}
		echo '</ul>';
	}

	// ─── Save ────────────────────────────────────────────────────────────────────

	public static function save_meta( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, self::SUPPORTED_POST_TYPES, true ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// ── Sections JSON (all supported types) ─────────────────────────────────
		if ( isset( $_POST['peptide_sections_nonce'] ) &&
		     wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['peptide_sections_nonce'] ) ), 'peptide_section_builder' )
		) {
			if ( isset( $_POST['protocol_sections_json'] ) ) {
				$raw  = wp_unslash( $_POST['protocol_sections_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$data = json_decode( $raw, true );
				if ( is_array( $data ) ) {
					update_post_meta( $post_id, self::META_KEY, wp_slash( wp_json_encode( $data ) ) );
				}
			}
		}

		// ── Peptide base info ────────────────────────────────────────────────────
		if ( 'peptide' === $post->post_type &&
		     isset( $_POST['peptide_base_info_nonce'] ) &&
		     wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['peptide_base_info_nonce'] ) ), 'peptide_base_info' )
		) {
			if ( isset( $_POST['pd_aliases'] ) ) {
				update_post_meta( $post_id, '_peptide_aliases', sanitize_text_field( wp_unslash( $_POST['pd_aliases'] ) ) );
			}
			if ( isset( $_POST['pd_research_status'] ) ) {
				update_post_meta( $post_id, '_research_status', sanitize_text_field( wp_unslash( $_POST['pd_research_status'] ) ) );
			}
			if ( isset( $_POST['pd_badges'] ) ) {
				update_post_meta( $post_id, self::META_BADGES, sanitize_text_field( wp_unslash( $_POST['pd_badges'] ) ) );
			}
		}

		// ── Protocol / blend / stack details ────────────────────────────────────
		if ( 'peptide' !== $post->post_type &&
		     isset( $_POST['peptide_details_nonce'] ) &&
		     wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['peptide_details_nonce'] ) ), 'peptide_protocol_details' )
		) {
			if ( isset( $_POST['pd_vial_size'] ) ) {
				update_post_meta( $post_id, self::META_VIAL_SIZE, sanitize_text_field( wp_unslash( $_POST['pd_vial_size'] ) ) );
			}
			if ( isset( $_POST['pd_badges'] ) ) {
				update_post_meta( $post_id, self::META_BADGES, sanitize_text_field( wp_unslash( $_POST['pd_badges'] ) ) );
			}
			if ( isset( $_POST['pd_linked_peptides'] ) ) {
				$ids = array_map( 'absint', (array) $_POST['pd_linked_peptides'] );
				update_post_meta( $post_id, self::META_LINKED_PEPTIDES, $ids );
			} else {
				delete_post_meta( $post_id, self::META_LINKED_PEPTIDES );
			}
		}
	}
}

Peptide_Section_Builder::init();
