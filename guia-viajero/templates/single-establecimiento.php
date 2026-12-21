<?php
/**
 * Ficha individual de un establecimiento.
 *
 * Cada bloque aparece solo si tiene datos. El estado «abierto ahora» lo calcula el navegador
 * (hora de Colombia) para que la caché de páginas no muestre un estado viejo.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

use GuiaViajero\Fields\Registry;
use GuiaViajero\Frontend\Templates;

get_header();

while ( have_posts() ) :
	the_post();
	$e        = gv_establishment( get_the_ID() );
	$gv_id    = (int) $e['id'];
	$gv_p     = $e['primary'];
	$gv_hours = Templates::hours_for_js( $gv_id );
	$gv_desc  = trim( (string) get_the_content() );
	$gv_rnt   = (string) get_post_meta( $gv_id, Registry::meta_key( 'rnt' ), true );
	$gv_src   = (string) get_post_meta( $gv_id, Registry::meta_key( 'fuente' ), true );
	$gv_reg   = (string) gv_setting( 'register_url' );
	$gv_nets  = array_diff_key( $e['networks'], array( 'web' => 1 ) );
	$gv_cat_l = $e['category_slug'] ? get_term_link( $e['category_slug'], 'categoria_establecimiento' ) : '';
	$gv_ev    = array(
		'whatsapp'    => array( 'Contact', 'wa' ),
		'llamar'      => array( 'Contact', 'tel' ),
		'web'         => array( 'ViewService', 'web' ),
		'como-llegar' => array( 'FindLocation', 'mapa' ),
	)[ $gv_p['kind'] ] ?? array( 'Contact', $gv_p['kind'] );

	$gv_crumbs = array( array( __( 'Inicio', 'guia-viajero' ), home_url( '/' ) ), array( __( 'Directorio', 'guia-viajero' ), gv_directory_url() ) );
	if ( $e['category'] && ! is_wp_error( $gv_cat_l ) ) {
		$gv_crumbs[] = array( $e['category'], (string) $gv_cat_l );
	}
	$gv_crumbs[] = array( $e['name'], '' );

	$gv_info = array_filter(
		array(
			__( 'Tipo de servicio', 'guia-viajero' )   => $e['type'],
			__( 'Medios de pago', 'guia-viajero' )     => implode( ', ', $e['payments'] ),
			__( 'Servicios', 'guia-viajero' )          => implode( ', ', $e['extras'] ),
			__( 'Recomendaciones', 'guia-viajero' )    => $e['recommend'],
			__( 'Otros datos', 'guia-viajero' )        => $e['other'],
			__( 'Registro Nacional de Turismo', 'guia-viajero' ) => $gv_rnt && ! str_contains( $e['other'], $gv_rnt ) ? $gv_rnt : '',
		)
	);
	?>
<main id="contenido" class="gvd gvd-single">
	<div class="gvd-wrap">
		<?php Templates::breadcrumbs( $gv_crumbs ); ?>

		<section class="gvd-hero" aria-labelledby="gvd-title">
			<?php echo Templates::logo( $e, 'gvd-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="gvd-hero-id">
				<?php if ( $e['category'] || $e['type'] ) : ?>
					<ul class="gvd-tags">
						<?php if ( $e['category'] ) : ?>
							<li><?php echo esc_html( $e['category'] ); ?></li>
						<?php endif; ?>
						<?php if ( $e['type'] ) : ?>
							<li><?php echo esc_html( $e['type'] ); ?></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
				<h1 id="gvd-title"><?php echo esc_html( $e['name'] ); ?></h1>
				<p class="gvd-where">
					<?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $e['municipio'] ? $e['municipio'] . ', Quindío' : 'Quindío' ); ?></span>
					<?php if ( $gv_hours ) : ?>
						<span class="gvd-now" data-gvd-hours="<?php echo esc_attr( (string) wp_json_encode( $gv_hours ) ); ?>" data-gvd-long hidden> · <span data-gvd-hours-text></span></span>
					<?php endif; ?>
				</p>
			</div>
			<div class="gvd-hero-actions">
				<a class="gvd-btn gvd-btn-primary<?php echo 'whatsapp' === $gv_p['kind'] ? ' is-wa' : ''; ?>" href="<?php echo esc_url( $gv_p['url'] ); ?>"<?php echo 'llamar' !== $gv_p['kind'] ? ' target="_blank" rel="noopener"' : ''; ?> <?php echo gvd_track( $gv_ev[0], $gv_ev[1], $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( array( 'whatsapp' => 'wa', 'llamar' => 'tel', 'web' => 'web' )[ $gv_p['kind'] ] ?? 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $gv_p['label'] ); ?></a>
				<?php if ( 'como-llegar' !== $gv_p['kind'] && $e['maps'] ) : ?>
					<a class="gvd-btn gvd-btn-ghost" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'FindLocation', 'mapa', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Cómo llegar', 'guia-viajero' ); ?></a>
				<?php endif; ?>
				<button type="button" class="gvd-btn gvd-btn-icon" data-gvd-share data-url="<?php echo esc_url( $e['url'] ); ?>" data-title="<?php echo esc_attr( $e['name'] ); ?>" data-gvd-id="<?php echo (int) $gv_id; ?>"><?php echo gvd_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Compartir ficha', 'guia-viajero' ); ?></span></button>
				<p class="gvd-share-status" role="status"></p>
			</div>
		</section>

		<div class="gvd-layout">
			<div class="gvd-main">
				<?php if ( $gv_desc || $e['excerpt'] ) : ?>
					<section class="gvd-box">
						<h2><?php esc_html_e( 'Descripción', 'guia-viajero' ); ?></h2>
						<div class="gvd-prose">
							<?php
							if ( $gv_desc ) {
								the_content();
							} else {
								echo '<p>' . esc_html( wp_strip_all_tags( $e['excerpt'] ) ) . '</p>';
							}
							?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( $e['hours'] || $e['hours_note'] ) : ?>
					<section class="gvd-box">
						<h2><?php esc_html_e( 'Horarios', 'guia-viajero' ); ?></h2>
						<?php if ( $e['hours'] ) : ?>
							<table class="gvd-hours" data-gvd-week>
								<caption class="screen-reader-text"><?php esc_html_e( 'Horario semanal', 'guia-viajero' ); ?></caption>
								<tbody>
									<?php foreach ( $e['hours'] as $gv_key => $gv_day ) : ?>
										<tr data-day="<?php echo esc_attr( (string) $gv_key ); ?>"<?php echo ( in_array( $gv_day['value'], array( 'Cerrado', __( 'Cerrado', 'guia-viajero' ) ), true ) ) ? ' class="is-closed"' : ''; ?>>
											<th scope="row"><?php echo esc_html( $gv_day['label'] ); ?></th>
											<td><?php echo esc_html( $gv_day['value'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
						<?php if ( $e['hours_note'] ) : ?>
							<p class="gvd-note"><?php echo esc_html( $e['hours_note'] ); ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $e['services'] ) : ?>
					<section class="gvd-box">
						<h2><?php esc_html_e( 'Menú, catálogo y reservas', 'guia-viajero' ); ?></h2>
						<ul class="gvd-links">
							<?php foreach ( $e['services'] as $gv_key => $gv_s ) : ?>
								<li><a href="<?php echo esc_url( $gv_s['url'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'reservas_url' === $gv_key ? 'Schedule' : 'ViewService', $gv_key, $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gv_s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><b><?php echo esc_html( $gv_s['tag'] ); ?></b><span><?php echo esc_html( $gv_s['action'] ); ?> <span aria-hidden="true">→</span></span><span class="screen-reader-text"> <?php esc_html_e( '(se abre en otra pestaña)', 'guia-viajero' ); ?></span></a></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $gv_info ) : ?>
					<section class="gvd-box">
						<h2><?php esc_html_e( 'Información adicional', 'guia-viajero' ); ?></h2>
						<dl class="gvd-dl">
							<?php foreach ( $gv_info as $gv_label => $gv_value ) : ?>
								<div><dt><?php echo esc_html( $gv_label ); ?></dt><dd><?php echo nl2br( esc_html( $gv_value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>
			</div>

			<aside class="gvd-side" aria-label="<?php esc_attr_e( 'Contacto y ubicación', 'guia-viajero' ); ?>">
				<section class="gvd-box">
					<h2><?php esc_html_e( 'Contacto', 'guia-viajero' ); ?></h2>
					<ul class="gvd-contact">
						<?php if ( $e['address'] || $e['municipio'] ) : ?>
							<li><?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $e['address'] ); ?><?php if ( $e['municipio'] ) : ?><span class="gvd-sub"><?php echo esc_html( $e['municipio'] . ', Quindío' ); ?></span><?php endif; ?></span></li>
						<?php endif; ?>
						<?php foreach ( $e['phones'] as $gv_phone ) : ?>
							<li><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="<?php echo esc_url( gvd_tel_link( $gv_phone ) ); ?>" <?php echo gvd_track( 'Contact', 'tel', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $gv_phone ); ?></a></li>
						<?php endforeach; ?>
						<?php if ( $e['wa_link'] ) : ?>
							<li><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'Contact', 'wa', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( 'WhatsApp ' . $e['whatsapp'] ); ?></a></li>
						<?php endif; ?>
						<?php if ( $e['email'] ) : ?>
							<li><?php echo gvd_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a class="gvd-break" href="<?php echo esc_url( 'mailto:' . $e['email'] ); ?>" <?php echo gvd_track( 'Contact', 'correo', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $e['email'] ); ?></a></li>
						<?php endif; ?>
						<?php if ( $e['web'] ) : ?>
							<li><?php echo gvd_icon( 'web' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a class="gvd-break" href="<?php echo esc_url( $e['web'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'ViewService', 'web', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $e['networks']['web']['handle'] ?? $e['web'] ); ?></a></li>
						<?php endif; ?>
					</ul>
					<?php if ( $gv_nets ) : ?>
						<h3 class="gvd-h3"><?php esc_html_e( 'Redes sociales', 'guia-viajero' ); ?></h3>
						<ul class="gvd-chips">
							<?php foreach ( $gv_nets as $gv_key => $gv_net ) : ?>
								<li><a class="gvd-chip" href="<?php echo esc_url( $gv_net['url'] ); ?>" target="_blank" rel="noopener nofollow" <?php echo gvd_track( 'ViewSocial', $gv_key, $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gv_net['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $gv_net['label'] ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<?php if ( $e['maps'] ) : ?>
					<section class="gvd-box">
						<h2><?php esc_html_e( 'Ubicación', 'guia-viajero' ); ?></h2>
						<div class="gvd-map" aria-hidden="true"><i></i><i></i><?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php if ( $e['directions'] ) : ?>
							<p class="gvd-note"><?php echo esc_html( $e['directions'] ); ?></p>
						<?php endif; ?>
						<a class="gvd-btn gvd-btn-primary gvd-btn-block" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'FindLocation', 'mapa', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Abrir en el mapa', 'guia-viajero' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(se abre en otra pestaña)', 'guia-viajero' ); ?></span></a>
					</section>
				<?php endif; ?>

				<section class="gvd-box is-soft">
					<h2 class="gvd-h3"><?php esc_html_e( '¿Es tu establecimiento?', 'guia-viajero' ); ?></h2>
					<p><?php esc_html_e( 'Agrega WhatsApp, redes, logotipo y menú para que más viajeros te contacten.', 'guia-viajero' ); ?></p>
					<a class="gvd-link" href="<?php echo esc_url( $gv_reg ?: home_url( '/#negocios' ) ); ?>"><?php esc_html_e( 'Actualizar esta ficha', 'guia-viajero' ); ?> <span aria-hidden="true">→</span></a>
				</section>

				<?php if ( $gv_src && Registry::is_url( $gv_src ) ) : ?>
					<p class="gvd-source"><?php esc_html_e( 'Fuente de los datos:', 'guia-viajero' ); ?> <a href="<?php echo esc_url( $gv_src ); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html( (string) wp_parse_url( $gv_src, PHP_URL_HOST ) ); ?></a></p>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</main>
	<?php
endwhile;

get_footer();
