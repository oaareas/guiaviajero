<?php
/**
 * Plantillas, recursos y sprite de iconos del directorio.
 *
 * Un tema puede reemplazar cualquier plantilla copiándola en su carpeta guia-viajero/
 * (o en guia-viajero-directorio/, la carpeta del plugin anterior, que se sigue respetando).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Frontend;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Meta\Tracking;

defined( 'ABSPATH' ) || exit;

final class Templates {

	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'image_sizes' ) );
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_footer', array( $this, 'sprite' ), 5 );
	}

	public function image_sizes(): void {
		add_image_size( 'gvd-logo', 224, 224, false );
		add_image_size( 'gvd-og', 1200, 630, true );
	}

	public static function is_directory(): bool {
		return is_singular( PostTypes::POST_TYPE ) || is_post_type_archive( PostTypes::POST_TYPE ) || is_tax( PostTypes::CATEGORY ) || is_tax( PostTypes::TOWN );
	}

	/**
	 * ¿Cargar estilos, iconos y scripts? El tema lo activa en otras vistas con el filtro gvd_load_assets.
	 */
	public static function load_assets(): bool {
		return (bool) apply_filters( 'gvd_load_assets', self::is_directory() );
	}

	/**
	 * Ruta de una plantilla: tema (guia-viajero/, guia-viajero-directorio/, raíz) o plugin.
	 */
	public static function locate( string $name, bool $theme_root = false ): string {
		$candidates = array( 'guia-viajero/' . $name, 'guia-viajero-directorio/' . $name );
		if ( $theme_root ) {
			$candidates[] = $name;
		}
		$theme = locate_template( $candidates );
		return $theme ?: GV_DIR . 'templates/' . $name;
	}

	public function template_include( string $template ): string {
		if ( is_singular( PostTypes::POST_TYPE ) ) {
			return self::locate( 'single-establecimiento.php', true );
		}
		if ( is_post_type_archive( PostTypes::POST_TYPE ) || is_tax( PostTypes::CATEGORY ) || is_tax( PostTypes::TOWN ) ) {
			return self::locate( 'archive-establecimiento.php', true );
		}
		return $template;
	}

	/**
	 * Imprime una tarjeta compacta.
	 *
	 * @param int|\WP_Post|null   $post Establecimiento.
	 * @param array<string, mixed> $args heading: h2|h3 (nivel del nombre según la página).
	 */
	public static function card( $post = null, array $args = array() ): void {
		$e = Establishment::get( $post );
		if ( ! $e ) {
			return;
		}
		$gv_args = wp_parse_args( $args, array( 'heading' => 'h2' ) );
		$gv_args['heading'] = in_array( $gv_args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $gv_args['heading'] : 'h2';
		include self::locate( 'card.php' );
	}

	/**
	 * Icono de una categoría: el elegido en su ficha o uno según el nombre.
	 *
	 * @param array<string, mixed>|\WP_Term|string $term Término, faceta o slug.
	 */
	public static function category_icon( $term ): string {
		$slug = is_string( $term ) ? $term : ( is_array( $term ) ? (string) ( $term['slug'] ?? '' ) : $term->slug );
		$icon = is_array( $term ) ? (string) ( $term['icon'] ?? '' ) : ( $term instanceof \WP_Term ? (string) get_term_meta( $term->term_id, 'gv_icono', true ) : '' );
		if ( $icon ) {
			return $icon;
		}
		$map = array(
			'alojamiento' => 'bed',
			'experiencias' => 'compass',
			'cafe'        => 'cup',
			'gastronomia' => 'fork',
			'artesanias'  => 'bag',
			'transporte'  => 'bus',
			'servicios'   => 'brief',
		);
		foreach ( $map as $needle => $name ) {
			if ( str_starts_with( $slug, $needle ) ) {
				return $name;
			}
		}
		return 'pin';
	}

	/**
	 * Horario estructurado para el navegador (estado «abierto ahora» sin depender de la caché de páginas).
	 * Claves 0 (domingo) a 6 (sábado), como Date.getDay().
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function hours_for_js( int $id ): array {
		$days = array( 'dom' => 0, 'lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5, 'sab' => 6 );
		$out  = array();
		foreach ( \GuiaViajero\Data\Hours::structured( $id ) as $key => $d ) {
			if ( isset( $days[ $key ] ) ) {
				$out[ $days[ $key ] ] = array(
					'o' => (string) ( $d['open'] ?? '' ),
					'c' => (string) ( $d['close'] ?? '' ),
					'x' => ! empty( $d['closed'] ),
					'a' => ! empty( $d['h24'] ),
				);
			}
		}
		return $out;
	}

	/**
	 * Miga de pan visible.
	 *
	 * @param array<int, array{0:string, 1:string}> $items Pares [texto, url]; el último sin url.
	 */
	public static function breadcrumbs( array $items ): void {
		echo '<nav class="gvd-crumbs" aria-label="' . esc_attr__( 'Ruta', 'guia-viajero' ) . '"><ol>';
		$last = count( $items ) - 1;
		foreach ( $items as $i => $item ) {
			echo '<li>';
			if ( $i < $last && '' !== $item[1] ) {
				echo '<a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a>';
			} else {
				echo '<span aria-current="page">' . esc_html( $item[0] ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ol></nav>';
	}

	public static function icon( string $name ): string {
		return '<svg class="gvd-i" aria-hidden="true" focusable="false"><use href="#gvd-i-' . esc_attr( $name ) . '"></use></svg>';
	}

	/**
	 * Logotipo o monograma.
	 *
	 * @param array<string, mixed> $e Datos del establecimiento.
	 */
	public static function logo( array $e, string $size = 'gvd-logo' ): string {
		if ( ! empty( $e['has_logo'] ) ) {
			return '<div class="gvd-logo">' . get_the_post_thumbnail( (int) $e['id'], $size, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</div>';
		}
		// Tres tonos de la marca (azul, amarillo, cielo) para distinguir tarjetas vecinas sin fotos.
		$tone = (int) ( $e['id'] ?? 0 ) % 3;
		return '<div class="gvd-mono is-t' . $tone . '" aria-hidden="true">' . esc_html( (string) ( $e['initials'] ?? '' ) ) . '</div>';
	}

	public function enqueue(): void {
		if ( ! self::load_assets() ) {
			return;
		}
		wp_enqueue_style( 'gvd-directorio', GV_URL . 'assets/css/directorio.css', array(), GV_VERSION );
		wp_enqueue_script( 'gvd-directorio', GV_URL . 'assets/js/directorio.js', array(), GV_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'gvd-directorio',
			'gvdConfig',
			array(
				'tracking' => Tracking::enabled(),
				'endpoint' => Tracking::server_enabled() ? esc_url_raw( rest_url( 'gvd/v1/evento' ) ) : '',
				'i18n'     => array(
					'copied'      => __( 'Enlace copiado', 'guia-viajero' ),
					'copyFail'    => __( 'Copia este enlace:', 'guia-viajero' ),
					'openNow'     => __( 'Abierto ahora', 'guia-viajero' ),
					/* translators: %s: hora. */
					'closesAt'    => __( 'cierra a las %s', 'guia-viajero' ),
					/* translators: %s: hora. */
					'opensAt'     => __( 'Abre a las %s', 'guia-viajero' ),
					'closedNow'   => __( 'Cerrado ahora', 'guia-viajero' ),
					'closedToday' => __( 'Hoy cerrado', 'guia-viajero' ),
					'open24'      => __( 'Abierto 24 horas', 'guia-viajero' ),
					'today'       => __( 'hoy', 'guia-viajero' ),
				),
			)
		);
	}

	/**
	 * @param array<int, string> $classes Clases del body.
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		if ( self::is_directory() ) {
			$classes[] = 'gvd-page';
		}
		return $classes;
	}

	public function sprite(): void {
		if ( self::load_assets() ) {
			include GV_DIR . 'templates/sprite.php';
		}
	}
}
