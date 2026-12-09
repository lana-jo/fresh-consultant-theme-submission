<?php
/**
 * Fresh Consultant theme bootstrap.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FRESH_VERSION', '1.0.0' );
define( 'FRESH_DIR', get_template_directory() );
define( 'FRESH_URI', get_template_directory_uri() );

require_once FRESH_DIR . '/inc/setup.php';
require_once FRESH_DIR . '/inc/icons.php';
require_once FRESH_DIR . '/inc/cpt.php';
require_once FRESH_DIR . '/inc/metabox.php';
require_once FRESH_DIR . '/inc/helpers.php';
require_once FRESH_DIR . '/inc/render.php';
require_once FRESH_DIR . '/inc/ajax.php';
require_once FRESH_DIR . '/inc/disposable-email.php';
require_once FRESH_DIR . '/inc/registration.php';

/**
 * Enqueue satu stylesheet tema dengan versi filemtime.
 *
 * @param string $handle Handle style.
 * @param string $path   Path relatif dari root tema.
 * @param array  $deps   Handle dependensi.
 */
function fresh_enqueue_style( $handle, $path, $deps = array() ) {
	$file = FRESH_DIR . '/' . $path;
	wp_enqueue_style(
		$handle,
		FRESH_URI . '/' . $path,
		$deps,
		file_exists( $file ) ? (string) filemtime( $file ) : FRESH_VERSION
	);
}

/**
 * Enqueue stylesheet dan script tema secara kondisional.
 */
function fresh_enqueue_assets() {
	wp_enqueue_style(
		'fresh-inter',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap',
		array(),
		null
	);

	$base_styles = array(
		'fresh-style'      => 'style.css',
		'fresh-layout'     => 'assets/css/layout.css',
		'fresh-components' => 'assets/css/components.css',
		'fresh-loading'    => 'assets/css/loading.css',
		'fresh-responsive' => 'assets/css/responsive.css',
	);

	foreach ( $base_styles as $handle => $path ) {
		$deps = 'fresh-style' === $handle ? array( 'fresh-inter' ) : array( 'fresh-style' );
		fresh_enqueue_style( $handle, $path, $deps );
	}

	$page_styles = array(
		'fresh-pages-home'   => array( 'assets/css/pages-home.css', is_front_page() || is_post_type_archive( 'pelatihan' ) || is_404() ),
		'fresh-pages-blog'   => array( 'assets/css/pages-blog.css', is_home() || is_search() || ( is_archive() && ! is_post_type_archive( 'pelatihan' ) ) ),
		'fresh-pages-detail' => array( 'assets/css/pages-detail.css', is_singular( 'pelatihan' ) ),
		'fresh-pages-wizard' => array( 'assets/css/pages-wizard.css', is_page( 'pendaftaran' ) ),
	);

	foreach ( $page_styles as $handle => $config ) {
		if ( $config[1] ) {
			fresh_enqueue_style( $handle, $config[0], array( 'fresh-style' ) );
		}
	}

	$scripts = array(
		'fresh-main'       => array( 'assets/js/main.js', array(), true ),
		'fresh-validation' => array( 'assets/js/validation.js', array( 'fresh-main' ), true ),
		'fresh-catalog'    => array( 'assets/js/catalog.js', array( 'fresh-main' ), is_front_page() || is_post_type_archive( 'pelatihan' ) ),
		'fresh-form'       => array( 'assets/js/form.js', array( 'fresh-validation' ), is_singular( 'pelatihan' ) ),
		'fresh-wizard'     => array( 'assets/js/wizard.js', array( 'fresh-validation' ), is_page( 'pendaftaran' ) ),
	);

	foreach ( $scripts as $handle => $config ) {
		if ( ! $config[2] ) {
			continue;
		}
		wp_enqueue_script(
			$handle,
			FRESH_URI . '/' . $config[0],
			$config[1],
			(string) filemtime( FRESH_DIR . '/' . $config[0] ),
			true
		);
	}

	wp_localize_script(
		'fresh-main',
		'freshData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'fc_ajax' ),
			'i18n'    => array(
				'empty'          => __( 'Belum ada pelatihan yang cocok dengan filter.', 'fresh-consultant' ),
				'error'          => __( 'Terjadi kendala jaringan. Coba lagi sebentar.', 'fresh-consultant' ),
				'sending'        => __( 'Mengirim...', 'fresh-consultant' ),
				'required'       => __( 'Bagian ini wajib diisi.', 'fresh-consultant' ),
				'invalidEmail'   => __( 'Format email belum benar. Contoh: nama@perusahaan.com', 'fresh-consultant' ),
				'invalidPhone'   => __( 'Nomor HP harus 9-16 digit angka.', 'fresh-consultant' ),
				'invalidPeserta' => __( 'Jumlah peserta harus antara 1 dan 500.', 'fresh-consultant' ),
				'invalidName'    => __( 'Nama hanya boleh berisi huruf, titik, apostrof, dan tanda hubung.', 'fresh-consultant' ),
				'disposableEmail' => __( 'Email sementara tidak dapat digunakan. Gunakan email aktif Anda.', 'fresh-consultant' ),
				'checkStep'      => __( 'Periksa kembali data pada langkah ini.', 'fresh-consultant' ),
				'checkForm'      => __( 'Periksa kembali data yang belum lengkap.', 'fresh-consultant' ),
				'successTitle'   => __( 'Pendaftaran Terkirim', 'fresh-consultant' ),
				'successCta'     => __( 'Kembali ke Katalog', 'fresh-consultant' ),
				'refLabel'       => __( 'Nomor referensi', 'fresh-consultant' ),
				'stepOf'         => __( 'Langkah %1$d dari %2$d', 'fresh-consultant' ),
				'stepNames'      => array(
					1 => __( 'Kebutuhan Pelatihan', 'fresh-consultant' ),
					2 => __( 'Data Pribadi', 'fresh-consultant' ),
					3 => __( 'Konfirmasi', 'fresh-consultant' ),
				),
				'page'           => __( 'Halaman', 'fresh-consultant' ),
				'prevPage'       => __( 'Halaman sebelumnya', 'fresh-consultant' ),
				'nextPage'       => __( 'Halaman berikutnya', 'fresh-consultant' ),
				'closeToast'     => __( 'Tutup', 'fresh-consultant' ),
				'summaryJudul'      => __( 'Judul Pelatihan', 'fresh-consultant' ),
				'summaryPeserta'    => __( 'Jumlah Peserta', 'fresh-consultant' ),
				'summaryPerusahaan' => __( 'Nama Perusahaan', 'fresh-consultant' ),
				'summaryNama'       => __( 'Nama Lengkap', 'fresh-consultant' ),
				'summaryJabatan'    => __( 'Jabatan', 'fresh-consultant' ),
				'summaryEmail'      => __( 'Email', 'fresh-consultant' ),
				'summaryPhone'      => __( 'No HP', 'fresh-consultant' ),
			),
			'homeUrl' => home_url( '/' ),
			'disposableTokens' => array_values( array_filter( array_unique( fresh_disposable_email_rules() ) ) ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fresh_enqueue_assets' );

/**
 * Preconnect ke host font Google agar font Inter cepat termuat.
 *
 * @param array  $hints         Daftar resource hint.
 * @param string $relation_type Jenis relasi.
 * @return array
 */
function fresh_resource_hints( $hints, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $hints;
}
add_filter( 'wp_resource_hints', 'fresh_resource_hints', 10, 2 );
