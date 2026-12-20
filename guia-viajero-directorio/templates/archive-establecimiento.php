<?php
/**
 * Página de archivo del directorio: encabezado, buscador, filtros, cuadrícula y «Cargar más».
 *
 * Sin JavaScript funciona con envío del formulario y paginación normal.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

global $wp_query;
$gvd_f      = gvd_filters();
$gvd_total  = (int) $wp_query->found_posts;
$gvd_paged  = max( 1, (int) get_query_var( 'paged' ) );
$gvd_shown  = min( $gvd_total, ( $gvd_paged - 1 ) * (int) $wp_query->get( 'posts_per_page' ) + (int) $wp_query->post_count );
$gvd_base   = get_post_type_archive_link( 'establecimiento' );
$gvd_muns   = get_terms( array( 'taxonomy' => 'municipio', 'hide_empty' => false ) );
$gvd_cats   = get_terms( array( 'taxonomy' => 'categoria_establecimiento', 'hide_empty' => false ) );
$gvd_muns   = is_wp_error( $gvd_muns ) ? array() : $gvd_muns;
$gvd_cats   = is_wp_error( $gvd_cats ) ? array() : $gvd_cats;
$gvd_active = '' !== $gvd_f['buscar'] || $gvd_f['mun'] || $gvd_f['cat'];
$gvd_mun_t  = $gvd_f['mun'] ? get_term_by( 'slug', $gvd_f['mun'], 'municipio' ) : null;
$gvd_cat_t  = $gvd_f['cat'] ? get_term_by( 'slug', $gvd_f['cat'], 'categoria_establecimiento' ) : null;
?>
<main id="contenido" class="gvd">
	<section class="gvd-band">
		<div class="container">
			<p class="gvd-kicker"><?php esc_html_e( 'Directorio', 'guia-viajero-directorio' ); ?></p>
			<h1><?php esc_html_e( 'Dónde comer, dormir y', 'guia-viajero-directorio' ); ?> <em><?php esc_html_e( 'vivir', 'guia-viajero-directorio' ); ?></em> <?php esc_html_e( 'el Quindío', 'guia-viajero-directorio' ); ?></h1>
			<p class="gvd-lead"><?php esc_html_e( 'Encuentra establecimientos por nombre, municipio o categoría y contáctalos directamente.', 'guia-viajero-directorio' ); ?></p>
		</div>
	</section>

	<div class="container">
		<form class="gvd-filters" role="search" method="get" action="<?php echo esc_url( $gvd_base ); ?>" aria-label="<?php esc_attr_e( 'Filtrar establecimientos', 'guia-viajero-directorio' ); ?>" data-gvd-filters>
			<div class="gvd-f gvd-f-search">
				<label for="gvd-buscar"><?php esc_html_e( 'Buscar por nombre', 'guia-viajero-directorio' ); ?></label>
				<?php echo gvd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input id="gvd-buscar" type="search" name="buscar" value="<?php echo esc_attr( $gvd_f['buscar'] ); ?>" placeholder="<?php esc_attr_e( 'Ej. café, hostal, fogón', 'guia-viajero-directorio' ); ?>" autocomplete="off">
			</div>
			<div class="gvd-f">
				<label for="gvd-mun"><?php esc_html_e( 'Municipio', 'guia-viajero-directorio' ); ?></label>
				<select id="gvd-mun" name="mun">
					<option value=""><?php esc_html_e( 'Todos los municipios', 'guia-viajero-directorio' ); ?></option>
					<?php foreach ( $gvd_muns as $gvd_t ) : ?>
						<option value="<?php echo esc_attr( $gvd_t->slug ); ?>" <?php selected( $gvd_f['mun'], $gvd_t->slug ); ?>><?php echo esc_html( $gvd_t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="gvd-f">
				<label for="gvd-cat"><?php esc_html_e( 'Categoría', 'guia-viajero-directorio' ); ?></label>
				<select id="gvd-cat" name="cat">
					<option value=""><?php esc_html_e( 'Todas las categorías', 'guia-viajero-directorio' ); ?></option>
					<?php foreach ( $gvd_cats as $gvd_t ) : ?>
						<option value="<?php echo esc_attr( $gvd_t->slug ); ?>" <?php selected( $gvd_f['cat'], $gvd_t->slug ); ?>><?php echo esc_html( $gvd_t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="gvd-f-actions">
				<button class="gvd-btn" type="submit" data-gvd-submit><?php esc_html_e( 'Buscar', 'guia-viajero-directorio' ); ?></button>
				<?php if ( $gvd_active ) : ?>
					<a class="gvd-btn is-outline" href="<?php echo esc_url( $gvd_base ); ?>"><?php esc_html_e( 'Limpiar filtros', 'guia-viajero-directorio' ); ?></a>
				<?php endif; ?>
			</div>
		</form>

		<p class="gvd-count" aria-live="polite">
			<?php
			if ( $gvd_total ) {
				/* translators: %s: número de establecimientos. */
				$gvd_label = sprintf( _n( '%s establecimiento', '%s establecimientos', $gvd_total, 'guia-viajero-directorio' ), '<b>' . number_format_i18n( $gvd_total ) . '</b>' );
				if ( $gvd_mun_t ) {
					/* translators: %s: municipio. */
					$gvd_label .= ' ' . sprintf( esc_html__( 'en %s', 'guia-viajero-directorio' ), esc_html( $gvd_mun_t->name ) );
				}
				echo wp_kses( $gvd_label, array( 'b' => array() ) );
			} else {
				esc_html_e( 'Sin resultados', 'guia-viajero-directorio' );
			}
			?>
		</p>

		<div class="gvd-grid" data-gvd-grid>
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) {
					the_post();
					gvd_card();
				}
				?>
			<?php else : ?>
				<div class="gvd-empty">
					<?php echo gvd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<h2><?php esc_html_e( 'No encontramos establecimientos', 'guia-viajero-directorio' ); ?></h2>
					<p>
						<?php
						$gvd_parts = array();
						if ( '' !== $gvd_f['buscar'] ) {
							/* translators: %s: texto buscado. */
							$gvd_parts[] = sprintf( __( 'para «%s»', 'guia-viajero-directorio' ), $gvd_f['buscar'] );
						}
						if ( $gvd_mun_t ) {
							/* translators: %s: municipio. */
							$gvd_parts[] = sprintf( __( 'en %s', 'guia-viajero-directorio' ), $gvd_mun_t->name );
						}
						if ( $gvd_cat_t ) {
							/* translators: %s: categoría. */
							$gvd_parts[] = sprintf( __( 'en la categoría %s', 'guia-viajero-directorio' ), $gvd_cat_t->name );
						}
						echo esc_html( trim( __( 'No hay resultados', 'guia-viajero-directorio' ) . ' ' . implode( ' ', $gvd_parts ) ) . '. ' . __( 'Prueba con otro nombre o quita algún filtro.', 'guia-viajero-directorio' ) );
						?>
					</p>
					<a class="gvd-btn" href="<?php echo esc_url( $gvd_base ); ?>"><?php esc_html_e( 'Ver todos los establecimientos', 'guia-viajero-directorio' ); ?></a>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $gvd_total && $wp_query->max_num_pages > 1 ) : ?>
			<div class="gvd-more" data-gvd-more>
				<div class="gvd-bar" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) round( $gvd_shown / $gvd_total * 100 ) ); ?>%"></i></div>
				<span data-gvd-status data-total="<?php echo esc_attr( (string) $gvd_total ); ?>">
					<?php
					/* translators: 1: mostrados, 2: total. */
					echo esc_html( sprintf( __( 'Mostrando %1$s de %2$s', 'guia-viajero-directorio' ), number_format_i18n( $gvd_shown ), number_format_i18n( $gvd_total ) ) );
					?>
				</span>
				<?php $gvd_next = get_next_posts_page_link(); ?>
				<?php if ( $gvd_paged < $wp_query->max_num_pages && $gvd_next ) : ?>
					<a class="gvd-btn is-outline" href="<?php echo esc_url( $gvd_next ); ?>" data-gvd-loadmore><?php esc_html_e( 'Cargar más establecimientos', 'guia-viajero-directorio' ); ?></a>
				<?php endif; ?>
				<nav class="gvd-pages" aria-label="<?php esc_attr_e( 'Páginas del directorio', 'guia-viajero-directorio' ); ?>">
					<?php echo wp_kses_post( paginate_links( array( 'prev_text' => '←', 'next_text' => '→' ) ) ); ?>
				</nav>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
