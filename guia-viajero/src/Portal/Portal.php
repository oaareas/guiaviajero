<?php
/**
 * «Mi negocio» (/mi-negocio/): la página del dueño después de entrar.
 *
 * Muestra sus solicitudes con su estado y un formulario para enviar un negocio nuevo o reclamar uno
 * que ya aparece en el directorio. Lo enviado se guarda como establecimiento «pendiente» con el dueño
 * como autor; un gestor lo revisa y lo publica desde el escritorio. Nada se publica solo.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Portal;

use GuiaViajero\Auth\Settings;
use GuiaViajero\Content\PostTypes;
use GuiaViajero\Fields\Registry;
use GuiaViajero\Frontend\Templates;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Portal {

	public const SLUG  = 'mi-negocio';
	public const VAR   = 'gv_portal';
	public const NONCE = 'gv_portal_submit';

	/** Errores y valores del último envío, para volver a pintar el formulario. */
	private static ?WP_Error $errors = null;

	/** @var array<string, mixed> */
	private static array $values = array();

	public function register(): void {
		add_action( 'init', array( $this, 'rewrite' ) );
		add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( self::VAR ) ) );
		add_action( 'template_redirect', array( $this, 'route' ), 1 );
		add_filter( 'template_include', array( $this, 'template' ), 30 );
		add_filter( 'document_title_parts', array( $this, 'title' ) );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );
		add_action( 'transition_post_status', array( $this, 'published' ), 10, 3 );
	}

	/**
	 * Avisa al dueño cuando su solicitud pasa de «en revisión» a publicada.
	 */
	public function published( string $new, string $old, \WP_Post $post ): void {
		if ( 'publish' !== $new || 'publish' === $old || PostTypes::POST_TYPE !== $post->post_type ) {
			return;
		}
		$owner = (int) get_post_meta( $post->ID, '_gv_submitted_by_owner', true );
		$user  = $owner ? get_user_by( 'id', $owner ) : false;
		if ( ! $user || get_post_meta( $post->ID, '_gv_owner_notified', true ) ) {
			return;
		}
		update_post_meta( $post->ID, '_gv_owner_notified', gmdate( 'c' ) );
		/* translators: %s: nombre del negocio */
		$subject = sprintf( __( 'Tu negocio ya está en Guía Viajero: %s', 'guia-viajero' ), get_the_title( $post ) );
		$body    = implode(
			"\n",
			array(
				/* translators: %s: nombre de la persona */
				sprintf( __( 'Hola, %s:', 'guia-viajero' ), $user->first_name ? $user->first_name : $user->display_name ),
				'',
				__( 'Revisamos tu solicitud y tu tarjeta digital ya está publicada. Compártela en tus redes y en WhatsApp:', 'guia-viajero' ),
				get_permalink( $post ),
				'',
				__( 'Puedes ver el estado de tus negocios en:', 'guia-viajero' ) . ' ' . self::url(),
				'',
				__( 'Equipo Guía Viajero', 'guia-viajero' ),
			)
		);
		wp_mail( $user->user_email, $subject, $body );
	}

	public static function url( array $args = array() ): string {
		$url = get_option( 'permalink_structure' ) ? home_url( '/' . self::SLUG . '/' ) : add_query_arg( self::VAR, '1', home_url( '/' ) );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	public static function is_portal(): bool {
		return (bool) get_query_var( self::VAR );
	}

	/** Página «Mi cuenta» (/mi-negocio/cuenta/). */
	public static function account_url( array $args = array() ): string {
		$url = get_option( 'permalink_structure' ) ? home_url( '/' . self::SLUG . '/cuenta/' ) : add_query_arg( self::VAR, 'cuenta', home_url( '/' ) );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	public static function is_account(): bool {
		return 'cuenta' === get_query_var( self::VAR );
	}

	public function rewrite(): void {
		add_rewrite_rule( '^' . self::SLUG . '/cuenta/?$', 'index.php?' . self::VAR . '=cuenta', 'top' );
		add_rewrite_rule( '^' . self::SLUG . '/?$', 'index.php?' . self::VAR . '=1', 'top' );
	}

	/**
	 * Sin sesión: a la pantalla de acceso, con regreso aquí. Con envío: procesa y redirige (PRG).
	 */
	public function route(): void {
		if ( ! self::is_portal() ) {
			return;
		}
		nocache_headers();
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::is_account() ? self::account_url() : self::url() ) );
			exit;
		}
		if ( self::is_account() ) {
			Account::route();
			return;
		}
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['gv_portal_nonce'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
			$id = $this->submit();
			if ( $id ) {
				wp_safe_redirect( self::url( array( 'enviado' => $id ) ) );
				exit;
			}
		}
	}

	public function template( string $template ): string {
		if ( ! self::is_portal() ) {
			return $template;
		}
		return Templates::locate( self::is_account() ? 'portal-account.php' : 'portal.php', true );
	}

	/**
	 * @param array<string, string> $parts Partes del título.
	 * @return array<string, string>
	 */
	public function title( array $parts ): array {
		if ( self::is_portal() ) {
			$parts['title'] = self::is_account() ? __( 'Mi cuenta', 'guia-viajero' ) : __( 'Mi negocio', 'guia-viajero' );
		}
		return $parts;
	}

	/**
	 * @param array<string, bool|string> $robots Directivas.
	 * @return array<string, bool|string>
	 */
	public function robots( array $robots ): array {
		if ( self::is_portal() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/**
	 * @param string[] $classes Clases.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( self::is_portal() ) {
			$classes[] = 'gv-portal-page';
		}
		return $classes;
	}

	public function assets(): void {
		if ( self::is_portal() ) {
			wp_enqueue_style( 'gv-portal', GV_URL . 'assets/css/portal.css', array(), GV_VERSION );
			wp_enqueue_script( 'gv-login', GV_URL . 'assets/js/login.js', array(), GV_VERSION, true );
			wp_localize_script( 'gv-login', 'gvLogin', array( 'sending' => __( 'Enviando…', 'guia-viajero' ) ) );
		}
	}

	/**
	 * Marca en el listado del escritorio las fichas enviadas por dueños.
	 *
	 * @param string[] $states Estados.
	 * @return string[]
	 */
	public function post_states( array $states, \WP_Post $post ): array {
		if ( PostTypes::POST_TYPE === $post->post_type && get_post_meta( $post->ID, '_gv_submitted_by_owner', true ) ) {
			$states['gv_owner'] = __( 'Enviado por el dueño', 'guia-viajero' );
		}
		return $states;
	}

	/* ------------------------------------------------------------ datos para la plantilla */

	public static function errors(): WP_Error {
		return self::$errors ?? new WP_Error();
	}

	/**
	 * @return mixed
	 */
	public static function value( string $key ) {
		return self::$values[ $key ] ?? '';
	}

	/**
	 * Solicitudes y fichas del usuario.
	 *
	 * @return \WP_Post[]
	 */
	public static function my_listings(): array {
		return get_posts(
			array(
				'post_type'      => PostTypes::POST_TYPE,
				'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
				'author'         => get_current_user_id(),
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
	}

	public static function pending_count(): int {
		return count(
			get_posts(
				array(
					'post_type'      => PostTypes::POST_TYPE,
					'post_status'    => 'pending',
					'author'         => get_current_user_id(),
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
	}

	public static function can_submit(): bool {
		return self::pending_count() < (int) Settings::get( 'max_pending' );
	}

	/**
	 * Etiqueta legible del estado.
	 *
	 * @return array{0:string, 1:string} Texto y modificador CSS.
	 */
	public static function status_label( string $status ): array {
		switch ( $status ) {
			case 'publish':
				return array( __( 'Publicado', 'guia-viajero' ), 'ok' );
			case 'pending':
				return array( __( 'En revisión', 'guia-viajero' ), 'wait' );
			default:
				return array( __( 'No publicado', 'guia-viajero' ), 'off' );
		}
	}

	/* ------------------------------------------------------------ envío */

	/**
	 * Campos del formulario público y su campo del registro (para reutilizar el saneado).
	 *
	 * @return array<string, string> clave del formulario => clave del registro de campos.
	 */
	private static function meta_map(): array {
		return array(
			'direccion' => 'direccion',
			'telefono'  => 'telefonos',
			'whatsapp'  => 'whatsapp',
			'email'     => 'email',
			'web'       => 'web',
			'instagram' => 'instagram',
			'facebook'  => 'facebook',
		);
	}

	private function submit(): int {
		$errors = new WP_Error();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea campo a campo.
		$nonce = sanitize_text_field( wp_unslash( $_POST['gv_portal_nonce'] ?? '' ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			$errors->add( 'nonce', __( 'La página estuvo abierta demasiado tiempo. Revisa los datos y vuelve a enviarlos.', 'guia-viajero' ) );
		}
		if ( ! self::can_submit() ) {
			$errors->add( 'limit', __( 'Ya tienes solicitudes en revisión. Te avisaremos cuando las revisemos y podrás enviar más.', 'guia-viajero' ) );
		}

		$fields = Registry::fields();
		$v      = array(
			'nombre'      => sanitize_text_field( wp_unslash( $_POST['gv_nombre'] ?? '' ) ),
			'categoria'   => absint( $_POST['gv_categoria'] ?? 0 ),
			'municipio'   => absint( $_POST['gv_municipio'] ?? 0 ),
			'descripcion' => sanitize_textarea_field( wp_unslash( $_POST['gv_descripcion'] ?? '' ) ),
			'reclamo'     => esc_url_raw( trim( (string) wp_unslash( $_POST['gv_reclamo'] ?? '' ) ), array( 'http', 'https' ) ),
			'autorizo'    => ! empty( $_POST['gv_autorizo'] ),
		);
		foreach ( self::meta_map() as $form => $key ) {
			$v[ $form ] = isset( $fields[ $key ] ) ? Registry::sanitize( wp_unslash( $_POST[ 'gv_' . $form ] ?? '' ), $fields[ $key ] ) : '';
		}
		// phpcs:enable
		self::$values = $v;

		if ( mb_strlen( $v['nombre'] ) < 2 || mb_strlen( $v['nombre'] ) > 120 ) {
			$errors->add( 'nombre', __( 'Escribe el nombre del negocio.', 'guia-viajero' ) );
		}
		$cat = $v['categoria'] ? get_term( $v['categoria'], PostTypes::CATEGORY ) : null;
		if ( ! $cat || is_wp_error( $cat ) ) {
			$errors->add( 'categoria', __( 'Elige una categoría.', 'guia-viajero' ) );
		}
		$town = $v['municipio'] ? get_term( $v['municipio'], PostTypes::TOWN ) : null;
		if ( ! $town || is_wp_error( $town ) ) {
			$errors->add( 'municipio', __( 'Elige el municipio.', 'guia-viajero' ) );
		}
		if ( '' === $v['telefono'] && '' === $v['whatsapp'] ) {
			$errors->add( 'telefono', __( 'Escribe al menos un teléfono o WhatsApp para que los viajeros te contacten.', 'guia-viajero' ) );
		}
		if ( mb_strlen( $v['descripcion'] ) > 1500 ) {
			$errors->add( 'descripcion', __( 'La descripción puede tener hasta 1.500 caracteres.', 'guia-viajero' ) );
		}
		foreach ( array( 'web', 'instagram', 'facebook' ) as $key ) {
			$raw = trim( (string) wp_unslash( $_POST[ 'gv_' . $key ] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
			if ( '' !== $raw && '' === $v[ $key ] ) {
				$errors->add( $key, __( 'Revisa el enlace: debe empezar por https://', 'guia-viajero' ) );
			}
		}
		if ( ! $v['autorizo'] ) {
			$errors->add( 'autorizo', __( 'Confirma que eres el dueño o representante y autorizas publicar estos datos.', 'guia-viajero' ) );
		}

		if ( $errors->has_errors() ) {
			self::$errors = $errors;
			return 0;
		}

		$id = wp_insert_post(
			array(
				'post_type'    => PostTypes::POST_TYPE,
				'post_status'  => 'pending',
				'post_title'   => $v['nombre'],
				'post_content' => $v['descripcion'],
				'post_author'  => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$errors->add( 'save', __( 'No pudimos guardar la solicitud. Inténtalo de nuevo.', 'guia-viajero' ) );
			self::$errors = $errors;
			return 0;
		}

		wp_set_object_terms( $id, array( (int) $v['categoria'] ), PostTypes::CATEGORY );
		wp_set_object_terms( $id, array( (int) $v['municipio'] ), PostTypes::TOWN );
		foreach ( self::meta_map() as $form => $key ) {
			if ( '' !== $v[ $form ] ) {
				update_post_meta( $id, Registry::meta_key( $key ), $v[ $form ] );
			}
		}
		update_post_meta( $id, Registry::meta_key( 'origen' ), 'propietario' );
		update_post_meta( $id, '_gv_submitted_by_owner', get_current_user_id() );
		update_post_meta( $id, '_gv_submitted_at', gmdate( 'c' ) );
		if ( $v['reclamo'] ) {
			update_post_meta( $id, '_gv_claim_url', $v['reclamo'] );
		}

		$this->notify( (int) $id, $v );
		do_action( 'gv_owner_submitted', (int) $id, get_current_user_id() );
		return (int) $id;
	}

	/**
	 * @param array<string, mixed> $v Datos enviados.
	 */
	private function notify( int $id, array $v ): void {
		$to   = (string) Settings::get( 'notify_email' );
		$to   = $to ? $to : (string) get_option( 'admin_email' );
		$user = wp_get_current_user();
		$town = get_term( (int) $v['municipio'], PostTypes::TOWN );
		/* translators: %s: nombre del negocio */
		$subject = sprintf( __( '[Guía Viajero] Negocio por revisar: %s', 'guia-viajero' ), $v['nombre'] );
		$lines   = array(
			__( 'Un dueño envió un negocio para revisión.', 'guia-viajero' ),
			'',
			__( 'Negocio:', 'guia-viajero' ) . ' ' . $v['nombre'],
			__( 'Municipio:', 'guia-viajero' ) . ' ' . ( $town && ! is_wp_error( $town ) ? $town->name : '' ),
			__( 'Enviado por:', 'guia-viajero' ) . ' ' . $user->display_name . ' <' . $user->user_email . '>',
		);
		if ( $v['reclamo'] ) {
			$lines[] = __( 'Dice que ya aparece en:', 'guia-viajero' ) . ' ' . $v['reclamo'];
		}
		$lines[] = '';
		$lines[] = __( 'Revisar y publicar:', 'guia-viajero' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' );
		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}
