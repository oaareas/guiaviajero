<?php
/**
 * Cuentas de dueños de negocios: rol «Propietario de negocio», creación y límites de acceso.
 *
 * El rol solo tiene «read»: no ve el escritorio de WordPress (se le lleva a «Mi negocio»)
 * ni la barra de administración. Sus solicitudes quedan «pendientes» hasta que un gestor las publique.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth;

use GuiaViajero\Portal\Portal;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Owners {

	public const ROLE = 'gv_propietario';

	public function register(): void {
		add_action( 'admin_init', array( $this, 'keep_out_of_admin' ), 1 );
		add_filter( 'show_admin_bar', array( $this, 'admin_bar' ) );
		add_filter( 'login_redirect', array( $this, 'login_redirect' ), 20, 3 );
	}

	public static function install_role(): void {
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, __( 'Propietario de negocio', 'guia-viajero' ), array( 'read' => true ) );
		}
	}

	public static function is_owner( ?WP_User $user = null ): bool {
		$user = $user ?? wp_get_current_user();
		return $user instanceof WP_User && $user->exists() && in_array( self::ROLE, (array) $user->roles, true ) && ! Social::is_privileged( $user );
	}

	/**
	 * A dónde va cada quien después de entrar.
	 */
	public static function landing_url( WP_User $user ): string {
		if ( self::is_owner( $user ) || ! Social::is_privileged( $user ) ) {
			return Portal::url();
		}
		return admin_url();
	}

	/**
	 * Crea una cuenta de propietario. El usuario se deriva del correo; la contraseña puede ser aleatoria (acceso social).
	 *
	 * @param array{email:string, name?:string, given_name?:string, family_name?:string, password?:string, source?:string} $data
	 * @return int|WP_Error
	 */
	public static function create( array $data ) {
		$email = sanitize_email( $data['email'] );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'El correo no es válido.', 'guia-viajero' ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'email_exists', __( 'Ya hay una cuenta con ese correo.', 'guia-viajero' ) );
		}

		$name  = trim( (string) ( $data['name'] ?? '' ) );
		$given = trim( (string) ( $data['given_name'] ?? '' ) );
		$fam   = trim( (string) ( $data['family_name'] ?? '' ) );
		if ( '' === $given && '' !== $name ) {
			$parts = preg_split( '/\s+/', $name, 2 );
			$given = (string) ( $parts[0] ?? '' );
			$fam   = '' === $fam ? (string) ( $parts[1] ?? '' ) : $fam;
		}

		$user_id = wp_insert_user(
			array(
				'user_login'           => self::unique_login( $email ),
				'user_email'           => $email,
				'user_pass'            => (string) ( $data['password'] ?? '' ) !== '' ? (string) $data['password'] : wp_generate_password( 32, true, true ),
				'display_name'         => '' !== $name ? $name : strstr( $email, '@', true ),
				'first_name'           => $given,
				'last_name'            => $fam,
				'role'                 => self::ROLE,
				'show_admin_bar_front' => 'false',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
		update_user_meta( $user_id, '_gv_signup_source', sanitize_key( (string) ( $data['source'] ?? 'form' ) ) );
		update_user_meta( $user_id, \GuiaViajero\Portal\Account::PASSWORD_SET, '' !== (string) ( $data['password'] ?? '' ) ? 1 : 0 );
		update_user_meta( $user_id, '_gv_signup_date', gmdate( 'c' ) );

		/** Aviso al administrador (WordPress) y punto de extensión propio. */
		wp_new_user_notification( $user_id, null, 'admin' );
		do_action( 'gv_owner_registered', $user_id, $data['source'] ?? 'form' );
		return (int) $user_id;
	}

	private static function unique_login( string $email ): string {
		$base = sanitize_user( strtolower( (string) strstr( $email, '@', true ) ), true );
		$base = substr( '' !== $base ? $base : 'negocio', 0, 50 );
		$login = $base;
		$i     = 2;
		while ( username_exists( $login ) ) {
			$login = $base . $i;
			++$i;
		}
		return $login;
	}

	/* ------------------------------------------------------------ límites */

	public function keep_out_of_admin(): void {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ! self::is_owner() ) {
			return;
		}
		global $pagenow;
		if ( 'admin-post.php' === $pagenow ) {
			return;
		}
		// Su perfil vive en «Mi cuenta», con la marca y solo lo necesario.
		wp_safe_redirect( 'profile.php' === $pagenow ? Portal::account_url() : Portal::url() );
		exit;
	}

	public function admin_bar( bool $show ): bool {
		return self::is_owner() ? false : $show;
	}

	/**
	 * @param string           $redirect_to Destino calculado.
	 * @param string           $requested   Destino pedido.
	 * @param WP_User|WP_Error $user        Usuario.
	 */
	public function login_redirect( $redirect_to, $requested, $user ): string {
		if ( ! $user instanceof WP_User || ! self::is_owner( $user ) ) {
			return (string) $redirect_to;
		}
		// Un destino del sitio que no sea el escritorio se respeta (por ejemplo, volver a una ficha).
		$requested = (string) $requested;
		if ( $requested && ! str_contains( $requested, '/wp-admin' ) ) {
			return $requested;
		}
		return Portal::url();
	}
}
