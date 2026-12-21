<?php
/**
 * Panel de inicio: estado del directorio y accesos rápidos.
 *
 * Cifras con consultas agregadas (una por bloque) y en caché 10 minutos.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Admin;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Fields\Registry;
use GuiaViajero\Search\Query;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	private const CACHE = 'gv_dashboard_stats';

	public function register(): void {
		add_action( 'save_post_' . PostTypes::POST_TYPE, array( self::class, 'flush' ) );
		add_action( 'deleted_post', array( self::class, 'flush' ) );
	}

	public static function flush(): void {
		delete_transient( self::CACHE );
	}

	/** @return array<string, mixed> */
	public static function stats(): array {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$counts = wp_count_posts( PostTypes::POST_TYPE );

		// Cuántas fichas publicadas tienen cada dato clave.
		$keys = array(
			'whatsapp'  => Registry::meta_key( 'whatsapp' ),
			'telefonos' => Registry::meta_key( 'telefonos' ),
			'direccion' => Registry::meta_key( 'direccion' ),
			'mapa_url'  => Registry::meta_key( 'mapa_url' ),
			'horarios'  => Registry::meta_key( 'horarios' ),
			'logo'      => '_thumbnail_id',
		);
		$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders -- marcadores generados arriba.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_key, COUNT(DISTINCT pm.post_id) AS n FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = %s AND p.post_status = 'publish' AND pm.meta_value <> '' AND pm.meta_key IN ($in) GROUP BY pm.meta_key", array_merge( array( PostTypes::POST_TYPE ), array_values( $keys ) ) ) );
		$have = array();
		foreach ( (array) $rows as $r ) {
			$have[ (string) array_search( $r->meta_key, $keys, true ) ] = (int) $r->n;
		}

		// Lotes de importación con borradores pendientes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$batches = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_value AS batch, SUM(p.post_status = 'publish') AS pub, SUM(p.post_status = 'draft') AS draft FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = %s AND pm.meta_key = %s GROUP BY pm.meta_value", PostTypes::POST_TYPE, Registry::meta_key( 'import_batch' ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$featured = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND menu_order = 1", PostTypes::POST_TYPE ) );

		$stats = array(
			'publish'  => (int) ( $counts->publish ?? 0 ),
			'draft'    => (int) ( $counts->draft ?? 0 ),
			'pending'  => (int) ( $counts->pending ?? 0 ),
			'have'     => $have,
			'batches'  => array_map( static fn( $b ) => array( 'batch' => (string) $b->batch, 'pub' => (int) $b->pub, 'draft' => (int) $b->draft ), (array) $batches ),
			'featured' => $featured,
		);
		set_transient( self::CACHE, $stats, 10 * MINUTE_IN_SECONDS );
		return $stats;
	}

	public static function render(): void {
		if ( ! current_user_can( 'edit_establecimientos' ) ) {
			wp_die( esc_html__( 'No tienes permiso para ver esta página.', 'guia-viajero' ) );
		}
		$s    = self::stats();
		$list = admin_url( 'edit.php?post_type=' . PostTypes::POST_TYPE );
		$pub  = max( 1, $s['publish'] );
		$labels = array(
			'telefonos' => __( 'Teléfono', 'guia-viajero' ),
			'direccion' => __( 'Dirección', 'guia-viajero' ),
			'whatsapp'  => __( 'WhatsApp', 'guia-viajero' ),
			'horarios'  => __( 'Horario', 'guia-viajero' ),
			'mapa_url'  => __( 'Enlace de mapa', 'guia-viajero' ),
			'logo'      => __( 'Logotipo', 'guia-viajero' ),
		);
		?>
		<div class="wrap gv-wrap">
			<h1><?php esc_html_e( 'Guía Viajero', 'guia-viajero' ); ?></h1>
			<p class="gv-lead"><?php esc_html_e( 'Administra el directorio: fichas, municipios, categorías, portada y configuración.', 'guia-viajero' ); ?></p>

			<div class="gv-actions">
				<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . PostTypes::POST_TYPE ) ); ?>"><?php esc_html_e( 'Añadir establecimiento', 'guia-viajero' ); ?></a>
				<a class="button button-hero" href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'Ver todos', 'guia-viajero' ); ?></a>
				<a class="button button-hero" href="<?php echo esc_url( Query::url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Abrir el directorio', 'guia-viajero' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(se abre en otra pestaña)', 'guia-viajero' ); ?></span></a>
			</div>

			<div class="gv-cards">
				<a class="gv-stat" href="<?php echo esc_url( add_query_arg( 'post_status', 'publish', $list ) ); ?>"><strong><?php echo esc_html( number_format_i18n( $s['publish'] ) ); ?></strong><span><?php esc_html_e( 'Publicados', 'guia-viajero' ); ?></span></a>
				<a class="gv-stat" href="<?php echo esc_url( add_query_arg( 'post_status', 'draft', $list ) ); ?>"><strong><?php echo esc_html( number_format_i18n( $s['draft'] ) ); ?></strong><span><?php esc_html_e( 'Por revisar (borrador)', 'guia-viajero' ); ?></span></a>
				<a class="gv-stat" href="<?php echo esc_url( add_query_arg( 'post_status', 'pending', $list ) ); ?>"><strong><?php echo esc_html( number_format_i18n( $s['pending'] ) ); ?></strong><span><?php esc_html_e( 'Enviados por dueños', 'guia-viajero' ); ?></span></a>
				<a class="gv-stat" href="<?php echo esc_url( add_query_arg( 'gv_destacado', '1', $list ) ); ?>"><strong><?php echo esc_html( number_format_i18n( $s['featured'] ) ); ?></strong><span><?php esc_html_e( 'Destacados', 'guia-viajero' ); ?></span></a>
			</div>

			<div class="gv-columns">
				<section class="gv-box">
					<h2><?php esc_html_e( 'Qué tan completas están las fichas publicadas', 'guia-viajero' ); ?></h2>
					<table class="gv-bars" role="presentation">
						<?php foreach ( $labels as $key => $label ) : ?>
							<?php
							$n   = (int) ( $s['have'][ $key ] ?? 0 );
							$pct = (int) round( 100 * $n / $pub );
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $label ); ?></th>
								<td><span class="gv-bar"><span style="width:<?php echo (int) $pct; ?>%"></span></span></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $n ) . ' · ' . $pct . ' %' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
					<p class="description"><?php esc_html_e( 'Completar WhatsApp, horario y mapa hace la tarjeta mucho más útil. Pide los datos a cada establecimiento y llénalos en su ficha.', 'guia-viajero' ); ?></p>
				</section>

				<?php if ( $s['batches'] ) : ?>
					<section class="gv-box">
						<h2><?php esc_html_e( 'Lotes de importación', 'guia-viajero' ); ?></h2>
						<table class="widefat striped">
							<thead><tr><th scope="col"><?php esc_html_e( 'Lote', 'guia-viajero' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Publicadas', 'guia-viajero' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Borrador', 'guia-viajero' ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( $s['batches'] as $b ) : ?>
								<tr>
									<td><a href="<?php echo esc_url( add_query_arg( 'gv_lote', rawurlencode( $b['batch'] ), $list ) ); ?>"><?php echo esc_html( $b['batch'] ); ?></a></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $b['pub'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $b['draft'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</section>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
