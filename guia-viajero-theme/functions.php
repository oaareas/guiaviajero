<?php
/**
 * Guía Viajero Theme 3.0: identidad visual, plantillas generales y portada.
 *
 * El tema solo presenta. Los datos (fichas, municipios, categorías, textos de portada,
 * contacto y redes) vienen del plugin «Guía Viajero»; si el plugin no está activo,
 * el tema sigue funcionando con textos por defecto y oculta las secciones del directorio.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

define( 'GV_THEME_VERSION', '3.1.1' );

function guia_viajero_setup() {
	load_theme_textdomain( 'guia-viajero', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 96, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	register_nav_menus(
		array(
			'primary' => __( 'Menú principal', 'guia-viajero' ),
			'footer'  => __( 'Pie: Guía Viajero', 'guia-viajero' ),
			'legal'   => __( 'Pie: enlaces legales', 'guia-viajero' ),
		)
	);
}
add_action( 'after_setup_theme', 'guia_viajero_setup' );

/**
 * Si la portada estática apunta a una página que ya no existe, vuelve a la portada del tema.
 */
function guia_viajero_repair_missing_front_page() {
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		return;
	}
	$front = get_post( absint( get_option( 'page_on_front' ) ) );
	if ( ! $front || 'page' !== $front->post_type || 'publish' !== $front->post_status ) {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}
}
add_action( 'after_switch_theme', 'guia_viajero_repair_missing_front_page' );

function guia_viajero_enqueue_assets() {
	wp_enqueue_style( 'guia-viajero-fonts', get_template_directory_uri() . '/assets/css/fonts.css', array(), GV_THEME_VERSION );
	wp_enqueue_style( 'guia-viajero-site', get_template_directory_uri() . '/assets/css/site.css', array( 'guia-viajero-fonts' ), GV_THEME_VERSION );
	wp_enqueue_script( 'guia-viajero-site', get_template_directory_uri() . '/assets/js/site.js', array(), GV_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'guia_viajero_enqueue_assets' );

/**
 * URL de un recurso del tema.
 */
function guia_viajero_asset( $path ) {
	return get_template_directory_uri() . '/assets/' . ltrim( $path, '/' );
}

/**
 * Precarga de la fuente de texto, color del navegador y favicon de la brújula si no hay icono del sitio.
 */
function guia_viajero_head_assets() {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( guia_viajero_asset( 'fonts/nunitosans-latin.woff2' ) ) );
	echo '<meta name="theme-color" content="#234d9c">' . "\n";
	if ( ! has_site_icon() ) {
		printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( guia_viajero_asset( 'img/favicon-32.png' ) ) );
		printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( guia_viajero_asset( 'img/favicon-192.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( guia_viajero_asset( 'img/apple-touch-icon.png' ) ) );
	}
}
add_action( 'wp_head', 'guia_viajero_head_assets', 2 );

/* -------------------------------------------------------------------------
 * Datos del plugin, con valores por defecto si no está activo
 * ---------------------------------------------------------------------- */

function guia_viajero_has_directory() {
	return function_exists( 'gv_establishment' ) && post_type_exists( 'establecimiento' );
}

/**
 * Ajuste del plugin (Configuración o, con prefijo «home.», Portada).
 *
 * @param mixed $default Valor si el plugin no está activo o el campo está vacío.
 * @return mixed
 */
function guia_viajero_setting( $key, $default = '' ) {
	if ( ! function_exists( 'gv_setting' ) ) {
		return $default;
	}
	$value = gv_setting( $key );
	return ( null === $value || '' === $value ) ? $default : $value;
}

/**
 * ¿Mostrar una sección de la portada? (Guía Viajero → Portada).
 */
function guia_viajero_show_section( $key ) {
	return '0' !== (string) guia_viajero_setting( 'home.show_' . $key, '1' );
}

/**
 * Nombre de la marca: el título del sitio, salvo que siga siendo el de instalación.
 */
function guia_viajero_brand_name() {
	$name = get_bloginfo( 'name' );
	return ( '' === trim( $name ) || in_array( $name, array( 'My Blog', 'Mi blog', 'Mi sitio' ), true ) ) ? 'Guía Viajero' : $name;
}

/**
 * Enlace para registrar establecimientos. Vacío = el botón lleva a la sección informativa de la portada.
 */
function guia_viajero_register_url() {
	$url = (string) guia_viajero_setting( 'register_url', (string) get_theme_mod( 'gv_business_url', '' ) );
	return $url ? $url : home_url( '/#negocios' );
}

function guia_viajero_directory_url( $args = array() ) {
	if ( function_exists( 'gv_directory_url' ) ) {
		return gv_directory_url( $args );
	}
	return post_type_exists( 'establecimiento' ) ? (string) get_post_type_archive_link( 'establecimiento' ) : home_url( '/' );
}

/**
 * Municipios o categorías principales con su conteo (desde la caché del plugin).
 *
 * @return array<int, array<string, mixed>>
 */
function guia_viajero_terms( $taxonomy, $top_only = false ) {
	if ( ! function_exists( 'gv_terms' ) ) {
		return array();
	}
	$terms = gv_terms( $taxonomy );
	if ( $top_only ) {
		$terms = array_values( array_filter( $terms, static fn( $t ) => 0 === (int) $t['parent'] ) );
	}
	return $terms;
}

/**
 * Icono SVG del sprite del directorio (decorativo).
 */
function guia_viajero_icon( $name ) {
	return '<svg class="gvd-i" aria-hidden="true" focusable="false"><use href="#gvd-i-' . esc_attr( $name ) . '"></use></svg>';
}

/**
 * La portada muestra tarjetas e iconos del directorio: carga sus estilos y su sprite.
 */
function guia_viajero_directory_assets_on_front( $load ) {
	return $load || is_front_page();
}
add_filter( 'gvd_load_assets', 'guia_viajero_directory_assets_on_front' );

/**
 * Enlaces de las redes de la marca configuradas en el panel.
 *
 * @return array<string, array{label:string, url:string, icon:string}>
 */
function guia_viajero_brand_networks() {
	$out   = array();
	$icons = array( 'facebook' => 'fb', 'instagram' => 'ig', 'tiktok' => 'tt', 'youtube' => 'yt', 'x' => 'x' );
	$names = array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X' );
	foreach ( $icons as $key => $icon ) {
		$url = (string) guia_viajero_setting( 'social_' . $key );
		if ( $url ) {
			$out[ $key ] = array( 'label' => $names[ $key ], 'url' => $url, 'icon' => $icon );
		}
	}
	return $out;
}

/**
 * Menú de respaldo del encabezado mientras no se asigne uno en Apariencia → Menús.
 */
function guia_viajero_fallback_nav() {
	$home   = is_front_page() ? '' : home_url( '/' );
	$in_dir = function_exists( 'gv_is_directory' ) && gv_is_directory();
	$items  = array(
		array( __( 'Directorio', 'guia-viajero' ), guia_viajero_directory_url(), $in_dir ),
		array( __( 'Categorías', 'guia-viajero' ), $home . '#categorias', false ),
		array( __( 'Municipios', 'guia-viajero' ), $home . '#municipios', false ),
		array( __( 'Cómo funciona', 'guia-viajero' ), $home . '#como-funciona', false ),
		array( __( 'La plataforma', 'guia-viajero' ), '#plataforma', false ),
	);
	echo '<ul class="gv-menu">';
	foreach ( $items as $item ) {
		printf( '<li><a href="%1$s"%2$s>%3$s</a></li>', esc_url( $item[1] ), $item[2] ? ' aria-current="page"' : '', esc_html( $item[0] ) );
	}
	echo '</ul>';
}
