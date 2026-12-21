<?php
/**
 * Encabezado: logotipo, navegación principal y botón para registrar establecimientos.
 *
 * @package GuiaViajero
 */

$gv_logo_id  = get_theme_mod( 'custom_logo' );
$gv_logo_src = $gv_logo_id ? wp_get_attachment_image_url( $gv_logo_id, 'thumbnail' ) : guia_viajero_asset( 'img/guia-viajero-logo.webp' );
?>
<!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.className = document.documentElement.className.replace(/\bno-js\b/, "js");</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenido"><?php esc_html_e( 'Saltar al contenido', 'guia-viajero' ); ?></a>
<header class="gv-header" id="top">
	<div class="gv-container gv-header-inner">
		<a class="gv-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<img src="<?php echo esc_url( $gv_logo_src ); ?>" width="44" height="44" alt="">
			<span class="gv-brand-text">
				<span class="gv-brand-name"><?php echo esc_html( guia_viajero_brand_name() ); ?></span>
				<span class="gv-brand-tag"><?php esc_html_e( 'La brújula del Quindío', 'guia-viajero' ); ?></span>
			</span>
		</a>

		<button class="gv-menu-toggle" type="button" aria-expanded="false" aria-controls="gv-nav">
			<span class="gv-burger" aria-hidden="true"><span></span><span></span><span></span></span>
			<span class="gv-menu-label"><?php esc_html_e( 'Menú', 'guia-viajero' ); ?></span>
		</button>

		<div class="gv-nav" id="gv-nav">
			<nav aria-label="<?php esc_attr_e( 'Principal', 'guia-viajero' ); ?>">
				<?php
				if ( has_nav_menu( 'primary' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'gv-menu',
							'depth'          => 1,
						)
					);
				} else {
					guia_viajero_fallback_nav();
				}
				?>
			</nav>
			<?php if ( is_user_logged_in() && class_exists( '\\GuiaViajero\\Portal\\Portal' ) ) : ?>
				<a class="gv-header-login" href="<?php echo esc_url( \GuiaViajero\Portal\Portal::url() ); ?>"><?php esc_html_e( 'Mi negocio', 'guia-viajero' ); ?></a>
			<?php elseif ( get_option( 'users_can_register' ) ) : ?>
				<a class="gv-header-login" href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Entrar', 'guia-viajero' ); ?></a>
			<?php endif; ?>
			<a class="gv-btn gv-btn-sun gv-header-cta" href="<?php echo esc_url( guia_viajero_register_url() ); ?>"><?php esc_html_e( 'Registra tu establecimiento', 'guia-viajero' ); ?></a>
		</div>
	</div>
</header>
