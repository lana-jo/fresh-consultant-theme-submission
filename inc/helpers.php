<?php
/**
 * Helper template: ikon SVG, meta pelatihan, dan parsing data.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Semua meta pelatihan dalam satu panggilan.
 *
 * @param int $post_id ID pelatihan.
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
 * Ubah textarea per baris menjadi array bersih.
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
 * Parse modul dengan format "## Nama Kelompok" dan "- Item".
 *
 * @param string $text Isi textarea modul.
 * @return array[] Array kelompok: title => items.
 */
function fresh_parse_groups( $text ) {
	$groups  = array();
	$current = __( 'Materi Pelatihan', 'fresh-consultant' );

	foreach ( fresh_parse_lines( $text ) as $line ) {
		if ( 0 === strpos( $line, '##' ) ) {
			$current = trim( ltrim( $line, '#' ) );
			$groups[ $current ] = array();
			continue;
		}
		$item = preg_replace( '/^-\s*/', '', $line );
		if ( ! isset( $groups[ $current ] ) ) {
			$groups[ $current ] = array();
		}
		$groups[ $current ][] = $item;
	}

	return $groups;
}

/**
 * Parse jadwal dengan format "Tanggal | Tempat | Kota".
 *
 * @param string $text Isi textarea jadwal.
 * @return array[] Setiap baris jadi array tiga kolom.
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
 * Nama bulan Indonesia agar format tanggal konsisten tanpa tergantung language pack.
 */
function fresh_bulan_id( $short = false ) {
	return $short
		? array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des' )
		: array( 1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
}

/**
 * Format tanggal Indonesia: "j F Y" atau "j M Y".
 *
 * @param int    $timestamp Unix timestamp.
 * @param string $format    'j F Y' atau 'j M Y'.
 * @return string
 */
function fresh_date_id( $timestamp, $format = 'j F Y' ) {
	$bulan = fresh_bulan_id( 'j M Y' === $format );
	$day   = date_i18n( 'j', $timestamp );
	$month = (int) date_i18n( 'n', $timestamp );
	$year  = date_i18n( 'Y', $timestamp );

	return $day . ' ' . $bulan[ $month ] . ' ' . $year;
}

/**
 * Rentang tanggal pelatihan siap tampilkan.
 *
 * @param int $post_id ID pelatihan.
 * @return string
 */
function fresh_date_range( $post_id ) {
	$meta  = fresh_pelatihan_meta( $post_id );
	$start = $meta['tanggal_mulai'];
	$end   = $meta['tanggal_akhir'];

	if ( ! $start && ! $end ) {
		return '';
	}
	if ( $start && ! $end ) {
		return fresh_date_id( strtotime( $start ) );
	}
	if ( ! $start && $end ) {
		return fresh_date_id( strtotime( $end ) );
	}

	$s = strtotime( $start );
	$e = strtotime( $end );

	if ( date_i18n( 'Y-m', $s ) === date_i18n( 'Y-m', $e ) ) {
		return date_i18n( 'j', $s ) . ' - ' . fresh_date_id( $e );
	}

	return fresh_date_id( $s, 'j M Y' ) . ' - ' . fresh_date_id( $e );
}

/**
 * Daftar kota unik dari seluruh pelatihan untuk filter lokasi.
 *
 * @return array
 */
function fresh_lokasi_options() {
	static $cities = null;

	if ( is_array( $cities ) ) {
		return $cities;
	}

	$cities = array();
	$query  = new WP_Query( array(
		'post_type'      => 'pelatihan',
		'posts_per_page' => 100,
		'no_found_rows'  => true,
	) );

	foreach ( $query->posts as $post ) {
		$city = get_post_meta( $post->ID, 'fc_lokasi', true );
		if ( $city ) {
			$cities[ $city ] = true;
		}
	}

	$cities = array_keys( $cities );
	sort( $cities );

	return $cities;
}
