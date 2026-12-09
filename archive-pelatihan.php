<?php
/**
 * Arsip pelatihan: memakai layout katalog yang sama.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-hero fc-hero--compact">
	<div class="fc-container fc-hero__inner">
		<p class="fc-hero__kicker"><?php esc_html_e( 'Program Pelatihan', 'fresh-consultant' ); ?></p>
		<h1 class="fc-hero__title"><?php esc_html_e( 'Kembangkan Kompetensi, Siapkan Diri untuk Tantangan Profesional', 'fresh-consultant' ); ?></h1>
	</div>
</section>

<?php get_template_part( 'template-parts/filter-bar' ); ?>

<section class="fc-section" id="sertifikasi" data-section="s">
	<div class="fc-container">
		<h2 class="fc-section__title"><?php esc_html_e( 'Sertifikasi', 'fresh-consultant' ); ?></h2>
		<?php fresh_render_section( 's', 1, max( 1, (int) get_query_var( 'paged' ) ) ); ?>
	</div>
</section>

<section class="fc-section fc-section--soft" id="non-sertifikasi" data-section="n">
	<div class="fc-container">
		<h2 class="fc-section__title"><?php esc_html_e( 'Non Sertifikasi', 'fresh-consultant' ); ?></h2>
		<?php fresh_render_section( 'n', 0, max( 1, (int) get_query_var( 'paged' ) ) ); ?>
	</div>
</section>

<?php
get_footer();
