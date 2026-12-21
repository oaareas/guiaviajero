<?php
/**
 * Pantallas Portada, Configuración y Meta (API de Ajustes de WordPress).
 *
 * Cada pantalla guarda una sola opción, saneada en Support\Options. Permiso: manage_gv_settings.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Admin;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class SettingsPages {

	private const GROUPS = array(
		'gv_settings_group' => Options::SETTINGS,
		'gv_home_group'     => Options::HOME,
		'gv_meta_group'     => Options::META,
	);

	public function register(): void {
		add_action( 'admin_init', array( $this, 'settings' ) );
		foreach ( array_keys( self::GROUPS ) as $group ) {
			add_filter( 'option_page_capability_' . $group, static fn(): string => 'manage_gv_settings' );
		}
		add_action( 'admin_enqueue_scripts', array( $this, 'media' ) );
	}

	public function settings(): void {
		register_setting( 'gv_settings_group', Options::SETTINGS, array( 'type' => 'object', 'sanitize_callback' => array( Options::class, 'sanitize_settings' ), 'default' => Options::defaults( Options::SETTINGS ) ) );
		register_setting( 'gv_home_group', Options::HOME, array( 'type' => 'object', 'sanitize_callback' => array( Options::class, 'sanitize_home' ), 'default' => Options::defaults( Options::HOME ) ) );
		register_setting( 'gv_meta_group', Options::META, array( 'type' => 'object', 'sanitize_callback' => array( Options::class, 'sanitize_meta' ), 'default' => Options::defaults( Options::META ) ) );
	}

	public function media( string $hook ): void {
		if ( str_contains( $hook, 'gv-configuracion' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'gv-admin', GV_URL . 'assets/admin/admin.js', array(), GV_VERSION, true );
		}
	}

	/* ---------------------------------------------------------------- helpers */

	/**
	 * @param array<string, mixed> $args type, help, rows, placeholder.
	 */
	private static function field( string $option, string $key, string $label, array $args = array() ): void {
		$value = Options::get( $option, $key );
		$id    = $option . '-' . $key;
		$name  = $option . '[' . $key . ']';
		$type  = (string) ( $args['type'] ?? 'text' );
		$help  = (string) ( $args['help'] ?? '' );
		$desc  = $help ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '';

		echo '<tr><th scope="row">';
		echo 'checkbox' === $type ? esc_html( $label ) : '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '</th><td>';
		switch ( $type ) {
			case 'textarea':
				echo '<textarea class="large-text" rows="' . (int) ( $args['rows'] ?? 3 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $desc . '>' . esc_textarea( (string) $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'checkbox':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( '1', (string) $value, false ) . $desc . '> ' . esc_html( (string) ( $args['text'] ?? $label ) ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'number':
				echo '<input type="number" class="small-text" min="' . (int) ( $args['min'] ?? 0 ) . '" max="' . (int) ( $args['max'] ?? 99 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'image':
				echo '<input type="url" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"' . $desc . '> <button type="button" class="button" data-gv-media="' . esc_attr( $id ) . '" hidden>' . esc_html__( 'Elegir de Medios', 'guia-viajero' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			default:
				$input_type = in_array( $type, array( 'url', 'email', 'tel', 'password' ), true ) ? $type : 'text';
				echo '<input type="' . esc_attr( $input_type ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( 'password' === $type ? '' : (string) $value ) . '" placeholder="' . esc_attr( (string) ( $args['placeholder'] ?? '' ) ) . '" autocomplete="off"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $help ) {
			echo '<p class="description" id="' . esc_attr( $id . '-help' ) . '">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function open( string $title, string $intro, string $group ): void {
		if ( ! current_user_can( 'manage_gv_settings' ) ) {
			wp_die( esc_html__( 'No tienes permiso para ver esta página.', 'guia-viajero' ) );
		}
		echo '<div class="wrap gv-wrap"><h1>' . esc_html( $title ) . '</h1>';
		if ( $intro ) {
			echo '<p class="gv-lead">' . esc_html( $intro ) . '</p>';
		}
		settings_errors();
		echo '<form method="post" action="options.php">';
		settings_fields( $group );
	}

	private static function close(): void {
		submit_button( __( 'Guardar cambios', 'guia-viajero' ) );
		echo '</form></div>';
	}

	/* ---------------------------------------------------------------- Portada */

	public static function render_home(): void {
		$o = Options::HOME;
		self::open( __( 'Portada', 'guia-viajero' ), __( 'Textos, secciones y establecimientos destacados de la página principal. Un campo vacío usa el texto por defecto del tema.', 'guia-viajero' ), 'gv_home_group' );

		echo '<h2>' . esc_html__( 'Sección principal', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		self::field( $o, 'hero_kicker', __( 'Antetítulo', 'guia-viajero' ) );
		self::field( $o, 'hero_title', __( 'Título', 'guia-viajero' ) );
		self::field( $o, 'hero_text', __( 'Descripción', 'guia-viajero' ), array( 'type' => 'textarea' ) );
		self::field( $o, 'search_label', __( 'Texto del botón de búsqueda', 'guia-viajero' ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Secciones', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		foreach ( Options::home_sections() as $key => $label ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
			$v = Options::all( $o );
			echo '<p><label><input type="checkbox" name="' . esc_attr( $o . '[show_' . $key . ']' ) . '" value="1" ' . checked( '1', (string) $v[ 'show_' . $key ], false ) . '> ' . esc_html__( 'Mostrar', 'guia-viajero' ) . '</label></p>';
			echo '<p><label>' . esc_html__( 'Título', 'guia-viajero' ) . '<br><input type="text" class="regular-text" name="' . esc_attr( $o . '[title_' . $key . ']' ) . '" value="' . esc_attr( (string) $v[ 'title_' . $key ] ) . '"></label></p>';
			echo '<p><label>' . esc_html__( 'Texto corto (opcional)', 'guia-viajero' ) . '<br><input type="text" class="large-text" name="' . esc_attr( $o . '[intro_' . $key . ']' ) . '" value="' . esc_attr( (string) $v[ 'intro_' . $key ] ) . '"></label></p>';
			echo '</fieldset></td></tr>';
		}
		echo '</table>';

		echo '<h2>' . esc_html__( 'Establecimientos destacados', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		self::field( $o, 'featured_max', __( 'Cuántos mostrar', 'guia-viajero' ), array( 'type' => 'number', 'min' => 1, 'max' => 12 ) );
		echo '<tr><th scope="row">' . esc_html__( 'Elegidos', 'guia-viajero' ) . '</th><td>';
		self::featured_picker();
		echo '</td></tr></table>';

		echo '<h2>' . esc_html__( 'Invitación a establecimientos', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		self::field( $o, 'business_title', __( 'Título', 'guia-viajero' ) );
		self::field( $o, 'business_text', __( 'Texto', 'guia-viajero' ), array( 'type' => 'textarea' ) );
		self::field( $o, 'business_cta', __( 'Texto del botón', 'guia-viajero' ), array( 'help' => __( 'El enlace del botón se configura en Guía Viajero → Configuración. Sin enlace, el botón no se muestra.', 'guia-viajero' ) ) );
		echo '</table>';
		self::close();
	}

	/**
	 * Casillas con los establecimientos marcados como destacados (en su ficha).
	 */
	private static function featured_picker(): void {
		$chosen = array_map( 'intval', (array) Options::get( Options::HOME, 'featured_ids' ) );
		$ids    = get_posts(
			array(
				'post_type'      => PostTypes::POST_TYPE,
				'post_status'    => 'publish',
				'menu_order'     => 1,
				'fields'         => 'ids',
				'posts_per_page' => 60,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$ids = array_values( array_unique( array_merge( array_filter( $chosen, static fn( $id ) => 'publish' === get_post_status( $id ) ), array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			echo '<p class="description">' . esc_html__( 'Todavía no hay establecimientos destacados. Márcalos con «Destacar este establecimiento» en su ficha o con la acción en lote «Destacar» del listado.', 'guia-viajero' ) . '</p>';
			return;
		}
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Elegidos para la portada', 'guia-viajero' ) . '</legend><ul class="gv-picker">';
		foreach ( $ids as $id ) {
			$terms = get_the_terms( $id, PostTypes::TOWN );
			$town  = is_array( $terms ) && $terms ? ' · ' . $terms[0]->name : '';
			echo '<li><label><input type="checkbox" name="' . esc_attr( Options::HOME ) . '[featured_ids][]" value="' . (int) $id . '" ' . checked( in_array( $id, $chosen, true ), true, false ) . '> ' . esc_html( get_the_title( $id ) . $town ) . '</label></li>';
		}
		echo '</ul></fieldset><p class="description">' . esc_html__( 'Los elegidos salen primero; si faltan, se completan al azar con otros destacados.', 'guia-viajero' ) . '</p>';
	}

	/* ---------------------------------------------------------------- Configuración */

	public static function render_settings(): void {
		$o = Options::SETTINGS;
		self::open( __( 'Configuración', 'guia-viajero' ), __( 'Datos de la marca que salen en el pie de página, la página de contacto y al compartir enlaces. El logotipo se cambia en Apariencia → Personalizar → Identidad del sitio.', 'guia-viajero' ), 'gv_settings_group' );

		echo '<h2>' . esc_html__( 'Contacto de Guía Viajero', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		self::field( $o, 'contact_email', __( 'Correo', 'guia-viajero' ), array( 'type' => 'email' ) );
		self::field( $o, 'contact_phone', __( 'Teléfono', 'guia-viajero' ), array( 'type' => 'tel' ) );
		self::field( $o, 'contact_whatsapp', __( 'WhatsApp', 'guia-viajero' ), array( 'type' => 'tel', 'placeholder' => '300 123 4567' ) );
		self::field( $o, 'contact_address', __( 'Dirección', 'guia-viajero' ) );
		self::field( $o, 'about', __( 'Quiénes somos (texto corto)', 'guia-viajero' ), array( 'type' => 'textarea' ) );
		self::field( $o, 'register_url', __( 'Enlace para registrar establecimientos', 'guia-viajero' ), array( 'type' => 'url', 'help' => __( 'Formulario, WhatsApp (https://wa.me/57…) o correo (mailto:…). Vacío: si el registro de negocios está abierto (Guía Viajero → Acceso y registro), el botón lleva al formulario de registro; si no, a la sección informativa de la portada.', 'guia-viajero' ) ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Redes de Guía Viajero', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		foreach ( Options::brand_networks() as $key => $label ) {
			self::field( $o, 'social_' . $key, $label, array( 'type' => 'url', 'placeholder' => 'https://' ) );
		}
		echo '</table>';

		echo '<h2>' . esc_html__( 'Directorio', 'guia-viajero' ) . '</h2><table class="form-table" role="presentation">';
		self::field( $o, 'per_page', __( 'Fichas por página', 'guia-viajero' ), array( 'type' => 'number', 'min' => 3, 'max' => 48 ) );
		self::field( $o, 'share_image', __( 'Imagen para compartir (por defecto)', 'guia-viajero' ), array( 'type' => 'image', 'help' => __( '1200 × 630 px. Sale al compartir una ficha que no tiene imagen propia.', 'guia-viajero' ) ) );
		echo '</table>';
		self::close();
	}

	/* ---------------------------------------------------------------- Meta */

	public static function render_meta(): void {
		$o     = Options::META;
		$token = (string) Options::get( $o, 'capi_token' );
		self::open( __( 'Meta (Facebook e Instagram)', 'guia-viajero' ), __( 'Medición de visitas y contactos para campañas en Meta. Queda apagada hasta que pongas el ID del Pixel y actives la casilla.', 'guia-viajero' ), 'gv_meta_group' );
		echo '<table class="form-table" role="presentation">';
		self::field( $o, 'tracking', __( 'Medición', 'guia-viajero' ), array( 'type' => 'checkbox', 'text' => __( 'Activar Pixel y API de Conversiones', 'guia-viajero' ) ) );
		self::field( $o, 'pixel_id', __( 'ID del Pixel (conjunto de datos)', 'guia-viajero' ), array( 'help' => __( 'Solo números. Está en el Administrador de eventos de Meta.', 'guia-viajero' ) ) );
		self::field(
			$o,
			'capi_token',
			__( 'Token de la API de Conversiones', 'guia-viajero' ),
			array(
				'type' => 'password',
				'help' => $token ? __( 'Hay un token guardado. Déjalo vacío para conservarlo.', 'guia-viajero' ) : __( 'Opcional. Mejora la medición cuando el navegador bloquea el Pixel. No se vuelve a mostrar después de guardarlo.', 'guia-viajero' ),
			)
		);
		if ( $token ) {
			echo '<tr><th scope="row">' . esc_html__( 'Borrar token', 'guia-viajero' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $o ) . '[capi_token_clear]" value="1"> ' . esc_html__( 'Eliminar el token guardado', 'guia-viajero' ) . '</label></td></tr>';
		}
		self::field( $o, 'test_code', __( 'Código de prueba', 'guia-viajero' ), array( 'help' => __( 'Solo mientras pruebas en «Eventos de prueba». Bórralo después.', 'guia-viajero' ) ) );
		echo '</table>';
		echo '<h2>' . esc_html__( 'Eventos que se envían', 'guia-viajero' ) . '</h2><ul class="gv-list"><li>' . esc_html__( 'PageView y ViewContent: visitas al directorio y a cada ficha.', 'guia-viajero' ) . '</li><li>' . esc_html__( 'Contact: clic en WhatsApp, llamar o correo.', 'guia-viajero' ) . '</li><li>' . esc_html__( 'FindLocation: clic en «Cómo llegar».', 'guia-viajero' ) . '</li><li>' . esc_html__( 'Schedule, ViewService, ViewSocial, Share y Search: reservas, carta o catálogo, redes, compartir y búsquedas.', 'guia-viajero' ) . '</li></ul>';
		self::close();
	}
}
