<?php
/**
 * Campos de municipios y categorías: orden, destacado, imagen, icono e introducción.
 *
 * Se editan en las pantallas estándar de términos de WordPress.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Content;

defined( 'ABSPATH' ) || exit;

final class TermMeta {

	private const NONCE = 'gv_term_meta';

	/**
	 * Iconos disponibles para categorías (del sprite del directorio).
	 *
	 * @return array<string, string>
	 */
	public static function icons(): array {
		return array(
			''        => __( 'Automático', 'guia-viajero' ),
			'bed'     => __( 'Cama (alojamiento)', 'guia-viajero' ),
			'compass' => __( 'Brújula (experiencias)', 'guia-viajero' ),
			'cup'     => __( 'Taza (café)', 'guia-viajero' ),
			'fork'    => __( 'Cubiertos (gastronomía)', 'guia-viajero' ),
			'bag'     => __( 'Bolsa (tiendas)', 'guia-viajero' ),
			'bus'     => __( 'Bus (transporte)', 'guia-viajero' ),
			'brief'   => __( 'Maletín (servicios)', 'guia-viajero' ),
			'leaf'    => __( 'Hoja (naturaleza)', 'guia-viajero' ),
		);
	}

	/**
	 * Definición de campos por taxonomía.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function fields(): array {
		$common = array(
			'gv_orden' => array( 'type' => 'number', 'label' => __( 'Orden', 'guia-viajero' ), 'help' => __( 'Número menor sale primero en la portada y en los filtros. Vacío = orden alfabético.', 'guia-viajero' ) ),
			'gv_intro' => array( 'type' => 'textarea', 'label' => __( 'Introducción', 'guia-viajero' ), 'help' => __( 'Texto corto que sale arriba del listado de esta página.', 'guia-viajero' ) ),
		);
		return array(
			PostTypes::TOWN     => $common + array(
				'gv_destacado' => array( 'type' => 'checkbox', 'label' => __( 'Destacar en la portada', 'guia-viajero' ) ),
				'gv_imagen'    => array( 'type' => 'url', 'label' => __( 'Imagen (URL)', 'guia-viajero' ), 'help' => __( 'Opcional. Copia la URL desde Medios. Se usa solo si aporta.', 'guia-viajero' ) ),
			),
			PostTypes::CATEGORY => $common + array(
				'gv_icono' => array( 'type' => 'select', 'label' => __( 'Icono', 'guia-viajero' ), 'options' => self::icons() ),
			),
		);
	}

	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 25 );
		foreach ( array( PostTypes::TOWN, PostTypes::CATEGORY ) as $tax ) {
			add_action( $tax . '_add_form_fields', array( $this, 'add_form' ) );
			add_action( $tax . '_edit_form_fields', array( $this, 'edit_form' ) );
			add_action( 'created_' . $tax, array( $this, 'save' ) );
			add_action( 'edited_' . $tax, array( $this, 'save' ) );
			add_action( 'created_' . $tax, array( self::class, 'flush_cache' ) );
			add_action( 'edited_' . $tax, array( self::class, 'flush_cache' ) );
			add_action( 'delete_' . $tax, array( self::class, 'flush_cache' ) );
		}
	}

	public static function flush_cache(): void {
		delete_transient( 'gv_facets' );
	}

	public function register_meta(): void {
		foreach ( self::fields() as $tax => $fields ) {
			foreach ( $fields as $key => $field ) {
				register_term_meta(
					$tax,
					$key,
					array(
						'type'              => 'number' === $field['type'] ? 'integer' : ( 'checkbox' === $field['type'] ? 'boolean' : 'string' ),
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => static fn( $v ) => self::sanitize( $v, $field ),
						'auth_callback'     => static fn(): bool => current_user_can( 'manage_gv_terms' ),
					)
				);
			}
		}
	}

	/**
	 * @param mixed                $value Valor recibido.
	 * @param array<string, mixed> $field Definición.
	 * @return mixed
	 */
	public static function sanitize( $value, array $field ) {
		switch ( $field['type'] ) {
			case 'number':
				return '' === $value || null === $value ? '' : absint( $value );
			case 'checkbox':
				return (bool) $value;
			case 'url':
				return esc_url_raw( (string) $value, array( 'http', 'https' ) );
			case 'select':
				return array_key_exists( (string) $value, $field['options'] ) ? (string) $value : '';
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
		}
		return sanitize_text_field( (string) $value );
	}

	public function add_form( string $taxonomy ): void {
		wp_nonce_field( self::NONCE, 'gv_term_nonce' );
		foreach ( self::fields()[ $taxonomy ] ?? array() as $key => $field ) {
			echo '<div class="form-field">';
			$this->control( $key, $field, '' );
			echo '</div>';
		}
	}

	public function edit_form( \WP_Term $term ): void {
		wp_nonce_field( self::NONCE, 'gv_term_nonce' );
		foreach ( self::fields()[ $term->taxonomy ] ?? array() as $key => $field ) {
			echo '<tr class="form-field"><th scope="row">';
			echo 'checkbox' === $field['type'] ? esc_html( $field['label'] ) : '<label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label>';
			echo '</th><td>';
			$this->control( $key, $field, get_term_meta( $term->term_id, $key, true ), false );
			echo '</td></tr>';
		}
	}

	/**
	 * @param array<string, mixed> $field Definición.
	 * @param mixed                $value Valor guardado.
	 */
	private function control( string $key, array $field, $value, bool $with_label = true ): void {
		$help = ! empty( $field['help'] ) ? ' aria-describedby="' . esc_attr( $key . '-help' ) . '"' : '';
		if ( $with_label && 'checkbox' !== $field['type'] ) {
			echo '<label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label>';
		}
		switch ( $field['type'] ) {
			case 'checkbox':
				echo '<label><input type="checkbox" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="1" ' . checked( (bool) $value, true, false ) . '> ' . esc_html( $field['label'] ) . '</label>';
				break;
			case 'textarea':
				echo '<textarea id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" rows="3"' . $help . '>' . esc_textarea( (string) $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'select':
				echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
				foreach ( $field['options'] as $opt => $label ) {
					echo '<option value="' . esc_attr( (string) $opt ) . '" ' . selected( (string) $value, (string) $opt, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			default:
				$type = 'number' === $field['type'] ? 'number' : 'url';
				echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '"' . ( 'number' === $type ? ' min="0" step="1" style="width:8em"' : '' ) . $help . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description" id="' . esc_attr( $key . '-help' ) . '">' . esc_html( $field['help'] ) . '</p>';
		}
	}

	public function save( int $term_id ): void {
		if ( ! isset( $_POST['gv_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['gv_term_nonce'] ) ), self::NONCE ) || ! current_user_can( 'manage_gv_terms' ) ) {
			return;
		}
		$term = get_term( $term_id );
		if ( ! $term instanceof \WP_Term ) {
			return;
		}
		foreach ( self::fields()[ $term->taxonomy ] ?? array() as $key => $field ) {
			$raw   = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea abajo.
			$value = self::sanitize( is_string( $raw ) ? $raw : '', $field );
			if ( '' === $value || false === $value ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, $value );
			}
		}
	}
}
