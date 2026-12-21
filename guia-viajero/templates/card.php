<?php
/**
 * Tarjeta compacta de un establecimiento.
 *
 * Reglas (diseño aprobado, Fase 3):
 * - Botón principal según el dato disponible: WhatsApp → Llamar → Sitio web → Cómo llegar.
 * - «Cómo llegar» siempre existe (si no hay enlace de mapa se arma con dirección y municipio).
 * - Los campos vacíos no se muestran, ni sus iconos.
 * - Redes en la tarjeta: solo Facebook, Instagram, Telegram y WhatsApp.
 * - Sin logotipo, monograma con las iniciales.
 *
 * Variables: $e (datos de Establishment::get) y $gv_args (heading).
 * Un tema puede reemplazarla copiándola en su carpeta guia-viajero/card.php.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

$gv_h       = $gv_args['heading'] ?? 'h2';
$gv_id      = (int) $e['id'];
$gv_meta    = implode( ' · ', array_filter( array( $e['type'] ?: $e['category'], $e['municipio'] ) ) );
$gv_primary = $e['primary'];
$gv_hours   = \GuiaViajero\Frontend\Templates::hours_for_js( $gv_id );
$gv_name_id = 'gvd-n-' . $gv_id . '-' . wp_rand( 100, 999 );
$gv_events  = array(
	'whatsapp'    => array( 'Contact', 'wa' ),
	'llamar'      => array( 'Contact', 'tel' ),
	'web'         => array( 'ViewService', 'web' ),
	'como-llegar' => array( 'FindLocation', 'mapa' ),
);
$gv_social = array();
foreach ( array( 'facebook', 'instagram', 'telegram' ) as $gv_key ) {
	if ( isset( $e['networks'][ $gv_key ] ) ) {
		$gv_social[ $gv_key ] = $e['networks'][ $gv_key ];
	}
}
?>
<article class="gvd-card<?php echo ! empty( $e['featured'] ) ? ' is-featured' : ''; ?>" aria-labelledby="<?php echo esc_attr( $gv_name_id ); ?>">
	<div class="gvd-card-head">
		<?php echo \GuiaViajero\Frontend\Templates::logo( $e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en Templates::logo. ?>
		<div class="gvd-card-id">
			<<?php echo esc_html( $gv_h ); ?> class="gvd-card-title" id="<?php echo esc_attr( $gv_name_id ); ?>"><?php echo esc_html( $e['name'] ); ?></<?php echo esc_html( $gv_h ); ?>>
			<?php if ( $gv_meta ) : ?>
				<p class="gvd-card-meta"><?php echo esc_html( $gv_meta ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $e['excerpt'] ) : ?>
		<p class="gvd-card-desc"><?php echo esc_html( wp_strip_all_tags( $e['excerpt'] ) ); ?></p>
	<?php endif; ?>

	<?php if ( $e['address'] || $e['phones'] || $gv_hours ) : ?>
		<ul class="gvd-card-facts">
			<?php if ( $e['address'] ) : ?>
				<li><?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="gvd-trunc"><?php echo esc_html( $e['address'] ); ?></span></li>
			<?php endif; ?>
			<?php if ( $e['phones'] ) : ?>
				<li><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $e['phones'][0] ); ?></span></li>
			<?php endif; ?>
			<?php if ( $gv_hours ) : ?>
				<li class="gvd-today" data-gvd-hours="<?php echo esc_attr( (string) wp_json_encode( $gv_hours ) ); ?>" hidden><?php echo gvd_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-gvd-hours-text></span></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $gv_social ) : ?>
		<ul class="gvd-chips" aria-label="<?php esc_attr_e( 'Redes sociales', 'guia-viajero' ); ?>">
			<?php foreach ( $gv_social as $gv_key => $gv_net ) : ?>
				<li><a class="gvd-chip" href="<?php echo esc_url( $gv_net['url'] ); ?>" target="_blank" rel="noopener nofollow" <?php echo gvd_track( 'ViewSocial', $gv_key, $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gv_net['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $gv_net['label'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(se abre en otra pestaña)', 'guia-viajero' ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="gvd-card-actions">
		<?php
		$gv_ev  = $gv_events[ $gv_primary['kind'] ] ?? array( 'Contact', $gv_primary['kind'] );
		$gv_ext = in_array( $gv_primary['kind'], array( 'web', 'como-llegar', 'whatsapp' ), true );
		?>
		<a class="gvd-btn gvd-btn-primary<?php echo 'whatsapp' === $gv_primary['kind'] ? ' is-wa' : ''; ?>" href="<?php echo esc_url( $gv_primary['url'] ); ?>"<?php echo $gv_ext ? ' target="_blank" rel="noopener"' : ''; ?> aria-describedby="<?php echo esc_attr( $gv_name_id ); ?>" <?php echo gvd_track( $gv_ev[0], $gv_ev[1], $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $gv_primary['label'] ); ?></a>
		<?php if ( 'como-llegar' !== $gv_primary['kind'] && $e['maps'] ) : ?>
			<a class="gvd-btn gvd-btn-ghost" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" aria-describedby="<?php echo esc_attr( $gv_name_id ); ?>" <?php echo gvd_track( 'FindLocation', 'mapa', $gv_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Cómo llegar', 'guia-viajero' ); ?></a>
		<?php endif; ?>
	</div>

	<a class="gvd-card-more" href="<?php echo esc_url( $e['url'] ); ?>"><?php esc_html_e( 'Ver ficha completa', 'guia-viajero' ); ?><span class="screen-reader-text">: <?php echo esc_html( $e['name'] ); ?></span><?php echo gvd_icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
</article>
