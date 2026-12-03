<?php
/**
 * Destination listings and WordPress admin tools for Guía Viajero.
 *
 * @package GuiaViajeroDestinos
 * @wordpress-plugin
 * Plugin Name: Guía Viajero - Destinos del Quindío
 * Description: Fichas editables de lugares turísticos, filtros y panel de gestión para Guía Viajero.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: guia-viajero-destinos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gv_register_destination_content() {
	$labels = array(
		'name'                  => __( 'Lugares turísticos', 'guia-viajero-destinos' ),
		'singular_name'         => __( 'Lugar turístico', 'guia-viajero-destinos' ),
		'menu_name'             => __( 'Lugares', 'guia-viajero-destinos' ),
		'name_admin_bar'        => __( 'Lugar turístico', 'guia-viajero-destinos' ),
		'add_new'               => __( 'Añadir lugar', 'guia-viajero-destinos' ),
		'add_new_item'          => __( 'Añadir nuevo lugar', 'guia-viajero-destinos' ),
		'edit_item'             => __( 'Editar lugar', 'guia-viajero-destinos' ),
		'new_item'              => __( 'Nuevo lugar', 'guia-viajero-destinos' ),
		'view_item'             => __( 'Ver lugar', 'guia-viajero-destinos' ),
		'view_items'            => __( 'Ver lugares', 'guia-viajero-destinos' ),
		'search_items'          => __( 'Buscar lugares', 'guia-viajero-destinos' ),
		'not_found'             => __( 'No hay lugares todavía.', 'guia-viajero-destinos' ),
		'not_found_in_trash'    => __( 'No hay lugares en la papelera.', 'guia-viajero-destinos' ),
		'all_items'             => __( 'Todos los lugares', 'guia-viajero-destinos' ),
		'featured_image'        => __( 'Foto del lugar', 'guia-viajero-destinos' ),
		'set_featured_image'    => __( 'Elegir foto del lugar', 'guia-viajero-destinos' ),
		'remove_featured_image' => __( 'Quitar foto del lugar', 'guia-viajero-destinos' ),
	);

	register_post_type(
		'destino',
		array(
			'labels'        => $labels,
			'public'        => true,
			'show_in_rest'  => true,
			'show_in_menu'  => false,
			'has_archive'   => true,
			'rewrite'       => array( 'slug' => 'destinos' ),
			'menu_position' => 25,
			'menu_icon'     => 'dashicons-location-alt',
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
		)
	);

	$taxonomies = array(
		'municipio' => array(
			'name'          => __( 'Municipios', 'guia-viajero-destinos' ),
			'singular_name' => __( 'Municipio', 'guia-viajero-destinos' ),
			'hierarchical'  => true,
		),
		'tipo_destino' => array(
			'name'          => __( 'Experiencias', 'guia-viajero-destinos' ),
			'singular_name' => __( 'Experiencia', 'guia-viajero-destinos' ),
			'hierarchical'  => true,
		),
	);

	foreach ( $taxonomies as $taxonomy => $taxonomy_labels ) {
		register_taxonomy(
			$taxonomy,
			'destino',
			array(
				'labels' => array(
					'name'          => $taxonomy_labels['name'],
					'singular_name' => $taxonomy_labels['singular_name'],
					'search_items'  => sprintf( __( 'Buscar %s', 'guia-viajero-destinos' ), strtolower( $taxonomy_labels['name'] ) ),
					'all_items'     => sprintf( __( 'Todos: %s', 'guia-viajero-destinos' ), strtolower( $taxonomy_labels['name'] ) ),
					'edit_item'     => sprintf( __( 'Editar %s', 'guia-viajero-destinos' ), strtolower( $taxonomy_labels['singular_name'] ) ),
					'add_new_item'  => sprintf( __( 'Añadir %s', 'guia-viajero-destinos' ), strtolower( $taxonomy_labels['singular_name'] ) ),
					'menu_name'     => $taxonomy_labels['name'],
				),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => $taxonomy_labels['hierarchical'],
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => $taxonomy ),
			)
		);
	}

	$meta_fields = array(
		'_gv_direccion',
		'_gv_horario',
		'_gv_precio',
		'_gv_duracion',
		'_gv_mapa',
		'_gv_web',
		'_gv_telefono',
		'_gv_destacado',
	);

	foreach ( $meta_fields as $meta_field ) {
		$sanitize_callback = in_array( $meta_field, array( '_gv_mapa', '_gv_web' ), true ) ? 'esc_url_raw' : 'sanitize_text_field';
		if ( '_gv_destacado' === $meta_field ) {
			$sanitize_callback = 'gv_sanitize_destination_featured';
		}

		register_post_meta(
			'destino',
			$meta_field,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => 'gv_destination_meta_auth',
			)
		);
	}
}
add_action( 'init', 'gv_register_destination_content' );

function gv_sanitize_destination_featured( $value ) {
	return '1' === $value ? '1' : '';
}

function gv_destination_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function gv_seed_destination_terms() {
	$municipalities = array( 'Armenia', 'Buenavista', 'Calarcá', 'Circasia', 'Córdoba', 'Filandia', 'Génova', 'La Tebaida', 'Montenegro', 'Pijao', 'Quimbaya', 'Salento' );
	$experiences    = array( 'Naturaleza', 'Aventura', 'Cultura', 'Café y gastronomía', 'En familia', 'Bienestar' );

	foreach ( $municipalities as $municipality ) {
		if ( ! term_exists( $municipality, 'municipio' ) ) {
			wp_insert_term( $municipality, 'municipio', array( 'slug' => sanitize_title( $municipality ) ) );
		}
	}

	foreach ( $experiences as $experience ) {
		if ( ! term_exists( $experience, 'tipo_destino' ) ) {
			wp_insert_term( $experience, 'tipo_destino', array( 'slug' => sanitize_title( $experience ) ) );
		}
	}
}

function gv_activate_destinations_plugin() {
	gv_register_destination_content();
	gv_seed_destination_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gv_activate_destinations_plugin' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

function gv_register_destination_admin() {
	add_menu_page(
		__( 'Panel de destinos', 'guia-viajero-destinos' ),
		__( 'Guía Viajero', 'guia-viajero-destinos' ),
		'edit_posts',
		'gv-dashboard',
		'gv_render_destination_dashboard',
		'dashicons-location-alt',
		25
	);

	add_submenu_page( 'gv-dashboard', __( 'Todos los lugares', 'guia-viajero-destinos' ), __( 'Todos los lugares', 'guia-viajero-destinos' ), 'edit_posts', 'edit.php?post_type=destino' );
	add_submenu_page( 'gv-dashboard', __( 'Añadir lugar', 'guia-viajero-destinos' ), __( 'Añadir lugar', 'guia-viajero-destinos' ), 'edit_posts', 'post-new.php?post_type=destino' );
}
add_action( 'admin_menu', 'gv_register_destination_admin' );

function gv_render_destination_dashboard() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tienes permisos para acceder a este panel.', 'guia-viajero-destinos' ) );
	}

	$counts        = wp_count_posts( 'destino' );
	$published     = isset( $counts->publish ) ? (int) $counts->publish : 0;
	$drafts        = isset( $counts->draft ) ? (int) $counts->draft : 0;
	$pending       = isset( $counts->pending ) ? (int) $counts->pending : 0;
	$municipalities = wp_count_terms( 'municipio' );
	$municipalities = is_wp_error( $municipalities ) ? 0 : (int) $municipalities;
	?>
	<div class="wrap gv-dashboard">
		<div class="gv-dashboard-heading">
			<div>
				<p class="gv-dashboard-eyebrow"><?php esc_html_e( 'Tu espacio de trabajo', 'guia-viajero-destinos' ); ?></p>
				<h1><?php esc_html_e( 'Guía Viajero', 'guia-viajero-destinos' ); ?></h1>
				<p><?php esc_html_e( 'Administra los lugares y ayuda a que cada viajero encuentre su próxima historia.', 'guia-viajero-destinos' ); ?></p>
			</div>
			<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=destino' ) ); ?>"><?php esc_html_e( '＋ Añadir lugar', 'guia-viajero-destinos' ); ?></a>
		</div>
		<div class="gv-dashboard-stats">
			<div class="gv-stat"><span><?php esc_html_e( 'Lugares publicados', 'guia-viajero-destinos' ); ?></span><strong><?php echo esc_html( number_format_i18n( $published ) ); ?></strong><small><?php esc_html_e( 'visibles para viajeros', 'guia-viajero-destinos' ); ?></small></div>
			<div class="gv-stat"><span><?php esc_html_e( 'Borradores', 'guia-viajero-destinos' ); ?></span><strong><?php echo esc_html( number_format_i18n( $drafts + $pending ) ); ?></strong><small><?php esc_html_e( 'por completar o revisar', 'guia-viajero-destinos' ); ?></small></div>
			<div class="gv-stat"><span><?php esc_html_e( 'Municipios', 'guia-viajero-destinos' ); ?></span><strong><?php echo esc_html( number_format_i18n( $municipalities ) ); ?></strong><small><?php esc_html_e( 'para explorar', 'guia-viajero-destinos' ); ?></small></div>
		</div>
		<div class="gv-dashboard-grid">
			<section class="gv-dashboard-card">
				<span class="gv-card-icon dashicons dashicons-edit-page" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Tus lugares', 'guia-viajero-destinos' ); ?></h2>
				<p><?php esc_html_e( 'Crea fichas con descripción, municipio, experiencia, foto, horarios y datos útiles para planear la visita.', 'guia-viajero-destinos' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=destino' ) ); ?>"><?php esc_html_e( 'Administrar fichas', 'guia-viajero-destinos' ); ?> <span aria-hidden="true">→</span></a>
			</section>
			<section class="gv-dashboard-card">
				<span class="gv-card-icon dashicons dashicons-category" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Organiza la guía', 'guia-viajero-destinos' ); ?></h2>
				<p><?php esc_html_e( 'Agrupa las fichas por municipio y tipo de experiencia para que sea fácil encontrar cada plan.', 'guia-viajero-destinos' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=municipio&post_type=destino' ) ); ?>"><?php esc_html_e( 'Editar municipios', 'guia-viajero-destinos' ); ?> <span aria-hidden="true">→</span></a>
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=tipo_destino&post_type=destino' ) ); ?>"><?php esc_html_e( 'Editar experiencias', 'guia-viajero-destinos' ); ?> <span aria-hidden="true">→</span></a>
			</section>
			<section class="gv-dashboard-card gv-dashboard-tip">
				<span class="gv-card-icon dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Una buena ficha', 'guia-viajero-destinos' ); ?></h2>
				<p><?php esc_html_e( 'Usa una foto propia o autorizada, incluye información vigente y marca como destacado solo los lugares que quieras mostrar primero.', 'guia-viajero-destinos' ); ?></p>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ver el sitio', 'guia-viajero-destinos' ); ?> <span aria-hidden="true">↗</span></a>
			</section>
		</div>
		<?php if ( 0 === $published ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Todavía no hay fichas publicadas. Añade un lugar para comenzar; los borradores no serán visibles para los visitantes.', 'guia-viajero-destinos' ); ?></p></div>
		<?php endif; ?>
	</div>
	<?php
}

function gv_add_destination_meta_box() {
	add_meta_box(
		'gv_destination_details',
		__( 'Información para planear la visita', 'guia-viajero-destinos' ),
		'gv_render_destination_meta_box',
		'destino',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_destino', 'gv_add_destination_meta_box' );

function gv_render_destination_meta_box( $post ) {
	wp_nonce_field( 'gv_save_destination_details', 'gv_destination_nonce' );

	$fields = array(
		'_gv_direccion' => array( 'label' => __( 'Dirección o ubicación', 'guia-viajero-destinos' ), 'type' => 'text', 'placeholder' => __( 'Ej. Vereda ...', 'guia-viajero-destinos' ) ),
		'_gv_horario'    => array( 'label' => __( 'Horario', 'guia-viajero-destinos' ), 'type' => 'text', 'placeholder' => __( 'Confirma el horario vigente', 'guia-viajero-destinos' ) ),
		'_gv_precio'     => array( 'label' => __( 'Precio o nota de tarifa', 'guia-viajero-destinos' ), 'type' => 'text', 'placeholder' => __( 'Ej. Consultar con el lugar', 'guia-viajero-destinos' ) ),
		'_gv_duracion'   => array( 'label' => __( 'Duración sugerida', 'guia-viajero-destinos' ), 'type' => 'text', 'placeholder' => __( 'Ej. 2 a 3 horas', 'guia-viajero-destinos' ) ),
		'_gv_mapa'       => array( 'label' => __( 'Enlace de mapa', 'guia-viajero-destinos' ), 'type' => 'url', 'placeholder' => 'https://' ),
		'_gv_web'        => array( 'label' => __( 'Sitio web oficial', 'guia-viajero-destinos' ), 'type' => 'url', 'placeholder' => 'https://' ),
		'_gv_telefono'   => array( 'label' => __( 'Teléfono de contacto', 'guia-viajero-destinos' ), 'type' => 'tel', 'placeholder' => __( 'Incluye indicativo si aplica', 'guia-viajero-destinos' ) ),
	);
	?>
	<div class="gv-meta-grid">
		<?php foreach ( $fields as $meta_key => $field ) : ?>
			<?php $value = get_post_meta( $post->ID, $meta_key, true ); ?>
			<p>
				<label for="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<input class="widefat" type="<?php echo esc_attr( $field['type'] ); ?>" id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>">
			</p>
		<?php endforeach; ?>
	</div>
	<?php $featured = '1' === get_post_meta( $post->ID, '_gv_destacado', true ); ?>
	<p class="gv-featured-field">
		<label><input type="checkbox" name="_gv_destacado" value="1" <?php checked( $featured ); ?>> <?php esc_html_e( 'Mostrar este lugar entre los destacados de la portada', 'guia-viajero-destinos' ); ?></label>
	</p>
	<p class="description"><?php esc_html_e( 'La descripción principal y la foto se editan en los bloques habituales de WordPress. Las fichas en borrador no aparecen en el sitio público.', 'guia-viajero-destinos' ); ?></p>
	<?php
}

function gv_save_destination_details( $post_id ) {
	if ( ! isset( $_POST['gv_destination_nonce'] ) || ! is_string( $_POST['gv_destination_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gv_destination_nonce'] ) ), 'gv_save_destination_details' ) ) {
		return;
	}

	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$text_fields = array( '_gv_direccion', '_gv_horario', '_gv_precio', '_gv_duracion', '_gv_telefono' );
	foreach ( $text_fields as $field ) {
		if ( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) {
			update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
		}
	}

	$url_fields = array( '_gv_mapa', '_gv_web' );
	foreach ( $url_fields as $field ) {
		if ( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) {
			update_post_meta( $post_id, $field, esc_url_raw( wp_unslash( $_POST[ $field ] ) ) );
		}
	}

	if ( isset( $_POST['_gv_destacado'] ) && is_string( $_POST['_gv_destacado'] ) && '1' === $_POST['_gv_destacado'] ) {
		update_post_meta( $post_id, '_gv_destacado', '1' );
	} else {
		delete_post_meta( $post_id, '_gv_destacado' );
	}
}
add_action( 'save_post_destino', 'gv_save_destination_details' );

function gv_filter_destination_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_destination_archive = $query->is_post_type_archive( 'destino' );
	$is_destination_search  = $query->is_search() && 'destino' === $query->get( 'post_type' );

	if ( ! $is_destination_archive && ! $is_destination_search ) {
		return;
	}

	$query->set( 'posts_per_page', 9 );
	$tax_query = (array) $query->get( 'tax_query' );

	foreach ( array( 'municipio', 'tipo_destino' ) as $taxonomy ) {
		if ( ! isset( $_GET[ $taxonomy ] ) || ! is_string( $_GET[ $taxonomy ] ) || '' === $_GET[ $taxonomy ] ) {
			continue;
		}

		$term_slug = sanitize_title( wp_unslash( $_GET[ $taxonomy ] ) );
		$term = $term_slug ? get_term_by( 'slug', $term_slug, $taxonomy ) : false;
		if ( ! $term ) {
			continue;
		}

		$tax_query[] = array(
			'taxonomy' => $taxonomy,
			'field'    => 'slug',
			'terms'    => $term->slug,
		);
	}

	if ( ! empty( $tax_query ) ) {
		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}
		$query->set( 'tax_query', $tax_query );
	}
}
add_action( 'pre_get_posts', 'gv_filter_destination_queries' );

function gv_enqueue_dashboard_styles( $hook_suffix ) {
	if ( 'toplevel_page_gv-dashboard' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style( 'gv-destination-admin', plugin_dir_url( __FILE__ ) . 'assets/css/admin.css', array(), '1.0.0' );
}
add_action( 'admin_enqueue_scripts', 'gv_enqueue_dashboard_styles' );
