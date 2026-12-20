<?php
/**
 * Meta Pixel y API de Conversiones.
 *
 * Los identificadores de evento se crean en el navegador para que la caché de páginas (LiteSpeed en Hostinger)
 * no repita el mismo ID entre visitantes. Cada evento va al Pixel y, si hay token, a este sitio por REST,
 * que lo reenvía a Meta con el mismo ID para que Meta elimine el duplicado.
 *
 * @package GuiaViajeroDirectorio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GVD_GRAPH_VERSION', 'v26.0' );

function gvd_tracking_enabled() {
	$s = gvd_settings();
	/**
	 * Permite a un plugin de consentimiento de cookies bloquear la medición.
	 */
	return '1' === $s['tracking'] && '' !== $s['pixel_id'] && (bool) apply_filters( 'gvd_tracking_allowed', true );
}

function gvd_allowed_events() {
	return array( 'PageView', 'ViewContent', 'Contact', 'FindLocation', 'Schedule', 'Search', 'Share', 'ViewSocial', 'ViewService' );
}

/**
 * Código base del Pixel, solo en el directorio (filtro gvd_pixel_everywhere para todo el sitio).
 * PageView y ViewContent los envía directorio.js con su eventID.
 */
function gvd_pixel_base() {
	if ( ! gvd_tracking_enabled() || ( ! gvd_is_directory() && ! apply_filters( 'gvd_pixel_everywhere', false ) ) ) {
		return;
	}
	$pixel = gvd_settings()['pixel_id'];
	?>
<!-- Meta Pixel · Guía Viajero Directorio -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', <?php echo wp_json_encode( $pixel ); ?>);
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="<?php echo esc_url( 'https://www.facebook.com/tr?id=' . $pixel . '&ev=PageView&noscript=1' ); ?>"></noscript>
	<?php
}
add_action( 'wp_head', 'gvd_pixel_base', 20 );

/**
 * Datos de la ficha abierta para el evento ViewContent.
 */
function gvd_view_data() {
	if ( ! gvd_tracking_enabled() || ! is_singular( 'establecimiento' ) ) {
		return;
	}
	$e = gvd_get( get_queried_object_id() );
	wp_add_inline_script(
		'gvd-directorio',
		'window.gvdView=' . wp_json_encode(
			array(
				'content_ids'      => array( (string) $e['id'] ),
				'content_type'     => 'establecimiento',
				'content_name'     => $e['name'],
				'content_category' => $e['category'],
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'gvd_view_data', 20 );

function gvd_register_rest() {
	register_rest_route(
		'gvd/v1',
		'/evento',
		array(
			'methods'             => 'POST',
			'callback'            => 'gvd_rest_event',
			'permission_callback' => '__return_true', // Público: los visitantes no inician sesión. Se valida todo abajo.
		)
	);
}
add_action( 'rest_api_init', 'gvd_register_rest' );

function gvd_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	/**
	 * Permite usar la IP real detrás de un proxy de confianza (por ejemplo, CDN).
	 */
	$ip = (string) apply_filters( 'gvd_client_ip', $ip );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

function gvd_rest_event( WP_REST_Request $request ) {
	$s = gvd_settings();
	if ( ! gvd_tracking_enabled() || '' === $s['capi_token'] ) {
		return new WP_REST_Response( null, 204 );
	}

	// Límite simple por IP: 60 eventos por minuto.
	$ip  = gvd_client_ip();
	$key = 'gvd_rl_' . md5( $ip );
	$hit = (int) get_transient( $key );
	if ( $hit >= 60 ) {
		return new WP_REST_Response( null, 429 );
	}
	set_transient( $key, $hit + 1, MINUTE_IN_SECONDS );

	$p     = $request->get_json_params();
	$p     = is_array( $p ) ? $p : array();
	$event = isset( $p['event'] ) ? sanitize_text_field( $p['event'] ) : '';
	$id    = isset( $p['event_id'] ) ? substr( sanitize_text_field( $p['event_id'] ), 0, 64 ) : '';
	$url   = isset( $p['url'] ) ? esc_url_raw( $p['url'] ) : '';
	if ( ! in_array( $event, gvd_allowed_events(), true ) || '' === $id || ! $url || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return new WP_REST_Response( null, 400 );
	}

	$custom  = array();
	$post_id = isset( $p['post_id'] ) ? absint( $p['post_id'] ) : 0;
	if ( $post_id ) {
		if ( 'establecimiento' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return new WP_REST_Response( null, 400 );
		}
		$e      = gvd_get( $post_id );
		$custom = array(
			'content_ids'      => array( (string) $post_id ),
			'content_type'     => 'establecimiento',
			'content_name'     => $e['name'],
			'content_category' => $e['category'],
		);
	}
	if ( ! empty( $p['action'] ) ) {
		$custom['action'] = sanitize_key( $p['action'] );
	}
	if ( 'Search' === $event && ! empty( $p['search'] ) ) {
		$custom['search_string'] = substr( sanitize_text_field( $p['search'] ), 0, 200 );
	}

	$user = array_filter(
		array(
			'client_ip_address' => $ip,
			'client_user_agent' => $request->get_header( 'user_agent' ) ? substr( sanitize_text_field( $request->get_header( 'user_agent' ) ), 0, 500 ) : '',
			'fbp'               => isset( $p['fbp'] ) && preg_match( '/^fb\.\d\.\d+\.\d+$/', $p['fbp'] ) ? $p['fbp'] : '',
			'fbc'               => isset( $p['fbc'] ) && preg_match( '/^fb\.\d\.\d+\.[\w-]+$/', $p['fbc'] ) ? $p['fbc'] : '',
		)
	);

	$body = array(
		'data'         => array(
			array_filter(
				array(
					'event_name'       => $event,
					'event_time'       => time(),
					'event_id'         => $id,
					'action_source'    => 'website',
					'event_source_url' => $url,
					'user_data'        => $user,
					'custom_data'      => $custom,
				)
			),
		),
		'access_token' => $s['capi_token'],
	);
	if ( '' !== $s['test_code'] ) {
		$body['test_event_code'] = $s['test_code'];
	}

	wp_remote_post(
		'https://graph.facebook.com/' . apply_filters( 'gvd_graph_version', GVD_GRAPH_VERSION ) . '/' . rawurlencode( $s['pixel_id'] ) . '/events',
		array(
			'timeout'  => 3,
			'blocking' => false,
			'headers'  => array( 'Content-Type' => 'application/json' ),
			'body'     => wp_json_encode( $body ),
		)
	);

	return new WP_REST_Response( null, 204 );
}
