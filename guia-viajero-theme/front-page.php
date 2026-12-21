<?php
/**
 * Portada: buscador, categorías, destacados, municipios, cómo funciona e invitación a establecimientos.
 * Textos y secciones se administran en Guía Viajero → Portada.
 *
 * @package GuiaViajero
 */

get_header();

$gv_has_dir = guia_viajero_has_directory();
$gv_munis   = guia_viajero_terms( 'municipio' );
$gv_cats    = guia_viajero_terms( 'categoria_establecimiento', true );
$gv_total   = $gv_has_dir ? (int) wp_count_posts( 'establecimiento' )->publish : 0;
$gv_max     = max( 1, (int) guia_viajero_setting( 'home.featured_max', 3 ) );
$gv_ids     = $gv_has_dir && function_exists( 'gv_featured_ids' ) ? gv_featured_ids( $gv_max + 1 ) : array();
$gv_hero_id = count( $gv_ids ) > $gv_max ? array_shift( $gv_ids ) : 0;
$gv_dir_url = guia_viajero_directory_url();
$gv_title   = (string) guia_viajero_setting( 'home.hero_title', __( 'Descubre. Conecta. Explora.', 'guia-viajero' ) );

/**
 * Título de una sección y su texto corto, desde Portada.
 */
$gv_section = static function ( $key, $title, $intro = '' ) {
	return array(
		'title' => (string) guia_viajero_setting( 'home.title_' . $key, $title ),
		'intro' => (string) guia_viajero_setting( 'home.intro_' . $key, $intro ),
	);
};

/**
 * Colorea los puntos del título «Descubre. Conecta. Explora.» con los tres colores del logo.
 */
