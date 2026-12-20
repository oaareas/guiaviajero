<?php
/**
 * Tarjeta compacta del directorio (concepto C).
 *
 * Variable disponible: $e, el resultado de gvd_get().
 * Toda la tarjeta abre la ficha (enlace del nombre extendido con CSS); los botones quedan encima y funcionan por separado.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gvd_main_networks = array_filter(
	$e['networks'],
	static function ( $n ) {
		return $n['main'];
	}
);
?>
<article class="gvd-card" id="establecimiento-<?php echo (int) $e['id']; ?>">
	<div class="gvd-card-body">
		<div class="gvd-head">
			<?php echo gvd_logo( $e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en gvd_logo(). ?>
			<div>
				<h3 class="gvd-card-title"><a href="<?php echo esc_url( $e['url'] ); ?>"><?php echo esc_html( $e['name'] ); ?></a></h3>
				<?php if ( $e['category'] || $e['municipio'] ) : ?>
					<span class="gvd-cat"><?php echo esc_html( implode( ' · ', array_filter( array( $e['category'], $e['municipio'] ) ) ) ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $e['excerpt'] ) : ?>
			<p class="gvd-desc"><?php echo esc_html( $e['excerpt'] ); ?></p>
		<?php endif; ?>

		<?php if ( $e['address'] || $e['whatsapp'] || $e['phones'] ) : ?>
			<div class="gvd-rows">
				<?php if ( $e['address'] ) : ?>
					<span><?php echo gvd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $e['address'] ); ?></span>
				<?php endif; ?>
				<?php if ( $e['whatsapp'] ) : ?>
					<span><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text">WhatsApp: </span><?php echo esc_html( $e['whatsapp'] ); ?></span>
				<?php elseif ( $e['phones'] ) : ?>
					<span><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Teléfono:', 'guia-viajero-directorio' ); ?> </span><?php echo esc_html( $e['phones'][0] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $e['tags'] ) : ?>
			<ul class="gvd-chips" aria-label="<?php esc_attr_e( 'Servicios', 'guia-viajero-directorio' ); ?>">
				<?php foreach ( $e['tags'] as $tag ) : ?>
					<li><?php echo esc_html( $tag ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $gvd_main_networks ) : ?>
			<div class="gvd-soc">
				<span><?php esc_html_e( 'Redes', 'guia-viajero-directorio' ); ?></span>
				<?php foreach ( $gvd_main_networks as $gvd_key => $gvd_net ) : ?>
					<?php /* translators: 1: red social, 2: nombre del establecimiento. */ ?>
					<a class="gvd-ib" href="<?php echo esc_url( $gvd_net['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( '%1$s de %2$s (abre en otra pestaña)', 'guia-viajero-directorio' ), $gvd_net['label'], $e['name'] ) ); ?>" <?php echo gvd_track( 'ViewSocial', $gvd_key, $e['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( $gvd_net['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $e['wa_link'] || $e['phones'] || $e['maps'] ) : ?>
			<div class="gvd-acts">
				<?php if ( $e['wa_link'] ) : ?>
					<a class="gvd-btn" href="<?php echo esc_url( $e['wa_link'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'Contact', 'whatsapp', $e['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>WhatsApp</a>
				<?php elseif ( $e['phones'] ) : ?>
					<a class="gvd-btn" href="<?php echo esc_url( gvd_tel_link( $e['phones'][0] ), array( 'tel' ) ); ?>" <?php echo gvd_track( 'Contact', 'llamar', $e['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'tel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Llamar', 'guia-viajero-directorio' ); ?></a>
				<?php endif; ?>
				<?php if ( $e['maps'] ) : ?>
					<a class="gvd-btn is-outline" href="<?php echo esc_url( $e['maps'] ); ?>" target="_blank" rel="noopener" <?php echo gvd_track( 'FindLocation', 'como-llegar', $e['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo gvd_icon( 'go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Cómo llegar', 'guia-viajero-directorio' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php /* translators: %s: nombre del establecimiento. */ ?>
	<a class="gvd-foot" href="<?php echo esc_url( $e['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Ver ficha completa de %s', 'guia-viajero-directorio' ), $e['name'] ) ); ?>"><?php esc_html_e( 'Ver ficha completa', 'guia-viajero-directorio' ); ?> <span aria-hidden="true">→</span></a>
</article>
