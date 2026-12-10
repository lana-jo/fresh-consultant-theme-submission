<?php
/**
 * Helper template: ikon SVG, meta pelatihan, dan parsing data.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once FRESH_DIR . '/inc/pii.php';
require_once FRESH_DIR . '/inc/dates.php';

/**
 * Semua meta pelatihan dalam satu panggilan.
 *
 * @param int|null $post_id ID pelatihan; null memakai post aktif.
 * @return array
 */
function fresh_pelatihan_meta( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();

	return array(
		'metode'        => get_post_meta( $post_id, 'fc_metode', true ) ?: 'Online',
		'lokasi'        => get_post_meta( $post_id, 'fc_lokasi', true ),
		'tanggal_mulai' => get_post_meta( $post_id, 'fc_tanggal_mulai', true ),
		'tanggal_akhir' => get_post_meta( $post_id, 'fc_tanggal_akhir', true ),
		'sertifikasi'   => (bool) get_post_meta( $post_id, 'fc_sertifikasi', true ),
		'persyaratan'   => fresh_parse_lines( get_post_meta( $post_id, 'fc_persyaratan', true ) ),
		'fasilitas'     => fresh_parse_lines( get_post_meta( $post_id, 'fc_fasilitas', true ) ),
		'metode_latih'  => fresh_parse_lines( get_post_meta( $post_id, 'fc_metode_training', true ) ),
		'modul'         => fresh_parse_groups( get_post_meta( $post_id, 'fc_modul', true ) ),
		'jadwal'        => fresh_parse_jadwal( get_post_meta( $post_id, 'fc_jadwal', true ) ),
	);
}

/**
 * Ubah textarea per baris menjadi array bersih (baris kosong dibuang).
 *
 * @param string $text Isi textarea.
 * @return array
 */
function fresh_parse_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	$items = array();

	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$items[] = $line;
		}
	}

	return $items;
}

/**
 * Parse modul "## Nama Kelompok" dan "- Item"; judul dan item kosong dilewati.
 *
 * @param string $text Isi textarea modul.
 * @return array[] Array kelompok: title => items.
 */
function fresh_parse_groups( $text ) {
	$groups  = array();
	$current = __( 'Materi Pelatihan', 'fresh-consultant' );

	foreach ( fresh_parse_lines( $text ) as $line ) {
		if ( 0 === strpos( $line, '##' ) ) {
			$title = trim( ltrim( $line, '#' ) );
			if ( '' !== $title ) {
				$current            = $title;
				$groups[ $current ] = array();
			}
			continue;
		}

		$item = preg_replace( '/^-\s*/', '', $line );
		if ( '' === $item ) {
			continue;
		}

		if ( ! isset( $groups[ $current ] ) ) {
			$groups[ $current ] = array();
		}
		$groups[ $current ][] = $item;
	}

	return $groups;
}

/**
 * Parse jadwal "Tanggal | Tempat | Kota"; setiap baris jadi array tiga kolom.
 *
 * @param string $text Isi textarea jadwal.
 * @return array[]
 */
function fresh_parse_jadwal( $text ) {
	$rows = array();

	foreach ( fresh_parse_lines( $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$rows[] = array(
			isset( $parts[0] ) ? $parts[0] : '',
			isset( $parts[1] ) ? $parts[1] : '-',
			isset( $parts[2] ) ? $parts[2] : '',
		);
	}

	return $rows;
}

/**
 * Daftar kota unik dari seluruh pelatihan untuk filter lokasi.
 *
 * Di-cache 1 jam (transient fc_lokasi_options) agar dropdown tidak memicu
 * query semua post di setiap halaman.
 *
 * @return array
 */
function fresh_lokasi_options() {
	static $cities = null;

	if ( is_array( $cities ) ) {
		return $cities;
	}

	$cached = get_transient( 'fc_lokasi_options' );

	if ( is_array( $cached ) ) {
		$cities = $cached;
		return $cities;
	}

	$cities = array();
	$query  = new WP_Query( array(
		'post_type'      => 'pelatihan',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );

	foreach ( $query->posts as $post_id ) {
		$city = get_post_meta( $post_id, 'fc_lokasi', true );
		if ( $city ) {
			$cities[ $city ] = true;
		}
	}

	$cities = array_keys( $cities );
	sort( $cities );

	set_transient( 'fc_lokasi_options', $cities, HOUR_IN_SECONDS );

	return $cities;
}

/**
 * Hapus cache daftar lokasi saat post pelatihan disimpan.
 *
 * @param int $post_id ID post yang disimpan.
 */
function fresh_flush_lokasi_cache( $post_id ) {
	if ( 'pelatihan' === get_post_type( $post_id ) ) {
		delete_transient( 'fc_lokasi_options' );
	}
}
add_action( 'save_post', 'fresh_flush_lokasi_cache' );

/**
 * Hidden input time-trap anti-bot untuk form pendaftaran.
 *
 * Field bernama fc_ts berisi timestamp yang ditandatangani HMAC. Server
 * menolak submit tanpa tanda tangan valid atau umur di luar 3-86400 detik.
 *
 * @return string Markup input hidden.
 */
function fresh_time_trap_field() {
	$timestamp = (string) time();
	$signature = hash_hmac( 'sha256', $timestamp, wp_salt( 'nonce' ) );

	return '<input type="hidden" name="fc_ts" value="' . esc_attr( $timestamp . '|' . $signature ) . '">';
}
