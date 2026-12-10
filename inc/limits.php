<?php
/**
 * Anti-automation: rate limit, kunci dedupe atomik, time-trap, dan pembersihan.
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
 * Hitung pemakaian counter dalam jendela berjalan tanpa menambah.
 *
 * @param string $key    Nama opsi counter.
 * @param int    $window Panjang jendela dalam detik.
 * @return int
 */
function fresh_limit_count( $key, $window ) {
	$state = get_option( $key );

	if ( ! is_array( $state ) || ! isset( $state['c'], $state['t'] ) ) {
		return 0;
	}

	if ( fresh_seconds_since( $state['t'] ) >= $window ) {
		return 0;
	}

	return (int) $state['c'];
}

/**
 * Naikkan counter secara atomik.
 *
 * add_option() memakai INSERT IGNORE sehingga aman untuk request bersamaan.
 * Nilai disimpan sebagai array: c (hitungan) dan t (awal jendela). Bila
 * jendela sudah lewat, counter direset ke 1 (lazy expire).
 *
 * @param string $key    Nama opsi counter.
 * @param int    $window Panjang jendela dalam detik.
 * @return int Hitungan setelah ditambah.
 */
function fresh_limit_bump( $key, $window ) {
	$now = gmdate( 'YmdHis' );

	if ( add_option( $key, array( 'c' => 1, 't' => $now ), '', 'no' ) ) {
		return 1;
	}

	$state = get_option( $key );

	if ( ! is_array( $state ) || ! isset( $state['c'], $state['t'] ) || fresh_seconds_since( $state['t'] ) >= $window ) {
		update_option( $key, array( 'c' => 1, 't' => $now ) );
		return 1;
	}

	$count = (int) $state['c'] + 1;
	update_option( $key, array( 'c' => $count, 't' => $state['t'] ) );

	return $count;
}

/**
 * Klaim kunci dedupe atomik sebelum insert.
 *
 * Nilai kunci: gmdate( 'YmdHis' ) saat proses berjalan, lalu
 * gmdate( 'YmdHis' ) . '|' . referensi setelah pendaftaran tersimpan.
 *
 * @param string $dup_key Nama opsi kunci dedupe.
 * @return string 'duplikat' bila harus diblok, 'baru' bila boleh lanjut insert.
 */
function fresh_dup_claim( $dup_key ) {
	$now = gmdate( 'YmdHis' );

	if ( add_option( $dup_key, $now, '', 'no' ) ) {
		return 'baru';
	}

	$value = (string) get_option( $dup_key, '' );
	$stamp = $value;
	$done  = false !== strpos( $value, '|' );

	if ( $done ) {
		list( $stamp ) = explode( '|', $value, 2 );
	}

	$age = fresh_seconds_since( $stamp );

	// Pendaftaran selesai: dedupe berlaku 24 jam. Kunci menggantung: 10 menit.
	if ( $done ? $age < DAY_IN_SECONDS : $age < 10 * MINUTE_IN_SECONDS ) {
		return 'duplikat';
	}

	// Kunci basi (proses mati) atau jendela dedupe sudah lewat: ambil alih.
	update_option( $dup_key, $now );

	return 'baru';
}

/**
 * Verifikasi hidden field time-trap fc_ts.
 *
 * Tanda tangan HMAC harus cocok dengan wp_salt( 'nonce' ) dan umur formulir
 * antara 3 detik (anti submit instan) dan 24 jam (sesi form).
 *
 * @return bool
 */
function fresh_verify_time_trap() {
	$raw = isset( $_POST['fc_ts'] ) && is_string( $_POST['fc_ts'] ) ? wp_unslash( $_POST['fc_ts'] ) : '';

	if ( ! preg_match( '/^([0-9]{1,12})\|([a-f0-9]{64})$/i', $raw, $match ) ) {
		return false;
	}

	$expected = hash_hmac( 'sha256', $match[1], wp_salt( 'nonce' ) );

	if ( ! hash_equals( $expected, strtolower( $match[2] ) ) ) {
		return false;
	}

	$age = time() - (int) $match[1];

	return $age >= 3 && $age <= DAY_IN_SECONDS;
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
 * Hapus opsi fc_dup_* dan fc_rl_* yang jendelanya sudah lewat.
 */
function fresh_submit_cleanup() {
	global $wpdb;

	$rows = $wpdb->get_results(
		"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'fc_dup%' OR option_name LIKE 'fc_rl%'"
	);

	foreach ( (array) $rows as $row ) {
		$value = maybe_unserialize( $row->option_value );

		if ( 0 === strpos( $row->option_name, 'fc_rl' ) ) {
			$age = is_array( $value ) && isset( $value['t'] ) ? fresh_seconds_since( $value['t'] ) : PHP_INT_MAX;

			if ( $age >= HOUR_IN_SECONDS ) {
				delete_option( $row->option_name );
			}
			continue;
		}

		$stamp = is_string( $value ) ? strtok( $value, '|' ) : '';

		if ( fresh_seconds_since( $stamp ) >= DAY_IN_SECONDS ) {
			delete_option( $row->option_name );
		}
	}
}
add_action( 'fresh_submit_cleanup', 'fresh_submit_cleanup' );
