<?php
/**
 * Anti-automation: rate limit atomik, kunci dedupe, time-trap, dan pembersihan.
 *
 * Semua penulisan counter dan kunci memakai satu pernyataan SQL atomik
 * (INSERT IGNORE / INSERT ... ON DUPLICATE KEY UPDATE) di atas UNIQUE KEY
 * option_name, tanpa read-modify-write, jadi request bersamaan tidak bisa
 * saling menimpa atau menghilangkan hitungan.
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
 * Nama opsi bucket limiter: fc_rl_<scope>_<hash>_<window>_<bucket>.
 *
 * Bucket = floor( time() / window ), jadi jendela berganti sendiri tanpa
 * reset read-modify-write; bucket basi tinggal disapu cron harian.
 *
 * @param string $scope    Cakupan limiter (mis. 'ip', 'em', 'cd', 'filter').
 * @param string $identity Identitas (IP atau email).
 * @param int    $window   Panjang jendela dalam detik.
 * @return string
 */
function fresh_rl_bucket_key( $scope, $identity, $window ) {
	$window = max( 1, (int) $window );

	return 'fc_rl_' . sanitize_key( (string) $scope ) . '_' . md5( (string) $identity ) . '_' . $window . '_' . (int) floor( time() / $window );
}

/**
 * Naikkan counter bucket secara atomik lalu cek batas.
 *
 * Increment terjadi dalam satu pernyataan SQL, jadi N request bersamaan
 * menghasilkan tepat N increment tanpa hitungan hilang. Bila DB gagal,
 * kembalikan false (fail-closed): limit melindungi sumber daya, jadi
 * kegagalan diarahkan ke tolak, bukan lolos.
 *
 * @param string $scope    Cakupan limiter.
 * @param string $identity Identitas (IP atau email).
 * @param int    $max      Jumlah request maksimum per jendela.
 * @param int    $window_seconds Panjang jendela dalam detik.
 * @return bool true bila masih dalam batas (hitungan <= max).
 */
function fresh_rate_allowed( $scope, $identity, $max, $window_seconds ) {
	global $wpdb;

	$window = max( 1, (int) $window_seconds );
	$max    = (int) $max;

	if ( '' === trim( (string) $scope ) || '' === trim( (string) $identity ) || $max < 1 ) {
		return false;
	}

	$key = fresh_rl_bucket_key( $scope, $identity, $window );

	$wpdb->rows_affected = 0;
	$wpdb->query( $wpdb->prepare(
		"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'off') ON DUPLICATE KEY UPDATE option_value = CAST(option_value AS UNSIGNED) + 1",
		$key
	) );

	// Insert baru = 1, update = 2; 0 berarti query gagal.
	if ( (int) $wpdb->rows_affected < 1 ) {
		return false;
	}

	$count = $wpdb->get_var( $wpdb->prepare(
		"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
		$key
	) );

	return null !== $count && (int) $count <= $max;
}

/**
 * Cek cooldown 15 detik per IP tanpa menulis apa pun.
 *
 * Dibaca di awal request; pencatatannya baru dilakukan lewat
 * fresh_rate_allowed( 'cd', ... ) setelah validasi lolos, jadi pengguna
 * yang salah ketik lalu mengoreksi dalam 15 detik tidak kena 429.
 *
 * @param string $ip Alamat IP.
 * @return bool
 */
function fresh_cooldown_active( $ip ) {
	return (int) get_option( fresh_rl_bucket_key( 'cd', $ip, 15 ), 0 ) >= 1;
}

/**
 * Klaim kunci dedupe atomik sebelum insert.
 *
 * INSERT IGNORE di atas UNIQUE KEY option_name memutuskan pemenang di DB:
 * hanya request pertama yang membuat baris (rows_affected 1); request
 * bersamaan gagal insert (rows_affected 0) tanpa bisa menimpa nilai
 * pemenang.
 *
 * @param string $dup_key Nama opsi kunci dedupe.
 * @return array [ bool $menang, string $referensi ]:
 *                menang = boleh lanjut insert;
 *                kalah  = $referensi berisi nomor asli bila pendaftaran
 *                pertama sudah selesai, '' bila kunci masih menggantung.
 */
