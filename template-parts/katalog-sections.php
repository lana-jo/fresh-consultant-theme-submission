<?php
/**
 * Dua section katalog pelatihan (Sertifikasi dan Non Sertifikasi) yang reusable.
 *
 * Argumen: 'paged_s' dan 'paged_n' (int halaman tiap section).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$paged_s = isset( $args['paged_s'] ) ? max( 1, min( 50, absint( $args['paged_s'] ) ) ) : 1;
$paged_n = isset( $args['paged_n'] ) ? max( 1, min( 50, absint( $args['paged_n'] ) ) ) : 1;
?>
<section class="fc-section" id="sertifikasi" data-section="s">
	<div class="fc-container">
		<h2 class="fc-section__title"><?php esc_html_e( 'Sertifikasi', 'fresh-consultant' ); ?></h2>
		<?php fresh_render_section( 's', 1, $paged_s ); ?>
	</div>
</section>

<section class="fc-section fc-section--soft" id="non-sertifikasi" data-section="n">
	<div class="fc-container">
		<h2 class="fc-section__title"><?php esc_html_e( 'Non Sertifikasi', 'fresh-consultant' ); ?></h2>
		<?php fresh_render_section( 'n', 0, $paged_n ); ?>
	</div>
</section>
