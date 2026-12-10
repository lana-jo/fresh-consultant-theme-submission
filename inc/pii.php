<?php
/**
 * Enkripsi PII pendaftaran dan job retensi data.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kunci enkripsi 32 byte untuk sodium_crypto_secretbox.
 *
 * Utamakan constant FRESH_PII_KEY (didefinisikan di wp-config.php lewat
 * environment/secret manager). Fallback memakai turunan wp_salt( 'auth' ):
 * cukup aman selama salt tidak berubah, tetapi mengganti salt di
 * wp-config.php membuat data lama tidak bisa didekripsi lagi.
 *
 * @return string
 */
function fresh_pii_key() {
	$source = defined( 'FRESH_PII_KEY' ) && is_string( FRESH_PII_KEY ) && '' !== FRESH_PII_KEY
		? FRESH_PII_KEY
		: wp_salt( 'auth' );

	return substr( hash( 'sha256', $source, true ), 0, 32 );
}

/**
 * Enkripsi nilai PII menjadi base64( nonce . ciphertext ).
 *
 * Nonce acak 24 byte dibuat per nilai, jadi nilai sama tidak menghasilkan
 * ciphertext yang sama.
 *
 * @param string $plain Nilai plaintext.
 * @return string Ciphertext base64, atau '' bila kosong atau sodium tak tersedia.
 */
function fresh_encrypt_pii( $plain ) {
	$plain = (string) $plain;

	if ( '' === $plain ) {
		return '';
	}

	if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
		static $warned = false;

		if ( ! $warned ) {
			$warned = true;
			error_log( '[fresh-consultant] Ekstensi sodium tidak tersedia: email dan no HP pendaftaran ini tidak ikut tersimpan. Aktifkan ekstensi sodium di PHP agar PII terenkripsi.' );
		}

		return '';
	}

	$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$cipher = sodium_crypto_secretbox( $plain, $nonce, fresh_pii_key() );

	return base64_encode( $nonce . $cipher );
}

/**
 * Dekripsi nilai PII hasil fresh_encrypt_pii().
 *
 * @param string $cipher Nilai tersimpan (base64 nonce + ciphertext).
 * @return string Plaintext, atau '' bila kosong atau gagal dekripsi.
 */
function fresh_decrypt_pii( $cipher ) {
	$cipher = (string) $cipher;

	if ( '' === $cipher || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
		return '';
	}

	$raw = base64_decode( $cipher, true );

	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}

	$nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$box   = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$plain = sodium_crypto_secretbox_open( $box, $nonce, fresh_pii_key() );

	return false === $plain ? '' : $plain;
}

/**
 * Jadwalkan cron retensi harian bila belum ada.
 */
function fresh_schedule_pii_retention() {
	if ( ! wp_next_scheduled( 'fresh_pii_retention' ) ) {
		wp_schedule_event( time(), 'daily', 'fresh_pii_retention' );
	}
}
add_action( 'after_switch_theme', 'fresh_schedule_pii_retention' );
add_action( 'admin_init', 'fresh_schedule_pii_retention' );

/**
 * Hapus post pendaftaran lebih tua dari 12 bulan (batasi masa simpan PII).
 */
function fresh_pii_retention_cleanup() {
	$query = new WP_Query( array(
		'post_type'      => 'pendaftaran',
		// 'any' meng-exclude trash; retensi wajib menyapu pendaftaran di trash juga.
		'post_status'    => array( 'private', 'trash' ),
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'date_query'     => array(
			array(
				// post_date tercover indeks type_status_date; post_date_gmt tidak.
				'column' => 'post_date',
				'before' => gmdate( 'Y-m-d H:i:s', time() - 365 * DAY_IN_SECONDS ),
			),
		),
	) );

	foreach ( $query->posts as $post_id ) {
		wp_delete_post( (int) $post_id, true );
	}
}
add_action( 'fresh_pii_retention', 'fresh_pii_retention_cleanup' );
