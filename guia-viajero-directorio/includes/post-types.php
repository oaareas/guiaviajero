<?php
/**
 * Tipo de contenido «establecimiento» y sus taxonomías.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gvd_register_content() {
	register_post_type(
		'establecimiento',
		array(
			'labels'        => array(
				'name'                  => __( 'Establecimientos', 'guia-viajero-directorio' ),
				'singular_name'         => __( 'Establecimiento', 'guia-viajero-directorio' ),
				'menu_name'             => __( 'Directorio', 'guia-viajero-directorio' ),
				'name_admin_bar'        => __( 'Establecimiento', 'guia-viajero-directorio' ),
				'add_new'               => __( 'Añadir establecimiento', 'guia-viajero-directorio' ),
				'add_new_item'          => __( 'Añadir nuevo establecimiento', 'guia-viajero-directorio' ),
				'edit_item'             => __( 'Editar establecimiento', 'guia-viajero-directorio' ),
				'new_item'              => __( 'Nuevo establecimiento', 'guia-viajero-directorio' ),
				'view_item'             => __( 'Ver ficha', 'guia-viajero-directorio' ),
				'view_items'            => __( 'Ver directorio', 'guia-viajero-directorio' ),
				'search_items'          => __( 'Buscar establecimientos', 'guia-viajero-directorio' ),
				'not_found'             => __( 'No hay establecimientos todavía.', 'guia-viajero-directorio' ),
				'not_found_in_trash'    => __( 'No hay establecimientos en la papelera.', 'guia-viajero-directorio' ),
				'all_items'             => __( 'Todos los establecimientos', 'guia-viajero-directorio' ),
				'featured_image'        => __( 'Logotipo', 'guia-viajero-directorio' ),
				'set_featured_image'    => __( 'Elegir logotipo', 'guia-viajero-directorio' ),
				'remove_featured_image' => __( 'Quitar logotipo', 'guia-viajero-directorio' ),
				'use_featured_image'    => __( 'Usar como logotipo', 'guia-viajero-directorio' ),
				'item_published'        => __( 'Establecimiento publicado.', 'guia-viajero-directorio' ),
				'item_updated'          => __( 'Establecimiento actualizado.', 'guia-viajero-directorio' ),
			),
			'description'   => __( 'Tarjetas de presentación digitales de comercios, alojamientos, restaurantes y servicios.', 'guia-viajero-directorio' ),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'directorio',
			'rewrite'       => array( 'slug' => 'directorio', 'with_front' => false ),
			'menu_position' => 26,
			'menu_icon'     => 'dashicons-store',
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
		)
	);

	register_taxonomy(
		'categoria_establecimiento',
		'establecimiento',
		array(
			'labels'            => array(
				'name'          => __( 'Categorías', 'guia-viajero-directorio' ),
				'singular_name' => __( 'Categoría', 'guia-viajero-directorio' ),
				'search_items'  => __( 'Buscar categorías', 'guia-viajero-directorio' ),
				'all_items'     => __( 'Todas las categorías', 'guia-viajero-directorio' ),
				'edit_item'     => __( 'Editar categoría', 'guia-viajero-directorio' ),
				'add_new_item'  => __( 'Añadir categoría', 'guia-viajero-directorio' ),
				'menu_name'     => __( 'Categorías', 'guia-viajero-directorio' ),
			),
			'public'            => true,
			'show_in_rest'      => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'directorio/categoria', 'with_front' => false ),
		)
	);

	// La taxonomía «municipio» la comparte el plugin de destinos. Si no está activo, se registra aquí con el mismo nombre.
	if ( taxonomy_exists( 'municipio' ) ) {
		register_taxonomy_for_object_type( 'municipio', 'establecimiento' );
	} else {
		register_taxonomy(
			'municipio',
			array( 'establecimiento' ),
			array(
				'labels'            => array(
					'name'          => __( 'Municipios', 'guia-viajero-directorio' ),
					'singular_name' => __( 'Municipio', 'guia-viajero-directorio' ),
					'all_items'     => __( 'Todos los municipios', 'guia-viajero-directorio' ),
					'add_new_item'  => __( 'Añadir municipio', 'guia-viajero-directorio' ),
				),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'municipio' ),
			)
		);
	}
}
// Prioridad 20: después de que el plugin de destinos registre «municipio».
add_action( 'init', 'gvd_register_content', 20 );

function gvd_municipalities() {
	return array( 'Armenia', 'Buenavista', 'Calarcá', 'Circasia', 'Córdoba', 'Filandia', 'Génova', 'La Tebaida', 'Montenegro', 'Pijao', 'Quimbaya', 'Salento' );
}

function gvd_seed_terms() {
	foreach ( gvd_municipalities() as $name ) {
		if ( ! term_exists( $name, 'municipio' ) ) {
			wp_insert_term( $name, 'municipio', array( 'slug' => sanitize_title( $name ) ) );
		}
	}

	$categories = array( 'Café', 'Gastronomía', 'Alojamiento', 'Experiencias y tours', 'Artesanías y tiendas', 'Transporte', 'Servicios' );
	foreach ( $categories as $name ) {
		if ( ! term_exists( $name, 'categoria_establecimiento' ) ) {
			wp_insert_term( $name, 'categoria_establecimiento', array( 'slug' => sanitize_title( $name ) ) );
		}
	}
}
