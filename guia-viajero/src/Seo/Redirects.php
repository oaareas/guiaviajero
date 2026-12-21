<?php
/**
 * Redirecciones del directorio.
 *
 * 1. Mapa de redirecciones 301 (opción gv_redirects: ruta antigua => URL nueva). Solo actúa
 *    cuando la ruta antigua daría 404, así nunca tapa contenido que existe. Se usa para
 *    los destinos convertidos en fichas y para cualquier URL que cambie.
 * 2. Parámetros del plugin anterior o atajos (/directorio/?s=…) se llevan a ?buscar= (302).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Seo;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Search\Query;

defined( 'ABSPATH' ) || exit;

final class Redirects {

	public const OPTION = 'gv_redirects';

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'redirect' ), 1 );
	}

	/**
	 * Ruta normalizada: sin dominio, sin barra final, en minúsculas.
	 */
	public static function normalize( string $path ): string {
		$path = (string) wp_parse_url( $path, PHP_URL_PATH );
		$path = '/' . trim( strtolower( rawurldecode( $path ) ), '/' );
		return '/' === $path ? '/' : $path;
	}

	/**
	 * @return array<string, string>
	 */
	public static function map(): array {
		$map = get_option( self::OPTION, array() );
		return is_array( $map ) ? $map : array();
	}

	/**
	 * Agrega o reemplaza una redirección (usado por la migración de destinos).
	 */
	public static function add( string $from, string $to ): void {
		$map                          = self::map();
		$map[ self::normalize( $from ) ] = esc_url_raw( $to );
		update_option( self::OPTION, $map, false );
	}

	public static function remove( string $from ): void {
		$map = self::map();
		unset( $map[ self::normalize( $from ) ] );
		update_option( self::OPTION, $map, false );
	}

	public function redirect(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- redirecciones públicas de solo lectura.
		if ( is_post_type_archive( PostTypes::POST_TYPE ) && isset( $_GET['s'] ) && ! isset( $_GET['buscar'] ) && is_string( $_GET['s'] ) ) {
			wp_safe_redirect( Query::url( array( 'buscar' => sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) ), 302 );
			exit;
		}
		// phpcs:enable

		if ( ! is_404() ) {
			return;
		}
		$map = self::map();
		if ( ! $map ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = self::normalize( $uri );
		if ( '/' !== $home && str_starts_with( $path, rtrim( $home, '/' ) ) ) {
			$path = self::normalize( substr( $path, strlen( rtrim( $home, '/' ) ) ) );
		}
		if ( isset( $map[ $path ] ) && $map[ $path ] ) {
			wp_safe_redirect( $map[ $path ], 301, 'Guia Viajero' );
			exit;
		}
	}
}
