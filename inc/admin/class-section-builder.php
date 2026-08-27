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
require_once get_template_directory() . '/inc/admin/lucide-icons.php';

class Peptide_Section_Builder {

	/** Post types that use the section builder. */
	const SUPPORTED_POST_TYPES = array( 'peptide', 'peptide_protocol', 'peptide_blend', 'peptide_stack' );

	/** Meta key for storing the JSON sections array. */
	const META_KEY = '_protocol_sections';

	/** Meta key for the linked peptide(s). */
	const META_LINKED_PEPTIDES = '_linked_peptides';

	/** Meta key for vial size variants (protocols only). Each entry: {label, post_id}. */
	const META_VIAL_SIZE = '_vial_sizes';

	/** Meta key for badge tags. */
	const META_BADGES = '_protocol_badges';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post',       array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	// ─── Register Meta Boxes ─────────────────────────────────────────────────────

	public static function register_meta_boxes() {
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
		wp_enqueue_media();

		// Lucide for icon picker previews in admin.
		wp_enqueue_script(
			'lucide',
			'https://unpkg.com/lucide@latest',
			array(),
			null,
			true
		);

		wp_enqueue_style(
			'peptide-section-builder',
			get_template_directory_uri() . '/assets/css/admin/section-builder.css',
			array(),
			peptide_asset_version( 'assets/css/admin/section-builder.css' )
		);

		wp_enqueue_script(
			'peptide-section-builder',
			get_template_directory_uri() . '/assets/js/admin/section-builder.js',
			array( 'jquery', 'jquery-ui-sortable', 'editor', 'quicktags', 'media-upload', 'media-views', 'lucide' ),
			peptide_asset_version( 'assets/js/admin/section-builder.js' ),
			true
		);

		// Pass section type definitions to JS.
		wp_localize_script(
			'peptide-section-builder',
			'PeptideSectionBuilder',
			array(
				'sectionTypes' => peptide_get_section_types(),
				'lucideIcons'  => peptide_get_lucide_icons(),
				'nonce'        => wp_create_nonce( 'peptide_section_builder' ),
				'postId'       => $post->ID,
				'postType'     => $post->post_type,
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
					'selectImage'   => __( 'Select Image', 'peptide-dictionary' ),
					'changeImage'   => __( 'Change Image', 'peptide-dictionary' ),
					'removeImage'   => __( 'Remove', 'peptide-dictionary' ),
					'chooseIcon'    => __( 'Choose icon', 'peptide-dictionary' ),
					'searchIcons'   => __( 'Search icons…', 'peptide-dictionary' ),
					'clearIcon'     => __( 'Clear', 'peptide-dictionary' ),
					'noIcon'        => __( 'No icon', 'peptide-dictionary' ),
				),
			)
		);
	}

	// ─── Protocol Details Meta Box ───────────────────────────────────────────────

	/**
	 * Parse stored _vial_sizes into an array of {label, post_id} objects.
	 *
	 * Backward compat: if the stored value is the old format (array of plain strings
	 * from _vial_size), each string is wrapped as {label: string, post_id: 0}.
	 * Also falls back to the legacy _vial_size key when _vial_sizes is empty.
	 *
	 * @param int $post_id
	 * @return array[] Each element: ['label' => string, 'post_id' => int]
	 */
	public static function parse_vial_sizes( $post_id ) {
		$raw = get_post_meta( $post_id, self::META_VIAL_SIZE, true );

		// Legacy fallback: try old _vial_size key if new key is empty.
		if ( empty( $raw ) ) {
			$raw = get_post_meta( $post_id, '_vial_size', true );
		}

		if ( empty( $raw ) ) {
			return array();
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			// Plain string from very old storage.
			return array( array( 'label' => trim( (string) $raw ), 'post_id' => 0 ) );
		}

		$result = array();
		foreach ( $decoded as $item ) {
			if ( is_array( $item ) && isset( $item['label'] ) ) {
				// New format: {label, post_id}.
				$result[] = array(
					'label'   => (string) $item['label'],
					'post_id' => absint( $item['post_id'] ?? 0 ),
				);
			} elseif ( is_string( $item ) && $item !== '' ) {
				// Old format: plain string label.
				$result[] = array( 'label' => trim( $item ), 'post_id' => 0 );
			}
		}
		return $result;
	}

	public static function render_details_meta_box( $post ) {
		wp_nonce_field( 'peptide_protocol_details', 'peptide_details_nonce' );

		$vial_sizes = self::parse_vial_sizes( $post->ID );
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

		// Fetch all published protocol/blend/stack posts for the vial variant selector.
		$all_protocol_posts = get_posts( array(
			'post_type'      => array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post_status'    => 'publish',
			'exclude'        => array( $post->ID ),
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
			/* Vial size variant repeater */
			.pd-vial-repeater { display:flex; flex-direction:column; gap:6px; }
			.pd-vial-row { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
			.pd-vial-label-inp { width:90px !important; flex-shrink:0; }
			.pd-vial-post-sel { flex:1; min-width:160px; }
			.pd-vial-remove { color:#b00; border-color:#b00 !important; background:#fff8f8 !important; font-weight:700; padding:4px 10px !important; line-height:1.4; flex-shrink:0; }
			.pd-vial-remove:hover { background:#ffe8e8 !important; }
			.pd-vial-add-btn { margin-top:4px; }
		</style>

		<script>
		(function() {
			var protocolOptions = <?php echo wp_json_encode( array_map( function( $p ) {
				return array( 'id' => $p->ID, 'title' => $p->post_title );
			}, $all_protocol_posts ) ); ?>;

			function buildOptionsList( selectedId ) {
				var html = '<option value="0">— No linked post —</option>';
				protocolOptions.forEach( function( p ) {
					var sel = ( parseInt( selectedId, 10 ) === p.id ) ? ' selected' : '';
					html += '<option value="' + p.id + '"' + sel + '>' + p.title.replace( /</g, '&lt;' ) + '</option>';
				} );
				return html;
			}

			function addVialRow( label, postId ) {
				var repeater = document.getElementById( 'pd-vial-repeater' );
				if ( ! repeater ) return;
				var row = document.createElement( 'div' );
				row.className = 'pd-vial-row';

				var labelInp = document.createElement( 'input' );
				labelInp.type = 'text';
				labelInp.name = 'pd_vial_labels[]';
				labelInp.value = label || '';
				labelInp.placeholder = 'e.g. 10 mg';
				labelInp.className = 'pd-vial-label-inp';

				var sel = document.createElement( 'select' );
				sel.name = 'pd_vial_post_ids[]';
				sel.className = 'pd-vial-post-sel';
				sel.innerHTML = buildOptionsList( postId || 0 );

				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'button pd-vial-remove';
				btn.innerHTML = '&times;';
				btn.addEventListener( 'click', function() { row.remove(); } );

				row.appendChild( labelInp );
				row.appendChild( sel );
				row.appendChild( btn );
				repeater.appendChild( row );
				labelInp.focus();
			}

			document.addEventListener( 'DOMContentLoaded', function() {
				document.querySelectorAll( '.pd-vial-remove' ).forEach( function( btn ) {
					btn.addEventListener( 'click', function() {
						btn.closest( '.pd-vial-row' ).remove();
					} );
				} );
				var addBtn = document.getElementById( 'pd-vial-add' );
				if ( addBtn ) {
					addBtn.addEventListener( 'click', function() { addVialRow( '', 0 ); } );
				}
			} );
		})();
		</script>

		<div class="pd-details-grid">
			<div class="pd-field pd-field-full">
				<label><?php esc_html_e( 'Vial Size Variants', 'peptide-dictionary' ); ?></label>
				<div style="display:flex;gap:6px;font-size:11px;font-weight:600;color:#888;margin-bottom:2px;padding:0 2px;">
					<span style="width:90px;flex-shrink:0;"><?php esc_html_e( 'Label', 'peptide-dictionary' ); ?></span>
					<span style="flex:1;"><?php esc_html_e( 'Linked Post (sibling variant)', 'peptide-dictionary' ); ?></span>
				</div>
				<div id="pd-vial-repeater" class="pd-vial-repeater">
					<?php foreach ( $vial_sizes as $variant ) : ?>
					<div class="pd-vial-row">
						<input type="text" name="pd_vial_labels[]"
						       class="pd-vial-label-inp"
						       value="<?php echo esc_attr( $variant['label'] ); ?>"
						       placeholder="e.g. 10 mg">
						<select name="pd_vial_post_ids[]" class="pd-vial-post-sel">
							<option value="0"><?php esc_html_e( '— No linked post —', 'peptide-dictionary' ); ?></option>
							<?php foreach ( $all_protocol_posts as $pp ) : ?>
							<option value="<?php echo esc_attr( $pp->ID ); ?>"
							        <?php selected( $variant['post_id'], $pp->ID ); ?>>
								<?php echo esc_html( $pp->post_title ); ?>
							</option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="button pd-vial-remove">&times;</button>
					</div>
					<?php endforeach; ?>
				</div>
				<button type="button" id="pd-vial-add" class="button pd-vial-add-btn">+ Add Variant</button>
				<span class="description"><?php esc_html_e( 'Each vial size variant is a separate sibling post. The label (e.g. "10 mg") shows as a button linking to the selected post.', 'peptide-dictionary' ); ?></span>
			</div>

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

		/*
		 * Bootstrap TinyMCE fully by rendering a hidden wp_editor() instance.
		 * Without this, WordPress never outputs tinyMCEPreInit and the editor
		 * scripts, so wp.editor.initialize() silently fails on meta box fields.
		 */
		ob_start();
		wp_editor( '', 'psbbootstrap', array(
			'tinymce'       => array(
				'toolbar1' => 'bold,italic,underline,strikethrough,superscript,subscript,link',
				'toolbar2' => '',
			),
			'quicktags'     => true,
			'media_buttons' => true,
			'textarea_rows' => 1,
		) );
		$bootstrap_html = ob_get_clean();
		?>
		<div style="position:absolute;left:-9999px;height:0;overflow:hidden;pointer-events:none;" aria-hidden="true">
			<?php echo $bootstrap_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>

		<div id="peptide-section-builder" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<!-- Hidden input that stores the JSON; serialised by JS on form submit -->
			<input type="hidden" id="protocol_sections_json" name="protocol_sections_json"
			       value="<?php echo esc_attr( $sections_json ); ?>">

			<!-- Toolbar -->
			<div class="psb-toolbar">
				<button type="button" id="psb-add-section" class="button button-primary psb-btn-add">
					<span class="dashicons dashicons-plus-alt"></span>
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
						<button type="button" class="psb-modal-close" aria-label="<?php esc_attr_e( 'Close', 'peptide-dictionary' ); ?>">
							<span class="dashicons dashicons-no-alt"></span>
						</button>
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
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => self::META_LINKED_PEPTIDES,
					'value'   => sprintf( 'i:%d;', (int) $post->ID ),
					'compare' => 'LIKE',
				),
			),
		) );

		if ( empty( $protocols ) ) {
			echo '<p style="font-size:12px;color:#888;">' . esc_html__( 'No protocols linked to this peptide yet.', 'peptide-dictionary' ) . '</p>';
			return;
		}
		echo '<ul style="margin:0;padding:0;list-style:none;">';
		$type_labels = array(
			'peptide_protocol' => __( 'Single Protocol', 'peptide-dictionary' ),
			'peptide_blend'    => __( 'Blend', 'peptide-dictionary' ),
			'peptide_stack'    => __( 'Stack', 'peptide-dictionary' ),
		);
		foreach ( $protocols as $p ) {
			$pto   = get_post_type_object( $p->post_type );
			$label = isset( $type_labels[ $p->post_type ] )
				? $type_labels[ $p->post_type ]
				: ( ( $pto && ! empty( $pto->labels->singular_name ) ) ? $pto->labels->singular_name : $p->post_type );
			printf(
				'<li style="padding:4px 0;border-bottom:1px solid #f0f0f0;font-size:12px;"><a href="%s">%s</a> <span style="color:#888;font-size:10px;">(%s)</span></li>',
				esc_url( get_edit_post_link( $p->ID ) ),
				esc_html( $p->post_title ),
				esc_html( $label )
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
				// wp_unslash because WordPress applies magic quotes to $_POST.
				$raw  = wp_unslash( $_POST['protocol_sections_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$data = json_decode( $raw, true );

				if ( is_array( $data ) ) {
					// Safety net: if the submitted JSON decoded to an empty array but
					// the DB already has sections, don't overwrite — something went wrong
					// in JS serialisation. Only save [] when it came from an intentional
					// "delete all" flow (psb_all_deleted flag set by JS) or when DB was
					// already empty.
					$existing_raw    = get_post_meta( $post_id, self::META_KEY, true );
					$existing_empty  = empty( $existing_raw ) || '[]' === $existing_raw;
					$intentional_clear = isset( $_POST['psb_all_deleted'] ) && '1' === $_POST['psb_all_deleted'];

					if ( ! empty( $data ) || $existing_empty || $intentional_clear ) {
						/*
						 * wp_slash() is REQUIRED here.
						 * update_post_meta() runs wp_unslash() on the value internally
						 * (WordPress magic-quotes convention). Passing raw JSON would
						 * have every backslash stripped, turning \u201c into u201c and
						 * \n into n — which corrupts the JSON beyond json_decode repair.
						 */
						update_post_meta( $post_id, self::META_KEY, wp_slash( wp_json_encode( $data ) ) );
					}
				}
			}
		}

		// ── Protocol / blend / stack details ────────────────────────────────────
		if ( 'peptide' !== $post->post_type &&
		     isset( $_POST['peptide_details_nonce'] ) &&
		     wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['peptide_details_nonce'] ) ), 'peptide_protocol_details' )
		) {
			// Vial size variants — stored as JSON array of {label, post_id} objects.
			$labels   = isset( $_POST['pd_vial_labels'] )   ? (array) $_POST['pd_vial_labels']   : array();
			$post_ids = isset( $_POST['pd_vial_post_ids'] ) ? (array) $_POST['pd_vial_post_ids'] : array();
			$variants = array();
			$count    = max( count( $labels ), count( $post_ids ) );
			for ( $i = 0; $i < $count; $i++ ) {
				$label   = isset( $labels[ $i ] ) ? sanitize_text_field( wp_unslash( $labels[ $i ] ) ) : '';
				$pid_val = isset( $post_ids[ $i ] ) ? absint( $post_ids[ $i ] ) : 0;
				if ( $label !== '' ) {
					$variants[] = array(
						'label'   => $label,
						'post_id' => $pid_val,
					);
				}
			}
			update_post_meta( $post_id, self::META_VIAL_SIZE, wp_json_encode( $variants ) );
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
