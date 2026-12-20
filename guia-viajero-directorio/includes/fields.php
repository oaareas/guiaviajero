<?php
/**
 * Campos de la ficha: definición, caja de edición y guardado.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Días de la semana, en orden lunes → domingo, con su clave de campo.
 */
function gvd_days() {
	return array(
		'lun' => __( 'Lunes', 'guia-viajero-directorio' ),
		'mar' => __( 'Martes', 'guia-viajero-directorio' ),
		'mie' => __( 'Miércoles', 'guia-viajero-directorio' ),
		'jue' => __( 'Jueves', 'guia-viajero-directorio' ),
		'vie' => __( 'Viernes', 'guia-viajero-directorio' ),
		'sab' => __( 'Sábado', 'guia-viajero-directorio' ),
		'dom' => __( 'Domingo', 'guia-viajero-directorio' ),
	);
}

function gvd_payment_options() {
	return array(
		'efectivo'      => __( 'Efectivo', 'guia-viajero-directorio' ),
		'tarjeta'       => __( 'Tarjeta débito / crédito', 'guia-viajero-directorio' ),
		'transferencia' => __( 'Transferencia bancaria', 'guia-viajero-directorio' ),
		'nequi'         => 'Nequi',
		'daviplata'     => 'Daviplata',
		'pse'           => 'PSE',
		'qr'            => __( 'Código QR', 'guia-viajero-directorio' ),
	);
}

/**
 * Redes y presencia digital. Las marcadas como principales salen en la tarjeta del directorio.
 */
function gvd_networks() {
	return array(
		'facebook'  => array( 'label' => 'Facebook', 'icon' => 'fb', 'main' => true ),
		'instagram' => array( 'label' => 'Instagram', 'icon' => 'ig', 'main' => true ),
		'telegram'  => array( 'label' => 'Telegram', 'icon' => 'tg', 'main' => true ),
		'tiktok'    => array( 'label' => 'TikTok', 'icon' => 'tt', 'main' => false ),
		'linkedin'  => array( 'label' => 'LinkedIn', 'icon' => 'in', 'main' => false ),
		'x'         => array( 'label' => 'X', 'icon' => 'x', 'main' => false ),
		'youtube'   => array( 'label' => 'YouTube', 'icon' => 'yt', 'main' => false ),
		'web'       => array( 'label' => __( 'Sitio web', 'guia-viajero-directorio' ), 'icon' => 'web', 'main' => false ),
	);
}

/**
 * Definición de todos los campos, agrupados en secciones de la caja de edición.
 */
