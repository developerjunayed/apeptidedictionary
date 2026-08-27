<?php
/**
 * AJAX handler for the Protocol Archive page.
 *
 * Accepts filter/sort/page params, runs a scoped WP_Query, and returns
 * rendered card + table HTML so the client can hot-swap the results area
 * without a full page reload.
 *
 * @package Peptide_Dictionary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ── Localise data for the frontend ──────────────────────────────────────── */

add_action( 'wp_enqueue_scripts', 'pd_archive_localize_script' );

function pd_archive_localize_script() {
	if ( ! is_post_type_archive( array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' ) ) ) {
		return;
	}

	// Ensure the main theme script handle exists before we attach inline data.
	wp_add_inline_script(
		'peptide-dictionary-navigation',
		'var pdArchive = ' . wp_json_encode( array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'pd_archive_nonce' ),
			'perPage' => max( 1, absint( Peptide_Settings::get( 'protocols_per_page', 12 ) ) ),
		) ) . ';',
		'before'
	);
}

/* ── Register AJAX actions ────────────────────────────────────────────────── */

add_action( 'wp_ajax_pd_protocol_archive',        'pd_protocol_archive_ajax' );
add_action( 'wp_ajax_nopriv_pd_protocol_archive', 'pd_protocol_archive_ajax' );

function pd_protocol_archive_ajax() {
	check_ajax_referer( 'pd_archive_nonce', 'nonce' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$search   = sanitize_text_field( wp_unslash( $_POST['search']   ?? '' ) );
	$category = sanitize_key(        wp_unslash( $_POST['category'] ?? 'all' ) );
	$type     = sanitize_key(        wp_unslash( $_POST['type']     ?? 'all' ) );
	$sort     = sanitize_key(        wp_unslash( $_POST['sort']     ?? 'name' ) );
	$page     = max( 1, absint(      wp_unslash( $_POST['page']     ?? 1 ) ) );
	// phpcs:enable

	$per_page   = max( 1, absint( Peptide_Settings::get( 'protocols_per_page', 12 ) ) );
	$query_args = pd_archive_build_query_args( $search, $category, $type, $sort, $page, $per_page );
	$query      = new WP_Query( $query_args );

	$posts_data  = pd_archive_collect_posts( $query );
	$found       = (int) $query->found_posts;
	$total_pages = (int) $query->max_num_pages;
	$page_start  = $found > 0 ? ( $page - 1 ) * $per_page + 1 : 0;
	$page_end    = min( $page * $per_page, $found );

	wp_send_json_success( array(
		'grid_html'   => pd_archive_render_grid( $posts_data ),
		'table_html'  => pd_archive_render_table( $posts_data ),
		'found'       => $found,
		'total_pages' => $total_pages,
		'page_start'  => $page_start,
		'page_end'    => $page_end,
	) );
}

/* ── Shared query builder ─────────────────────────────────────────────────── */

function pd_archive_build_query_args( $search, $category, $type, $sort, $page, $per_page ) {
	$all_types = array( 'peptide_protocol', 'peptide_blend', 'peptide_stack' );

	$post_types = ( $type !== 'all' && in_array( $type, $all_types, true ) )
		? array( $type )
		: $all_types;

	$orderby     = 'title';
	$order       = 'ASC';
	$meta_q      = array();

	switch ( $sort ) {
		case 'newest':
			$orderby = 'date';
			$order   = 'DESC';
			break;
		case 'type':
			$orderby = 'type';
			$order   = 'ASC';
			break;
		case 'featured':
			$meta_q  = array(
				'relation'  => 'OR',
				'has_badge' => array( 'key' => '_protocol_badges', 'compare' => 'EXISTS' ),
				'no_badge'  => array( 'key' => '_protocol_badges', 'compare' => 'NOT EXISTS' ),
			);
			$orderby = array( 'has_badge' => 'DESC', 'title' => 'ASC' );
			$order   = 'DESC';
			break;
	}

	$args = array(
		'post_type'      => $post_types,
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $page,
		'orderby'        => $orderby,
		'order'          => $order,
		'no_found_rows'  => false,
	);

	if ( $search ) {
		$args['s'] = $search;
	}

	if ( $category !== 'all' ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'peptide_category',
				'field'    => 'slug',
				'terms'    => $category,
			),
		);
	}

	if ( ! empty( $meta_q ) ) {
		$args['meta_query'] = $meta_q; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	return $args;
}

