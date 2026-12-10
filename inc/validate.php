<?php
/**
 * Pembacaan dan validasi field pendaftaran.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
