<?php
/**
 * Inicio de sesión y registro con proveedores sociales.
 *
 * Ruta única por proveedor dentro de wp-login.php (que ninguna caché guarda):
 *   wp-login.php?action=gv_google   → sin «code»: inicia; con «code» o «error»: vuelve del proveedor.
 *
 * Defensas: state aleatorio de un solo uso guardado en el servidor (transitorio de 10 min) y atado al navegador
 * con una cookie HttpOnly (evita CSRF de inicio de sesión); PKCE S256 y nonce en Google; redirección final
 * validada contra el propio dominio; las cuentas con permisos de edición no se abren solo por coincidir el correo.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth;

use GuiaViajero\Auth\Providers\Provider;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Social {

	private const TTL    = 600;
	private const COOKIE = 'gv_oauth';

	public function register(): void {
		foreach ( array_keys( Settings::providers() ) as $id ) {
			add_action( 'login_form_gv_' . $id, fn() => $this->handle( $id ) );
		}
		add_action( 'show_user_profile', array( $this, 'profile_section' ) );
		add_action( 'personal_options_update', array( $this, 'profile_save' ) );
	}

	public static function meta_key( string $provider ): string {
		return '_gv_' . $provider . '_sub';
	}

	/**
	 * Enlace que inicia el acceso con un proveedor.
	 */
	public static function start_url( string $provider, string $redirect_to = '', string $intent = 'login' ): string {
		$args = array( 'action' => 'gv_' . $provider );
		if ( $redirect_to ) {
			$args['redirect_to'] = rawurlencode( $redirect_to );
		}
		if ( 'register' === $intent ) {
			$args['intent'] = 'register';
		}
		return add_query_arg( $args, wp_login_url() );
	}

	/* ------------------------------------------------------------ flujo */

	private function handle( string $id ): void {
		nocache_headers();
		$provider = Settings::provider( $id );
		if ( ! $provider || ! $provider->is_ready() ) {
			self::fail( 'unavailable' );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- el «state» de un solo uso cumple el papel del nonce.
		if ( isset( $_GET['code'] ) || isset( $_GET['error'] ) ) {
			$this->callback( $provider );
		}
		// phpcs:enable
		$this->start( $provider );
	}

	private function start( Provider $provider ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$mode = 'login';
		if ( is_user_logged_in() ) {
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( ! empty( $_GET['link'] ) && wp_verify_nonce( $nonce, 'gv_link_' . $provider->id() ) ) {
				$mode = 'link';
			} else {
				wp_safe_redirect( Owners::landing_url( wp_get_current_user() ) );
				exit;
			}
		}
		$redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';
		$intent   = isset( $_GET['intent'] ) && 'register' === $_GET['intent'] ? 'register' : 'login';
		// phpcs:enable

		$state    = self::random( 40 );
		$verifier = self::random( 64 );
		$nonce    = self::random( 32 );
		$binding  = self::random( 32 );

		set_transient(
			self::key( $state ),
			array(
				'provider' => $provider->id(),
				'verifier' => $verifier,
				'nonce'    => $nonce,
				'redirect' => $redirect,
				'intent'   => $intent,
				'mode'     => $mode,
				'user'     => get_current_user_id(),
				'binding'  => hash( 'sha256', $binding ),
			),
			self::TTL
		);
		self::cookie( $binding, time() + self::TTL );

		$url = $provider->authorize_url(
			array(
				'state'        => $state,
				'nonce'        => $nonce,
				'challenge'    => rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE.
				'redirect_uri' => Settings::redirect_uri( $provider->id() ),
			)
		);
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- destino fijo del proveedor.
		exit;
	}

	private function callback( Provider $provider ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$flow  = '' !== $state ? get_transient( self::key( $state ) ) : false;
		if ( '' !== $state ) {
			delete_transient( self::key( $state ) ); // Un solo uso.
		}
		$binding = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		self::cookie( '', time() - YEAR_IN_SECONDS );

		if ( ! is_array( $flow ) || $flow['provider'] !== $provider->id() || '' === $binding || ! hash_equals( (string) $flow['binding'], hash( 'sha256', $binding ) ) ) {
			self::fail( 'state' );
		}
		if ( isset( $_GET['error'] ) ) {
			self::fail( 'cancelled', $flow['intent'] );
		}
		$code = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		// phpcs:enable

		$identity = $provider->identity(
			array(
				'code'         => $code,
				'verifier'     => (string) $flow['verifier'],
				'nonce'        => (string) $flow['nonce'],
				'redirect_uri' => Settings::redirect_uri( $provider->id() ),
			)
		);
		if ( is_wp_error( $identity ) ) {
			self::log( $provider, $identity );
			self::fail( 'provider', $flow['intent'] );
		}

		if ( 'link' === $flow['mode'] ) {
			$this->link( $provider, $identity, (int) $flow['user'] );
		}

		$user = $this->resolve( $provider, $identity );
		if ( is_wp_error( $user ) ) {
			self::fail( $user->get_error_code(), $flow['intent'] );
		}
		self::sign_in( $user, (string) $flow['redirect'] );
	}

	/**
	 * Cuenta de WordPress que corresponde a la identidad, o una nueva si el registro está abierto.
	 *
	 * @param array<string, mixed> $identity
	 * @return WP_User|WP_Error
	 */
	private function resolve( Provider $provider, array $identity ) {
		$key    = self::meta_key( $provider->id() );
		$linked = get_users( array( 'meta_key' => $key, 'meta_value' => $identity['sub'], 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $linked ) {
			return $linked[0];
		}

		$email = (string) $identity['email'];
		$found = $email ? get_user_by( 'email', $email ) : false;
		if ( $found ) {
			if ( ! $provider->trusts_email() || empty( $identity['email_verified'] ) ) {
				return new WP_Error( 'email_taken' );
			}
			if ( self::is_privileged( $found ) ) {
				return new WP_Error( 'privileged' );
			}
			update_user_meta( $found->ID, $key, $identity['sub'] );
			return $found;
		}

		if ( ! Settings::registration_open() ) {
			return new WP_Error( 'closed' );
		}
		if ( '' === $email || ( $provider->trusts_email() && empty( $identity['email_verified'] ) ) ) {
			return new WP_Error( 'no_email' );
		}

		$user_id = Owners::create(
			array(
				'email'       => $email,
				'name'        => (string) $identity['name'],
				'given_name'  => (string) $identity['given_name'],
				'family_name' => (string) $identity['family_name'],
				'source'      => $provider->id(),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new WP_Error( 'create' );
		}
		update_user_meta( $user_id, $key, $identity['sub'] );
		return get_user_by( 'id', $user_id );
	}

	/**
	 * Conecta el proveedor a la cuenta con la sesión abierta (desde «Perfil»).
	 *
	 * @param array<string, mixed> $identity
	 */
	private function link( Provider $provider, array $identity, int $user_id ): void {
		$back = Owners::is_owner() ? \GuiaViajero\Portal\Portal::account_url() : admin_url( 'profile.php' );
		if ( ! $user_id || get_current_user_id() !== $user_id ) {
			wp_safe_redirect( add_query_arg( 'gv_auth', 'link_failed', $back ) );
			exit;
		}
		$key   = self::meta_key( $provider->id() );
		$other = get_users( array( 'meta_key' => $key, 'meta_value' => $identity['sub'], 'number' => 1, 'fields' => 'ID', 'exclude' => array( $user_id ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $other ) {
			wp_safe_redirect( add_query_arg( 'gv_auth', 'linked_other', $back ) );
			exit;
		}
		update_user_meta( $user_id, $key, $identity['sub'] );
		wp_safe_redirect( add_query_arg( 'gv_auth', 'linked', $back ) );
		exit;
	}

	public static function sign_in( WP_User $user, string $redirect = '' ): void {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- acción de WordPress.
		$target = $redirect ? $redirect : Owners::landing_url( $user );
		/** Filtro estándar: otros plugins pueden ajustar el destino. */
		$target = apply_filters( 'login_redirect', $target, $redirect, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		wp_safe_redirect( $target ? $target : Owners::landing_url( $user ) );
		exit;
	}

	/**
	 * Cuentas que pueden publicar o administrar: solo entran con proveedor si lo conectaron ellas mismas.
	 */
	public static function is_privileged( WP_User $user ): bool {
		return user_can( $user, 'edit_posts' ) || user_can( $user, 'edit_establecimientos' ) || user_can( $user, 'manage_options' );
	}

	/* ------------------------------------------------------------ perfil */

	public function profile_section( WP_User $user ): void {
		$providers = Settings::active_providers();
		if ( ! $providers ) {
			return;
		}
		echo '<h2 id="gv-acceso">' . esc_html__( 'Acceso con otras cuentas', 'guia-viajero' ) . '</h2>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['gv_auth'] ) ? sanitize_key( $_GET['gv_auth'] ) : '';
		$notes  = array(
			'linked'       => __( 'Cuenta conectada. Ya puedes entrar con ella.', 'guia-viajero' ),
			'linked_other' => __( 'Esa cuenta ya está conectada a otro usuario de Guía Viajero.', 'guia-viajero' ),
			'link_failed'  => __( 'No se pudo conectar la cuenta. Vuelve a intentarlo.', 'guia-viajero' ),
		);
		if ( isset( $notes[ $status ] ) ) {
			echo '<div class="notice ' . ( 'linked' === $status ? 'notice-success' : 'notice-error' ) . ' inline"><p>' . esc_html( $notes[ $status ] ) . '</p></div>';
		}
		echo '<table class="form-table" role="presentation">';
		foreach ( $providers as $id => $provider ) {
			$linked = '' !== (string) get_user_meta( $user->ID, self::meta_key( $id ), true );
			echo '<tr><th scope="row">' . esc_html( $provider->name() ) . '</th><td>';
			if ( $linked ) {
				echo '<p>' . esc_html__( 'Conectada.', 'guia-viajero' ) . '</p>';
				echo '<label><input type="checkbox" name="gv_unlink[]" value="' . esc_attr( $id ) . '"> ' . esc_html__( 'Desconectar al guardar', 'guia-viajero' ) . '</label>';
			} else {
				$url = wp_nonce_url( add_query_arg( array( 'action' => 'gv_' . $id, 'link' => '1' ), wp_login_url() ), 'gv_link_' . $id );
				echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( sprintf( /* translators: %s: proveedor */ __( 'Conectar con %s', 'guia-viajero' ), $provider->name() ) ) . '</a>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}

	public function profile_save( int $user_id ): void {
		// La pantalla de perfil ya verificó su nonce («update-user_{id}») antes de esta acción.
		if ( get_current_user_id() !== $user_id || empty( $_POST['gv_unlink'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		check_admin_referer( 'update-user_' . $user_id );
		foreach ( (array) wp_unslash( $_POST['gv_unlink'] ) as $id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$id = sanitize_key( (string) $id );
			if ( Settings::provider( $id ) ) {
				delete_user_meta( $user_id, self::meta_key( $id ) );
			}
		}
	}

	/* ------------------------------------------------------------ utilidades */

	/**
	 * @return never
	 */
	private static function fail( string $code, string $intent = 'login' ): void {
		$args = array( 'gv_error' => $code );
		if ( 'register' === $intent ) {
			$args['action'] = 'register';
		}
		wp_safe_redirect( add_query_arg( $args, wp_login_url() ) );
		exit;
	}

	private static function key( string $state ): string {
		return 'gv_oauth_' . substr( hash( 'sha256', $state ), 0, 40 );
	}

	private static function random( int $length ): string {
		$chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
		$out   = '';
		$max   = strlen( $chars ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$out .= $chars[ random_int( 0, $max ) ];
		}
		return $out;
	}

	private static function cookie( string $value, int $expires ): void {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::COOKIE,
			$value,
			array(
				'expires'  => $expires,
				'path'     => SITECOOKIEPATH ? SITECOOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	private static function log( Provider $provider, WP_Error $error ): void {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( 'Guía Viajero acceso ' . $provider->id() . ': ' . $error->get_error_code() . ' ' . wp_json_encode( $error->get_error_data() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
