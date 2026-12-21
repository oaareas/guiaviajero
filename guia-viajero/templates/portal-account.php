<?php
/**
 * «Mi cuenta»: nombre, correo, contraseña y cuentas conectadas del dueño de negocio.
 *
 * Se puede reemplazar desde el tema con guia-viajero/portal-account.php.
 *
 * @package GuiaViajero
 */

defined( 'ABSPATH' ) || exit;

use GuiaViajero\Frontend\Templates;
use GuiaViajero\Portal\Account;
use GuiaViajero\Portal\Portal;

$gva_user    = wp_get_current_user();
$gva_errors  = Account::errors();
$gva_form    = Account::form();
$gva_has_pw  = Account::has_password( $gva_user );
$gva_pending = Account::pending_email( $gva_user );
$gva_conns   = Account::connections( $gva_user );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo mensajes informativos.
$gva_ok   = isset( $_GET['ok'] ) ? sanitize_key( $_GET['ok'] ) : '';
$gva_link = isset( $_GET['gv_auth'] ) ? sanitize_key( $_GET['gv_auth'] ) : '';
// phpcs:enable
$gva_notes = array(
	'perfil'         => array( 'ok', __( 'Guardamos tus datos.', 'guia-viajero' ) ),
	'correo_enviado' => array( 'ok', __( 'Te enviamos un enlace al correo nuevo. Ábrelo para confirmar el cambio (vence en 24 horas).', 'guia-viajero' ) ),
	'correo'         => array( 'ok', __( 'Listo: tu cuenta ya usa el correo nuevo.', 'guia-viajero' ) ),
	'correo_vencido' => array( 'error', __( 'El enlace venció o ya se usó. Pide el cambio de correo otra vez.', 'guia-viajero' ) ),
	'clave'          => array( 'ok', __( 'Contraseña guardada. Cerramos tu sesión en los demás dispositivos.', 'guia-viajero' ) ),
	'desconectado'   => array( 'ok', __( 'Cuenta desconectada.', 'guia-viajero' ) ),
	'linked'         => array( 'ok', __( 'Cuenta conectada. Ya puedes entrar con ella.', 'guia-viajero' ) ),
	'linked_other'   => array( 'error', __( 'Esa cuenta ya está conectada a otro usuario de Guía Viajero.', 'guia-viajero' ) ),
	'link_failed'    => array( 'error', __( 'No se pudo conectar la cuenta. Vuelve a intentarlo.', 'guia-viajero' ) ),
);
$gva_note = $gva_notes[ $gva_ok ] ?? ( $gva_notes[ $gva_link ] ?? null );

/** Mensaje de error de un campo, solo si pertenece al formulario enviado. */
$gva_err = static function ( string $form, string $code ) use ( $gva_errors, $gva_form ): string {
	return $form === $gva_form ? (string) $gva_errors->get_error_message( $code ) : '';
};
$gva_attr = static function ( string $form, string $code ) use ( $gva_err ): string {
	return $gva_err( $form, $code ) ? ' aria-invalid="true" aria-describedby="gva-' . esc_attr( $code ) . '-error"' : '';
};
$gva_show = static function ( string $form, string $code ) use ( $gva_err ): void {
	$msg = $gva_err( $form, $code );
	if ( $msg ) {
		echo '<p class="gvp-error" id="gva-' . esc_attr( $code ) . '-error">' . esc_html( $msg ) . '</p>';
	}
};
$gva_hidden = static function ( string $form ): void {
	wp_nonce_field( Account::NONCE, 'gv_account_nonce' );
	echo '<input type="hidden" name="gv_form" value="' . esc_attr( $form ) . '">';
};

