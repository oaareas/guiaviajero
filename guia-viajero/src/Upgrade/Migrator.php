<?php
/**
 * Activación, desactivación y actualizaciones de versión.
 *
 * No borra ni reescribe datos de contenido: las fichas, términos y metadatos _gvd_* se usan tal cual.
 * Solo traslada los ajustes del plugin anterior (gvd_settings y el enlace de registro del tema)
 * a las opciones nuevas, y deja intactas las originales para poder volver atrás.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Upgrade;

use GuiaViajero\Content\Featured;
use GuiaViajero\Content\PostTypes;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	public const VERSION_OPTION = 'gv_version';
	public const ROLE           = 'gestor_directorio';

	public function register(): void {
		add_action( 'init', array( self::class, 'maybe_upgrade' ), 1 );
		add_action( 'init', array( self::class, 'maybe_flush' ), 99 );
		// Al desactivar otro plugin que registra URLs se regeneran las reglas en la
		// siguiente carga; si no, sus rutas antiguas mostrarían la portada en lugar de redirigir.
		add_action( 'deactivated_plugin', array( self::class, 'schedule_flush' ) );
		add_action( 'activated_plugin', array( self::class, 'schedule_flush' ) );
	}

	public static function schedule_flush(): void {
		update_option( 'gv_flush_rewrite', 1, false );
	}

	/**
	 * Al activar: relevo del plugin anterior y preparación de permisos y ajustes.
	 */
	public static function activate(): void {
		if ( is_plugin_active( GV_LEGACY_PLUGIN ) ) {
			// Mismo tipo de contenido y mismas funciones: no pueden convivir. Los datos no se tocan.
			deactivate_plugins( GV_LEGACY_PLUGIN, true );
			update_option( 'gv_replaced_legacy', gmdate( 'c' ), false );
		}
		self::install();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( Featured::CRON );
		flush_rewrite_rules();
	}

	public static function maybe_upgrade(): void {
		if ( get_option( self::VERSION_OPTION ) !== GV_VERSION ) {
			self::install();
		}
	}

	/**
	 * Vacía las reglas de URL una sola vez, ya con el tipo de contenido registrado.
	 */
	public static function maybe_flush(): void {
		if ( get_option( 'gv_seed_terms' ) && taxonomy_exists( PostTypes::TOWN ) && taxonomy_exists( PostTypes::CATEGORY ) ) {
			delete_option( 'gv_seed_terms' );
			PostTypes::seed_terms();
		}
		if ( get_option( 'gv_flush_rewrite' ) ) {
			delete_option( 'gv_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	}

	private static function install(): void {
		self::capabilities();
		\GuiaViajero\Auth\Owners::install_role();
		self::migrate_settings();
		// Los términos se crean en la siguiente carga, ya con las taxonomías registradas (ver maybe_flush).
		update_option( 'gv_seed_terms', 1, false );
		update_option( 'gv_flush_rewrite', 1, false );
		update_option( self::VERSION_OPTION, GV_VERSION, false );
	}

	/**
	 * Permisos del directorio para administrador, editor y el rol «Gestor del directorio».
	 */
	private static function capabilities(): void {
		$post_caps = array_values( array_unique( array_values( PostTypes::capabilities() ) ) );
		$post_caps = array_diff( $post_caps, array( 'read' ) );
		$term_caps = array_values( array_unique( array_values( PostTypes::term_capabilities() ) ) );
		$all       = array_merge( $post_caps, $term_caps );

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				foreach ( $all as $cap ) {
					$role->add_cap( $cap );
				}
			}
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'manage_gv_settings' );
		}

		// Rol para quien solo administra fichas: no ve entradas, páginas, plugins ni ajustes del sitio.
		$caps = array_fill_keys( $all, true ) + array( 'read' => true, 'upload_files' => true );
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, __( 'Gestor del directorio', 'guia-viajero' ), $caps );
		} else {
			$role = get_role( self::ROLE );
			foreach ( array_keys( $caps ) as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Copia los ajustes anteriores a las opciones nuevas, sin pisar lo ya guardado.
	 */
	private static function migrate_settings(): void {
		$legacy = get_option( 'gvd_settings' );
		$legacy = is_array( $legacy ) ? $legacy : array();

		if ( false === get_option( Options::META ) ) {
			$meta = array_intersect_key( $legacy, Options::defaults( Options::META ) );
			add_option( Options::META, wp_parse_args( $meta, Options::defaults( Options::META ) ), '', false );
		}

		if ( false === get_option( Options::SETTINGS ) ) {
			$settings = Options::defaults( Options::SETTINGS );
			if ( isset( $legacy['per_page'] ) ) {
				$settings['per_page'] = max( 3, min( 48, (int) $legacy['per_page'] ) );
			}
			if ( ! empty( $legacy['share_image'] ) ) {
				$settings['share_image'] = esc_url_raw( (string) $legacy['share_image'] );
			}
			$register = (string) get_theme_mod( 'gv_business_url', '' );
			if ( $register ) {
				$settings['register_url'] = esc_url_raw( $register );
			}
			add_option( Options::SETTINGS, $settings );
		}

		if ( false === get_option( \GuiaViajero\Auth\Settings::OPTION ) ) {
			// Guarda secretos: sin autocarga.
			add_option( \GuiaViajero\Auth\Settings::OPTION, \GuiaViajero\Auth\Settings::defaults(), '', false );
		}

		if ( false === get_option( Options::HOME ) ) {
			add_option( Options::HOME, Options::defaults( Options::HOME ) );
		}
		Options::flush();
	}
}
