<?php
/**
 * Hero katalog reusable (front page dan arsip pelatihan).
 *
 * Argumen: kicker (string), title (string).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kicker = isset( $args['kicker'] ) ? $args['kicker'] : '';
$title  = isset( $args['title'] ) ? $args['title'] : '';
?>
<div class="fc-container fc-hero__inner">
	<?php if ( $kicker ) : ?>
		<p class="fc-hero__kicker"><?php echo esc_html( $kicker ); ?></p>
	<?php endif; ?>
	<h1 class="fc-hero__title"><?php echo esc_html( $title ); ?></h1>
</div>
