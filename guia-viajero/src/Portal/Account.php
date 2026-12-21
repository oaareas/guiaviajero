<?php
/**
 * «Mi cuenta» (/mi-negocio/cuenta/): datos personales, correo, contraseña y cuentas conectadas.
 *
 * Reemplaza wp-admin/profile.php para los dueños de negocios, con solo lo que necesitan:
 * - Nombre y apellido.
 * - Correo: el cambio se confirma desde la dirección nueva (enlace de un solo uso, 24 h) y se avisa a la anterior.
 * - Contraseña: pide la actual si la persona la creó; quien entró solo con Google puede crear una.
 *   Al cambiarla se cierran las demás sesiones.
 * - Google/Facebook: conectar y desconectar, sin dejar la cuenta sin forma de entrar.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Portal;

use GuiaViajero\Auth\Settings;
use GuiaViajero\Auth\Social;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Account {

	public const NONCE        = 'gv_account';
	public const PASSWORD_SET = '_gv_password_set';
	private const NEW_EMAIL   = '_gv_new_email';

	private static ?WP_Error $errors = null;

	/** @var array<string, string> */
	private static array $values = array();

	/** Formulario que se envió (perfil, correo o contraseña), para mostrar sus errores. */
	private static string $form = '';

	public static function errors(): WP_Error {
		return self::$errors ?? new WP_Error();
	}

	public static function form(): string {
		return self::$form;
	}

	public static function value( string $key, string $default = '' ): string {
		return self::$values[ $key ] ?? $default;
	}

	/**
	 * ¿Conoce la persona su contraseña? Las cuentas creadas con Google tienen una aleatoria.
	 */
	public static function has_password( WP_User $user ): bool {
		$flag = get_user_meta( $user->ID, self::PASSWORD_SET, true );
		if ( '' !== $flag ) {
			return (bool) $flag;
		}
		// Cuentas anteriores a este módulo o creadas desde el escritorio: se asume que sí.
		$source = (string) get_user_meta( $user->ID, '_gv_signup_source', true );
		return ! in_array( $source, array_keys( Settings::providers() ), true );
	}

	public static function pending_email( WP_User $user ): string {
		$data = get_user_meta( $user->ID, self::NEW_EMAIL, true );
		return is_array( $data ) && ( $data['expires'] ?? 0 ) > time() ? (string) $data['email'] : '';
	}

	/**
	 * Proveedores activos con su estado para esta persona.
	 *
	 * @return array<string, array{name:string, linked:bool, connect:string}>
	 */
	public static function connections( WP_User $user ): array {
		$out = array();
		foreach ( Settings::active_providers() as $id => $provider ) {
			$out[ $id ] = array(
				'name'    => $provider->name(),
				'linked'  => '' !== (string) get_user_meta( $user->ID, Social::meta_key( $id ), true ),
				'connect' => wp_nonce_url( add_query_arg( array( 'action' => 'gv_' . $id, 'link' => '1' ), wp_login_url() ), 'gv_link_' . $id ),
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------ peticiones */

	public static function route(): void {
		$user = wp_get_current_user();

		// Confirmación del correo nuevo (enlace enviado a esa dirección).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- el código de un solo uso cumple el papel del nonce.
		if ( isset( $_GET['confirmar'] ) ) {
			$code = sanitize_text_field( wp_unslash( $_GET['confirmar'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( Portal::account_url( array( 'ok' => self::confirm_email( $user, $code ) ? 'correo' : 'correo_vencido' ) ) );
			exit;
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['gv_account_nonce'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['gv_account_nonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$form  = sanitize_key( wp_unslash( $_POST['gv_form'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::$form   = $form;
		self::$errors = new WP_Error();
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			self::$errors->add( 'nonce', __( 'La página estuvo abierta demasiado tiempo. Vuelve a intentarlo.', 'guia-viajero' ) );
			return;
		}

		switch ( $form ) {
			case 'perfil':
				$ok = self::save_profile( $user );
				break;
			case 'correo':
				$ok = self::save_email( $user );
				break;
			case 'clave':
				$ok = self::save_password( $user );
				break;
			case 'desconectar':
				$ok = self::disconnect( $user );
				break;
			default:
				$ok = '';
		}
		if ( $ok ) {
			wp_safe_redirect( Portal::account_url( array( 'ok' => $ok ) ) );
			exit;
		}
	}

	/* ------------------------------------------------------------ acciones */

	private static function save_profile( WP_User $user ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verificado en route().
		$first = sanitize_text_field( wp_unslash( $_POST['gv_first_name'] ?? '' ) );
		$last  = sanitize_text_field( wp_unslash( $_POST['gv_last_name'] ?? '' ) );
		// phpcs:enable
		self::$values = array( 'first_name' => $first, 'last_name' => $last );
		if ( mb_strlen( $first ) < 2 || mb_strlen( $first ) > 60 ) {
			self::$errors->add( 'first_name', __( 'Escribe tu nombre.', 'guia-viajero' ) );
		}
		if ( mb_strlen( $last ) > 60 ) {
			self::$errors->add( 'last_name', __( 'El apellido puede tener hasta 60 caracteres.', 'guia-viajero' ) );
		}
		if ( self::$errors->has_errors() ) {
			return '';
		}
		$result = wp_update_user(
			array(
				'ID'           => $user->ID,
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => trim( $first . ' ' . $last ),
				'nickname'     => $first,
			)
		);
		if ( is_wp_error( $result ) ) {
			self::$errors->add( 'save', __( 'No pudimos guardar los cambios. Inténtalo de nuevo.', 'guia-viajero' ) );
			return '';
		}
		return 'perfil';
	}

	private static function save_email( WP_User $user ): string {
		$email = sanitize_email( wp_unslash( $_POST['gv_email'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::$values = array( 'email' => $email );
		if ( ! is_email( $email ) ) {
			self::$errors->add( 'email', __( 'Escribe un correo válido, por ejemplo nombre@gmail.com.', 'guia-viajero' ) );
			return '';
		}
		if ( strtolower( $email ) === strtolower( $user->user_email ) ) {
			self::$errors->add( 'email', __( 'Ese ya es el correo de tu cuenta.', 'guia-viajero' ) );
			return '';
		}
		$owner = email_exists( $email );
		if ( $owner && (int) $owner !== $user->ID ) {
			self::$errors->add( 'email', __( 'Ese correo ya está en uso por otra cuenta.', 'guia-viajero' ) );
			return '';
		}

		$code = wp_generate_password( 32, false, false );
		update_user_meta(
			$user->ID,
			self::NEW_EMAIL,
			array(
				'email'   => $email,
				'hash'    => wp_hash_password( $code ),
				'expires' => time() + DAY_IN_SECONDS,
			)
		);
		$link = Portal::account_url( array( 'confirmar' => $code ) );
		/* translators: %s: nombre del sitio */
		$subject = sprintf( __( '[%s] Confirma tu nuevo correo', 'guia-viajero' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$body    = implode(
			"\n",
			array(
				/* translators: %s: nombre */
				sprintf( __( 'Hola, %s:', 'guia-viajero' ), $user->first_name ? $user->first_name : $user->display_name ),
				'',
				__( 'Pediste usar este correo en tu cuenta de Guía Viajero. Para confirmarlo, abre este enlace (vence en 24 horas):', 'guia-viajero' ),
				$link,
				'',
				__( 'Si no fuiste tú, ignora este mensaje: tu cuenta no cambia.', 'guia-viajero' ),
			)
		);
		if ( ! wp_mail( $email, $subject, $body ) ) {
			delete_user_meta( $user->ID, self::NEW_EMAIL );
			self::$errors->add( 'email', __( 'No pudimos enviar el correo de confirmación. Inténtalo más tarde.', 'guia-viajero' ) );
			return '';
		}
		return 'correo_enviado';
	}

	private static function confirm_email( WP_User $user, string $code ): bool {
		$data = get_user_meta( $user->ID, self::NEW_EMAIL, true );
		if ( ! is_array( $data ) || ( $data['expires'] ?? 0 ) < time() || ! wp_check_password( $code, (string) ( $data['hash'] ?? '' ) ) ) {
			return false;
		}
		$email = (string) $data['email'];
		$owner = email_exists( $email );
		if ( $owner && (int) $owner !== $user->ID ) {
			delete_user_meta( $user->ID, self::NEW_EMAIL );
			return false;
		}
		$result = wp_update_user( array( 'ID' => $user->ID, 'user_email' => $email ) );
		delete_user_meta( $user->ID, self::NEW_EMAIL );
		if ( is_wp_error( $result ) ) {
			return false;
		}
		// WordPress avisa del cambio a la dirección anterior (send_email_change_email).
		return true;
	}

	private static function save_password( WP_User $user ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verificado en route(); las contraseñas no se alteran.
		$current = (string) wp_unslash( $_POST['gv_current'] ?? '' );
		$new     = (string) wp_unslash( $_POST['gv_new'] ?? '' );
		$repeat  = (string) wp_unslash( $_POST['gv_repeat'] ?? '' );
		// phpcs:enable
		if ( self::has_password( $user ) && ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			self::$errors->add( 'current', __( 'La contraseña actual no es correcta.', 'guia-viajero' ) );
		}
		if ( strlen( $new ) < 8 ) {
			self::$errors->add( 'new', __( 'La contraseña nueva debe tener al menos 8 caracteres.', 'guia-viajero' ) );
		} elseif ( $new !== $repeat ) {
			self::$errors->add( 'repeat', __( 'Las dos contraseñas no coinciden.', 'guia-viajero' ) );
		}
		if ( self::$errors->has_errors() ) {
			return '';
		}
		// wp_update_user renueva la cookie de esta sesión; las demás sesiones se cierran.
		$result = wp_update_user( array( 'ID' => $user->ID, 'user_pass' => $new ) );
		if ( is_wp_error( $result ) ) {
			self::$errors->add( 'new', __( 'No pudimos cambiar la contraseña. Inténtalo de nuevo.', 'guia-viajero' ) );
			return '';
		}
		update_user_meta( $user->ID, self::PASSWORD_SET, 1 );
		\WP_Session_Tokens::get_instance( $user->ID )->destroy_others( wp_get_session_token() );
		return 'clave';
	}

	private static function disconnect( WP_User $user ): string {
		$id = sanitize_key( wp_unslash( $_POST['gv_provider'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! Settings::provider( $id ) ) {
			return '';
		}
		// Sin contraseña y sin otra cuenta conectada, desconectar dejaría a la persona sin forma de entrar.
		$others = array_filter(
			array_keys( Settings::providers() ),
			static fn( string $p ): bool => $p !== $id && '' !== (string) get_user_meta( $user->ID, Social::meta_key( $p ), true )
		);
		if ( ! self::has_password( $user ) && ! $others ) {
			self::$form = 'conexiones';
			self::$errors->add( 'provider', __( 'Primero crea una contraseña: si desconectas esta cuenta ahora, no tendrías cómo entrar.', 'guia-viajero' ) );
			return '';
		}
		delete_user_meta( $user->ID, Social::meta_key( $id ) );
		return 'desconectado';
	}
}
