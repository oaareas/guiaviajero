<?php
/**
 * Buscador y filtros del directorio.
 *
 * URLs compartibles: /directorio/?buscar=&mun=&cat=&tipo= (y /directorio/page/2/…).
 * Todo se resuelve en la consulta principal de WordPress: sin consultas extra por página.
 * El conteo por municipio y categoría (facetas) se calcula con una sola consulta y se guarda en caché.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Search;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Query {

	public const FACETS = 'gv_facets';

	/** @var array<string, string>|null */
	private static ?array $filters = null;

	public function register(): void {
		add_action( 'pre_get_posts', array( $this, 'main_query' ) );
		add_filter( 'posts_search', array( $this, 'search_sql' ), 10, 2 );
		add_action( 'save_post_' . PostTypes::POST_TYPE, array( self::class, 'flush' ) );
		add_action( 'deleted_post', array( self::class, 'flush' ) );
		add_action( 'set_object_terms', array( self::class, 'flush' ) );
	}

	public static function flush(): void {
		delete_transient( self::FACETS );
	}

	/**
	 * Filtros saneados de la URL. En /municipio/x/ o /directorio/categoria/x/ el término de la página cuenta como filtro.
	 *
	 * @return array{buscar:string, mun:string, cat:string, tipo:string}
	 */
	public static function filters(): array {
		if ( null !== self::$filters && did_action( 'wp' ) ) {
			return self::$filters;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros públicos de solo lectura.
		$get = static fn( string $k ): string => isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : '';
		// phpcs:enable
		$f = array(
			'buscar' => mb_substr( $get( 'buscar' ), 0, 80 ),
			'mun'    => sanitize_title( $get( 'mun' ) ),
			'cat'    => sanitize_title( $get( 'cat' ) ),
			'tipo'   => sanitize_title( $get( 'tipo' ) ),
		);
		$object = get_queried_object();
		if ( $object instanceof \WP_Term ) {
			if ( PostTypes::TOWN === $object->taxonomy && ! $f['mun'] ) {
				$f['mun'] = $object->slug;
			} elseif ( PostTypes::CATEGORY === $object->taxonomy && ! $f['cat'] && ! $f['tipo'] ) {
				$f[ $object->parent ? 'tipo' : 'cat' ] = $object->slug;
			}
		}
		if ( did_action( 'wp' ) ) {
			self::$filters = $f;
		}
		return $f;
	}

	/**
	 * URL del directorio con los filtros dados (sin parámetros vacíos).
	 *
	 * @param array<string, string> $args Filtros.
	 */
	public static function url( array $args = array() ): string {
		$base = (string) get_post_type_archive_link( PostTypes::POST_TYPE );
		$args = array_filter( array_intersect_key( $args, array_flip( array( 'buscar', 'mun', 'cat', 'tipo' ) ) ), static fn( $v ) => '' !== (string) $v );
		return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
	}

	/**
	 * ¿Es una vista del directorio que usa la consulta de fichas?
	 */
	public static function is_listing( \WP_Query $q ): bool {
		if ( $q->is_post_type_archive( PostTypes::POST_TYPE ) || $q->is_tax( PostTypes::CATEGORY ) ) {
			return true;
		}
		// /municipio/x/ lista solo establecimientos (los destinos se redirigen o tienen su propio archivo).
		return $q->is_tax( PostTypes::TOWN );
	}

	public function main_query( \WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() || ! self::is_listing( $q ) ) {
			return;
		}
		$f = self::filters();

		$q->set( 'post_type', PostTypes::POST_TYPE );
		$q->set( 'posts_per_page', (int) Options::get( Options::SETTINGS, 'per_page' ) );
		// Destacados primero (menu_order = 1), luego alfabético.
		$q->set( 'orderby', array( 'menu_order' => 'DESC', 'title' => 'ASC' ) );
		// No se necesitan los metadatos de todas las fichas para ordenar o filtrar.
		$q->set( 'update_post_term_cache', true );

		if ( '' !== $f['buscar'] ) {
			$q->set( 'gv_search', $f['buscar'] );
		}

		$tax = array();
		if ( $f['mun'] ) {
			$tax[] = array( 'taxonomy' => PostTypes::TOWN, 'field' => 'slug', 'terms' => $f['mun'] );
		}
		$cat_slug = $f['tipo'] ?: $f['cat'];
		if ( $cat_slug ) {
			// Una categoría incluye sus tipos de servicio (subcategorías).
			$tax[] = array( 'taxonomy' => PostTypes::CATEGORY, 'field' => 'slug', 'terms' => $cat_slug, 'include_children' => true );
		}
		if ( $tax ) {
			$tax['relation'] = 'AND';
			$q->set( 'tax_query', $tax );
		}
	}

	/**
	 * Búsqueda por nombre y descripción breve, palabra por palabra (todas deben aparecer).
	 * Se usa en lugar de «s» para no activar la plantilla de búsqueda del tema ni buscar en el contenido largo.
	 */
	public function search_sql( string $search, \WP_Query $q ): string {
		$term = (string) $q->get( 'gv_search' );
		if ( '' === $term ) {
			return $search;
		}
		global $wpdb;
		$words = array_slice( array_filter( preg_split( '/\s+/u', $term ) ?: array(), static fn( $w ) => mb_strlen( $w ) > 1 ), 0, 6 );
		if ( ! $words ) {
			return $search;
		}
		$sql = '';
		foreach ( $words as $word ) {
			$like = '%' . $wpdb->esc_like( $word ) . '%';
			$sql .= $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s)", $like, $like );
		}
		return $sql;
	}

	/**
	 * Términos con su número de fichas publicadas. Una consulta para todo el sitio, en caché 6 horas.
	 *
	 * @return array<int, array{id:int, slug:string, name:string, parent:int, count:int, order:int, url:string}>
	 */
	public static function facet( string $taxonomy ): array {
		$all = get_transient( self::FACETS );
		if ( ! is_array( $all ) ) {
			$all = self::build_facets();
			set_transient( self::FACETS, $all, 6 * HOUR_IN_SECONDS );
		}
		return $all[ $taxonomy ] ?? array();
	}

	/** @return array<string, array<int, array<string, mixed>>> */
	private static function build_facets(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- conteo agregado, cacheado arriba.
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.term_id, COUNT(DISTINCT p.ID) AS n
				FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE p.post_type = %s AND p.post_status = 'publish' AND tt.taxonomy IN (%s, %s)
				GROUP BY tt.term_id",
				PostTypes::POST_TYPE,
				PostTypes::TOWN,
				PostTypes::CATEGORY
			)
		);
		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (int) $row->term_id ] = (int) $row->n;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- conteo agregado, cacheado arriba.
		$top_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CASE WHEN tt.parent = 0 THEN tt.term_id ELSE tt.parent END AS top_id, COUNT(DISTINCT p.ID) AS n
				FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE p.post_type = %s AND p.post_status = 'publish' AND tt.taxonomy = %s
				GROUP BY top_id",
				PostTypes::POST_TYPE,
				PostTypes::CATEGORY
			)
		);
		$tops = array();
		foreach ( (array) $top_rows as $row ) {
			$tops[ (int) $row->top_id ] = (int) $row->n;
		}

		$out = array();
		foreach ( array( PostTypes::TOWN, PostTypes::CATEGORY ) as $tax ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
			$list  = array();
			foreach ( is_array( $terms ) ? $terms : array() as $t ) {
				$order  = get_term_meta( $t->term_id, 'gv_orden', true );
				$list[] = array(
					'id'       => (int) $t->term_id,
					'slug'     => $t->slug,
					'name'     => $t->name,
					'parent'   => (int) $t->parent,
					'count'    => $counts[ $t->term_id ] ?? 0,
					'order'    => '' === $order ? 999 : (int) $order,
					'featured' => (bool) get_term_meta( $t->term_id, 'gv_destacado', true ),
					'icon'     => (string) get_term_meta( $t->term_id, 'gv_icono', true ),
					'url'      => (string) get_term_link( $t ),
				);
			}
			// Las categorías padre cuentan también las fichas de sus subcategorías (sin contar dos veces).
			if ( PostTypes::CATEGORY === $tax ) {
				foreach ( $list as &$item ) {
					if ( 0 === $item['parent'] ) {
						$item['count'] = $tops[ $item['id'] ] ?? $item['count'];
					}
				}
				unset( $item );
			}
			usort( $list, static fn( $a, $b ) => array( $a['order'], $a['name'] ) <=> array( $b['order'], $b['name'] ) );
			$out[ $tax ] = $list;
		}
		return $out;
	}
}
