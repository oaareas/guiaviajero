<?php
/**
 * Site footer.
 *
 * @package GuiaViajero
 */

$gv_dir_url = guia_viajero_directory_url();
$gv_home    = home_url( '/' );
$gv_cats    = guia_viajero_place_terms( 'categoria_establecimiento' );
?>
<footer class="site-footer">
	<div class="flag-stripe" aria-hidden="true"><span></span><span></span><span></span></div>
	<div class="container footer-main">
		<div class="footer-brand">
			<span class="logo-disc"><img src="<?php echo esc_url( guia_viajero_asset( 'img/guia-viajero-logo.webp' ) ); ?>" width="54" height="54" alt="<?php echo esc_attr( guia_viajero_brand_name() ); ?>"></span>
			<p><?php esc_html_e( 'Guía Viajero conecta a quienes visitan el Quindío con los lugares que lo hacen especial.', 'guia-viajero' ); ?></p>
		</div>
		<div class="footer-links">
			<h2><?php esc_html_e( 'Directorio', 'guia-viajero' ); ?></h2>
			<ul>
				<?php foreach ( array_slice( $gv_cats, 0, 4 ) as $gv_cat ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $gv_cat ) ); ?>"><?php echo esc_html( $gv_cat->name ); ?></a></li>
				<?php endforeach; ?>
				<li><a href="<?php echo esc_url( $gv_dir_url ); ?>"><?php esc_html_e( 'Todo el directorio', 'guia-viajero' ); ?></a></li>
			</ul>
		</div>
		<div class="footer-links">
			<h2><?php esc_html_e( 'Explora', 'guia-viajero' ); ?></h2>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) ); ?>
			<?php else : ?>
				<ul>
					<li><a href="<?php echo esc_url( $gv_home . '#municipios' ); ?>"><?php esc_html_e( 'Municipios', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( $gv_home . '#planea' ); ?>"><?php esc_html_e( 'Planea tu viaje', 'guia-viajero' ); ?></a></li>
					<?php if ( post_type_exists( 'destino' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( 'Destinos', 'guia-viajero' ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</div>
		<div class="footer-links">
			<h2><?php echo esc_html( guia_viajero_brand_name() ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( $gv_home . '#negocios' ); ?>"><?php esc_html_e( 'Registra tu negocio', 'guia-viajero' ); ?></a></li>
				<?php if ( get_privacy_policy_url() ) : ?>
					<li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacidad', 'guia-viajero' ); ?></a></li>
				<?php endif; ?>
				<li><a href="#top"><?php esc_html_e( 'Volver arriba ↑', 'guia-viajero' ); ?></a></li>
			</ul>
		</div>
	</div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( guia_viajero_brand_name() ); ?> · <?php esc_html_e( 'Quindío, Colombia', 'guia-viajero' ); ?></span>
		<span><?php esc_html_e( 'Datos de establecimientos: Registro Nacional de Turismo y fuentes oficiales', 'guia-viajero' ); ?></span>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
