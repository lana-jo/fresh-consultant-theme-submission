<?php
/**
 * Form wizard 3 langkah pendaftaran.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$prefill = isset( $_GET['fc_daftar'] ) ? sanitize_text_field( wp_unslash( $_GET['fc_daftar'] ) ) : '';
?>
<form id="fc-wizard-form" novalidate>
	<?php wp_nonce_field( 'fc_ajax_submit', 'nonce' ); ?>
	<input type="text" name="fc_website" class="fc-honey" tabindex="-1" autocomplete="off" aria-hidden="true">

	<fieldset class="fc-step is-active" data-step="1">
		<legend class="fc-step__legend"><?php esc_html_e( 'Informasi Pelatihan', 'fresh-consultant' ); ?></legend>

		<div class="fc-form-row">
			<div class="fc-field">
				<label for="fw-judul"><?php esc_html_e( 'Judul Pelatihan', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
				<input id="fw-judul" name="judul_pelatihan" type="text" maxlength="200" value="<?php echo esc_attr( $prefill ); ?>" placeholder="<?php esc_attr_e( 'Masukkan judul pelatihan', 'fresh-consultant' ); ?>" required>
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
			<div class="fc-field">
				<label for="fw-jumlah"><?php esc_html_e( 'Jumlah Peserta', 'fresh-consultant' ); ?></label>
				<input id="fw-jumlah" name="jumlah_peserta" type="text" inputmode="numeric" pattern="[0-9]*" data-validate="number" maxlength="3" placeholder="<?php esc_attr_e( 'Contoh: 10 Peserta', 'fresh-consultant' ); ?>">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
		</div>

		<div class="fc-field">
			<label for="fw-perusahaan"><?php esc_html_e( 'Nama Perusahaan', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fw-perusahaan" name="nama_perusahaan" type="text" data-validate="person" maxlength="120" placeholder="<?php esc_attr_e( 'Masukkan nama perusahaan', 'fresh-consultant' ); ?>" required autocomplete="organization">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-step__actions">
			<span></span>
			<button type="button" class="fc-btn fc-btn--primary" data-next><?php esc_html_e( 'Selanjutnya', 'fresh-consultant' ); ?> <?php echo fresh_icon( 'arrow' ); ?></button>
		</div>
	</fieldset>

	<fieldset class="fc-step" data-step="2">
		<legend class="fc-step__legend"><?php esc_html_e( 'Data Pribadi', 'fresh-consultant' ); ?></legend>

		<div class="fc-form-row">
			<div class="fc-field">
				<label for="fw-nama"><?php esc_html_e( 'Nama Lengkap', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
				<input id="fw-nama" name="nama_lengkap" type="text" data-validate="name" maxlength="100" placeholder="<?php esc_attr_e( 'Masukkan nama lengkap Anda', 'fresh-consultant' ); ?>" required autocomplete="name">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
			<div class="fc-field">
				<label for="fw-jabatan"><?php esc_html_e( 'Jabatan', 'fresh-consultant' ); ?></label>
				<input id="fw-jabatan" name="jabatan" type="text" maxlength="100" placeholder="<?php esc_attr_e( 'Masukkan jabatan Anda', 'fresh-consultant' ); ?>">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
		</div>

		<div class="fc-form-row">
			<div class="fc-field">
				<label for="fw-email"><?php esc_html_e( 'Email', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
				<input id="fw-email" name="email" type="email" data-validate="email" maxlength="254" spellcheck="false" placeholder="<?php esc_attr_e( 'Masukkan email Anda', 'fresh-consultant' ); ?>" required autocomplete="email">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
			<div class="fc-field">
				<label for="fw-hp"><?php esc_html_e( 'No HP', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
				<input id="fw-hp" name="no_hp" type="tel" inputmode="tel" pattern="[0-9+]*" data-validate="phone" maxlength="17" placeholder="<?php esc_attr_e( 'Masukkan nomor HP Anda', 'fresh-consultant' ); ?>" required autocomplete="tel">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
		</div>

		<div class="fc-step__actions">
			<button type="button" class="fc-btn fc-btn--ghost" data-prev><?php esc_html_e( 'Kembali', 'fresh-consultant' ); ?></button>
			<button type="button" class="fc-btn fc-btn--primary" data-next><?php esc_html_e( 'Selanjutnya', 'fresh-consultant' ); ?> <?php echo fresh_icon( 'arrow' ); ?></button>
		</div>
	</fieldset>

	<fieldset class="fc-step" data-step="3">
		<legend class="fc-step__legend"><?php esc_html_e( 'Konfirmasi', 'fresh-consultant' ); ?></legend>

		<div class="fc-summary" data-summary aria-live="polite"></div>

		<div class="fc-field">
			<label for="fw-pesan"><?php esc_html_e( 'Catatan Tambahan', 'fresh-consultant' ); ?></label>
			<textarea id="fw-pesan" name="pesan" rows="4" maxlength="1000" placeholder="<?php esc_attr_e( 'Tulis kebutuhan atau pertanyaan Anda', 'fresh-consultant' ); ?>"></textarea>
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-step__actions">
			<button type="button" class="fc-btn fc-btn--ghost" data-prev><?php esc_html_e( 'Kembali', 'fresh-consultant' ); ?></button>
			<button type="submit" class="fc-btn fc-btn--primary"><?php esc_html_e( 'Kirim Pendaftaran', 'fresh-consultant' ); ?></button>
		</div>
	</fieldset>
</form>
