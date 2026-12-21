<?php
/**
 * Destacados: casilla en la ficha, orden en el directorio y vencimiento.
 *
 * Un destacado tiene menu_order = 1 para ordenar sin JOIN de metadatos (orderby menu_order DESC, title ASC).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Content;

use GuiaViajero\Fields\Registry;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Featured {

	public const CRON = 'gv_expire_featured';

	public function register(): void {
		add_action( self::CRON, array( self::class, 'expire' ) );
		add_action(
			'init',
			static function (): void {
				if ( ! wp_next_scheduled( self::CRON ) ) {
					wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
				}
			}
		);
	}

	public static function set( int $post_id, bool $on, string $until = '' ): void {
		if ( $on ) {
			update_post_meta( $post_id, Registry::meta_key( 'destacado' ), true );
		} else {
			delete_post_meta( $post_id, Registry::meta_key( 'destacado' ) );
		}
		if ( $on && $until ) {
			update_post_meta( $post_id, Registry::meta_key( 'destacado_hasta' ), $until );
		} else {
			delete_post_meta( $post_id, Registry::meta_key( 'destacado_hasta' ) );
		}

		$order = $on ? 1 : 0;
		if ( (int) get_post_field( 'menu_order', $post_id ) !== $order ) {
			global $wpdb;
			// Actualización directa para no disparar save_post otra vez dentro del guardado.
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $post_id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $post_id );
		}
	}

	/**
	 * Quita los destacados vencidos (tarea diaria).
	 */
	public static function expire(): void {
		$today = wp_date( 'Y-m-d' );
		$ids   = get_posts(
			array(
				'post_type'      => PostTypes::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => Registry::meta_key( 'destacado_hasta' ), 'value' => $today, 'compare' => '<', 'type' => 'DATE' ),
				),
			)
		);
		foreach ( $ids as $id ) {
			self::set( (int) $id, false );
		}
	}

	/**
	 * Establecimientos para la portada: primero los elegidos en Portada, luego los destacados.
	 *
	 * @return array<int, int>
	 */
	public static function for_home( int $limit = 0 ): array {
		$limit  = $limit ?: (int) Options::get( Options::HOME, 'featured_max' );
		$chosen = array_values(
			array_filter(
				(array) Options::get( Options::HOME, 'featured_ids' ),
				static fn( $id ): bool => 'publish' === get_post_status( (int) $id )
			)
		);
		$ids = array_map( 'intval', array_slice( $chosen, 0, $limit ) );
		if ( count( $ids ) < $limit ) {
			$more = get_posts(
				array(
					'post_type'      => PostTypes::POST_TYPE,
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => $limit - count( $ids ),
					'post__not_in'   => $ids ?: array( 0 ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
					'menu_order'     => 1,
					'orderby'        => 'rand',
					'no_found_rows'  => true,
				)
			);
			$ids = array_merge( $ids, array_map( 'intval', $more ) );
		}
		return $ids;
	}
}
