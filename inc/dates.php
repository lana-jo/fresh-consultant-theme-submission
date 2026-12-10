<?php
/**
 * Utilitas tanggal pelatihan: parsing berbasis zona waktu dan format Indonesia.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
 * Format tanggal Indonesia "j F Y" atau "j M Y" (nama bulan lokal).
 *
 * @param DateTimeImmutable $date   Tanggal berzona waktu WordPress.
 * @param string            $format 'j F Y' atau 'j M Y'.
 * @return string
 */
function fresh_date_id( DateTimeImmutable $date, $format = 'j F Y' ) {
	$bulan = fresh_bulan_id( 'j M Y' === $format );

	return $date->format( 'j' ) . ' ' . $bulan[ (int) $date->format( 'n' ) ] . ' ' . $date->format( 'Y' );
}

/**
 * Parse tanggal meta 'Y-m-d' dengan zona waktu WordPress.
 *
 * Tanggal kalender tidak valid (mis. 2026-02-30) dikembalikan null, bukan
 * digulung ke bulan berikutnya.
 *
 * @param mixed $value Nilai tanggal.
 * @return DateTimeImmutable|null
 */
function fresh_parse_tanggal( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}

	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
	$error = DateTimeImmutable::getLastErrors();

	if ( ! $date || ( is_array( $error ) && ( $error['warning_count'] > 0 || $error['error_count'] > 0 ) ) ) {
		return null;
	}

	return $date;
}

/**
 * Rentang tanggal pelatihan siap tampilkan, atau '' bila kosong/tidak valid.
 *
 * @param array|int|null $meta Array meta fresh_pelatihan_meta(), ID post,
 *                             atau null untuk post aktif.
 * @return string
 */
function fresh_date_range( $meta = null ) {
	if ( is_numeric( $meta ) ) {
		$meta = fresh_pelatihan_meta( (int) $meta );
	} elseif ( ! is_array( $meta ) ) {
		$meta = fresh_pelatihan_meta( get_the_ID() );
	}

	$start = isset( $meta['tanggal_mulai'] ) ? $meta['tanggal_mulai'] : '';
	$end   = isset( $meta['tanggal_akhir'] ) ? $meta['tanggal_akhir'] : '';

	$start_dt = '' !== $start ? fresh_parse_tanggal( $start ) : null;
	$end_dt   = '' !== $end ? fresh_parse_tanggal( $end ) : null;

	// Tanggal terisi tapi tidak valid: jangan tampilkan rentang menyesatkan.
	if ( ( '' !== $start && ! $start_dt ) || ( '' !== $end && ! $end_dt ) ) {
		return '';
	}

	if ( ! $start_dt && ! $end_dt ) {
		return '';
	}
	if ( $start_dt && ! $end_dt ) {
		return fresh_date_id( $start_dt );
	}
	if ( ! $start_dt && $end_dt ) {
		return fresh_date_id( $end_dt );
	}

	if ( $start_dt->format( 'Y-m' ) === $end_dt->format( 'Y-m' ) ) {
		return $start_dt->format( 'j' ) . ' - ' . fresh_date_id( $end_dt );
	}

	return fresh_date_id( $start_dt, 'j M Y' ) . ' - ' . fresh_date_id( $end_dt );
}
