<?php
/**
 * AJAX: simpan pendaftaran pelatihan (form sidebar dan wizard).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once FRESH_DIR . '/inc/limits.php';
require_once FRESH_DIR . '/inc/notify.php';

/** Ambil field $_POST sebagai string tanpa slash; parameter array dianggap kosong. */
function fresh_posted_string( $key ) {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

/**
 * Tambahkan error bila nilai field melebihi panjang maksimum; error lama tak ditimpa.
 *
 * @param array  &$errors Daftar error, dilewatkan sebagai referensi.
 * @param string $key     Nama field.
 * @param string $value   Nilai field.
 * @param int    $max     Batas maksimum karakter.
 * @param string $label   Label field yang tampil pada pesan.
 */
function fresh_check_max_length( &$errors, $key, $value, $max, $label ) {
	if ( isset( $errors[ $key ] ) ) {
		return;
	}

	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	if ( $length > $max ) {
		/* translators: 1: field label, 2: maximum number of characters. */
		$errors[ $key ] = sprintf( __( '%1$s maksimal %2$d karakter.', 'fresh-consultant' ), $label, $max );
	}
}

/** Validasi dan bersihkan semua field pendaftaran; return [data bersih, daftar error]. */
function fresh_read_pendaftaran() {
	$no_hp_raw   = fresh_posted_string( 'no_hp' );
	$peserta_raw = trim( fresh_posted_string( 'jumlah_peserta' ) );

	$raw = array(
		'nama_lengkap'    => sanitize_text_field( fresh_posted_string( 'nama_lengkap' ) ),
		'nama_perusahaan' => sanitize_text_field( fresh_posted_string( 'nama_perusahaan' ) ),
		'email'           => sanitize_email( fresh_posted_string( 'email' ) ),
		'no_hp'           => '',
		'judul_pelatihan' => sanitize_text_field( fresh_posted_string( 'judul_pelatihan' ) ),
		'jumlah_peserta'  => '' === $peserta_raw ? 0 : absint( $peserta_raw ),
		'jabatan'         => sanitize_text_field( fresh_posted_string( 'jabatan' ) ),
		'pesan'           => sanitize_textarea_field( fresh_posted_string( 'pesan' ) ),
	);

	// No HP: hanya digit dengan maksimal satu tanda '+' di awal.
	$raw['no_hp'] = preg_replace( '/[^0-9]/', '', $no_hp_raw );
	if ( preg_match( '/^\s*\+/', $no_hp_raw ) ) {
		$raw['no_hp'] = '+' . $raw['no_hp'];
	}

	$errors = array();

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

	// No HP: tolak huruf dan tanda '+' di posisi selain awal (jangan senyap).
	$plus_rest = preg_replace( '/^\s*\+/', '', $no_hp_raw, 1 );

	if ( preg_match( '/[a-zA-Z]/', $no_hp_raw ) ) {
		$errors['no_hp'] = __( 'Nomor HP hanya boleh berisi angka.', 'fresh-consultant' );
	} elseif ( preg_match( '/\+/', $plus_rest ) ) {
		$errors['no_hp'] = __( 'Tanda + hanya boleh di awal nomor HP.', 'fresh-consultant' );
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
		$errors['nama_lengkap'] = __( 'Nama hanya boleh berisi huruf, titik, apostrof, dan tanda hubung.', 'fresh-consultant' );
	}

	fresh_check_max_length( $errors, 'nama_lengkap', $raw['nama_lengkap'], 100, __( 'Nama lengkap', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'nama_perusahaan', $raw['nama_perusahaan'], 120, __( 'Nama perusahaan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'jabatan', $raw['jabatan'], 100, __( 'Jabatan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'judul_pelatihan', $raw['judul_pelatihan'], 200, __( 'Judul pelatihan', 'fresh-consultant' ) );
	fresh_check_max_length( $errors, 'pesan', $raw['pesan'], 1000, __( 'Pesan', 'fresh-consultant' ) );

	// Jumlah peserta: wajib angka bulat 1-500 bila diisi; "0", negatif, dan non-angka ditolak.
	if ( '' !== $peserta_raw && ( ! preg_match( '/^[0-9]{1,3}$/', $peserta_raw ) || (int) $peserta_raw < 1 || (int) $peserta_raw > 500 ) ) {
		$errors['jumlah_peserta'] = __( 'Jumlah peserta harus antara 1 dan 500.', 'fresh-consultant' );
	}

	// Persetujuan pengolahan data: checkbox tak terkirim bila tidak dicentang.
	if ( '1' !== fresh_posted_string( 'fc_consent' ) ) {
		$errors['fc_consent'] = __( 'Centang persetujuan pengolahan data untuk melanjutkan.', 'fresh-consultant' );
	}

	return array( $raw, $errors );
}

/** Kandidat nomor referensi: "FC-" diikuti 8 karakter alfanumerik acak. */
function fresh_referensi_kandidat() {
	return 'FC-' . strtoupper( wp_generate_password( 8, false ) );
}

/** Nomor referensi unik: cek maksimal 3 kali ke postmeta sebelum dipakai. */
function fresh_unique_referensi() {
	global $wpdb;

	$candidate = '';

	for ( $i = 0; $i < 3; $i++ ) {
		$candidate = fresh_referensi_kandidat();

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = 'fc_referensi' AND meta_value = %s LIMIT 1",
				$candidate
			)
		);

		if ( null === $exists ) {
			break;
		}
	}

	return $candidate;
}

/** Endpoint AJAX simpan pendaftaran (form sidebar dan wizard). */
function fresh_ajax_submit_pendaftaran() {
	$success = __( 'Pendaftaran berhasil dikirim. Tim kami akan menghubungi Anda.', 'fresh-consultant' );

	// Honeypot paling awal: terisi = sukses palsu dengan referensi dummy,
	// tanpa insert dan tanpa menulis counter apa pun.
	if ( '' !== trim( fresh_posted_string( 'fc_website' ) ) ) {
		wp_send_json_success( array(
			'message'   => $success,
			'referensi' => fresh_referensi_kandidat(),
		) );
	}

	// Cooldown 15 detik per IP: cukup dibaca di sini (tanpa tulis). Cooldown
	// baru dicatat setelah validasi lolos, jadi pengguna yang salah ketik
	// lalu mengoreksi dalam 15 detik tidak kena 429. Konsekuensinya request
	// invalid tidak menulis apa pun; hanya validasi, murah. Trade-off sengaja.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '';

	if ( fresh_cooldown_active( $ip ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Tunggu 15 detik lagi.', 'fresh-consultant' ) ), 429 );
	}

	if ( ! wp_verify_nonce( sanitize_key( fresh_posted_string( 'nonce' ) ), 'fc_ajax_submit' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sesi kedaluwarsa. Muat ulang halaman.', 'fresh-consultant' ) ), 403 );
	}

	$trap_age = fresh_time_trap_age();

	if ( false === $trap_age || $trap_age > DAY_IN_SECONDS ) {
		wp_send_json_error( array( 'message' => __( 'Sesi formulir kedaluwarsa. Muat ulang halaman.', 'fresh-consultant' ) ), 403 );
	}

	if ( $trap_age < 3 ) {
		wp_send_json_error( array( 'message' => __( 'Tunggu beberapa detik, lalu kirim lagi.', 'fresh-consultant' ) ), 403 );
	}

	list( $data, $errors ) = fresh_read_pendaftaran();

	if ( $errors ) {
		wp_send_json_error( array(
			'message' => __( 'Periksa kembali data yang belum lengkap.', 'fresh-consultant' ),
			'errors'  => $errors,
		), 400 );
	}

	// Semua validasi lolos: klaim cooldown atomik 1x per bucket 15 detik.
	// Request bersamaan: hanya pemenang yang lanjut.
	if ( ! fresh_rate_allowed( 'cd', $ip, 1, 15 ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Tunggu 15 detik lagi.', 'fresh-consultant' ) ), 429 );
	}

	// Limiter jam komposit: per-IP 20/jam + per-email 5/jam, increment atomik.
	// Request yang ditolak tetap menambah hitungan (konservatif, bucket
	// tetap kedaluwarsa sendiri), nol hitungan hilang saat request bersamaan.
	$email_lower = strtolower( $data['email'] );

	if ( ! fresh_rate_allowed( 'ip', $ip, 20, HOUR_IN_SECONDS ) || ! fresh_rate_allowed( 'em', $email_lower, 5, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Coba lagi nanti.', 'fresh-consultant' ) ), 429 );
	}

	// Idempotensi: klaim atomik mencegah dua request identik membuat dua post.
	$dup_key = 'fc_dup_' . md5( $email_lower . '|' . $data['no_hp'] . '|' . $data['judul_pelatihan'] );

	list( $menang, $referensi_dup ) = fresh_dup_claim( $dup_key );

	if ( ! $menang ) {
		// Respons duplikat: referensi asli bila pendaftaran pertama selesai;
		// kunci yang masih menggantung (proses lain sedang insert) memakai
		// referensi dummy agar bentuk respons sama dengan sukses baru.
		wp_send_json_success( array(
			'message'   => $success,
			'referensi' => '' !== $referensi_dup ? $referensi_dup : fresh_referensi_kandidat(),
		) );
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'pendaftaran',
		'post_status' => 'private',
		'post_title'  => $data['nama_lengkap'] . ' - ' . $data['judul_pelatihan'],
	), true );

	if ( is_wp_error( $post_id ) || $post_id < 1 ) {
		delete_option( $dup_key ); // Lepas kunci agar percobaan ulang bisa masuk.
		error_log( '[fresh-consultant] Gagal menyimpan pendaftaran' . ( is_wp_error( $post_id ) ? ': ' . $post_id->get_error_message() : '' ) );
		wp_send_json_error( array( 'message' => __( 'Gagal menyimpan pendaftaran. Coba lagi.', 'fresh-consultant' ) ), 500 );
	}

	$plain_meta = array(
		'nama_lengkap'    => $data['nama_lengkap'],
		'nama_perusahaan' => $data['nama_perusahaan'],
		'judul_pelatihan' => $data['judul_pelatihan'],
		'jumlah_peserta'  => $data['jumlah_peserta'],
		'jabatan'         => $data['jabatan'],
		'pesan'           => $data['pesan'],
	);

	foreach ( $plain_meta as $key => $value ) {
		update_post_meta( $post_id, 'fc_' . $key, $value );
	}

	// PII disimpan terenkripsi; dedupe memakai kunci opsi, bukan hash meta.
	update_post_meta( $post_id, 'fc_email', fresh_encrypt_pii( $data['email'] ) );
	update_post_meta( $post_id, 'fc_no_hp', fresh_encrypt_pii( $data['no_hp'] ) );
	update_post_meta( $post_id, 'fc_status', 'baru' );
	// Bukti persetujuan pengolahan data saat submit (timestamp operasional, bukan PII).
	update_post_meta( $post_id, 'fc_consent_at', current_time( 'mysql' ) );

	$referensi = fresh_unique_referensi();
	update_post_meta( $post_id, 'fc_referensi', $referensi );
	// Kunci dedupe ditutup dengan nilai final 'stamp|referensi'.
	update_option( $dup_key, gmdate( 'YmdHis' ) . '|' . $referensi );

	// Email asinkron agar submit tidak menunggu wp_mail selesai.
	if ( true !== wp_schedule_single_event( time() + 60, 'fresh_admin_notifikasi', array( $post_id ) ) ) {
		error_log( '[fresh-consultant] Gagal menjadwalkan notifikasi email pendaftaran #' . (int) $post_id );
	}

	wp_send_json_success( array(
		'message'   => $success,
		'referensi' => $referensi,
	) );
}
add_action( 'wp_ajax_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );
add_action( 'wp_ajax_nopriv_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );
