<?php
/**
 * Theme setup and assets.
 *
 * @package GuiaViajero
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function guia_viajero_setup() {
	load_theme_textdomain( 'guia-viajero', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'gv-destination-card', 900, 680, true );

	register_nav_menus(
		array(
			'primary' => __( 'Menú principal', 'guia-viajero' ),
			'footer'  => __( 'Menú del pie', 'guia-viajero' ),
		)
	);
}
add_action( 'after_setup_theme', 'guia_viajero_setup' );

function guia_viajero_repair_missing_front_page() {
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		return;
	}

	$front_page_id = absint( get_option( 'page_on_front' ) );
	$front_page    = $front_page_id ? get_post( $front_page_id ) : null;

	if ( $front_page && 'page' === $front_page->post_type && 'publish' === $front_page->post_status ) {
		return;
	}

	update_option( 'show_on_front', 'posts' );
	update_option( 'page_on_front', 0 );
}
add_action( 'after_switch_theme', 'guia_viajero_repair_missing_front_page' );

function guia_viajero_enqueue_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'guia-viajero-style', get_stylesheet_uri(), array(), $theme_version );
	wp_enqueue_style( 'guia-viajero-fonts', get_template_directory_uri() . '/assets/css/fonts.css', array(), $theme_version );
	wp_enqueue_style( 'guia-viajero-site', get_template_directory_uri() . '/assets/css/site.css', array( 'guia-viajero-style', 'guia-viajero-fonts' ), $theme_version );
	wp_enqueue_script( 'guia-viajero-site', get_template_directory_uri() . '/assets/js/site.js', array(), $theme_version, true );
}
add_action( 'wp_enqueue_scripts', 'guia_viajero_enqueue_assets' );

function guia_viajero_place_terms( $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * URL de un recurso del tema.
 */
function guia_viajero_asset( $path ) {
	return get_template_directory_uri() . '/assets/' . ltrim( $path, '/' );
}

/**
 * Precarga la fuente de titulares y, si no hay icono del sitio, usa el símbolo de la brújula como favicon.
 */
function guia_viajero_head_assets() {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( guia_viajero_asset( 'fonts/baloo2-latin.woff2' ) ) );
	echo '<meta name="theme-color" content="#234d9c">' . "\n";
	if ( ! has_site_icon() ) {
		printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( guia_viajero_asset( 'img/favicon-32.png' ) ) );
		printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( guia_viajero_asset( 'img/favicon-192.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( guia_viajero_asset( 'img/apple-touch-icon.png' ) ) );
	}
}
add_action( 'wp_head', 'guia_viajero_head_assets', 2 );

/**
 * Nombre de la marca: el título del sitio, salvo que siga siendo el de instalación.
 */
function guia_viajero_brand_name() {
	$name = get_bloginfo( 'name' );
	return ( '' === trim( $name ) || in_array( $name, array( 'My Blog', 'Mi blog', 'Mi sitio' ), true ) ) ? 'Guía Viajero' : $name;
}

/**
 * Enlace del botón «Registrar mi negocio» (Apariencia → Personalizar → Guía Viajero).
 */
function guia_viajero_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'guia_viajero', array( 'title' => __( 'Guía Viajero', 'guia-viajero' ), 'priority' => 30 ) );
	$wp_customize->add_setting( 'gv_business_url', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control(
		'gv_business_url',
		array(
			'label'       => __( 'Enlace para registrar negocios', 'guia-viajero' ),
			'description' => __( 'Formulario, página de contacto o enlace de WhatsApp (https://wa.me/…). Si está vacío, el botón no se muestra.', 'guia-viajero' ),
			'section'     => 'guia_viajero',
			'type'        => 'url',
		)
	);
}
add_action( 'customize_register', 'guia_viajero_customize_register' );

function guia_viajero_business_url() {
	return (string) get_theme_mod( 'gv_business_url', '' );
}

/**
 * URL del directorio de establecimientos.
 */
function guia_viajero_directory_url() {
	return post_type_exists( 'establecimiento' ) ? get_post_type_archive_link( 'establecimiento' ) : home_url( '/' );
}

/**
 * La portada muestra tarjetas reales del directorio: carga sus estilos e iconos.
 */
function guia_viajero_directory_assets_on_front( $load ) {
	return $load || is_front_page();
}
add_filter( 'gvd_load_assets', 'guia_viajero_directory_assets_on_front' );
require_once get_template_directory() . '/inc/front.php';
