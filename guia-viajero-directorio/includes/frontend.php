<?php
/**
 * Frontend: plantillas, consulta del archivo, recursos y sprite de iconos.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gvd_image_sizes() {
	add_image_size( 'gvd-logo', 224, 224, false );
	add_image_size( 'gvd-og', 1200, 630, true );
}
add_action( 'after_setup_theme', 'gvd_image_sizes' );

function gvd_is_directory() {
	return is_singular( 'establecimiento' ) || is_post_type_archive( 'establecimiento' ) || is_tax( 'categoria_establecimiento' );
}

/**
 * Valores de los filtros del archivo (?buscar=&mun=&cat=).
 */
function gvd_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros públicos de solo lectura.
	$get = static function ( $key ) {
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
	};
	// phpcs:enable
	$cat = sanitize_title( $get( 'cat' ) );
	if ( ! $cat && is_tax( 'categoria_establecimiento' ) ) {
		$cat = get_queried_object()->slug;
	}
	return array(
		'buscar' => sanitize_text_field( $get( 'buscar' ) ),
		'mun'    => sanitize_title( $get( 'mun' ) ),
		'cat'    => $cat,
	);
}

function gvd_archive_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( ! $query->is_post_type_archive( 'establecimiento' ) && ! $query->is_tax( 'categoria_establecimiento' ) ) {
		return;
	}

	$f = gvd_filters();
	$query->set( 'posts_per_page', (int) gvd_settings()['per_page'] );
	$query->set( 'orderby', array( 'title' => 'ASC' ) );

	if ( '' !== $f['buscar'] ) {
		$query->set( 's', $f['buscar'] );
		$query->set( 'search_columns', array( 'post_title' ) );
	}

	$tax = array();
	foreach ( array( 'mun' => 'municipio', 'cat' => 'categoria_establecimiento' ) as $param => $taxonomy ) {
		if ( $f[ $param ] && term_exists( $f[ $param ], $taxonomy ) ) {
			$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $f[ $param ] );
		}
	}
	if ( count( $tax ) > 1 ) {
		$tax['relation'] = 'AND';
	}
	if ( $tax ) {
		$query->set( 'tax_query', $tax );
	}
}
add_action( 'pre_get_posts', 'gvd_archive_query' );

/**
 * Usa las plantillas del plugin, salvo que el tema traiga las suyas con el mismo nombre.
 */
function gvd_template_include( $template ) {
	$name = '';
	if ( is_singular( 'establecimiento' ) ) {
		$name = 'single-establecimiento.php';
	} elseif ( is_post_type_archive( 'establecimiento' ) || is_tax( 'categoria_establecimiento' ) ) {
		$name = 'archive-establecimiento.php';
	}
	if ( ! $name ) {
		return $template;
	}
	$theme = locate_template( array( $name ) );
	return $theme ? $theme : GVD_DIR . 'templates/' . $name;
}
add_filter( 'template_include', 'gvd_template_include', 20 );

/**
 * Imprime una tarjeta compacta. Un tema puede reemplazarla con guia-viajero-directorio/card.php.
 */
function gvd_card( $post = null ) {
	$e    = gvd_get( $post );
	$file = locate_template( array( 'guia-viajero-directorio/card.php' ) );
	include $file ? $file : GVD_DIR . 'templates/card.php';
}

/**
 * Atributos de medición para un enlace de acción.
 */
function gvd_track( $event, $action, $post_id ) {
	return sprintf( 'data-gvd-event="%s" data-gvd-action="%s" data-gvd-id="%d"', esc_attr( $event ), esc_attr( $action ), (int) $post_id );
}

/**
 * ¿Hay que cargar estilos, iconos y scripts del directorio en esta vista?
 * Un tema puede activarlo en otras páginas que muestran tarjetas (por ejemplo, su portada) con el filtro gvd_load_assets.
 */
function gvd_load_assets() {
	return (bool) apply_filters( 'gvd_load_assets', gvd_is_directory() );
}

function gvd_enqueue() {
	if ( ! gvd_load_assets() ) {
		return;
	}
	wp_enqueue_style( 'gvd-directorio', GVD_URL . 'assets/css/directorio.css', array(), GVD_VERSION );
	wp_enqueue_script( 'gvd-directorio', GVD_URL . 'assets/js/directorio.js', array(), GVD_VERSION, true );
	wp_localize_script(
		'gvd-directorio',
		'gvdConfig',
		array(
			'tracking' => gvd_tracking_enabled(),
			'endpoint' => gvd_tracking_enabled() && gvd_settings()['capi_token'] ? esc_url_raw( rest_url( 'gvd/v1/evento' ) ) : '',
			'i18n'     => array(
				'copied'   => __( 'Enlace copiado', 'guia-viajero-directorio' ),
				'copyFail' => __( 'Selecciona el enlace y cópialo', 'guia-viajero-directorio' ),
				'loading'  => __( 'Cargando…', 'guia-viajero-directorio' ),
				'showing'  => __( 'Mostrando %1$s de %2$s', 'guia-viajero-directorio' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'gvd_enqueue' );

function gvd_body_class( $classes ) {
	if ( gvd_is_directory() ) {
		$classes[] = 'gvd-page';
	}
	return $classes;
}
add_filter( 'body_class', 'gvd_body_class' );

function gvd_sprite() {
	if ( ! gvd_load_assets() ) {
		return;
	}
	include GVD_DIR . 'templates/sprite.php';
}
add_action( 'wp_footer', 'gvd_sprite', 5 );