/* ── Collect post data from a WP_Query result ─────────────────────────────── */

function pd_archive_collect_posts( WP_Query $query ) {
	$type_labels = array(
		'peptide_protocol' => 'Single Protocol',
		'peptide_blend'    => 'Blend',
		'peptide_stack'    => 'Stack',
	);

	$posts_data = array();

	if ( ! $query->have_posts() ) {
		return $posts_data;
	}

	while ( $query->have_posts() ) {
		$query->the_post();
		$pid        = get_the_ID();
		$post_type  = get_post_type();

		// Parse vial size variants — new format: [{label, post_id}, ...].
		// Falls back to legacy _vial_size key for backward compat.
		$vial_raw = get_post_meta( $pid, '_vial_sizes', true );
		if ( empty( $vial_raw ) ) {
			$vial_raw = get_post_meta( $pid, '_vial_size', true );
		}
		$vial_sizes = array();
		if ( ! empty( $vial_raw ) ) {
			$decoded = json_decode( $vial_raw, true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $item ) {
					if ( is_array( $item ) && isset( $item['label'] ) ) {
						// New format.
						$vial_sizes[] = array(
							'label'   => (string) $item['label'],
							'post_id' => absint( $item['post_id'] ?? 0 ),
						);
					} elseif ( is_string( $item ) && $item !== '' ) {
						// Legacy plain-string format.
						$vial_sizes[] = array( 'label' => trim( $item ), 'post_id' => 0 );
					}
				}
			} elseif ( is_string( $vial_raw ) && $vial_raw !== '' ) {
				$vial_sizes[] = array( 'label' => trim( $vial_raw ), 'post_id' => 0 );
			}
		}

		$badges_raw = get_post_meta( $pid, '_protocol_badges', true );
		$badges     = $badges_raw
			? array_values( array_filter( array_map( 'trim', explode( ',', $badges_raw ) ) ) )
			: array();

		$terms     = get_the_terms( $pid, 'peptide_category' );
		$cat_label = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';

		$type_label = $type_labels[ $post_type ] ?? 'Protocol';
		$dosage     = pd_archive_extract_dosage( $pid );

		$vial_parts = function_exists( 'pd_split_vial_variants' )
			? pd_split_vial_variants( $vial_sizes )
			: array(
				'composition' => $vial_sizes[0]['label'] ?? '',
				'sizes'       => $vial_sizes,
			);

		$posts_data[] = array(
			'id'          => $pid,
			'title'       => get_the_title(),
			'permalink'   => get_permalink(),
			'type_label'  => $type_label,
			'cat_label'   => $cat_label,
			'vial_size'   => $vial_parts['composition'] ?: ( $vial_sizes ? implode( ', ', array_column( $vial_sizes, 'label' ) ) : '' ),
			'vial_sizes'  => $vial_parts['sizes'],
			'vial_parts'  => $vial_parts,
			'badges'      => $badges,
			'featured'    => ! empty( $badges ),
			'dose'        => $dosage['dose']       ?? '',
			'frequency'   => $dosage['frequency']  ?? '',
			'half_life'   => $dosage['half_life']  ?? '',
		);
	}

	wp_reset_postdata();

	return $posts_data;
}

/* ── Dosage extractor (shared with archive template) ─────────────────────── */

function pd_archive_extract_dosage( $post_id ) {
	$raw = get_post_meta( $post_id, '_protocol_sections', true );
	if ( ! $raw ) {
		return array();
	}
	$sections = json_decode( wp_unslash( $raw ), true );
	if ( ! is_array( $sections ) ) {
		return array();
	}
	foreach ( $sections as $s ) {
		if ( ! isset( $s['type'] ) ) {
			continue;
		}
		if ( in_array( $s['type'], array( 'dosage_table', 'reconstitution_guide' ), true ) ) {
			return array(
				'dose'      => isset( $s['dose'] )       ? trim( (string) $s['dose'] )       : '',
				'frequency' => isset( $s['frequency'] )  ? trim( (string) $s['frequency'] )  : '',
				'half_life' => isset( $s['half_life'] )  ? trim( (string) $s['half_life'] )  : '',
			);
		}
	}
	foreach ( $sections as $s ) {
		if ( isset( $s['type'] ) && 'titration_phases' === $s['type'] && ! empty( $s['rows'] ) ) {
			$first = reset( $s['rows'] );
			return array(
				'dose'      => isset( $first['dose'] )      ? trim( (string) $first['dose'] )      : '',
				'frequency' => isset( $first['frequency'] ) ? trim( (string) $first['frequency'] ) : '',
				'half_life' => '',
			);
		}
	}
	return array();
}

