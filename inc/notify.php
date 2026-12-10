<?php
/**
 * Notifikasi email admin untuk pendaftaran (dikirim lewat cron).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kirim email notifikasi admin dari data post pendaftaran.
 *
 * Dijadwalkan lewat cron fresh_admin_notifikasi agar request submit tidak
 * menunggu wp_mail. Gagal = catat log (hanya ID post) + satu kali retry.
 *
 * @param int $post_id ID post pendaftaran.
 */
function fresh_send_notifikasi_admin( $post_id ) {
	$post_id = (int) $post_id;

	if ( $post_id < 1 || 'pendaftaran' !== get_post_type( $post_id ) ) {
		return;
	}

	$nama    = (string) get_post_meta( $post_id, 'fc_nama_lengkap', true );
	$judul   = (string) get_post_meta( $post_id, 'fc_judul_pelatihan', true );
	$peserta = (int) get_post_meta( $post_id, 'fc_jumlah_peserta', true );
	$jabatan = (string) get_post_meta( $post_id, 'fc_jabatan', true );
	$pesan   = (string) get_post_meta( $post_id, 'fc_pesan', true );

	$lines = array(
		sprintf( __( 'Nama: %s', 'fresh-consultant' ), $nama ),
		sprintf( __( 'Perusahaan: %s', 'fresh-consultant' ), (string) get_post_meta( $post_id, 'fc_nama_perusahaan', true ) ),
		sprintf( __( 'Email: %s', 'fresh-consultant' ), fresh_decrypt_pii( get_post_meta( $post_id, 'fc_email', true ) ) ),
		sprintf( __( 'No HP: %s', 'fresh-consultant' ), fresh_decrypt_pii( get_post_meta( $post_id, 'fc_no_hp', true ) ) ),
		sprintf( __( 'Pelatihan: %s', 'fresh-consultant' ), $judul ),
	);

	if ( $peserta > 0 ) {
		$lines[] = sprintf( __( 'Jumlah peserta: %d', 'fresh-consultant' ), $peserta );
	}
	if ( '' !== $jabatan ) {
		$lines[] = sprintf( __( 'Jabatan: %s', 'fresh-consultant' ), $jabatan );
	}
	if ( '' !== $pesan ) {
		$lines[] = sprintf( __( 'Pesan: %s', 'fresh-consultant' ), $pesan );
	}

	$subject = sprintf(
		/* translators: 1: registrant name, 2: training title. */
		__( '[Pendaftaran] %1$s - %2$s', 'fresh-consultant' ),
		$nama,
		$judul
	);

	if ( wp_mail( get_option( 'admin_email' ), $subject, implode( "\n", $lines ) ) ) {
		return;
	}

	error_log( '[fresh-consultant] Gagal mengirim notifikasi pendaftaran #' . $post_id );

	if ( ! get_post_meta( $post_id, 'fc_notif_retry', true ) ) {
		update_post_meta( $post_id, 'fc_notif_retry', '1' );
		wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'fresh_admin_notifikasi', array( $post_id ) );
	}
}
add_action( 'fresh_admin_notifikasi', 'fresh_send_notifikasi_admin' );