$gv_dots = static function ( $text ) {
	$i     = 0;
	$parts = preg_split( '/(\.)/u', esc_html( $text ), -1, PREG_SPLIT_DELIM_CAPTURE );
	$out   = '';
	foreach ( $parts as $part ) {
		$out .= '.' === $part ? '<span class="gv-dot is-' . ( $i++ % 3 ) . '">.</span>' : $part;
	}
	return $out;
};
?>
<main id="contenido" class="gv-home">
	<section class="gv-hero" aria-labelledby="gv-hero-title">
		<div class="gv-container gv-hero-inner">
			<div class="gv-hero-copy">
				<p class="gv-kicker"><?php echo esc_html( guia_viajero_setting( 'home.hero_kicker', __( 'Directorio del Quindío · 12 municipios', 'guia-viajero' ) ) ); ?></p>
				<h1 id="gv-hero-title"><?php echo $gv_dots( $gv_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado dentro de $gv_dots. ?></h1>
				<p class="gv-hero-text"><?php echo esc_html( guia_viajero_setting( 'home.hero_text', __( 'Encuentra establecimientos, servicios y lugares de interés en el Quindío. Consulta su información y conecta directamente con ellos desde un solo lugar.', 'guia-viajero' ) ) ); ?></p>

				<?php if ( $gv_has_dir ) : ?>
					<form class="gv-search" role="search" method="get" action="<?php echo esc_url( $gv_dir_url ); ?>" aria-label="<?php esc_attr_e( 'Buscar establecimientos', 'guia-viajero' ); ?>">
						<div class="gv-search-field is-q">
							<label for="gv-q"><?php esc_html_e( '¿Qué buscas?', 'guia-viajero' ); ?></label>
							<input id="gv-q" type="search" name="buscar" placeholder="<?php esc_attr_e( 'Nombre, hotel, café, tour…', 'guia-viajero' ); ?>" maxlength="80" autocomplete="off">
						</div>
						<div class="gv-search-field">
							<label for="gv-mun"><?php esc_html_e( 'Municipio', 'guia-viajero' ); ?></label>
							<select id="gv-mun" name="mun">
								<option value=""><?php esc_html_e( 'Todo el Quindío', 'guia-viajero' ); ?></option>
								<?php foreach ( $gv_munis as $gv_m ) : ?>
									<option value="<?php echo esc_attr( $gv_m['slug'] ); ?>"><?php echo esc_html( $gv_m['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="gv-search-field">
							<label for="gv-cat"><?php esc_html_e( 'Categoría', 'guia-viajero' ); ?></label>
							<select id="gv-cat" name="cat">
								<option value=""><?php esc_html_e( 'Todas', 'guia-viajero' ); ?></option>
								<?php foreach ( $gv_cats as $gv_c ) : ?>
									<option value="<?php echo esc_attr( $gv_c['slug'] ); ?>"><?php echo esc_html( $gv_c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button class="gv-btn gv-btn-blue gv-search-go" type="submit"><?php echo guia_viajero_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( guia_viajero_setting( 'home.search_label', __( 'Buscar', 'guia-viajero' ) ) ); ?></button>
					</form>
					<?php if ( $gv_total ) : ?>
						<ul class="gv-stats">
							<li><b><?php echo esc_html( number_format_i18n( $gv_total ) ); ?></b> <?php echo esc_html( _n( 'establecimiento', 'establecimientos', $gv_total, 'guia-viajero' ) ); ?></li>
							<li><b><?php echo esc_html( number_format_i18n( count( $gv_munis ) ) ); ?></b> <?php esc_html_e( 'municipios', 'guia-viajero' ); ?></li>
							<li><b><?php echo esc_html( number_format_i18n( count( $gv_cats ) ) ); ?></b> <?php esc_html_e( 'categorías', 'guia-viajero' ); ?></li>
						</ul>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php if ( $gv_hero_id ) : ?>
				<div class="gv-hero-card">
					<p class="screen-reader-text"><?php esc_html_e( 'Establecimiento destacado', 'guia-viajero' ); ?></p>
					<?php gv_card( $gv_hero_id, array( 'heading' => 'h2' ) ); ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $gv_cats && guia_viajero_show_section( 'categorias' ) ) : ?>
		<?php $gv_s = $gv_section( 'categorias', __( 'Categorías', 'guia-viajero' ), __( 'Elige qué necesitas y te mostramos dónde encontrarlo.', 'guia-viajero' ) ); ?>
		<section class="gv-section" id="categorias" aria-labelledby="gv-cat-title">
			<div class="gv-container">
				<div class="gv-section-head">
					<div>
						<h2 id="gv-cat-title"><?php echo esc_html( $gv_s['title'] ); ?></h2>
						<?php if ( $gv_s['intro'] ) : ?>
							<p><?php echo esc_html( $gv_s['intro'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="gv-more" href="<?php echo esc_url( $gv_dir_url ); ?>"><?php esc_html_e( 'Ver todo el directorio', 'guia-viajero' ); ?> <span aria-hidden="true">→</span></a>
				</div>
				<ul class="gv-tiles is-cats">
					<?php foreach ( $gv_cats as $gv_c ) : ?>
						<li>
							<a class="gv-tile" href="<?php echo esc_url( $gv_c['url'] ); ?>">
								<span class="gv-tile-icon"><?php echo guia_viajero_icon( \GuiaViajero\Frontend\Templates::category_icon( $gv_c ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<span class="gv-tile-text"><b><?php echo esc_html( $gv_c['name'] ); ?></b><span><?php echo esc_html( sprintf( /* translators: %s: número. */ _n( '%s lugar', '%s lugares', $gv_c['count'], 'guia-viajero' ), number_format_i18n( $gv_c['count'] ) ) ); ?></span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $gv_ids && guia_viajero_show_section( 'destacados' ) ) : ?>
		<?php $gv_s = $gv_section( 'destacados', __( 'Establecimientos destacados', 'guia-viajero' ), __( 'Seleccionados por el equipo de Guía Viajero.', 'guia-viajero' ) ); ?>
		<section class="gv-section" id="destacados" aria-labelledby="gv-feat-title">
			<div class="gv-container">
				<div class="gv-section-head">
					<div>
						<h2 id="gv-feat-title"><?php echo esc_html( $gv_s['title'] ); ?></h2>
						<?php if ( $gv_s['intro'] ) : ?>
							<p><?php echo esc_html( $gv_s['intro'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="gv-more" href="<?php echo esc_url( $gv_dir_url ); ?>"><?php esc_html_e( 'Ver más establecimientos', 'guia-viajero' ); ?> <span aria-hidden="true">→</span></a>
				</div>
				<div class="gv-cards">
					<?php
					foreach ( $gv_ids as $gv_id ) {
						gv_card( $gv_id, array( 'heading' => 'h3' ) );
					}
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $gv_munis && guia_viajero_show_section( 'municipios' ) ) : ?>
		<?php $gv_s = $gv_section( 'municipios', __( 'Explora por municipio', 'guia-viajero' ), __( 'Los 12 municipios del Quindío, con lo que hay en cada uno.', 'guia-viajero' ) ); ?>
		<section class="gv-section" id="municipios" aria-labelledby="gv-mun-title">
			<div class="gv-container">
				<div class="gv-section-head">
					<div>
						<h2 id="gv-mun-title"><?php echo esc_html( $gv_s['title'] ); ?></h2>
						<?php if ( $gv_s['intro'] ) : ?>
							<p><?php echo esc_html( $gv_s['intro'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<ul class="gv-tiles is-towns">
					<?php foreach ( $gv_munis as $gv_i => $gv_m ) : ?>
						<li>
							<a class="gv-tile" href="<?php echo esc_url( $gv_m['url'] ); ?>">
								<span class="gv-tile-name"><span class="gv-pin is-<?php echo (int) ( $gv_i % 3 ); ?>" aria-hidden="true"></span><b><?php echo esc_html( $gv_m['name'] ); ?></b></span>
								<span class="gv-tile-count"><?php echo esc_html( sprintf( /* translators: %s: número. */ _n( '%s lugar', '%s lugares', $gv_m['count'], 'guia-viajero' ), number_format_i18n( $gv_m['count'] ) ) ); ?> <span aria-hidden="true">→</span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( guia_viajero_show_section( 'como_funciona' ) ) : ?>
		<?php $gv_s = $gv_section( 'como_funciona', __( 'Cómo funciona', 'guia-viajero' ) ); ?>
		<section class="gv-section" id="como-funciona" aria-labelledby="gv-how-title">
			<div class="gv-container">
				<div class="gv-section-head">
					<div>
						<h2 id="gv-how-title"><?php echo esc_html( $gv_s['title'] ); ?></h2>
						<?php if ( $gv_s['intro'] ) : ?>
							<p><?php echo esc_html( $gv_s['intro'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<ol class="gv-steps">
					<li><span class="gv-step-n" aria-hidden="true">01</span><h3><?php esc_html_e( 'Descubre un establecimiento', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Busca por nombre o filtra por municipio y categoría.', 'guia-viajero' ); ?></p></li>
					<li><span class="gv-step-n" aria-hidden="true">02</span><h3><?php esc_html_e( 'Consulta su información', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Dirección, teléfonos, horarios, redes, menú y más en su tarjeta digital.', 'guia-viajero' ); ?></p></li>
					<li><span class="gv-step-n" aria-hidden="true">03</span><h3><?php esc_html_e( 'Contacta o visita el lugar', 'guia-viajero' ); ?></h3><p><?php esc_html_e( 'Llama, escribe o abre la ruta en tu mapa con un toque.', 'guia-viajero' ); ?></p></li>
				</ol>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( guia_viajero_show_section( 'negocios' ) ) : ?>
		<section class="gv-business" id="negocios" aria-labelledby="gv-biz-title">
			<div class="gv-container gv-business-inner">
				<div class="gv-business-copy">
					<h2 id="gv-biz-title"><?php echo esc_html( guia_viajero_setting( 'home.business_title', __( '¿Tienes un negocio en el Quindío?', 'guia-viajero' ) ) ); ?></h2>
					<p><?php echo esc_html( guia_viajero_setting( 'home.business_text', __( 'Ten tu tarjeta digital en Guía Viajero: contacto, ubicación, redes, menú o catálogo en un enlace propio para compartir.', 'guia-viajero' ) ) ); ?></p>
					<ul class="gv-checks">
						<li><?php echo guia_viajero_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Contacto directo con turistas y residentes', 'guia-viajero' ); ?></li>
						<li><?php echo guia_viajero_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Tu información siempre actualizada', 'guia-viajero' ); ?></li>
						<li><?php echo guia_viajero_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Un enlace para redes sociales y campañas', 'guia-viajero' ); ?></li>
					</ul>
				</div>
				<div class="gv-business-card">
					<h3><?php esc_html_e( 'Registra tu establecimiento', 'guia-viajero' ); ?></h3>
					<?php $gv_reg = (string) guia_viajero_setting( 'register_url', (string) get_theme_mod( 'gv_business_url', '' ) ); ?>
					<?php if ( $gv_reg ) : ?>
						<p><?php esc_html_e( 'Escríbenos y te ayudamos a crear o actualizar tu ficha.', 'guia-viajero' ); ?></p>
						<a class="gv-btn gv-btn-sun gv-btn-block" href="<?php echo esc_url( $gv_reg ); ?>"><?php echo esc_html( guia_viajero_setting( 'home.business_cta', __( 'Quiero aparecer', 'guia-viajero' ) ) ); ?></a>
					<?php else : ?>
						<p><?php esc_html_e( 'Muy pronto podrás registrar tu negocio desde aquí. Mientras tanto, escríbenos por nuestros canales de contacto.', 'guia-viajero' ); ?></p>
						<a class="gv-btn gv-btn-sun gv-btn-block" href="#plataforma"><?php esc_html_e( 'Ver datos de contacto', 'guia-viajero' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
