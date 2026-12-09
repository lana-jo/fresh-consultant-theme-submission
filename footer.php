<?php
/**
 * Footer situs.
 *
 * @package fresh-consultant
 */
?>
</main>

<footer class="fc-footer">
	<div class="fc-container">
		<div class="fc-footer__grid">
			<div class="fc-footer__brand">
				<a class="fc-logo fc-logo--light" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<img class="fc-logo__img fc-logo__img--light" src="<?php echo esc_url( FRESH_URI . '/assets/img/logo-fresh.png' ); ?>" width="272" height="144" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				</a>
				<h2 class="fc-footer__company"><?php esc_html_e( 'PT FRESH GALANG MANDIRI', 'fresh-consultant' ); ?></h2>
				<p class="fc-footer__address">
					<?php esc_html_e( 'No. 41/B1, Perum Nitikan Jaya Residence Jl. Nitikan Baru, Sorosutan, Kec. Umbulharjo, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55162', 'fresh-consultant' ); ?>
				</p>
				<div class="fc-footer__badges">
					<div>
						<p class="fc-footer__badge-label"><?php esc_html_e( 'Terdaftar di', 'fresh-consultant' ); ?></p>
						<span class="fc-badge-org">ALPK3 INDONESIA</span>
					</div>
					<div>
						<p class="fc-footer__badge-label"><?php esc_html_e( 'Tersertifikasi', 'fresh-consultant' ); ?></p>
						<div class="fc-badge-iso">
							<span>ISO<br>9001</span>
							<span>ISO<br>45001</span>
						</div>
					</div>
				</div>
			</div>

			<nav class="fc-footer__nav" aria-label="<?php esc_attr_e( 'Menu footer', 'fresh-consultant' ); ?>">
				<h3><?php esc_html_e( 'Navigasi', 'fresh-consultant' ); ?></h3>
				<?php
				wp_nav_menu( array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'fc-footer__links',
					'fallback_cb'    => 'fresh_menu_fallback',
				) );
				?>
			</nav>

			<div class="fc-footer__help">
				<h3><?php esc_html_e( 'Butuh bantuan?', 'fresh-consultant' ); ?></h3>
				<a class="fc-contact-line" href="tel:02744221986">
					<span class="fc-contact-line__icon"><?php echo fresh_icon( 'phone' ); ?></span>
					<span><strong><?php esc_html_e( 'Kontak', 'fresh-consultant' ); ?></strong><br>(0274) 422-1986</span>
				</a>
				<a class="fc-contact-line" href="mailto:fresh_consultant@yahoo.com">
					<span class="fc-contact-line__icon"><?php echo fresh_icon( 'mail' ); ?></span>
					<span><strong><?php esc_html_e( 'Email', 'fresh-consultant' ); ?></strong><br>fresh_consultant@yahoo.com</span>
				</a>
			</div>
		</div>

		<div class="fc-footer__bottom">
			<p>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?>. PT FRESH GALANG MANDIRI</p>
			<div class="fc-socials">
				<a href="#" aria-label="LinkedIn"><?php echo fresh_icon( 'linkedin' ); ?></a>
				<a href="#" aria-label="Instagram"><?php echo fresh_icon( 'instagram' ); ?></a>
				<a href="#" aria-label="Facebook"><?php echo fresh_icon( 'facebook' ); ?></a>
				<a href="#" aria-label="YouTube"><?php echo fresh_icon( 'youtube' ); ?></a>
				<a href="#" aria-label="TikTok"><?php echo fresh_icon( 'tiktok' ); ?></a>
			</div>
		</div>
	</div>
</footer>

<div class="fc-toast-root" id="fc-toast-root" aria-live="polite" aria-atomic="true"></div>

<?php wp_footer(); ?>
</body>
</html>
