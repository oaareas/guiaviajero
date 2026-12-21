<?php
/**
 * Directorio: buscador, filtros combinados, resultados, paginación y estado vacío.
 *
 * Sirve para /directorio/, /directorio/categoria/<x>/ y /municipio/<x>/.
 * Sin JavaScript funciona con el envío del formulario y la paginación normal;
 * con JavaScript los resultados se actualizan sin recargar y la URL sigue siendo compartible.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

use GuiaViajero\Frontend\Templates;

get_header();

global $wp_query;
$gvd_f     = gv_filters();
$gvd_total = (int) $wp_query->found_posts;
$gvd_muns  = gv_terms( 'municipio' );
$gvd_all   = gv_terms( 'categoria_establecimiento' );
$gvd_cats  = array_values( array_filter( $gvd_all, static fn( $t ) => 0 === $t['parent'] ) );
$gvd_types = array_values( array_filter( $gvd_all, static fn( $t ) => 0 !== $t['parent'] && $t['count'] > 0 ) );
$gvd_by_id = array_column( $gvd_all, null, 'id' );
$gvd_find  = static function ( array $list, string $slug ): ?array {
	foreach ( $list as $t ) {
		if ( $t['slug'] === $slug ) {
			return $t;
		}
	}
	return null;
};
$gvd_mun_t  = $gvd_f['mun'] ? $gvd_find( $gvd_muns, $gvd_f['mun'] ) : null;
$gvd_cat_t  = $gvd_f['cat'] ? $gvd_find( $gvd_all, $gvd_f['cat'] ) : null;
$gvd_tipo_t = $gvd_f['tipo'] ? $gvd_find( $gvd_all, $gvd_f['tipo'] ) : null;
// Un tipo elegido implica su categoría.
if ( $gvd_tipo_t && ! $gvd_cat_t && isset( $gvd_by_id[ $gvd_tipo_t['parent'] ] ) ) {
	$gvd_cat_t = $gvd_by_id[ $gvd_tipo_t['parent'] ];
}
$gvd_base = gv_directory_url();

// Título e introducción según la vista.
$gvd_what  = $gvd_tipo_t['name'] ?? ( $gvd_cat_t['name'] ?? '' );
$gvd_where = $gvd_mun_t['name'] ?? '';
if ( $gvd_what && $gvd_where ) {
	/* translators: 1: categoría, 2: municipio. */
	$gvd_title = sprintf( __( '%1$s en %2$s', 'guia-viajero' ), $gvd_what, $gvd_where );
} elseif ( $gvd_what ) {
	/* translators: %s: categoría. */
	$gvd_title = sprintf( __( '%s en el Quindío', 'guia-viajero' ), $gvd_what );
} elseif ( $gvd_where ) {
	/* translators: %s: municipio. */
	$gvd_title = sprintf( __( 'Directorio de %s', 'guia-viajero' ), $gvd_where );
} else {
	$gvd_title = __( 'Directorio del Quindío', 'guia-viajero' );
}
$gvd_obj   = get_queried_object();
$gvd_intro = $gvd_obj instanceof WP_Term ? (string) get_term_meta( $gvd_obj->term_id, 'gv_intro', true ) : '';
$gvd_intro = $gvd_intro ?: __( 'Busca por nombre o combina municipio, categoría y tipo de servicio.', 'guia-viajero' );

