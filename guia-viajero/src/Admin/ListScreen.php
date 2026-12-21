<?php
/**
 * Listado de establecimientos en el escritorio: columnas, filtros y acciones en lote.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Admin;

use GuiaViajero\Content\Featured;
use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Fields\Registry;

defined( 'ABSPATH' ) || exit;

final class ListScreen {

	public function register(): void {
		$pt = PostTypes::POST_TYPE;
		add_filter( "manage_{$pt}_posts_columns", array( $this, 'columns' ) );
		add_action( "manage_{$pt}_posts_custom_column", array( $this, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filters' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'apply_filters' ) );
		add_filter( "bulk_actions-edit-{$pt}", array( $this, 'bulk_actions' ) );
		add_filter( "handle_bulk_actions-edit-{$pt}", array( $this, 'handle_bulk' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
	}

	/**
	 * @param array<string, string> $cols Columnas.
	 * @return array<string, string>
	 */
	public function columns( array $cols ): array {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['gv_featured'] = '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Destacado', 'guia-viajero' ) . '</span>';
				$out['gv_complete'] = esc_html__( 'Ficha', 'guia-viajero' );
			}
		}
		unset( $out['author'] );
		return $out;
	}

	public function column( string $col, int $post_id ): void {
		if ( 'gv_featured' === $col ) {
			if ( (int) get_post_field( 'menu_order', $post_id ) === 1 ) {
				echo '<span class="dashicons dashicons-star-filled gv-star" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Destacado', 'guia-viajero' ) . '</span>';
			}
			return;
		}
		if ( 'gv_complete' === $col ) {
			$c = Establishment::completeness( $post_id );
			printf(
				'<span class="gv-meter is-small" title="%1$s"><span style="width:%2$d%%"></span></span> <span class="gv-pct">%2$d %%</span>',
				/* translators: %s: campos faltantes. */
				esc_attr( $c['missing'] ? sprintf( __( 'Falta: %s', 'guia-viajero' ), implode( ', ', $c['missing'] ) ) : __( 'Completa', 'guia-viajero' ) ),
				(int) $c['score']
			);
		}
	}

	/**
	 * Valor saneado de un filtro del listado.
	 */
	private static function param( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtro de listado, solo lectura.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	public function filters( string $post_type, string $which = 'top' ): void {
		if ( PostTypes::POST_TYPE !== $post_type || 'top' !== $which ) {
			return;
		}
		foreach ( array( PostTypes::TOWN => __( 'Todos los municipios', 'guia-viajero' ), PostTypes::CATEGORY => __( 'Todas las categorías', 'guia-viajero' ) ) as $tax => $all ) {
			wp_dropdown_categories(
				array(
					'taxonomy'        => $tax,
					'name'            => $tax,
					'value_field'     => 'slug',
					'show_option_all' => $all,
					'hide_empty'      => false,
					'hierarchical'    => true,
					'selected'        => self::param( $tax ),
					'orderby'         => 'name',
				)
			);
		}

		global $wpdb;
		$batches = wp_cache_get( 'gv_batches', 'guia-viajero' );
		if ( false === $batches ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$batches = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_value", Registry::meta_key( 'import_batch' ) ) );
			wp_cache_set( 'gv_batches', $batches, 'guia-viajero', 300 );
		}
		if ( $batches ) {
			echo '<label class="screen-reader-text" for="gv_lote">' . esc_html__( 'Lote de importación', 'guia-viajero' ) . '</label><select name="gv_lote" id="gv_lote"><option value="">' . esc_html__( 'Todos los orígenes', 'guia-viajero' ) . '</option>';
			foreach ( $batches as $b ) {
				echo '<option value="' . esc_attr( (string) $b ) . '" ' . selected( self::param( 'gv_lote' ), (string) $b, false ) . '>' . esc_html( (string) $b ) . '</option>';
			}
			echo '</select>';
		}
		echo '<label class="screen-reader-text" for="gv_destacado">' . esc_html__( 'Destacados', 'guia-viajero' ) . '</label><select name="gv_destacado" id="gv_destacado"><option value="">' . esc_html__( 'Destacados y no destacados', 'guia-viajero' ) . '</option><option value="1" ' . selected( self::param( 'gv_destacado' ), '1', false ) . '>' . esc_html__( 'Solo destacados', 'guia-viajero' ) . '</option></select>';
	}

	public function apply_filters( \WP_Query $q ): void {
		if ( ! is_admin() || ! $q->is_main_query() || PostTypes::POST_TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . PostTypes::POST_TYPE !== $screen->id ) {
			return;
		}
		$batch = self::param( 'gv_lote' );
		if ( '' !== $batch ) {
			$q->set( 'meta_key', Registry::meta_key( 'import_batch' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$q->set( 'meta_value', $batch ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( '1' === self::param( 'gv_destacado' ) ) {
			$q->set( 'menu_order', 1 );
		}
		if ( ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', 'modified' );
			$q->set( 'order', 'DESC' );
		}
	}

	/**
	 * @param array<string, string> $actions Acciones.
	 * @return array<string, string>
	 */
	public function bulk_actions( array $actions ): array {
		$actions['gv_feature']   = __( 'Destacar', 'guia-viajero' );
		$actions['gv_unfeature'] = __( 'Quitar destacado', 'guia-viajero' );
		$actions['gv_draft']     = __( 'Pasar a borrador (despublicar)', 'guia-viajero' );
		return $actions;
	}

	/**
	 * WordPress ya comprobó el nonce del formulario del listado (check_admin_referer en edit.php).
	 *
	 * @param array<int, int> $ids IDs seleccionados.
	 */
	public function handle_bulk( string $redirect, string $action, array $ids ): string {
		if ( ! in_array( $action, array( 'gv_feature', 'gv_unfeature', 'gv_draft' ), true ) ) {
			return $redirect;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( 'gv_draft' === $action ) {
				if ( 'publish' === get_post_status( $id ) && current_user_can( 'publish_establecimientos' ) ) {
					wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
					++$done;
				}
				continue;
			}
			Featured::set( $id, 'gv_feature' === $action );
			Establishment::forget( $id );
			++$done;
		}
		\GuiaViajero\Search\Query::flush();
		Dashboard::flush();
		return add_query_arg( array( 'gv_bulk' => $action, 'gv_done' => $done ), remove_query_arg( array( 'gv_bulk', 'gv_done' ), $redirect ) );
	}

	public function bulk_notice(): void {
		$action = self::param( 'gv_bulk' );
		if ( '' === $action ) {
			return;
		}
		$n        = absint( self::param( 'gv_done' ) );
		$messages = array(
			/* translators: %d: cantidad. */
			'gv_feature'   => _n( '%d establecimiento destacado.', '%d establecimientos destacados.', $n, 'guia-viajero' ),
			/* translators: %d: cantidad. */
			'gv_unfeature' => _n( '%d establecimiento dejó de estar destacado.', '%d establecimientos dejaron de estar destacados.', $n, 'guia-viajero' ),
			/* translators: %d: cantidad. */
			'gv_draft'     => _n( '%d establecimiento pasó a borrador.', '%d establecimientos pasaron a borrador.', $n, 'guia-viajero' ),
		);
		if ( isset( $messages[ $action ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( $messages[ $action ], $n ) ) . '</p></div>';
		}
	}
}
