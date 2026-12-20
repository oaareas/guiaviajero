<?php
/**
 * Site header.
 *
 * @package GuiaViajero
 */

$gv_logo_id  = get_theme_mod( 'custom_logo' );
$gv_logo_src = $gv_logo_id ? wp_get_attachment_image_url( $gv_logo_id, 'medium' ) : guia_viajero_asset( 'img/guia-viajero-logo.webp' );
$gv_dir_url  = guia_viajero_directory_url();
$gv_home     = home_url( '/' );
$gv_in_dir   = is_post_type_archive( 'establecimiento' ) || is_singular( 'establecimiento' ) || is_tax( 'categoria_establecimiento' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenido"><?php esc_html_e( 'Saltar al contenido', 'guia-viajero' ); ?></a>
<header class="site-header" id="top">
	<div class="container header-inner">
		<a class="brand-link" href="<?php echo esc_url( $gv_home ); ?>" rel="home">
			<img class="brand-mark" src="<?php echo esc_url( $gv_logo_src ); ?>" width="50" height="50" alt="">
			<span class="brand-name"><?php echo esc_html( guia_viajero_brand_name() ); ?><small><?php esc_html_e( 'La brújula del Quindío', 'guia-viajero' ); ?></small></span>
		</a>

		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation">
			<span class="screen-reader-text"><?php esc_html_e( 'Abrir menú', 'guia-viajero' ); ?></span>
			<span></span><span></span><span></span>
		</button>

		<nav class="primary-navigation" id="primary-navigation" aria-label="<?php esc_attr_e( 'Navegación principal', 'guia-viajero' ); ?>">
			<?php if ( has_nav_menu( 'primary' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'nav-links',
						'depth'          => 1,
					)
				);
				?>
			<?php else : ?>
				<ul class="nav-links">
					<li><a href="<?php echo esc_url( $gv_dir_url ); ?>"<?php echo $gv_in_dir ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Directorio', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( $gv_home . '#municipios' ); ?>"><?php esc_html_e( 'Municipios', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( $gv_home . '#planea' ); ?>"><?php esc_html_e( 'Planea tu viaje', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( $gv_home . '#negocios' ); ?>"><?php esc_html_e( 'Para negocios', 'guia-viajero' ); ?></a></li>
				</ul>
			<?php endif; ?>
			<a class="btn btn-sun header-cta" href="<?php echo esc_url( $gv_home . '#negocios' ); ?>"><?php esc_html_e( 'Registra tu negocio', 'guia-viajero' ); ?></a>
		</nav>
	</div>
</header>
