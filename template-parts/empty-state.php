<?php
/**
 * Empty state katalog pelatihan, dipakai load awal dan AJAX.
 *
 * Argumen: message (string), reset (bool, tampilkan tombol reset filter).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$message = isset( $args['message'] ) && is_string( $args['message'] ) && '' !== $args['message']
	? $args['message']
	: __( 'Belum ada pelatihan yang cocok dengan filter.', 'fresh-consultant' );
$reset   = ! empty( $args['reset'] );
?>
<div class="fc-empty">
	<p><?php echo esc_html( $message ); ?></p>
	<?php if ( $reset ) : ?>
		<?php
		$reset_url = home_url( '/' );
		if ( is_post_type_archive( 'pelatihan' ) ) {
			$reset_url = get_post_type_archive_link( 'pelatihan' );
		}
		?>
		<a class="fc-empty__reset" href="<?php echo esc_url( $reset_url ); ?>"><?php esc_html_e( 'Hapus filter', 'fresh-consultant' ); ?></a>
	<?php endif; ?>
</div>
