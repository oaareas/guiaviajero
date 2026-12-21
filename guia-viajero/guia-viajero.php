<?php
/**
 * Plugin Name:       Guía Viajero
 * Description:       Administración del directorio de Guía Viajero: establecimientos, municipios, categorías, tarjetas digitales, portada, configuración, buscador, SEO, conexión con Meta y acceso de dueños de negocios (Google y Facebook).
 * Version:           1.2.3
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Guía Viajero
 * Text Domain:       guia-viajero
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GV_VERSION', '1.2.3' );
define( 'GV_FILE', __FILE__ );
define( 'GV_DIR', plugin_dir_path( __FILE__ ) );
define( 'GV_URL', plugin_dir_url( __FILE__ ) );
define( 'GV_LEGACY_PLUGIN', 'guia-viajero-directorio/guia-viajero-directorio.php' );

spl_autoload_register(
	static function ( string $class ): void {
		if ( ! str_starts_with( $class, 'GuiaViajero\\' ) ) {
			return;
		}
		$file = GV_DIR . 'src/' . str_replace( '\\', '/', substr( $class, 12 ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'GuiaViajero\\Upgrade\\Migrator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GuiaViajero\\Upgrade\\Migrator', 'deactivate' ) );

/*
 * Relevo del plugin anterior «Guía Viajero - Directorio de establecimientos».
 * Ambos registran el mismo tipo de contenido y las mismas funciones gvd_*, así que no pueden convivir:
 * si el anterior sigue cargado, este se queda en espera (sin registrar nada) y avisa en el escritorio.
 * Al activar este plugin, el anterior se desactiva en el mismo paso (ver Migrator::activate). Los datos no se tocan.
 */
if ( function_exists( 'gvd_register_content' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Guía Viajero está en espera porque «Guía Viajero - Directorio de establecimientos» sigue activo. Desactiva ese plugin para que Guía Viajero tome el relevo; los datos se conservan.', 'guia-viajero' ) . '</p></div>';
			}
		}
	);
	return;
}

require GV_DIR . 'src/functions.php';

add_action( 'plugins_loaded', array( GuiaViajero\Plugin::instance(), 'boot' ) );
