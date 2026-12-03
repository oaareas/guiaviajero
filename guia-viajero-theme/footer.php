<?php
/**
 * Site footer.
 *
 * @package GuiaViajero
 */
?>
<footer class="site-footer">
	<div class="container footer-main">
		<div class="footer-brand">
			<a class="brand-link brand-link-light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="brand-mark" aria-hidden="true">
					<svg viewBox="0 0 42 42" fill="none"><path d="M21 3.5 24.9 17l13.6 4-13.6 4L21 38.5 17.1 25 3.5 21l13.6-4L21 3.5Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><circle cx="21" cy="21" r="3.6" fill="currentColor"/></svg>
				</span>
				<span class="brand-name"><?php bloginfo( 'name' ); ?><small><?php esc_html_e( 'Rutas con sentido', 'guia-viajero' ); ?></small></span>
			</a>
			<p><?php esc_html_e( 'Lugares que se quedan contigo. Una guía local para descubrir el corazón verde de Colombia.', 'guia-viajero' ); ?></p>
		</div>
		<div class="footer-links">
			<h2><?php esc_html_e( 'Explora', 'guia-viajero' ); ?></h2>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) ); ?>
			<?php else : ?>
				<ul>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( 'Todos los destinos', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/' ) . '#experiencias' ); ?>"><?php esc_html_e( 'Experiencias', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/' ) . '#sobre-la-guia' ); ?>"><?php esc_html_e( 'Sobre la guía', 'guia-viajero' ); ?></a></li>
				</ul>
			<?php endif; ?>
		</div>
		<div class="footer-note">
			<span class="footer-kicker"><?php esc_html_e( 'Viaja despacio. Mira de cerca.', 'guia-viajero' ); ?></span>
			<p><?php esc_html_e( 'Apoya a quienes hacen especial cada rincón del Quindío.', 'guia-viajero' ); ?></p>
			<a class="footer-up" href="#top" aria-label="<?php esc_attr_e( 'Volver arriba', 'guia-viajero' ); ?>">↑</a>
		</div>
	</div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
		<span><?php esc_html_e( 'Hecho para descubrir el Quindío', 'guia-viajero' ); ?> <span aria-hidden="true">♥</span></span>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
