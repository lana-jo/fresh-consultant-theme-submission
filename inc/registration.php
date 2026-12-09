<?php
/**
 * AJAX: simpan pendaftaran pelatihan (form sidebar dan wizard).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validasi dan bersihkan semua field pendaftaran.
 *
 * @return array [data bersih, daftar error]
 */
function fresh_read_pendaftaran() {
	$raw = array(
		'nama_lengkap'    => isset( $_POST['nama_lengkap'] ) ? sanitize_text_field( wp_unslash( $_POST['nama_lengkap'] ) ) : '',
		'nama_perusahaan' => isset( $_POST['nama_perusahaan'] ) ? sanitize_text_field( wp_unslash( $_POST['nama_perusahaan'] ) ) : '',
		'email'           => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'no_hp'           => isset( $_POST['no_hp'] ) ? preg_replace( '/[^0-9+]/', '', wp_unslash( $_POST['no_hp'] ) ) : '',
		'judul_pelatihan' => isset( $_POST['judul_pelatihan'] ) ? sanitize_text_field( wp_unslash( $_POST['judul_pelatihan'] ) ) : '',
		'jumlah_peserta'  => isset( $_POST['jumlah_peserta'] ) ? absint( $_POST['jumlah_peserta'] ) : 0,
		'jabatan'         => isset( $_POST['jabatan'] ) ? sanitize_text_field( wp_unslash( $_POST['jabatan'] ) ) : '',
		'pesan'           => isset( $_POST['pesan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pesan'] ) ) : '',
		'honey'           => isset( $_POST['fc_website'] ) ? sanitize_text_field( wp_unslash( $_POST['fc_website'] ) ) : '',
	);

	$errors = array();

	if ( $raw['honey'] ) {
		return array( $raw, array( 'form' => __( 'Permintaan tidak dapat diproses.', 'fresh-consultant' ) ) );
	}

	$required = array(
		'nama_lengkap'    => __( 'Nama lengkap wajib diisi.', 'fresh-consultant' ),
		'nama_perusahaan' => __( 'Nama perusahaan wajib diisi.', 'fresh-consultant' ),
		'email'           => __( 'Email wajib diisi.', 'fresh-consultant' ),
		'no_hp'           => __( 'No HP wajib diisi.', 'fresh-consultant' ),
		'judul_pelatihan' => __( 'Judul pelatihan wajib diisi.', 'fresh-consultant' ),
	);

	foreach ( $required as $key => $message ) {
		if ( '' === $raw[ $key ] ) {
			$errors[ $key ] = $message;
		}
	}

	if ( $raw['email'] && ! is_email( $raw['email'] ) ) {
		$errors['email'] = __( 'Format email belum benar.', 'fresh-consultant' );
	}

	if ( $raw['no_hp'] && ! preg_match( '/^\+?[0-9]{9,16}$/', $raw['no_hp'] ) ) {
		$errors['no_hp'] = __( 'No HP harus 9-16 digit angka.', 'fresh-consultant' );
	}

	if ( $raw['jumlah_peserta'] && ( $raw['jumlah_peserta'] < 1 || $raw['jumlah_peserta'] > 500 ) ) {
		$errors['jumlah_peserta'] = __( 'Jumlah peserta harus antara 1 dan 500.', 'fresh-consultant' );
	}

	return array( $raw, $errors );
}

/**
 * Endpoint AJAX simpan pendaftaran.
 */
function fresh_ajax_submit_pendaftaran() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fc_ajax' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sesi kedaluwarsa. Muat ulang halaman.', 'fresh-consultant' ) ), 403 );
	}

	$ip_key   = 'fc_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '' );
	if ( get_transient( $ip_key ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Tunggu 15 detik lagi.', 'fresh-consultant' ) ), 429 );
	}

	list( $data, $errors ) = fresh_read_pendaftaran();

	if ( $errors ) {
		wp_send_json_error( array(
			'message' => __( 'Periksa kembali data yang belum lengkap.', 'fresh-consultant' ),
			'errors'  => $errors,
		), 400 );
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'pendaftaran',
		'post_status' => 'publish',
		'post_title'  => $data['nama_lengkap'] . ' - ' . $data['judul_pelatihan'],
	) );

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Gagal menyimpan pendaftaran. Coba lagi.', 'fresh-consultant' ) ), 500 );
	}

	foreach ( $data as $key => $value ) {
		if ( 'honey' === $key ) {
			continue;
		}
		update_post_meta( $post_id, 'fc_' . $key, $value );
	}
	update_post_meta( $post_id, 'fc_status', 'baru' );

	set_transient( $ip_key, 1, 15 );

	fresh_send_notifikasi_admin( $data );

	wp_send_json_success( array(
		'message'   => __( 'Pendaftaran berhasil dikirim. Tim kami akan menghubungi Anda.', 'fresh-consultant' ),
		'referensi' => $post_id,
	) );
}
add_action( 'wp_ajax_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );
add_action( 'wp_ajax_nopriv_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );

/**
 * Kirim email notifikasi ke admin.
 *
 * @param array $data Data pendaftaran bersih.
 */
function fresh_send_notifikasi_admin( $data ) {
	$to      = get_option( 'admin_email' );
	$subject = sprintf( '[Pendaftaran] %s - %s', $data['nama_lengkap'], $data['judul_pelatihan'] );

	$lines = array(
		'Nama: ' . $data['nama_lengkap'],
		'Perusahaan: ' . $data['nama_perusahaan'],
		'Email: ' . $data['email'],
		'No HP: ' . $data['no_hp'],
		'Pelatihan: ' . $data['judul_pelatihan'],
	);

	if ( $data['jumlah_peserta'] ) {
		$lines[] = 'Jumlah peserta: ' . $data['jumlah_peserta'];
	}
	if ( $data['jabatan'] ) {
		$lines[] = 'Jabatan: ' . $data['jabatan'];
	}
	if ( $data['pesan'] ) {
		$lines[] = 'Pesan: ' . $data['pesan'];
	}

	wp_mail( $to, $subject, implode( "\n", $lines ) );
}
