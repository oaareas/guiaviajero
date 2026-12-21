<?php
/**
 * Encabezado común de «Mi negocio» y «Mi cuenta»: saludo y pestañas.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

use GuiaViajero\Portal\Portal;

$gvh_user    = wp_get_current_user();
$gvh_name    = $gvh_user->first_name ? $gvh_user->first_name : $gvh_user->display_name;
$gvh_account = Portal::is_account();
?>
<section class="gvp-hero">
	<div class="gv-container gvp-hero-inner">
		<div>
			<p class="gvp-kicker"><?php echo esc_html( $gvh_account ? __( 'Mi cuenta', 'guia-viajero' ) : __( 'Mi negocio', 'guia-viajero' ) ); ?></p>
			<h1>
				<?php
				if ( $gvh_account ) {
					esc_html_e( 'Tus datos de acceso', 'guia-viajero' );
				} else {
					/* translators: %s: nombre de la persona */
					printf( esc_html__( 'Hola, %s', 'guia-viajero' ), esc_html( $gvh_name ) );
				}
				?>
			</h1>
			<p class="gvp-lead"><?php echo esc_html( $gvh_account ? __( 'Tu nombre, tu correo, tu contraseña y las cuentas con las que entras.', 'guia-viajero' ) : __( 'Desde aquí envías tu negocio a Guía Viajero y sigues el estado de tus solicitudes.', 'guia-viajero' ) ); ?></p>
		</div>
		<a class="gvp-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Salir', 'guia-viajero' ); ?></a>
	</div>
	<nav class="gv-container gvp-tabs" aria-label="<?php esc_attr_e( 'Secciones de tu cuenta', 'guia-viajero' ); ?>">
		<a href="<?php echo esc_url( Portal::url() ); ?>"<?php echo $gvh_account ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Mis negocios', 'guia-viajero' ); ?></a>
		<a href="<?php echo esc_url( Portal::account_url() ); ?>"<?php echo $gvh_account ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Mi cuenta', 'guia-viajero' ); ?></a>
	</nav>
</section>
