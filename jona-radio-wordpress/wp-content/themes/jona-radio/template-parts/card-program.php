<?php
/**
 * Programme card.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

$jona_terms = get_the_terms( get_the_ID(), 'jona_program_cat' );
$jona_slots = function_exists( 'jona_program_slots' ) ? jona_program_slots( get_the_ID() ) : array();
?>
<article class="card card--program">
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'jona-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder"><?php echo jona_icon( 'radio' ); // phpcs:ignore ?></span>
		<?php endif; ?>
	</a>
	<div class="card__body">
		<?php if ( is_array( $jona_terms ) && $jona_terms ) : ?>
			<p class="card__eyebrow"><?php echo esc_html( $jona_terms[0]->name ); ?></p>
		<?php endif; ?>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if ( has_excerpt() || get_the_content() ) : ?>
			<p class="card__text"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
		<?php endif; ?>
		<?php if ( $jona_slots ) : ?>
			<p class="card__meta"><?php echo jona_icon( 'clock' ); // phpcs:ignore ?>
				<?php
				echo esc_html(
					implode(
						' · ',
						array_map(
							static function ( $s ) {
								return mb_substr( $s['label'], 0, 3 ) . '. ' . $s['start'];
							},
							array_slice( $jona_slots, 0, 3 )
						)
					) . ( count( $jona_slots ) > 3 ? ' …' : '' )
				);
				?>
			</p>
		<?php endif; ?>
	</div>
</article>
