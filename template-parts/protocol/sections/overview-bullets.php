<?php
/**
 * Section: Overview + Bullets (Dosage Chart)
 *
 * Renders the opening dosage-chart block. On the first section (index 0), the
 * post's featured image (vial photo) floats to the right — matching the reference
 * design at peptidedosages.com.
 *
 * Fields:
 *   title               – section heading
 *   intro               – opening paragraph (rich HTML)
 *   bullets             – array of bullet strings
 *   body_text           – second paragraph with inline citations (rich HTML)
 *   research_label      – callout label, e.g. "Related research:"
 *   research_body       – callout paragraph with linked peptide names (rich HTML)
 *   research_disclaimer – small italic disclaimer after the callout
 *
 * @package Peptide_Dictionary
 *
 * @var array  $section  Current section data.
 * @var string $anchor   CSS anchor ID.
 * @var int    $index    Zero-based section index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$section    = get_query_var( 'peptide_section', array() );
$anchor     = get_query_var( 'peptide_section_anchor', 'overview' );
$index      = (int) get_query_var( 'peptide_section_index', 0 );

$title              = ! empty( $section['title'] )              ? $section['title']              : '';
$intro              = ! empty( $section['intro'] )              ? $section['intro']              : '';
$bullets            = ! empty( $section['bullets'] )            ? (array) $section['bullets']    : array();
$body_text          = ! empty( $section['body_text'] )          ? $section['body_text']          : '';
$research_label     = ! empty( $section['research_label'] )     ? $section['research_label']     : '';
$research_body      = ! empty( $section['research_body'] )      ? $section['research_body']      : '';
$research_disclaimer= ! empty( $section['research_disclaimer'] )? $section['research_disclaimer']: '';

$show_vial_image = ( 0 === $index ) && has_post_thumbnail();
?>
<section id="<?php echo esc_attr( $anchor ); ?>" class="pd-section scroll-mt-24">

	<?php if ( $show_vial_image ) : ?>
	<!-- Two-column layout: text left, vial image right -->
	<div class="flex flex-col sm:flex-row gap-6 sm:gap-8 items-start">
		<div class="flex-1 min-w-0">
	<?php endif; ?>

	<!-- Section Heading -->
	<?php Peptide_Section_Renderer::section_heading( $section, $anchor, 'table' ); ?>

	<!-- Opening Paragraph -->
	<?php if ( $intro ) : ?>
		<div class="text-sm leading-relaxed text-slate-700 mt-4">
			<?php echo wp_kses_post( $intro ); ?>
		</div>
	<?php endif; ?>

	<!-- Bullet List -->
	<?php if ( ! empty( $bullets ) ) : ?>
		<ul class="mt-4 space-y-2">
			<?php foreach ( $bullets as $item ) :
				// Render the part before the first colon as bold.
				$parts = explode( ':', $item, 2 );
				$label = isset( $parts[1] ) ? trim( $parts[0] ) : '';
				$rest  = isset( $parts[1] ) ? trim( $parts[1] ) : $item;
			?>
			<li class="flex items-start gap-2 text-sm text-slate-700">
				<span class="mt-0.5 flex-shrink-0 w-1.5 h-1.5 rounded-full bg-brand-500 mt-1.5"></span>
				<span>
					<?php if ( $label ) : ?>
						<strong class="font-semibold text-slate-900"><?php echo esc_html( $label ); ?>:</strong>
					<?php endif; ?>
					<?php echo esc_html( $rest ); ?>
				</span>
			</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $show_vial_image ) : ?>
		</div><!-- /text column -->
		<!-- Vial / product image -->
		<div class="flex-shrink-0 w-full sm:w-44 md:w-52 mt-4 sm:mt-8">
			<?php the_post_thumbnail( 'medium', array(
				'class'   => 'rounded-2xl shadow-md w-full h-auto object-contain',
				'loading' => 'eager',
				'alt'     => esc_attr( get_the_title() ),
			) ); ?>
		</div>
	</div><!-- /flex row -->
	<?php endif; ?>

	<!-- Body Paragraph (inline citations, links) -->
	<?php if ( $body_text ) : ?>
		<div class="mt-5 text-sm leading-relaxed text-slate-700">
			<?php echo wp_kses_post( $body_text ); ?>
		</div>
	<?php endif; ?>

	<!-- Related Research Callout Box -->
	<?php if ( $research_body ) : ?>
		<div class="mt-6 rounded-xl border border-brand-200 bg-brand-50/50 px-5 py-4">
			<p class="text-sm text-slate-700 leading-relaxed">
				<?php if ( $research_label ) : ?>
					<strong class="font-bold text-slate-900"><?php echo esc_html( $research_label ); ?></strong>
				<?php endif; ?>
				<?php echo wp_kses_post( $research_body ); ?>
			</p>
			<?php if ( $research_disclaimer ) : ?>
				<p class="mt-2 text-xs text-slate-500 italic"><?php echo esc_html( $research_disclaimer ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

</section>
