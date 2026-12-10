<?php
/**
 * Halaman depan: katalog pelatihan sesuai desain 1.1.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-hero">
	<img class="fc-hero__bg" src="<?php echo esc_url( FRESH_URI . '/assets/img/hero-pelatihan.webp' ); ?>" srcset="<?php echo esc_url( FRESH_URI . '/assets/img/hero-pelatihan-768.webp' ); ?> 768w, <?php echo esc_url( FRESH_URI . '/assets/img/hero-pelatihan.webp' ); ?> 1100w" sizes="100vw" width="1100" height="774" loading="eager" fetchpriority="high" alt="">
	<?php
	get_template_part( 'template-parts/hero', null, array(
		'kicker' => __( 'Program Pelatihan', 'fresh-consultant' ),
		'title'  => __( 'Kembangkan Kompetensi, Siapkan Diri untuk Tantangan Profesional', 'fresh-consultant' ),
	) );
	?>
</section>

<?php get_template_part( 'template-parts/filter-bar' ); ?>

<?php
$paged_s = isset( $_GET['paged'] ) ? max( 1, min( 50, absint( $_GET['paged'] ) ) ) : 1;
$paged_n = isset( $_GET['paged_n'] ) ? max( 1, min( 50, absint( $_GET['paged_n'] ) ) ) : 1;

get_template_part( 'template-parts/katalog-sections', null, array(
	'paged_s' => $paged_s,
	'paged_n' => $paged_n,
) );

get_footer();
