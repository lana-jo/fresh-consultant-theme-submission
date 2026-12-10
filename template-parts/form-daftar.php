<?php
/**
 * Form pendaftaran singkat di sidebar detail pelatihan.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$privacy_url = get_privacy_policy_url();
?>
<div class="fc-form-card" id="form-daftar">
	<form id="fc-daftar-form" novalidate>
		<?php wp_nonce_field( 'fc_ajax_submit', 'nonce' ); ?>
		<input type="text" name="fc_website" class="fc-honey" tabindex="-1" autocomplete="off" aria-hidden="true">
		<?php
		// Helper tema: hidden input penghitung waktu anti-bot.
		echo fresh_time_trap_field();
		?>

		<?php get_template_part( 'template-parts/form-fields', null, array( 'prefix' => 'fc' ) ); ?>

		<div class="fc-field">
			<label for="fc-judul"><?php esc_html_e( 'Judul Pelatihan', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fc-judul" name="judul_pelatihan" type="text" maxlength="200" value="<?php echo esc_attr( get_the_title() ); ?>" readonly tabindex="-1">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-field">
			<label for="fc-pesan"><?php esc_html_e( 'Pesan', 'fresh-consultant' ); ?></label>
			<textarea id="fc-pesan" name="pesan" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'Tulis pesan Anda', 'fresh-consultant' ); ?>"></textarea>
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-field fc-field--consent">
			<label class="fc-consent" for="fc-consent">
				<input id="fc-consent" name="fc_consent" type="checkbox" value="1" required>
				<span><?php esc_html_e( 'Saya menyetujui pengolahan data pribadi untuk keperluan pendaftaran pelatihan ini', 'fresh-consultant' ); ?><?php if ( $privacy_url ) : ?> (<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'fresh-consultant' ); ?></a>)<?php endif; ?>.</span>
			</label>
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<button type="submit" class="fc-btn fc-btn--primary fc-btn--block"><?php esc_html_e( 'Daftar Pelatihan Sekarang', 'fresh-consultant' ); ?></button>
	</form>
</div>
