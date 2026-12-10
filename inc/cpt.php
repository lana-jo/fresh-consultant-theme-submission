<?php
/**
 * Custom Post Type: pelatihan dan pendaftaran.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function fresh_register_post_types() {
	register_post_type( 'pelatihan', array(
		'labels' => array(
			'name'          => __( 'Pelatihan', 'fresh-consultant' ),
			'singular_name' => __( 'Pelatihan', 'fresh-consultant' ),
			'add_new_item'  => __( 'Tambah Pelatihan', 'fresh-consultant' ),
			'edit_item'     => __( 'Edit Pelatihan', 'fresh-consultant' ),
			'search_items'  => __( 'Cari Pelatihan', 'fresh-consultant' ),
		),
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'pelatihan' ),
		'menu_icon'    => 'dashicons-welcome-learn-more',
		'menu_position'=> 20,
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		'show_in_rest' => true,
	) );

	register_post_type( 'pendaftaran', array(
		'labels' => array(
			'name'          => __( 'Pendaftaran', 'fresh-consultant' ),
			'singular_name' => __( 'Pendaftaran', 'fresh-consultant' ),
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'menu_icon'     => 'dashicons-email-alt',
		'menu_position' => 21,
		'supports'      => array( 'title' ),
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		'capabilities'    => array(
			'edit_posts'           => 'manage_options',
			'edit_others_posts'    => 'manage_options',
			'publish_posts'        => 'manage_options',
			'delete_posts'         => 'manage_options',
			'delete_others_posts'  => 'manage_options',
			'delete_private_posts' => 'manage_options',
			'edit_private_posts'   => 'manage_options',
			'read_private_posts'   => 'manage_options',
		),
	) );
}
add_action( 'init', 'fresh_register_post_types' );

function fresh_register_taxonomies() {
	register_taxonomy( 'fc_kategori', 'pelatihan', array(
		'labels' => array(
			'name'          => __( 'Kategori Pelatihan', 'fresh-consultant' ),
			'singular_name' => __( 'Kategori', 'fresh-consultant' ),
			'add_new_item'  => __( 'Tambah Kategori', 'fresh-consultant' ),
		),
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite'      => array( 'slug' => 'kategori-pelatihan' ),
	) );
}
add_action( 'init', 'fresh_register_taxonomies' );

/**
 * Kolom kustom di daftar pendaftaran agar admin mudah memantau.
 *
 * @param array $columns Kolom bawaan.
 * @return array
 */
function fresh_pendaftaran_columns( $columns ) {
	return array(
		'cb'        => isset( $columns['cb'] ) ? $columns['cb'] : '',
		'title'     => __( 'Nama Pendaftar', 'fresh-consultant' ),
		'fc_email'  => __( 'Email', 'fresh-consultant' ),
		'fc_hp'     => __( 'No HP', 'fresh-consultant' ),
		'fc_judul'  => __( 'Pelatihan', 'fresh-consultant' ),
		'date'      => __( 'Tanggal', 'fresh-consultant' ),
	);
}
add_filter( 'manage_pendaftaran_posts_columns', 'fresh_pendaftaran_columns' );

/**
 * Mask email untuk tampilan admin: a***@domain.com.
 *
 * @param string $email Email plaintext.
 * @return string
 */
function fresh_mask_email( $email ) {
	$email = (string) $email;

	if ( false === strpos( $email, '@' ) ) {
		return '';
	}

	list( $local, $domain ) = explode( '@', $email, 2 );

	return substr( $local, 0, 1 ) . '***@' . $domain;
}

/**
 * Mask nomor HP untuk tampilan admin: 0812****45.
 *
 * @param string $phone Nomor HP plaintext.
 * @return string
 */
function fresh_mask_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );

	if ( '' === $digits ) {
		return '';
	}

	if ( strlen( $digits ) <= 6 ) {
		return substr( $digits, 0, 1 ) . '****';
	}

	return substr( $digits, 0, 4 ) . '****' . substr( $digits, -2 );
}

/**
 * Isi kolom kustom pendaftaran.
 *
 * @param string $column  Nama kolom.
 * @param int    $post_id ID post.
 */
function fresh_pendaftaran_columns_content( $column, $post_id ) {
	if ( 'fc_email' === $column ) {
		$email = fresh_decrypt_pii( get_post_meta( $post_id, 'fc_email', true ) );
		echo esc_html( fresh_mask_email( $email ) );
	}
	if ( 'fc_hp' === $column ) {
		$phone = fresh_decrypt_pii( get_post_meta( $post_id, 'fc_no_hp', true ) );
		echo esc_html( fresh_mask_phone( $phone ) );
	}
	if ( 'fc_judul' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'fc_judul_pelatihan', true ) );
	}
}
add_action( 'manage_pendaftaran_posts_custom_column', 'fresh_pendaftaran_columns_content', 10, 2 );
