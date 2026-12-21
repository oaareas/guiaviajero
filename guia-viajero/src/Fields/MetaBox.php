<?php
/**
 * Formulario de la ficha por pestañas, cajas laterales y guardado validado.
 *
 * Sin JavaScript todas las secciones se ven una debajo de otra; con JavaScript se muestran como pestañas.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Fields;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Data\Hours;

defined( 'ABSPATH' ) || exit;

final class MetaBox {

	private const NONCE = 'gv_save_establishment';

	public function register(): void {
		add_action( 'add_meta_boxes_' . PostTypes::POST_TYPE, array( $this, 'add_boxes' ) );
		add_action( 'save_post_' . PostTypes::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'validation_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || PostTypes::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'gv-admin', GV_URL . 'assets/admin/admin.css', array(), GV_VERSION );
		wp_enqueue_script( 'gv-admin', GV_URL . 'assets/admin/admin.js', array(), GV_VERSION, true );
	}

	public function add_boxes(): void {
		add_meta_box( 'gv_details', __( 'Tarjeta de presentación', 'guia-viajero' ), array( $this, 'render' ), PostTypes::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'gv_complete', __( 'Ficha completa', 'guia-viajero' ), array( $this, 'render_completeness' ), PostTypes::POST_TYPE, 'side', 'high' );
		add_meta_box( 'gv_featured', __( 'Destacado en portada', 'guia-viajero' ), array( $this, 'render_featured' ), PostTypes::POST_TYPE, 'side', 'default' );
		add_meta_box( 'gv_trace', __( 'Origen de los datos', 'guia-viajero' ), array( $this, 'render_trace' ), PostTypes::POST_TYPE, 'side', 'low' );
		remove_meta_box( 'postexcerpt', PostTypes::POST_TYPE, 'normal' );
		add_meta_box( 'postexcerpt', __( 'Descripción breve (tarjeta)', 'guia-viajero' ), array( $this, 'render_excerpt' ), PostTypes::POST_TYPE, 'normal', 'high' );
	}

	public function render_excerpt( \WP_Post $post ): void {
		echo '<label class="screen-reader-text" for="excerpt">' . esc_html__( 'Descripción breve', 'guia-viajero' ) . '</label>';
		echo '<textarea rows="3" cols="40" name="excerpt" id="excerpt" maxlength="300" data-gv-count="160">' . esc_textarea( $post->post_excerpt ) . '</textarea>';
		echo '<p class="description"><span data-gv-counter>' . esc_html( (string) mb_strlen( $post->post_excerpt ) ) . '</span> ' . esc_html__( 'de 160 caracteres recomendados. Sale en la tarjeta (máximo dos líneas). La descripción larga va en el editor de arriba y sale en la ficha.', 'guia-viajero' ) . '</p>';
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, 'gv_nonce' );
		$sections = Registry::sections();
		$filled   = $this->filled_sections( $post->ID );

		echo '<div class="gv-tabs" data-gv-tabs>';
		echo '<div class="gv-tablist" role="tablist" aria-label="' . esc_attr__( 'Datos del establecimiento', 'guia-viajero' ) . '" hidden>';
		$first = true;
		foreach ( $sections as $key => $section ) {
			printf(
				'<button type="button" role="tab" id="gv-tab-%1$s" aria-controls="gv-panel-%1$s" aria-selected="%2$s" tabindex="%3$s">%4$s <span class="gv-dot %5$s" aria-hidden="true"></span><span class="screen-reader-text">%6$s</span></button>',
				esc_attr( $key ),
				$first ? 'true' : 'false',
				$first ? '0' : '-1',
				esc_html( $section['title'] ),
				in_array( $key, $filled, true ) ? 'is-on' : '',
				in_array( $key, $filled, true ) ? esc_html__( '(con datos)', 'guia-viajero' ) : esc_html__( '(vacía)', 'guia-viajero' )
			);
			$first = false;
		}
		echo '</div>';

		foreach ( $sections as $key => $section ) {
			echo '<section class="gv-panel" role="tabpanel" id="gv-panel-' . esc_attr( $key ) . '" aria-labelledby="gv-tab-' . esc_attr( $key ) . '">';
			echo '<h3 class="gv-panel-title">' . esc_html( $section['title'] ) . '</h3>';
			if ( ! empty( $section['intro'] ) ) {
				echo '<p class="description">' . esc_html( $section['intro'] ) . '</p>';
			}
			echo '<div class="gv-grid">';
			foreach ( $section['fields'] as $fkey => $field ) {
				$this->render_field( $post->ID, (string) $fkey, $field );
			}
			echo '</div></section>';
		}
		echo '</div>';
	}

	/**
	 * @param array<string, mixed> $field Definición.
	 */
	private function render_field( int $post_id, string $key, array $field ): void {
		$id    = 'gv-' . $key;
		$name  = 'gv[' . $key . ']';
		$value = get_post_meta( $post_id, Registry::meta_key( $key ), true );
		$wide  = in_array( $field['type'], array( 'textarea', 'lines', 'checkboxes', 'hours' ), true );
		$ph    = (string) ( $field['placeholder'] ?? '' );
		$help  = (string) ( $field['help'] ?? '' );
		$desc  = $help ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '';

		echo '<div class="gv-field' . ( $wide ? ' gv-wide' : '' ) . '">';
		switch ( $field['type'] ) {
			case 'checkboxes':
				$value = is_array( $value ) ? $value : array();
				echo '<fieldset><legend class="gv-label">' . esc_html( $field['label'] ) . '</legend><div class="gv-checks">';
				foreach ( $field['options'] as $opt => $opt_label ) {
					echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( (string) $opt ) . '" ' . checked( in_array( $opt, $value, true ), true, false ) . '> ' . esc_html( $opt_label ) . '</label>';
				}
				echo '</div></fieldset>';
				break;

			case 'hours':
				$this->render_hours( $post_id, $name );
				break;

			case 'textarea':
			case 'lines':
				echo '<label class="gv-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
				echo '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $ph ) . '"' . $desc . '>' . esc_textarea( (string) $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $desc se arma con esc_attr.
				break;

			default:
				$type = array( 'whatsapp' => 'tel', 'lines' => 'text' )[ $field['type'] ] ?? $field['type'];
				echo '<label class="gv-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
				echo '<input class="widefat" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '"' . $desc . ( 'whatsapp' === $field['type'] ? ' data-gv-whatsapp' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $desc se arma con esc_attr.
		}
		if ( $help ) {
			echo '<p class="description" id="' . esc_attr( $id . '-help' ) . '">' . esc_html( $help ) . '</p>';
		}
		echo '</div>';
	}

	private function render_hours( int $post_id, string $name ): void {
		$hours  = Hours::structured( $post_id );
		$legacy = array();
		foreach ( Registry::days() as $key => $label ) {
			$text = (string) get_post_meta( $post_id, Registry::meta_key( 'horario_' . $key ), true );
			if ( '' !== $text ) {
				$legacy[] = $label . ': ' . $text;
			}
		}
		echo '<fieldset><legend class="gv-label">' . esc_html__( 'Horario semanal', 'guia-viajero' ) . '</legend>';
		if ( $legacy && ! $hours ) {
			echo '<p class="notice-inline">' . esc_html__( 'Horario guardado en el formato anterior (se sigue mostrando hasta que llenes la tabla):', 'guia-viajero' ) . ' <em>' . esc_html( implode( ' · ', $legacy ) ) . '</em></p>';
		}
		echo '<table class="gv-hours widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Día', 'guia-viajero' ) . '</th><th scope="col">' . esc_html__( 'Abre', 'guia-viajero' ) . '</th><th scope="col">' . esc_html__( 'Cierra', 'guia-viajero' ) . '</th><th scope="col">' . esc_html__( 'Cerrado', 'guia-viajero' ) . '</th><th scope="col">' . esc_html__( '24 horas', 'guia-viajero' ) . '</th></tr></thead><tbody>';
		foreach ( Registry::days() as $key => $label ) {
			$d = $hours[ $key ] ?? array( 'open' => '', 'close' => '', 'closed' => false, 'h24' => false );
			$n = $name . '[' . $key . ']';
			printf(
				'<tr data-gv-day><th scope="row">%1$s</th><td><input type="time" name="%2$s[open]" value="%3$s" aria-label="%4$s"></td><td><input type="time" name="%2$s[close]" value="%5$s" aria-label="%6$s"></td><td><input type="checkbox" name="%2$s[closed]" value="1" %7$s aria-label="%8$s"></td><td><input type="checkbox" name="%2$s[h24]" value="1" %9$s aria-label="%10$s"></td></tr>',
				esc_html( $label ),
				esc_attr( $n ),
				esc_attr( $d['open'] ),
				/* translators: %s: día. */
				esc_attr( sprintf( __( 'Abre el %s', 'guia-viajero' ), $label ) ),
				esc_attr( $d['close'] ),
				/* translators: %s: día. */
				esc_attr( sprintf( __( 'Cierra el %s', 'guia-viajero' ), $label ) ),
				checked( $d['closed'], true, false ),
				/* translators: %s: día. */
				esc_attr( sprintf( __( 'Cerrado el %s', 'guia-viajero' ), $label ) ),
				checked( $d['h24'], true, false ),
				/* translators: %s: día. */
				esc_attr( sprintf( __( 'Abierto 24 horas el %s', 'guia-viajero' ), $label ) )
			);
		}
		echo '</tbody></table>';
		echo '<p><button type="button" class="button" data-gv-copy-monday hidden>' . esc_html__( 'Copiar el lunes a todos los días', 'guia-viajero' ) . '</button></p>';
		echo '</fieldset>';
	}

	public function render_completeness( \WP_Post $post ): void {
		$c = Establishment::completeness( (int) $post->ID );
		printf(
			'<p><strong>%1$s</strong></p><div class="gv-meter" role="progressbar" aria-valuenow="%2$d" aria-valuemin="0" aria-valuemax="100" aria-label="%3$s"><span style="width:%2$d%%"></span></div>',
			/* translators: %d: porcentaje. */
			esc_html( sprintf( __( 'Completa al %d %%', 'guia-viajero' ), $c['score'] ) ),
			(int) $c['score'],
			esc_attr__( 'Ficha completa', 'guia-viajero' )
		);
		if ( $c['missing'] ) {
			/* translators: %s: lista de campos. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Falta: %s.', 'guia-viajero' ), implode( ', ', $c['missing'] ) ) ) . '</p>';
		}
	}

	public function render_featured( \WP_Post $post ): void {
		$on    = (bool) get_post_meta( $post->ID, Registry::meta_key( 'destacado' ), true );
		$until = (string) get_post_meta( $post->ID, Registry::meta_key( 'destacado_hasta' ), true );
		echo '<p><label><input type="checkbox" name="gv_destacado" value="1" ' . checked( $on, true, false ) . '> ' . esc_html__( 'Destacar este establecimiento', 'guia-viajero' ) . '</label></p>';
		echo '<p><label for="gv-destacado-hasta">' . esc_html__( 'Hasta (opcional)', 'guia-viajero' ) . '</label><br><input type="date" id="gv-destacado-hasta" name="gv_destacado_hasta" value="' . esc_attr( $until ) . '"></p>';
		echo '<p class="description">' . esc_html__( 'Los destacados salen primero en el directorio y pueden elegirse para la portada en Guía Viajero → Portada.', 'guia-viajero' ) . '</p>';
	}

	public function render_trace( \WP_Post $post ): void {
		$rows = array();
		foreach ( Registry::trace_fields() as $key => $label ) {
			$value = (string) get_post_meta( $post->ID, Registry::meta_key( $key ), true );
			if ( '' !== $value ) {
				$rows[] = '<li><strong>' . esc_html( $label ) . ':</strong> ' . ( Registry::is_url( $value ) ? '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html( (string) wp_parse_url( $value, PHP_URL_HOST ) ) . '</a>' : esc_html( $value ) ) . '</li>';
			}
		}
		echo $rows ? '<ul>' . implode( '', $rows ) . '</ul>' : '<p class="description">' . esc_html__( 'Ficha creada a mano.', 'guia-viajero' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cada fila se escapa al armarla.
	}

	/**
	 * Pestañas que tienen al menos un dato.
	 *
	 * @return array<int, string>
	 */
	private function filled_sections( int $post_id ): array {
		$out = array();
		foreach ( Registry::sections() as $key => $section ) {
			foreach ( array_keys( $section['fields'] ) as $fkey ) {
				$v = get_post_meta( $post_id, Registry::meta_key( (string) $fkey ), true );
				if ( '' !== $v && array() !== $v && null !== $v && false !== $v ) {
					$out[] = $key;
					break;
				}
			}
		}
		return $out;
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['gv_nonce'] ) || ! is_string( $_POST['gv_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gv_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea campo por campo con Registry::sanitize().
		$input  = isset( $_POST['gv'] ) && is_array( $_POST['gv'] ) ? wp_unslash( $_POST['gv'] ) : array();
		$errors = array();

		foreach ( Registry::fields() as $key => $field ) {
			$is_list = in_array( $field['type'], array( 'checkboxes', 'hours' ), true );
			$raw     = $input[ $key ] ?? ( $is_list ? array() : '' );
			$message = Registry::validate( $raw, $field );
			if ( $message ) {
				// El valor inválido no se guarda; se conserva el anterior y se avisa.
				$errors[] = $field['label'] . ': ' . $message;
				continue;
			}
			$value = Registry::sanitize( $raw, $field );
			$meta  = Registry::meta_key( (string) $key );
			if ( '' === $value || array() === $value ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $value );
			}
		}

		// Al llenar el horario estructurado, el formato anterior deja de usarse.
		if ( Hours::structured( $post_id ) ) {
			foreach ( array_keys( Registry::legacy_fields() ) as $legacy ) {
				delete_post_meta( $post_id, Registry::meta_key( (string) $legacy ) );
			}
		}

		$featured = ! empty( $_POST['gv_destacado'] );
		$until    = Registry::sanitize_date( isset( $_POST['gv_destacado_hasta'] ) ? sanitize_text_field( wp_unslash( $_POST['gv_destacado_hasta'] ) ) : '' );
		\GuiaViajero\Content\Featured::set( $post_id, $featured, $until );

		Establishment::forget( $post_id );
		if ( $errors ) {
			set_transient( 'gv_errors_' . get_current_user_id(), $errors, 60 );
		}
	}

	public function validation_notice(): void {
		$key    = 'gv_errors_' . get_current_user_id();
		$errors = get_transient( $key );
		if ( ! $errors || ! is_array( $errors ) ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Algunos datos no se guardaron porque no son válidos:', 'guia-viajero' ) . '</strong></p><ul>';
		foreach ( $errors as $error ) {
			echo '<li>' . esc_html( (string) $error ) . '</li>';
		}
		echo '</ul></div>';
	}
}
