<?php
/**
 * Custom template tags for this theme
 *
 * Eventually, some of the functionality here could be replaced by core features.
 *
 * @package Peptide_Dictionary
 */

if ( ! function_exists( 'peptide_dictionary_posted_on' ) ) :
	/**
	 * Prints HTML with meta information for the current post-date/time.
	 */
	function peptide_dictionary_posted_on() {
		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
		}

		$time_string = sprintf(
			$time_string,
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_html( get_the_date() ),
			esc_attr( get_the_modified_date( DATE_W3C ) ),
			esc_html( get_the_modified_date() )
		);

		$posted_on = sprintf(
			/* translators: %s: post date. */
			esc_html_x( 'Posted on %s', 'post date', 'peptide-dictionary' ),
			'<a href="' . esc_url( get_permalink() ) . '" rel="bookmark">' . $time_string . '</a>'
		);

		echo '<span class="posted-on">' . $posted_on . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
endif;

if ( ! function_exists( 'peptide_dictionary_posted_by' ) ) :
	/**
	 * Prints HTML with meta information for the current author.
	 */
	function peptide_dictionary_posted_by() {
		$byline = sprintf(
			/* translators: %s: post author. */
			esc_html_x( 'by %s', 'post author', 'peptide-dictionary' ),
			'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
		);

		echo '<span class="byline"> ' . $byline . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	}
endif;

