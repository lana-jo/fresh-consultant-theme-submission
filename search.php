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
					?>
					<article <?php post_class( 'fc-post-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?>
							<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'fc-card' ); ?></a>
						<?php endif; ?>
						<div class="fc-post-card__body">
							<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
							<a class="fc-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Baca selengkapnya', 'fresh-consultant' ); ?></a>
						</div>
					</article>
					<?php
				endwhile;
				?>
			</div>

			<nav class="fc-pagination" aria-label="<?php esc_attr_e( 'Navigasi halaman', 'fresh-consultant' ); ?>">
				<?php
				the_posts_pagination( array(
					'mid_size'  => 2,
					'prev_text' => '&lsaquo;',
					'next_text' => '&rsaquo;',
				) );
				?>
			</nav>
		<?php else : ?>
			<p><?php esc_html_e( 'Tidak ada hasil untuk kata kunci ini. Coba kata kunci lain yang lebih umum.', 'fresh-consultant' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
