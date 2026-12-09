<?php
/**
 * Halaman 404: alamat tidak ditemukan.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-section fc-404">
	<div class="fc-container">
		<p class="fc-404__code" aria-hidden="true">404</p>
		<h1 class="fc-404__title"><?php esc_html_e( 'Halaman tidak ditemukan', 'fresh-consultant' ); ?></h1>
		<p class="fc-404__text"><?php esc_html_e( 'Alamat yang Anda buka tidak ada atau sudah dipindahkan. Silakan kembali ke beranda atau cari pelatihan di bawah ini.', 'fresh-consultant' ); ?></p>
		<p class="fc-404__actions">
			<a class="fc-btn fc-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kembali ke Beranda', 'fresh-consultant' ); ?></a>
		</p>
		<div class="fc-404__search">
			<h2><?php esc_html_e( 'Cari pelatihan', 'fresh-consultant' ); ?></h2>
			<?php get_search_form(); ?>
		</div>
	</div>
</section>

<?php
get_footer();
