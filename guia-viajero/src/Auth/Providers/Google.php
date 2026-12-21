<?php
/**
 * Google: OpenID Connect con PKCE (S256), nonce y validación del id_token.
 *
 * El id_token llega por canal servidor-a-servidor (TLS) desde el endpoint de tokens de Google,
 * así que, según OpenID Connect Core 3.1.3.7, basta validar emisor, audiencia, vencimiento y nonce
 * sin verificar la firma con las claves públicas.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Google extends Provider {

	private const AUTH  = 'https://accounts.google.com/o/oauth2/v2/auth';
	private const TOKEN = 'https://oauth2.googleapis.com/token';

	public function id(): string {
		return 'google';
	}

	public function name(): string {
		return 'Google';
	}

	public function setup_help(): string {
		return sprintf(
			/* translators: %s: enlace a Google Cloud */
			__( 'Crea un «ID de cliente de OAuth» de tipo <strong>Aplicación web</strong> en %s y pega aquí el ID y el secreto. Solo se piden nombre y correo (permisos openid, email y profile).', 'guia-viajero' ),
			'<a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener">Google Cloud → Google Auth Platform → Clientes</a>'
		);
	}

	public function authorize_url( array $args ): string {
		return add_query_arg(
			array(
				'client_id'             => rawurlencode( $this->client_id() ),
				'redirect_uri'          => rawurlencode( $args['redirect_uri'] ),
				'response_type'         => 'code',
				'scope'                 => rawurlencode( 'openid email profile' ),
				'state'                 => rawurlencode( $args['state'] ),
				'nonce'                 => rawurlencode( $args['nonce'] ),
				'code_challenge'        => rawurlencode( $args['challenge'] ),
				'code_challenge_method' => 'S256',
				'prompt'                => 'select_account',
				'access_type'           => 'online',
			),
			self::AUTH
		);
	}

	public function identity( array $args ) {
		$token = $this->post_json(
			self::TOKEN,
			array(
				'code'          => $args['code'],
				'client_id'     => $this->client_id(),
				'client_secret' => $this->secret(),
				'redirect_uri'  => $args['redirect_uri'],
				'grant_type'    => 'authorization_code',
				'code_verifier' => $args['verifier'],
			)
		);
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$claims = self::jwt_payload( (string) ( $token['id_token'] ?? '' ) );
		$fail   = new WP_Error( 'gv_auth_token', __( 'Google no confirmó tu identidad. Inténtalo de nuevo.', 'guia-viajero' ) );
		if ( ! $claims ) {
			return $fail;
		}

		$aud = $claims['aud'] ?? '';
		$aud = is_array( $aud ) ? $aud : array( $aud );
		$ok  = in_array( (string) ( $claims['iss'] ?? '' ), array( 'https://accounts.google.com', 'accounts.google.com' ), true )
			&& in_array( $this->client_id(), $aud, true )
			&& (int) ( $claims['exp'] ?? 0 ) > time() - 60
			&& hash_equals( $args['nonce'], (string) ( $claims['nonce'] ?? '' ) )
			&& '' !== (string) ( $claims['sub'] ?? '' );
		if ( ! $ok ) {
			return $fail;
		}

		return array(
			'sub'            => (string) $claims['sub'],
			'email'          => sanitize_email( (string) ( $claims['email'] ?? '' ) ),
			'email_verified' => true === ( $claims['email_verified'] ?? false ) || 'true' === ( $claims['email_verified'] ?? '' ),
			'name'           => sanitize_text_field( (string) ( $claims['name'] ?? '' ) ),
			'given_name'     => sanitize_text_field( (string) ( $claims['given_name'] ?? '' ) ),
			'family_name'    => sanitize_text_field( (string) ( $claims['family_name'] ?? '' ) ),
		);
	}
}
