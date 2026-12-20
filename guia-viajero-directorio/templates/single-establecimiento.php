<?php
/**
 * Ficha completa: tarjeta de presentación ampliada, secciones de información, presencia digital y compartir.
 *
 * Cada sección solo aparece si tiene datos.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$e         = gvd_get();
	$gvd_today = array_keys( gvd_days() )[ (int) wp_date( 'N' ) - 1 ];
	$gvd_share = rawurlencode( $e['url'] );
	$gvd_text  = rawurlencode( $e['name'] . ( $e['municipio'] ? ' · ' . $e['municipio'] : '' ) );
	$gvd_content = trim( get_the_content() );
	$gvd_has_info = $e['hours'] || $e['hours_note'] || $e['payments'] || $e['recommend'] || $e['other'];
	$gvd_track = static function ( $event, $action ) use ( $e ) {
		return gvd_track( $event, $action, $e['id'] );
	};
	?>
<main id="contenido" class="gvd gvd-single">
	<div class="gvd-fband">
		<div class="container">
			<a class="gvd-back" href="<?php echo esc_url( get_post_type_archive_link( 'establecimiento' ) ); ?>"><?php echo gvd_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Volver al directorio', 'guia-viajero-directorio' ); ?></a>
			<article class="gvd-bizcard">
				<?php echo gvd_logo( $e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div>
					<h1><?php echo esc_html( $e['name'] ); ?></h1>
					<?php if ( $e['category'] || $e['municipio'] ) : ?>
						<span class="gvd-cat"><?php echo esc_html( implode( ' · ', array_filter( array( $e['category'], $e['municipio'] ) ) ) ); ?></span>
					<?php endif; ?>
					<?php if ( $e['excerpt'] ) : ?>
						<p class="gvd-lead-text"><?php echo esc_html( $e['excerpt'] ); ?></p>
					<?php endif; ?>
					<div class="gvd-acts">
						<?php if ( $e['wa_link'] ) : ?>
							<a class="gvd-btn" href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Contact', 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>WhatsApp</a>
						<?php endif; ?>
						<?php if ( $e['phones'] ) : ?>
							<a class="gvd-btn<?php echo $e['wa_link'] ? ' is-outline' : ''; ?>" href="<?php echo esc_url( gvd_tel_link( $e['phones'][0] ) ); ?>" <?php echo $gvd_track( 'Contact', 'llamar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Llamar', 'guia-viajero-directorio' ); ?></a>
						<?php endif; ?>
						<?php if ( $e['maps'] ) : ?>
							<a class="gvd-btn is-outline" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'FindLocation', 'como-llegar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Cómo llegar', 'guia-viajero-directorio' ); ?></a>
						<?php endif; ?>
						<a class="gvd-btn is-outline" href="#compartir"><?php echo gvd_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Compartir', 'guia-viajero-directorio' ); ?></a>
					</div>
				</div>
			</article>
		</div>
	</div>

	<div class="gvd-fbody">
		<div class="container gvd-cols">
			<div>
				<?php if ( $gvd_content ) : ?>
					<section class="gvd-sec gvd-content" aria-labelledby="gvd-s-desc">
						<h2 id="gvd-s-desc"><?php esc_html_e( 'Descripción', 'guia-viajero-directorio' ); ?></h2>
						<?php the_content(); ?>
					</section>
				<?php endif; ?>

				<?php if ( $e['whatsapp'] || $e['phones'] || $e['email'] ) : ?>
					<section class="gvd-sec" aria-labelledby="gvd-s-contacto">
						<h2 id="gvd-s-contacto"><?php esc_html_e( 'Contacto', 'guia-viajero-directorio' ); ?></h2>
						<div class="gvd-list">
							<?php if ( $e['wa_link'] ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Contact', 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small>WhatsApp</small><b><?php echo esc_html( $e['whatsapp'] ); ?></b></span></a>
							<?php endif; ?>
							<?php foreach ( $e['phones'] as $gvd_phone ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( gvd_tel_link( $gvd_phone ) ); ?>" <?php echo $gvd_track( 'Contact', 'llamar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php esc_html_e( 'Teléfono', 'guia-viajero-directorio' ); ?></small><b><?php echo esc_html( $gvd_phone ); ?></b></span></a>
							<?php endforeach; ?>
							<?php if ( $e['email'] ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( 'mailto:' . $e['email'] ); ?>" <?php echo $gvd_track( 'Contact', 'correo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php esc_html_e( 'Correo electrónico', 'guia-viajero-directorio' ); ?></small><b><?php echo esc_html( antispambot( $e['email'] ) ); ?></b></span></a>
							<?php endif; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( $e['services'] || $e['extras'] ) : ?>
					<section class="gvd-sec" aria-labelledby="gvd-s-servicios">
						<h2 id="gvd-s-servicios"><?php esc_html_e( 'Servicios', 'guia-viajero-directorio' ); ?></h2>
						<?php if ( $e['services'] ) : ?>
							<div class="gvd-list">
								<?php foreach ( $e['services'] as $gvd_key => $gvd_svc ) : ?>
									<a class="gvd-li" href="<?php echo esc_url( $gvd_svc['url'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'reservas_url' === $gvd_key ? 'Schedule' : 'ViewService', $gvd_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gvd_svc['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php echo esc_html( $gvd_svc['label'] ); ?></small><b><?php echo esc_html( $gvd_svc['action'] ); ?></b></span></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( $e['extras'] ) : ?>
							<h3><?php esc_html_e( 'Servicios adicionales', 'guia-viajero-directorio' ); ?></h3>
							<ul class="gvd-chips">
								<?php foreach ( $e['extras'] as $gvd_x ) : ?>
									<li><?php echo esc_html( $gvd_x ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $e['address'] || $e['maps'] || $e['directions'] ) : ?>
					<section class="gvd-sec" aria-labelledby="gvd-s-ubicacion">
						<h2 id="gvd-s-ubicacion"><?php esc_html_e( 'Ubicación', 'guia-viajero-directorio' ); ?></h2>
						<div class="gvd-list">
							<?php if ( $e['address'] ) : ?>
								<div class="gvd-li"><?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php esc_html_e( 'Dirección', 'guia-viajero-directorio' ); ?></small><b><?php echo esc_html( implode( ', ', array_filter( array( $e['address'], $e['municipio'] ) ) ) ); ?></b></span></div>
							<?php endif; ?>
							<?php if ( $e['maps'] ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'FindLocation', 'como-llegar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small>Google Maps</small><b><?php esc_html_e( 'Abrir indicaciones', 'guia-viajero-directorio' ); ?></b></span></a>
							<?php endif; ?>
						</div>
						<?php if ( $e['directions'] ) : ?>
							<p class="gvd-note"><strong><?php esc_html_e( 'Cómo llegar:', 'guia-viajero-directorio' ); ?></strong> <?php echo esc_html( $e['directions'] ); ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $gvd_has_info ) : ?>
					<section class="gvd-sec" aria-labelledby="gvd-s-info">
						<h2 id="gvd-s-info"><?php esc_html_e( 'Información complementaria', 'guia-viajero-directorio' ); ?></h2>
						<?php if ( $e['hours'] ) : ?>
							<h3><?php esc_html_e( 'Horarios', 'guia-viajero-directorio' ); ?></h3>
							<table class="gvd-hours">
								<caption class="screen-reader-text"><?php esc_html_e( 'Horario por día', 'guia-viajero-directorio' ); ?></caption>
								<tbody>
									<?php foreach ( $e['hours'] as $gvd_day => $gvd_h ) : ?>
										<tr<?php echo $gvd_day === $gvd_today ? ' class="is-today"' : ''; ?>>
											<th scope="row"><?php echo esc_html( $gvd_h['label'] ); ?><?php echo $gvd_day === $gvd_today ? ' <span>(' . esc_html__( 'hoy', 'guia-viajero-directorio' ) . ')</span>' : ''; ?></th>
											<td><?php echo esc_html( $gvd_h['value'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
						<?php if ( $e['hours_note'] ) : ?>
							<p class="gvd-note"><?php echo esc_html( $e['hours_note'] ); ?></p>
						<?php endif; ?>
						<?php if ( $e['payments'] ) : ?>
							<h3><?php esc_html_e( 'Medios de pago', 'guia-viajero-directorio' ); ?></h3>
							<ul class="gvd-chips">
								<?php foreach ( $e['payments'] as $gvd_p ) : ?>
									<li><?php echo esc_html( $gvd_p ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( $e['recommend'] ) : ?>
							<h3><?php esc_html_e( 'Recomendaciones', 'guia-viajero-directorio' ); ?></h3>
							<p class="gvd-note"><?php echo nl2br( esc_html( $e['recommend'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
						<?php endif; ?>
						<?php if ( $e['other'] ) : ?>
							<h3><?php esc_html_e( 'Otros datos', 'guia-viajero-directorio' ); ?></h3>
							<p class="gvd-note"><?php echo nl2br( esc_html( $e['other'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>
			</div>

			<aside class="gvd-aside" id="compartir" aria-label="<?php esc_attr_e( 'Redes y compartir', 'guia-viajero-directorio' ); ?>">
				<?php if ( $e['networks'] || $e['wa_link'] ) : ?>
					<div class="gvd-panel">
						<h2><?php esc_html_e( 'Presencia digital', 'guia-viajero-directorio' ); ?></h2>
						<div class="gvd-list is-single">
							<?php if ( $e['wa_link'] ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Contact', 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small>WhatsApp</small><b><?php echo esc_html( $e['whatsapp'] ); ?></b></span></a>
							<?php endif; ?>
							<?php foreach ( $e['networks'] as $gvd_key => $gvd_net ) : ?>
								<a class="gvd-li" href="<?php echo esc_url( $gvd_net['url'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'ViewSocial', $gvd_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gvd_net['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php echo esc_html( $gvd_net['label'] ); ?></small><b><?php echo esc_html( $gvd_net['handle'] ); ?></b></span></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="gvd-panel">
					<h2><?php esc_html_e( 'Compartir esta ficha', 'guia-viajero-directorio' ); ?></h2>
					<div class="gvd-share">
						<a class="gvd-btn is-outline" href="<?php echo esc_url( 'https://wa.me/?text=' . $gvd_text . '%20' . $gvd_share ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Share', 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>WhatsApp</a>
						<a class="gvd-btn is-outline" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $gvd_share ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Share', 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'fb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Facebook</a>
						<a class="gvd-btn is-outline" href="<?php echo esc_url( 'https://x.com/intent/post?url=' . $gvd_share . '&text=' . $gvd_text ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Share', 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>X</a>
						<a class="gvd-btn is-outline" href="<?php echo esc_url( 'https://t.me/share/url?url=' . $gvd_share . '&text=' . $gvd_text ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Share', 'telegram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'tg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Telegram</a>
						<a class="gvd-btn is-outline" href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $gvd_share ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Share', 'linkedin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'in' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>LinkedIn</a>
						<button class="gvd-btn is-outline" type="button" data-gvd-native hidden data-title="<?php echo esc_attr( $e['name'] ); ?>" data-url="<?php echo esc_url( $e['url'] ); ?>"><?php echo gvd_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Más', 'guia-viajero-directorio' ); ?></button>
					</div>
					<div class="gvd-copy">
						<label class="screen-reader-text" for="gvd-link"><?php esc_html_e( 'Enlace de la ficha', 'guia-viajero-directorio' ); ?></label>
						<input id="gvd-link" type="text" readonly value="<?php echo esc_url( $e['url'] ); ?>">
						<button class="gvd-btn" type="button" data-gvd-copy="gvd-link" data-gvd-id="<?php echo (int) $e['id']; ?>"><?php echo gvd_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Copiar', 'guia-viajero-directorio' ); ?></button>
					</div>
					<p class="gvd-copy-status" role="status" aria-live="polite"></p>
				</div>
			</aside>
		</div>
	</div>

	<?php if ( $e['wa_link'] || $e['phones'] || $e['maps'] ) : ?>
		<div class="gvd-mbar">
			<?php if ( $e['wa_link'] ) : ?>
				<a class="gvd-btn" href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'Contact', 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>WhatsApp</a>
			<?php elseif ( $e['phones'] ) : ?>
				<a class="gvd-btn" href="<?php echo esc_url( gvd_tel_link( $e['phones'][0] ) ); ?>" <?php echo $gvd_track( 'Contact', 'llamar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Llamar', 'guia-viajero-directorio' ); ?></a>
			<?php endif; ?>
			<?php if ( $e['maps'] ) : ?>
				<a class="gvd-btn is-outline" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo $gvd_track( 'FindLocation', 'como-llegar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Cómo llegar', 'guia-viajero-directorio' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</main>
	<?php
endwhile;

get_footer();
