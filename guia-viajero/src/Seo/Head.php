<?php
/**
 * Título, descripción, canónica, robots y Open Graph de las vistas del directorio.
 *
 * Si hay un plugin de SEO activo (Yoast, Rank Math, AIOSEO, SEOPress, The SEO Framework) no se duplica nada:
 * solo se le pasa la imagen de la ficha y se mantiene el noindex de combinaciones de filtros.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Seo;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Frontend\Templates;
use GuiaViajero\Search\Query;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Head {

	public function register(): void {
		add_filter( 'document_title_parts', array( $this, 'title' ) );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
		add_action( 'wp_head', array( $this, 'tags' ), 5 );
		add_filter( 'wpseo_opengraph_image', array( $this, 'seo_plugin_image' ) );
		add_filter( 'rank_math/opengraph/facebook/image', array( $this, 'seo_plugin_image' ) );
	}

	public static function seo_plugin_active(): bool {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	}

	private static function enabled(): bool {
		return Templates::is_directory() && (bool) apply_filters( 'gvd_output_open_graph', ! self::seo_plugin_active() );
	}

	/**
	 * ¿Hay filtros aplicados más allá del término propio de la página?
	 */
	private static function is_filtered(): bool {
		if ( ! is_post_type_archive( PostTypes::POST_TYPE ) && ! is_tax( array( PostTypes::CATEGORY, PostTypes::TOWN ) ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo se comprueba si hay parámetros.
		foreach ( array( 'buscar', 'mun', 'cat', 'tipo' ) as $k ) {
			if ( ! empty( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return true;
			}
		}
		return false;
	}

	/**
	 * Título y descripción de la vista actual.
	 *
	 * @return array{title:string, desc:string, url:string, image:?array}
	 */
	private static function context(): array {
		$share = (string) Options::get( Options::SETTINGS, 'share_image' );
		$image = $share ? array( 'url' => $share, 'width' => 0, 'height' => 0 ) : null;

		if ( is_singular( PostTypes::POST_TYPE ) ) {
			$e     = Establishment::get( get_queried_object_id() );
			$parts = array_filter( array( $e['type'] ?: $e['category'], $e['municipio'] ) );
			return array(
				'title' => $e['name'] . ( $parts ? ' · ' . implode( ' en ', $parts ) : '' ),
				'desc'  => Establishment::share_description( $e ),
				'url'   => $e['url'],
				'image' => Establishment::share_image( $e ),
			);
		}

		$f     = Query::filters();
		$where = __( 'el Quindío', 'guia-viajero' );
		$what  = __( 'Establecimientos', 'guia-viajero' );
		$intro = '';
		$url   = (string) get_post_type_archive_link( PostTypes::POST_TYPE );
		$obj   = get_queried_object();

		if ( $f['mun'] ) {
			$t = get_term_by( 'slug', $f['mun'], PostTypes::TOWN );
			if ( $t ) {
				$where = $t->name;
				$intro = $obj instanceof \WP_Term && $obj->term_id === $t->term_id ? (string) get_term_meta( $t->term_id, 'gv_intro', true ) : '';
			}
		}
		$cat_slug = $f['tipo'] ?: $f['cat'];
		if ( $cat_slug ) {
			$t = get_term_by( 'slug', $cat_slug, PostTypes::CATEGORY );
			if ( $t ) {
				$what  = $t->name;
				$intro = $intro ?: (string) get_term_meta( $t->term_id, 'gv_intro', true );
			}
		}
		if ( $obj instanceof \WP_Term ) {
			$url = (string) get_term_link( $obj );
		}
		/* translators: 1: categoría, 2: municipio. */
		$title = sprintf( __( '%1$s en %2$s', 'guia-viajero' ), $what, $where );
		/* translators: 1: categoría en minúscula, 2: municipio. */
		$desc = $intro ?: sprintf( __( '%1$s en %2$s con contacto directo: teléfono, WhatsApp, ubicación, horarios y redes en Guía Viajero.', 'guia-viajero' ), $what, $where );
		return array( 'title' => $title, 'desc' => wp_strip_all_tags( $desc ), 'url' => $url, 'image' => $image );
	}

	/**
	 * @param array<string, string> $parts Partes del título.
	 * @return array<string, string>
	 */
	public function title( array $parts ): array {
		if ( ! self::enabled() ) {
			return $parts;
		}
		$parts['title'] = self::context()['title'];
		$paged          = (int) get_query_var( 'paged' );
		if ( $paged > 1 ) {
			/* translators: %d: número de página. */
			$parts['page'] = sprintf( __( 'Página %d', 'guia-viajero' ), $paged );
		}
		return $parts;
	}

	/**
	 * Las combinaciones de filtros y búsquedas no se indexan (evita miles de URLs casi iguales);
	 * los enlaces se siguen. Las páginas de municipio y categoría sí se indexan.
	 *
	 * @param array<string, bool|string> $robots Directivas.
	 * @return array<string, bool|string>
	 */
	public function robots( array $robots ): array {
		if ( self::is_filtered() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}
		return $robots;
	}

	public function tags(): void {
		if ( ! self::enabled() ) {
			return;
		}
		$c = self::context();

		echo "\n<!-- Guía Viajero: SEO -->\n";
		echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $c['desc'], 160, '…' ) ) . '">' . "\n";
		if ( ! is_singular() && ! self::is_filtered() ) {
			// En singulares WordPress ya imprime la canónica.
			$paged = (int) get_query_var( 'paged' );
			$canon = $paged > 1 ? get_pagenum_link( $paged ) : $c['url'];
			echo '<link rel="canonical" href="' . esc_url( $canon ) . '">' . "\n";
		}

		$tags = array(
			'og:type'        => 'website',
			'og:locale'      => 'es_CO',
			'og:site_name'   => self::site_name(),
			'og:title'       => $c['title'],
			'og:description' => $c['desc'],
			'og:url'         => $c['url'],
		);
		if ( $c['image'] ) {
			$tags['og:image'] = $c['image']['url'];
			if ( ! empty( $c['image']['width'] ) ) {
				$tags['og:image:width']  = $c['image']['width'];
				$tags['og:image:height'] = $c['image']['height'];
			}
			$tags['og:image:alt'] = $c['title'];
		}
		foreach ( $tags as $property => $content ) {
			echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( (string) $content ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="' . ( $c['image'] ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}

	/**
	 * Nombre de la marca. El título del sitio en WordPress puede no estar configurado («My Blog»).
	 */
	public static function site_name(): string {
		$name = (string) get_bloginfo( 'name' );
		return in_array( $name, array( '', 'My Blog', 'Mi blog' ), true ) ? 'Guía Viajero' : $name;
	}

	/**
	 * @param mixed $image Imagen del plugin de SEO.
	 * @return mixed
	 */
	public function seo_plugin_image( $image ) {
		if ( is_singular( PostTypes::POST_TYPE ) ) {
			$own = Establishment::share_image( Establishment::get( get_queried_object_id() ) );
			if ( $own ) {
				return $own['url'];
			}
		}
		return $image;
	}
}
