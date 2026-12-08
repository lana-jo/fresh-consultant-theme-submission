<?php
/**
 * Checklist reusable untuk blok detail pelatihan.
 *
 * Argumen: anchor (string), title (string), items (array).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$anchor = isset( $args['anchor'] ) ? $args['anchor'] : '';
$title  = isset( $args['title'] ) ? $args['title'] : '';
$items  = isset( $args['items'] ) ? $args['items'] : array();

if ( ! $anchor || ! $items ) {
	return;
}
?>
<section class="fc-detail-block" id="<?php echo esc_attr( $anchor ); ?>">
	<h2><?php echo esc_html( $title ); ?></h2>
	<div class="fc-check-card">
		<ul class="fc-check-list">
			<?php foreach ( $items as $item ) : ?>
				<li><?php echo fresh_icon( 'check' ); ?><span><?php echo esc_html( $item ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
