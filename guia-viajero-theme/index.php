<?php
/**
 * Plantilla general: listados de entradas, archivos y búsqueda.
 *
 * @package GuiaViajero
 */

get_header();

if ( is_search() ) {
	/* translators: %s: términos buscados. */
	$gv_title = sprintf( __( 'Resultados para «%s»', 'guia-viajero' ), get_search_query() );
	$gv_intro = '';
} elseif ( is_home() && ! is_front_page() ) {
	$gv_title = single_post_title( '', false );
	$gv_intro = '';
} elseif ( is_archive() ) {
	$gv_title = wp_strip_all_tags( get_the_archive_title() );
	$gv_intro = wp_strip_all_tags( get_the_archive_description() );
} else {
	$gv_title = __( 'Publicaciones', 'guia-viajero' );
	$gv_intro = '';
}
?>
<main id="contenido" class="gv-page">
	<div class="gv-container">
		<header class="gv-page-head">
			<h1><?php echo esc_html( $gv_title ); ?></h1>
			<?php if ( $gv_intro ) : ?><p><?php echo esc_html( $gv_intro ); ?></p><?php endif; ?>
		</header>

		<?php if ( have_posts() ) : ?>
			<ul class="gv-list">
				<?php
				while ( have_posts() ) :
					the_post();
					$gv_type = get_post_type_object( get_post_type() );
					?>
					<li>
						<article <?php post_class( 'gv-list-item' ); ?>>
							<?php if ( is_search() && $gv_type ) : ?>
								<span class="gv-list-meta"><?php echo esc_html( $gv_type->labels->singular_name ); ?></span>
							<?php endif; ?>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
						</article>
					</li>
				<?php endwhile; ?>
			</ul>
			<div class="gv-pagination">
				<?php
				the_posts_pagination(
					array(
						'mid_size'  => 1,
						'prev_text' => __( 'Anterior', 'guia-viajero' ),
						'next_text' => __( 'Siguiente', 'guia-viajero' ),
					)
				);
				?>
			</div>
		<?php else : ?>
			<div class="gv-empty-state">
				<h2><?php esc_html_e( 'No encontramos resultados', 'guia-viajero' ); ?></h2>
				<p><?php esc_html_e( 'Prueba con otras palabras o busca en el directorio.', 'guia-viajero' ); ?></p>
				<p><a class="gv-btn gv-btn-blue" href="<?php echo esc_url( guia_viajero_directory_url() ); ?>"><?php esc_html_e( 'Ir al directorio', 'guia-viajero' ); ?></a></p>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
