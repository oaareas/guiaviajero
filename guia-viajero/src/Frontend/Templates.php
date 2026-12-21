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
	 * @param int|\WP_Post|null $post Establecimiento.
	 */
	public static function card( $post = null ): void {
		$e = Establishment::get( $post );
		if ( ! $e ) {
			return;
		}
		include self::locate( 'card.php' );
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
		return '<div class="gvd-mono' . ( ! empty( $e['alt'] ) ? ' is-alt' : '' ) . '" aria-hidden="true">' . esc_html( (string) ( $e['initials'] ?? '' ) ) . '</div>';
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
					'copied'   => __( 'Enlace copiado', 'guia-viajero' ),
					'copyFail' => __( 'Selecciona el enlace y cópialo', 'guia-viajero' ),
					'loading'  => __( 'Cargando…', 'guia-viajero' ),
					/* translators: 1: mostrados, 2: total. */
					'showing'  => __( 'Mostrando %1$s de %2$s', 'guia-viajero' ),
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
