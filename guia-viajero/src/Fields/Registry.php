<?php
/**
 * Registro único de los campos de la ficha.
 *
 * De aquí salen el formulario por pestañas, el saneado y validación al guardar, el registro de metadatos
 * (y su exposición en la API REST) y los datos que leen las plantillas. Agregar un campo es agregar una entrada.
 * Las claves de metadatos se conservan del plugin anterior: _gvd_{clave}.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Fields;

use GuiaViajero\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

final class Registry {

	public const PREFIX = '_gvd_';

	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 21 );
	}

	public static function meta_key( string $key ): string {
		return self::PREFIX . $key;
	}

	/** @return array<string, string> */
	public static function days(): array {
		return array(
			'lun' => __( 'Lunes', 'guia-viajero' ),
			'mar' => __( 'Martes', 'guia-viajero' ),
			'mie' => __( 'Miércoles', 'guia-viajero' ),
			'jue' => __( 'Jueves', 'guia-viajero' ),
			'vie' => __( 'Viernes', 'guia-viajero' ),
			'sab' => __( 'Sábado', 'guia-viajero' ),
			'dom' => __( 'Domingo', 'guia-viajero' ),
		);
	}

	/** @return array<string, string> */
	public static function payment_options(): array {
		return array(
			'efectivo'      => __( 'Efectivo', 'guia-viajero' ),
			'tarjeta'       => __( 'Tarjeta débito / crédito', 'guia-viajero' ),
			'transferencia' => __( 'Transferencia bancaria', 'guia-viajero' ),
			'nequi'         => 'Nequi',
			'daviplata'     => 'Daviplata',
			'pse'           => 'PSE',
			'qr'            => __( 'Código QR', 'guia-viajero' ),
		);
	}

	/**
	 * Redes y presencia digital. «main»: salen en la tarjeta compacta (decisión de Oscar: Facebook, Instagram, Telegram y WhatsApp).
	 *
	 * @return array<string, array{label:string, icon:string, main:bool}>
	 */
	public static function networks(): array {
		return array(
			'facebook'  => array( 'label' => 'Facebook', 'icon' => 'fb', 'main' => true ),
			'instagram' => array( 'label' => 'Instagram', 'icon' => 'ig', 'main' => true ),
			'telegram'  => array( 'label' => 'Telegram', 'icon' => 'tg', 'main' => true ),
			'tiktok'    => array( 'label' => 'TikTok', 'icon' => 'tt', 'main' => false ),
			'linkedin'  => array( 'label' => 'LinkedIn', 'icon' => 'in', 'main' => false ),
			'x'         => array( 'label' => 'X', 'icon' => 'x', 'main' => false ),
			'youtube'   => array( 'label' => 'YouTube', 'icon' => 'yt', 'main' => false ),
		);
	}

	/**
	 * Pestañas del formulario con sus campos.
	 *
	 * Tipos: text, tel, email, url, textarea, lines, checkboxes, hours, whatsapp.
	 *
	 * @return array<string, array{title:string, intro?:string, fields:array<string, array<string, mixed>>}>
	 */
	public static function sections(): array {
		$networks = array();
		foreach ( self::networks() as $key => $network ) {
			$networks[ $key ] = array( 'label' => $network['label'], 'type' => 'url', 'placeholder' => 'https://' );
		}

		return array(
			'contacto'  => array(
				'title'  => __( 'Contacto', 'guia-viajero' ),
				'fields' => array(
					'telefonos' => array( 'label' => __( 'Teléfonos', 'guia-viajero' ), 'type' => 'lines', 'placeholder' => "+57 606 000 0000\n+57 310 000 0000", 'help' => __( 'Uno por línea, con indicativo. El primero aparece en la tarjeta.', 'guia-viajero' ), 'weight' => 20 ),
					'whatsapp'  => array( 'label' => 'WhatsApp', 'type' => 'whatsapp', 'placeholder' => '+57 300 123 4567', 'help' => __( 'Con indicativo de país. Si está lleno, el botón principal de la tarjeta será «WhatsApp».', 'guia-viajero' ), 'weight' => 10 ),
					'email'     => array( 'label' => __( 'Correo electrónico', 'guia-viajero' ), 'type' => 'email', 'placeholder' => 'contacto@…', 'help' => __( 'Publícalo solo si el establecimiento lo autoriza.', 'guia-viajero' ) ),
					'web'       => array( 'label' => __( 'Sitio web', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://', 'weight' => 5 ),
				),
			),
			'ubicacion' => array(
				'title'  => __( 'Ubicación', 'guia-viajero' ),
				'fields' => array(
					'direccion'    => array( 'label' => __( 'Dirección', 'guia-viajero' ), 'type' => 'text', 'placeholder' => __( 'Ej. Calle 5 # 4-20, centro', 'guia-viajero' ), 'help' => __( 'El municipio se elige en el panel lateral.', 'guia-viajero' ), 'weight' => 15 ),
					'mapa_url'     => array( 'label' => __( 'Enlace de Google Maps', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://maps.app.goo.gl/…', 'help' => __( 'Opcional. Si está vacío, «Cómo llegar» busca la dirección y el municipio.', 'guia-viajero' ) ),
					'indicaciones' => array( 'label' => __( 'Indicaciones para llegar', 'guia-viajero' ), 'type' => 'textarea' ),
				),
			),
			'horarios'  => array(
				'title'  => __( 'Horarios', 'guia-viajero' ),
				'fields' => array(
					'horarios'     => array( 'label' => __( 'Horario semanal', 'guia-viajero' ), 'type' => 'hours', 'weight' => 10 ),
					'horario_nota' => array( 'label' => __( 'Nota sobre horarios', 'guia-viajero' ), 'type' => 'text', 'placeholder' => __( 'Ej. Festivos con horario de domingo', 'guia-viajero' ) ),
				),
			),
			'redes'     => array(
				'title'  => __( 'Redes', 'guia-viajero' ),
				'intro'  => __( 'Pega el enlace completo de cada perfil. Facebook, Instagram y Telegram (más WhatsApp) salen en la tarjeta; todas salen en la ficha.', 'guia-viajero' ),
				'fields' => $networks,
			),
			'digital'   => array(
				'title'  => __( 'Menú, catálogo y reservas', 'guia-viajero' ),
				'fields' => array(
					'menu_url'     => array( 'label' => __( 'Menú o carta digital', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://', 'help' => __( 'Enlace externo o un PDF subido a la Biblioteca de medios.', 'guia-viajero' ) ),
					'catalogo_url' => array( 'label' => __( 'Catálogo', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://' ),
					'reservas_url' => array( 'label' => __( 'Reservas', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://' ),
				),
			),
			'adicional' => array(
				'title'  => __( 'Adicional', 'guia-viajero' ),
				'fields' => array(
					'servicios_extra'  => array( 'label' => __( 'Servicios adicionales', 'guia-viajero' ), 'type' => 'text', 'placeholder' => __( 'Separados por comas: Wifi, Parqueadero, Domicilios', 'guia-viajero' ), 'help' => __( 'Los tres primeros aparecen como etiquetas en la tarjeta.', 'guia-viajero' ) ),
					'pagos'            => array( 'label' => __( 'Medios de pago', 'guia-viajero' ), 'type' => 'checkboxes', 'options' => self::payment_options() ),
					'recomendaciones'  => array( 'label' => __( 'Recomendaciones', 'guia-viajero' ), 'type' => 'textarea' ),
					'otros_datos'      => array( 'label' => __( 'Otros datos públicos', 'guia-viajero' ), 'type' => 'textarea' ),
					'imagen_compartir' => array( 'label' => __( 'Imagen para compartir (1200 × 630)', 'guia-viajero' ), 'type' => 'url', 'placeholder' => 'https://', 'help' => __( 'Opcional. Se usa en Facebook, WhatsApp y anuncios. Si está vacía se usa la imagen por defecto de Configuración.', 'guia-viajero' ) ),
				),
			),
		);
	}

	/**
	 * Campos heredados que ya no salen en el formulario pero se siguen leyendo (horario por día en texto libre).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function legacy_fields(): array {
		$out = array();
		foreach ( self::days() as $key => $label ) {
			$out[ 'horario_' . $key ] = array( 'label' => $label, 'type' => 'text' );
		}
		return $out;
	}

	/**
	 * Trazabilidad de importaciones: solo lectura en el panel.
	 *
	 * @return array<string, string>
	 */
	public static function trace_fields(): array {
		return array(
			'fuente'       => __( 'Fuente', 'guia-viajero' ),
			'origen'       => __( 'Origen', 'guia-viajero' ),
			'rnt'          => __( 'RNT', 'guia-viajero' ),
			'import_batch' => __( 'Lote de importación', 'guia-viajero' ),
		);
	}

	/** @return array<string, array<string, mixed>> */
	public static function fields(): array {
		$all = array();
		foreach ( self::sections() as $section ) {
			$all = array_merge( $all, $section['fields'] );
		}
		return $all;
	}

	/**
	 * Saneado por tipo de campo.
	 *
	 * @param mixed                $value Valor recibido.
	 * @param array<string, mixed> $field Definición.
	 * @return mixed
	 */
	public static function sanitize( $value, array $field ) {
		switch ( $field['type'] ) {
			case 'url':
				return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
			case 'email':
				return sanitize_email( (string) $value );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			case 'lines':
				$lines = array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', (string) $value ) ?: array() ) );
				return implode( "\n", $lines );
			case 'whatsapp':
				$digits = preg_replace( '/\D+/', '', (string) $value );
				return '' === $digits ? '' : sanitize_text_field( trim( (string) $value ) );
			case 'checkboxes':
				$value = is_array( $value ) ? $value : array();
				return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( $field['options'] ) ) );
			case 'hours':
				return self::sanitize_hours( $value );
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Horario estructurado: por día abre, cierra, cerrado o 24 horas. Días sin dato no se guardan.
	 *
	 * @param mixed $value Datos del formulario.
	 * @return array<string, array{open:string, close:string, closed:bool, h24:bool}>
	 */
	public static function sanitize_hours( $value ): array {
		$value = is_array( $value ) ? $value : array();
		$out   = array();
		$time  = static function ( $t ): string {
			$t = trim( (string) $t );
			return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $t ) ? $t : '';
		};
		foreach ( array_keys( self::days() ) as $day ) {
			$d      = isset( $value[ $day ] ) && is_array( $value[ $day ] ) ? $value[ $day ] : array();
			$closed = ! empty( $d['closed'] );
			$h24    = ! $closed && ! empty( $d['h24'] );
			$open   = $closed || $h24 ? '' : $time( $d['open'] ?? '' );
			$close  = $closed || $h24 ? '' : $time( $d['close'] ?? '' );
			if ( $closed || $h24 || ( $open && $close ) ) {
				$out[ $day ] = array( 'open' => $open, 'close' => $close, 'closed' => $closed, 'h24' => $h24 );
			}
		}
		return $out;
	}

	/**
	 * Mensaje de validación de un valor recibido, o cadena vacía si es válido.
	 *
	 * @param mixed                $raw   Valor sin sanear.
	 * @param array<string, mixed> $field Definición.
	 */
	public static function validate( $raw, array $field ): string {
		if ( is_array( $raw ) ) {
			return '';
		}
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		switch ( $field['type'] ) {
			case 'url':
				return self::is_url( $raw ) ? '' : __( 'escribe una dirección completa, por ejemplo https://ejemplo.com', 'guia-viajero' );
			case 'email':
				return is_email( $raw ) ? '' : __( 'no es un correo válido', 'guia-viajero' );
			case 'whatsapp':
				$digits = preg_replace( '/\D+/', '', $raw );
				return strlen( $digits ) >= 10 && strlen( $digits ) <= 15 ? '' : __( 'escribe el número con indicativo, por ejemplo +57 300 123 4567', 'guia-viajero' );
		}
		return '';
	}

	/**
	 * URL http(s) bien formada con dominio. Sin consultar DNS (wp_http_validate_url lo hace y es lento).
	 */
	public static function is_url( string $url ): bool {
		$parts = wp_parse_url( $url );
		return false !== filter_var( $url, FILTER_VALIDATE_URL )
			&& in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), array( 'http', 'https' ), true )
			&& str_contains( (string) ( $parts['host'] ?? '' ), '.' );
	}

	public function register_meta(): void {
		$auth = static fn( $allowed, $meta_key, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id );

		foreach ( array_merge( self::fields(), self::legacy_fields() ) as $key => $field ) {
			$args = array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( $value ) => self::sanitize( $value, $field ),
				'auth_callback'     => $auth,
			);
			if ( 'checkboxes' === $field['type'] ) {
				$args['type']         = 'array';
				$args['show_in_rest'] = array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) );
			} elseif ( 'hours' === $field['type'] ) {
				$day                  = array(
					'type'       => 'object',
					'properties' => array(
						'open'   => array( 'type' => 'string' ),
						'close'  => array( 'type' => 'string' ),
						'closed' => array( 'type' => 'boolean' ),
						'h24'    => array( 'type' => 'boolean' ),
					),
				);
				$args['type']         = 'object';
				$args['show_in_rest'] = array(
					'schema' => array(
						'type'                 => 'object',
						'properties'           => array_fill_keys( array_keys( self::days() ), $day ),
						'additionalProperties' => false,
					),
				);
			}
			register_post_meta( PostTypes::POST_TYPE, self::meta_key( (string) $key ), $args );
		}

		register_post_meta(
			PostTypes::POST_TYPE,
			self::meta_key( 'destacado' ),
			array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth )
		);
		register_post_meta(
			PostTypes::POST_TYPE,
			self::meta_key( 'destacado_hasta' ),
			array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth, 'sanitize_callback' => array( self::class, 'sanitize_date' ) )
		);
	}

	public static function sanitize_date( $value ): string {
		$value = trim( (string) $value );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}
}
