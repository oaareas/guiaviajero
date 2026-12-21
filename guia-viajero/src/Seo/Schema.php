<?php
/**
 * Datos estructurados (JSON-LD): LocalBusiness y subtipos en la ficha, BreadcrumbList,
 * ItemList en listados y WebSite con SearchAction en la portada.
 *
 * Solo se publica lo que la ficha tiene: nada inventado (sin valoraciones ni precios).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Seo;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Search\Query;

defined( 'ABSPATH' ) || exit;

final class Schema {

	public function register(): void {
		add_action( 'wp_head', array( $this, 'output' ), 6 );
	}

	/**
	 * Tipo de schema.org según el tipo de servicio o la categoría.
	 *
	 * @param array<string, mixed> $e Datos del establecimiento.
	 */
	public static function type_for( array $e ): string {
		$by_type = array(
			'hotel'          => 'Hotel',
			'hostal'         => 'Hostel',
			'hostel'         => 'Hostel',
			'finca'          => 'LodgingBusiness',
			'glamping'       => 'Campground',
			'camping'        => 'Campground',
			'apartamento'    => 'LodgingBusiness',
			'restaurante'    => 'Restaurant',
			'bar'            => 'BarOrPub',
			'panaderia'      => 'Bakery',
			'heladeria'      => 'IceCreamShop',
			'comidas-rapidas' => 'FastFoodRestaurant',
			'cafeteria'      => 'CafeOrCoffeeShop',
			'museo'          => 'Museum',
			'agencia-de-viajes' => 'TravelAgency',
			'parque'         => 'AmusementPark',
		);
		$by_cat  = array(
			'alojamiento'          => 'LodgingBusiness',
			'gastronomia'          => 'FoodEstablishment',
			'cafe'                 => 'CafeOrCoffeeShop',
			'artesanias-y-tiendas' => 'Store',
			'experiencias-y-tours' => 'TouristInformationCenter',
		);
		$type = $by_type[ (string) $e['type_slug'] ] ?? $by_cat[ (string) $e['category_slug'] ] ?? 'LocalBusiness';
		if ( 'TouristInformationCenter' === $type ) {
			$type = 'LocalBusiness';
		}
		return (string) apply_filters( 'gv_schema_type', $type, $e );
	}

	public function output(): void {
		$graph = array();
		if ( is_singular( PostTypes::POST_TYPE ) ) {
			$e       = Establishment::get( get_queried_object_id() );
			$graph[] = self::business( $e );
			$graph[] = self::breadcrumbs( $e );
		} elseif ( is_post_type_archive( PostTypes::POST_TYPE ) || is_tax( array( PostTypes::CATEGORY, PostTypes::TOWN ) ) ) {
			$graph[] = self::item_list();
		} elseif ( is_front_page() ) {
			$graph[] = array(
				'@type'           => 'WebSite',
				'name'            => Head::site_name(),
				'url'             => home_url( '/' ),
				'inLanguage'      => 'es-CO',
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => Query::url() . '?buscar={search_term_string}' ),
					'query-input' => 'required name=search_term_string',
				),
			);
		}
		$graph = array_values( array_filter( $graph ) );
		if ( ! $graph || ( Head::seo_plugin_active() && ! is_singular( PostTypes::POST_TYPE ) ) ) {
			return;
		}
		$data = array( '@context' => 'https://schema.org', '@graph' => $graph );
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	}

	/**
	 * @param array<string, mixed> $e Datos del establecimiento.
	 * @return array<string, mixed>
	 */
	public static function business( array $e ): array {
		$data = array(
			'@type'       => self::type_for( $e ),
			'@id'         => $e['url'] . '#negocio',
			'name'        => $e['name'],
			'url'         => $e['url'],
			'description' => Establishment::share_description( $e ),
		);
		if ( $e['address'] || $e['municipio'] ) {
			$data['address'] = array_filter(
				array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $e['address'],
					'addressLocality' => $e['municipio'],
					'addressRegion'   => 'Quindío',
					'addressCountry'  => 'CO',
				)
			);
		}
		if ( $e['phones'] || $e['whatsapp'] ) {
			$data['telephone'] = $e['phones'] ? $e['phones'][0] : $e['whatsapp'];
		}
		if ( $e['email'] ) {
			$data['email'] = $e['email'];
		}
		$image = Establishment::share_image( $e );
		if ( $image ) {
			$data['image'] = $image['url'];
		}
		if ( $e['has_logo'] ) {
			$logo = wp_get_attachment_image_url( (int) get_post_thumbnail_id( (int) $e['id'] ), 'full' );
			if ( $logo ) {
				$data['logo'] = $logo;
			}
		}
		$same = $e['web'] ? array( $e['web'] ) : array();
		foreach ( $e['networks'] as $key => $n ) {
			if ( 'web' !== $key ) {
				$same[] = $n['url'];
			}
		}
		if ( $same ) {
			$data['sameAs'] = $same;
		}
		if ( $e['hours_spec'] ) {
			$data['openingHoursSpecification'] = $e['hours_spec'];
		}
		if ( $e['payments'] ) {
			$data['paymentAccepted'] = implode( ', ', $e['payments'] );
		}
		if ( ! empty( $e['services']['menu_url'] ) && in_array( $data['@type'], array( 'Restaurant', 'FoodEstablishment', 'CafeOrCoffeeShop', 'BarOrPub', 'Bakery', 'FastFoodRestaurant', 'IceCreamShop' ), true ) ) {
			$data['hasMenu'] = $e['services']['menu_url']['url'];
		}
		if ( ! empty( $e['services']['reservas_url'] ) ) {
			$data['potentialAction'] = array(
				'@type'  => 'ReserveAction',
				'target' => $e['services']['reservas_url']['url'],
			);
		}
		return $data;
	}

	/**
	 * @param array<string, mixed> $e Datos del establecimiento.
	 * @return array<string, mixed>
	 */
	public static function breadcrumbs( array $e ): array {
		$items = array(
			array( 'name' => __( 'Inicio', 'guia-viajero' ), 'item' => home_url( '/' ) ),
			array( 'name' => __( 'Directorio', 'guia-viajero' ), 'item' => Query::url() ),
		);
		if ( $e['municipio_slug'] ) {
			$link = get_term_link( $e['municipio_slug'], PostTypes::TOWN );
			if ( ! is_wp_error( $link ) ) {
				$items[] = array( 'name' => $e['municipio'], 'item' => $link );
			}
		}
		$items[] = array( 'name' => $e['name'], 'item' => $e['url'] );

		$list = array();
		foreach ( $items as $i => $item ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1 ) + $item;
		}
		return array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
	}

	/**
	 * Fichas de la página actual del listado (ya consultadas: no hay consulta extra).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function item_list(): ?array {
		global $wp_query;
		if ( empty( $wp_query->posts ) ) {
			return null;
		}
		$list   = array();
		$offset = ( max( 1, (int) get_query_var( 'paged' ) ) - 1 ) * (int) $wp_query->get( 'posts_per_page' );
		foreach ( $wp_query->posts as $i => $post ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $offset + $i + 1, 'url' => get_permalink( $post ), 'name' => get_the_title( $post ) );
		}
		return array( '@type' => 'ItemList', 'numberOfItems' => (int) $wp_query->found_posts, 'itemListElement' => $list );
	}
}
