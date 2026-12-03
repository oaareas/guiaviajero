<?php
/**
 * Single destination.
 *
 * @package GuiaViajero
 */

get_header();
while ( have_posts() ) :
	the_post();
	$municipalities = get_the_terms( get_the_ID(), 'municipio' );
	$categories     = get_the_terms( get_the_ID(), 'tipo_destino' );
	$municipality   = is_array( $municipalities ) && ! empty( $municipalities ) ? $municipalities[0]->name : '';
	$category       = is_array( $categories ) && ! empty( $categories ) ? $categories[0]->name : '';
	$fields         = array(
		__( 'Dirección', 'guia-viajero' ) => get_post_meta( get_the_ID(), '_gv_direccion', true ),
		__( 'Horario', 'guia-viajero' )   => get_post_meta( get_the_ID(), '_gv_horario', true ),
		__( 'Precio', 'guia-viajero' )    => get_post_meta( get_the_ID(), '_gv_precio', true ),
		__( 'Duración', 'guia-viajero' )  => get_post_meta( get_the_ID(), '_gv_duracion', true ),
	);
	$maps_url       = get_post_meta( get_the_ID(), '_gv_mapa', true );
	$website_url    = get_post_meta( get_the_ID(), '_gv_web', true );
	$phone          = get_post_meta( get_the_ID(), '_gv_telefono', true );
	?>
	<main id="contenido" class="single-destination">
		<section class="single-hero">
			<div class="single-hero-image">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'full' ); ?>
				<?php else : ?>
					<img src="https://images.unsplash.com/photo-1470770841072-f978cf4d019e?auto=format&amp;fit=crop&amp;w=2000&amp;q=90" alt="<?php echo esc_attr( get_the_title() ); ?>">
				<?php endif; ?>
			</div>
			<div class="single-hero-shade"></div>
			<div class="container single-hero-content">
				<a class="back-link" href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>">← <?php esc_html_e( 'Todos los lugares', 'guia-viajero' ); ?></a>
				<?php if ( $category ) : ?><span class="single-category"><?php echo esc_html( $category ); ?></span><?php endif; ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( $municipality ) : ?><p class="single-location"><span aria-hidden="true">⌖</span><?php echo esc_html( $municipality ); ?>, <?php esc_html_e( 'Quindío', 'guia-viajero' ); ?></p><?php endif; ?>
			</div>
		</section>
		<section class="section single-body">
			<div class="container single-layout">
				<article class="single-description">
					<p class="eyebrow"><span class="eyebrow-line"></span><?php esc_html_e( 'Conoce este lugar', 'guia-viajero' ); ?></p>
					<div class="entry-content"><?php the_content(); ?></div>
					<?php if ( $phone ) : ?>
						<p><a class="text-link" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php esc_html_e( 'Llamar para consultar', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a></p>
					<?php endif; ?>
					<?php if ( $website_url ) : ?>
						<p><a class="button button-outline" href="<?php echo esc_url( $website_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Visitar sitio oficial', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a></p>
					<?php endif; ?>
				</article>
				<aside class="destination-facts">
					<h2><?php esc_html_e( 'Antes de ir', 'guia-viajero' ); ?></h2>
					<?php foreach ( $fields as $label => $value ) : ?>
						<?php if ( $value ) : ?>
							<div class="fact-row"><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( $value ); ?></strong></div>
						<?php endif; ?>
					<?php endforeach; ?>
					<?php if ( $maps_url ) : ?>
						<a class="button button-dark button-wide" href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Cómo llegar', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
					<?php endif; ?>
					<p class="facts-note"><?php esc_html_e( 'Confirma horarios y tarifas directamente con el lugar antes de tu visita.', 'guia-viajero' ); ?></p>
				</aside>
			</div>
		</section>
	</main>
	<?php
endwhile;
get_footer();
