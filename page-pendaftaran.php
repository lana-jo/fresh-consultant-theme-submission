<?php
/**
 * Halaman pendaftaran bertahap (wizard) sesuai desain 1.3.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-wizard-section">
	<div class="fc-container">
		<div class="fc-wizard">
			<div class="fc-wizard__side">
				<h1><?php esc_html_e( 'Pendaftaran Pelatihan', 'fresh-consultant' ); ?></h1>
				<p><?php esc_html_e( 'Lengkapi data secara bertahap', 'fresh-consultant' ); ?></p>
				<img src="<?php echo esc_url( FRESH_URI . '/assets/img/hero-pelatihan-768.webp' ); ?>" width="768" height="540" alt="" loading="lazy">
			</div>
			<div class="fc-wizard__body">
				<h2><?php esc_html_e( 'Daftarkan kebutuhan pelatihan Anda', 'fresh-consultant' ); ?></h2>

				<div class="fc-progress" data-progress>
					<span class="fc-progress__segment is-done" data-segment="1"></span>
					<span class="fc-progress__segment" data-segment="2"></span>
					<span class="fc-progress__segment" data-segment="3"></span>
				</div>
				<div class="fc-progress__meta" aria-live="polite">
					<span data-progress-label><?php esc_html_e( 'Langkah 1 dari 3', 'fresh-consultant' ); ?></span>
					<span data-progress-step><?php esc_html_e( 'Kebutuhan Pelatihan', 'fresh-consultant' ); ?></span>
				</div>

				<?php get_template_part( 'template-parts/wizard-form' ); ?>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
