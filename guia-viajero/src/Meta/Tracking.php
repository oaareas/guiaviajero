<?php
/**
 * Meta Pixel y API de Conversiones (port del plugin anterior, misma ruta REST gvd/v1/evento).
 *
 * Los identificadores de evento se crean en el navegador para que la caché de páginas (LiteSpeed)
 * no repita el mismo ID entre visitantes. Cada evento va al Pixel y, si hay token, a este sitio por REST,
 * que lo reenvía a Meta con el mismo ID para que Meta elimine el duplicado.
 * Apagado mientras no haya ID de Pixel y la casilla de medición activa.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero\Meta;

use GuiaViajero\Content\PostTypes;
use GuiaViajero\Data\Establishment;
use GuiaViajero\Frontend\Templates;
use GuiaViajero\Support\Options;

defined( 'ABSPATH' ) || exit;

final class Tracking {

	public const GRAPH_VERSION = 'v26.0';

	public function register(): void {
		add_action( 'wp_head', array( $this, 'pixel_base' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'view_data' ), 20 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public static function enabled(): bool {
		$s = Options::all( Options::META );
		/** Permite a un plugin de consentimiento de cookies bloquear la medición. */
		return '1' === (string) $s['tracking'] && '' !== (string) $s['pixel_id'] && (bool) apply_filters( 'gvd_tracking_allowed', true );
	}

	public static function server_enabled(): bool {
		return self::enabled() && '' !== (string) Options::get( Options::META, 'capi_token' );
	}

	/** @return array<int, string> */
	public static function allowed_events(): array {
		return array( 'PageView', 'ViewContent', 'Contact', 'FindLocation', 'Schedule', 'Search', 'Share', 'ViewSocial', 'ViewService' );
	}

	/**
	 * Atributos de medición para un enlace de acción.
	 */
	public static function attributes( string $event, string $action, int $post_id ): string {
		return sprintf( 'data-gvd-event="%s" data-gvd-action="%s" data-gvd-id="%d"', esc_attr( $event ), esc_attr( $action ), $post_id );
	}

	public function pixel_base(): void {
		if ( ! self::enabled() || ( ! Templates::is_directory() && ! apply_filters( 'gvd_pixel_everywhere', false ) ) ) {
			return;
		}
		$pixel = (string) Options::get( Options::META, 'pixel_id' );
		?>
<!-- Meta Pixel · Guía Viajero -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', <?php echo wp_json_encode( $pixel ); ?>);
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="<?php echo esc_url( 'https://www.facebook.com/tr?id=' . rawurlencode( $pixel ) . '&ev=PageView&noscript=1' ); ?>"></noscript>
		<?php
	}

	public function view_data(): void {
		if ( ! self::enabled() || ! is_singular( PostTypes::POST_TYPE ) ) {
			return;
		}
		$e = Establishment::get( get_queried_object_id() );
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

	public function routes(): void {
		register_rest_route(
			'gvd/v1',
			'/evento',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'event' ),
				'permission_callback' => '__return_true', // Público: los visitantes no inician sesión. Se valida todo abajo.
			)
		);
	}

	private static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/** Permite usar la IP real detrás de un proxy de confianza. */
		$ip = (string) apply_filters( 'gvd_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	public function event( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! self::server_enabled() ) {
			return new \WP_REST_Response( null, 204 );
		}
		$s = Options::all( Options::META );

		// Límite simple por IP: 60 eventos por minuto.
		$ip  = self::client_ip();
		$key = 'gvd_rl_' . md5( $ip );
		$hit = (int) get_transient( $key );
		if ( $hit >= 60 ) {
			return new \WP_REST_Response( null, 429 );
		}
		set_transient( $key, $hit + 1, MINUTE_IN_SECONDS );

		$p     = $request->get_json_params();
		$p     = is_array( $p ) ? $p : array();
		$event = isset( $p['event'] ) ? sanitize_text_field( (string) $p['event'] ) : '';
		$id    = isset( $p['event_id'] ) ? substr( sanitize_text_field( (string) $p['event_id'] ), 0, 64 ) : '';
		$url   = isset( $p['url'] ) ? esc_url_raw( (string) $p['url'] ) : '';
		if ( ! in_array( $event, self::allowed_events(), true ) || '' === $id || ! $url || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return new \WP_REST_Response( null, 400 );
		}

		$custom  = array();
		$post_id = isset( $p['post_id'] ) ? absint( $p['post_id'] ) : 0;
		if ( $post_id ) {
			if ( PostTypes::POST_TYPE !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
				return new \WP_REST_Response( null, 400 );
			}
			$e      = Establishment::get( $post_id );
			$custom = array(
				'content_ids'      => array( (string) $post_id ),
				'content_type'     => 'establecimiento',
				'content_name'     => $e['name'],
				'content_category' => $e['category'],
			);
		}
		if ( ! empty( $p['action'] ) ) {
			$custom['action'] = sanitize_key( (string) $p['action'] );
		}
		if ( 'Search' === $event && ! empty( $p['search'] ) ) {
			$custom['search_string'] = substr( sanitize_text_field( (string) $p['search'] ), 0, 200 );
		}
		$fbp  = isset( $p['fbp'] ) && is_string( $p['fbp'] ) && preg_match( '/^fb\.\d\.\d+\.\d+$/', $p['fbp'] ) ? $p['fbp'] : '';
		$fbc  = isset( $p['fbc'] ) && is_string( $p['fbc'] ) && preg_match( '/^fb\.\d\.\d+\.[\w-]+$/', $p['fbc'] ) ? $p['fbc'] : '';
		$ua   = (string) $request->get_header( 'user_agent' );
		$user = array_filter(
			array(
				'client_ip_address' => $ip,
				'client_user_agent' => $ua ? substr( sanitize_text_field( $ua ), 0, 500 ) : '',
				'fbp'               => $fbp,
				'fbc'               => $fbc,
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
			'access_token' => (string) $s['capi_token'],
		);
		if ( '' !== (string) $s['test_code'] ) {
			$body['test_event_code'] = (string) $s['test_code'];
		}
		wp_remote_post(
			'https://graph.facebook.com/' . apply_filters( 'gvd_graph_version', self::GRAPH_VERSION ) . '/' . rawurlencode( (string) $s['pixel_id'] ) . '/events',
			array(
				'timeout'  => 3,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( $body ),
			)
		);
		return new \WP_REST_Response( null, 204 );
	}
}
