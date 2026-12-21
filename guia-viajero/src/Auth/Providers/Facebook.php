<?php
/**
 * Facebook Login (flujo manual con código). Queda listo pero apagado hasta tener App ID y clave secreta.
 *
 * Facebook no garantiza que el correo esté verificado, así que trusts_email() es falso:
 * con Facebook se crean cuentas nuevas, pero nunca se entra a una cuenta existente solo por coincidir el correo.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Facebook extends Provider {

	/** Versión de la Graph API. Revisar al menos una vez al año (cada versión dura unos dos años). */
	public const VERSION = 'v26.0';

	public function id(): string {
		return 'facebook';
	}

	public function name(): string {
		return 'Facebook';
	}

	public function id_label(): string {
		return __( 'Identificador de la app (App ID)', 'guia-viajero' );
	}

	public function secret_label(): string {
		return __( 'Clave secreta de la app', 'guia-viajero' );
	}

	public function redirect_label(): string {
		return __( 'URI de redireccionamiento de OAuth válido', 'guia-viajero' );
	}

	public function uses_pkce(): bool {
		return false;
	}

	public function trusts_email(): bool {
		return false;
	}

	public function setting_keys(): array {
		return array(
			'id'     => 'facebook_app_id',
			'secret' => 'facebook_secret',
		);
	}

	public function setup_help(): string {
		return sprintf(
			/* translators: %s: enlace a Meta for Developers */
			__( 'Pendiente: crea una app de tipo «Consumidor» con el producto <strong>Inicio de sesión con Facebook</strong> en %s, añade la URI de abajo y pega el App ID y la clave secreta. Solo se piden los permisos public_profile y email. Hasta entonces el botón no aparece.', 'guia-viajero' ),
			'<a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">Meta for Developers</a>'
		);
	}

	public function authorize_url( array $args ): string {
		return add_query_arg(
			array(
				'client_id'     => rawurlencode( $this->client_id() ),
				'redirect_uri'  => rawurlencode( $args['redirect_uri'] ),
				'response_type' => 'code',
				'scope'         => rawurlencode( 'public_profile,email' ),
				'state'         => rawurlencode( $args['state'] ),
			),
			'https://www.facebook.com/' . self::VERSION . '/dialog/oauth'
		);
	}

	public function identity( array $args ) {
		$graph = 'https://graph.facebook.com/' . self::VERSION;
		$token = $this->get_json(
			add_query_arg(
				array(
					'client_id'     => rawurlencode( $this->client_id() ),
					'client_secret' => rawurlencode( $this->secret() ),
					'redirect_uri'  => rawurlencode( $args['redirect_uri'] ),
					'code'          => rawurlencode( $args['code'] ),
				),
				$graph . '/oauth/access_token'
			)
		);
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$access = (string) ( $token['access_token'] ?? '' );
		if ( '' === $access ) {
			return new WP_Error( 'gv_auth_token', __( 'Facebook no confirmó tu identidad. Inténtalo de nuevo.', 'guia-viajero' ) );
		}

		$me = $this->get_json(
			add_query_arg(
				array(
					'fields'          => 'id,name,first_name,last_name,email',
					'appsecret_proof' => hash_hmac( 'sha256', $access, $this->secret() ),
				),
				$graph . '/me'
			),
			array( 'Authorization' => 'Bearer ' . $access )
		);
		if ( is_wp_error( $me ) ) {
			return $me;
		}
		if ( '' === (string) ( $me['id'] ?? '' ) ) {
			return new WP_Error( 'gv_auth_token', __( 'Facebook no confirmó tu identidad. Inténtalo de nuevo.', 'guia-viajero' ) );
		}

		return array(
			'sub'            => (string) $me['id'],
			'email'          => sanitize_email( (string) ( $me['email'] ?? '' ) ),
			'email_verified' => false,
			'name'           => sanitize_text_field( (string) ( $me['name'] ?? '' ) ),
			'given_name'     => sanitize_text_field( (string) ( $me['first_name'] ?? '' ) ),
			'family_name'    => sanitize_text_field( (string) ( $me['last_name'] ?? '' ) ),
		);
	}
}
