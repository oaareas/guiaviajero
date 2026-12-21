<?php
/**
 * Listado de destinos (plugin «Destinos del Quindío»), mientras siga activo.
 *
 * @package GuiaViajero
 */

get_header();
?>
<main id="contenido" class="gv-page">
	<div class="gv-container">
		<header class="gv-page-head">
			<h1><?php esc_html_e( 'Lugares para visitar', 'guia-viajero' ); ?></h1>
			<p><?php esc_html_e( 'Parques, miradores y experiencias del Quindío.', 'guia-viajero' ); ?></p>
		</header>

		<?php if ( have_posts() ) : ?>
			<ul class="gv-list">
				<?php
				while ( have_posts() ) :
					the_post();
					$gv_mun  = get_the_terms( get_the_ID(), 'municipio' );
					$gv_kind = get_the_terms( get_the_ID(), 'tipo_destino' );
					$gv_meta = array_filter(
						array(
							is_array( $gv_kind ) && $gv_kind ? $gv_kind[0]->name : '',
							is_array( $gv_mun ) && $gv_mun ? $gv_mun[0]->name : '',
						)
					);
					?>
					<li>
						<article <?php post_class( 'gv-list-item' ); ?>>
							<?php if ( $gv_meta ) : ?><span class="gv-list-meta"><?php echo esc_html( implode( ' · ', $gv_meta ) ); ?></span><?php endif; ?>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26 ) ); ?></p>
						</article>
					</li>
				<?php endwhile; ?>
			</ul>
			<div class="gv-pagination"><?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?></div>
		<?php else : ?>
			<div class="gv-empty-state"><h2><?php esc_html_e( 'Aún no hay lugares publicados', 'guia-viajero' ); ?></h2></div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
