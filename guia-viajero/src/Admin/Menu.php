<?php
/**
 * Menú «Guía Viajero» del escritorio: todo el directorio en un solo lugar.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Admin;

use GuiaViajero\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public const SLUG = 'guia-viajero';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'submenus' ), 20 );
		add_filter( 'parent_file', array( $this, 'parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Icono del menú: el mapa con marcador, en SVG para que tome el color del escritorio.
	 */
	private static function icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 1.5a6 6 0 0 0-6 6c0 4.5 6 11 6 11s6-6.5 6-11a6 6 0 0 0-6-6zm0 8.2A2.2 2.2 0 1 1 10 5.3a2.2 2.2 0 0 1 0 4.4z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- icono SVG del menú.
	}

	public function menu(): void {
		add_menu_page(
			__( 'Guía Viajero', 'guia-viajero' ),
			__( 'Guía Viajero', 'guia-viajero' ),
			'edit_establecimientos',
			self::SLUG,
			array( Dashboard::class, 'render' ),
			self::icon(),
			3
		);
		add_submenu_page( self::SLUG, __( 'Panel', 'guia-viajero' ), __( 'Panel', 'guia-viajero' ), 'edit_establecimientos', self::SLUG, array( Dashboard::class, 'render' ) );
	}

	public function submenus(): void {
		$pt = PostTypes::POST_TYPE;
		add_submenu_page( self::SLUG, __( 'Añadir establecimiento', 'guia-viajero' ), __( 'Añadir establecimiento', 'guia-viajero' ), 'edit_establecimientos', 'post-new.php?post_type=' . $pt );
		add_submenu_page( self::SLUG, __( 'Categorías', 'guia-viajero' ), __( 'Categorías', 'guia-viajero' ), 'manage_gv_terms', 'edit-tags.php?taxonomy=' . PostTypes::CATEGORY . '&post_type=' . $pt );
		add_submenu_page( self::SLUG, __( 'Municipios', 'guia-viajero' ), __( 'Municipios', 'guia-viajero' ), 'manage_gv_terms', 'edit-tags.php?taxonomy=' . PostTypes::TOWN . '&post_type=' . $pt );
		add_submenu_page( self::SLUG, __( 'Portada', 'guia-viajero' ), __( 'Portada', 'guia-viajero' ), 'manage_gv_settings', 'gv-portada', array( SettingsPages::class, 'render_home' ) );
		add_submenu_page( self::SLUG, __( 'Configuración', 'guia-viajero' ), __( 'Configuración', 'guia-viajero' ), 'manage_gv_settings', 'gv-configuracion', array( SettingsPages::class, 'render_settings' ) );
		add_submenu_page( self::SLUG, __( 'Meta (Facebook e Instagram)', 'guia-viajero' ), __( 'Meta', 'guia-viajero' ), 'manage_gv_settings', 'gv-meta', array( SettingsPages::class, 'render_meta' ) );
	}

	/**
	 * Mantiene abierto el menú Guía Viajero en las pantallas de fichas y términos.
	 */
	public function parent_file( string $file ): string {
		$screen = get_current_screen();
		if ( $screen && ( PostTypes::POST_TYPE === $screen->post_type || in_array( $screen->taxonomy, array( PostTypes::CATEGORY, PostTypes::TOWN ), true ) ) ) {
			return self::SLUG;
		}
		return $file;
	}

	public function submenu_file( ?string $file ): ?string {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $file;
		}
		if ( in_array( $screen->taxonomy, array( PostTypes::CATEGORY, PostTypes::TOWN ), true ) ) {
			return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=' . PostTypes::POST_TYPE;
		}
		if ( PostTypes::POST_TYPE === $screen->post_type && 'add' === $screen->action ) {
			return 'post-new.php?post_type=' . PostTypes::POST_TYPE;
		}
		return $file;
	}

	public function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$ours = str_contains( $hook, self::SLUG ) || str_contains( $hook, 'gv-' ) || PostTypes::POST_TYPE === $screen->post_type || in_array( $screen->taxonomy, array( PostTypes::CATEGORY, PostTypes::TOWN ), true );
		if ( $ours ) {
			wp_enqueue_style( 'gv-admin', GV_URL . 'assets/admin/admin.css', array(), GV_VERSION );
		}
	}
}
