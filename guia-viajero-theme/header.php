<?php
/**
 * Site header.
 *
 * @package GuiaViajero
 */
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
<div class="topbar">
	<div class="container topbar-inner">
		<span><span class="topbar-dot" aria-hidden="true"></span><?php esc_html_e( 'Una guía para viajar mejor', 'guia-viajero' ); ?></span>
		<span class="topbar-location"><?php esc_html_e( 'Quindío, Colombia', 'guia-viajero' ); ?></span>
	</div>
</div>
<header class="site-header">
	<div class="container header-inner">
		<div class="brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="brand-mark" aria-hidden="true">
						<svg viewBox="0 0 42 42" fill="none"><path d="M21 3.5 24.9 17l13.6 4-13.6 4L21 38.5 17.1 25 3.5 21l13.6-4L21 3.5Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><circle cx="21" cy="21" r="3.6" fill="currentColor"/></svg>
					</span>
					<span class="brand-name"><?php bloginfo( 'name' ); ?><small><?php esc_html_e( 'Rutas con sentido', 'guia-viajero' ); ?></small></span>
				</a>
			<?php endif; ?>
		</div>

		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation">
			<span class="screen-reader-text"><?php esc_html_e( 'Abrir menú', 'guia-viajero' ); ?></span>
			<span></span><span></span>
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
					<li><a href="<?php echo esc_url( home_url( '/' ) . '#destinos' ); ?>"><?php esc_html_e( 'Destinos', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/' ) . '#experiencias' ); ?>"><?php esc_html_e( 'Experiencias', 'guia-viajero' ); ?></a></li>
					<?php if ( post_type_exists( 'establecimiento' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'establecimiento' ) ); ?>"<?php echo is_post_type_archive( 'establecimiento' ) || is_singular( 'establecimiento' ) || is_tax( 'categoria_establecimiento' ) ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Directorio', 'guia-viajero' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( home_url( '/' ) . '#sobre-la-guia' ); ?>"><?php esc_html_e( 'La guía', 'guia-viajero' ); ?></a></li>
				</ul>
			<?php endif; ?>
			<a class="header-cta" href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( 'Explorar lugares', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
		</nav>
	</div>
</header>
