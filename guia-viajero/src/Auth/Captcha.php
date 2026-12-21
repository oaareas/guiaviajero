<?php
/**
 * Verificación antibots en Entrar, Registro y Recuperar contraseña: Google reCAPTCHA v2 o Cloudflare Turnstile.
 *
 * - Apagado hasta elegir proveedor y pegar ambas claves (Guía Viajero → Acceso y registro).
 * - La respuesta se valida siempre en el servidor (siteverify), con la IP del visitante y el dominio del sitio.
 * - No afecta «Continuar con Google/Facebook» (otra ruta) ni XML-RPC o la API REST.
 * - Salvaguardas contra quedarse fuera: si la clave secreta es inválida o el proveedor no responde, Entrar sigue
 *   funcionando y se avisa en el escritorio; en Registro y Recuperar contraseña se rechaza el envío (no abren sesión).
 *   Emergencia: define( 'GV_DISABLE_CAPTCHA', true ); en wp-config.php apaga todo.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth;

use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Captcha {

	private const NOTICE = 'gv_captcha_config_error';

	/** Una sola verificación por petición (el token es de un solo uso). */
	private static ?bool $result = null;

	/**
	 * @return array<string, array{name:string, script:string, verify:string, field:string, class:string, keys:string}>
	 */
	public static function providers(): array {
		return array(
			'recaptcha' => array(
				'name'   => 'Google reCAPTCHA v2 («No soy un robot»)',
				'script' => 'https://www.google.com/recaptcha/api.js?hl=es-419',
				'verify' => 'https://www.google.com/recaptcha/api/siteverify',
				'field'  => 'g-recaptcha-response',
				'class'  => 'g-recaptcha',
				'keys'   => 'https://www.google.com/recaptcha/admin/create',
			),
			'turnstile' => array(
				'name'   => 'Cloudflare Turnstile',
				'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js',
				'verify' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
				'field'  => 'cf-turnstile-response',
				'class'  => 'cf-turnstile',
				'keys'   => 'https://dash.cloudflare.com/?to=/:account/turnstile',
			),
		);
	}

	public function register(): void {
		add_action( 'login_enqueue_scripts', array( $this, 'script' ) );
		add_action( 'login_form', array( $this, 'render_login' ) );
		add_action( 'register_form', array( $this, 'render_register' ) );
		add_action( 'lostpassword_form', array( $this, 'render_lost' ) );
		add_filter( 'authenticate', array( $this, 'check_login' ), 30, 3 );
		add_filter( 'registration_errors', array( $this, 'check_register' ), 20 );
		add_action( 'lostpassword_post', array( $this, 'check_lost' ), 10, 1 );
		add_action( 'admin_notices', array( $this, 'config_notice' ) );
	}

	/** Proveedor activo con claves completas, o cadena vacía. */
	public static function provider(): string {
		if ( defined( 'GV_DISABLE_CAPTCHA' ) && GV_DISABLE_CAPTCHA ) {
			return '';
		}
		$id = (string) Settings::get( 'captcha_provider' );
		if ( ! isset( self::providers()[ $id ] ) ) {
			return '';
		}
		return '' !== (string) Settings::get( $id . '_site_key' ) && '' !== (string) Settings::get( $id . '_secret' ) ? $id : '';
	}

	/** ¿Se protege esta pantalla? (login, register, lost) */
	public static function protects( string $where ): bool {
		return '' !== self::provider() && '1' === (string) Settings::get( 'captcha_on_' . $where );
	}

	/* ------------------------------------------------------------ pintar */

	public function script(): void {
		$id = self::provider();
		if ( ! $id ) {
			return;
		}
		$action = self::current_action();
		$where  = array( 'login' => 'login', 'register' => 'register', 'lostpassword' => 'lost', 'retrievepassword' => 'lost' )[ $action ] ?? '';
		if ( ! $where || ! self::protects( $where ) ) {
			return;
		}
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- script del proveedor, sin versión.
		wp_enqueue_script( 'gv-captcha', self::providers()[ $id ]['script'], array(), null, array( 'strategy' => 'async', 'in_footer' => true ) );
	}

	public function render_login(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- la ventana de sesión vencida del escritorio no lleva verificación.
		if ( ! isset( $_REQUEST['interim-login'] ) ) {
			self::widget( 'login' );
		}
	}

	public function render_register(): void {
		self::widget( 'register' );
	}

	public function render_lost(): void {
		self::widget( 'lost' );
	}

	private static function widget( string $where ): void {
		if ( ! self::protects( $where ) ) {
			return;
		}
		$id   = self::provider();
		$prov = self::providers()[ $id ];
		$attr = 'turnstile' === $id ? ' data-language="es" data-theme="light" data-size="flexible"' : ' data-theme="light"';
		echo '<div class="gv-captcha"><div class="' . esc_attr( $prov['class'] ) . '" data-sitekey="' . esc_attr( (string) Settings::get( $id . '_site_key' ) ) . '"' . $attr . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<noscript><p class="gv-help">' . esc_html__( 'Activa JavaScript para completar la verificación.', 'guia-viajero' ) . '</p></noscript></div>';
	}

	/* ------------------------------------------------------------ validar */

	/**
	 * @param WP_User|WP_Error|null $user     Resultado de los filtros anteriores.
	 * @param string                $username Usuario.
	 * @return WP_User|WP_Error|null
	 */
	public function check_login( $user, $username, $password ) {
		// Solo el formulario de wp-login.php (no XML-RPC, REST ni contraseñas de aplicación) y solo si hay datos.
		if ( ! self::is_login_post() || ! self::protects( 'login' ) || '' === (string) $username ) {
			return $user;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['interim-login'] ) ) {
			return $user;
		}
		$ok = self::verify( true );
		if ( ! $ok ) {
			return new WP_Error( 'gv_captcha', self::message() );
		}
		return $user;
	}

	public function check_register( WP_Error $errors ): WP_Error {
		if ( self::protects( 'register' ) && ! self::verify( false ) ) {
			$errors->add( 'gv_captcha', self::message() );
		}
		return $errors;
	}

	/**
	 * @param WP_Error $errors Errores de «Recuperar contraseña».
	 */
	public function check_lost( $errors ): void {
		if ( $errors instanceof WP_Error && self::protects( 'lost' ) && ! self::verify( false ) ) {
			$errors->add( 'gv_captcha', self::message() );
		}
	}

	private static function message(): string {
		return esc_html__( 'Confirma que no eres un robot completando la verificación y vuelve a intentarlo.', 'guia-viajero' );
	}

	/**
	 * Valida la respuesta con el proveedor.
	 *
	 * @param bool $fail_open Si la configuración está rota o el proveedor no responde, deja pasar (solo para Entrar).
	 */
	public static function verify( bool $fail_open ): bool {
		if ( null !== self::$result ) {
			return self::$result;
		}
		$id    = self::provider();
		$prov  = self::providers()[ $id ];
		$token = isset( $_POST[ $prov['field'] ] ) ? sanitize_text_field( wp_unslash( $_POST[ $prov['field'] ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $token || strlen( $token ) > 4096 ) {
			return self::$result = false;
		}

		$response = wp_remote_post(
			$prov['verify'],
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => (string) Settings::get( $id . '_secret' ),
					'response' => $token,
					'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			self::flag( __( 'el proveedor no respondió', 'guia-viajero' ) );
			return self::$result = $fail_open;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();
		$codes = array_map( 'strval', (array) ( $data['error-codes'] ?? array() ) );

		// Clave secreta inválida: es un error de configuración, no del visitante.
		if ( array_intersect( $codes, array( 'invalid-input-secret', 'missing-input-secret' ) ) ) {
			self::flag( __( 'la clave secreta no es válida', 'guia-viajero' ) );
			return self::$result = $fail_open;
		}
		if ( empty( $data['success'] ) ) {
			return self::$result = false;
		}
		// El token debe haberse emitido para este sitio.
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! empty( $data['hostname'] ) && 0 !== strcasecmp( preg_replace( '/^www\./', '', (string) $data['hostname'] ), preg_replace( '/^www\./', '', $host ) ) && 'localhost' !== $host ) {
			return self::$result = false;
		}
		return self::$result = true;
	}

	/* ------------------------------------------------------------ avisos */

	private static function flag( string $reason ): void {
		set_transient( self::NOTICE, $reason, DAY_IN_SECONDS );
	}

	public function config_notice(): void {
		$reason = get_transient( self::NOTICE );
		if ( ! $reason || ! current_user_can( 'manage_gv_settings' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html(
			sprintf(
				/* translators: %s: motivo */
				__( 'Guía Viajero: la verificación antibots no pudo validarse (%s). Revisa las claves en Guía Viajero → Acceso y registro. Mientras tanto, «Entrar» no se bloquea.', 'guia-viajero' ),
				$reason
			)
		) . '</p></div>';
	}

	public static function clear_notice(): void {
		delete_transient( self::NOTICE );
	}

	/* ------------------------------------------------------------ utilidades */

	private static function current_action(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
	}

	private static function is_login_post(): bool {
		global $pagenow;
		return 'wp-login.php' === $pagenow && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['log'] ) && 'login' === self::current_action(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
	}
}
