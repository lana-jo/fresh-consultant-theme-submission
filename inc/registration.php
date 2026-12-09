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
 * Deteksi email sementara (sekali pakai) dari domain pengirimnya.
 *
 * @param string $email Email yang formatnya sudah lolos validasi.
 * @return bool True bila email berasal dari penyedia email sementara.
 */
function fresh_is_disposable_email( $email ) {
	$at     = strrpos( $email, '@' );
	$domain = false === $at ? '' : strtolower( substr( $email, $at + 1 ) );
	if ( '' === $domain ) {
		return false;
	}

	// Domain blokir beserta token heuristiknya; token kosong berarti hanya blokir domain persis.
	$rules = array(
		'mailinator.com'    => 'mailinator',   '10minutemail.com'  => '10minute',
		'guerrillamail.com' => 'guerrilla',    'yopmail.com'       => 'yopmail',
		'temp-mail.org'     => '',             'throwawaymail.com' => 'throwaway',
		'getnada.com'       => 'getnada',      'dispostable.com'   => 'dispostable',
		'sharklasers.com'   => 'sharklasers',  'trashmail.com'     => 'trashmail',
		'maildrop.cc'       => 'maildrop',     'mailnesia.com'     => 'mailnesia',
		'tempmail.net'      => 'tempmail',     'fakeinbox.com'     => 'fakeinbox',
		'spamgourmet.com'   => 'spamgourmet',  'mailcatch.com'     => 'mailcatch',
		'mintemail.com'     => 'mintemail',
		'tempinbox.com'     => 'tempinbox',
	);

	if ( isset( $rules[ $domain ] ) ) {
		return true;
	}

	foreach ( $rules as $token ) {
		if ( '' !== $token && false !== strpos( $domain, $token ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Tambahkan error bila nilai field melebihi panjang maksimum.
 *
 * Error yang sudah ada pada field yang sama tidak ditimpa.
 *
 * @param array  $errors Daftar error, dilewatkan sebagai referensi.
 * @param string $key    Nama field.
 * @param string $value  Nilai field.
 * @param int    $max    Batas maksimum karakter.
 * @param string $label  Label field yang tampil pada pesan.
 */
function fresh_check_max_length( &$errors, $key, $value, $max, $label ) {
	if ( isset( $errors[ $key ] ) ) {
		return;
	}

	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	if ( $length > $max ) {
		/* translators: 1: field label, 2: maximum number of characters. */
		$errors[ $key ] = sprintf( __( '%1$s maksimal %2$d karakter.', 'fresh-consultant' ), $label, $max );
	}
}

/**
 * Validasi dan bersihkan semua field pendaftaran.
 *
 * @return array [data bersih, daftar error]
 */
function fresh_read_pendaftaran() {
	$no_hp_raw = isset( $_POST['no_hp'] ) && is_string( $_POST['no_hp'] ) ? wp_unslash( $_POST['no_hp'] ) : '';

	$raw = array(
		'nama_lengkap'    => isset( $_POST['nama_lengkap'] ) ? sanitize_text_field( wp_unslash( $_POST['nama_lengkap'] ) ) : '',
		'nama_perusahaan' => isset( $_POST['nama_perusahaan'] ) ? sanitize_text_field( wp_unslash( $_POST['nama_perusahaan'] ) ) : '',
		'email'           => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'no_hp'           => '',
		'judul_pelatihan' => isset( $_POST['judul_pelatihan'] ) ? sanitize_text_field( wp_unslash( $_POST['judul_pelatihan'] ) ) : '',
		'jumlah_peserta'  => isset( $_POST['jumlah_peserta'] ) ? absint( $_POST['jumlah_peserta'] ) : 0,
		'jabatan'         => isset( $_POST['jabatan'] ) ? sanitize_text_field( wp_unslash( $_POST['jabatan'] ) ) : '',
		'pesan'           => isset( $_POST['pesan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pesan'] ) ) : '',
		'honey'           => isset( $_POST['fc_website'] ) ? sanitize_text_field( wp_unslash( $_POST['fc_website'] ) ) : '',
	);

	// No HP: hanya digit dengan maksimal satu tanda '+' di awal.
	$raw['no_hp'] = preg_replace( '/[^0-9]/', '', $no_hp_raw );
	if ( preg_match( '/^\s*\+/', $no_hp_raw ) ) {
		$raw['no_hp'] = '+' . $raw['no_hp'];
	}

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

	// No HP: tolak huruf pada nilai mentah agar input salah tidak disembunyikan.
	if ( preg_match( '/[a-zA-Z]/', $no_hp_raw ) ) {
		$errors['no_hp'] = __( 'Nomor HP hanya boleh berisi angka.', 'fresh-consultant' );
	} elseif ( '' !== $raw['no_hp'] && ! preg_match( '/^\+?[0-9]{9,16}$/', $raw['no_hp'] ) ) {
		$errors['no_hp'] = __( 'Nomor HP harus 9-16 digit angka.', 'fresh-consultant' );
	}

	// Email: format, panjang maksimum 254 karakter, dan deteksi email sementara.
	if ( '' !== $raw['email'] ) {
		if ( ! is_email( $raw['email'] ) || strlen( $raw['email'] ) > 254 ) {
			$errors['email'] = __( 'Format email belum benar. Contoh: nama@perusahaan.com', 'fresh-consultant' );
		} elseif ( fresh_is_disposable_email( $raw['email'] ) ) {
			$errors['email'] = __( 'Email sementara tidak dapat digunakan. Gunakan email aktif Anda.', 'fresh-consultant' );
		}
	}

	// Nama: hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.
	if ( '' !== $raw['nama_lengkap'] && ! preg_match( '/^[\p{L}\s.\'-]+$/u', $raw['nama_lengkap'] ) ) {
		$errors['nama_lengkap'] = __( 'Nama hanya boleh berisi huruf.', 'fresh-consultant' );
	}

	fresh_check_max_length( $errors, 'nama_lengkap', $raw['nama_lengkap'], 100, __( 'Nama lengkap', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'nama_perusahaan', $raw['nama_perusahaan'], 120, __( 'Nama perusahaan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'jabatan', $raw['jabatan'], 100, __( 'Jabatan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'judul_pelatihan', $raw['judul_pelatihan'], 200, __( 'Judul pelatihan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'pesan', $raw['pesan'], 1000, __( 'Pesan', 'fresh-consultant' ) );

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

	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '';
	$ip_key   = 'fc_rl_' . md5( $ip );
	$hour_key = 'fc_rl_h_' . md5( $ip );
	if ( get_transient( $ip_key ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Tunggu 15 detik lagi.', 'fresh-consultant' ) ), 429 );
	}

	$hourly = (int) get_transient( $hour_key );
	if ( $hourly >= 10 ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Coba lagi nanti.', 'fresh-consultant' ) ), 429 );
	}

	set_transient( $ip_key, 1, 15 );
	set_transient( $hour_key, $hourly + 1, HOUR_IN_SECONDS );

	list( $data, $errors ) = fresh_read_pendaftaran();

	if ( $errors ) {
		wp_send_json_error( array(
			'message' => __( 'Periksa kembali data yang belum lengkap.', 'fresh-consultant' ),
			'errors'  => $errors,
		), 400 );
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'pendaftaran',
		'post_status' => 'private',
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

	$referensi = 'FC-' . strtoupper( wp_generate_password( 8, false ) );
	update_post_meta( $post_id, 'fc_referensi', $referensi );

	fresh_send_notifikasi_admin( $data );

	wp_send_json_success( array(
		'message'   => __( 'Pendaftaran berhasil dikirim. Tim kami akan menghubungi Anda.', 'fresh-consultant' ),
		'referensi' => $referensi,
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