/* ── HTML renderers ───────────────────────────────────────────────────────── */

function pd_archive_render_grid( array $posts ) {
	if ( empty( $posts ) ) {
		return '';
	}
	$calc_url = PD_Theme_Pages::calculator_permalink();
	ob_start();
	foreach ( $posts as $p ) :
		$cat = $p['cat_label'] ?: $p['type_label'];
		?>
		<div class="bg-white rounded-2xl border border-slate-200/90 p-6 hover:shadow-xl hover:border-brand-300 transition-all flex flex-col justify-between group">
			<div>
				<div class="flex justify-between items-start mb-3">
					<div class="flex items-center gap-1.5 flex-wrap">
						<span class="px-2.5 py-1 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-brand-50 text-brand-700 border border-brand-200">
							<?php echo esc_html( $cat ); ?>
						</span>
						<?php if ( $p['cat_label'] && $p['cat_label'] !== $p['type_label'] ) : ?>
						<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500">
							<?php echo esc_html( $p['type_label'] ); ?>
						</span>
						<?php endif; ?>
					</div>
					<?php if ( $p['featured'] ) : ?>
					<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200 shrink-0 ml-2">★ Featured</span>
					<?php endif; ?>
				</div>

				<h2 class="text-lg font-bold text-slate-900 group-hover:text-brand-600 transition-colors mb-0.5 leading-snug">
					<a href="<?php echo esc_url( $p['permalink'] ); ?>" class="hover:text-brand-600 transition-colors" style="color:inherit;text-decoration:none;">
						<?php echo esc_html( $p['title'] ); ?>
					</a>
				</h2>

			<div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-100 text-xs mb-4 mt-4">
			<div>
				<span class="text-[10px] uppercase text-slate-400 font-bold block mb-0.5">
					<?php
					$comp = $p['vial_parts']['composition'] ?? ( $p['vial_size'] ?? '' );
					echo ( $comp && function_exists( 'pd_vial_label_is_size' ) && ! pd_vial_label_is_size( $comp ) )
						? esc_html__( 'Composition', 'peptide-dictionary' )
						: esc_html__( 'Vial Size', 'peptide-dictionary' );
					?>
				</span>
				<span class="font-mono font-bold text-slate-800 leading-snug">
					<?php echo $comp ? esc_html( $comp ) : '—'; ?>
				</span>
			</div>
					<div>
						<span class="text-[10px] uppercase text-slate-400 font-bold block">Frequency</span>
						<span class="font-medium text-slate-700"><?php echo esc_html( $p['frequency'] ?: '—' ); ?></span>
					</div>
					<div class="mt-1">
						<span class="text-[10px] uppercase text-slate-400 font-bold block">Ref. Dose</span>
						<span class="font-mono text-slate-700"><?php echo esc_html( $p['dose'] ?: '—' ); ?></span>
					</div>
					<div class="mt-1">
						<span class="text-[10px] uppercase text-slate-400 font-bold block">Half-Life</span>
						<span class="font-medium text-slate-700"><?php echo esc_html( $p['half_life'] ?: '—' ); ?></span>
					</div>
				</div>

				<?php if ( $p['badges'] ) : ?>
				<div class="flex flex-wrap gap-1.5 mb-3">
					<?php foreach ( $p['badges'] as $badge ) : ?>
					<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-500/10 text-brand-700 border border-brand-500/20">
						<?php echo esc_html( $badge ); ?>
					</span>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>

		<div class="pt-4 border-t border-slate-100">
			<?php
			$size_pills = $p['vial_parts']['sizes'] ?? ( $p['vial_sizes'] ?? array() );
			if ( count( $size_pills ) > 1 ) :
			?>
			<div>
				<span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block mb-1.5">Available Sizes</span>
				<div class="flex flex-wrap gap-1.5">
					<?php foreach ( $size_pills as $variant ) :
						$card_url = ( ! empty( $variant['post_id'] ) )
							? get_permalink( (int) $variant['post_id'] )
							: $p['permalink'];
						if ( ! $card_url ) { $card_url = $p['permalink']; }
					?>
					<a href="<?php echo esc_url( $card_url ); ?>"
					   class="pd-size-pill inline-flex items-center max-w-full px-3 py-1.5 rounded-lg text-[11px] font-bold bg-brand-600 hover:bg-brand-700 text-white border-0 transition-all font-mono shadow-sm"
					   style="color:#fff!important;white-space:normal!important;word-break:break-word;">
						<?php echo esc_html( $variant['label'] ); ?>
					</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php else : ?>
			<a href="<?php echo esc_url( $p['permalink'] ); ?>"
			   class="w-full py-2.5 px-3 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all flex items-center justify-center" style="color:#fff!important;">
				<i data-lucide="link-2" class="w-3.5 h-3.5 mr-1.5" aria-hidden="true"></i>
				View Protocol
			</a>
			<?php endif; ?>
		</div>
		</div>
		<?php
	endforeach;
	return ob_get_clean();
}

