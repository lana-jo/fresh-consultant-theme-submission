<?php
/**
 * Form pendaftaran singkat di sidebar detail pelatihan.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="fc-form-card" id="form-daftar">
	<form id="fc-daftar-form" novalidate>
		<?php wp_nonce_field( 'fc_ajax_submit', 'nonce' ); ?>
		<input type="text" name="fc_website" class="fc-honey" tabindex="-1" autocomplete="off" aria-hidden="true">

		<div class="fc-field">
			<label for="fc-nama"><?php esc_html_e( 'Nama Lengkap', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fc-nama" name="nama_lengkap" type="text" data-validate="name" maxlength="100" placeholder="<?php esc_attr_e( 'Masukkan nama lengkap Anda', 'fresh-consultant' ); ?>" required autocomplete="name">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-field">
			<label for="fc-perusahaan"><?php esc_html_e( 'Nama Perusahaan', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fc-perusahaan" name="nama_perusahaan" type="text" data-validate="person" maxlength="120" placeholder="<?php esc_attr_e( 'Masukkan nama perusahaan', 'fresh-consultant' ); ?>" required autocomplete="organization">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-field">
			<label for="fc-email"><?php esc_html_e( 'Email', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fc-email" name="email" type="email" data-validate="email" maxlength="254" spellcheck="false" placeholder="<?php esc_attr_e( 'Masukkan email Anda', 'fresh-consultant' ); ?>" required autocomplete="email">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

		<div class="fc-field">
			<label for="fc-hp"><?php esc_html_e( 'No HP', 'fresh-consultant' ); ?> <span class="fc-req">*</span></label>
			<input id="fc-hp" name="no_hp" type="tel" inputmode="tel" pattern="[0-9+]*" data-validate="phone" maxlength="17" placeholder="<?php esc_attr_e( 'Masukkan nomor HP Anda', 'fresh-consultant' ); ?>" required autocomplete="tel">
			<p class="fc-field__error" hidden aria-live="polite"></p>
		</div>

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

		<button type="submit" class="fc-btn fc-btn--primary fc-btn--block"><?php esc_html_e( 'Daftar Pelatihan Sekarang', 'fresh-consultant' ); ?></button>
	</form>
</div>
