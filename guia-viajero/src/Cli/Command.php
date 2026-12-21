<?php
/**
 * Comandos WP-CLI: verificación de datos, importación y migraciones con simulación previa.
 *
 *   wp guia-viajero stats
 *   wp guia-viajero snapshot <archivo.json>         Huella de cada ficha (antes de un cambio).
 *   wp guia-viajero verify <archivo.json>           Compara con la huella: nada perdido ni alterado.
 *   wp guia-viajero import <archivo.json> [--lote=] [--modo=stage|publish|rollback]
 *   wp guia-viajero asignar-tipos [--min=3] [--dry-run]
 *   wp guia-viajero migrar-destinos [--dry-run] [--rollback]
 *
 * Toda operación que cambia datos admite --dry-run y es reversible (papelera, no borrado).
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Cli;

use GuiaViajero\Content\Featured;
use GuiaViajero\Content\PostTypes;
use GuiaViajero\Fields\Registry;
use GuiaViajero\Search\Query;
use GuiaViajero\Seo\Redirects;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

final class Command {

	private const DESTINOS_BATCH = 'destinos-migracion';

	/**
	 * Resumen del directorio.
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function stats( array $args, array $assoc ): void {
		$c = wp_count_posts( PostTypes::POST_TYPE );
		WP_CLI::log( sprintf( 'Establecimientos: %d publicados, %d borrador, %d pendientes, %d papelera', $c->publish ?? 0, $c->draft ?? 0, $c->pending ?? 0, $c->trash ?? 0 ) );
		foreach ( array( PostTypes::TOWN, PostTypes::CATEGORY ) as $tax ) {
			Query::flush();
			$rows = array_map( static fn( $t ) => array( 'nombre' => $t['name'], 'slug' => $t['slug'], 'padre' => $t['parent'], 'fichas' => $t['count'] ), Query::facet( $tax ) );
			WP_CLI::log( "\n" . $tax );
			WP_CLI\Utils\format_items( 'table', $rows, array( 'nombre', 'slug', 'padre', 'fichas' ) );
		}
		if ( post_type_exists( 'destino' ) ) {
			WP_CLI::log( sprintf( "\nDestinos (plugin anterior): %d publicados", wp_count_posts( 'destino' )->publish ?? 0 ) );
		}
	}

	/**
	 * Huella de las fichas.
	 *
	 * @return array<int, string>
	 */
	private static function fingerprints(): array {
		global $wpdb;
		$out = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID", PostTypes::POST_TYPE ) );
		foreach ( array_chunk( array_map( 'intval', $ids ), 500 ) as $chunk ) {
			update_meta_cache( 'post', $chunk );
			update_object_term_cache( $chunk, PostTypes::POST_TYPE );
			foreach ( $chunk as $id ) {
				$p    = get_post( $id );
				$meta = array();
				foreach ( (array) get_post_meta( $id ) as $k => $v ) {
					if ( str_starts_with( (string) $k, Registry::PREFIX ) || '_thumbnail_id' === $k ) {
						$meta[ $k ] = $v;
					}
				}
				ksort( $meta );
				$terms = array();
				foreach ( array( PostTypes::TOWN, PostTypes::CATEGORY ) as $tax ) {
					$t              = get_the_terms( $id, $tax );
					$terms[ $tax ] = is_array( $t ) ? wp_list_pluck( $t, 'slug' ) : array();
					sort( $terms[ $tax ] );
				}
				$out[ $id ] = md5( (string) wp_json_encode( array( $p->post_title, $p->post_name, $p->post_status, $p->post_excerpt, md5( $p->post_content ), $meta, $terms ) ) );
			}
			wp_cache_flush_runtime();
		}
		return $out;
	}

	/**
	 * Guarda la huella de cada ficha (título, estado, textos, términos y metadatos _gvd_*).
	 *
	 * ## OPTIONS
	 *
	 * <archivo>
	 * : Ruta del archivo JSON a crear.
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function snapshot( array $args, array $assoc ): void {
		$prints = self::fingerprints();
		$data   = array( 'fecha' => gmdate( 'c' ), 'version' => GV_VERSION, 'total' => count( $prints ), 'fichas' => $prints );
		if ( false === file_put_contents( $args[0], (string) wp_json_encode( $data ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			WP_CLI::error( 'No se pudo escribir el archivo.' );
		}
		WP_CLI::success( sprintf( 'Huella de %d fichas guardada en %s', count( $prints ), $args[0] ) );
	}

	/**
	 * Compara las fichas actuales con una huella: informa fichas que faltan o cambiaron.
	 *
	 * ## OPTIONS
	 *
	 * <archivo>
	 * : Huella creada con «snapshot».
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function verify( array $args, array $assoc ): void {
		$saved = json_decode( (string) file_get_contents( $args[0] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $saved ) || ! isset( $saved['fichas'] ) ) {
			WP_CLI::error( 'Huella inválida.' );
		}
		$now     = self::fingerprints();
		$missing = array_diff_key( $saved['fichas'], $now );
		$changed = array();
		foreach ( $saved['fichas'] as $id => $hash ) {
			if ( isset( $now[ $id ] ) && $now[ $id ] !== $hash ) {
				$changed[] = $id;
			}
		}
		$new = array_diff_key( $now, $saved['fichas'] );
		WP_CLI::log( sprintf( 'Huella: %d fichas (%s). Ahora: %d. Faltan: %d. Cambiadas: %d. Nuevas: %d.', $saved['total'], $saved['fecha'], count( $now ), count( $missing ), count( $changed ), count( $new ) ) );
		if ( $missing ) {
			WP_CLI::log( 'IDs que faltan: ' . implode( ', ', array_slice( array_keys( $missing ), 0, 50 ) ) );
		}
		if ( $changed ) {
			WP_CLI::log( 'IDs cambiados: ' . implode( ', ', array_slice( $changed, 0, 50 ) ) );
		}
		if ( $missing || $changed ) {
			WP_CLI::error( 'Hay diferencias.' );
		}
		WP_CLI::success( 'Ninguna ficha falta ni cambió.' );
	}

	/**
	 * Importa fichas desde JSON (mismo formato que gv-import.php). Idempotente por _gvd_import_key.
	 *
	 * ## OPTIONS
	 *
	 * [<archivo>]
	 * : JSON con filas {id,title,excerpt,cat,tipo?,mun,target,motivo,meta{},fuente,origen,rnt}. No hace falta para publish o rollback.
	 *
	 * [--lote=<lote>]
	 * : Nombre del lote.
	 * ---
	 * default: quindio-2026-12
	 * ---
	 *
	 * [--modo=<modo>]
	 * : stage crea borradores; publish publica las marcadas «Publicar»; rollback manda el lote a la papelera.
	 * ---
	 * default: stage
	 * options:
	 *   - stage
	 *   - publish
	 *   - rollback
	 * ---
	 *
	 * [--dry-run]
	 * : Solo cuenta, sin cambiar nada.
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function import( array $args, array $assoc ): void {
		$batch = (string) $assoc['lote'];
		$mode  = (string) $assoc['modo'];
		$dry   = isset( $assoc['dry-run'] );

		if ( 'stage' !== $mode ) {
			$ids = self::batch_ids( $batch );
			$n   = 0;
			foreach ( $ids as $id ) {
				if ( 'rollback' === $mode ) {
					$dry || wp_trash_post( $id );
					++$n;
				} elseif ( 'Publicar' === get_post_meta( $id, '_gvd_import_target', true ) && 'draft' === get_post_status( $id ) ) {
					$dry || wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
					++$n;
				}
			}
			Query::flush();
			WP_CLI::success( sprintf( '%s%s: %d fichas del lote %s', $dry ? '[simulación] ' : '', $mode, $n, $batch ) );
			return;
		}

		if ( empty( $args[0] ) || ! is_readable( $args[0] ) ) {
			WP_CLI::error( 'Falta el archivo JSON.' );
		}
		$rows = json_decode( (string) file_get_contents( $args[0] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $rows ) ) {
			WP_CLI::error( 'JSON inválido.' );
		}
		$fields = Registry::fields();
		$allow  = array_merge( array_keys( $fields ), array_keys( Registry::legacy_fields() ) );

		wp_defer_term_counting( true );
		$created = 0;
		$skipped = 0;
		foreach ( $rows as $r ) {
			$key = $batch . '-' . ( $r['id'] ?? '' );
			if ( get_posts( array( 'post_type' => PostTypes::POST_TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_gvd_import_key', 'meta_value' => $key ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				++$skipped;
				continue;
			}
			if ( $dry ) {
				++$created;
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => PostTypes::POST_TYPE, 'post_status' => 'draft', 'post_title' => sanitize_text_field( (string) $r['title'] ), 'post_excerpt' => sanitize_textarea_field( (string) ( $r['excerpt'] ?? '' ) ) ), true );
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( 'Fila ' . ( $r['id'] ?? '?' ) . ': ' . $id->get_error_message() );
				continue;
			}
			$cat = self::term( (string) ( $r['cat'] ?? '' ), PostTypes::CATEGORY );
			$terms = array_filter( array( $cat, ! empty( $r['tipo'] ) ? self::term( (string) $r['tipo'], PostTypes::CATEGORY, $cat ) : 0 ) );
			wp_set_object_terms( $id, array_values( $terms ), PostTypes::CATEGORY );
			$mun = self::term( (string) ( $r['mun'] ?? '' ), PostTypes::TOWN );
			if ( $mun ) {
				wp_set_object_terms( $id, array( $mun ), PostTypes::TOWN );
			}
			foreach ( (array) ( $r['meta'] ?? array() ) as $k => $v ) {
				if ( in_array( $k, $allow, true ) ) {
					$v = isset( $fields[ $k ] ) ? Registry::sanitize( $v, $fields[ $k ] ) : sanitize_text_field( (string) $v );
					if ( '' !== $v && array() !== $v ) {
						update_post_meta( $id, Registry::meta_key( (string) $k ), $v );
					}
				}
			}
			$trace = array(
				'import_key'    => $key,
				'import_batch'  => $batch,
				'import_target' => (string) ( $r['target'] ?? '' ),
				'import_motivo' => (string) ( $r['motivo'] ?? '' ),
				'fuente'        => (string) ( $r['fuente'] ?? '' ),
				'origen'        => (string) ( $r['origen'] ?? '' ),
				'rnt'           => (string) ( $r['rnt'] ?? '' ),
			);
			foreach ( $trace as $k => $v ) {
				if ( '' !== $v ) {
					update_post_meta( $id, Registry::meta_key( $k ), sanitize_text_field( $v ) );
				}
			}
			++$created;
		}
		wp_defer_term_counting( false );
		Query::flush();
		WP_CLI::success( sprintf( '%screadas: %d, ya existían: %d', $dry ? '[simulación] ' : '', $created, $skipped ) );
	}

	/**
	 * Deduce el tipo de servicio de la descripción breve («Hotel en Salento, Quindío…»)
	 * y lo asigna como subcategoría de la categoría principal.
	 *
	 * ## OPTIONS
	 *
	 * [--min=<n>]
	 * : Solo crea tipos que aparezcan al menos n veces.
	 * ---
	 * default: 3
	 * ---
	 *
	 * [--dry-run]
	 * : Muestra los tipos encontrados sin cambiar nada.
	 *
	 * @subcommand asignar-tipos
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function assign_types( array $args, array $assoc ): void {
		global $wpdb;
		$dry = isset( $assoc['dry-run'] );
		$min = max( 1, (int) $assoc['min'] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_excerpt FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','draft','pending') AND post_excerpt <> ''", PostTypes::POST_TYPE ) );

		$found = array();
		foreach ( (array) $rows as $r ) {
			if ( ! preg_match( '/^([\p{L} \-\/]{3,40}?) en [\p{L} .\-]+, Quind[ií]o/u', (string) $r->post_excerpt, $m ) ) {
				continue;
			}
			$cat = \GuiaViajero\Data\Establishment::main_category( (int) $r->ID );
			if ( ! $cat ) {
				continue;
			}
			$type = trim( mb_strtoupper( mb_substr( $m[1], 0, 1 ) ) . mb_strtolower( mb_substr( $m[1], 1 ) ) );
			if ( 0 === strcasecmp( remove_accents( $type ), remove_accents( $cat->name ) ) ) {
				continue;
			}
			$found[ $cat->term_id . '|' . $type ][] = (int) $r->ID;
		}

		$report = array();
		$n      = 0;
		foreach ( $found as $k => $ids ) {
			list( $cat_id, $type ) = explode( '|', $k, 2 );
			$cat      = get_term( (int) $cat_id );
			$apply    = count( $ids ) >= $min;
			$report[] = array( 'categoria' => $cat->name, 'tipo' => $type, 'fichas' => count( $ids ), 'accion' => $apply ? 'asignar' : 'omitir (pocas)' );
			if ( ! $apply || $dry ) {
				continue;
			}
			$tid = self::term( $type, PostTypes::CATEGORY, (int) $cat_id );
			foreach ( $ids as $id ) {
				wp_set_object_terms( $id, array( $tid ), PostTypes::CATEGORY, true );
				++$n;
			}
		}
		usort( $report, static fn( $a, $b ) => $b['fichas'] <=> $a['fichas'] );
		WP_CLI\Utils\format_items( 'table', $report, array( 'categoria', 'tipo', 'fichas', 'accion' ) );
		Query::flush();
		WP_CLI::success( $dry ? '[simulación] Nada cambió.' : sprintf( 'Tipo asignado a %d fichas (se conservan sus categorías).', $n ) );
	}

	/**
	 * Convierte los destinos del plugin anterior en fichas de «Experiencias y tours», con redirección 301.
	 * Los destinos originales no se tocan: el plugin anterior puede seguir activo hasta la validación.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Muestra qué se crearía.
	 *
	 * [--rollback]
	 * : Manda a la papelera las fichas creadas por esta migración y quita sus redirecciones.
	 *
	 * @subcommand migrar-destinos
	 *
	 * @param array<int, string>    $args  Argumentos.
	 * @param array<string, string> $assoc Opciones.
	 */
	public function migrate_destinos( array $args, array $assoc ): void {
		$dry = isset( $assoc['dry-run'] );

		if ( isset( $assoc['rollback'] ) ) {
			$n = 0;
			foreach ( self::batch_ids( self::DESTINOS_BATCH ) as $id ) {
				$from = (string) get_post_meta( $id, '_gvd_import_key', true );
				if ( ! $dry ) {
					wp_trash_post( $id );
					Redirects::remove( '/destinos/' . substr( $from, strlen( self::DESTINOS_BATCH ) + 1 ) );
				}
				++$n;
			}
			$dry || Redirects::remove( '/destinos' );
			WP_CLI::success( sprintf( '%sFichas de destinos a la papelera: %d', $dry ? '[simulación] ' : '', $n ) );
			return;
		}

		global $wpdb;
		// Se lee directo de la base: funciona aunque el plugin de destinos ya esté desactivado.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$posts = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'destino' AND post_status IN ('publish','draft','pending','private') ORDER BY ID" );
		if ( ! $posts ) {
			WP_CLI::success( 'No hay destinos que migrar.' );
			return;
		}
		$parent = get_term_by( 'slug', 'experiencias-y-tours', PostTypes::CATEGORY );
		$parent = $parent ? (int) $parent->term_id : self::term( 'Experiencias y tours', PostTypes::CATEGORY );
		$map    = array(
			'_gv_direccion' => 'direccion',
			'_gv_mapa'      => 'mapa_url',
			'_gv_web'       => 'web',
			'_gv_telefono'  => 'telefonos',
			'_gv_horario'   => 'horario_nota',
		);
		$fields = Registry::fields();
		$report = array();

		foreach ( $posts as $p ) {
			$key    = self::DESTINOS_BATCH . '-' . $p->post_name;
			$exists = get_posts( array( 'post_type' => PostTypes::POST_TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_gvd_import_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			// Términos leídos directo (la taxonomía tipo_destino puede no estar registrada).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$terms = $wpdb->get_results( $wpdb->prepare( "SELECT t.name, t.slug, tt.taxonomy FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id WHERE tr.object_id = %d", $p->ID ) );
			$towns = array();
			$types = array();
			foreach ( (array) $terms as $t ) {
				if ( PostTypes::TOWN === $t->taxonomy ) {
					$towns[] = $t->slug;
				} elseif ( 'tipo_destino' === $t->taxonomy ) {
					$types[] = $t->name;
				}
			}
			$report[] = array(
				'destino'   => $p->post_title,
				'municipio' => implode( ', ', $towns ),
				'tipo'      => implode( ', ', $types ),
				'accion'    => $exists ? 'ya migrado' : 'crear',
			);
			if ( $exists || $dry ) {
				continue;
			}

			$id = wp_insert_post(
				array(
					'post_type'    => PostTypes::POST_TYPE,
					'post_status'  => $p->post_status,
					'post_title'   => $p->post_title,
					'post_name'    => $p->post_name,
					'post_content' => $p->post_content,
					'post_excerpt' => $p->post_excerpt,
					'post_author'  => $p->post_author,
					'post_date'    => $p->post_date,
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $p->post_title . ': ' . $id->get_error_message() );
				continue;
			}
			$cats = array( $parent );
			foreach ( $types as $type ) {
				$cats[] = self::term( $type, PostTypes::CATEGORY, $parent );
			}
			wp_set_object_terms( $id, array_values( array_filter( $cats ) ), PostTypes::CATEGORY );
			if ( $towns ) {
				wp_set_object_terms( $id, $towns, PostTypes::TOWN );
			}
			foreach ( $map as $old => $new ) {
				$v = get_post_meta( (int) $p->ID, $old, true );
				if ( '' !== $v && isset( $fields[ $new ] ) ) {
					update_post_meta( $id, Registry::meta_key( $new ), Registry::sanitize( $v, $fields[ $new ] ) );
				}
			}
			$extra = array_filter(
				array(
					get_post_meta( (int) $p->ID, '_gv_precio', true ) ? 'Precio: ' . get_post_meta( (int) $p->ID, '_gv_precio', true ) : '',
					get_post_meta( (int) $p->ID, '_gv_duracion', true ) ? 'Duración: ' . get_post_meta( (int) $p->ID, '_gv_duracion', true ) : '',
				)
			);
			if ( $extra ) {
				update_post_meta( $id, Registry::meta_key( 'otros_datos' ), sanitize_textarea_field( implode( "\n", $extra ) ) );
			}
			$thumb = (int) get_post_meta( (int) $p->ID, '_thumbnail_id', true );
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
			if ( get_post_meta( (int) $p->ID, '_gv_destacado', true ) ) {
				Featured::set( $id, true );
			}
			update_post_meta( $id, Registry::meta_key( 'import_key' ), $key );
			update_post_meta( $id, Registry::meta_key( 'import_batch' ), self::DESTINOS_BATCH );
			update_post_meta( $id, Registry::meta_key( 'origen' ), 'destino:' . $p->ID );
			// Se activa solo cuando /destinos/<slug>/ deje de existir (plugin anterior desactivado).
			Redirects::add( '/destinos/' . $p->post_name, (string) get_permalink( $id ) );
		}
		if ( ! $dry ) {
			Redirects::add( '/destinos', Query::url( array( 'cat' => 'experiencias-y-tours' ) ) );
		}
		WP_CLI\Utils\format_items( 'table', $report, array( 'destino', 'municipio', 'tipo', 'accion' ) );
		Query::flush();
		WP_CLI::success( $dry ? '[simulación] Nada cambió.' : 'Destinos migrados. Los originales siguen intactos.' );
	}

	/* ---------------------------------------------------------------- helpers */

	/** @return array<int, int> */
	private static function batch_ids( string $batch ): array {
		return array_map(
			'intval',
			get_posts( array( 'post_type' => PostTypes::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_gvd_import_batch', 'meta_value' => $batch ) ) // phpcs:ignore WordPress.DB.SlowDBQuery
		);
	}

	/**
	 * ID del término por nombre (lo crea si falta).
	 */
	private static function term( string $name, string $taxonomy, int $parent = 0 ): int {
		$name = trim( $name );
		if ( '' === $name ) {
			return 0;
		}
		$found = get_terms( array( 'taxonomy' => $taxonomy, 'name' => $name, 'parent' => $parent, 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( is_array( $found ) && $found ) {
			return (int) $found[0];
		}
		$r = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );
		if ( is_wp_error( $r ) ) {
			return (int) ( $r->get_error_data( 'term_exists' ) ?? 0 );
		}
		return (int) $r['term_id'];
	}
}
