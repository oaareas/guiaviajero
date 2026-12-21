<?php
/**
 * Pie de página: marca, navegación del directorio, enlaces de Guía Viajero, contacto y legales.
 * Contacto y redes se configuran en Guía Viajero → Configuración; los enlaces, en Apariencia → Menús.
 *
 * @package GuiaViajero
 */

$gv_cats    = array_slice( guia_viajero_terms( 'categoria_establecimiento', true ), 0, 5 );
$gv_about   = (string) guia_viajero_setting( 'about', __( 'El directorio digital para descubrir y conectar con los lugares del Quindío.', 'guia-viajero' ) );
$gv_email   = (string) guia_viajero_setting( 'contact_email' );
$gv_phone   = (string) guia_viajero_setting( 'contact_phone' );
$gv_wa      = (string) guia_viajero_setting( 'contact_whatsapp' );
$gv_address = (string) guia_viajero_setting( 'contact_address', __( 'Armenia, Quindío', 'guia-viajero' ) );
$gv_wa_link = $gv_wa && function_exists( 'gvd_whatsapp_link' ) ? gvd_whatsapp_link( $gv_wa ) : '';
$gv_nets    = guia_viajero_brand_networks();
?>
<footer class="gv-footer" id="plataforma">
	<div class="gv-container gv-footer-grid">
		<div class="gv-footer-brand">
			<a class="gv-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img src="<?php echo esc_url( guia_viajero_asset( 'img/guia-viajero-logo.webp' ) ); ?>" width="40" height="40" alt="">
				<span class="gv-brand-name"><?php echo esc_html( guia_viajero_brand_name() ); ?></span>
			</a>
			<p><?php echo esc_html( $gv_about ); ?></p>
			<?php if ( $gv_nets ) : ?>
				<ul class="gv-social">
					<?php foreach ( $gv_nets as $gv_net ) : ?>
						<li><a href="<?php echo esc_url( $gv_net['url'] ); ?>" target="_blank" rel="noopener"><?php echo guia_viajero_icon( $gv_net['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php echo esc_html( $gv_net['label'] ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php if ( $gv_cats ) : ?>
			<nav class="gv-footer-col" aria-labelledby="gv-f-dir">
				<h2 id="gv-f-dir"><?php esc_html_e( 'Directorio', 'guia-viajero' ); ?></h2>
				<ul>
					<?php foreach ( $gv_cats as $gv_cat ) : ?>
						<li><a href="<?php echo esc_url( $gv_cat['url'] ); ?>"><?php echo esc_html( $gv_cat['name'] ); ?></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url( guia_viajero_directory_url() ); ?>"><?php esc_html_e( 'Todo el directorio', 'guia-viajero' ); ?></a></li>
				</ul>
			</nav>
		<?php endif; ?>

		<nav class="gv-footer-col" aria-labelledby="gv-f-gv">
			<h2 id="gv-f-gv"><?php echo esc_html( guia_viajero_brand_name() ); ?></h2>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) ); ?>
			<?php else : ?>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/#como-funciona' ) ); ?>"><?php esc_html_e( 'Cómo funciona', 'guia-viajero' ); ?></a></li>
					<li><a href="<?php echo esc_url( guia_viajero_register_url() ); ?>"><?php esc_html_e( 'Registra tu establecimiento', 'guia-viajero' ); ?></a></li>
				</ul>
			<?php endif; ?>
		</nav>

		<div class="gv-footer-col">
			<h2><?php esc_html_e( 'Contacto', 'guia-viajero' ); ?></h2>
			<ul>
				<?php if ( $gv_email ) : ?>
					<li><a href="<?php echo esc_url( 'mailto:' . $gv_email ); ?>"><?php echo esc_html( $gv_email ); ?></a></li>
				<?php endif; ?>
				<?php if ( $gv_wa_link ) : ?>
					<li><a href="<?php echo esc_url( $gv_wa_link ); ?>" target="_blank" rel="noopener"><?php echo esc_html( 'WhatsApp ' . $gv_wa ); ?></a></li>
				<?php endif; ?>
				<?php if ( $gv_phone ) : ?>
					<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $gv_phone ) ); ?>"><?php echo esc_html( $gv_phone ); ?></a></li>
				<?php endif; ?>
				<li class="gv-muted"><?php echo esc_html( $gv_address ); ?></li>
			</ul>
		</div>
	</div>
	<div class="gv-container gv-footer-bottom">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( guia_viajero_brand_name() ); ?> · <?php esc_html_e( 'Quindío, Colombia', 'guia-viajero' ); ?></span>
		<?php if ( has_nav_menu( 'legal' ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Legal', 'guia-viajero' ); ?>"><?php wp_nav_menu( array( 'theme_location' => 'legal', 'container' => false, 'depth' => 1, 'menu_class' => 'gv-legal' ) ); ?></nav>
		<?php elseif ( get_privacy_policy_url() ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Legal', 'guia-viajero' ); ?>"><ul class="gv-legal"><li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Política de privacidad', 'guia-viajero' ); ?></a></li></ul></nav>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
