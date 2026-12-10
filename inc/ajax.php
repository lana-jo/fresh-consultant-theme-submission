<?php
/**
 * AJAX: filter dan pencarian katalog pelatihan.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Potong string maksimal $max karakter (aman multibyte).
 *
 * @param string $value Nilai yang sudah bersih.
 * @param int    $max   Batas maksimum karakter.
 * @return string
 */
function fresh_truncate_chars( $value, $max ) {
	return function_exists( 'mb_substr' )
		? mb_substr( $value, 0, $max, 'UTF-8' )
		: substr( $value, 0, $max );
}

/**
 * Bersihkan dan validasi filter dari request.
 *
 * @return array
 */
function fresh_read_filters() {
	$metode_allowed    = array( '', 'Online', 'Offline', 'Hybrid' );
	$urut_allowed      = array( 'terbaru', 'tanggal', 'nama' );
	$sertifikasi_allow = array( '', '0', '1' );

	$metode      = isset( $_POST['metode'] ) && is_string( $_POST['metode'] ) ? sanitize_text_field( wp_unslash( $_POST['metode'] ) ) : '';
	$urut        = isset( $_POST['urutkan'] ) && is_string( $_POST['urutkan'] ) ? sanitize_key( wp_unslash( $_POST['urutkan'] ) ) : 'terbaru';
	$sertifikasi = isset( $_POST['sertifikasi'] ) && is_string( $_POST['sertifikasi'] ) ? sanitize_key( wp_unslash( $_POST['sertifikasi'] ) ) : '';
	$search      = isset( $_POST['fc_q'] ) && is_string( $_POST['fc_q'] ) ? sanitize_text_field( wp_unslash( $_POST['fc_q'] ) ) : '';
	$lokasi      = isset( $_POST['lokasi'] ) && is_string( $_POST['lokasi'] ) ? sanitize_text_field( wp_unslash( $_POST['lokasi'] ) ) : '';

	return array(
		'search'      => fresh_truncate_chars( $search, 100 ),
		'kategori'    => isset( $_POST['kategori'] ) ? absint( $_POST['kategori'] ) : 0,
		'metode'      => in_array( $metode, $metode_allowed, true ) ? $metode : '',
		'sertifikasi' => in_array( $sertifikasi, $sertifikasi_allow, true ) ? $sertifikasi : '',
		'lokasi'      => fresh_truncate_chars( $lokasi, 100 ),
		'urutkan'     => in_array( $urut, $urut_allowed, true ) ? $urut : 'terbaru',
		'page_s'      => isset( $_POST['page_s'] ) ? max( 1, min( 50, absint( $_POST['page_s'] ) ) ) : 1,
		'page_n'      => isset( $_POST['page_n'] ) ? max( 1, min( 50, absint( $_POST['page_n'] ) ) ) : 1,
	);
}

/**
 * Render kartu pelatihan dari sebuah query menjadi HTML.
 *
 * @param WP_Query $query Query pelatihan.
 * @return string
 */
function fresh_render_cards( $query ) {
	$html = '';

	if ( ! $query->have_posts() ) {
		ob_start();
		get_template_part( 'template-parts/empty-state', null, array(
			'reset' => true,
		) );
		return ob_get_clean();
	}

	while ( $query->have_posts() ) {
		$query->the_post();
		ob_start();
		get_template_part( 'template-parts/card-pelatihan' );
		$html .= ob_get_clean();
	}
	wp_reset_postdata();

	return $html;
}

/**
 * Catat kunci cache agar bisa dihapus saat ada pelatihan berubah.
 *
 * Daftar dibatasi 100 kunci. Bila daftar penuh dan kunci belum tercatat,
 * kunci diabaikan: transient tidak ditulis dan respons dihitung live
 * sampai flush berikutnya, sehingga daftar selalu bisa dihapus habis.
 *
 * @param string $cache_key Kunci transient.
 * @return bool True bila kunci tercatat dan transient boleh ditulis.
 */
function fresh_filter_cache_track( $cache_key ) {
	$keys = get_option( 'fc_filter_cache_keys', array() );
	$keys = is_array( $keys ) ? $keys : array();

	if ( count( $keys ) >= 100 && ! in_array( $cache_key, $keys, true ) ) {
		return false;
	}

	$keys[] = $cache_key;
	$keys   = array_values( array_unique( $keys ) );

	update_option( 'fc_filter_cache_keys', $keys );

	return true;
}

/**
 * Hapus semua cache respons filter.
 */
function fresh_filter_cache_flush() {
	$keys = get_option( 'fc_filter_cache_keys', array() );

	if ( is_array( $keys ) ) {
		foreach ( $keys as $cache_key ) {
			delete_transient( $cache_key );
		}
	}

	delete_option( 'fc_filter_cache_keys' );
}
add_action( 'save_post_pelatihan', 'fresh_filter_cache_flush' );

/**
 * Susun respons filter: html + page map per bagian.
 *
 * @param array $filters Filter yang sudah bersih.
 * @return array
 */
function fresh_filter_response( $filters ) {
	$page_map = array( 's' => $filters['page_s'], 'n' => $filters['page_n'] );
	$response = array( 'sertifikasi' => $filters['sertifikasi'] );

	foreach ( array( 's', 'n' ) as $key ) {
		$hidden = ( 's' === $key && '0' === $filters['sertifikasi'] )
			|| ( 'n' === $key && '1' === $filters['sertifikasi'] );

		$response[ 'page_' . $key ] = $page_map[ $key ];

		if ( $hidden ) {
			$response[ 'html_' . $key ]  = '';
			$response[ 'pages_' . $key ] = 0;
			continue;
		}

		$query = new WP_Query( fresh_filter_query_args( $filters, 's' === $key ? 1 : 0, $key ) );

		$response[ 'html_' . $key ]  = fresh_render_cards( $query );
		$response[ 'pages_' . $key ] = (int) $query->max_num_pages;
	}

	return $response;
}

/**
 * Endpoint AJAX filter pelatihan (tamu maupun login).
 */
function fresh_ajax_filter_pelatihan() {
	// Throttle per IP sebelum proses: 30 permintaan per 60 detik.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '';

	if ( function_exists( 'fresh_rate_allowed' ) && ! fresh_rate_allowed( 'filter', $ip, 30, 60 ) ) {
		wp_send_json_error( array( 'message' => __( 'Terlalu banyak permintaan. Tunggu sebentar.', 'fresh-consultant' ) ), 429 );
	}

	$nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_key( wp_unslash( $_POST['nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'fc_ajax' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sesi kedaluwarsa. Muat ulang halaman.', 'fresh-consultant' ) ), 403 );
	}

	$filters   = fresh_read_filters();
	$cache_key = 'fc_filter_' . md5( serialize( $filters ) );
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		wp_send_json_success( $cached );
	}

	$response = fresh_filter_response( $filters );

	if ( fresh_filter_cache_track( $cache_key ) ) {
		set_transient( $cache_key, $response, 5 * MINUTE_IN_SECONDS );
	}

	wp_send_json_success( $response );
}
add_action( 'wp_ajax_fc_filter_pelatihan', 'fresh_ajax_filter_pelatihan' );
add_action( 'wp_ajax_nopriv_fc_filter_pelatihan', 'fresh_ajax_filter_pelatihan' );
