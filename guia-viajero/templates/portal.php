<?php
/**
 * «Mi negocio»: solicitudes del dueño y formulario para enviar su negocio a revisión.
 *
 * Se puede reemplazar desde el tema con guia-viajero/portal.php.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

use GuiaViajero\Portal\Portal;

$gvp_user     = wp_get_current_user();
$gvp_name     = $gvp_user->first_name ? $gvp_user->first_name : $gvp_user->display_name;
$gvp_errors   = Portal::errors();
$gvp_list     = Portal::my_listings();
$gvp_can      = Portal::can_submit();
$gvp_cats     = gv_terms( 'categoria_establecimiento' );
$gvp_towns    = gv_terms( 'municipio' );
$gvp_parents  = array_values( array_filter( $gvp_cats, static fn( $t ) => 0 === (int) $t['parent'] ) );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo mensajes informativos.
$gvp_sent     = isset( $_GET['enviado'] ) ? absint( $_GET['enviado'] ) : 0;
$gvp_welcome  = isset( $_GET['bienvenida'] );
// phpcs:enable
$gvp_sent_ok  = $gvp_sent && (int) get_post_field( 'post_author', $gvp_sent ) === (int) $gvp_user->ID;
$gvp_v        = static fn( string $k ): string => is_scalar( Portal::value( $k ) ) ? (string) Portal::value( $k ) : '';
$gvp_err      = static fn( string $k ): string => (string) $gvp_errors->get_error_message( $k );
$gvp_invalid  = static fn( string $k ): string => $gvp_errors->get_error_message( $k ) ? ' aria-invalid="true" aria-describedby="gvp-' . esc_attr( $k ) . '-error"' : '';
$gvp_show_err = static function ( string $k ) use ( $gvp_err ): void {
	$msg = $gvp_err( $k );
	if ( $msg ) {
		echo '<p class="gvp-error" id="gvp-' . esc_attr( $k ) . '-error">' . esc_html( $msg ) . '</p>';
	}
};

get_header();
?>
<main id="contenido" class="gvp">
	<section class="gvp-hero">
		<div class="gv-container gvp-hero-inner">
			<div>
				<p class="gvp-kicker"><?php esc_html_e( 'Mi negocio', 'guia-viajero' ); ?></p>
				<h1>
					<?php
					/* translators: %s: nombre de la persona */
					printf( esc_html__( 'Hola, %s', 'guia-viajero' ), esc_html( $gvp_name ) );
					?>
				</h1>
				<p class="gvp-lead"><?php esc_html_e( 'Desde aquí envías tu negocio a Guía Viajero y sigues el estado de tus solicitudes.', 'guia-viajero' ); ?></p>
			</div>
			<nav class="gvp-account" aria-label="<?php esc_attr_e( 'Mi cuenta', 'guia-viajero' ); ?>">
				<a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php esc_html_e( 'Mi cuenta y contraseña', 'guia-viajero' ); ?></a>
				<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Salir', 'guia-viajero' ); ?></a>
			</nav>
		</div>
	</section>

	<div class="gv-container gvp-body">
		<?php if ( $gvp_welcome ) : ?>
			<div class="gvp-notice gvp-notice-ok" role="status"><strong><?php esc_html_e( '¡Tu cuenta está lista!', 'guia-viajero' ); ?></strong> <?php esc_html_e( 'Ahora cuéntanos sobre tu negocio: toma unos dos minutos.', 'guia-viajero' ); ?></div>
		<?php endif; ?>
		<?php if ( $gvp_sent_ok ) : ?>
			<div class="gvp-notice gvp-notice-ok" role="status">
				<strong>
					<?php
					/* translators: %s: nombre del negocio */
					printf( esc_html__( 'Recibimos «%s».', 'guia-viajero' ), esc_html( get_the_title( $gvp_sent ) ) );
					?>
				</strong>
				<?php esc_html_e( 'Lo revisaremos y te escribiremos al correo de tu cuenta cuando esté publicado.', 'guia-viajero' ); ?>
			</div>
		<?php endif; ?>

		<div class="gvp-grid">
			<div class="gvp-main">
				<?php if ( $gvp_list ) : ?>
					<section class="gvp-card" aria-labelledby="gvp-mine">
						<h2 id="gvp-mine"><?php esc_html_e( 'Mis negocios', 'guia-viajero' ); ?></h2>
						<ul class="gvp-list">
							<?php foreach ( $gvp_list as $gvp_post ) : ?>
								<?php list( $gvp_label, $gvp_mod ) = Portal::status_label( $gvp_post->post_status ); ?>
								<li>
									<div>
										<strong><?php echo esc_html( get_the_title( $gvp_post ) ); ?></strong>
										<span class="gvp-meta">
											<?php
											$gvp_t = get_the_terms( $gvp_post, 'municipio' );
											echo esc_html( is_array( $gvp_t ) && $gvp_t ? $gvp_t[0]->name . ' · ' : '' );
											/* translators: %s: fecha */
											printf( esc_html__( 'Enviado el %s', 'guia-viajero' ), esc_html( get_the_date( '', $gvp_post ) ) );
											?>
										</span>
									</div>
									<span class="gvp-status gvp-status-<?php echo esc_attr( $gvp_mod ); ?>"><?php echo esc_html( $gvp_label ); ?></span>
									<?php if ( 'publish' === $gvp_post->post_status ) : ?>
										<a class="gvp-link" href="<?php echo esc_url( get_permalink( $gvp_post ) ); ?>"><?php esc_html_e( 'Ver ficha', 'guia-viajero' ); ?><span class="screen-reader-text"> <?php echo esc_html( get_the_title( $gvp_post ) ); ?></span></a>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="gvp-help"><?php esc_html_e( '¿Necesitas cambiar algo de una ficha publicada? Escríbenos desde la sección de contacto y lo actualizamos.', 'guia-viajero' ); ?></p>
					</section>
				<?php endif; ?>

				<section class="gvp-card" aria-labelledby="gvp-new">
					<h2 id="gvp-new"><?php echo esc_html( $gvp_list ? __( 'Registrar otro negocio', 'guia-viajero' ) : __( 'Registra tu negocio', 'guia-viajero' ) ); ?></h2>

					<?php if ( ! $gvp_can ) : ?>
						<p class="gvp-notice"><?php esc_html_e( 'Tienes solicitudes en revisión. Cuando las revisemos podrás enviar más.', 'guia-viajero' ); ?></p>
					<?php else : ?>
						<?php if ( $gvp_errors->has_errors() ) : ?>
							<div class="gvp-notice gvp-notice-error" role="alert" tabindex="-1" id="gvp-errors">
								<strong><?php esc_html_e( 'Revisa estos datos:', 'guia-viajero' ); ?></strong>
								<ul>
									<?php foreach ( $gvp_errors->get_error_codes() as $gvp_code ) : ?>
										<li><a href="#gvp-<?php echo esc_attr( $gvp_code ); ?>"><?php echo esc_html( $gvp_errors->get_error_message( $gvp_code ) ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

							<form class="gvp-form" method="post" action="<?php echo esc_url( Portal::url() ); ?>" novalidate data-gv-busy>
								<?php wp_nonce_field( Portal::NONCE, 'gv_portal_nonce' ); ?>
								<p class="gvp-required-note"><?php esc_html_e( 'Los campos con * son obligatorios.', 'guia-viajero' ); ?></p>

								<fieldset>
									<legend><?php esc_html_e( 'Datos básicos', 'guia-viajero' ); ?></legend>
									<div class="gvp-field">
										<label for="gvp-nombre"><?php esc_html_e( 'Nombre del negocio', 'guia-viajero' ); ?> <span aria-hidden="true">*</span></label>
										<input type="text" id="gvp-nombre" name="gv_nombre" maxlength="120" required autocomplete="organization" value="<?php echo esc_attr( $gvp_v( 'nombre' ) ); ?>"<?php echo $gvp_invalid( 'nombre' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
										<?php $gvp_show_err( 'nombre' ); ?>
									</div>
									<div class="gvp-row">
										<div class="gvp-field">
											<label for="gvp-categoria"><?php esc_html_e( 'Categoría', 'guia-viajero' ); ?> <span aria-hidden="true">*</span></label>
											<select id="gvp-categoria" name="gv_categoria" required<?php echo $gvp_invalid( 'categoria' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
												<option value=""><?php esc_html_e( 'Elige una', 'guia-viajero' ); ?></option>
												<?php foreach ( $gvp_parents as $gvp_parent ) : ?>
													<?php $gvp_children = array_filter( $gvp_cats, static fn( $t ) => (int) $t['parent'] === (int) $gvp_parent['id'] ); ?>
													<?php if ( $gvp_children ) : ?>
														<optgroup label="<?php echo esc_attr( $gvp_parent['name'] ); ?>">
															<option value="<?php echo (int) $gvp_parent['id']; ?>" <?php selected( $gvp_v( 'categoria' ), (string) $gvp_parent['id'] ); ?>><?php echo esc_html( $gvp_parent['name'] . ' (' . __( 'general', 'guia-viajero' ) . ')' ); ?></option>
															<?php foreach ( $gvp_children as $gvp_child ) : ?>
																<option value="<?php echo (int) $gvp_child['id']; ?>" <?php selected( $gvp_v( 'categoria' ), (string) $gvp_child['id'] ); ?>><?php echo esc_html( $gvp_child['name'] ); ?></option>
															<?php endforeach; ?>
														</optgroup>
													<?php else : ?>
														<option value="<?php echo (int) $gvp_parent['id']; ?>" <?php selected( $gvp_v( 'categoria' ), (string) $gvp_parent['id'] ); ?>><?php echo esc_html( $gvp_parent['name'] ); ?></option>
													<?php endif; ?>
												<?php endforeach; ?>
											</select>
											<?php $gvp_show_err( 'categoria' ); ?>
										</div>
										<div class="gvp-field">
											<label for="gvp-municipio"><?php esc_html_e( 'Municipio', 'guia-viajero' ); ?> <span aria-hidden="true">*</span></label>
											<select id="gvp-municipio" name="gv_municipio" required<?php echo $gvp_invalid( 'municipio' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
												<option value=""><?php esc_html_e( 'Elige uno', 'guia-viajero' ); ?></option>
												<?php foreach ( $gvp_towns as $gvp_town ) : ?>
													<option value="<?php echo (int) $gvp_town['id']; ?>" <?php selected( $gvp_v( 'municipio' ), (string) $gvp_town['id'] ); ?>><?php echo esc_html( $gvp_town['name'] ); ?></option>
												<?php endforeach; ?>
											</select>
											<?php $gvp_show_err( 'municipio' ); ?>
										</div>
									</div>
									<div class="gvp-field">
										<label for="gvp-descripcion"><?php esc_html_e( 'Cuéntales a los viajeros qué ofreces', 'guia-viajero' ); ?></label>
										<textarea id="gvp-descripcion" name="gv_descripcion" rows="4" maxlength="1500" aria-describedby="gvp-descripcion-help"<?php echo $gvp_errors->get_error_message( 'descripcion' ) ? ' aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $gvp_v( 'descripcion' ) ); ?></textarea>
										<p class="gvp-help" id="gvp-descripcion-help"><?php esc_html_e( 'Opcional. Hasta 1.500 caracteres: especialidad, ambiente, servicios.', 'guia-viajero' ); ?></p>
										<?php $gvp_show_err( 'descripcion' ); ?>
									</div>
									<div class="gvp-field">
										<label for="gvp-direccion"><?php esc_html_e( 'Dirección', 'guia-viajero' ); ?></label>
										<input type="text" id="gvp-direccion" name="gv_direccion" maxlength="160" autocomplete="street-address" placeholder="<?php esc_attr_e( 'Ej. Calle 5 # 4-20, centro', 'guia-viajero' ); ?>" value="<?php echo esc_attr( $gvp_v( 'direccion' ) ); ?>">
									</div>
								</fieldset>

								<fieldset>
									<legend><?php esc_html_e( 'Contacto', 'guia-viajero' ); ?></legend>
									<p class="gvp-help" id="gvp-telefono-help"><?php esc_html_e( 'Escribe al menos un teléfono o WhatsApp.', 'guia-viajero' ); ?></p>
									<div class="gvp-row">
										<div class="gvp-field">
											<label for="gvp-whatsapp">WhatsApp</label>
											<input type="tel" id="gvp-whatsapp" name="gv_whatsapp" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="+57 300 123 4567" value="<?php echo esc_attr( $gvp_v( 'whatsapp' ) ); ?>" aria-describedby="gvp-telefono-help">
										</div>
										<div class="gvp-field">
											<label for="gvp-telefono"><?php esc_html_e( 'Teléfono', 'guia-viajero' ); ?></label>
											<input type="tel" id="gvp-telefono" name="gv_telefono" maxlength="30" inputmode="tel" placeholder="+57 606 000 0000" value="<?php echo esc_attr( $gvp_v( 'telefono' ) ); ?>"<?php echo $gvp_invalid( 'telefono' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
											<?php $gvp_show_err( 'telefono' ); ?>
										</div>
									</div>
									<div class="gvp-row">
										<div class="gvp-field">
											<label for="gvp-email"><?php esc_html_e( 'Correo del negocio', 'guia-viajero' ); ?></label>
											<input type="email" id="gvp-email" name="gv_email" maxlength="100" inputmode="email" value="<?php echo esc_attr( $gvp_v( 'email' ) ); ?>">
										</div>
										<div class="gvp-field">
											<label for="gvp-web"><?php esc_html_e( 'Sitio web', 'guia-viajero' ); ?></label>
											<input type="url" id="gvp-web" name="gv_web" maxlength="200" inputmode="url" placeholder="https://" value="<?php echo esc_attr( $gvp_v( 'web' ) ); ?>"<?php echo $gvp_invalid( 'web' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
											<?php $gvp_show_err( 'web' ); ?>
										</div>
									</div>
									<div class="gvp-row">
										<div class="gvp-field">
											<label for="gvp-instagram">Instagram</label>
											<input type="url" id="gvp-instagram" name="gv_instagram" maxlength="200" inputmode="url" placeholder="https://instagram.com/…" value="<?php echo esc_attr( $gvp_v( 'instagram' ) ); ?>"<?php echo $gvp_invalid( 'instagram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
											<?php $gvp_show_err( 'instagram' ); ?>
										</div>
										<div class="gvp-field">
											<label for="gvp-facebook">Facebook</label>
											<input type="url" id="gvp-facebook" name="gv_facebook" maxlength="200" inputmode="url" placeholder="https://facebook.com/…" value="<?php echo esc_attr( $gvp_v( 'facebook' ) ); ?>"<?php echo $gvp_invalid( 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
											<?php $gvp_show_err( 'facebook' ); ?>
										</div>
									</div>
								</fieldset>

								<fieldset>
									<legend><?php esc_html_e( '¿Tu negocio ya aparece en Guía Viajero?', 'guia-viajero' ); ?></legend>
									<div class="gvp-field">
										<label for="gvp-reclamo"><?php esc_html_e( 'Enlace de la ficha actual', 'guia-viajero' ); ?></label>
										<input type="url" id="gvp-reclamo" name="gv_reclamo" maxlength="300" inputmode="url" placeholder="<?php echo esc_attr( home_url( '/directorio/…' ) ); ?>" aria-describedby="gvp-reclamo-help" value="<?php echo esc_attr( $gvp_v( 'reclamo' ) ); ?>">
										<p class="gvp-help" id="gvp-reclamo-help">
											<?php
											printf(
												/* translators: %s: enlace al directorio */
												esc_html__( 'Opcional. Muchos negocios ya están publicados con datos del Registro Nacional de Turismo: búscalo en el %s y pega aquí su enlace para que actualicemos esa ficha en vez de crear otra.', 'guia-viajero' ),
												'<a href="' . esc_url( function_exists( 'gv_directory_url' ) ? gv_directory_url() : home_url( '/directorio/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'directorio', 'guia-viajero' ) . '</a>'
											);
											?>
										</p>
									</div>
								</fieldset>

								<div class="gvp-field gvp-consent">
									<label>
										<input type="checkbox" id="gvp-autorizo" name="gv_autorizo" value="1" required <?php checked( (bool) Portal::value( 'autorizo' ) ); ?><?php echo $gvp_invalid( 'autorizo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
										<span><?php esc_html_e( 'Soy el dueño o representante de este negocio y autorizo publicar estos datos en Guía Viajero.', 'guia-viajero' ); ?> <span aria-hidden="true">*</span></span>
									</label>
									<?php $gvp_show_err( 'autorizo' ); ?>
								</div>

								<p class="gvp-actions">
									<button type="submit" class="gv-btn gv-btn-sun"><?php esc_html_e( 'Enviar a revisión', 'guia-viajero' ); ?></button>
								</p>
							</form>
					<?php endif; ?>
				</section>
			</div>

			<aside class="gvp-side" aria-labelledby="gvp-how">
				<div class="gvp-card gvp-card-soft">
					<h2 id="gvp-how"><?php esc_html_e( 'Cómo funciona', 'guia-viajero' ); ?></h2>
					<ol class="gvp-steps">
						<li><strong><?php esc_html_e( 'Envías tus datos', 'guia-viajero' ); ?></strong><span><?php esc_html_e( 'Nombre, categoría, municipio y cómo contactarte.', 'guia-viajero' ); ?></span></li>
						<li><strong><?php esc_html_e( 'Los revisamos', 'guia-viajero' ); ?></strong><span><?php esc_html_e( 'Confirmamos que el negocio existe y completamos la ficha contigo.', 'guia-viajero' ); ?></span></li>
						<li><strong><?php esc_html_e( 'Publicamos tu tarjeta', 'guia-viajero' ); ?></strong><span><?php esc_html_e( 'Te avisamos por correo con el enlace para compartir.', 'guia-viajero' ); ?></span></li>
					</ol>
				</div>
			</aside>
		</div>
	</div>
</main>
<?php
get_footer();
