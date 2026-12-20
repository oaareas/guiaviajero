<?php
/**
 * Portada: buscador, categorías, cifras, municipios, lugares del directorio, rutas y negocios.
 *
 * @package GuiaViajero
 */

get_header();

$gv_dir_url  = guia_viajero_directory_url();
$gv_has_dir  = post_type_exists( 'establecimiento' );
$gv_cats     = guia_viajero_front_categories();
$gv_munis    = guia_viajero_front_municipalities();
$gv_total    = $gv_has_dir ? (int) wp_count_posts( 'establecimiento' )->publish : 0;
$gv_featured = $gv_has_dir ? guia_viajero_front_featured_ids() : array();
$gv_biz_url  = guia_viajero_business_url();
$gv_cat_link = static function ( $slug ) use ( $gv_cats, $gv_dir_url ) {
	foreach ( $gv_cats as $c ) {
		if ( $c['slug'] === $slug ) {
			return $c['url'];
		}
	}
	return $gv_dir_url;
};
$gv_destinos = post_type_exists( 'destino' ) ? new WP_Query( array( 'post_type' => 'destino', 'post_status' => 'publish', 'posts_per_page' => 3, 'no_found_rows' => true ) ) : null;
?>
<main id="contenido">
	<section class="gv-hero" aria-labelledby="gv-hero-title">
		<div class="gv-sun" aria-hidden="true"><svg viewBox="0 0 220 220"><g stroke="#f0b714" stroke-width="9" stroke-linecap="round" opacity=".6"><path d="M110 8v22M110 190v22M8 110h22M190 110h22M38 38l15 15M167 167l15 15M38 182l15-15M167 53l15-15"/></g><circle cx="110" cy="110" r="62" fill="#f0b714"/></svg></div>
		<div class="container gv-hero-inner">
			<h1 id="gv-hero-title"><?php esc_html_e( 'Descubre el Quindío', 'guia-viajero' ); ?> <span><?php esc_html_e( 'a tu manera', 'guia-viajero' ); ?></span></h1>
			<p class="gv-lead"><?php esc_html_e( 'Dónde comer, dormir y qué hacer en los 12 municipios, con contacto directo con cada lugar.', 'guia-viajero' ); ?></p>
			<form class="gv-search" role="search" method="get" action="<?php echo esc_url( $gv_dir_url ); ?>">
				<label for="gv-q"><span><?php esc_html_e( '¿Qué buscas?', 'guia-viajero' ); ?></span><input id="gv-q" name="buscar" type="search" placeholder="<?php esc_attr_e( 'Café, hotel, tour, artesanías…', 'guia-viajero' ); ?>" autocomplete="off"></label>
				<label for="gv-mun"><span><?php esc_html_e( '¿Dónde?', 'guia-viajero' ); ?></span>
					<select id="gv-mun" name="mun">
						<option value=""><?php esc_html_e( 'Todo el Quindío', 'guia-viajero' ); ?></option>
						<?php foreach ( $gv_munis as $gv_m ) : ?>
							<option value="<?php echo esc_attr( $gv_m['slug'] ); ?>"><?php echo esc_html( $gv_m['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button class="btn btn-sun" type="submit"><?php esc_html_e( 'Buscar', 'guia-viajero' ); ?> <span aria-hidden="true">→</span></button>
			</form>
		</div>
		<?php get_template_part( 'template-parts/hero-landscape' ); ?>
	</section>

	<?php if ( $gv_cats ) : ?>
		<nav class="container gv-cats" aria-label="<?php esc_attr_e( 'Categorías del directorio', 'guia-viajero' ); ?>">
			<?php foreach ( $gv_cats as $gv_c ) : ?>
				<a class="gv-cat" href="<?php echo esc_url( $gv_c['url'] ); ?>"><i class="tone-<?php echo esc_attr( $gv_c['tone'] ); ?>"><?php echo guia_viajero_icon( $gv_c['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fijo del tema. ?></i><?php echo esc_html( $gv_c['name'] ); ?></a>
			<?php endforeach; ?>
			<a class="gv-cat" href="<?php echo esc_url( $gv_dir_url ); ?>"><i class="tone-white"><?php echo guia_viajero_icon( 'compass' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></i><?php esc_html_e( 'Todo el directorio', 'guia-viajero' ); ?></a>
		</nav>
	<?php endif; ?>

	<section class="gv-stats" aria-label="<?php esc_attr_e( 'El directorio en cifras', 'guia-viajero' ); ?>">
		<div class="container">
			<?php if ( $gv_total > 0 ) : ?>
				<div><b><?php echo esc_html( guia_viajero_round_count( $gv_total ) ); ?></b><span><?php esc_html_e( 'lugares en el directorio', 'guia-viajero' ); ?></span></div>
			<?php endif; ?>
			<div><b><?php echo esc_html( number_format_i18n( max( 12, count( $gv_munis ) ) ) ); ?></b><span><?php esc_html_e( 'municipios por recorrer', 'guia-viajero' ); ?></span></div>
			<?php if ( $gv_cats ) : ?>
				<div><b><?php echo esc_html( number_format_i18n( count( $gv_cats ) ) ); ?></b><span><?php esc_html_e( 'categorías para elegir', 'guia-viajero' ); ?></span></div>
			<?php endif; ?>
			<div><b><?php esc_html_e( '1 toque', 'guia-viajero' ); ?></b><span><?php esc_html_e( 'para escribirle a cada lugar', 'guia-viajero' ); ?></span></div>
		</div>
	</section>

	<?php if ( $gv_munis ) : ?>
		<section class="section gv-munis" id="municipios" aria-labelledby="gv-mun-title">
			<div class="container">
				<div class="gv-head">
					<div><h2 id="gv-mun-title"><?php esc_html_e( '¿A qué pueblo vas hoy?', 'guia-viajero' ); ?></h2><p><?php esc_html_e( 'Doce municipios entre montañas, café y palmas de cera. Elige uno y mira qué hay cerca.', 'guia-viajero' ); ?></p></div>
					<a class="gv-more" href="<?php echo esc_url( $gv_dir_url ); ?>"><?php esc_html_e( 'Ver todo el directorio', 'guia-viajero' ); ?></a>
				</div>
				<div class="gv-mgrid">
					<?php foreach ( $gv_munis as $gv_i => $gv_m ) : ?>
						<a class="gv-m tone-<?php echo (int) ( $gv_i % 6 ); ?><?php echo 0 === $gv_i ? ' is-big' : ''; ?>" href="<?php echo esc_url( $gv_m['url'] ); ?>">
							<?php echo guia_viajero_tile_art( $gv_i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG generado por el tema. ?>
							<b><?php echo esc_html( $gv_m['name'] ); ?></b>
							<span><?php echo $gv_m['count'] ? esc_html( sprintf( /* translators: %s: número de lugares */ _n( '%s lugar', '%s lugares', $gv_m['count'], 'guia-viajero' ), number_format_i18n( $gv_m['count'] ) ) ) : esc_html__( 'Ver lugares', 'guia-viajero' ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $gv_featured && function_exists( 'gvd_card' ) ) : ?>
		<section class="section gv-featured" id="directorio" aria-labelledby="gv-feat-title">
			<div class="container">
				<div class="gv-head">
					<div><h2 id="gv-feat-title"><?php esc_html_e( 'Lugares que te van a encantar', 'guia-viajero' ); ?></h2><p><?php esc_html_e( 'Una muestra del directorio que cambia cada día.', 'guia-viajero' ); ?></p></div>
					<a class="gv-more" href="<?php echo esc_url( $gv_dir_url ); ?>"><?php esc_html_e( 'Ver el directorio completo', 'guia-viajero' ); ?></a>
				</div>
				<div class="gvd"><div class="gvd-grid">
					<?php foreach ( $gv_featured as $gv_id ) : ?>
						<?php gvd_card( $gv_id ); ?>
					<?php endforeach; ?>
				</div></div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $gv_destinos && $gv_destinos->have_posts() ) : ?>
		<section class="section gv-destinos" aria-labelledby="gv-dest-title">
			<div class="container">
				<div class="gv-head">
					<div><h2 id="gv-dest-title"><?php esc_html_e( 'Destinos imperdibles', 'guia-viajero' ); ?></h2><p><?php esc_html_e( 'Paisajes y pueblos que no te puedes perder.', 'guia-viajero' ); ?></p></div>
					<a class="gv-more" href="<?php echo esc_url( get_post_type_archive_link( 'destino' ) ); ?>"><?php esc_html_e( 'Ver todos los destinos', 'guia-viajero' ); ?></a>
				</div>
				<div class="destination-grid">
					<?php
					while ( $gv_destinos->have_posts() ) :
						$gv_destinos->the_post();
						get_template_part( 'template-parts/destination-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="section gv-plan" id="planea" aria-labelledby="gv-plan-title">
		<div class="container">
			<div class="gv-head">
				<div><h2 id="gv-plan-title"><?php esc_html_e( 'Planea tu viaje', 'guia-viajero' ); ?></h2><p><?php esc_html_e( 'Tres maneras de vivir el Quindío. Cada una te lleva a los lugares del directorio que la hacen posible.', 'guia-viajero' ); ?></p></div>
			</div>
			<div class="gv-routes">
				<div class="gv-route"><i class="tone-sun"><?php echo guia_viajero_icon( 'cafe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></i><h3><?php esc_html_e( 'Café de origen', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Fincas cafeteras, catas y tiendas de tostión en el Paisaje Cultural Cafetero.', 'guia-viajero' ); ?></p><a href="<?php echo esc_url( $gv_cat_link( 'cafe' ) ); ?>"><?php esc_html_e( 'Ver lugares de esta ruta →', 'guia-viajero' ); ?></a></div>
				<div class="gv-route"><i class="tone-green"><?php echo guia_viajero_icon( 'leaf' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></i><h3><?php esc_html_e( 'Naturaleza y senderos', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Montaña, palma de cera, ríos y aves, con guías locales y hospedaje cercano.', 'guia-viajero' ); ?></p><a href="<?php echo esc_url( $gv_cat_link( 'experiencias-y-tours' ) ); ?>"><?php esc_html_e( 'Ver lugares de esta ruta →', 'guia-viajero' ); ?></a></div>
				<div class="gv-route"><i class="tone-red"><?php echo guia_viajero_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></i><h3><?php esc_html_e( 'Pueblos con historia', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Calles de bahareque, miradores, artesanías y cocina de la región.', 'guia-viajero' ); ?></p><a href="<?php echo esc_url( home_url( '/#municipios' ) ); ?>"><?php esc_html_e( 'Elegir un municipio →', 'guia-viajero' ); ?></a></div>
			</div>
		</div>
	</section>

	<section class="section gv-biz" id="negocios" aria-labelledby="gv-biz-title">
		<div class="container gv-biz-inner">
			<div>
				<h2 id="gv-biz-title"><?php esc_html_e( '¿Tienes un negocio en el Quindío? Que los viajeros te encuentren', 'guia-viajero' ); ?></h2>
				<p class="gv-lead-dark"><?php esc_html_e( 'Tu tarjeta digital con contacto, ubicación, redes, menú o catálogo, lista para compartir.', 'guia-viajero' ); ?></p>
				<ul class="gv-checks">
					<li><?php esc_html_e( 'Un botón directo a tu WhatsApp, llamadas y sitio web', 'guia-viajero' ); ?></li>
					<li><?php esc_html_e( 'Tu ubicación en el mapa y cómo llegar', 'guia-viajero' ); ?></li>
					<li><?php esc_html_e( 'Un enlace propio para compartir en redes y campañas', 'guia-viajero' ); ?></li>
				</ul>
				<?php if ( $gv_biz_url ) : ?>
					<a class="btn btn-blue" href="<?php echo esc_url( $gv_biz_url ); ?>"><?php esc_html_e( 'Registrar mi negocio', 'guia-viajero' ); ?> <span aria-hidden="true">→</span></a>
				<?php endif; ?>
			</div>
			<div class="gv-phone" aria-hidden="true"><div class="gv-screen"><div class="gv-screen-top"><span>C</span></div><div class="gv-screen-body"><b><?php esc_html_e( 'Tu negocio aquí', 'guia-viajero' ); ?></b><small><?php esc_html_e( 'Filandia · Café', 'guia-viajero' ); ?></small><span class="is-solid">WhatsApp</span><span><?php esc_html_e( 'Cómo llegar', 'guia-viajero' ); ?></span><span><?php esc_html_e( 'Ver menú', 'guia-viajero' ); ?></span></div></div></div>
		</div>
	</section>
</main>
<?php
get_footer();
