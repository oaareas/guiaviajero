<?php
/**
 * Datos y piezas gráficas de la portada.
 *
 * @package GuiaViajero
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Iconos de línea (24 × 24) usados en categorías y rutas.
 */
function guia_viajero_icon( $name ) {
	$paths = array(
		'cafe'    => '<path d="M4 9h12v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5Z"/><path d="M16 10h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M8 3c-1 1.5 1 2 0 4M12 3c-1 1.5 1 2 0 4"/>',
		'food'    => '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10"/><path d="M17 3c-2 2-3 5-3 8h3v10"/>',
		'bed'     => '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>',
		'tour'    => '<path d="M3 20l6-12 4 7 3-4 5 9Z"/><circle cx="17" cy="5" r="2"/>',
		'craft'   => '<path d="M5 9h14l-1.5 11h-11Z"/><path d="M9 9a3 3 0 0 1 6 0"/>',
		'bus'     => '<rect x="4" y="4" width="16" height="13" rx="3"/><path d="M4 11h16M8 20v-3M16 20v-3"/>',
		'serv'    => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>',
		'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5Z"/>',
		'leaf'    => '<path d="M5 19c0-9 6-14 15-14 0 9-5 15-14 15"/><path d="M5 19l8-8"/>',
		'home'    => '<path d="M3 11l9-7 9 7v9H3Z"/><path d="M9 20v-6h6v6"/>',
	);
	$d = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['compass'];
	return '<svg class="gv-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/**
 * Categorías del directorio con icono y tono, en el orden de la guía.
 */
function guia_viajero_front_categories() {
	$looks = array(
		'cafe'                 => array( 'cafe', 'sun' ),
		'gastronomia'          => array( 'food', 'red' ),
		'alojamiento'          => array( 'bed', 'blue' ),
		'experiencias-y-tours' => array( 'tour', 'green' ),
		'artesanias-y-tiendas' => array( 'craft', 'cream' ),
		'transporte'           => array( 'bus', 'night' ),
		'servicios'            => array( 'serv', 'sky' ),
	);
	$out = array();
	foreach ( guia_viajero_place_terms( 'categoria_establecimiento' ) as $term ) {
		if ( $term->parent ) {
			continue;
		}
		$look  = isset( $looks[ $term->slug ] ) ? $looks[ $term->slug ] : array( 'compass', 'sky' );
		$out[] = array(
			'slug'  => $term->slug,
			'name'  => $term->name,
			'url'   => get_term_link( $term ),
			'icon'  => $look[0],
			'tone'  => $look[1],
			'order' => array_search( $term->slug, array_keys( $looks ), true ),
		);
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return ( false === $a['order'] ? 99 : $a['order'] ) <=> ( false === $b['order'] ? 99 : $b['order'] );
		}
	);
	return $out;
}

/**
 * Municipios con su número de establecimientos publicados (en caché seis horas).
 */
function guia_viajero_front_municipalities() {
	$terms = guia_viajero_place_terms( 'municipio' );
	if ( ! $terms ) {
		return array();
	}
	$counts = get_transient( 'gv_front_muni_counts' );
	if ( ! is_array( $counts ) ) {
		$counts = array();
		if ( post_type_exists( 'establecimiento' ) ) {
			foreach ( $terms as $term ) {
				$q                      = new WP_Query(
					array(
						'post_type'      => 'establecimiento',
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'tax_query'      => array( array( 'taxonomy' => 'municipio', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					)
				);
				$counts[ $term->slug ] = (int) $q->found_posts;
			}
		}
		set_transient( 'gv_front_muni_counts', $counts, 6 * HOUR_IN_SECONDS );
	}
	$order   = array( 'salento', 'filandia', 'armenia', 'calarca', 'circasia', 'montenegro', 'quimbaya', 'la-tebaida', 'buenavista', 'cordoba', 'genova', 'pijao' );
	$dir_url = guia_viajero_directory_url();
	$out     = array();
	foreach ( $terms as $term ) {
		$pos   = array_search( $term->slug, $order, true );
		$out[] = array(
			'slug'  => $term->slug,
			'name'  => $term->name,
			'count' => isset( $counts[ $term->slug ] ) ? $counts[ $term->slug ] : 0,
			'url'   => add_query_arg( 'mun', $term->slug, $dir_url ),
			'order' => false === $pos ? 99 : $pos,
		);
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		}
	);
	return $out;
}

/**
 * Tres establecimientos para la portada, renovados cada día; primero los que tienen logotipo.
 */
function guia_viajero_front_featured_ids() {
	$key = 'gv_front_featured_' . wp_date( 'Ymd' );
	$ids = get_transient( $key );
	if ( is_array( $ids ) ) {
		return array_filter( $ids, static function ( $id ) {
			return 'publish' === get_post_status( $id );
		} );
	}
	$base = array(
		'post_type'      => 'establecimiento',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
		'orderby'        => 'rand',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	$ids = get_posts( $base + array( 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	if ( count( $ids ) < 3 ) {
		$more = get_posts( array_merge( $base, array( 'posts_per_page' => 3 - count( $ids ), 'post__not_in' => $ids ?: array( 0 ) ) ) );
		$ids  = array_merge( $ids, $more );
	}
	set_transient( $key, $ids, DAY_IN_SECONDS );
	return $ids;
}

/**
 * Cifra redondeada hacia abajo para la franja de cifras: 2.135 → «+2.100».
 */
function guia_viajero_round_count( $n ) {
	if ( $n < 100 ) {
		return number_format_i18n( $n );
	}
	return '+' . number_format_i18n( floor( $n / 100 ) * 100 );
}

/**
 * Fondo ilustrado de cada municipio: cielo, sol y colinas con los colores de la marca.
 */
function guia_viajero_tile_art( $i ) {
	$skies = array( array( '#234d9c', '#4f82d6' ), array( '#d7141a', '#f0b714' ), array( '#1e6b45', '#5fa36f' ), array( '#16336b', '#234d9c' ), array( '#e0a600', '#f5c842' ), array( '#234d9c', '#7fa8e8' ) );
	list( $a, $b ) = $skies[ $i % count( $skies ) ];
	$sun = in_array( $a, array( '#d7141a', '#e0a600' ), true ) ? '#fff' : '#f0b714';
	$cx  = 150 - ( $i * 13 ) % 50;
	$cy  = 42 + ( $i * 7 ) % 16;
	$h1  = 110 + ( $i % 3 ) * 6;
	return sprintf(
		'<svg viewBox="0 0 200 170" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false"><defs><linearGradient id="gv-sky-%1$d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="%2$s"/><stop offset="1" stop-color="%3$s"/></linearGradient></defs><rect width="200" height="170" fill="url(#gv-sky-%1$d)"/><circle cx="%4$d" cy="%5$d" r="%6$d" fill="%7$s"/><path d="M0 %8$d C50 %9$d 100 %10$d 140 %11$d C170 88 190 96 200 100 V170 H0Z" fill="#14213d" opacity=".16"/><path d="M0 140 C70 120 120 134 200 126 V170 H0Z" fill="#14213d" opacity=".24"/></svg>',
		(int) $i,
		$a,
		$b,
		$cx,
		$cy,
		0 === $i ? 24 : 18,
		$sun,
		$h1,
		86 + ( $i % 4 ) * 6,
		100 + ( $i % 2 ) * 8,
		92 + ( $i % 3 ) * 4
	);
}
