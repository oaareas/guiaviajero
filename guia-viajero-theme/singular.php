<?php
/**
 * Páginas y entradas individuales.
 *
 * @package GuiaViajero
 */

get_header();
?>
<main id="contenido" class="gv-page">
	<div class="gv-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'gv-article' ); ?>>
				<header class="gv-page-head">
					<h1><?php the_title(); ?></h1>
					<?php if ( 'post' === get_post_type() ) : ?>
						<p><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
					<?php endif; ?>
				</header>
				<div class="gv-prose">
					<?php
					the_content();
					wp_link_pages();
					?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
