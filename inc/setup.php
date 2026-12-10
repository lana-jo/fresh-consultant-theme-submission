<?php
/**
 * Setup tema: dukungan fitur, menu, dan ukuran gambar.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function fresh_theme_setup() {
	load_theme_textdomain( 'fresh-consultant', FRESH_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 60,
		'width'       => 220,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array(
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
		'style',
		'script',
	) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	register_nav_menus( array(
		'primary' => __( 'Menu Utama', 'fresh-consultant' ),
		'footer'  => __( 'Menu Footer', 'fresh-consultant' ),
	) );

	add_image_size( 'fc-card', 400, 300, true );
	add_image_size( 'fc-hero', 900, 600, true );
}
add_action( 'after_setup_theme', 'fresh_theme_setup' );

/**
 * Tambahkan slug halaman ke body class untuk styling spesifik.
 *
 * @param array $classes Body classes.
 * @return array
 */
function fresh_body_class( $classes ) {
	if ( is_singular() ) {
		$classes[] = 'page-' . get_post_field( 'post_name' );
	}
	return $classes;
}
add_filter( 'body_class', 'fresh_body_class' );

/**
 * Fallback menu bila belum ada menu yang diatur.
 */
function fresh_menu_fallback() {
	echo '<ul class="fc-nav__list">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Beranda', 'fresh-consultant' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/tentang-kami' ) ) . '">' . esc_html__( 'Tentang Kami', 'fresh-consultant' ) . '</a></li>';
	echo '<li><a href="' . esc_url( get_post_type_archive_link( 'pelatihan' ) ) . '">' . esc_html__( 'Pelatihan', 'fresh-consultant' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/kontak' ) ) . '">' . esc_html__( 'Kontak', 'fresh-consultant' ) . '</a></li>';
	echo '</ul>';
}

/**
 * Daftarkan query var halaman section katalog non sertifikasi.
 *
 * @param array $vars Query vars publik.
 * @return array
 */
function fresh_register_query_vars( $vars ) {
	$vars[] = 'paged_n';
	return $vars;
}
add_filter( 'query_vars', 'fresh_register_query_vars' );

/**
 * Pagination artikel blog dan hasil pencarian.
 *
 * Markup manual dari paginate_links() dengan class .fc-page supaya konsisten
 * dengan pagination katalog di inc/render.php.
 */
function fresh_post_pagination() {
	global $wp_query;

	$total   = (int) $wp_query->max_num_pages;
	$current = max( 1, (int) get_query_var( 'paged' ) );

	if ( $total < 2 ) {
		return;
	}

	$links = paginate_links( array(
		'total'     => $total,
		'current'   => $current,
		'mid_size'  => 2,
		'type'      => 'array',
		'prev_text' => '<span class="fc-sr-only">' . esc_html__( 'Halaman sebelumnya', 'fresh-consultant' ) . '</span><span aria-hidden="true">' . esc_html( '‹' ) . '</span>',
		'next_text' => '<span class="fc-sr-only">' . esc_html__( 'Halaman berikutnya', 'fresh-consultant' ) . '</span><span aria-hidden="true">' . esc_html( '›' ) . '</span>',
	) );

	if ( empty( $links ) ) {
		return;
	}

	echo '<nav class="fc-pagination" aria-label="' . esc_attr__( 'Navigasi halaman', 'fresh-consultant' ) . '">';

	foreach ( $links as $link ) {
		if ( false === strpos( $link, 'class=' ) ) {
			// Titik-titik pemisah halaman: paginate_links() mengembalikannya tanpa elemen.
			echo '<span class="fc-page fc-page--dots" aria-hidden="true">&hellip;</span>';
			continue;
		}

		if ( false !== strpos( $link, 'page-numbers dots' ) ) {
			$class = 'fc-page fc-page--dots';
		} elseif ( false !== strpos( $link, 'page-numbers current' ) ) {
			$class = 'fc-page is-active';
		} else {
			$class = 'fc-page';
		}

		// Output paginate_links() sudah di-escape oleh WordPress core.
		$html = preg_replace( '/class="[^"]*page-numbers[^"]*"/', 'class="' . $class . '"', $link );

		// WP 4.9+ sudah mengirim aria-current="page" untuk halaman aktif; tambahkan bila belum ada.
		if ( 'fc-page is-active' === $class && false === strpos( $html, 'aria-current' ) ) {
			$html = preg_replace( '/<span /', '<span aria-current="page" ', $html, 1 );
		}

		echo $html;
	}

	echo '</nav>';
}
