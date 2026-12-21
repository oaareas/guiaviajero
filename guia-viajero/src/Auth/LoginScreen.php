<?php
/**
 * Pantalla de acceso (wp-login.php) con la marca de Guía Viajero y registro propio para dueños de negocios.
 *
 * - Entrar, recuperar y cambiar contraseña: se conservan los formularios de WordPress (compatibles con
 *   gestores de contraseñas y plugins de seguridad) y se les da diseño, textos y botones sociales.
 * - Registro (action=register): formulario propio con nombre, correo, contraseña y consentimiento de datos.
 *   El usuario se deriva del correo. Mantiene los ganchos de WordPress register_post y registration_errors.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Auth;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Portal\Portal;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class LoginScreen {

	private const MIN_SECONDS  = 3;
	private const MAX_PER_HOUR = 5;

	public function register(): void {
		add_action( 'login_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'login_headerurl', static fn(): string => home_url( '/' ) );
		add_filter( 'login_headertext', array( self::class, 'brand' ) );
		add_filter( 'login_title', array( $this, 'title' ), 10, 2 );
		add_filter( 'login_body_class', array( $this, 'body_class' ), 10, 2 );
		add_action( 'login_header', array( $this, 'aside' ) );
		add_filter( 'login_message', array( $this, 'message' ) );
		add_filter( 'wp_login_errors', array( $this, 'errors' ) );
		add_filter( 'register_url', static fn(): string => add_query_arg( 'action', 'register', wp_login_url() ) );
		add_filter( 'login_display_language_dropdown', '__return_false' );
		add_action( 'login_form_register', array( $this, 'register_screen' ), 1 );
		// El enlace «Registro» de WordPress se reemplaza por la invitación propia bajo el formulario.
		add_filter( 'register', '__return_empty_string' );
		add_filter( 'login_link_separator', '__return_empty_string' );
	}

	public static function brand(): string {
		$name = get_bloginfo( 'name' );
		return ( '' === trim( $name ) || in_array( $name, array( 'My Blog', 'Mi blog', 'Mi sitio' ), true ) ) ? 'Guía Viajero' : $name;
	}

	private static function action(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		$map    = array( 'retrievepassword' => 'lostpassword', 'resetpass' => 'rp' );
		return $map[ $action ] ?? $action;
	}

	public function assets(): void {
		wp_enqueue_style( 'gv-login', GV_URL . 'assets/css/login.css', array( 'login' ), GV_VERSION );
		$fonts = GV_URL . 'assets/fonts/';
		$logo  = self::logo_url();
		wp_add_inline_style(
			'gv-login',
			'@font-face{font-family:"Baloo 2";font-weight:400 800;font-display:swap;src:url("' . esc_url( $fonts . 'baloo2-latin.woff2' ) . '") format("woff2")}'
			. '@font-face{font-family:"Nunito Sans";font-weight:200 1000;font-display:swap;src:url("' . esc_url( $fonts . 'nunitosans-latin.woff2' ) . '") format("woff2")}'
			. ':root{--gv-logo:url("' . esc_url( $logo ) . '")}'
		);
		wp_enqueue_script( 'gv-login', GV_URL . 'assets/js/login.js', array(), GV_VERSION, true );
		wp_localize_script(
			'gv-login',
			'gvLogin',
			array(
				'show'    => __( 'Mostrar contraseña', 'guia-viajero' ),
				'hide'    => __( 'Ocultar contraseña', 'guia-viajero' ),
				'sending' => __( 'Un momento…', 'guia-viajero' ),
			)
		);
	}

	private static function logo_url(): string {
		$id = (int) get_theme_mod( 'custom_logo' );
		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, 'medium' );
			if ( $src ) {
				return $src;
			}
		}
		return GV_URL . 'assets/img/guia-viajero-logo.webp';
	}

	/**
	 * @param string $title     Título completo.
	 * @param string $doc_title Título de la acción.
	 */
	public function title( $title, $doc_title ): string {
		$titles = array(
			'register'     => __( 'Registra tu negocio', 'guia-viajero' ),
			'lostpassword' => __( 'Recuperar contraseña', 'guia-viajero' ),
			'rp'           => __( 'Nueva contraseña', 'guia-viajero' ),
		);
		$label = $titles[ self::action() ] ?? __( 'Entrar', 'guia-viajero' );
		return $label . ' · ' . self::brand();
	}

	/**
	 * @param string[] $classes Clases.
	 * @return string[]
	 */
	public function body_class( $classes, $action ): array {
		$classes   = (array) $classes;
		$classes[] = 'gv-auth';
		$classes[] = 'gv-auth-' . sanitize_html_class( self::action() );
		return $classes;
	}

	/**
	 * Panel de marca (columna izquierda en escritorio, franja superior en móvil).
	 */
	public function aside(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['interim-login'] ) ) {
			return;
		}
		$count = 0;
		if ( post_type_exists( PostTypes::POST_TYPE ) ) {
			$counts = wp_count_posts( PostTypes::POST_TYPE );
			$count  = (int) ( $counts->publish ?? 0 );
		}
		$towns = taxonomy_exists( PostTypes::TOWN ) ? (int) wp_count_terms( array( 'taxonomy' => PostTypes::TOWN, 'hide_empty' => false ) ) : 0;
		?>
		<aside class="gv-auth-aside" aria-label="<?php esc_attr_e( 'Guía Viajero para negocios', 'guia-viajero' ); ?>">
			<a class="gv-auth-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img src="<?php echo esc_url( self::logo_url() ); ?>" alt="" width="56" height="56">
				<span><?php echo esc_html( self::brand() ); ?><small><?php esc_html_e( 'Tu brújula de viaje', 'guia-viajero' ); ?></small></span>
			</a>
			<div class="gv-auth-pitch">
				<p class="gv-auth-kicker"><?php esc_html_e( 'Para negocios', 'guia-viajero' ); ?></p>
				<h2><?php esc_html_e( 'Que los viajeros te encuentren y te escriban directo.', 'guia-viajero' ); ?></h2>
				<ul>
					<li><?php esc_html_e( 'Tarjeta digital con WhatsApp, llamada, ubicación y redes.', 'guia-viajero' ); ?></li>
					<li><?php esc_html_e( 'Un enlace propio para compartir en tus redes y campañas.', 'guia-viajero' ); ?></li>
					<li><?php esc_html_e( 'Revisamos cada negocio antes de publicarlo.', 'guia-viajero' ); ?></li>
				</ul>
			</div>
			<?php if ( $count > 0 ) : ?>
				<dl class="gv-auth-stats">
					<div><dt><?php esc_html_e( 'establecimientos', 'guia-viajero' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $count ) ); ?></dd></div>
					<?php if ( $towns > 0 ) : ?>
						<div><dt><?php esc_html_e( 'municipios', 'guia-viajero' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $towns ) ); ?></dd></div>
					<?php endif; ?>
				</dl>
			<?php endif; ?>
		</aside>
		<?php
	}

	/**
	 * Encabezado de cada pantalla y botones sociales (se ordenan con CSS por encima del formulario).
	 *
	 * @param string $message Mensaje de WordPress.
	 */
	public function message( $message ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['interim-login'] ) ) {
			return (string) $message;
		}
		$heads = array(
			'login'        => array( __( 'Entra a tu cuenta', 'guia-viajero' ), __( 'Administra la información de tu negocio en Guía Viajero.', 'guia-viajero' ) ),
			'lostpassword' => array( __( '¿Olvidaste tu contraseña?', 'guia-viajero' ), __( 'Escribe tu correo y te enviaremos un enlace para crear una nueva.', 'guia-viajero' ) ),
			'rp'           => array( __( 'Crea una contraseña nueva', 'guia-viajero' ), __( 'Usa al menos 8 caracteres. Mejor si mezclas letras, números y símbolos.', 'guia-viajero' ) ),
			'checkemail'   => array( __( 'Revisa tu correo', 'guia-viajero' ), '' ),
		);
		$action = self::action();
		if ( ! isset( $heads[ $action ] ) ) {
			return (string) $message;
		}
		// En «olvidé mi contraseña» WordPress trae su propia explicación: la reemplaza el subtítulo.
		if ( 'lostpassword' === $action ) {
			$message = '';
		}
		$extra = 'login' === $action ? self::social( 'login' ) . self::switch_link() : '';
		return self::head( $heads[ $action ][0], $heads[ $action ][1] ) . $extra . (string) $message;
	}

	private static function head( string $title, string $text ): string {
		$html = '<div class="gv-auth-head"><h2 class="gv-auth-title">' . esc_html( $title ) . '</h2>';
		if ( $text ) {
			$html .= '<p class="gv-auth-sub">' . esc_html( $text ) . '</p>';
		}
		return $html . '</div>';
	}

	/**
	 * Botones «Continuar con…». Vacío si no hay proveedores activos.
	 */
	public static function social( string $intent ): string {
		$providers = Settings::active_providers();
		if ( ! $providers ) {
			return '';
		}
		if ( 'register' === $intent && ! Settings::registration_open() ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect = isset( $_REQUEST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ), '' ) : '';
		$html     = '<div class="gv-social">';
		foreach ( $providers as $id => $provider ) {
			$label = 'register' === $intent
				/* translators: %s: Google o Facebook */
				? sprintf( __( 'Registrarme con %s', 'guia-viajero' ), $provider->name() )
				/* translators: %s: Google o Facebook */
				: sprintf( __( 'Continuar con %s', 'guia-viajero' ), $provider->name() );
			// En pantallas bajas los botones van lado a lado y solo muestran el nombre del proveedor;
			// aria-label conserva la frase completa para lectores de pantalla.
			$html .= '<a class="gv-social-btn gv-social-' . esc_attr( $id ) . '" href="' . esc_url( Social::start_url( $id, $redirect, $intent ) ) . '" aria-label="' . esc_attr( $label ) . '">' . self::provider_icon( $id ) . '<span class="gv-social-full" aria-hidden="true">' . esc_html( $label ) . '</span><span class="gv-social-short" aria-hidden="true">' . esc_html( $provider->name() ) . '</span></a>';
		}
		$html .= '<p class="gv-divider"><span>' . esc_html( 'register' === $intent ? __( 'o regístrate con tu correo', 'guia-viajero' ) : __( 'o entra con tu correo', 'guia-viajero' ) ) . '</span></p></div>';
		return $html;
	}

	private static function provider_icon( string $id ): string {
		if ( 'google' === $id ) {
			return '<svg class="gv-social-icon" viewBox="0 0 48 48" width="20" height="20" aria-hidden="true" focusable="false"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>';
		}
		if ( 'facebook' === $id ) {
			return '<svg class="gv-social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M24 12.07C24 5.41 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.32l-.53 3.5h-2.8V24C19.62 23.1 24 18.1 24 12.07z"/></svg>';
		}
		return '';
	}

	/**
	 * Mensajes de los flujos propios (gv_error) y del registro cerrado, en lenguaje claro.
	 */
	public function errors( WP_Error $errors ): WP_Error {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['gv_error'] ) ? sanitize_key( $_GET['gv_error'] ) : '';
		if ( $code ) {
			$errors->add( 'gv_' . $code, esc_html( self::error_text( $code ) ) );
		}
		if ( isset( $_GET['registration'] ) && 'disabled' === $_GET['registration'] ) {
			$errors->remove( 'registerdisabled' );
			$errors->add( 'registerdisabled', esc_html__( 'El registro de negocios todavía no está abierto. Escríbenos por nuestros canales de contacto y te ayudamos a publicar tu negocio.', 'guia-viajero' ) );
		}
		// phpcs:enable
		return $errors;
	}

	public static function error_text( string $code ): string {
		$texts = array(
			'unavailable'  => __( 'Ese método de acceso no está disponible en este momento. Entra con tu correo y contraseña.', 'guia-viajero' ),
			'state'        => __( 'La solicitud venció o se abrió en otra ventana. Vuelve a intentarlo desde aquí.', 'guia-viajero' ),
			'cancelled'    => __( 'Cancelaste el acceso. Puedes intentarlo de nuevo o usar tu correo.', 'guia-viajero' ),
			'provider'     => __( 'No pudimos confirmar tu identidad con el proveedor. Inténtalo de nuevo en un momento.', 'guia-viajero' ),
			'closed'       => __( 'Todavía no tienes cuenta y el registro de negocios no está abierto en este momento.', 'guia-viajero' ),
			'privileged'   => __( 'Esa cuenta tiene permisos de administración: entra con tu contraseña y conecta Google desde tu perfil.', 'guia-viajero' ),
			'email_taken'  => __( 'Ya existe una cuenta con ese correo. Entra con tu contraseña (o recupérala) y luego conecta tu cuenta desde tu perfil.', 'guia-viajero' ),
			'no_email'     => __( 'El proveedor no compartió un correo verificado. Regístrate con tu correo y contraseña.', 'guia-viajero' ),
			'create'       => __( 'No pudimos crear tu cuenta. Inténtalo de nuevo o regístrate con tu correo.', 'guia-viajero' ),
		);
		return $texts[ $code ] ?? __( 'Algo salió mal. Inténtalo de nuevo.', 'guia-viajero' );
	}

	/**
	 * Invitación a registrarse (se ordena con CSS debajo del formulario de «Entrar»).
	 */
	private static function switch_link(): string {
		if ( ! Settings::registration_open() ) {
			return '';
		}
		return '<p class="gv-auth-switch">' . esc_html__( '¿Aún no tienes cuenta?', 'guia-viajero' ) . ' <a href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'Registra tu negocio', 'guia-viajero' ) . '</a></p>';
	}

	/* ------------------------------------------------------------ registro */

	public function register_screen(): void {
		if ( ! Settings::registration_open() ) {
			wp_safe_redirect( add_query_arg( 'registration', 'disabled', wp_login_url() ) );
			exit;
		}
		if ( is_user_logged_in() ) {
			wp_safe_redirect( Portal::url() );
			exit;
		}

		$errors = new WP_Error();
		$values = array( 'name' => '', 'email' => '', 'terms' => false );

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$result = $this->process( $errors, $values );
			if ( $result ) {
				Social::sign_in( $result, add_query_arg( 'bienvenida', '1', Portal::url() ) );
			}
		}

		// Mensajes de los flujos sociales que vuelven a esta pantalla.
		$errors = $this->errors( $errors );

		login_header( __( 'Registra tu negocio', 'guia-viajero' ), '', $errors );
		echo self::head( __( 'Registra tu negocio', 'guia-viajero' ), __( 'Crea tu cuenta y envía tu negocio. Lo revisamos antes de publicarlo.', 'guia-viajero' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::social( 'register' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->form( $values, $errors );
		echo '<p id="nav" class="gv-auth-switch">' . esc_html__( '¿Ya tienes cuenta?', 'guia-viajero' ) . ' <a href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Entra aquí', 'guia-viajero' ) . '</a></p>';
		login_footer( 'gv_name' );
		exit;
	}

	/**
	 * @param array<string, mixed> $values Valores para volver a pintar el formulario.
	 */
	private function form( array $values, WP_Error $errors ): void {
		$terms   = (string) Settings::get( 'terms_url' );
		$privacy = (string) Settings::get( 'privacy_url' );
		$privacy = $privacy ? $privacy : (string) get_privacy_policy_url();
		$field   = static function ( string $code ) use ( $errors ): string {
			return $errors->get_error_message( $code ) ? ' aria-invalid="true"' : '';
		};
		$ts = time();
		?>
		<form name="registerform" id="registerform" class="gv-register" action="<?php echo esc_url( wp_registration_url() ); ?>" method="post" novalidate>
			<p>
				<label for="gv_name"><?php esc_html_e( 'Tu nombre y apellido', 'guia-viajero' ); ?></label>
				<input type="text" name="gv_name" id="gv_name" class="input" value="<?php echo esc_attr( (string) $values['name'] ); ?>" autocomplete="name" required maxlength="80"<?php echo $field( 'gv_name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			</p>
			<p>
				<label for="user_email"><?php esc_html_e( 'Correo electrónico', 'guia-viajero' ); ?></label>
				<input type="email" name="user_email" id="user_email" class="input" value="<?php echo esc_attr( (string) $values['email'] ); ?>" autocomplete="email" inputmode="email" required maxlength="100"<?php echo $field( 'gv_email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			</p>
			<div class="user-pass-wrap">
				<div class="gv-label-row">
					<label for="gv_pass"><?php esc_html_e( 'Contraseña', 'guia-viajero' ); ?></label>
					<span class="gv-help" id="gv_pass_help"><?php esc_html_e( 'Mínimo 8 caracteres', 'guia-viajero' ); ?></span>
				</div>
				<div class="wp-pwd gv-pwd">
					<input type="password" name="gv_pass" id="gv_pass" class="input password-input" autocomplete="new-password" required minlength="8" aria-describedby="gv_pass_help" spellcheck="false"<?php echo $field( 'gv_pass' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<button type="button" class="gv-pass-toggle" data-gv-toggle="gv_pass" aria-controls="gv_pass" aria-pressed="false" data-show-text="<?php esc_attr_e( 'Mostrar', 'guia-viajero' ); ?>" data-hide-text="<?php esc_attr_e( 'Ocultar', 'guia-viajero' ); ?>" hidden><?php esc_html_e( 'Mostrar', 'guia-viajero' ); ?></button>
				</div>
			</div>
			<p class="gv-hp" aria-hidden="true">
				<label for="gv_website"><?php esc_html_e( 'No llenes este campo', 'guia-viajero' ); ?></label>
				<input type="text" name="gv_website" id="gv_website" value="" tabindex="-1" autocomplete="off">
			</p>
			<input type="hidden" name="gv_ts" value="<?php echo esc_attr( $ts . '.' . self::sign( (string) $ts ) ); ?>">
			<?php wp_nonce_field( 'gv_register', 'gv_register_nonce' ); ?>
			<?php
			/** Compatibilidad: campos de otros plugins (captcha, antispam). */
			do_action( 'register_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
			?>
			<p class="gv-consent">
				<label>
					<input type="checkbox" name="gv_terms" value="1" required <?php checked( ! empty( $values['terms'] ) ); ?><?php echo $field( 'gv_terms' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<span>
						<?php
						if ( $terms && $privacy ) {
							printf(
								/* translators: 1: enlace a términos, 2: enlace a política de datos */
								esc_html__( 'Acepto los %1$s y autorizo el tratamiento de mis datos según la %2$s.', 'guia-viajero' ),
								'<a href="' . esc_url( $terms ) . '" target="_blank" rel="noopener">' . esc_html__( 'términos y condiciones', 'guia-viajero' ) . '</a>',
								'<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html__( 'política de tratamiento de datos', 'guia-viajero' ) . '</a>'
							);
						} elseif ( $privacy ) {
							printf(
								/* translators: %s: enlace a política de datos */
								esc_html__( 'Autorizo el tratamiento de mis datos según la %s.', 'guia-viajero' ),
								'<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html__( 'política de tratamiento de datos', 'guia-viajero' ) . '</a>'
							);
						} else {
							esc_html_e( 'Autorizo a Guía Viajero a tratar mis datos para gestionar mi cuenta y mi negocio (Ley 1581 de 2012).', 'guia-viajero' );
						}
						?>
					</span>
				</label>
			</p>
			<p class="submit">
				<button type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large gv-submit"><?php esc_html_e( 'Crear mi cuenta', 'guia-viajero' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Valida y crea la cuenta. Devuelve el usuario o null (con errores en $errors).
	 *
	 * @param array<string, mixed> $values Se llenan con lo enviado.
	 */
	private function process( WP_Error $errors, array &$values ): ?\WP_User {
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea campo a campo.
		$values['name']  = sanitize_text_field( wp_unslash( $_POST['gv_name'] ?? '' ) );
		$values['email'] = sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) );
		$values['terms'] = ! empty( $_POST['gv_terms'] );
		$pass            = (string) wp_unslash( $_POST['gv_pass'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- la contraseña no se altera.
		$nonce           = sanitize_text_field( wp_unslash( $_POST['gv_register_nonce'] ?? '' ) );
		$ts              = sanitize_text_field( wp_unslash( $_POST['gv_ts'] ?? '' ) );
		$honeypot        = (string) wp_unslash( $_POST['gv_website'] ?? '' );
		// phpcs:enable

		if ( ! wp_verify_nonce( $nonce, 'gv_register' ) ) {
			$errors->add( 'gv_nonce', esc_html__( 'La página estuvo abierta demasiado tiempo. Revisa los datos y vuelve a enviarlos.', 'guia-viajero' ) );
			return null;
		}

		// Antispam: campo trampa, tiempo mínimo de llenado firmado y tope de cuentas por IP y hora.
		list( $time, $sig ) = array_pad( explode( '.', $ts, 2 ), 2, '' );
		$elapsed            = time() - (int) $time;
		if ( '' !== $honeypot || ! hash_equals( self::sign( $time ), $sig ) || $elapsed < self::MIN_SECONDS || $elapsed > DAY_IN_SECONDS ) {
			$errors->add( 'gv_spam', esc_html__( 'No pudimos procesar el registro. Espera unos segundos y vuelve a intentarlo.', 'guia-viajero' ) );
			return null;
		}
		$ip_key = 'gv_reg_' . substr( hash( 'sha256', self::ip() . wp_salt( 'nonce' ) ), 0, 32 );
		$tries  = (int) get_transient( $ip_key );
		if ( $tries >= self::MAX_PER_HOUR ) {
			$errors->add( 'gv_rate', esc_html__( 'Se crearon demasiadas cuentas desde esta conexión. Inténtalo más tarde.', 'guia-viajero' ) );
			return null;
		}

		if ( mb_strlen( $values['name'] ) < 3 ) {
			$errors->add( 'gv_name', esc_html__( 'Escribe tu nombre y apellido.', 'guia-viajero' ) );
		}
		if ( ! is_email( $values['email'] ) ) {
			$errors->add( 'gv_email', esc_html__( 'Escribe un correo válido, por ejemplo nombre@gmail.com.', 'guia-viajero' ) );
		} elseif ( email_exists( $values['email'] ) ) {
			$errors->add(
				'gv_email',
				sprintf(
					/* translators: %s: enlace para entrar */
					esc_html__( 'Ya hay una cuenta con ese correo. %s o recupera tu contraseña.', 'guia-viajero' ),
					'<a href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Entra aquí', 'guia-viajero' ) . '</a>'
				)
			);
		}
		if ( strlen( $pass ) < 8 ) {
			$errors->add( 'gv_pass', esc_html__( 'La contraseña debe tener al menos 8 caracteres.', 'guia-viajero' ) );
		}
		if ( ! $values['terms'] ) {
			$errors->add( 'gv_terms', esc_html__( 'Para crear la cuenta debes aceptar el tratamiento de tus datos.', 'guia-viajero' ) );
		}

		// Compatibilidad con plugins de seguridad que validan el registro de WordPress.
		$login = sanitize_user( (string) strstr( $values['email'], '@', true ), true );
		do_action( 'register_post', $login, $values['email'], $errors ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$errors = apply_filters( 'registration_errors', $errors, $login, $values['email'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals

		if ( $errors->has_errors() ) {
			return null;
		}

		$user_id = Owners::create(
			array(
				'email'    => $values['email'],
				'name'     => $values['name'],
				'password' => $pass,
				'source'   => 'form',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			$errors->add( 'gv_create', esc_html( $user_id->get_error_message() ) );
			return null;
		}
		set_transient( $ip_key, $tries + 1, HOUR_IN_SECONDS );
		$user = get_user_by( 'id', $user_id );
		return $user ? $user : null;
	}

	private static function sign( string $value ): string {
		return substr( hash_hmac( 'sha256', 'gv_register|' . $value, wp_salt( 'nonce' ) ), 0, 20 );
	}

	private static function ip(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}
}
