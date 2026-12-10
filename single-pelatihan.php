<?php
/**
 * Halaman detail pelatihan sesuai desain 1.2.
 *
 * @package fresh-consultant
 */

get_header();

$meta = fresh_pelatihan_meta();

$related = new WP_Query( array(
	'post_type'      => 'pelatihan',
	'posts_per_page' => 3,
	'post__not_in'   => array( get_the_ID() ),
	'no_found_rows'  => true,
) );
?>

<section class="fc-detail-hero">
	<div class="fc-container fc-detail-hero__inner">
		<div class="fc-detail-hero__content">
			<h1><?php echo esc_html( get_the_title() ); ?></h1>
			<?php if ( $meta['sertifikasi'] ) : ?>
				<p class="fc-detail-hero__cert">
					<?php echo fresh_icon( 'check' ); ?>
					<?php esc_html_e( 'Termasuk Sertifikat Kompetensi KEMNAKER RI (Lulus Ujian Evaluasi)', 'fresh-consultant' ); ?>
				</p>
			<?php endif; ?>
			<a class="fc-btn fc-btn--primary" href="<?php echo esc_url( add_query_arg( 'fc_daftar', get_the_title(), home_url( '/pendaftaran/' ) ) ); ?>"><?php esc_html_e( 'Isi Formulir Pendaftaran', 'fresh-consultant' ); ?></a>
		</div>
		<div class="fc-detail-hero__media">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'fc-hero' ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( FRESH_URI . '/assets/img/hero-pelatihan-768.webp' ); ?>" width="768" height="540" alt="<?php echo esc_attr( get_the_title() ); ?>">
			<?php endif; ?>
		</div>
	</div>
</section>

<div class="fc-detail-meta">
	<div class="fc-container fc-detail-meta__row">
		<?php $tanggal = fresh_date_range( get_the_ID() ); ?>
		<?php if ( $tanggal ) : ?>
			<span><?php echo fresh_icon( 'calendar' ); ?> <?php echo esc_html( $tanggal ); ?></span>
		<?php endif; ?>
		<span><?php echo fresh_icon( 'monitor' ); ?> <?php echo esc_html( $meta['metode'] ); ?></span>
		<?php if ( $meta['lokasi'] ) : ?>
			<span><?php echo fresh_icon( 'pin' ); ?> <?php echo esc_html( $meta['lokasi'] ); ?></span>
		<?php endif; ?>
	</div>
</div>

<nav class="fc-tabs" aria-label="<?php esc_attr_e( 'Bagian detail pelatihan', 'fresh-consultant' ); ?>">
	<div class="fc-container fc-tabs__row">
		<a href="#overview" class="is-active"><?php esc_html_e( 'Overview', 'fresh-consultant' ); ?></a>
		<?php if ( $meta['modul'] ) : ?><a href="#kurikulum"><?php esc_html_e( 'Kurikulum', 'fresh-consultant' ); ?></a><?php endif; ?>
		<?php if ( $meta['persyaratan'] ) : ?><a href="#persyaratan"><?php esc_html_e( 'Persyaratan', 'fresh-consultant' ); ?></a><?php endif; ?>
		<?php if ( $meta['fasilitas'] ) : ?><a href="#fasilitas"><?php esc_html_e( 'Fasilitas', 'fresh-consultant' ); ?></a><?php endif; ?>
		<?php if ( $meta['metode_latih'] ) : ?><a href="#training-method"><?php esc_html_e( 'Training Method', 'fresh-consultant' ); ?></a><?php endif; ?>
		<?php if ( $meta['jadwal'] ) : ?><a href="#jadwal"><?php esc_html_e( 'Jadwal', 'fresh-consultant' ); ?></a><?php endif; ?>
	</div>
</nav>

<div class="fc-container fc-detail-layout">
	<div class="fc-detail-main">
		<section class="fc-detail-block" id="overview">
			<h2><?php esc_html_e( 'Tentang Pelatihan', 'fresh-consultant' ); ?></h2>
			<div class="fc-prose"><?php the_content(); ?></div>
		</section>

		<?php if ( $meta['modul'] ) : ?>
			<section class="fc-detail-block" id="kurikulum">
				<h2><?php esc_html_e( 'Modul yang Dipelajari', 'fresh-consultant' ); ?></h2>
				<div class="fc-accordion">
					<?php $index = 0; foreach ( $meta['modul'] as $group => $items ) : ?>
						<?php $panel_id = 'fc-accordion-panel-' . ( $index + 1 ); ?>
						<div class="fc-accordion__item<?php echo 0 === $index ? ' is-open' : ''; ?>">
							<h3 class="fc-accordion__heading">
								<button type="button" class="fc-accordion__toggle" aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
									<span><?php echo esc_html( $group ); ?></span>
									<?php echo fresh_icon( 'chevron' ); ?>
								</button>
							</h3>
							<div class="fc-accordion__panel" id="<?php echo esc_attr( $panel_id ); ?>">
								<div class="fc-accordion__panel-inner">
									<ul class="fc-check-list">
										<?php foreach ( $items as $item ) : ?>
											<li><?php echo fresh_icon( 'check' ); ?><span><?php echo esc_html( $item ); ?></span></li>
										<?php endforeach; ?>
									</ul>
								</div>
							</div>
						</div>
						<?php $index++; ?>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part( 'template-parts/checklist', null, array(
			'anchor' => 'persyaratan',
			'title'  => __( 'Persyaratan Peserta', 'fresh-consultant' ),
			'items'  => $meta['persyaratan'],
		) );
		get_template_part( 'template-parts/checklist', null, array(
			'anchor' => 'fasilitas',
			'title'  => __( 'Fasilitas', 'fresh-consultant' ),
			'items'  => $meta['fasilitas'],
		) );
		get_template_part( 'template-parts/checklist', null, array(
			'anchor' => 'training-method',
			'title'  => __( 'Training Method', 'fresh-consultant' ),
			'items'  => $meta['metode_latih'],
		) );
		?>

		<?php if ( $meta['jadwal'] ) : ?>
			<section class="fc-detail-block" id="jadwal">
				<h2><?php esc_html_e( 'Jadwal Pelatihan Tersedia', 'fresh-consultant' ); ?></h2>
				<div class="fc-table-wrap">
					<table class="fc-table">
						<caption class="fc-sr-only"><?php esc_html_e( 'Jadwal Pelatihan', 'fresh-consultant' ); ?></caption>
						<thead>
							<tr>
								<th><?php esc_html_e( 'Tanggal', 'fresh-consultant' ); ?></th>
								<th><?php esc_html_e( 'Tempat', 'fresh-consultant' ); ?></th>
								<th><?php esc_html_e( 'Kota', 'fresh-consultant' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $meta['jadwal'] as $row ) : ?>
								<tr>
									<?php foreach ( $row as $cell ) : ?>
										<td><?php echo esc_html( $cell ); ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>
	</div>

	<aside class="fc-detail-side">
		<?php get_template_part( 'template-parts/form-daftar' ); ?>
	</aside>
</div>

<?php if ( $related->have_posts() ) : ?>
	<section class="fc-section fc-section--soft">
		<div class="fc-container">
			<h2 class="fc-section__title"><?php esc_html_e( 'Pelatihan yang Mungkin Anda Butuhkan', 'fresh-consultant' ); ?></h2>
			<div class="fc-grid">
				<?php
				while ( $related->have_posts() ) {
					$related->the_post();
					get_template_part( 'template-parts/card-pelatihan' );
				}
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
