<?php
/**
 * Proveedor de identidad con flujo «authorization code» (OAuth 2.0 / OpenID Connect).
 *
 * Cada proveedor sabe armar la URL de autorización y canjear el código por una identidad normalizada.
 * El control del flujo (state, PKCE, cookies, sesión de WordPress) está en Auth\Social.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth\Providers;

use GuiaViajero\Auth\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

abstract class Provider {

	/** Identificador corto: google, facebook. */
	abstract public function id(): string;

	/** Nombre comercial: Google, Facebook. */
	abstract public function name(): string;

	/**
	 * URL de autorización.
	 *
	 * @param array{state:string, nonce:string, challenge:string, redirect_uri:string} $args
	 */
	abstract public function authorize_url( array $args ): string;

	/**
	 * Canjea el código y devuelve la identidad verificada.
	 *
	 * @param array{code:string, verifier:string, nonce:string, redirect_uri:string} $args
	 * @return array{sub:string, email:string, email_verified:bool, name:string, given_name:string, family_name:string}|WP_Error
	 */
	abstract public function identity( array $args );

	/** Texto de ayuda para la pantalla de ajustes (HTML limitado). */
	abstract public function setup_help(): string;

	public function label(): string {
		return sprintf( /* translators: %s: proveedor */ __( 'Acceso con %s', 'guia-viajero' ), $this->name() );
	}

	public function id_label(): string {
		return __( 'ID de cliente', 'guia-viajero' );
	}

	public function secret_label(): string {
		return __( 'Secreto del cliente', 'guia-viajero' );
	}

	public function redirect_label(): string {
		return __( 'URI de redireccionamiento autorizado', 'guia-viajero' );
	}

	/** ¿Usa PKCE (S256)? */
	public function uses_pkce(): bool {
		return true;
	}

	/** ¿El correo que entrega el proveedor demuestra que la persona controla esa dirección? */
	public function trusts_email(): bool {
		return true;
	}

	/** @return array{id:string, secret:string} */
	public function setting_keys(): array {
		return array(
			'id'     => $this->id() . '_client_id',
			'secret' => $this->id() . '_secret',
		);
	}

	protected function client_id(): string {
		return (string) Settings::get( $this->setting_keys()['id'] );
	}

	protected function secret(): string {
		return (string) Settings::get( $this->setting_keys()['secret'] );
	}

	public function is_ready(): bool {
		return '1' === (string) Settings::get( $this->id() . '_enabled' ) && '' !== $this->client_id() && '' !== $this->secret();
	}

	/* ------------------------------------------------------------ utilidades HTTP */

	/**
	 * @param array<string, string> $body
	 * @return array<string, mixed>|WP_Error
	 */
	protected function post_json( string $url, array $body ) {
		return $this->decode(
			wp_remote_post(
				$url,
				array(
					'timeout' => 12,
					'headers' => array( 'Accept' => 'application/json' ),
					'body'    => $body,
				)
			)
		);
	}

	/**
	 * @param array<string, string> $headers
	 * @return array<string, mixed>|WP_Error
	 */
	protected function get_json( string $url, array $headers = array() ) {
		return $this->decode(
			wp_remote_get(
				$url,
				array(
					'timeout' => 12,
					'headers' => array( 'Accept' => 'application/json' ) + $headers,
				)
			)
		);
	}

	/**
	 * @param array<string, mixed>|WP_Error $response
	 * @return array<string, mixed>|WP_Error
	 */
	private function decode( $response ) {
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'gv_auth_http', __( 'No pudimos comunicarnos con el proveedor. Inténtalo de nuevo en un momento.', 'guia-viajero' ), $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$detail = is_array( $data ) ? (string) ( $data['error_description'] ?? ( $data['error']['message'] ?? ( is_string( $data['error'] ?? null ) ? $data['error'] : '' ) ) ) : '';
			return new WP_Error( 'gv_auth_http', __( 'El proveedor rechazó el inicio de sesión. Inténtalo de nuevo.', 'guia-viajero' ), $code . ' ' . $detail );
		}
		return $data;
	}

	/**
	 * Decodifica (sin verificar firma) la parte central de un JWT.
	 *
	 * @return array<string, mixed>|null
	 */
	protected static function jwt_payload( string $jwt ): ?array {
		$parts = explode( '.', $jwt );
		if ( 3 !== count( $parts ) ) {
			return null;
		}
		$b64  = strtr( $parts[1], '-_', '+/' );
		$json = base64_decode( str_pad( $b64, (int) ( ceil( strlen( $b64 ) / 4 ) * 4 ), '=' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- formato JWT.
		$data = false === $json ? null : json_decode( $json, true );
		return is_array( $data ) ? $data : null;
	}
}
