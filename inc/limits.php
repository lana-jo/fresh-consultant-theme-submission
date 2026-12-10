<?php
/**
 * Anti-automation: rate limit atomik, kunci dedupe, time-trap, dan pembersihan.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Umur nilai bertanda waktu gmdate( 'YmdHis' ) dalam detik.
 *
 * @param mixed $stamp Nilai opsi yang akan diukur.
 * @return int Detik sejak stamp; PHP_INT_MAX bila nilai tidak terbaca.
 */
function fresh_seconds_since( $stamp ) {
	if ( ! is_string( $stamp ) || ! preg_match( '/^\d{14}$/', $stamp ) ) {
		return PHP_INT_MAX;
	}

	$time = DateTimeImmutable::createFromFormat( 'YmdHis', $stamp, new DateTimeZone( 'UTC' ) );

	if ( ! $time ) {
		return PHP_INT_MAX;
	}

	return max( 0, time() - $time->getTimestamp() );
}

/**
 * Naikkan counter jendela secara atomik lalu cek batas.
 *
 * Satu INSERT ... ON DUPLICATE KEY UPDATE menaikkan hitungan di level database
 * (row lock), sehingga request paralel tidak saling menimpa seperti pada
 * pola read-modify-write. Hitungan dibaca ulang lewat SELECT; query gagal
 * ditolak (fail-closed).
 *
 * @param string $scope    Ruang nama limiter (mis. 'ip', 'em', 'cd', 'filter').
 * @param string $identity Identitas unik dalam scope (IP atau email).
 * @param int    $max      Batas maksimum dalam satu jendela.
 * @param int    $window   Panjang jendela dalam detik.
 * @return bool true bila hitungan masih dalam batas.
 */
function fresh_rate_allowed( $scope, $identity, $max, $window ) {
	global $wpdb;

	$window = max( 1, (int) $window );
	$bucket = (int) floor( time() / $window );
	$name   = 'fc_rl_' . $scope . '_' . md5( (string) $identity ) . '_' . $window . '_' . $bucket;

	$wpdb->query( $wpdb->prepare(
		"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'off')"
		. ' ON DUPLICATE KEY UPDATE option_value = CAST(option_value AS UNSIGNED) + 1',
		$name
	) );

	$count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
		$name
	) );

	return $count > 0 && $count <= (int) $max;
}

/**
 * Klaim kunci dedupe atomik sebelum insert.
 *
 * Klaim pertama memakai INSERT IGNORE (option_name unik), jadi hanya satu
 * request paralel yang menang. Kunci basi diambil alih lewat UPDATE
 * bersyarat (compare-and-swap), bukan read-modify-write.
 *
 * Nilai kunci: gmdate( 'YmdHis' ) saat klaim, lalu
 * gmdate( 'YmdHis' ) . '|' . referensi setelah pendaftaran tersimpan.
 *
 * @param string $dup_key Nama opsi kunci dedupe.
 * @return string 'duplikat' bila harus diblok, 'baru' bila boleh lanjut insert.
 */
function fresh_dup_claim( $dup_key ) {
	global $wpdb;

	$now = gmdate( 'YmdHis' );

	$wpdb->query( $wpdb->prepare(
		"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
		$dup_key,
		$now
	) );

	if ( 1 === (int) $wpdb->rows_affected ) {
		return 'baru';
	}

	$value = (string) $wpdb->get_var( $wpdb->prepare(
		"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
		$dup_key
	) );

	$done  = false !== strpos( $value, '|' );
	$stamp = $done ? strtok( $value, '|' ) : $value;
	$age   = fresh_seconds_since( $stamp );

	// Pendaftaran selesai: dedupe berlaku 24 jam. Kunci menggantung: 10 menit.
	$expired = $done ? $age >= DAY_IN_SECONDS : $age >= 10 * MINUTE_IN_SECONDS;

	if ( ! $expired ) {
		return 'duplikat';
	}

	// Kunci basi (proses mati) atau jendela dedupe sudah lewat: ambil alih.
	$wpdb->query( $wpdb->prepare(
		"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
		$now,
		$dup_key,
		$value
	) );

	return 1 === (int) $wpdb->rows_affected ? 'baru' : 'duplikat';
}

/**
 * Umur hidden field time-trap fc_ts dalam detik.
 *
 * Tanda tangan HMAC harus cocok dengan wp_salt( 'nonce' ); field tidak valid
 * atau tanda tangan salah mengembalikan PHP_INT_MAX.
 *
 * @return int
 */
function fresh_time_trap_age() {
	$raw = isset( $_POST['fc_ts'] ) && is_string( $_POST['fc_ts'] ) ? wp_unslash( $_POST['fc_ts'] ) : '';

	if ( ! preg_match( '/^([0-9]{1,12})\|([a-f0-9]{64})$/i', $raw, $match ) ) {
		return PHP_INT_MAX;
	}

	$expected = hash_hmac( 'sha256', $match[1], wp_salt( 'nonce' ) );

	if ( ! hash_equals( $expected, strtolower( $match[2] ) ) ) {
		return PHP_INT_MAX;
	}

	return time() - (int) $match[1];
}

/**
 * Jadwalkan pembersihan harian opsi limiter dan kunci dedupe.
 */
function fresh_schedule_submit_cleanup() {
	if ( ! wp_next_scheduled( 'fresh_submit_cleanup' ) ) {
		wp_schedule_event( time(), 'daily', 'fresh_submit_cleanup' );
	}
}
add_action( 'after_switch_theme', 'fresh_schedule_submit_cleanup' );
add_action( 'admin_init', 'fresh_schedule_submit_cleanup' );

/**
 * Hapus opsi fc_rl_* dan fc_dup_* yang jendelanya sudah lewat.
 */
function fresh_submit_cleanup() {
	global $wpdb;

	$names = (array) $wpdb->get_col(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'fc\\_rl\\_%'"
	);

	foreach ( $names as $name ) {
		// Format kunci: fc_rl_<scope>_<md5>_<window>_<bucket>.
		if ( preg_match( '/_(\d+)_(\d+)$/', $name, $match ) ) {
			if ( time() < ( (int) $match[2] + 1 ) * (int) $match[1] ) {
				continue; // Jendela masih berjalan.
			}
		}
		delete_option( $name );
	}

	$rows = (array) $wpdb->get_results(
		"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'fc\\_dup%'"
	);

	foreach ( $rows as $row ) {
		$stamp = is_string( $row->option_value ) ? strtok( $row->option_value, '|' ) : '';

		if ( fresh_seconds_since( $stamp ) >= DAY_IN_SECONDS ) {
			delete_option( $row->option_name );
		}
	}
}
add_action( 'fresh_submit_cleanup', 'fresh_submit_cleanup' );