// Filtros activos como «chips» que se quitan uno a uno.
$gvd_active = array_filter(
	array(
		'buscar' => '' !== $gvd_f['buscar'] ? '«' . $gvd_f['buscar'] . '»' : '',
		'mun'    => $gvd_mun_t['name'] ?? '',
		'cat'    => $gvd_f['cat'] ? ( $gvd_cat_t['name'] ?? '' ) : '',
		'tipo'   => $gvd_tipo_t['name'] ?? '',
	)
);
$gvd_crumbs = array( array( __( 'Inicio', 'guia-viajero' ), home_url( '/' ) ), array( __( 'Directorio', 'guia-viajero' ), $gvd_base ) );
if ( $gvd_obj instanceof WP_Term ) {
	$gvd_crumbs[] = array( $gvd_obj->name, '' );
}
?>
<main id="contenido" class="gvd gvd-archive">
	<div class="gvd-wrap">
		<?php Templates::breadcrumbs( $gvd_crumbs ); ?>
		<header class="gvd-page-head">
			<h1><?php echo esc_html( $gvd_title ); ?></h1>
			<p class="gvd-lead"><?php echo esc_html( $gvd_intro ); ?></p>
		</header>

		<form class="gvd-filters" role="search" method="get" action="<?php echo esc_url( $gvd_base ); ?>" aria-label="<?php esc_attr_e( 'Buscar en el directorio', 'guia-viajero' ); ?>" data-gvd-filters>
			<div class="gvd-f gvd-f-q">
				<label for="gvd-buscar"><?php esc_html_e( 'Nombre', 'guia-viajero' ); ?></label>
				<input id="gvd-buscar" type="search" name="buscar" value="<?php echo esc_attr( $gvd_f['buscar'] ); ?>" placeholder="<?php esc_attr_e( 'Ej. hostal, café, museo', 'guia-viajero' ); ?>" autocomplete="off" maxlength="80">
			</div>
			<div class="gvd-f">
				<label for="gvd-mun"><?php esc_html_e( 'Municipio', 'guia-viajero' ); ?></label>
				<select id="gvd-mun" name="mun">
					<option value=""><?php esc_html_e( 'Todos', 'guia-viajero' ); ?></option>
					<?php foreach ( $gvd_muns as $gvd_t ) : ?>
						<option value="<?php echo esc_attr( $gvd_t['slug'] ); ?>" <?php selected( $gvd_f['mun'], $gvd_t['slug'] ); ?>><?php echo esc_html( $gvd_t['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="gvd-f">
				<label for="gvd-cat"><?php esc_html_e( 'Categoría', 'guia-viajero' ); ?></label>
				<select id="gvd-cat" name="cat">
					<option value=""><?php esc_html_e( 'Todas', 'guia-viajero' ); ?></option>
					<?php foreach ( $gvd_cats as $gvd_t ) : ?>
						<option value="<?php echo esc_attr( $gvd_t['slug'] ); ?>" <?php selected( $gvd_cat_t['slug'] ?? '', $gvd_t['slug'] ); ?>><?php echo esc_html( $gvd_t['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<?php if ( $gvd_types ) : ?>
				<div class="gvd-f">
					<label for="gvd-tipo"><?php esc_html_e( 'Tipo de servicio', 'guia-viajero' ); ?></label>
					<select id="gvd-tipo" name="tipo" data-gvd-tipo>
						<option value=""><?php esc_html_e( 'Todos', 'guia-viajero' ); ?></option>
						<?php foreach ( $gvd_cats as $gvd_c ) : ?>
							<?php
							$gvd_children = array_filter( $gvd_types, static fn( $t ) => $t['parent'] === $gvd_c['id'] );
							if ( ! $gvd_children ) {
								continue;
							}
							?>
							<optgroup label="<?php echo esc_attr( $gvd_c['name'] ); ?>" data-parent="<?php echo esc_attr( $gvd_c['slug'] ); ?>">
								<?php foreach ( $gvd_children as $gvd_t ) : ?>
									<option value="<?php echo esc_attr( $gvd_t['slug'] ); ?>" <?php selected( $gvd_f['tipo'], $gvd_t['slug'] ); ?>><?php echo esc_html( $gvd_t['name'] ); ?></option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<div class="gvd-f gvd-f-submit">
				<button type="submit" class="gvd-btn gvd-btn-primary"><?php echo gvd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Buscar', 'guia-viajero' ); ?></button>
			</div>
		</form>

		<div class="gvd-results" data-gvd-results>
			<div class="gvd-status">
				<p class="gvd-count" role="status">
					<?php
					/* translators: %s: número de establecimientos. */
					echo wp_kses( sprintf( _n( '<b>%s</b> establecimiento', '<b>%s</b> establecimientos', $gvd_total, 'guia-viajero' ), esc_html( number_format_i18n( $gvd_total ) ) ), array( 'b' => array() ) );
					?>
				</p>
				<?php if ( $gvd_active ) : ?>
					<ul class="gvd-active" aria-label="<?php esc_attr_e( 'Filtros aplicados', 'guia-viajero' ); ?>">
						<?php foreach ( $gvd_active as $gvd_key => $gvd_label ) : ?>
							<?php $gvd_rest = array_diff_key( $gvd_f, array( $gvd_key => 1 ) + ( 'cat' === $gvd_key ? array( 'tipo' => 1 ) : array() ) ); ?>
							<li><a class="gvd-chip is-filter" href="<?php echo esc_url( gv_directory_url( $gvd_rest ) ); ?>"><?php echo esc_html( $gvd_label ); ?><?php echo gvd_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"> <?php esc_html_e( '(quitar filtro)', 'guia-viajero' ); ?></span></a></li>
						<?php endforeach; ?>
						<?php if ( count( $gvd_active ) > 1 ) : ?>
							<li><a class="gvd-clear" href="<?php echo esc_url( $gvd_base ); ?>"><?php esc_html_e( 'Limpiar filtros', 'guia-viajero' ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php if ( have_posts() ) : ?>
				<div class="gvd-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						gv_card( get_the_ID() );
					endwhile;
					?>
				</div>
				<?php
				$gvd_pages = paginate_links(
					array(
						'type'      => 'array',
						'mid_size'  => 1,
						'prev_text' => '<span aria-hidden="true">←</span> ' . esc_html__( 'Anterior', 'guia-viajero' ),
						'next_text' => esc_html__( 'Siguiente', 'guia-viajero' ) . ' <span aria-hidden="true">→</span>',
					)
				);
				?>
				<?php if ( $gvd_pages ) : ?>
					<nav class="gvd-pages" aria-label="<?php esc_attr_e( 'Paginación', 'guia-viajero' ); ?>">
						<ul>
							<?php foreach ( $gvd_pages as $gvd_p ) : ?>
								<li><?php echo wp_kses_post( $gvd_p ); ?></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>
			<?php else : ?>
				<div class="gvd-empty">
					<?php echo gvd_icon( 'empty' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<h2><?php esc_html_e( 'No encontramos lugares con esos filtros', 'guia-viajero' ); ?></h2>
					<p><?php esc_html_e( 'Prueba quitando un filtro o busca la misma categoría en todo el Quindío.', 'guia-viajero' ); ?></p>
					<div class="gvd-empty-actions">
						<?php if ( $gvd_f['mun'] && ( $gvd_f['cat'] || $gvd_f['tipo'] || '' !== $gvd_f['buscar'] ) ) : ?>
							<a class="gvd-btn gvd-btn-primary" href="<?php echo esc_url( gv_directory_url( array_diff_key( $gvd_f, array( 'mun' => 1 ) ) ) ); ?>"><?php esc_html_e( 'Buscar en todo el Quindío', 'guia-viajero' ); ?></a>
						<?php endif; ?>
						<a class="gvd-btn gvd-btn-ghost" href="<?php echo esc_url( $gvd_base ); ?>"><?php esc_html_e( 'Limpiar filtros', 'guia-viajero' ); ?></a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
