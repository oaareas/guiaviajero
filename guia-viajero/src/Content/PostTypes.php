<?php
/**
 * Tipo de contenido «establecimiento» y sus taxonomías.
 *
 * Nombres internos, slugs y URL se conservan del plugin anterior para no migrar datos:
 * establecimiento (/directorio/), categoria_establecimiento (/directorio/categoria/), municipio (/municipio/).
 * Las subcategorías de «categoria_establecimiento» son el «tipo de servicio».
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Content;

defined( 'ABSPATH' ) || exit;

final class PostTypes {

	public const POST_TYPE = 'establecimiento';
	public const CATEGORY  = 'categoria_establecimiento';
	public const TOWN      = 'municipio';

	/** Municipios del Quindío. */
	public const TOWNS = array( 'Armenia', 'Buenavista', 'Calarcá', 'Circasia', 'Córdoba', 'Filandia', 'Génova', 'La Tebaida', 'Montenegro', 'Pijao', 'Quimbaya', 'Salento' );

	/** Categorías iniciales. */
	public const CATEGORIES = array( 'Alojamiento', 'Artesanías y tiendas', 'Café', 'Experiencias y tours', 'Gastronomía', 'Servicios', 'Transporte' );

	public function register(): void {
		// Prioridad 20: después de que el plugin de destinos (si sigue activo) registre «municipio».
		add_action( 'init', array( $this, 'register_content' ), 20 );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'classic_editor' ), 10, 2 );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Capacidades propias, para que el rol «Gestor del directorio» no necesite permisos sobre entradas o páginas.
	 *
	 * @return array<string, string>
	 */
	public static function capabilities(): array {
		return array(
			'edit_post'              => 'edit_establecimiento',
			'read_post'              => 'read_establecimiento',
			'delete_post'            => 'delete_establecimiento',
			'edit_posts'             => 'edit_establecimientos',
			'edit_others_posts'      => 'edit_others_establecimientos',
			'publish_posts'          => 'publish_establecimientos',
			'read_private_posts'     => 'read_private_establecimientos',
			'delete_posts'           => 'delete_establecimientos',
			'delete_private_posts'   => 'delete_private_establecimientos',
			'delete_published_posts' => 'delete_published_establecimientos',
			'delete_others_posts'    => 'delete_others_establecimientos',
			'edit_private_posts'     => 'edit_private_establecimientos',
			'edit_published_posts'   => 'edit_published_establecimientos',
			'create_posts'           => 'edit_establecimientos',
		);
	}

	/** @return array<string, string> */
	public static function term_capabilities(): array {
		return array(
			'manage_terms' => 'manage_gv_terms',
			'edit_terms'   => 'manage_gv_terms',
			'delete_terms' => 'manage_gv_terms',
			'assign_terms' => 'edit_establecimientos',
		);
	}

	public function register_content(): void {
		// Taxonomías antes que el tipo de contenido: sus reglas de URL (/directorio/categoria/x/) deben
		// evaluarse antes que las de las fichas (/directorio/x/), o WordPress las confunde con adjuntos.
		$this->register_taxonomies();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'                  => __( 'Establecimientos', 'guia-viajero' ),
					'singular_name'         => __( 'Establecimiento', 'guia-viajero' ),
					'menu_name'             => __( 'Establecimientos', 'guia-viajero' ),
					'name_admin_bar'        => __( 'Establecimiento', 'guia-viajero' ),
					'add_new'               => __( 'Añadir establecimiento', 'guia-viajero' ),
					'add_new_item'          => __( 'Añadir nuevo establecimiento', 'guia-viajero' ),
					'edit_item'             => __( 'Editar establecimiento', 'guia-viajero' ),
					'new_item'              => __( 'Nuevo establecimiento', 'guia-viajero' ),
					'view_item'             => __( 'Ver ficha', 'guia-viajero' ),
					'view_items'            => __( 'Ver directorio', 'guia-viajero' ),
					'search_items'          => __( 'Buscar establecimientos', 'guia-viajero' ),
					'not_found'             => __( 'No hay establecimientos con esos criterios.', 'guia-viajero' ),
					'not_found_in_trash'    => __( 'No hay establecimientos en la papelera.', 'guia-viajero' ),
					'all_items'             => __( 'Establecimientos', 'guia-viajero' ),
					'featured_image'        => __( 'Logotipo', 'guia-viajero' ),
					'set_featured_image'    => __( 'Elegir logotipo', 'guia-viajero' ),
					'remove_featured_image' => __( 'Quitar logotipo', 'guia-viajero' ),
					'use_featured_image'    => __( 'Usar como logotipo', 'guia-viajero' ),
					'item_published'        => __( 'Establecimiento publicado.', 'guia-viajero' ),
					'item_updated'          => __( 'Establecimiento actualizado.', 'guia-viajero' ),
					'item_reverted_to_draft' => __( 'Establecimiento pasado a borrador.', 'guia-viajero' ),
				),
				'description'     => __( 'Tarjetas de presentación digitales de comercios, alojamientos, restaurantes, experiencias y servicios.', 'guia-viajero' ),
				'public'          => true,
				'show_in_rest'    => true,
				'show_in_menu'    => 'guia-viajero',
				'has_archive'     => 'directorio',
				'rewrite'         => array( 'slug' => 'directorio', 'with_front' => false ),
				'menu_icon'       => 'dashicons-store',
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
				'capability_type' => array( 'establecimiento', 'establecimientos' ),
				'capabilities'    => self::capabilities(),
				'map_meta_cap'    => true,
			)
		);
	}

	private function register_taxonomies(): void {
		register_taxonomy(
			self::CATEGORY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'              => __( 'Categorías', 'guia-viajero' ),
					'singular_name'     => __( 'Categoría', 'guia-viajero' ),
					'search_items'      => __( 'Buscar categorías', 'guia-viajero' ),
					'all_items'         => __( 'Todas las categorías', 'guia-viajero' ),
					'parent_item'       => __( 'Categoría principal', 'guia-viajero' ),
					'parent_item_colon' => __( 'Categoría principal:', 'guia-viajero' ),
					'edit_item'         => __( 'Editar categoría', 'guia-viajero' ),
					'add_new_item'      => __( 'Añadir categoría o tipo de servicio', 'guia-viajero' ),
					'menu_name'         => __( 'Categorías', 'guia-viajero' ),
				),
				'description'       => __( 'Las categorías de primer nivel (Alojamiento, Café…) agrupan; sus subcategorías (Hotel, Hostal…) son el tipo de servicio.', 'guia-viajero' ),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_menu'      => false,
				'capabilities'      => self::term_capabilities(),
				'rewrite'           => array( 'slug' => 'directorio/categoria', 'with_front' => false, 'hierarchical' => false ),
			)
		);

		if ( taxonomy_exists( self::TOWN ) ) {
			// Registrada por el plugin de destinos mientras siga activo: se asocia y se le dan los mismos
			// permisos del directorio, para que el rol «Gestor del directorio» pueda administrarla y asignarla.
			register_taxonomy_for_object_type( self::TOWN, self::POST_TYPE );
			$tax = get_taxonomy( self::TOWN );
			if ( $tax ) {
				foreach ( self::term_capabilities() as $key => $cap ) {
					$tax->cap->$key = $cap;
				}
			}
			return;
		}

		register_taxonomy(
			self::TOWN,
			array( self::POST_TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Municipios', 'guia-viajero' ),
					'singular_name' => __( 'Municipio', 'guia-viajero' ),
					'search_items'  => __( 'Buscar municipios', 'guia-viajero' ),
					'all_items'     => __( 'Todos los municipios', 'guia-viajero' ),
					'edit_item'     => __( 'Editar municipio', 'guia-viajero' ),
					'add_new_item'  => __( 'Añadir municipio', 'guia-viajero' ),
					'menu_name'     => __( 'Municipios', 'guia-viajero' ),
				),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_menu'      => false,
				'capabilities'      => self::term_capabilities(),
				'rewrite'           => array( 'slug' => 'municipio' ),
			)
		);
	}

	/**
	 * Formulario clásico con pestañas: más simple para quien no es técnico y garantiza fichas uniformes.
	 */
	public function classic_editor( bool $use, string $post_type ): bool {
		return self::POST_TYPE === $post_type ? false : $use;
	}

	public function title_placeholder( string $text, \WP_Post $post ): string {
		return self::POST_TYPE === $post->post_type ? __( 'Nombre comercial del establecimiento', 'guia-viajero' ) : $text;
	}

	/**
	 * Crea municipios y categorías que falten (activación).
	 */
	public static function seed_terms(): void {
		foreach ( self::TOWNS as $name ) {
			if ( ! term_exists( $name, self::TOWN ) ) {
				wp_insert_term( $name, self::TOWN, array( 'slug' => sanitize_title( $name ) ) );
			}
		}
		foreach ( self::CATEGORIES as $name ) {
			if ( ! term_exists( $name, self::CATEGORY ) ) {
				wp_insert_term( $name, self::CATEGORY, array( 'slug' => sanitize_title( $name ) ) );
			}
		}
	}
}
