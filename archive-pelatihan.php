<?php
/**
 * Arsip pelatihan: memakai layout katalog yang sama.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-hero fc-hero--compact">
	<?php
	get_template_part( 'template-parts/hero', null, array(
		'kicker' => __( 'Program Pelatihan', 'fresh-consultant' ),
		'title'  => __( 'Kembangkan Kompetensi, Siapkan Diri untuk Tantangan Profesional', 'fresh-consultant' ),
	) );
	?>
</section>

<?php get_template_part( 'template-parts/filter-bar' ); ?>

<?php
$paged_s = max( 1, min( 50, absint( get_query_var( 'paged' ) ) ) );
$paged_n = max( 1, min( 50, absint( get_query_var( 'paged_n' ) ) ) );

get_template_part( 'template-parts/katalog-sections', null, array(
	'paged_s' => $paged_s,
	'paged_n' => $paged_n,
) );

get_footer();
