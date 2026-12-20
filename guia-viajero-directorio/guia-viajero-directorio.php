<?php
/**
 * Directorio de establecimientos de Guía Viajero.
 *
 * @package GuiaViajeroDirectorio
 * @wordpress-plugin
 * Plugin Name: Guía Viajero - Directorio de establecimientos
 * Description: Tarjetas de presentación digitales de establecimientos: tipo de contenido, campos de contacto y redes, plantillas de tarjeta, ficha y archivo, Open Graph y conexión con Meta (Pixel y API de Conversiones).
 * Version: 0.2.0
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Text Domain: guia-viajero-directorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GVD_VERSION', '0.2.0' );
define( 'GVD_FILE', __FILE__ );
define( 'GVD_DIR', plugin_dir_path( __FILE__ ) );
define( 'GVD_URL', plugin_dir_url( __FILE__ ) );

require_once GVD_DIR . 'includes/post-types.php';
require_once GVD_DIR . 'includes/fields.php';
require_once GVD_DIR . 'includes/data.php';
require_once GVD_DIR . 'includes/admin.php';
require_once GVD_DIR . 'includes/frontend.php';
require_once GVD_DIR . 'includes/seo.php';
require_once GVD_DIR . 'includes/meta-pixel.php';

function gvd_activate() {
	gvd_register_content();
	gvd_seed_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gvd_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
