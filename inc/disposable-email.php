<?php
/**
 * Daftar dan deteksi penyedia email sementara (sekali pakai).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Domain blokir beserta token heuristiknya.
 *
 * Token dipakai untuk menangkap domain alias seperti foo-tempmail.xyz.
 *
 * @return array Bentuk domain => token.
 */
function fresh_disposable_email_rules() {
	return array(
		'mailinator.com'    => 'mailinator',   '10minutemail.com'  => '10minute',
		'guerrillamail.com' => 'guerrilla',    'yopmail.com'       => 'yopmail',
		'temp-mail.org'     => 'temp-mail',    'throwawaymail.com' => 'throwaway',
		'getnada.com'       => 'getnada',      'dispostable.com'   => 'dispostable',
		'sharklasers.com'   => 'sharklasers',  'trashmail.com'     => 'trashmail',
		'maildrop.cc'       => 'maildrop',     'mailnesia.com'     => 'mailnesia',
		'tempmail.net'      => 'tempmail',     'fakeinbox.com'     => 'fakeinbox',
		'spamgourmet.com'   => 'spamgourmet',  'mailcatch.com'     => 'mailcatch',
		'mintemail.com'     => 'mintemail',
		'tempinbox.com'     => 'tempinbox',
	);
}

/**
 * Deteksi email sementara dari domain pengirimnya.
 *
 * @param string $email Email yang formatnya sudah lolos validasi.
 * @return bool True bila email berasal dari penyedia email sementara.
 */
function fresh_is_disposable_email( $email ) {
	$at     = strrpos( $email, '@' );
	$domain = false === $at ? '' : strtolower( substr( $email, $at + 1 ) );
	if ( '' === $domain ) {
		return false;
	}

	$rules = fresh_disposable_email_rules();

	if ( isset( $rules[ $domain ] ) ) {
		return true;
	}

	foreach ( $rules as $token ) {
		if ( '' !== $token && false !== strpos( $domain, $token ) ) {
			return true;
		}
	}

	return false;
}