function pd_archive_render_table( array $posts ) {
	if ( empty( $posts ) ) {
		return '';
	}
	ob_start();
	foreach ( $posts as $p ) :
		$cat = $p['cat_label'] ?: $p['type_label'];
		?>
		<tr class="hover:bg-slate-50/80 transition-colors">
			<td class="p-4">
				<div class="font-bold text-slate-900 text-sm leading-snug"><?php echo esc_html( $p['title'] ); ?></div>
				<?php if ( $p['featured'] ) : ?>
				<div class="mt-1">
					<span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-50 text-amber-700 border border-amber-200">★ Featured</span>
				</div>
				<?php endif; ?>
			</td>
			<td class="p-4">
				<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200 block w-fit mb-1">
					<?php echo esc_html( $cat ); ?>
				</span>
				<span class="text-[10px] text-slate-400"><?php echo esc_html( $p['type_label'] ); ?></span>
			</td>
		<td class="p-4">
	<?php
	$size_pills = $p['vial_parts']['sizes'] ?? ( $p['vial_sizes'] ?? array() );
	$comp       = $p['vial_parts']['composition'] ?? '';
	if ( count( $size_pills ) > 1 ) :
	?>
	<div class="flex flex-wrap gap-1">
		<?php foreach ( $size_pills as $variant ) :
			$btn_url = ( ! empty( $variant['post_id'] ) )
				? get_permalink( (int) $variant['post_id'] )
				: $p['permalink'];
			if ( ! $btn_url ) {
				$btn_url = $p['permalink'];
			}
		?>
		<a href="<?php echo esc_url( $btn_url ); ?>"
		   class="pd-size-pill inline-flex items-center max-w-full px-2 py-1 rounded-md text-[10px] font-bold bg-brand-600 hover:bg-brand-700 text-white border-0 transition-colors font-mono shadow-sm"
		   style="color:#fff!important;white-space:normal!important;word-break:break-word;">
			<?php echo esc_html( $variant['label'] ); ?>
		</a>
		<?php endforeach; ?>
	</div>
	<?php elseif ( count( $size_pills ) === 1 ) : ?>
	<span class="font-mono font-bold text-slate-800"><?php echo esc_html( $size_pills[0]['label'] ); ?></span>
	<?php elseif ( $comp ) : ?>
	<span class="font-mono font-bold text-slate-800 text-xs leading-snug"><?php echo esc_html( $comp ); ?></span>
	<?php else : ?>
	<span class="font-mono font-bold text-slate-800">—</span>
	<?php endif; ?>
	</td>
			<td class="p-4 font-mono font-bold text-slate-800"><?php echo esc_html( $p['dose'] ?: '—' ); ?></td>
			<td class="p-4 text-slate-600 font-medium"><?php echo esc_html( $p['frequency'] ?: '—' ); ?></td>
			<td class="p-4 font-mono text-slate-600"><?php echo esc_html( $p['half_life'] ?: '—' ); ?></td>
			<td class="p-4 text-right whitespace-nowrap">
				<a href="<?php echo esc_url( $p['permalink'] ); ?>"
				   class="px-3 py-1.5 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-lg transition-all inline-block">
					View
				</a>
			</td>
		</tr>
		<?php
	endforeach;
	return ob_get_clean();
}
