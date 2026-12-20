<?php
/**
 * Open Graph, tarjeta de X y datos estructurados de las fichas.
 *
 * Si hay un plugin de SEO activo (Yoast, Rank Math, AIOSEO, SEOPress) no se duplican las etiquetas
 * Open Graph; solo se le pasa la imagen de la ficha cuando el plugin lo permite.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gvd_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Imagen para compartir: la propia de la ficha, la de Ajustes o el logotipo.
 *
 * @return array{url:string,width:int,height:int}|null
 */
function gvd_share_image( $e ) {
	if ( $e['share_image'] ) {
		return array( 'url' => $e['share_image'], 'width' => 0, 'height' => 0 );
	}
	$default = gvd_settings()['share_image'];
	if ( $default ) {
		return array( 'url' => $default, 'width' => 0, 'height' => 0 );
	}
	if ( $e['has_logo'] ) {
		$img = wp_get_attachment_image_src( get_post_thumbnail_id( $e['id'] ), 'full' );
		if ( $img ) {
			return array( 'url' => $img[0], 'width' => (int) $img[1], 'height' => (int) $img[2] );
		}
	}
	return null;
}

function gvd_share_description( $e ) {
	if ( $e['excerpt'] ) {
		return wp_strip_all_tags( $e['excerpt'] );
	}
	$where = $e['municipio'] ? $e['municipio'] . ', Quindío' : 'Quindío';
	/* translators: 1: establecimiento, 2: municipio. */
	return sprintf( __( 'Contacto, ubicación, horarios y servicios de %1$s en %2$s.', 'guia-viajero-directorio' ), $e['name'], $where );
}

function gvd_head_tags() {
	if ( ! gvd_is_directory() || ! apply_filters( 'gvd_output_open_graph', ! gvd_seo_plugin_active() ) ) {
		return;
	}

	$site = get_bloginfo( 'name' );
	if ( is_singular( 'establecimiento' ) ) {
		$e     = gvd_get( get_queried_object_id() );
		$title = $e['name'] . ( $e['municipio'] ? ' · ' . $e['municipio'] : '' );
		$desc  = gvd_share_description( $e );
		$url   = $e['url'];
		$image = gvd_share_image( $e );
	} else {
		$title = __( 'Directorio de establecimientos del Quindío', 'guia-viajero-directorio' );
		$desc  = __( 'Restaurantes, cafés, alojamientos, experiencias y servicios del Quindío con contacto directo.', 'guia-viajero-directorio' );
		$url   = get_post_type_archive_link( 'establecimiento' );
		$image = gvd_settings()['share_image'] ? array( 'url' => gvd_settings()['share_image'], 'width' => 0, 'height' => 0 ) : null;
	}

	$tags = array(
		'og:type'        => 'website',
		'og:locale'      => 'es_CO',
		'og:site_name'   => $site,
		'og:title'       => $title,
		'og:description' => $desc,
		'og:url'         => $url,
	);
	if ( $image ) {
		$tags['og:image'] = $image['url'];
		if ( $image['width'] ) {
			$tags['og:image:width']  = $image['width'];
			$tags['og:image:height'] = $image['height'];
		}
		$tags['og:image:alt'] = $title;
	}

	echo "\n<!-- Guía Viajero Directorio: Open Graph -->\n";
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	foreach ( $tags as $property => $content ) {
		echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( (string) $content ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
}
add_action( 'wp_head', 'gvd_head_tags', 5 );

/**
 * Pasa la imagen de la ficha a Yoast o Rank Math cuando están activos.
 */
function gvd_seo_plugin_image( $image ) {
	if ( is_singular( 'establecimiento' ) ) {
		$own = gvd_share_image( gvd_get( get_queried_object_id() ) );
		if ( $own ) {
			return $own['url'];
		}
	}
	return $image;
}
add_filter( 'wpseo_opengraph_image', 'gvd_seo_plugin_image' );
add_filter( 'rank_math/opengraph/facebook/image', 'gvd_seo_plugin_image' );

/**
 * Datos estructurados LocalBusiness para buscadores.
 */
function gvd_json_ld() {
	if ( ! is_singular( 'establecimiento' ) ) {
		return;
	}
	$e    = gvd_get( get_queried_object_id() );
	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'LocalBusiness',
		'name'        => $e['name'],
		'url'         => $e['url'],
		'description' => gvd_share_description( $e ),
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
	$image = gvd_share_image( $e );
	if ( $image ) {
		$data['image'] = $image['url'];
	}
	if ( $e['networks'] ) {
		$data['sameAs'] = array_values( wp_list_pluck( $e['networks'], 'url' ) );
	}
	if ( $e['payments'] ) {
		$data['paymentAccepted'] = implode( ', ', $e['payments'] );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
}
add_action( 'wp_head', 'gvd_json_ld', 6 );
