<?php
/**
 * API pública del plugin para temas y plantillas.
 *
 * Funciones gv_*: las nuevas. Funciones gvd_*: alias del plugin anterior
 * («Guía Viajero - Directorio de establecimientos»), para que el tema y las tarjetas
 * actuales sigan funcionando sin cambios durante la transición.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

use GuiaViajero\Content\Featured;
use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Fields\Registry;
use GuiaViajero\Frontend\Templates;
use GuiaViajero\Meta\Tracking;
use GuiaViajero\Search\Query;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * API nueva
 * ---------------------------------------------------------------------- */

/**
 * Datos normalizados de un establecimiento (solo campos con valor).
 *
 * @param int|WP_Post|null $post Establecimiento.
 * @return array<string, mixed>
 */
function gv_establishment( $post = null ): array {
	return Establishment::get( $post );
}

/**
 * Imprime una tarjeta compacta.
 *
 * @param int|WP_Post|null $post Establecimiento.
 */
function gv_card( $post = null, array $args = array() ): void {
	Templates::card( $post, $args );
}

/**
 * Valor de Configuración general (gv_settings) o de Portada (gv_home con prefijo «home.»).
 *
 * @return mixed
 */
function gv_setting( string $key ) {
	if ( str_starts_with( $key, 'home.' ) ) {
		return Options::get( Options::HOME, substr( $key, 5 ) );
	}
	return Options::get( Options::SETTINGS, $key );
}

/**
 * IDs de los establecimientos destacados para la portada.
 *
 * @return array<int, int>
 */
function gv_featured_ids( int $limit = 0 ): array {
	return Featured::for_home( $limit );
}

/**
 * Filtros activos del directorio: buscar, mun, cat, tipo.
 *
 * @return array<string, string>
 */
function gv_filters(): array {
	return Query::filters();
}

/**
 * URL del directorio con filtros.
 *
 * @param array<string, string> $args Filtros.
 */
function gv_directory_url( array $args = array() ): string {
	return Query::url( $args );
}

/**
 * Municipios o categorías con su conteo de fichas publicadas (en caché).
 *
 * @return array<int, array<string, mixed>>
 */
function gv_terms( string $taxonomy ): array {
	return Query::facet( $taxonomy );
}

function gv_is_directory(): bool {
	return Templates::is_directory();
}

/* -------------------------------------------------------------------------
 * Compatibilidad con el plugin anterior (gvd_*)
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'gvd_get' ) ) {
	/** @param int|WP_Post|null $post Establecimiento. */
	function gvd_get( $post = null ): array {
		return Establishment::get( $post );
	}

	/** @param int|WP_Post|null $post Establecimiento. */
	function gvd_card( $post = null, array $args = array() ): void {
		Templates::card( $post, $args );
	}

	function gvd_meta( $post_id, $key ) {
		return get_post_meta( (int) $post_id, Registry::meta_key( (string) $key ), true );
	}

	function gvd_first_term( $post_id, $taxonomy ) {
		return Establishment::first_term( (int) $post_id, (string) $taxonomy );
	}

	function gvd_digits( $value ): string {
		return Establishment::digits( (string) $value );
	}

	function gvd_whatsapp_link( $number, $text = '' ): string {
		return Establishment::whatsapp_link( (string) $number, (string) $text );
	}

	function gvd_tel_link( $number ): string {
		return Establishment::tel_link( (string) $number );
	}

	function gvd_profile_label( $url, $key ): string {
		return Establishment::profile_label( (string) $url, (string) $key );
	}

	function gvd_initials( $name ): string {
		return Establishment::initials( (string) $name );
	}

	function gvd_icon( $name ): string {
		return Templates::icon( (string) $name );
	}

	function gvd_logo( $e, $size = 'gvd-logo' ): string {
		return Templates::logo( (array) $e, (string) $size );
	}

	function gvd_days(): array {
		return Registry::days();
	}

	function gvd_payment_options(): array {
		return Registry::payment_options();
	}

	function gvd_networks(): array {
		return Registry::networks();
	}

	function gvd_meta_key( $key ): string {
		return Registry::meta_key( (string) $key );
	}

	function gvd_filters(): array {
		return Query::filters();
	}

	function gvd_track( $event, $action, $post_id ): string {
		return Tracking::attributes( (string) $event, (string) $action, (int) $post_id );
	}

	function gvd_is_directory(): bool {
		return Templates::is_directory();
	}

	function gvd_load_assets(): bool {
		return Templates::load_assets();
	}

	function gvd_municipalities(): array {
		return PostTypes::TOWNS;
	}

	/**
	 * Ajustes en el formato anterior (para código que aún lea gvd_settings()).
	 *
	 * @return array<string, mixed>
	 */
	function gvd_settings(): array {
		return array_merge(
			Options::all( Options::META ),
			array(
				'per_page'    => (int) Options::get( Options::SETTINGS, 'per_page' ),
				'share_image' => (string) Options::get( Options::SETTINGS, 'share_image' ),
			)
		);
	}

	function gvd_tracking_enabled(): bool {
		return Tracking::enabled();
	}

	function gvd_share_image( $e ): ?array {
		return Establishment::share_image( (array) $e );
	}

	function gvd_share_description( $e ): string {
		return Establishment::share_description( (array) $e );
	}

	function gvd_seo_plugin_active(): bool {
		return \GuiaViajero\Seo\Head::seo_plugin_active();
	}
}
