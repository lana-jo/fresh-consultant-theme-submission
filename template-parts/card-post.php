<?php
/**
 * Kartu artikel reusable untuk daftar blog dan hasil pencarian.
 *
 * Dipakai di dalam Loop (the_post() sudah dipanggil pemanggil).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article <?php post_class( 'fc-post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'fc-card' ); ?></a>
	<?php endif; ?>
	<div class="fc-post-card__body">
		<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>
		<p><?php echo esc_html( get_the_excerpt() ); ?></p>
		<a class="fc-link" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Baca artikel: %s', 'fresh-consultant' ), get_the_title() ) ); ?>"><?php esc_html_e( 'Baca selengkapnya', 'fresh-consultant' ); ?></a>
	</div>
</article>