function fresh_dup_claim( $dup_key ) {
	global $wpdb;

	$wpdb->rows_affected = 0;
	$wpdb->query( $wpdb->prepare(
		"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
		$dup_key,
		gmdate( 'YmdHis' )
	) );

	if ( 1 === (int) $wpdb->rows_affected ) {
		return array( true, '' );
	}

	// Klaim kalah: kunci dipegang proses lain. Nilai 'stamp|referensi' =
	// pendaftaran selesai (dedupe 24 jam); 'stamp' saja = menggantung
	// (10 menit, proses lain masih insert).
	$value = (string) get_option( $dup_key, '' );
	$parts = explode( '|', $value, 2 );
	$done  = 2 === count( $parts );
	$age   = fresh_seconds_since( $parts[0] );

	if ( $done ? $age < DAY_IN_SECONDS : $age < 10 * MINUTE_IN_SECONDS ) {
		return array( false, $done ? $parts[1] : '' );
	}

	// Kunci basi (proses mati) atau jendela dedupe sudah lewat: lepas lalu
	// klaim ulang; INSERT IGNORE kembali memutuskan pemenang secara atomik.
	delete_option( $dup_key );

	$wpdb->rows_affected = 0;
	$wpdb->query( $wpdb->prepare(
		"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
		$dup_key,
		gmdate( 'YmdHis' )
	) );

	return array( 1 === (int) $wpdb->rows_affected, '' );
}

/**
 * Umur hidden field time-trap fc_ts dalam detik, atau false bila tidak valid.
 *
 * Tanda tangan HMAC harus cocok dengan wp_salt( 'nonce' ). Umur bisa negatif
 * bila jam klien berjalan di depan; pemanggil yang memutuskan batasnya.
 *
 * @return int|false
 */
function fresh_time_trap_age() {
	$raw = isset( $_POST['fc_ts'] ) && is_string( $_POST['fc_ts'] ) ? wp_unslash( $_POST['fc_ts'] ) : '';

	if ( ! preg_match( '/^([0-9]{1,12})\|([a-f0-9]{64})$/i', $raw, $match ) ) {
		return false;
	}

	$expected = hash_hmac( 'sha256', $match[1], wp_salt( 'nonce' ) );

	if ( ! hash_equals( $expected, strtolower( $match[2] ) ) ) {
		return false;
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
 * Hapus opsi fc_dup_* dan fc_rl_* yang jendelanya sudah lewat.
 */
function fresh_submit_cleanup() {
	global $wpdb;

	$rows = $wpdb->get_results(
		"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'fc_dup%' OR option_name LIKE 'fc_rl_%'"
	);

	$now = time();

	foreach ( (array) $rows as $row ) {
		$name  = $row->option_name;
		$value = (string) $row->option_value;

		if ( 0 === strpos( $name, 'fc_dup' ) ) {
			$parts = explode( '|', $value, 2 );
			$limit = 2 === count( $parts ) ? DAY_IN_SECONDS : 10 * MINUTE_IN_SECONDS;

			if ( fresh_seconds_since( $parts[0] ) >= $limit ) {
				delete_option( $name );
			}
			continue;
		}

		// fc_rl_<scope>_<hash>_<window>_<bucket>: hapus bila jendela bucket
		// sudah terganti sepenuhnya, nilainya tidak dibaca lagi.
		if ( preg_match( '/^fc_rl_[a-z0-9_-]+_[0-9a-f]{32}_(\d+)_(\d+)$/', $name, $m ) ) {
			if ( ( (int) $m[2] + 1 ) * (int) $m[1] <= $now ) {
				delete_option( $name );
			}
			continue;
		}

		// Sisa format lama tanpa pola bucket: buang.
		delete_option( $name );
	}
}
add_action( 'fresh_submit_cleanup', 'fresh_submit_cleanup' );
