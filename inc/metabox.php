<?php
/**
 * Meta box detail pelatihan di editor admin.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function fresh_add_metabox() {
	add_meta_box(
		'fc_pelatihan_detail',
		__( 'Detail Pelatihan', 'fresh-consultant' ),
		'fresh_metabox_render',
		'pelatihan',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'fresh_add_metabox' );

/**
 * Daftar field meta box.
 *
 * @return array
 */
function fresh_metabox_fields() {
	return array(
		'fc_metode' => array(
			'label' => __( 'Metode', 'fresh-consultant' ),
			'type'  => 'select',
			'options' => array( 'Online', 'Offline', 'Hybrid' ),
		),
		'fc_lokasi' => array(
			'label' => __( 'Kota / Lokasi', 'fresh-consultant' ),
			'type'  => 'text',
			'placeholder' => 'Yogyakarta',
		),
		'fc_tanggal_mulai' => array(
			'label' => __( 'Tanggal Mulai', 'fresh-consultant' ),
			'type'  => 'date',
		),
		'fc_tanggal_akhir' => array(
			'label' => __( 'Tanggal Selesai', 'fresh-consultant' ),
			'type'  => 'date',
		),
		'fc_sertifikasi' => array(
			'label' => __( 'Termasuk Sertifikasi', 'fresh-consultant' ),
			'type'  => 'checkbox',
		),
		'fc_persyaratan' => array(
			'label' => __( 'Persyaratan Peserta (satu per baris)', 'fresh-consultant' ),
			'type'  => 'textarea',
		),
		'fc_fasilitas' => array(
			'label' => __( 'Fasilitas (satu per baris)', 'fresh-consultant' ),
			'type'  => 'textarea',
		),
		'fc_metode_training' => array(
			'label' => __( 'Training Method (satu per baris)', 'fresh-consultant' ),
			'type'  => 'textarea',
		),
		'fc_modul' => array(
			'label' => __( 'Modul (## Nama Kelompok, lalu - Item)', 'fresh-consultant' ),
			'type'  => 'textarea',
		),
		'fc_jadwal' => array(
			'label' => __( 'Jadwal (Tanggal | Tempat | Kota, satu per baris)', 'fresh-consultant' ),
			'type'  => 'textarea',
		),
	);
}

/**
 * Render form meta box.
 *
 * @param WP_Post $post Post pelatihan.
 */
function fresh_metabox_render( $post ) {
	wp_nonce_field( 'fc_save_pelatihan', 'fc_pelatihan_nonce' );

	echo '<div class="fc-metabox">';
	foreach ( fresh_metabox_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br>', esc_attr( $key ), esc_html( $field['label'] ) );

		if ( 'select' === $field['type'] ) {
			printf( '<select name="%1$s" id="%1$s" style="min-width:220px">', esc_attr( $key ) );
			foreach ( $field['options'] as $option ) {
				printf(
					'<option value="%1$s"%2$s>%1$s</option>',
					esc_attr( $option ),
					selected( $value, $option, false )
				);
			}
			echo '</select>';
		} elseif ( 'checkbox' === $field['type'] ) {
			printf(
				'<input type="checkbox" name="%1$s" id="%1$s" value="1"%2$s> <span>%3$s</span>',
				esc_attr( $key ),
				checked( $value, '1', false ),
				esc_html__( 'Tampilkan di bagian Sertifikasi', 'fresh-consultant' )
			);
		} elseif ( 'textarea' === $field['type'] ) {
			printf(
				'<textarea name="%1$s" id="%1$s" rows="4" class="large-text code">%2$s</textarea>',
				esc_attr( $key ),
				esc_textarea( $value )
			);
		} else {
			printf(
				'<input type="%3$s" name="%1$s" id="%1$s" value="%2$s" class="regular-text" placeholder="%4$s">',
				esc_attr( $key ),
				esc_attr( $value ),
				esc_attr( $field['type'] ),
				esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
			);
		}

		echo '</p>';
	}
	echo '</div>';
}

/**
 * Validasi tanggal kalender dalam format Y-m-d.
 *
 * @param string $value Nilai tanggal.
 * @return bool
 */
function fresh_is_valid_date( $value ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
		return false;
	}

	return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}

/**
 * Simpan meta pelatihan dengan validasi nonce dan kapabilitas.
 *
 * @param int $post_id ID post.
 */
function fresh_save_metabox( $post_id ) {
	if ( ! isset( $_POST['fc_pelatihan_nonce'] ) ||
		! wp_verify_nonce( sanitize_key( $_POST['fc_pelatihan_nonce'] ), 'fc_save_pelatihan' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( fresh_metabox_fields() as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			if ( 'checkbox' === $field['type'] ) {
				update_post_meta( $post_id, $key, '0' );
			}
			continue;
		}

		$raw = wp_unslash( $_POST[ $key ] );

		if ( 'textarea' === $field['type'] ) {
			$value = sanitize_textarea_field( $raw );
		} elseif ( 'date' === $field['type'] ) {
			$value = sanitize_text_field( $raw );
			if ( '' !== $value && ! fresh_is_valid_date( $value ) ) {
				continue;
			}
		} elseif ( 'select' === $field['type'] ) {
			$value = sanitize_text_field( $raw );
			if ( ! in_array( $value, $field['options'], true ) ) {
				continue;
			}
		} else {
			$value = sanitize_text_field( $raw );
		}

		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post_pelatihan', 'fresh_save_metabox' );
