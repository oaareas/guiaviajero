<?php
/**
 * Horarios: lectura del formato estructurado (_gvd_horarios) con respaldo en los campos de texto anteriores.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Data;

use GuiaViajero\Fields\Registry;

defined( 'ABSPATH' ) || exit;

final class Hours {

	/** Días en el formato de schema.org. */
	private const SCHEMA_DAYS = array(
		'lun' => 'Monday',
		'mar' => 'Tuesday',
		'mie' => 'Wednesday',
		'jue' => 'Thursday',
		'vie' => 'Friday',
		'sab' => 'Saturday',
		'dom' => 'Sunday',
	);

	/**
	 * @return array<string, array{open:string, close:string, closed:bool, h24:bool}>
	 */
	public static function structured( int $id ): array {
		$value = get_post_meta( $id, Registry::meta_key( 'horarios' ), true );
		return is_array( $value ) ? Registry::sanitize_hours( $value ) : array();
	}

	/**
	 * Filas para mostrar: día → etiqueta y texto. Compatible con el formato anterior.
	 *
	 * @return array<string, array{label:string, value:string}>
	 */
	public static function rows( int $id ): array {
		$days       = Registry::days();
		$structured = self::structured( $id );
		$out        = array();

		if ( $structured ) {
			foreach ( $days as $key => $label ) {
				if ( ! isset( $structured[ $key ] ) ) {
					continue;
				}
				$d = $structured[ $key ];
				if ( $d['closed'] ) {
					$text = __( 'Cerrado', 'guia-viajero' );
				} elseif ( $d['h24'] ) {
					$text = __( 'Abierto 24 horas', 'guia-viajero' );
				} else {
					$text = self::format_time( $d['open'] ) . ' – ' . self::format_time( $d['close'] );
				}
				$out[ $key ] = array( 'label' => $label, 'value' => $text );
			}
			return $out;
		}

		foreach ( $days as $key => $label ) {
			$value = (string) get_post_meta( $id, Registry::meta_key( 'horario_' . $key ), true );
			if ( '' !== $value ) {
				$out[ $key ] = array( 'label' => $label, 'value' => $value );
			}
		}
		return $out;
	}

	/**
	 * openingHoursSpecification de schema.org (solo con horario estructurado).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function spec( int $id ): array {
		$out = array();
		foreach ( self::structured( $id ) as $key => $d ) {
			if ( $d['closed'] ) {
				continue;
			}
			$out[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => 'https://schema.org/' . self::SCHEMA_DAYS[ $key ],
				'opens'     => $d['h24'] ? '00:00' : $d['open'],
				'closes'    => $d['h24'] ? '23:59' : $d['close'],
			);
		}
		return $out;
	}

	/**
	 * 14:30 → 2:30 p. m. (formato usual en Colombia).
	 */
	public static function format_time( string $hhmm ): string {
		[ $h, $m ] = array_map( 'intval', explode( ':', $hhmm ) + array( 0, 0 ) );
		$suffix    = $h < 12 ? 'a. m.' : 'p. m.';
		$h12       = 0 === $h % 12 ? 12 : $h % 12;
		return sprintf( '%d:%02d %s', $h12, $m, $suffix );
	}
}
