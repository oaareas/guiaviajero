<?php
/**
 * Destination archive.
 *
 * @package GuiaViajero
 */

get_header();
$municipalities = guia_viajero_place_terms( 'municipio' );
$categories     = guia_viajero_place_terms( 'tipo_destino' );
$selected_municipality = isset( $_GET['municipio'] ) && is_string( $_GET['municipio'] ) ? sanitize_title( wp_unslash( $_GET['municipio'] ) ) : '';
$selected_category     = isset( $_GET['tipo_destino'] ) && is_string( $_GET['tipo_destino'] ) ? sanitize_title( wp_unslash( $_GET['tipo_destino'] ) ) : '';
?>
<main id="contenido">
	<section class="archive-hero">
		<div class="container archive-hero-inner">
			<p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span><?php esc_html_e( 'El corazón verde de Colombia', 'guia-viajero' ); ?></p>
			<h1><?php esc_html_e( 'Lugares que', 'guia-viajero' ); ?><br><em><?php esc_html_e( 'te llaman.', 'guia-viajero' ); ?></em></h1>
			<p><?php esc_html_e( 'Encuentra el rincón perfecto para tu próxima historia en el Quindío.', 'guia-viajero' ); ?></p>
		</div>
	</section>
	<section class="section archive-section">
		<div class="container">
			<form class="archive-filters" action="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>" method="get">
				<label class="archive-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Buscar destinos', 'guia-viajero' ); ?></span>
					<input type="search" name="s" placeholder="<?php esc_attr_e( 'Buscar un lugar...', 'guia-viajero' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Filtrar por municipio', 'guia-viajero' ); ?></span>
					<select name="municipio">
						<option value=""><?php esc_html_e( 'Todos los municipios', 'guia-viajero' ); ?></option>
						<?php foreach ( $municipalities as $municipality ) : ?>
							<option value="<?php echo esc_attr( $municipality->slug ); ?>" <?php selected( $selected_municipality, $municipality->slug ); ?>><?php echo esc_html( $municipality->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Filtrar por experiencia', 'guia-viajero' ); ?></span>
					<select name="tipo_destino">
						<option value=""><?php esc_html_e( 'Todas las experiencias', 'guia-viajero' ); ?></option>
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->slug ); ?>" <?php selected( $selected_category, $category->slug ); ?>><?php echo esc_html( $category->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button class="button button-dark" type="submit"><?php esc_html_e( 'Filtrar', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></button>
			</form>

			<?php if ( have_posts() ) : ?>
				<div class="archive-intro">
					<p><?php echo esc_html( sprintf( _n( '%s lugar para descubrir', '%s lugares para descubrir', (int) $wp_query->found_posts, 'guia-viajero' ), number_format_i18n( (int) $wp_query->found_posts ) ) ); ?></p>
				</div>
				<div class="destination-grid">
					<?php while ( have_posts() ) : ?>
						<?php the_post(); ?>
						<?php get_template_part( 'template-parts/destination-card' ); ?>
					<?php endwhile; ?>
				</div>
				<div class="pagination"><?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => __( '← Anterior', 'guia-viajero' ), 'next_text' => __( 'Siguiente →', 'guia-viajero' ) ) ); ?></div>
			<?php else : ?>
				<div class="empty-state">
					<span class="empty-state-icon" aria-hidden="true">⌕</span>
					<h2><?php esc_html_e( 'Todavía no encontramos ese lugar.', 'guia-viajero' ); ?></h2>
					<p><?php esc_html_e( 'Prueba con otro término o cambia los filtros para encontrar tu próximo destino.', 'guia-viajero' ); ?></p>
					<a class="button button-dark" href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( 'Ver todos los lugares', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php get_footer(); ?>
