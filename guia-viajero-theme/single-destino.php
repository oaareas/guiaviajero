<?php
/**
 * Ficha de un destino (plugin «Destinos del Quindío»), mientras siga activo.
 *
 * @package GuiaViajero
 */

get_header();

while ( have_posts() ) :
	the_post();
	$gv_id    = get_the_ID();
	$gv_mun   = get_the_terms( $gv_id, 'municipio' );
	$gv_kind  = get_the_terms( $gv_id, 'tipo_destino' );
	$gv_facts = array_filter(
		array(
			__( 'Dirección', 'guia-viajero' ) => (string) get_post_meta( $gv_id, '_gv_direccion', true ),
			__( 'Horario', 'guia-viajero' )   => (string) get_post_meta( $gv_id, '_gv_horario', true ),
			__( 'Precio', 'guia-viajero' )    => (string) get_post_meta( $gv_id, '_gv_precio', true ),
			__( 'Duración', 'guia-viajero' )  => (string) get_post_meta( $gv_id, '_gv_duracion', true ),
		)
	);
	$gv_map   = (string) get_post_meta( $gv_id, '_gv_mapa', true );
	$gv_web   = (string) get_post_meta( $gv_id, '_gv_web', true );
	$gv_phone = preg_replace( '/[^0-9+]/', '', (string) get_post_meta( $gv_id, '_gv_telefono', true ) );
	$gv_meta  = array_filter(
		array(
			is_array( $gv_kind ) && $gv_kind ? $gv_kind[0]->name : '',
			is_array( $gv_mun ) && $gv_mun ? $gv_mun[0]->name . ', Quindío' : '',
		)
	);
	?>
	<main id="contenido" class="gv-page">
		<div class="gv-container">
			<article <?php post_class( 'gv-article' ); ?>>
				<p><a href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( '← Todos los lugares', 'guia-viajero' ); ?></a></p>
				<header class="gv-page-head">
					<?php if ( $gv_meta ) : ?><span class="gv-list-meta"><?php echo esc_html( implode( ' · ', $gv_meta ) ); ?></span><?php endif; ?>
					<h1><?php the_title(); ?></h1>
				</header>
				<div class="gv-prose"><?php the_content(); ?></div>

				<?php if ( $gv_facts ) : ?>
					<dl class="gv-facts">
						<?php foreach ( $gv_facts as $gv_label => $gv_value ) : ?>
							<div><dt><?php echo esc_html( $gv_label ); ?></dt><dd><?php echo esc_html( $gv_value ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php if ( $gv_phone || $gv_web || $gv_map ) : ?>
					<p class="gv-actions">
						<?php if ( $gv_phone ) : ?><a class="gv-btn gv-btn-sun" href="<?php echo esc_url( 'tel:' . $gv_phone ); ?>"><?php esc_html_e( 'Llamar', 'guia-viajero' ); ?></a><?php endif; ?>
						<?php if ( $gv_map ) : ?><a class="gv-btn gv-btn-blue" href="<?php echo esc_url( $gv_map ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Cómo llegar', 'guia-viajero' ); ?></a><?php endif; ?>
						<?php if ( $gv_web ) : ?><a class="gv-btn gv-btn-line" href="<?php echo esc_url( $gv_web ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Sitio oficial', 'guia-viajero' ); ?></a><?php endif; ?>
					</p>
				<?php endif; ?>
			</article>
		</div>
	</main>
	<?php
endwhile;

get_footer();
