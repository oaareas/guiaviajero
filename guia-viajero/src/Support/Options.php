<?php
/**
 * Opciones del plugin con valores por defecto y saneado.
 *
 * gv_settings: configuración general e institucional.
 * gv_home:     textos y secciones de la portada.
 * gv_meta:     Pixel y API de Conversiones (no se autocarga).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Support;

defined( 'ABSPATH' ) || exit;

final class Options {

	public const SETTINGS = 'gv_settings';
	public const HOME     = 'gv_home';
	public const META     = 'gv_meta';

	/** @var array<string, array<string, mixed>> */
	private static array $cache = array();

	/**
	 * Redes de la marca que se piden en Configuración.
	 *
	 * @return array<string, string>
	 */
	public static function brand_networks(): array {
		return array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'youtube'   => 'YouTube',
			'x'         => 'X',
		);
	}

	/**
	 * Secciones de la portada en su orden por defecto.
	 *
	 * @return array<string, string>
	 */
	public static function home_sections(): array {
		return array(
			'categorias'    => __( 'Categorías', 'guia-viajero' ),
			'destacados'    => __( 'Establecimientos destacados', 'guia-viajero' ),
			'municipios'    => __( 'Explora por municipio', 'guia-viajero' ),
			'como_funciona' => __( 'Cómo funciona', 'guia-viajero' ),
			'negocios'      => __( 'Invitación a establecimientos', 'guia-viajero' ),
		);
	}

	/** @return array<string, mixed> */
	public static function defaults( string $option ): array {
		switch ( $option ) {
			case self::SETTINGS:
				$d = array(
					'contact_email'    => '',
					'contact_phone'    => '',
					'contact_whatsapp' => '',
					'contact_address'  => '',
					'about'            => '',
					'register_url'     => '',
					'per_page'         => 12,
					'share_image'      => '',
				);
				foreach ( array_keys( self::brand_networks() ) as $key ) {
					$d[ 'social_' . $key ] = '';
				}
				return $d;

			case self::HOME:
				$d = array(
					'hero_kicker'   => __( 'Directorio del Quindío · 12 municipios', 'guia-viajero' ),
					'hero_title'    => __( 'Descubre. Conecta. Explora.', 'guia-viajero' ),
					'hero_text'     => __( 'Encuentra establecimientos, servicios y lugares de interés en el Quindío. Consulta su información y conecta directamente con ellos desde un solo lugar.', 'guia-viajero' ),
					'search_label'  => __( 'Buscar', 'guia-viajero' ),
					'featured_ids'  => array(),
					'featured_max'  => 3,
					'business_title' => __( '¿Tienes un negocio en el Quindío?', 'guia-viajero' ),
					'business_text' => __( 'Ten tu tarjeta digital en Guía Viajero: contacto, ubicación, redes, menú o catálogo en un enlace propio para compartir.', 'guia-viajero' ),
					'business_cta'  => __( 'Registra tu establecimiento', 'guia-viajero' ),
				);
				foreach ( self::home_sections() as $key => $label ) {
					$d[ 'show_' . $key ]  = '1';
					$d[ 'title_' . $key ] = $label;
					$d[ 'intro_' . $key ] = '';
				}
				return $d;

			case self::META:
				return array(
					'tracking'   => '0',
					'pixel_id'   => '',
					'capi_token' => '',
					'test_code'  => '',
				);
		}
		return array();
	}

	/** @return array<string, mixed> */
	public static function all( string $option ): array {
		if ( ! isset( self::$cache[ $option ] ) ) {
			$saved                  = get_option( $option, array() );
			self::$cache[ $option ] = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults( $option ) );
		}
		return self::$cache[ $option ];
	}

	/**
	 * Un valor de una opción.
	 *
	 * @return mixed
	 */
	public static function get( string $option, string $key ) {
		$all = self::all( $option );
		if ( self::SETTINGS === $option && 'register_url' === $key && '' === (string) ( $all[ $key ] ?? '' ) && get_option( 'users_can_register' ) ) {
			// Sin enlace propio y con el registro abierto, el botón lleva al registro de negocios (o a «Mi negocio» con sesión).
			return is_user_logged_in() ? \GuiaViajero\Portal\Portal::url() : wp_registration_url();
		}
		return $all[ $key ] ?? null;
	}

	public static function flush(): void {
		self::$cache = array();
	}

	/**
	 * @param mixed $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults( self::SETTINGS );

		$out['contact_email']    = sanitize_email( (string) ( $input['contact_email'] ?? '' ) );
		$out['contact_phone']    = sanitize_text_field( (string) ( $input['contact_phone'] ?? '' ) );
		$out['contact_whatsapp'] = sanitize_text_field( (string) ( $input['contact_whatsapp'] ?? '' ) );
		$out['contact_address']  = sanitize_text_field( (string) ( $input['contact_address'] ?? '' ) );
		$out['about']            = sanitize_textarea_field( (string) ( $input['about'] ?? '' ) );
		$out['register_url']     = esc_url_raw( trim( (string) ( $input['register_url'] ?? '' ) ), array( 'http', 'https', 'mailto' ) );
		$out['share_image']      = esc_url_raw( trim( (string) ( $input['share_image'] ?? '' ) ), array( 'http', 'https' ) );
		$out['per_page']         = max( 3, min( 48, absint( $input['per_page'] ?? 12 ) ) );
		foreach ( array_keys( self::brand_networks() ) as $key ) {
			$out[ 'social_' . $key ] = esc_url_raw( trim( (string) ( $input[ 'social_' . $key ] ?? '' ) ), array( 'http', 'https' ) );
		}
		self::flush();
		return $out;
	}

	/**
	 * @param mixed $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public static function sanitize_home( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults( self::HOME );

		foreach ( array( 'hero_kicker', 'hero_title', 'search_label', 'business_title', 'business_cta' ) as $key ) {
			$out[ $key ] = sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		}
		foreach ( array( 'hero_text', 'business_text' ) as $key ) {
			$out[ $key ] = sanitize_textarea_field( (string) ( $input[ $key ] ?? '' ) );
		}
		foreach ( array_keys( self::home_sections() ) as $key ) {
			$out[ 'show_' . $key ]  = empty( $input[ 'show_' . $key ] ) ? '0' : '1';
			$out[ 'title_' . $key ] = sanitize_text_field( (string) ( $input[ 'title_' . $key ] ?? '' ) );
			$out[ 'intro_' . $key ] = sanitize_text_field( (string) ( $input[ 'intro_' . $key ] ?? '' ) );
		}
		$out['featured_max'] = max( 1, min( 12, absint( $input['featured_max'] ?? 3 ) ) );

		$ids = $input['featured_ids'] ?? array();
		$ids = is_array( $ids ) ? $ids : explode( ',', (string) $ids );
		$out['featured_ids'] = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $ids ),
					static fn( int $id ): bool => $id > 0 && 'establecimiento' === get_post_type( $id )
				)
			)
		);
		self::flush();
		return $out;
	}

	/**
	 * @param mixed $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public static function sanitize_meta( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$old   = self::all( self::META );
		$out   = self::defaults( self::META );

		$out['tracking']  = empty( $input['tracking'] ) ? '0' : '1';
		$out['pixel_id']  = preg_replace( '/\D+/', '', (string) ( $input['pixel_id'] ?? '' ) );
		$out['test_code'] = sanitize_text_field( (string) ( $input['test_code'] ?? '' ) );

		// El token nunca se vuelve a mostrar: vacío conserva el guardado; «borrar» lo elimina.
		$token = sanitize_text_field( (string) ( $input['capi_token'] ?? '' ) );
		if ( ! empty( $input['capi_token_clear'] ) ) {
			$out['capi_token'] = '';
		} else {
			$out['capi_token'] = '' !== $token ? $token : (string) $old['capi_token'];
		}
		self::flush();
		return $out;
	}
}
