<?php
/**
 * Sitemap XML nativo de WordPress (wp-sitemap.xml), ajustado al directorio.
 *
 * Incluye fichas publicadas, municipios y categorías; excluye usuarios, tipos de destino
 * y términos sin fichas. Si un plugin de SEO genera su propio sitemap, este no se toca.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Seo;

use GuiaViajero\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

final class Sitemaps {

	public function register(): void {
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( $this, 'taxonomies' ) );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( $this, 'term_args' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'post_entry' ), 10, 3 );
	}

	/**
	 * @param \WP_Sitemaps_Provider|false $provider Proveedor.
	 * @return \WP_Sitemaps_Provider|false
	 */
	public function providers( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * @param array<string, \WP_Taxonomy> $taxonomies Taxonomías públicas.
	 * @return array<string, \WP_Taxonomy>
	 */
	public function taxonomies( array $taxonomies ): array {
		unset( $taxonomies['tipo_destino'], $taxonomies['post_format'] );
		return $taxonomies;
	}

	/**
	 * @param array<string, mixed> $args Argumentos de get_terms.
	 * @return array<string, mixed>
	 */
	public function term_args( array $args, string $taxonomy ): array {
		if ( in_array( $taxonomy, array( PostTypes::TOWN, PostTypes::CATEGORY ), true ) ) {
			$args['hide_empty'] = true;
		}
		return $args;
	}

	/**
	 * @param array<string, string> $entry Entrada del sitemap.
	 * @return array<string, string>
	 */
	public function post_entry( array $entry, \WP_Post $post, string $post_type ): array {
		if ( PostTypes::POST_TYPE === $post_type ) {
			$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
		}
		return $entry;
	}
}
