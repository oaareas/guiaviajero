<?php
/**
 * Datos normalizados de un establecimiento, listos para plantillas, SEO y API.
 *
 * Solo incluye lo que tiene valor: las plantillas no deben mostrar campos vacíos.
 * El formato del arreglo es compatible con el de gvd_get() del plugin anterior.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Data;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Fields\Registry;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Establishment {

	/** @var array<int, array<string, mixed>> */
	private static array $cache = array();

	/**
	 * @param int|\WP_Post|null $post Establecimiento.
	 * @return array<string, mixed>
	 */
	public static function get( $post = null ): array {
		$post = get_post( $post );
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}
		$id = (int) $post->ID;
		if ( isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}

		$m    = static fn( string $key ) => get_post_meta( $id, Registry::meta_key( $key ), true );
		$cat  = self::main_category( $id );
		$type = self::service_type( $id );
		$mun  = self::first_term( $id, PostTypes::TOWN );

		$phones = array_values( array_filter( preg_split( '/\n/', (string) $m( 'telefonos' ) ) ?: array() ) );
		$addr   = (string) $m( 'direccion' );
		$maps   = (string) $m( 'mapa_url' );
		if ( ! $maps && ( $addr || $mun ) ) {
			$query = implode( ', ', array_filter( array( $addr, $mun ? $mun->name : '', 'Quindío, Colombia' ) ) );
			$maps  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
		}

		$networks = array();
		foreach ( Registry::networks() as $key => $network ) {
			$url = (string) $m( $key );
			if ( $url ) {
				$networks[ $key ] = $network + array( 'url' => $url, 'handle' => self::profile_label( $url, $key ) );
			}
		}
		$web = (string) $m( 'web' );
		if ( $web ) {
			// Compatibilidad: las plantillas actuales muestran el sitio web junto a las redes.
			$networks['web'] = array( 'label' => __( 'Sitio web', 'guia-viajero' ), 'icon' => 'web', 'main' => false, 'url' => $web, 'handle' => self::profile_label( $web, 'web' ) );
		}

		$payments = array();
		$options  = Registry::payment_options();
		foreach ( (array) $m( 'pagos' ) as $opt ) {
			if ( isset( $options[ $opt ] ) ) {
				$payments[] = $options[ $opt ];
			}
		}

		$services = array();
		$defs     = array(
			'menu_url'     => array( 'icon' => 'book', 'label' => __( 'Menú o carta digital', 'guia-viajero' ), 'action' => __( 'Ver carta', 'guia-viajero' ), 'tag' => __( 'Carta digital', 'guia-viajero' ) ),
			'catalogo_url' => array( 'icon' => 'bag', 'label' => __( 'Catálogo', 'guia-viajero' ), 'action' => __( 'Ver productos', 'guia-viajero' ), 'tag' => __( 'Catálogo', 'guia-viajero' ) ),
			'reservas_url' => array( 'icon' => 'cal', 'label' => __( 'Reservas', 'guia-viajero' ), 'action' => __( 'Reservar', 'guia-viajero' ), 'tag' => __( 'Reservas', 'guia-viajero' ) ),
		);
		foreach ( $defs as $key => $def ) {
			$url = (string) $m( $key );
			if ( $url ) {
				$services[ $key ] = $def + array( 'url' => $url );
			}
		}
		$extras = array_values( array_filter( array_map( 'trim', explode( ',', (string) $m( 'servicios_extra' ) ) ) ) );

		$whatsapp = (string) $m( 'whatsapp' );
		$wa_link  = $whatsapp ? self::whatsapp_link( $whatsapp ) : '';
		$hours    = Hours::rows( $id );

		$data = array(
			'id'           => $id,
			'name'         => get_the_title( $id ),
			'url'          => (string) get_permalink( $id ),
			'category'     => $cat ? $cat->name : '',
			'category_slug' => $cat ? $cat->slug : '',
			'type'         => $type ? $type->name : '',
			'type_slug'    => $type ? $type->slug : '',
			'municipio'    => $mun ? $mun->name : '',
			'municipio_slug' => $mun ? $mun->slug : '',
			'excerpt'      => has_excerpt( $id ) ? get_the_excerpt( $id ) : '',
			'has_logo'     => has_post_thumbnail( $id ),
			'initials'     => self::initials( get_the_title( $id ) ),
			'alt'          => 1 === $id % 2,
			'whatsapp'     => $whatsapp,
			'wa_link'      => $wa_link,
			'phones'       => $phones,
			'email'        => (string) $m( 'email' ),
			'web'          => $web,
			'address'      => $addr,
			'maps'         => $maps,
			'directions'   => (string) $m( 'indicaciones' ),
			'networks'     => $networks,
			'services'     => $services,
			'tags'         => array_slice( array_merge( wp_list_pluck( $services, 'tag' ), $extras ), 0, 3 ),
			'extras'       => $extras,
			'hours'        => $hours,
			'hours_spec'   => Hours::spec( $id ),
			'hours_note'   => (string) $m( 'horario_nota' ),
			'payments'     => $payments,
			'recommend'    => (string) $m( 'recomendaciones' ),
			'other'        => (string) $m( 'otros_datos' ),
			'share_image'  => (string) $m( 'imagen_compartir' ),
			'featured'     => (bool) $m( 'destacado' ),
		);
		$data['primary'] = self::primary_action( $data );

		/**
		 * Permite ampliar los datos de una ficha.
		 *
		 * @param array $data Datos normalizados.
		 * @param int   $id   ID del establecimiento.
		 */
		self::$cache[ $id ] = (array) apply_filters( 'gv_establishment_data', $data, $id );
		return self::$cache[ $id ];
	}

	public static function forget( int $id ): void {
		unset( self::$cache[ $id ] );
	}

	/**
	 * Botón principal según el dato disponible: WhatsApp → Llamar → Sitio web → Cómo llegar.
	 *
	 * @param array<string, mixed> $e Datos.
	 * @return array{kind:string, label:string, url:string}
	 */
	public static function primary_action( array $e ): array {
		if ( $e['wa_link'] ) {
			return array( 'kind' => 'whatsapp', 'label' => 'WhatsApp', 'url' => $e['wa_link'] );
		}
		if ( $e['phones'] ) {
			return array( 'kind' => 'llamar', 'label' => __( 'Llamar', 'guia-viajero' ), 'url' => self::tel_link( $e['phones'][0] ) );
		}
		if ( $e['web'] ) {
			return array( 'kind' => 'web', 'label' => __( 'Sitio web', 'guia-viajero' ), 'url' => $e['web'] );
		}
		return array( 'kind' => 'como-llegar', 'label' => __( 'Cómo llegar', 'guia-viajero' ), 'url' => (string) $e['maps'] );
	}

	/**
	 * Porcentaje de ficha completa y lo que falta.
	 *
	 * @return array{score:int, missing:array<int, string>}
	 */
	public static function completeness( int $id ): array {
		$checks = array(
			__( 'teléfono o WhatsApp', 'guia-viajero' ) => array( 20, (bool) ( get_post_meta( $id, '_gvd_telefonos', true ) || get_post_meta( $id, '_gvd_whatsapp', true ) ) ),
			__( 'dirección', 'guia-viajero' )           => array( 15, (bool) get_post_meta( $id, '_gvd_direccion', true ) ),
			__( 'municipio', 'guia-viajero' )           => array( 10, (bool) self::first_term( $id, PostTypes::TOWN ) ),
			__( 'categoría', 'guia-viajero' )           => array( 10, (bool) self::main_category( $id ) ),
			__( 'descripción breve', 'guia-viajero' )   => array( 10, has_excerpt( $id ) ),
			__( 'logo', 'guia-viajero' )                => array( 10, has_post_thumbnail( $id ) ),
			__( 'horarios', 'guia-viajero' )            => array( 10, (bool) Hours::rows( $id ) ),
			'WhatsApp'                                  => array( 5, (bool) get_post_meta( $id, '_gvd_whatsapp', true ) ),
			__( 'sitio web', 'guia-viajero' )           => array( 5, (bool) get_post_meta( $id, '_gvd_web', true ) ),
			__( 'redes', 'guia-viajero' )               => array( 5, (bool) array_filter( array_map( static fn( $k ) => get_post_meta( $id, '_gvd_' . $k, true ), array_keys( Registry::networks() ) ) ) ),
		);
		$score   = 0;
		$missing = array();
		foreach ( $checks as $label => [ $weight, $ok ] ) {
			if ( $ok ) {
				$score += $weight;
			} else {
				$missing[] = $label;
			}
		}
		return array( 'score' => $score, 'missing' => $missing );
	}

	public static function first_term( int $id, string $taxonomy ): ?\WP_Term {
		$terms = get_the_terms( $id, $taxonomy );
		return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
	}

	/**
	 * Categoría de primer nivel (si la ficha solo tiene una subcategoría, su padre).
	 */
	public static function main_category( int $id ): ?\WP_Term {
		$terms = get_the_terms( $id, PostTypes::CATEGORY );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		foreach ( $terms as $t ) {
			if ( 0 === (int) $t->parent ) {
				return $t;
			}
		}
		$parent = get_term( (int) $terms[0]->parent, PostTypes::CATEGORY );
		return $parent instanceof \WP_Term ? $parent : $terms[0];
	}

	/**
	 * Tipo de servicio: la subcategoría asignada, si hay.
	 */
	public static function service_type( int $id ): ?\WP_Term {
		$terms = get_the_terms( $id, PostTypes::CATEGORY );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		foreach ( $terms as $t ) {
			if ( 0 !== (int) $t->parent ) {
				return $t;
			}
		}
		return null;
	}

	public static function digits( string $value ): string {
		return (string) preg_replace( '/\D+/', '', $value );
	}

	/**
	 * Enlace de WhatsApp; los números colombianos de 10 dígitos reciben el indicativo 57.
	 */
	public static function whatsapp_link( string $number, string $text = '' ): string {
		$digits = self::digits( $number );
		if ( 10 === strlen( $digits ) && '3' === $digits[0] ) {
			$digits = '57' . $digits;
		}
		$url = 'https://wa.me/' . $digits;
		return $text ? $url . '?text=' . rawurlencode( $text ) : $url;
	}

	public static function tel_link( string $number ): string {
		$clean = (string) preg_replace( '/[^\d+]/', '', $number );
		return 'tel:' . $clean;
	}

	public static function profile_label( string $url, string $key ): string {
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( 'web' === $key || '' === $path ) {
			return (string) preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
		}
		$first = explode( '/', $path )[0];
		return str_starts_with( $first, '@' ) ? $first : '@' . $first;
	}

	public static function initials( string $name ): string {
		$stop  = array( 'de', 'del', 'la', 'las', 'el', 'los', 'y', 'e' );
		$words = array_filter( preg_split( '/\s+/u', trim( wp_strip_all_tags( $name ) ) ) ?: array(), static fn( $w ) => ! in_array( mb_strtolower( $w ), $stop, true ) );
		$out   = '';
		foreach ( array_slice( array_values( $words ), 0, 2 ) as $w ) {
			$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
		}
		return $out ?: 'GV';
	}

	/**
	 * Imagen para compartir: la propia, la de Configuración o el logotipo.
	 *
	 * @param array<string, mixed> $e Datos.
	 * @return array{url:string,width:int,height:int}|null
	 */
	public static function share_image( array $e ): ?array {
		if ( $e['share_image'] ) {
			return array( 'url' => $e['share_image'], 'width' => 0, 'height' => 0 );
		}
		$default = (string) Options::get( Options::SETTINGS, 'share_image' );
		if ( $default ) {
			return array( 'url' => $default, 'width' => 0, 'height' => 0 );
		}
		if ( $e['has_logo'] ) {
			$img = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $e['id'] ), 'full' );
			if ( $img ) {
				return array( 'url' => $img[0], 'width' => (int) $img[1], 'height' => (int) $img[2] );
			}
		}
		return null;
	}

	/**
	 * Descripción para buscadores y redes.
	 *
	 * @param array<string, mixed> $e Datos.
	 */
	public static function share_description( array $e ): string {
		if ( $e['excerpt'] ) {
			return wp_strip_all_tags( $e['excerpt'] );
		}
		$where = $e['municipio'] ? $e['municipio'] . ', Quindío' : 'Quindío';
		/* translators: 1: establecimiento, 2: municipio. */
		return sprintf( __( 'Contacto, ubicación, horarios y servicios de %1$s en %2$s.', 'guia-viajero' ), $e['name'], $where );
	}
}
