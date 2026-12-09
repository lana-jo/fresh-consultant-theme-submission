<?php
/**
 * Kartu pelatihan reusable (dipakai grid, AJAX, dan related).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$meta     = fresh_pelatihan_meta();
$terms    = get_the_terms( get_the_ID(), 'fc_kategori' );
$kategori = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
$tanggal  = fresh_date_range( get_the_ID() );
?>
<article class="fc-card">
	<a class="fc-card__thumb" href="<?php the_permalink(); ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'fc-card', array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<img src="<?php echo esc_url( FRESH_URI . '/assets/img/thumb-pelatihan.jpg' ); ?>" alt="" loading="lazy">
		<?php endif; ?>
	</a>
	<span class="fc-badge"><?php echo esc_html( $meta['metode'] ); ?></span>
	<div class="fc-card__body">
		<h3 class="fc-card__title">
			<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a>
		</h3>
		<?php if ( $kategori || $meta['lokasi'] ) : ?>
			<p class="fc-card__meta">
				<?php
				echo esc_html( $kategori );
				if ( $kategori && $meta['lokasi'] ) {
					echo ' | ';
				}
				echo esc_html( $meta['lokasi'] );
				?>
			</p>
		<?php endif; ?>
		<?php if ( $tanggal ) : ?>
			<p class="fc-card__date">
				<?php echo fresh_icon( 'calendar' ); ?>
				<?php echo esc_html( $tanggal ); ?>
			</p>
		<?php endif; ?>
	</div>
</article>