function gvd_field_sections() {
	$networks = array();
	foreach ( gvd_networks() as $key => $network ) {
		$networks[ $key ] = array(
			'label'       => $network['label'],
			'type'        => 'url',
			'placeholder' => 'https://',
		);
	}

	$hours = array();
	foreach ( gvd_days() as $key => $label ) {
		$hours[ 'horario_' . $key ] = array( 'label' => $label, 'type' => 'text', 'placeholder' => __( 'Ej. 8:00 a. m. – 6:00 p. m. o «Cerrado»', 'guia-viajero-directorio' ) );
	}
	$hours['horario_nota'] = array( 'label' => __( 'Nota sobre horarios', 'guia-viajero-directorio' ), 'type' => 'text', 'placeholder' => __( 'Ej. Festivos con horario de domingo', 'guia-viajero-directorio' ), 'wide' => true );

	return array(
		'contacto'       => array(
			'title'  => __( 'Contacto', 'guia-viajero-directorio' ),
			'fields' => array(
				'whatsapp'  => array( 'label' => 'WhatsApp', 'type' => 'tel', 'placeholder' => '+57 300 123 4567', 'help' => __( 'Con indicativo de país. Si está vacío, el botón principal será «Llamar».', 'guia-viajero-directorio' ) ),
				'telefonos' => array( 'label' => __( 'Teléfonos', 'guia-viajero-directorio' ), 'type' => 'lines', 'placeholder' => "+57 606 000 0000\n+57 310 000 0000", 'help' => __( 'Uno por línea. El primero aparece en la tarjeta.', 'guia-viajero-directorio' ) ),
				'email'     => array( 'label' => __( 'Correo electrónico', 'guia-viajero-directorio' ), 'type' => 'email', 'placeholder' => 'contacto@…' ),
			),
		),
		'ubicacion'      => array(
			'title'  => __( 'Ubicación', 'guia-viajero-directorio' ),
			'fields' => array(
				'direccion'    => array( 'label' => __( 'Dirección', 'guia-viajero-directorio' ), 'type' => 'text', 'placeholder' => __( 'Ej. Calle 5 # 4-20, centro', 'guia-viajero-directorio' ), 'help' => __( 'El municipio se elige en el panel lateral.', 'guia-viajero-directorio' ) ),
				'mapa_url'     => array( 'label' => __( 'Enlace de Google Maps', 'guia-viajero-directorio' ), 'type' => 'url', 'placeholder' => 'https://maps.app.goo.gl/…', 'help' => __( 'Opcional. Si está vacío, «Cómo llegar» busca la dirección y el municipio.', 'guia-viajero-directorio' ) ),
				'indicaciones' => array( 'label' => __( 'Indicaciones para llegar', 'guia-viajero-directorio' ), 'type' => 'textarea', 'wide' => true ),
			),
		),
		'redes'          => array(
			'title'  => __( 'Presencia digital', 'guia-viajero-directorio' ),
			'intro'  => __( 'Pega el enlace completo de cada perfil. Facebook, Instagram y Telegram (más WhatsApp) salen en la tarjeta del directorio; todas salen en la ficha.', 'guia-viajero-directorio' ),
			'fields' => $networks,
		),
		'servicios'      => array(
			'title'  => __( 'Servicios', 'guia-viajero-directorio' ),
			'fields' => array(
				'menu_url'        => array( 'label' => __( 'Menú o carta digital', 'guia-viajero-directorio' ), 'type' => 'url', 'placeholder' => 'https://' ),
				'catalogo_url'    => array( 'label' => __( 'Catálogo', 'guia-viajero-directorio' ), 'type' => 'url', 'placeholder' => 'https://' ),
				'reservas_url'    => array( 'label' => __( 'Reservas', 'guia-viajero-directorio' ), 'type' => 'url', 'placeholder' => 'https://' ),
				'servicios_extra' => array( 'label' => __( 'Servicios adicionales', 'guia-viajero-directorio' ), 'type' => 'text', 'placeholder' => __( 'Separados por comas: Wifi, Parqueadero, Domicilios', 'guia-viajero-directorio' ), 'wide' => true, 'help' => __( 'Los tres primeros aparecen como etiquetas en la tarjeta.', 'guia-viajero-directorio' ) ),
			),
		),
		'horarios'       => array(
			'title'  => __( 'Horarios', 'guia-viajero-directorio' ),
			'fields' => $hours,
		),
		'complementaria' => array(
			'title'  => __( 'Información complementaria', 'guia-viajero-directorio' ),
			'fields' => array(
				'pagos'           => array( 'label' => __( 'Medios de pago', 'guia-viajero-directorio' ), 'type' => 'checkboxes', 'options' => gvd_payment_options(), 'wide' => true ),
				'recomendaciones' => array( 'label' => __( 'Recomendaciones', 'guia-viajero-directorio' ), 'type' => 'textarea' ),
				'otros_datos'     => array( 'label' => __( 'Otros datos públicos', 'guia-viajero-directorio' ), 'type' => 'textarea' ),
			),
		),
		'compartir'      => array(
			'title'  => __( 'Compartir y anuncios', 'guia-viajero-directorio' ),
			'fields' => array(
				'imagen_compartir' => array( 'label' => __( 'Imagen para compartir (1200 × 630)', 'guia-viajero-directorio' ), 'type' => 'url', 'placeholder' => 'https://', 'wide' => true, 'help' => __( 'Opcional. Se usa en Facebook, WhatsApp y anuncios de Meta. Si está vacía se usa la imagen por defecto de Ajustes → Directorio y Meta.', 'guia-viajero-directorio' ) ),
			),
		),
	);
}

/**
 * Lista plana clave → definición.
 */
function gvd_fields() {
	$all = array();
	foreach ( gvd_field_sections() as $section ) {
		$all = array_merge( $all, $section['fields'] );
	}
	return $all;
}

function gvd_meta_key( $key ) {
	return '_gvd_' . $key;
}

