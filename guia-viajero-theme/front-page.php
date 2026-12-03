<?php
/**
 * Homepage.
 *
 * @package GuiaViajero
 */

get_header();
$destinations_url = get_post_type_archive_link( 'destino' );
$municipalities   = guia_viajero_place_terms( 'municipio' );
$categories       = guia_viajero_place_terms( 'tipo_destino' );
$featured_places  = new WP_Query(
	array(
		'post_type'      => 'destino',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'meta_key'       => '_gv_destacado',
		'meta_value'     => '1',
	)
);

if ( ! $featured_places->have_posts() ) {
	wp_reset_postdata();
	$featured_places = new WP_Query(
		array(
			'post_type'      => 'destino',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
		)
	);
}
?>
<main id="contenido">
	<section class="hero">
		<div class="hero-image" role="img" aria-label="<?php esc_attr_e( 'Montañas verdes del paisaje cafetero', 'guia-viajero' ); ?>"></div>
		<div class="hero-shade"></div>
		<div class="container hero-content">
			<div class="hero-copy">
				<p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span><?php esc_html_e( 'Tu próxima historia empieza aquí', 'guia-viajero' ); ?></p>
				<h1><?php esc_html_e( 'El Quindío se vive', 'guia-viajero' ); ?><br><em><?php esc_html_e( 'sin afán.', 'guia-viajero' ); ?></em></h1>
				<p class="hero-intro"><?php esc_html_e( 'Caminos entre montañas, café recién hecho y lugares que te reciben como en casa.', 'guia-viajero' ); ?></p>
				<a class="text-link text-link-light" href="#destinos"><?php esc_html_e( 'Encuentra tu lugar', 'guia-viajero' ); ?><span aria-hidden="true">↓</span></a>
			</div>
			<div class="hero-note">
				<span class="hero-note-mark" aria-hidden="true">01</span>
				<span><?php esc_html_e( 'Un pequeño departamento,', 'guia-viajero' ); ?><br><strong><?php esc_html_e( 'un mundo por descubrir.', 'guia-viajero' ); ?></strong></span>
			</div>
		</div>
		<div class="hero-bottom container">
			<span class="hero-coordinates">4°32′N &nbsp; 75°40′W</span>
			<span><?php esc_html_e( 'Eje Cafetero · Colombia', 'guia-viajero' ); ?></span>
		</div>
	</section>

	<section class="search-section" aria-label="<?php esc_attr_e( 'Buscar lugares', 'guia-viajero' ); ?>">
		<div class="container">
			<form class="destination-search" action="<?php echo esc_url( $destinations_url ); ?>" method="get">
				<input type="hidden" name="post_type" value="destino">
				<label class="search-field search-keyword">
					<span class="field-icon" aria-hidden="true">⌕</span>
					<span class="screen-reader-text"><?php esc_html_e( '¿Qué te gustaría hacer?', 'guia-viajero' ); ?></span>
					<input type="search" name="s" placeholder="<?php esc_attr_e( '¿Qué te gustaría descubrir?', 'guia-viajero' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
				</label>
				<label class="search-field">
					<span class="field-label"><?php esc_html_e( 'MUNICIPIO', 'guia-viajero' ); ?></span>
					<select name="municipio">
						<option value=""><?php esc_html_e( 'Cualquier lugar', 'guia-viajero' ); ?></option>
						<?php foreach ( $municipalities as $municipality ) : ?>
							<option value="<?php echo esc_attr( $municipality->slug ); ?>"><?php echo esc_html( $municipality->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="search-field">
					<span class="field-label"><?php esc_html_e( 'EXPERIENCIA', 'guia-viajero' ); ?></span>
					<select name="tipo_destino">
						<option value=""><?php esc_html_e( 'Todas las experiencias', 'guia-viajero' ); ?></option>
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->slug ); ?>"><?php echo esc_html( $category->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button class="search-submit" type="submit"><span><?php esc_html_e( 'Buscar lugares', 'guia-viajero' ); ?></span><span aria-hidden="true">↗</span></button>
			</form>
		</div>
	</section>

	<section class="section destinations-section" id="destinos">
		<div class="container">
			<div class="section-heading">
				<div>
					<p class="eyebrow"><span class="eyebrow-line"></span><?php esc_html_e( 'Hechos para recordar', 'guia-viajero' ); ?></p>
					<h2><?php esc_html_e( 'Un lugar para cada', 'guia-viajero' ); ?><br><em><?php esc_html_e( 'forma de viajar.', 'guia-viajero' ); ?></em></h2>
				</div>
				<div class="section-heading-aside">
					<p><?php esc_html_e( 'Desde una caminata entre palmas de cera hasta una tarde sin reloj en un pueblo de colores.', 'guia-viajero' ); ?></p>
					<a class="text-link" href="<?php echo esc_url( $destinations_url ); ?>"><?php esc_html_e( 'Ver todos los lugares', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
				</div>
			</div>

			<div class="destination-grid">
				<?php if ( $featured_places->have_posts() ) : ?>
					<?php while ( $featured_places->have_posts() ) : ?>
						<?php $featured_places->the_post(); ?>
						<?php get_template_part( 'template-parts/destination-card' ); ?>
					<?php endwhile; ?>
					<?php wp_reset_postdata(); ?>
				<?php else : ?>
					<div class="empty-state">
						<span class="empty-state-icon" aria-hidden="true">✳</span>
						<h3><?php esc_html_e( 'Estamos preparando el mapa.', 'guia-viajero' ); ?></h3>
						<p><?php esc_html_e( 'Muy pronto encontrarás aquí lugares especiales del Quindío. Si administras el sitio, agrega destinos desde el panel de WordPress.', 'guia-viajero' ); ?></p>
						<?php if ( current_user_can( 'edit_posts' ) ) : ?>
							<a class="button button-dark" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=destino' ) ); ?>"><?php esc_html_e( 'Crear primera ficha', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="experience-section" id="experiencias">
		<div class="container experience-layout">
			<div class="experience-art">
				<div class="experience-photo"></div>
				<div class="experience-stamp"><span><?php esc_html_e( 'Vive', 'guia-viajero' ); ?></span><strong>Quindío</strong><span>desde adentro</span></div>
				<div class="experience-caption"><span>04°32′N</span><span><?php esc_html_e( 'Paisaje Cultural Cafetero', 'guia-viajero' ); ?></span></div>
			</div>
			<div class="experience-copy">
				<p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span><?php esc_html_e( 'Más que un destino', 'guia-viajero' ); ?></p>
				<h2><?php esc_html_e( 'Aquí el camino', 'guia-viajero' ); ?><br><?php esc_html_e( 'también es', 'guia-viajero' ); ?> <em><?php esc_html_e( 'el plan.', 'guia-viajero' ); ?></em></h2>
				<p><?php esc_html_e( 'El aroma del café en la mañana. El verde que parece no acabarse. La charla que se alarga. El Quindío invita a bajar el ritmo y mirar distinto.', 'guia-viajero' ); ?></p>
				<a class="text-link text-link-light" href="<?php echo esc_url( $destinations_url ); ?>"><?php esc_html_e( 'Empieza a explorar', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
				<div class="experience-facts">
					<div><strong>12</strong><span><?php esc_html_e( 'municipios', 'guia-viajero' ); ?></span></div>
					<div><strong>1</strong><span><?php esc_html_e( 'gran aventura', 'guia-viajero' ); ?></span></div>
					<div><strong>∞</strong><span><?php esc_html_e( 'formas de volver', 'guia-viajero' ); ?></span></div>
				</div>
			</div>
		</div>
	</section>

	<section class="section guide-section" id="sobre-la-guia">
		<div class="container guide-layout">
			<div class="guide-number">01<span>—</span>03</div>
			<div class="guide-copy">
				<p class="eyebrow"><span class="eyebrow-line"></span><?php esc_html_e( 'De aquí, para ti', 'guia-viajero' ); ?></p>
				<h2><?php esc_html_e( 'Viajar bien es', 'guia-viajero' ); ?><br><em><?php esc_html_e( 'sentirse parte.', 'guia-viajero' ); ?></em></h2>
			</div>
			<div class="guide-aside">
				<p><?php esc_html_e( 'Guía Viajero conecta a quienes exploran con los lugares y las personas que hacen único al Quindío. Información clara, recomendaciones locales y espacio para descubrir a tu manera.', 'guia-viajero' ); ?></p>
				<a class="button button-outline" href="<?php echo esc_url( $destinations_url ); ?>"><?php esc_html_e( 'Encuentra tu próxima parada', 'guia-viajero' ); ?><span aria-hidden="true">↗</span></a>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
