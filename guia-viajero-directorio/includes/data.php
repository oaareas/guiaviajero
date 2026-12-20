<?php
/**
 * Lectura normalizada de un establecimiento y utilidades de enlaces e iconos.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gvd_meta( $post_id, $key ) {
	return get_post_meta( $post_id, gvd_meta_key( $key ), true );
}

function gvd_first_term( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return is_array( $terms ) && ! empty( $terms ) ? $terms[0] : null;
}

function gvd_digits( $value ) {
	return preg_replace( '/\D+/', '', (string) $value );
}

/**
 * Enlace de WhatsApp. Un celular colombiano de 10 dígitos sin indicativo recibe el 57.
 */
function gvd_whatsapp_link( $number, $text = '' ) {
	$digits = gvd_digits( $number );
	if ( 10 === strlen( $digits ) && '3' === $digits[0] ) {
		$digits = '57' . $digits;
	}
	if ( '' === $digits ) {
		return '';
	}
	$url = 'https://wa.me/' . $digits;
	return $text ? add_query_arg( 'text', rawurlencode( $text ), $url ) : $url;
}

function gvd_tel_link( $number ) {
	$number = trim( (string) $number );
	$digits = gvd_digits( $number );
	return '' === $digits ? '' : 'tel:' . ( str_starts_with( $number, '+' ) ? '+' : '' ) . $digits;
}

/**
 * Texto corto para mostrar un perfil: @usuario para redes, dominio para el sitio web.
 */
function gvd_profile_label( $url, $key ) {
	$parts = wp_parse_url( $url );
	if ( 'web' === $key ) {
		return isset( $parts['host'] ) ? preg_replace( '/^www\./', '', $parts['host'] ) : $url;
	}
	$path = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$path = preg_replace( '#^(company|in|channel|c)/#', '', $path );
	$path = ltrim( strtok( $path, '/' ) ?: '', '@' );
	return '' === $path ? $url : '@' . $path;
}

function gvd_initials( $name ) {
	$name  = preg_replace( '/\b(de|del|la|el|las|los|y)\b/iu', ' ', $name );
	$words = preg_split( '/\s+/u', trim( $name ) );
	$out   = '';
	foreach ( array_slice( array_filter( $words ), 0, 2 ) as $word ) {
		$out .= mb_substr( $word, 0, 1 );
	}
	return mb_strtoupper( $out );
}

/**
 * Datos de un establecimiento listos para las plantillas. Solo incluye lo que tiene valor.
 *
 * @param int|WP_Post|null $post Establecimiento.
 * @return array
 */
function gvd_get( $post = null ) {
	$post = get_post( $post );
	$id   = $post->ID;
	$cat  = gvd_first_term( $id, 'categoria_establecimiento' );
	$mun  = gvd_first_term( $id, 'municipio' );

	$phones = array_values( array_filter( preg_split( '/\n/', (string) gvd_meta( $id, 'telefonos' ) ) ) );
	$addr   = (string) gvd_meta( $id, 'direccion' );
	$maps   = (string) gvd_meta( $id, 'mapa_url' );
	if ( ! $maps && ( $addr || $mun ) ) {
		$query = implode( ', ', array_filter( array( $addr, $mun ? $mun->name : '', 'Quindío, Colombia' ) ) );
		$maps  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
	}

	$networks = array();
	foreach ( gvd_networks() as $key => $network ) {
		$url = (string) gvd_meta( $id, $key );
		if ( $url ) {
			$networks[ $key ] = $network + array(
				'url'    => $url,
				'handle' => gvd_profile_label( $url, $key ),
			);
		}
	}

	$hours = array();
	foreach ( gvd_days() as $key => $label ) {
		$value = (string) gvd_meta( $id, 'horario_' . $key );
		if ( '' !== $value ) {
			$hours[ $key ] = array( 'label' => $label, 'value' => $value );
		}
	}

	$payments = array();
	$options  = gvd_payment_options();
	foreach ( (array) gvd_meta( $id, 'pagos' ) as $opt ) {
		if ( isset( $options[ $opt ] ) ) {
			$payments[] = $options[ $opt ];
		}
	}

	$services = array();
	$svc_defs = array(
		'menu_url'     => array( 'icon' => 'book', 'label' => __( 'Menú o carta digital', 'guia-viajero-directorio' ), 'action' => __( 'Ver carta', 'guia-viajero-directorio' ), 'tag' => __( 'Carta digital', 'guia-viajero-directorio' ) ),
		'catalogo_url' => array( 'icon' => 'bag', 'label' => __( 'Catálogo', 'guia-viajero-directorio' ), 'action' => __( 'Ver productos', 'guia-viajero-directorio' ), 'tag' => __( 'Catálogo', 'guia-viajero-directorio' ) ),
		'reservas_url' => array( 'icon' => 'cal', 'label' => __( 'Reservas', 'guia-viajero-directorio' ), 'action' => __( 'Reservar', 'guia-viajero-directorio' ), 'tag' => __( 'Reservas', 'guia-viajero-directorio' ) ),
	);
	foreach ( $svc_defs as $key => $def ) {
		$url = (string) gvd_meta( $id, $key );
		if ( $url ) {
			$services[ $key ] = $def + array( 'url' => $url );
		}
	}
	$extras = array_values( array_filter( array_map( 'trim', explode( ',', (string) gvd_meta( $id, 'servicios_extra' ) ) ) ) );

	$whatsapp = (string) gvd_meta( $id, 'whatsapp' );

	return array(
		'id'          => $id,
		'name'        => get_the_title( $id ),
		'url'         => get_permalink( $id ),
		'category'    => $cat ? $cat->name : '',
		'municipio'   => $mun ? $mun->name : '',
		'excerpt'     => has_excerpt( $id ) ? get_the_excerpt( $id ) : '',
		'has_logo'    => has_post_thumbnail( $id ),
		'initials'    => gvd_initials( get_the_title( $id ) ),
		'alt'         => 1 === $id % 2,
		'whatsapp'    => $whatsapp,
		'wa_link'     => $whatsapp ? gvd_whatsapp_link( $whatsapp ) : '',
		'phones'      => $phones,
		'email'       => (string) gvd_meta( $id, 'email' ),
		'address'     => $addr,
		'maps'        => $maps,
		'directions'  => (string) gvd_meta( $id, 'indicaciones' ),
		'networks'    => $networks,
		'services'    => $services,
		'tags'        => array_slice( array_merge( wp_list_pluck( $services, 'tag' ), $extras ), 0, 3 ),
		'extras'      => $extras,
		'hours'       => $hours,
		'hours_note'  => (string) gvd_meta( $id, 'horario_nota' ),
		'payments'    => $payments,
		'recommend'   => (string) gvd_meta( $id, 'recomendaciones' ),
		'other'       => (string) gvd_meta( $id, 'otros_datos' ),
		'share_image' => (string) gvd_meta( $id, 'imagen_compartir' ),
	);
}

/**
 * Icono SVG del sprite del directorio (decorativo).
 */
function gvd_icon( $name ) {
	return '<svg class="gvd-i" aria-hidden="true" focusable="false"><use href="#gvd-i-' . esc_attr( $name ) . '"></use></svg>';
}

/**
 * Logotipo o monograma del establecimiento.
 */
function gvd_logo( $e, $size = 'gvd-logo' ) {
	if ( $e['has_logo'] ) {
		return '<div class="gvd-logo">' . get_the_post_thumbnail( $e['id'], $size, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>';
	}
	return '<div class="gvd-mono' . ( $e['alt'] ? ' is-alt' : '' ) . '" aria-hidden="true">' . esc_html( $e['initials'] ) . '</div>';
}
