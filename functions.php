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
require_once FRESH_DIR . '/inc/registration.php';

/**
 * Enqueue stylesheet dan script tema.
 */
function fresh_enqueue_assets() {
	$styles = array(
		'base'        => 'style.css',
		'layout'      => 'assets/css/layout.css',
		'footer'      => 'assets/css/footer.css',
		'components'  => 'assets/css/components.css',
		'forms'       => 'assets/css/forms.css',
		'widgets'     => 'assets/css/widgets.css',
		'pages-home'  => 'assets/css/pages-home.css',
		'pages-detail'=> 'assets/css/pages-detail.css',
		'pages-wizard'=> 'assets/css/pages-wizard.css',
		'responsive'  => 'assets/css/responsive.css',
	);

	$deps = array();
	foreach ( $styles as $handle => $path ) {
		$file = FRESH_DIR . '/' . $path;
		wp_enqueue_style(
			'fresh-' . $handle,
			FRESH_URI . '/' . $path,
			$deps,
			file_exists( $file ) ? (string) filemtime( $file ) : FRESH_VERSION
		);
		$deps[] = 'fresh-' . $handle;
	}

	$scripts = array(
		'fresh-main'    => array( 'assets/js/main.js', array() ),
		'fresh-catalog' => array( 'assets/js/catalog.js', array( 'fresh-main' ) ),
		'fresh-form'    => array( 'assets/js/form.js', array( 'fresh-main' ) ),
		'fresh-wizard'  => array( 'assets/js/wizard.js', array( 'fresh-main' ) ),
	);

	foreach ( $scripts as $handle => $config ) {
		wp_enqueue_script(
			$handle,
			FRESH_URI . '/' . $config[0],
			$config[1],
			filemtime( FRESH_DIR . '/' . $config[0] ),
			true
		);
	}

	wp_localize_script(
		'fresh-main',
		'freshData',
		array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'fc_ajax' ),
			'i18n'     => array(
				'empty'   => __( 'Belum ada pelatihan yang cocok dengan filter.', 'fresh-consultant' ),
				'error'   => __( 'Terjadi kendala jaringan. Coba lagi sebentar.', 'fresh-consultant' ),
				'sending' => __( 'Mengirim...', 'fresh-consultant' ),
			),
			'homeUrl'  => home_url( '/' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fresh_enqueue_assets' );
