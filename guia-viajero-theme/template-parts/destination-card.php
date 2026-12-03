<?php
/**
 * Destination card.
 *
 * @package GuiaViajero
 */

$municipalities = get_the_terms( get_the_ID(), 'municipio' );
$categories     = get_the_terms( get_the_ID(), 'tipo_destino' );
$municipality   = is_array( $municipalities ) && ! empty( $municipalities ) ? $municipalities[0]->name : '';
$category       = is_array( $categories ) && ! empty( $categories ) ? $categories[0]->name : '';
$fallback_image = 'https://images.unsplash.com/photo-1470770841072-f978cf4d019e?auto=format&fit=crop&w=1200&q=85';
?>
<article <?php post_class( 'destination-card' ); ?>>
	<a class="destination-card-link" href="<?php the_permalink(); ?>">
		<div class="destination-card-image">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'gv-destination-card', array( 'loading' => 'lazy' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( $fallback_image ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy">
			<?php endif; ?>
			<span class="card-arrow" aria-hidden="true">↗</span>
			<?php if ( $category ) : ?>
				<span class="card-category"><?php echo esc_html( $category ); ?></span>
			<?php endif; ?>
		</div>
		<div class="destination-card-content">
			<?php if ( $municipality ) : ?>
				<p class="card-location"><span aria-hidden="true">⌖</span><?php echo esc_html( $municipality ); ?></p>
			<?php endif; ?>
			<h3><?php the_title(); ?></h3>
			<p class="card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
			<span class="card-read"><?php esc_html_e( 'Descubrir lugar', 'guia-viajero' ); ?><span aria-hidden="true">→</span></span>
		</div>
	</a>
</article>
