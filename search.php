<?php
/**
 * Halaman hasil pencarian.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-section">
	<div class="fc-container">
		<h1 class="fc-section__title"><?php printf( esc_html__( 'Hasil pencarian untuk "%s"', 'fresh-consultant' ), esc_html( get_search_query( false ) ) ); ?></h1>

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
			<p><?php esc_html_e( 'Tidak ada hasil untuk kata kunci ini. Coba kata kunci lain yang lebih umum.', 'fresh-consultant' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
