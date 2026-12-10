<?php
/**
 * AJAX: simpan pendaftaran pelatihan (form sidebar dan wizard).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once FRESH_DIR . '/inc/validate.php';
require_once FRESH_DIR . '/inc/limits.php';
require_once FRESH_DIR . '/inc/notify.php';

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

	// Honeypot paling awal: sukses palsu dengan referensi dummy, tanpa insert
	// dan tanpa counter; bentuk respons identik dengan sukses asli (bukan oracle).
	if ( '' !== trim( fresh_posted_string( 'fc_website' ) ) ) {
		wp_send_json_success( array( 'message' => $success, 'referensi' => fresh_referensi_kandidat() ) );
	}

	// Cooldown 15 detik per IP: cukup dibaca di sini (tanpa tulis). Cooldown
	// baru dicatat setelah validasi lolos, jadi salah ketik yang cepat
	// dikoreksi tidak kena 429; request invalid hanya validasi, murah.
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

	// Validasi lolos: klaim cooldown atomik 1x per bucket 15 detik; request
	// bersamaan hanya satu yang lanjut.
	if ( ! fresh_rate_allowed( 'cd', $ip, 1, 15 ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Tunggu 15 detik lagi.', 'fresh-consultant' ) ), 429 );
	}

	// Limiter jam komposit: per-IP 20/jam + per-email 5/jam, increment atomik;
	// request yang ditolak tetap menaikkan hitungan (konservatif, bucket
	// kedaluwarsa sendiri), nol hitungan hilang saat bersamaan.
	$email_lower = strtolower( $data['email'] );
	if ( ! fresh_rate_allowed( 'ip', $ip, 20, HOUR_IN_SECONDS ) || ! fresh_rate_allowed( 'em', $email_lower, 5, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak percobaan. Coba lagi nanti.', 'fresh-consultant' ) ), 429 );
	}

	// Idempotensi: klaim atomik mencegah dua request identik membuat dua post.
	$dup_key = 'fc_dup_' . md5( $email_lower . '|' . $data['no_hp'] . '|' . $data['judul_pelatihan'] );
	list( $menang, $referensi_dup ) = fresh_dup_claim( $dup_key );
	if ( ! $menang ) {
		// Referensi asli bila pendaftaran pertama selesai; kunci menggantung
		// (proses lain sedang insert) memakai dummy agar bentuk respons sama.
		$ref = '' !== $referensi_dup ? $referensi_dup : fresh_referensi_kandidat();
		wp_send_json_success( array( 'message' => $success, 'referensi' => $ref ) );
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

	// PII terenkripsi; dedupe memakai kunci opsi, bukan hash meta.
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
	wp_send_json_success( array( 'message' => $success, 'referensi' => $referensi ) );
}
add_action( 'wp_ajax_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );
add_action( 'wp_ajax_nopriv_fc_submit_pendaftaran', 'fresh_ajax_submit_pendaftaran' );
