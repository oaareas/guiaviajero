<?php
/**
 * Ajustes de acceso y registro: proveedores sociales (Google, Facebook) y registro de negocios.
 *
 * Opción gv_auth, sin autocarga porque guarda secretos. Los secretos no se vuelven a mostrar:
 * un campo vacío conserva el guardado y una casilla aparte lo borra (mismo criterio que el token de Meta).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth;

use GuiaViajero\Auth\Providers\Facebook;
use GuiaViajero\Auth\Providers\Google;
use GuiaViajero\Auth\Providers\Provider;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'gv_auth';
	public const GROUP  = 'gv_auth_group';
	public const PAGE   = 'gv-acceso';

	/** @var array<string, mixed>|null */
	private static ?array $cache = null;

	public function register(): void {
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_filter( 'option_page_capability_' . self::GROUP, static fn(): string => 'manage_gv_settings' );
		add_action( 'admin_menu', array( $this, 'menu' ), 21 );
	}

	/** @return array<string, mixed> */
	public static function defaults(): array {
		return array(
			'google_enabled'    => '0',
			'google_client_id'  => '',
			'google_secret'     => '',
			'facebook_enabled'  => '0',
			'facebook_app_id'   => '',
			'facebook_secret'   => '',
			'notify_email'      => '',
			'terms_url'         => '',
			'privacy_url'       => '',
			'max_pending'       => 3,
			'captcha_provider'   => 'none',
			'recaptcha_site_key' => '',
			'recaptcha_secret'   => '',
			'turnstile_site_key' => '',
			'turnstile_secret'   => '',
			'captcha_on_login'   => '0',
			'captcha_on_register' => '1',
			'captcha_on_lost'    => '1',
		);
	}

	/** @return array<string, mixed> */
	public static function all(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * @return mixed
	 */
	public static function get( string $key ) {
		return self::all()[ $key ] ?? null;
	}

	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * ¿Está abierto el registro público? Es el ajuste de WordPress «Cualquiera puede registrarse».
	 */
	public static function registration_open(): bool {
		return (bool) get_option( 'users_can_register' );
	}

	/**
	 * Proveedores conocidos, activos o no.
	 *
	 * @return array<string, Provider>
	 */
	public static function providers(): array {
		static $providers = null;
		if ( null === $providers ) {
			$providers = array(
				'google'   => new Google(),
				'facebook' => new Facebook(),
			);
			/**
			 * Permite añadir proveedores (deben extender Provider).
			 *
			 * @param array<string, Provider> $providers
			 */
			$providers = array_filter(
				(array) apply_filters( 'gv_auth_providers', $providers ),
				static fn( $p ): bool => $p instanceof Provider
			);
		}
		return $providers;
	}

	/**
	 * Proveedores listos para mostrarse: activados y con credenciales.
	 *
	 * @return array<string, Provider>
	 */
	public static function active_providers(): array {
		return array_filter( self::providers(), static fn( Provider $p ): bool => $p->is_ready() );
	}

	public static function provider( string $id ): ?Provider {
		$providers = self::providers();
		return $providers[ $id ] ?? null;
	}

	/**
	 * Dirección de retorno que hay que registrar en la consola del proveedor.
	 */
	public static function redirect_uri( string $provider ): string {
		return add_query_arg( 'action', 'gv_' . $provider, wp_login_url() );
	}

	/* ------------------------------------------------------------ Ajustes */

	public function settings(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * @param mixed $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$old   = self::all();
		$out   = self::defaults();

		$out['google_enabled']   = empty( $input['google_enabled'] ) ? '0' : '1';
		$out['google_client_id'] = preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) ( $input['google_client_id'] ?? '' ) );
		$out['facebook_enabled'] = empty( $input['facebook_enabled'] ) ? '0' : '1';
		$out['facebook_app_id']  = preg_replace( '/\D+/', '', (string) ( $input['facebook_app_id'] ?? '' ) );

		$provider                = (string) ( $input['captcha_provider'] ?? 'none' );
		$out['captcha_provider'] = isset( Captcha::providers()[ $provider ] ) ? $provider : 'none';
		foreach ( array_keys( Captcha::providers() ) as $cp ) {
			$out[ $cp . '_site_key' ] = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $input[ $cp . '_site_key' ] ?? '' ) );
		}
		foreach ( array( 'login', 'register', 'lost' ) as $where ) {
			$out[ 'captcha_on_' . $where ] = empty( $input[ 'captcha_on_' . $where ] ) ? '0' : '1';
		}
		Captcha::clear_notice();

		foreach ( array( 'google_secret', 'facebook_secret', 'recaptcha_secret', 'turnstile_secret' ) as $key ) {
			$value = trim( sanitize_text_field( (string) ( $input[ $key ] ?? '' ) ) );
			if ( ! empty( $input[ $key . '_clear' ] ) ) {
				$out[ $key ] = '';
			} else {
				$out[ $key ] = '' !== $value ? $value : (string) $old[ $key ];
			}
		}

		$out['notify_email'] = sanitize_email( (string) ( $input['notify_email'] ?? '' ) );
		$out['terms_url']    = esc_url_raw( trim( (string) ( $input['terms_url'] ?? '' ) ), array( 'http', 'https' ) );
		$out['privacy_url']  = esc_url_raw( trim( (string) ( $input['privacy_url'] ?? '' ) ), array( 'http', 'https' ) );
		$out['max_pending']  = max( 1, min( 20, absint( $input['max_pending'] ?? 3 ) ) );

		// «Cualquiera puede registrarse» vive en WordPress; aquí solo se cambia desde una casilla con permiso.
		if ( current_user_can( 'manage_options' ) ) {
			update_option( 'users_can_register', empty( $input['registration'] ) ? 0 : 1 );
		}

		// Un proveedor activado sin credenciales se queda apagado, con aviso.
		foreach ( array( 'google' => array( 'google_client_id', 'google_secret' ), 'facebook' => array( 'facebook_app_id', 'facebook_secret' ) ) as $id => $keys ) {
			if ( '1' === $out[ $id . '_enabled' ] && ( '' === $out[ $keys[0] ] || '' === $out[ $keys[1] ] ) ) {
				$out[ $id . '_enabled' ] = '0';
				add_settings_error( self::OPTION, $id . '-incomplete', sprintf( /* translators: %s: Google o Facebook */ __( 'No se activó el acceso con %s: faltan el identificador o la clave secreta.', 'guia-viajero' ), 'google' === $id ? 'Google' : 'Facebook' ) );
			}
		}

		if ( 'none' !== $out['captcha_provider'] && ( '' === $out[ $out['captcha_provider'] . '_site_key' ] || '' === $out[ $out['captcha_provider'] . '_secret' ] ) ) {
			add_settings_error( self::OPTION, 'captcha-incomplete', __( 'La verificación antibots queda apagada hasta que pegues la clave del sitio y la clave secreta del proveedor elegido.', 'guia-viajero' ), 'warning' );
		}

		self::flush();
		return $out;
	}

	public function menu(): void {
		add_submenu_page(
			\GuiaViajero\Admin\Menu::SLUG,
			__( 'Acceso y registro', 'guia-viajero' ),
			__( 'Acceso y registro', 'guia-viajero' ),
			'manage_gv_settings',
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	/* ------------------------------------------------------------ Pantalla */

	public static function render(): void {
		if ( ! current_user_can( 'manage_gv_settings' ) ) {
			wp_die( esc_html__( 'No tienes permiso para ver esta página.', 'guia-viajero' ) );
		}
		$o   = self::OPTION;
		$v   = self::all();
		$reg = self::registration_open();

		echo '<div class="wrap gv-wrap"><h1>' . esc_html__( 'Acceso y registro', 'guia-viajero' ) . '</h1>';
		echo '<p class="gv-lead">' . esc_html__( 'Cómo entran y se registran los dueños de negocios: correo y contraseña, Google o Facebook. Las cuentas nuevas reciben el rol «Propietario de negocio», que no entra al escritorio de WordPress: solo a su página «Mi negocio».', 'guia-viajero' ) . '</p>';
		settings_errors( $o );
		echo '<form method="post" action="options.php">';
		settings_fields( self::GROUP );

		/* Registro */
		echo '<h2>' . esc_html__( 'Registro de negocios', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row">' . esc_html__( 'Registro público', 'guia-viajero' ) . '</th><td>';
		if ( current_user_can( 'manage_options' ) ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $o ) . '[registration]" value="1" ' . checked( $reg, true, false ) . ' aria-describedby="gv-reg-help"> ' . esc_html__( 'Permitir que los dueños de negocios creen su cuenta', 'guia-viajero' ) . '</label>';
		} else {
			echo esc_html( $reg ? __( 'Abierto', 'guia-viajero' ) : __( 'Cerrado', 'guia-viajero' ) );
			echo '<input type="hidden" name="' . esc_attr( $o ) . '[registration]" value="' . ( $reg ? '1' : '' ) . '">';
		}
		echo '<p class="description" id="gv-reg-help">' . esc_html__( 'Es el mismo ajuste que «Cualquiera puede registrarse» de Ajustes → Generales. Cerrado, nadie puede crear cuentas (tampoco con Google o Facebook); quienes ya tienen cuenta siguen entrando.', 'guia-viajero' ) . '</p></td></tr>';
		self::input( 'notify_email', __( 'Avisar de negocios nuevos a', 'guia-viajero' ), 'email', $v, __( 'Vacío: el correo del administrador del sitio.', 'guia-viajero' ), (string) get_option( 'admin_email' ) );
		self::input( 'max_pending', __( 'Negocios en revisión por cuenta', 'guia-viajero' ), 'number', $v, __( 'Límite de solicitudes pendientes a la vez, para frenar abusos.', 'guia-viajero' ) );
		self::input( 'terms_url', __( 'Página de términos y condiciones', 'guia-viajero' ), 'url', $v, __( 'Se enlaza en el formulario de registro. Recomendado antes de abrir el registro.', 'guia-viajero' ), 'https://' );
		self::input( 'privacy_url', __( 'Política de tratamiento de datos', 'guia-viajero' ), 'url', $v, __( 'Exigida por la Ley 1581 de 2012 (Habeas Data). Vacío usa la página de privacidad de WordPress, si existe.', 'guia-viajero' ), 'https://' );
		echo '</table>';

		/* Antibots */
		echo '<h2>' . esc_html__( 'Verificación antibots', 'guia-viajero' ) . '</h2>';
		echo '<p>' . esc_html__( 'Frena registros falsos y ataques de contraseña. Se valida en el servidor y no afecta «Continuar con Google». Queda apagada hasta que pegues las dos claves del proveedor elegido.', 'guia-viajero' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tr><th scope="row">' . esc_html__( 'Proveedor', 'guia-viajero' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'Proveedor', 'guia-viajero' ) . '</legend>';
		echo '<label><input type="radio" name="' . esc_attr( $o ) . '[captcha_provider]" value="none" ' . checked( 'none', (string) $v['captcha_provider'], false ) . '> ' . esc_html__( 'Ninguno', 'guia-viajero' ) . '</label><br>';
		foreach ( Captcha::providers() as $cid => $cp ) {
			echo '<label><input type="radio" name="' . esc_attr( $o ) . '[captcha_provider]" value="' . esc_attr( $cid ) . '" ' . checked( $cid, (string) $v['captcha_provider'], false ) . '> ' . esc_html( $cp['name'] ) . '</label><br>';
		}
		$active = Captcha::provider();
		echo '<p class="description">' . esc_html( $active ? sprintf( /* translators: %s: proveedor */ __( 'Activo: %s.', 'guia-viajero' ), Captcha::providers()[ $active ]['name'] ) : __( 'Estado: apagado.', 'guia-viajero' ) ) . '</p>';
		echo '</fieldset></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Dónde se pide', 'guia-viajero' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'Dónde se pide', 'guia-viajero' ) . '</legend>';
		foreach ( array( 'register' => __( 'Registro de negocios', 'guia-viajero' ), 'lost' => __( 'Recuperar contraseña', 'guia-viajero' ), 'login' => __( 'Entrar', 'guia-viajero' ) ) as $where => $label ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $o . '[captcha_on_' . $where . ']' ) . '" value="1" ' . checked( '1', (string) $v[ 'captcha_on_' . $where ], false ) . '> ' . esc_html( $label ) . '</label><br>';
		}
		echo '<p class="description">' . esc_html__( 'Activa «Entrar» solo después de comprobar en una ventana privada que la verificación aparece y deja registrarse: si la clave del sitio no corresponde al dominio, nadie podría entrar. Si te quedas fuera, añade define( \'GV_DISABLE_CAPTCHA\', true ); a wp-config.php.', 'guia-viajero' ) . '</p></fieldset></td></tr></table>';
		foreach ( Captcha::providers() as $cid => $cp ) {
			echo '<h3>' . esc_html( $cp['name'] ) . '</h3><p>';
			printf(
				/* translators: 1: enlace a la consola del proveedor, 2: dominio */
				esc_html__( 'Crea las claves en %1$s para el dominio %2$s y pégalas aquí.', 'guia-viajero' ),
				'<a href="' . esc_url( $cp['keys'] ) . '" target="_blank" rel="noopener">' . esc_html( 'recaptcha' === $cid ? 'Google reCAPTCHA (tipo «Desafío v2 – casilla No soy un robot»)' : 'Cloudflare → Turnstile (modo «Gestionado»)' ) . '</a>',
				'<code>' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</code>'
			);
			echo '</p><table class="form-table" role="presentation">';
			self::input( $cid . '_site_key', __( 'Clave del sitio', 'guia-viajero' ), 'text', $v );
			$has = '' !== (string) $v[ $cid . '_secret' ];
			self::input( $cid . '_secret', __( 'Clave secreta', 'guia-viajero' ), 'password', $v, $has ? __( 'Hay una clave guardada. Déjalo vacío para conservarla.', 'guia-viajero' ) : __( 'No se vuelve a mostrar después de guardarla.', 'guia-viajero' ) );
			if ( $has ) {
				echo '<tr><th scope="row">' . esc_html__( 'Borrar clave', 'guia-viajero' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $o . '[' . $cid . '_secret_clear]' ) . '" value="1"> ' . esc_html__( 'Eliminar la clave guardada', 'guia-viajero' ) . '</label></td></tr>';
			}
			echo '</table>';
		}

		/* Proveedores */
		foreach ( self::providers() as $id => $provider ) {
			$uri = self::redirect_uri( $id );
			echo '<h2>' . esc_html( $provider->label() ) . '</h2>';
			echo '<p>' . wp_kses( $provider->setup_help(), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'strong' => array(), 'code' => array() ) ) . '</p>';
			echo '<table class="form-table" role="presentation">';
			echo '<tr><th scope="row"><label for="gv-uri-' . esc_attr( $id ) . '">' . esc_html( $provider->redirect_label() ) . '</label></th><td><input type="text" readonly class="large-text code" id="gv-uri-' . esc_attr( $id ) . '" value="' . esc_attr( $uri ) . '"><p class="description">' . esc_html__( 'Cópiala tal cual en la consola del proveedor.', 'guia-viajero' ) . '</p></td></tr>';

			$k = $provider->setting_keys();
			echo '<tr><th scope="row">' . esc_html__( 'Estado', 'guia-viajero' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $o . '[' . $id . '_enabled]' ) . '" value="1" ' . checked( '1', (string) $v[ $id . '_enabled' ], false ) . '> ' . esc_html( sprintf( /* translators: %s: proveedor */ __( 'Mostrar «Continuar con %s»', 'guia-viajero' ), $provider->name() ) ) . '</label></td></tr>';
			self::input( $k['id'], $provider->id_label(), 'text', $v, '', '' );
			$has = '' !== (string) $v[ $k['secret'] ];
			self::input( $k['secret'], $provider->secret_label(), 'password', $v, $has ? __( 'Hay una clave guardada. Déjalo vacío para conservarla.', 'guia-viajero' ) : __( 'No se vuelve a mostrar después de guardarla.', 'guia-viajero' ) );
			if ( $has ) {
				echo '<tr><th scope="row">' . esc_html__( 'Borrar clave', 'guia-viajero' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $o . '[' . $k['secret'] . '_clear]' ) . '" value="1"> ' . esc_html__( 'Eliminar la clave guardada', 'guia-viajero' ) . '</label></td></tr>';
			}
			echo '</table>';
		}

		submit_button( __( 'Guardar cambios', 'guia-viajero' ) );
		echo '</form></div>';
	}

	/**
	 * @param array<string, mixed> $v Valores actuales.
	 */
	private static function input( string $key, string $label, string $type, array $v, string $help = '', string $placeholder = '' ): void {
		$id    = self::OPTION . '-' . $key;
		$value = 'password' === $type ? '' : (string) $v[ $key ];
		$attrs = 'number' === $type ? ' class="small-text" min="1" max="20"' : ' class="regular-text"';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<input type="' . esc_attr( $type ) . '"' . $attrs . ' id="' . esc_attr( $id ) . '" name="' . esc_attr( self::OPTION . '[' . $key . ']' ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '" autocomplete="off"' . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '-help"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $help ) {
			echo '<p class="description" id="' . esc_attr( $id ) . '-help">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}
}
