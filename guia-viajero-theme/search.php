<?php
/**
 * Search results.
 *
 * @package GuiaViajero
 */

if ( 'destino' === get_query_var( 'post_type' ) ) {
	get_template_part( 'archive', 'destino' );
	return;
}

get_header();
?>
<main id="contenido" class="section generic-content">
	<div class="container">
		<h1><?php echo esc_html( sprintf( __( 'Resultados para: %s', 'guia-viajero' ), get_search_query() ) ); ?></h1>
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
			<div class="empty-state"><h2><?php esc_html_e( 'No encontramos resultados.', 'guia-viajero' ); ?></h2></div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
