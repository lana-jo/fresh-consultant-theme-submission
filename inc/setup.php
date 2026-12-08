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
