<?php
/**
 * Form wizard 3 langkah pendaftaran.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$prefill     = isset( $_GET['fc_daftar'] ) ? sanitize_text_field( wp_unslash( $_GET['fc_daftar'] ) ) : '';
$privacy_url = get_privacy_policy_url();
?>
<form id="fc-wizard-form" novalidate>
	<?php wp_nonce_field( 'fc_ajax_submit', 'nonce' ); ?>
	<input type="text" name="fc_website" class="fc-honey" tabindex="-1" autocomplete="off" aria-hidden="true">
	<?php
	// Helper tema: hidden input penghitung waktu anti-bot.
	echo fresh_time_trap_field();
	?>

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
				<input id="fw-jumlah" name="jumlah_peserta" type="text" inputmode="numeric" pattern="[0-9]*" data-validate="number" maxlength="3" placeholder="<?php esc_attr_e( 'Contoh: 10', 'fresh-consultant' ); ?>">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
		</div>

		<?php get_template_part( 'template-parts/form-fields', null, array( 'prefix' => 'fw', 'fields' => array( 'perusahaan' ) ) ); ?>

		<div class="fc-step__actions">
			<span></span>
			<button type="button" class="fc-btn fc-btn--primary" data-next><?php esc_html_e( 'Selanjutnya', 'fresh-consultant' ); ?> <?php echo fresh_icon( 'arrow' ); ?></button>
		</div>
	</fieldset>

	<fieldset class="fc-step" data-step="2">
		<legend class="fc-step__legend"><?php esc_html_e( 'Data Pribadi', 'fresh-consultant' ); ?></legend>

		<div class="fc-form-row">
			<?php get_template_part( 'template-parts/form-fields', null, array( 'prefix' => 'fw', 'fields' => array( 'nama_lengkap' ) ) ); ?>
			<div class="fc-field">
				<label for="fw-jabatan"><?php esc_html_e( 'Jabatan', 'fresh-consultant' ); ?></label>
				<input id="fw-jabatan" name="jabatan" type="text" maxlength="100" placeholder="<?php esc_attr_e( 'Masukkan jabatan Anda', 'fresh-consultant' ); ?>">
				<p class="fc-field__error" hidden aria-live="polite"></p>
			</div>
		</div>

		<div class="fc-form-row">
			<?php get_template_part( 'template-parts/form-fields', null, array( 'prefix' => 'fw', 'fields' => array( 'email', 'no_hp' ) ) ); ?>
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

		<div class="fc-field fc-field--consent">
			<label class="fc-consent" for="fw-consent">
				<input id="fw-consent" name="fc_consent" type="checkbox" value="1" required>
				<span><?php esc_html_e( 'Saya menyetujui pengolahan data pribadi untuk keperluan pendaftaran pelatihan ini', 'fresh-consultant' ); ?><?php if ( $privacy_url ) : ?> (<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'fresh-consultant' ); ?></a>)<?php endif; ?>.</span>
			</label>
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-step__actions">
			<button type="button" class="fc-btn fc-btn--ghost" data-prev><?php esc_html_e( 'Kembali', 'fresh-consultant' ); ?></button>
			<button type="submit" class="fc-btn fc-btn--primary"><?php esc_html_e( 'Kirim Pendaftaran', 'fresh-consultant' ); ?></button>
		</div>
	</fieldset>
</form>
