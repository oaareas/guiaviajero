<?php
/**
 * Fallback template.
 *
 * @package GuiaViajero
 */

get_header();
?>
<main id="contenido" class="section generic-content">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="destination-grid">
				<?php while ( have_posts() ) : ?>
					<?php the_post(); ?>
					<article <?php post_class( 'generic-card' ); ?>>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="entry-content"><?php the_excerpt(); ?></div>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<div class="empty-state"><h1><?php esc_html_e( 'Aún no hay contenido publicado.', 'guia-viajero' ); ?></h1></div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
