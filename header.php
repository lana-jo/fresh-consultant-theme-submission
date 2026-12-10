<?php
/**
 * Header situs.
 *
 * @package fresh-consultant
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="fc-preloader" id="fc-preloader" aria-hidden="true">
	<div class="fc-preloader__brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></div>
	<div class="fc-preloader__bar"><span></span></div>
</div>
<noscript><style>.fc-preloader{display:none}</style></noscript>
<a class="fc-skip-link" href="#fc-konten"><?php esc_html_e( 'Lompat ke konten', 'fresh-consultant' ); ?></a>

<header class="fc-header">
	<div class="fc-container fc-header__inner">
		<div class="fc-header__brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="fc-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<img class="fc-logo__img" src="<?php echo esc_url( FRESH_URI . '/assets/img/logo-fresh.png' ); ?>" width="136" height="72" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				</a>
			<?php endif; ?>
		</div>

		<nav class="fc-nav" id="fc-nav" aria-label="<?php esc_attr_e( 'Menu utama', 'fresh-consultant' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'fc-nav__list',
				'fallback_cb'    => 'fresh_menu_fallback',
			) );
			?>
		</nav>

		<div class="fc-header__actions">
			<div class="fc-searchbox">
				<button type="button" class="fc-searchbox__toggle" id="fc-search-toggle" aria-expanded="false" aria-controls="fc-search-form">
					<span class="fc-sr-only"><?php esc_html_e( 'Cari pelatihan', 'fresh-consultant' ); ?></span>
					<?php echo fresh_icon( 'search' ); ?>
				</button>
				<form class="fc-searchbox__form" id="fc-search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" hidden>
					<label class="fc-sr-only" for="fc-search-input"><?php esc_html_e( 'Kata kunci', 'fresh-consultant' ); ?></label>
					<input type="search" id="fc-search-input" name="s" placeholder="<?php esc_attr_e( 'Cari pelatihan...', 'fresh-consultant' ); ?>">
					<button type="submit" class="fc-btn fc-btn--primary"><?php esc_html_e( 'Cari', 'fresh-consultant' ); ?></button>
				</form>
			</div>
			<a class="fc-btn fc-btn--primary fc-header__cta" href="<?php echo esc_url( home_url( '/kontak' ) ); ?>">
				<?php esc_html_e( 'Hubungi Kami', 'fresh-consultant' ); ?>
			</a>
			<button type="button" class="fc-nav-toggle" id="fc-nav-toggle" aria-expanded="false" aria-controls="fc-nav">
				<span class="fc-sr-only"><?php esc_html_e( 'Buka menu', 'fresh-consultant' ); ?></span>
				<span></span><span></span><span></span>
			</button>
		</div>
	</div>
</header>

<main id="fc-konten" class="fc-main" tabindex="-1">
