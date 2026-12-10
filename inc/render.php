<?php
/**
 * Query dan render bagian katalog pelatihan (Sertifikasi / Non Sertifikasi).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Klausa meta_query sertifikasi. Non sertifikasi mencakup nilai '0'
 * dan post lama yang belum punya meta fc_sertifikasi.
 *
 * @param int $sertifikasi 1 = sertifikasi, 0 = non sertifikasi.
 * @return array
 */
function fresh_sertifikasi_clause( $sertifikasi ) {
	if ( 0 === (int) $sertifikasi ) {
		return array(
			'relation' => 'OR',
			array(
				'key'   => 'fc_sertifikasi',
				'value' => '0',
			),
			array(
				'key'     => 'fc_sertifikasi',
				'compare' => 'NOT EXISTS',
			),
		);
	}

	return array(
		'key'   => 'fc_sertifikasi',
		'value' => '1',
	);
}

/**
 * Bangun argumen WP_Query dari filter.
 *
 * @param array  $filters     Filter yang sudah bersih.
 * @param int    $sertifikasi 1 = sertifikasi, 0 = non sertifikasi.
 * @param string $key         Kunci bagian 's' atau 'n', menentukan halaman.
 * @return array
 */
function fresh_filter_query_args( $filters, $sertifikasi, $key = 's' ) {
	$args = array(
		'post_type'      => 'pelatihan',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'paged'          => 'n' === $key ? $filters['page_n'] : $filters['page_s'],
		'meta_query'     => array( fresh_sertifikasi_clause( $sertifikasi ) ),
	);

	if ( 'tanggal' === $filters['urutkan'] ) {
		$args['meta_key'] = 'fc_tanggal_mulai';
		$args['orderby']  = 'meta_value date';
		$args['order']    = 'ASC';
	} elseif ( 'nama' === $filters['urutkan'] ) {
		$args['orderby'] = 'title';
		$args['order']   = 'ASC';
	}

	$meta = array();
	if ( $filters['metode'] ) {
		$meta[] = array(
			'key'   => 'fc_metode',
			'value' => $filters['metode'],
		);
	}
	if ( $filters['lokasi'] ) {
		$meta[] = array(
			'key'     => 'fc_lokasi',
			'value'   => $filters['lokasi'],
			'compare' => '=',
		);
	}
	if ( $meta ) {
		$args['meta_query'] = array_merge( $args['meta_query'], $meta );
	}

	if ( $filters['kategori'] ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'fc_kategori',
				'field'    => 'term_id',
				'terms'    => $filters['kategori'],
			),
		);
	}

	if ( $filters['search'] ) {
		$args['s'] = $filters['search'];
	}

	return $args;
}

/**
 * Render satu bagian grid pelatihan (Sertifikasi / Non Sertifikasi).
 *
 * @param string $key          Kunci bagian untuk AJAX: 's' atau 'n'.
 * @param int    $sertifikasi  1 = sertifikasi, 0 = non sertifikasi.
 * @param int    $paged        Halaman awal.
 */
function fresh_render_section( $key, $sertifikasi, $paged = 1 ) {
	$search = isset( $_GET['fc_q'] ) && is_string( $_GET['fc_q'] ) ? sanitize_text_field( wp_unslash( $_GET['fc_q'] ) ) : '';
	$args   = fresh_filter_query_args( array(
		'search'      => fresh_truncate_chars( $search, 100 ),
		'kategori'    => 0,
		'metode'      => '',
		'sertifikasi' => '',
		'lokasi'      => '',
		'urutkan'     => 'terbaru',
		'page_s'      => $paged,
		'page_n'      => $paged,
	), $sertifikasi, $key );
	$query  = new WP_Query( $args );

	printf( '<div class="fc-grid" data-grid="%s">', esc_attr( $key ) );

	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/card-pelatihan' );
		}
	} else {
		get_template_part( 'template-parts/empty-state', null, array(
			'reset' => true,
		) );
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

	$param  = 's' === $key ? 'paged' : 'paged_n';
	$anchor = 's' === $key ? '#sertifikasi' : '#non-sertifikasi';

	echo '<nav class="fc-pagination" data-pagination="' . esc_attr( $key ) . '" aria-label="' . esc_attr__( 'Navigasi pelatihan', 'fresh-consultant' ) . '">';

	if ( $current > 1 ) {
		$url = add_query_arg( $param, $current - 1 );
		printf(
			'<a class="fc-page" href="%1$s" data-page="%2$d" aria-label="%3$s">%4$s</a>',
			esc_url( $url . $anchor ),
			$current - 1,
			esc_attr__( 'Halaman sebelumnya', 'fresh-consultant' ),
			esc_html( '‹' )
		);
	}

	for ( $i = 1; $i <= $pages; $i++ ) {
		$url   = add_query_arg( $param, $i );
		$class = 'fc-page' . ( $i === $current ? ' is-active' : '' );
		printf(
			'<a class="%1$s" href="%2$s" data-page="%3$d" aria-label="%4$s"%5$s>%3$d</a>',
			esc_attr( $class ),
			esc_url( $url . $anchor ),
			$i,
			esc_attr( sprintf( __( 'Halaman %d', 'fresh-consultant' ), $i ) ),
			$i === $current ? ' aria-current="page"' : ''
		);
	}

	if ( $current < $pages ) {
		$url = add_query_arg( $param, $current + 1 );
		printf(
			'<a class="fc-page" href="%1$s" data-page="%2$d" aria-label="%3$s">%4$s</a>',
			esc_url( $url . $anchor ),
			$current + 1,
			esc_attr__( 'Halaman berikutnya', 'fresh-consultant' ),
			esc_html( '›' )
		);
	}

	echo '</nav>';
}
