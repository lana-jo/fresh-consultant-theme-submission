<?php
/**
 * Bar pencarian dan filter katalog (AJAX).
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kategori_terms = get_terms( array(
	'taxonomy'   => 'fc_kategori',
	'hide_empty' => false,
) );
if ( is_wp_error( $kategori_terms ) ) {
	$kategori_terms = array();
}

$search_value = isset( $_GET['fc_q'] ) && is_string( $_GET['fc_q'] ) ? sanitize_text_field( wp_unslash( $_GET['fc_q'] ) ) : '';
?>
<div class="fc-filterbar">
	<div class="fc-container">
		<form id="fc-filter-form" role="search" aria-label="<?php esc_attr_e( 'Filter pelatihan', 'fresh-consultant' ); ?>">
			<div class="fc-filterbar__row">
				<div class="fc-filterbar__search">
					<span class="fc-filterbar__search-icon"><?php echo fresh_icon( 'search' ); ?></span>
					<label class="fc-sr-only" for="fc-filter-search"><?php esc_html_e( 'Kata kunci', 'fresh-consultant' ); ?></label>
					<input type="search" id="fc-filter-search" name="fc_q"
						placeholder="<?php esc_attr_e( 'Cari pelatihan atau kompetensi...', 'fresh-consultant' ); ?>"
						value="<?php echo esc_attr( $search_value ); ?>">
				</div>
				<button type="submit" class="fc-btn fc-btn--primary"><?php esc_html_e( 'Cari Pelatihan', 'fresh-consultant' ); ?></button>
			</div>

			<div class="fc-filterbar__chips">
				<label class="fc-chip">
					<span class="fc-sr-only"><?php esc_html_e( 'Kategori', 'fresh-consultant' ); ?></span>
					<select name="kategori">
						<option value=""><?php esc_html_e( 'Kategori', 'fresh-consultant' ); ?></option>
						<?php foreach ( $kategori_terms as $term ) : ?>
							<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php echo fresh_icon( 'chevron' ); ?>
				</label>

				<label class="fc-chip">
					<span class="fc-sr-only"><?php esc_html_e( 'Metode', 'fresh-consultant' ); ?></span>
					<select name="metode">
						<option value=""><?php esc_html_e( 'Metode', 'fresh-consultant' ); ?></option>
						<option value="Online"><?php esc_html_e( 'Online', 'fresh-consultant' ); ?></option>
						<option value="Offline"><?php esc_html_e( 'Offline', 'fresh-consultant' ); ?></option>
						<option value="Hybrid"><?php esc_html_e( 'Hybrid', 'fresh-consultant' ); ?></option>
					</select>
					<?php echo fresh_icon( 'chevron' ); ?>
				</label>

				<label class="fc-chip">
					<span class="fc-sr-only"><?php esc_html_e( 'Sertifikasi', 'fresh-consultant' ); ?></span>
					<select name="sertifikasi">
						<option value=""><?php esc_html_e( 'Sertifikasi', 'fresh-consultant' ); ?></option>
						<option value="1"><?php esc_html_e( 'Sertifikasi', 'fresh-consultant' ); ?></option>
						<option value="0"><?php esc_html_e( 'Non Sertifikasi', 'fresh-consultant' ); ?></option>
					</select>
					<?php echo fresh_icon( 'chevron' ); ?>
				</label>

				<label class="fc-chip">
					<span class="fc-sr-only"><?php esc_html_e( 'Lokasi', 'fresh-consultant' ); ?></span>
					<select name="lokasi">
						<option value=""><?php esc_html_e( 'Lokasi', 'fresh-consultant' ); ?></option>
						<?php foreach ( fresh_lokasi_options() as $city ) : ?>
							<option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php echo fresh_icon( 'chevron' ); ?>
				</label>

				<label class="fc-chip">
					<span class="fc-sr-only"><?php esc_html_e( 'Urutkan', 'fresh-consultant' ); ?></span>
					<select name="urutkan">
						<option value="terbaru"><?php esc_html_e( 'Urutkan', 'fresh-consultant' ); ?></option>
						<option value="tanggal"><?php esc_html_e( 'Tanggal Terdekat', 'fresh-consultant' ); ?></option>
						<option value="nama"><?php esc_html_e( 'Nama A-Z', 'fresh-consultant' ); ?></option>
					</select>
					<?php echo fresh_icon( 'chevron' ); ?>
				</label>
			</div>
		</form>
	</div>
</div>
