<?php
/**
 * Render bagian katalog dan pagination per bagian.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render satu bagian grid pelatihan (Sertifikasi / Non Sertifikasi).
 *
 * @param string $key          Kunci bagian untuk AJAX: 's' atau 'n'.
 * @param int    $sertifikasi  1 = sertifikasi, 0 = non sertifikasi.
 * @param int    $paged        Halaman awal.
 */
function fresh_render_section( $key, $sertifikasi, $paged = 1 ) {
	$args  = fresh_filter_query_args( array(
		'search'      => get_search_query( false ),
		'kategori'    => 0,
		'metode'      => '',
		'sertifikasi' => '',
		'lokasi'      => '',
		'urutkan'     => 'terbaru',
		'page_s'      => $paged,
		'page_n'      => $paged,
	), $sertifikasi );
	$query = new WP_Query( $args );

	printf( '<div class="fc-grid" data-grid="%s">', esc_attr( $key ) );

	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/card-pelatihan' );
		}
	} else {
		echo '<p class="fc-empty">' . esc_html__( 'Belum ada pelatihan yang cocok dengan filter.', 'fresh-consultant' ) . '</p>';
	}
	wp_reset_postdata();

	echo '</div>';

	fresh_pagination( $key, (int) $query->max_num_pages, $paged );
}

/**
 * Navigasi halaman per bagian; JS akan mencegat klik untuk AJAX.
 *
 * @param string $key      Kunci bagian.
 * @param int    $pages    Jumlah halaman.
 * @param int    $current  Halaman aktif.
 */
function fresh_pagination( $key, $pages, $current ) {
	if ( $pages < 2 ) {
		return;
	}

	$param = 's' === $key ? 'paged' : 'paged_n';

	echo '<nav class="fc-pagination" data-pagination="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'Navigasi pelatihan', 'fresh-consultant' ) . '">';

	if ( $current > 1 ) {
		$url = add_query_arg( $param, $current - 1, home_url( '/' ) );
		printf(
			'<a class="fc-page" href="%s" data-page="%d">%s</a>',
			esc_url( $url . '#sertifikasi' ),
			$current - 1,
			esc_html__( '&lsaquo;', 'fresh-consultant' )
		);
	}

	for ( $i = 1; $i <= $pages; $i++ ) {
		$url   = add_query_arg( $param, $i, home_url( '/' ) );
		$class = 'fc-page' . ( $i === $current ? ' is-active' : '' );
		printf(
			'<a class="%1$s" href="%2$s" data-page="%3$d">%3$d</a>',
			esc_attr( $class ),
			esc_url( $url . '#sertifikasi' ),
			$i
		);
	}

	if ( $current < $pages ) {
		$url = add_query_arg( $param, $current + 1, home_url( '/' ) );
		printf(
			'<a class="fc-page" href="%s" data-page="%d">%s</a>',
			esc_url( $url . '#sertifikasi' ),
			$current + 1,
			esc_html__( '&rsaquo;', 'fresh-consultant' )
		);
	}

	echo '</nav>';
}
