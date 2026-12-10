<?php
/**
 * Template fallback: daftar artikel blog.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-section">
	<div class="fc-container">
		<h1 class="fc-section__title"><?php esc_html_e( 'Artikel Terbaru', 'fresh-consultant' ); ?></h1>

		<?php if ( have_posts() ) : ?>
			<div class="fc-post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card-post' );
				endwhile;
				?>
			</div>

			<?php fresh_post_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Belum ada artikel yang diterbitkan.', 'fresh-consultant' ); ?> <a href="<?php echo esc_url( get_post_type_archive_link( 'pelatihan' ) ); ?>"><?php esc_html_e( 'Lihat katalog pelatihan', 'fresh-consultant' ); ?></a></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
