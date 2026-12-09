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
 * Bersihkan dan validasi filter dari request.
 *
 * @return array
 */
function fresh_read_filters() {
	$metode_allowed    = array( '', 'Online', 'Offline', 'Hybrid' );
	$urut_allowed      = array( 'terbaru', 'tanggal', 'nama' );
	$sertifikasi_allow = array( '', '0', '1' );

	$metode      = isset( $_POST['metode'] ) ? sanitize_text_field( wp_unslash( $_POST['metode'] ) ) : '';
	$urut        = isset( $_POST['urutkan'] ) ? sanitize_key( wp_unslash( $_POST['urutkan'] ) ) : 'terbaru';
	$sertifikasi = isset( $_POST['sertifikasi'] ) ? sanitize_key( wp_unslash( $_POST['sertifikasi'] ) ) : '';

	return array(
		'search'      => isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '',
		'kategori'    => isset( $_POST['kategori'] ) ? absint( $_POST['kategori'] ) : 0,
		'metode'      => in_array( $metode, $metode_allowed, true ) ? $metode : '',
		'sertifikasi' => in_array( $sertifikasi, $sertifikasi_allow, true ) ? $sertifikasi : '',
		'lokasi'      => isset( $_POST['lokasi'] ) ? sanitize_text_field( wp_unslash( $_POST['lokasi'] ) ) : '',
		'urutkan'     => in_array( $urut, $urut_allowed, true ) ? $urut : 'terbaru',
		'page_s'      => isset( $_POST['page_s'] ) ? max( 1, min( 50, absint( $_POST['page_s'] ) ) ) : 1,
		'page_n'      => isset( $_POST['page_n'] ) ? max( 1, min( 50, absint( $_POST['page_n'] ) ) ) : 1,
	);
}

/**
 * Bangun argumen WP_Query dari filter.
 *
 * @param array $filters     Filter yang sudah bersih.
 * @param int   $sertifikasi 1 = sertifikasi, 0 = non sertifikasi.
 * @return array
 */
function fresh_filter_query_args( $filters, $sertifikasi ) {
	$args = array(
		'post_type'      => 'pelatihan',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'paged'          => $filters['page_s'],
		'meta_query'     => array(
			array(
				'key'   => 'fc_sertifikasi',
				'value' => (string) $sertifikasi,
			),
		),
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
			'compare' => 'LIKE',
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
 * Render kartu pelatihan dari sebuah query menjadi HTML.
 *
 * @param WP_Query $query Query pelatihan.
 * @return string
 */
function fresh_render_cards( $query ) {
	$html = '';

	if ( ! $query->have_posts() ) {
		return '<div class="fc-empty"><p>' . esc_html__( 'Belum ada pelatihan yang cocok dengan filter.', 'fresh-consultant' ) . '</p>'
			. '<button type="button" class="fc-empty__reset">' . esc_html__( 'Hapus filter', 'fresh-consultant' ) . '</button></div>';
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
 * Endpoint AJAX filter pelatihan (tamu maupun login).
 */
function fresh_ajax_filter_pelatihan() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fc_ajax' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sesi kedaluwarsa. Muat ulang halaman.', 'fresh-consultant' ) ), 403 );
	}

	$filters = fresh_read_filters();

	$queries = array(
		's' => new WP_Query( fresh_filter_query_args( $filters, 1 ) ),
		'n' => new WP_Query( fresh_filter_query_args( $filters, 0 ) ),
	);

	$page_map = array( 's' => $filters['page_s'], 'n' => $filters['page_n'] );
	$response = array(
		'sertifikasi' => $filters['sertifikasi'],
	);

	foreach ( $queries as $key => $query ) {
		$response[ 'html_' . $key ]  = fresh_render_cards( $query );
		$response[ 'pages_' . $key ] = (int) $query->max_num_pages;
		$response[ 'page_' . $key ]  = $page_map[ $key ];
	}

	wp_send_json_success( $response );
}
add_action( 'wp_ajax_fc_filter_pelatihan', 'fresh_ajax_filter_pelatihan' );
add_action( 'wp_ajax_nopriv_fc_filter_pelatihan', 'fresh_ajax_filter_pelatihan' );