if ( ! function_exists( 'peptide_dictionary_entry_footer' ) ) :
	/**
	 * Prints HTML with meta information for the categories, tags and comments.
	 */
	function peptide_dictionary_entry_footer() {
		// Hide category and tag text for pages.
		if ( 'post' === get_post_type() ) {
			/* translators: used between list items, there is a space after the comma */
			$categories_list = get_the_category_list( esc_html__( ', ', 'peptide-dictionary' ) );
			if ( $categories_list ) {
				/* translators: 1: list of categories. */
				printf( '<span class="cat-links">' . esc_html__( 'Posted in %1$s', 'peptide-dictionary' ) . '</span>', $categories_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			/* translators: used between list items, there is a space after the comma */
			$tags_list = get_the_tag_list( '', esc_html_x( ', ', 'list item separator', 'peptide-dictionary' ) );
			if ( $tags_list ) {
				/* translators: 1: list of tags. */
				printf( '<span class="tags-links">' . esc_html__( 'Tagged %1$s', 'peptide-dictionary' ) . '</span>', $tags_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		if ( ! is_single() && ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
			echo '<span class="comments-link">';
			comments_popup_link(
				sprintf(
					wp_kses(
						/* translators: %s: post title */
						__( 'Leave a Comment<span class="screen-reader-text"> on %s</span>', 'peptide-dictionary' ),
						array(
							'span' => array(
								'class' => array(),
							),
						)
					),
					wp_kses_post( get_the_title() )
				)
			);
			echo '</span>';
		}

		edit_post_link(
			sprintf(
				wp_kses(
					/* translators: %s: Name of current post. Only visible to screen readers */
					__( 'Edit <span class="screen-reader-text">%s</span>', 'peptide-dictionary' ),
					array(
						'span' => array(
							'class' => array(),
						),
					)
				),
				wp_kses_post( get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
	}
endif;

if ( ! function_exists( 'peptide_dictionary_post_thumbnail' ) ) :
	/**
	 * Displays an optional post thumbnail.
	 *
	 * Wraps the post thumbnail in an anchor element on index views, or a div
	 * element when on single views.
	 */
	function peptide_dictionary_post_thumbnail() {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) :
			?>

			<div class="post-thumbnail">
				<?php the_post_thumbnail(); ?>
			</div><!-- .post-thumbnail -->

		<?php else : ?>

			<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php
					the_post_thumbnail(
						'post-thumbnail',
						array(
							'alt' => the_title_attribute(
								array(
									'echo' => false,
								)
							),
						)
					);
				?>
			</a>

			<?php
		endif; // End is_singular().
	}
endif;

if ( ! function_exists( 'wp_body_open' ) ) :
	/**
	 * Shim for sites older than 5.2.
	 *
	 * @link https://core.trac.wordpress.org/ticket/12563
	 */
	function wp_body_open() {
		do_action( 'wp_body_open' );
	}
endif;

/**
 * Renders a post card thumbnail, or a branded placeholder when none exists.
 *
 * @param string $size    Image size. Default medium_large.
 * @param string $classes Extra CSS classes for the real thumbnail img.
 * @param string $icon    Lucide icon name for the placeholder. Default image.
 */
function pd_post_card_thumbnail( string $size = 'medium_large', string $classes = '', string $icon = 'image' ): void {
	$img_class = trim( 'w-full h-full object-cover ' . $classes );
	?>
	<a href="<?php the_permalink(); ?>"
	   class="pd-card-thumb block aspect-video overflow-hidden bg-slate-100"
	   tabindex="-1"
	   aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( $size, array( 'class' => $img_class ) ); ?>
		<?php else : ?>
			<span class="pd-card-thumb-placeholder flex h-full w-full items-center justify-center bg-gradient-to-br from-slate-100 via-brand-50 to-emerald-50">
				<span class="flex flex-col items-center gap-2 text-brand-400/80">
					<i data-lucide="<?php echo esc_attr( $icon ); ?>" class="w-10 h-10" aria-hidden="true"></i>
					<span class="text-[10px] font-bold uppercase tracking-widest text-brand-500/70"><?php esc_html_e( 'No image', 'peptide-dictionary' ); ?></span>
				</span>
			</span>
		<?php endif; ?>
	</a>
	<?php
}

/**
 * Whether a vial meta label looks like a short size (e.g. "5 mg") vs a stack composition.
 *
 * Composition strings like "AOD 5mg + Tesamorelin 2mg + …" should not be rendered as size pills.
 *
 * @param string $label Raw vial / size label.
 */
function pd_vial_label_is_size( string $label ): bool {
	$label = trim( $label );
	if ( '' === $label ) {
		return false;
	}
	if ( strlen( $label ) > 28 ) {
		return false;
	}
	// Compound stacks: "Name 5mg + Other 2mg"
	if ( preg_match( '/[A-Za-z]{3,}.*\+.*[A-Za-z]{3,}/', $label ) ) {
		return false;
	}
	// Remove digits, punctuation, and unit tokens; leftover letters = compound names.
	$stripped = preg_replace(
		'/\d+|[\s.\+\-\/,()%]+|\b(?:mg|mcg|µg|ug|g|ml|iu|units?)\b/iu',
		'',
		$label
	);
	return strlen( (string) $stripped ) <= 2;
}

/**
 * Split vial variants into composition labels vs short available sizes.
 *
 * @param array<int, array{label?:string,post_id?:int}|string> $variants Parsed vial variants.
 * @return array{composition:string,sizes:array<int,array{label:string,post_id:int}>}
 */
function pd_split_vial_variants( array $variants ): array {
	$composition = '';
	$sizes       = array();

	foreach ( $variants as $variant ) {
		if ( is_string( $variant ) ) {
			$variant = array( 'label' => $variant, 'post_id' => 0 );
		}
		$label = trim( (string) ( $variant['label'] ?? '' ) );
		if ( '' === $label ) {
			continue;
		}
		$item = array(
			'label'   => $label,
			'post_id' => absint( $variant['post_id'] ?? 0 ),
		);
		if ( pd_vial_label_is_size( $label ) ) {
			$sizes[] = $item;
		} elseif ( '' === $composition ) {
			$composition = $label;
		}
	}

	// Single short size with no separate composition — still show under Vial.
	if ( '' === $composition && count( $sizes ) === 1 ) {
		$composition = $sizes[0]['label'];
	}

	return array(
		'composition' => $composition,
		'sizes'       => $sizes,
	);
}

