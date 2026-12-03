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
	wp_enqueue_style( 'guia-viajero-site', get_template_directory_uri() . '/assets/css/site.css', array( 'guia-viajero-style' ), $theme_version );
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