function gvd_sanitize_field( $value, $field ) {
	switch ( $field['type'] ) {
		case 'url':
			return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
		case 'email':
			return sanitize_email( (string) $value );
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'lines':
			$lines = array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', (string) $value ) ) );
			return implode( "\n", $lines );
		case 'checkboxes':
			$value = is_array( $value ) ? $value : array();
			return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( $field['options'] ) ) );
		default:
			return sanitize_text_field( (string) $value );
	}
}

function gvd_register_meta() {
	foreach ( gvd_fields() as $key => $field ) {
		$is_list = 'checkboxes' === $field['type'];
		register_post_meta(
			'establecimiento',
			gvd_meta_key( $key ),
			array(
				'type'              => $is_list ? 'array' : 'string',
				'single'            => true,
				'show_in_rest'      => $is_list ? array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ) : true,
				'sanitize_callback' => static function ( $value ) use ( $field ) {
					return gvd_sanitize_field( $value, $field );
				},
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}
}
add_action( 'init', 'gvd_register_meta', 21 );

function gvd_add_meta_box() {
	add_meta_box( 'gvd_details', __( 'Tarjeta de presentación', 'guia-viajero-directorio' ), 'gvd_render_meta_box', 'establecimiento', 'normal', 'high' );
}
add_action( 'add_meta_boxes_establecimiento', 'gvd_add_meta_box' );

function gvd_render_meta_box( $post ) {
	wp_nonce_field( 'gvd_save_details', 'gvd_nonce' );
	echo '<p class="description">' . esc_html__( 'El nombre es el título. El extracto es la descripción breve de la tarjeta (máx. 2 líneas) y el contenido, la descripción de la ficha. Todo campo vacío se oculta en el sitio.', 'guia-viajero-directorio' ) . '</p>';

	foreach ( gvd_field_sections() as $section_key => $section ) {
		echo '<fieldset class="gvd-section"><legend>' . esc_html( $section['title'] ) . '</legend>';
		if ( ! empty( $section['intro'] ) ) {
			echo '<p class="description">' . esc_html( $section['intro'] ) . '</p>';
		}
		echo '<div class="gvd-grid">';
		foreach ( $section['fields'] as $key => $field ) {
			$id    = 'gvd-' . $key;
			$name  = 'gvd[' . $key . ']';
			$value = get_post_meta( $post->ID, gvd_meta_key( $key ), true );
			$class = 'gvd-field' . ( ! empty( $field['wide'] ) || in_array( $field['type'], array( 'textarea', 'lines' ), true ) ? ' gvd-wide' : '' );
			echo '<div class="' . esc_attr( $class ) . '">';
			if ( 'checkboxes' === $field['type'] ) {
				$value = is_array( $value ) ? $value : array();
				echo '<span class="gvd-label">' . esc_html( $field['label'] ) . '</span><div class="gvd-checks">';
				foreach ( $field['options'] as $opt => $opt_label ) {
					echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $opt ) . '" ' . checked( in_array( $opt, $value, true ), true, false ) . '> ' . esc_html( $opt_label ) . '</label>';
				}
				echo '</div>';
			} else {
				echo '<label class="gvd-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
				$ph = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
				if ( in_array( $field['type'], array( 'textarea', 'lines' ), true ) ) {
					echo '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
				} else {
					echo '<input class="widefat" type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '">';
				}
			}
			if ( ! empty( $field['help'] ) ) {
				echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div></fieldset>';
	}
}

function gvd_save_details( $post_id ) {
	if ( ! isset( $_POST['gvd_nonce'] ) || ! is_string( $_POST['gvd_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gvd_nonce'] ) ), 'gvd_save_details' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea campo por campo abajo.
	$input = isset( $_POST['gvd'] ) && is_array( $_POST['gvd'] ) ? wp_unslash( $_POST['gvd'] ) : array();

	foreach ( gvd_fields() as $key => $field ) {
		$raw   = isset( $input[ $key ] ) ? $input[ $key ] : ( 'checkboxes' === $field['type'] ? array() : '' );
		$value = gvd_sanitize_field( $raw, $field );
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $post_id, gvd_meta_key( $key ) );
		} else {
			update_post_meta( $post_id, gvd_meta_key( $key ), $value );
		}
	}
}
add_action( 'save_post_establecimiento', 'gvd_save_details' );