get_header();
?>
<main id="contenido" class="gvp gvp-account-page">
	<?php require Templates::locate( 'portal-head.php' ); ?>

	<div class="gv-container gvp-body">
		<?php if ( $gva_note ) : ?>
			<div class="gvp-notice gvp-notice-<?php echo esc_attr( $gva_note[0] ); ?>" role="<?php echo 'ok' === $gva_note[0] ? 'status' : 'alert'; ?>"><?php echo esc_html( $gva_note[1] ); ?></div>
		<?php endif; ?>
		<?php if ( $gva_errors->get_error_message( 'nonce' ) ) : ?>
			<div class="gvp-notice gvp-notice-error" role="alert"><?php echo esc_html( $gva_errors->get_error_message( 'nonce' ) ); ?></div>
		<?php endif; ?>

		<div class="gvp-account-grid">
			<section class="gvp-card" aria-labelledby="gva-perfil">
				<h2 id="gva-perfil"><?php esc_html_e( 'Tus datos', 'guia-viajero' ); ?></h2>
				<p class="gvp-card-intro"><?php esc_html_e( 'Así te saludamos y te identificamos cuando revisamos tus negocios.', 'guia-viajero' ); ?></p>
				<form method="post" action="<?php echo esc_url( Portal::account_url() ); ?>" novalidate data-gv-busy>
					<?php $gva_hidden( 'perfil' ); ?>
					<div class="gvp-row">
						<div class="gvp-field">
							<label for="gva-first"><?php esc_html_e( 'Nombre', 'guia-viajero' ); ?></label>
							<input type="text" id="gva-first" name="gv_first_name" maxlength="60" required autocomplete="given-name" value="<?php echo esc_attr( Account::value( 'first_name', $gva_user->first_name ) ); ?>"<?php echo $gva_attr( 'perfil', 'first_name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php $gva_show( 'perfil', 'first_name' ); ?>
						</div>
						<div class="gvp-field">
							<label for="gva-last"><?php esc_html_e( 'Apellido', 'guia-viajero' ); ?></label>
							<input type="text" id="gva-last" name="gv_last_name" maxlength="60" autocomplete="family-name" value="<?php echo esc_attr( Account::value( 'last_name', $gva_user->last_name ) ); ?>"<?php echo $gva_attr( 'perfil', 'last_name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php $gva_show( 'perfil', 'last_name' ); ?>
						</div>
					</div>
					<?php $gva_show( 'perfil', 'save' ); ?>
					<p class="gvp-actions"><button type="submit" class="gv-btn gv-btn-sun"><?php esc_html_e( 'Guardar datos', 'guia-viajero' ); ?></button></p>
				</form>
			</section>

			<section class="gvp-card" aria-labelledby="gva-correo">
				<h2 id="gva-correo"><?php esc_html_e( 'Correo electrónico', 'guia-viajero' ); ?></h2>
				<p class="gvp-card-intro">
					<?php esc_html_e( 'Aquí te avisamos cuando publiquemos tu negocio. Correo actual:', 'guia-viajero' ); ?>
					<strong class="gvp-email"><?php echo esc_html( $gva_user->user_email ); ?></strong>
				</p>
				<?php if ( $gva_pending ) : ?>
					<p class="gvp-notice">
						<?php
						/* translators: %s: correo pendiente */
						printf( esc_html__( 'Falta confirmar %s: revisa esa bandeja de entrada (y la carpeta de spam).', 'guia-viajero' ), '<strong>' . esc_html( $gva_pending ) . '</strong>' );
						?>
					</p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( Portal::account_url() ); ?>" novalidate data-gv-busy>
					<?php $gva_hidden( 'correo' ); ?>
					<div class="gvp-field">
						<label for="gva-email"><?php esc_html_e( 'Correo nuevo', 'guia-viajero' ); ?></label>
						<input type="email" id="gva-email" name="gv_email" maxlength="100" inputmode="email" autocomplete="email" required value="<?php echo esc_attr( Account::value( 'email' ) ); ?>"<?php echo $gva_attr( 'correo', 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						<?php $gva_show( 'correo', 'email' ); ?>
						<p class="gvp-help"><?php esc_html_e( 'Te enviaremos un enlace a esa dirección para confirmar que es tuya.', 'guia-viajero' ); ?></p>
					</div>
					<p class="gvp-actions"><button type="submit" class="gv-btn gv-btn-line"><?php esc_html_e( 'Cambiar correo', 'guia-viajero' ); ?></button></p>
				</form>
			</section>

			<section class="gvp-card" aria-labelledby="gva-clave">
				<h2 id="gva-clave"><?php echo esc_html( $gva_has_pw ? __( 'Contraseña', 'guia-viajero' ) : __( 'Crea una contraseña', 'guia-viajero' ) ); ?></h2>
				<p class="gvp-card-intro"><?php echo esc_html( $gva_has_pw ? __( 'Usa al menos 8 caracteres. Al cambiarla, cerramos tu sesión en otros dispositivos.', 'guia-viajero' ) : __( 'Entraste con una cuenta externa. Crea una contraseña si también quieres entrar con tu correo.', 'guia-viajero' ) ); ?></p>
				<form method="post" action="<?php echo esc_url( Portal::account_url() ); ?>" novalidate data-gv-busy>
					<?php $gva_hidden( 'clave' ); ?>
					<input type="text" name="username" value="<?php echo esc_attr( $gva_user->user_email ); ?>" autocomplete="username" hidden>
					<?php if ( $gva_has_pw ) : ?>
						<div class="gvp-field">
							<label for="gva-current"><?php esc_html_e( 'Contraseña actual', 'guia-viajero' ); ?></label>
							<input type="password" id="gva-current" name="gv_current" required autocomplete="current-password"<?php echo $gva_attr( 'clave', 'current' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php $gva_show( 'clave', 'current' ); ?>
							<p class="gvp-help"><a href="<?php echo esc_url( wp_lostpassword_url( Portal::account_url() ) ); ?>"><?php esc_html_e( '¿La olvidaste?', 'guia-viajero' ); ?></a></p>
						</div>
					<?php endif; ?>
					<div class="gvp-row">
						<div class="gvp-field">
							<label for="gva-new"><?php esc_html_e( 'Contraseña nueva', 'guia-viajero' ); ?></label>
							<input type="password" id="gva-new" name="gv_new" required minlength="8" autocomplete="new-password"<?php echo $gva_attr( 'clave', 'new' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php $gva_show( 'clave', 'new' ); ?>
						</div>
						<div class="gvp-field">
							<label for="gva-repeat"><?php esc_html_e( 'Repítela', 'guia-viajero' ); ?></label>
							<input type="password" id="gva-repeat" name="gv_repeat" required minlength="8" autocomplete="new-password"<?php echo $gva_attr( 'clave', 'repeat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php $gva_show( 'clave', 'repeat' ); ?>
						</div>
					</div>
					<p class="gvp-actions"><button type="submit" class="gv-btn gv-btn-line"><?php echo esc_html( $gva_has_pw ? __( 'Cambiar contraseña', 'guia-viajero' ) : __( 'Crear contraseña', 'guia-viajero' ) ); ?></button></p>
				</form>
			</section>

			<?php if ( $gva_conns ) : ?>
				<section class="gvp-card" aria-labelledby="gva-conexiones">
					<h2 id="gva-conexiones"><?php esc_html_e( 'Entrar con otras cuentas', 'guia-viajero' ); ?></h2>
					<p class="gvp-card-intro"><?php esc_html_e( 'Entra con un clic, sin recordar otra contraseña.', 'guia-viajero' ); ?></p>
					<?php if ( 'conexiones' === $gva_form && $gva_errors->get_error_message( 'provider' ) ) : ?>
						<p class="gvp-notice gvp-notice-error" role="alert"><?php echo esc_html( $gva_errors->get_error_message( 'provider' ) ); ?></p>
					<?php endif; ?>
					<ul class="gvp-conns">
						<?php foreach ( $gva_conns as $gva_id => $gva_conn ) : ?>
							<li>
								<span class="gvp-conn-name">
									<strong><?php echo esc_html( $gva_conn['name'] ); ?></strong>
									<span class="gvp-status gvp-status-<?php echo $gva_conn['linked'] ? 'ok' : 'off'; ?>"><?php echo esc_html( $gva_conn['linked'] ? __( 'Conectada', 'guia-viajero' ) : __( 'Sin conectar', 'guia-viajero' ) ); ?></span>
								</span>
								<?php if ( $gva_conn['linked'] ) : ?>
									<form method="post" action="<?php echo esc_url( Portal::account_url() ); ?>">
										<?php $gva_hidden( 'desconectar' ); ?>
										<input type="hidden" name="gv_provider" value="<?php echo esc_attr( $gva_id ); ?>">
										<button type="submit" class="gvp-textbtn">
											<?php
											/* translators: %s: proveedor */
											printf( esc_html__( 'Desconectar %s', 'guia-viajero' ), esc_html( $gva_conn['name'] ) );
											?>
										</button>
									</form>
								<?php else : ?>
									<a class="gv-btn gv-btn-line" href="<?php echo esc_url( $gva_conn['connect'] ); ?>">
										<?php
										/* translators: %s: proveedor */
										printf( esc_html__( 'Conectar con %s', 'guia-viajero' ), esc_html( $gva_conn['name'] ) );
										?>
									</a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>

		<?php $gva_privacy = (string) \GuiaViajero\Auth\Settings::get( 'privacy_url' ); $gva_privacy = $gva_privacy ? $gva_privacy : (string) get_privacy_policy_url(); ?>
		<p class="gvp-help gvp-account-foot">
			<?php
			printf(
				/* translators: %s: enlace a la política de datos o a contacto */
				esc_html__( '¿Quieres eliminar tu cuenta o consultar tus datos? Escríbenos y lo atendemos según la Ley 1581 de 2012. %s', 'guia-viajero' ),
				$gva_privacy ? '<a href="' . esc_url( $gva_privacy ) . '">' . esc_html__( 'Política de datos', 'guia-viajero' ) . '</a>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
			?>
		</p>
	</div>
</main>
<?php
get_footer();
