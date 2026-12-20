<?php
/**
 * Administración: estilos de la caja de edición y página de ajustes del directorio y Meta.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gvd_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ( $screen && 'establecimiento' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) || 'settings_page_gvd-ajustes' === $hook ) {
		wp_enqueue_style( 'gvd-admin', GVD_URL . 'assets/css/admin.css', array(), GVD_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'gvd_admin_assets' );

function gvd_settings_defaults() {
	return array(
		'pixel_id'      => '',
		'capi_token'    => '',
		'test_code'     => '',
		'share_image'   => '',
		'tracking'      => '0',
		'per_page'      => 12,
	);
}

function gvd_settings() {
	$saved = get_option( 'gvd_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), gvd_settings_defaults() );
}

function gvd_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$old   = gvd_settings();
	$out   = gvd_settings_defaults();

	$out['pixel_id']    = gvd_digits( $input['pixel_id'] ?? '' );
	$out['test_code']   = sanitize_text_field( $input['test_code'] ?? '' );
	$out['share_image'] = esc_url_raw( $input['share_image'] ?? '', array( 'http', 'https' ) );
	$out['tracking']    = ! empty( $input['tracking'] ) ? '1' : '0';
	$out['per_page']    = max( 3, min( 48, absint( $input['per_page'] ?? 12 ) ) );

	// El token no se vuelve a mostrar: un campo vacío conserva el guardado; «borrar» lo elimina.
	$token = sanitize_text_field( $input['capi_token'] ?? '' );
	if ( ! empty( $input['capi_token_clear'] ) ) {
		$out['capi_token'] = '';
	} else {
		$out['capi_token'] = '' !== $token ? $token : $old['capi_token'];
	}
	return $out;
}

function gvd_register_settings() {
	register_setting( 'gvd_settings_group', 'gvd_settings', array( 'type' => 'array', 'sanitize_callback' => 'gvd_sanitize_settings', 'default' => gvd_settings_defaults() ) );
}
add_action( 'admin_init', 'gvd_register_settings' );

function gvd_settings_menu() {
	add_options_page( __( 'Directorio y Meta', 'guia-viajero-directorio' ), __( 'Directorio y Meta', 'guia-viajero-directorio' ), 'manage_options', 'gvd-ajustes', 'gvd_render_settings' );
}
add_action( 'admin_menu', 'gvd_settings_menu' );

function gvd_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = gvd_settings();
	?>
	<div class="wrap gvd-settings">
		<h1><?php esc_html_e( 'Directorio y Meta', 'guia-viajero-directorio' ); ?></h1>
		<p><?php esc_html_e( 'Ajustes del directorio de establecimientos y de la conexión con Meta para medir y optimizar campañas.', 'guia-viajero-directorio' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'gvd_settings_group' ); ?>
			<h2><?php esc_html_e( 'Directorio', 'guia-viajero-directorio' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gvd-per-page"><?php esc_html_e( 'Tarjetas por página', 'guia-viajero-directorio' ); ?></label></th>
					<td><input id="gvd-per-page" type="number" min="3" max="48" name="gvd_settings[per_page]" value="<?php echo esc_attr( $s['per_page'] ); ?>" class="small-text"> <p class="description"><?php esc_html_e( 'También es la cantidad que agrega el botón «Cargar más».', 'guia-viajero-directorio' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="gvd-share"><?php esc_html_e( 'Imagen por defecto al compartir', 'guia-viajero-directorio' ); ?></label></th>
					<td><input id="gvd-share" type="url" class="regular-text" name="gvd_settings[share_image]" value="<?php echo esc_attr( $s['share_image'] ); ?>" placeholder="https://"> <p class="description"><?php esc_html_e( 'URL de una imagen de 1200 × 630 px de la Biblioteca de medios. Se usa cuando la ficha no tiene imagen propia.', 'guia-viajero-directorio' ); ?></p></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Meta (Facebook e Instagram)', 'guia-viajero-directorio' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Datos del Administrador de eventos de Meta. Activa la medición solo cuando tengas el aviso de privacidad y, si aplica, el consentimiento de cookies de los visitantes.', 'guia-viajero-directorio' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Medición', 'guia-viajero-directorio' ); ?></th>
					<td><label><input type="checkbox" name="gvd_settings[tracking]" value="1" <?php checked( '1', $s['tracking'] ); ?>> <?php esc_html_e( 'Activar Pixel y API de Conversiones en el directorio', 'guia-viajero-directorio' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="gvd-pixel"><?php esc_html_e( 'ID del píxel (conjunto de datos)', 'guia-viajero-directorio' ); ?></label></th>
					<td><input id="gvd-pixel" type="text" inputmode="numeric" class="regular-text" name="gvd_settings[pixel_id]" value="<?php echo esc_attr( $s['pixel_id'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="gvd-token"><?php esc_html_e( 'Token de la API de Conversiones', 'guia-viajero-directorio' ); ?></label></th>
					<td>
						<input id="gvd-token" type="password" class="regular-text" autocomplete="new-password" name="gvd_settings[capi_token]" value="" placeholder="<?php echo $s['capi_token'] ? esc_attr__( 'Guardado · escribe uno nuevo para reemplazarlo', 'guia-viajero-directorio' ) : ''; ?>">
						<?php if ( $s['capi_token'] ) : ?>
							<label style="display:block;margin-top:6px"><input type="checkbox" name="gvd_settings[capi_token_clear]" value="1"> <?php esc_html_e( 'Borrar el token guardado', 'guia-viajero-directorio' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Se guarda en el servidor y nunca se muestra en las páginas públicas. Sin token solo funciona el Pixel del navegador.', 'guia-viajero-directorio' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="gvd-test"><?php esc_html_e( 'Código de prueba', 'guia-viajero-directorio' ); ?></label></th>
					<td><input id="gvd-test" type="text" class="regular-text" name="gvd_settings[test_code]" value="<?php echo esc_attr( $s['test_code'] ); ?>" placeholder="TEST12345"> <p class="description"><?php esc_html_e( 'Opcional, para ver los eventos del servidor en «Probar eventos». Déjalo vacío en producción.', 'guia-viajero-directorio' ); ?></p></td>
				</tr>
			</table>
			<h2><?php esc_html_e( 'Eventos que se envían', 'guia-viajero-directorio' ); ?></h2>
			<ul class="gvd-events">
				<li><code>PageView</code> · <?php esc_html_e( 'cada página del directorio y las fichas', 'guia-viajero-directorio' ); ?></li>
				<li><code>ViewContent</code> · <?php esc_html_e( 'al abrir una ficha', 'guia-viajero-directorio' ); ?></li>
				<li><code>Contact</code> · <?php esc_html_e( 'clic en WhatsApp, Llamar o correo', 'guia-viajero-directorio' ); ?></li>
				<li><code>FindLocation</code> · <?php esc_html_e( 'clic en Cómo llegar', 'guia-viajero-directorio' ); ?></li>
				<li><code>Schedule</code> · <?php esc_html_e( 'clic en Reservas', 'guia-viajero-directorio' ); ?></li>
				<li><code>Search</code> · <?php esc_html_e( 'búsquedas y filtros en el directorio', 'guia-viajero-directorio' ); ?></li>
			</ul>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
