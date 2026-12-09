<?php
/**
 * Template halaman statis.
 *
 * @package fresh-consultant
 */

get_header();
?>

<section class="fc-section">
	<div class="fc-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'fc-page' ); ?>>
				<h1 class="fc-section__title"><?php echo esc_html( get_the_title() ); ?></h1>
				<div class="fc-prose"><?php the_content(); ?></div>
			</article>
			<?php
		endwhile;
		?>
	</div>
</section>

<?php
get_footer();
