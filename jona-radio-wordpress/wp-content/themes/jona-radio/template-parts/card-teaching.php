<?php
/**
 * Teaching card.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

$jona_terms  = get_the_terms( get_the_ID(), 'jona_teaching_cat' );
$jona_author = function_exists( 'jona_teaching_author' ) ? jona_teaching_author() : null;
$jona_audio  = function_exists( 'jona_field' ) ? (string) jona_field( 'audio_url' ) : '';
$jona_video  = function_exists( 'jona_field' ) ? (string) jona_field( 'video_url' ) : '';
?>
<article class="card card--teaching">
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'jona-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder"><?php echo jona_icon( 'book' ); // phpcs:ignore ?></span>
		<?php endif; ?>
		<?php if ( $jona_audio || $jona_video ) : ?>
			<span class="card__badge"><?php echo esc_html( $jona_video ? __( 'Vidéo', 'jona-radio' ) : __( 'Audio', 'jona-radio' ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="card__body">
		<?php if ( is_array( $jona_terms ) && $jona_terms ) : ?>
			<p class="card__eyebrow"><?php echo esc_html( $jona_terms[0]->name ); ?></p>
		<?php endif; ?>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card__text"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
		<p class="card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( function_exists( 'jona_date' ) ? jona_date( (int) get_post_time( 'U', true ), 'short' ) : get_the_date() ); ?></time>
			<?php if ( $jona_author ) : ?>
				· <?php echo esc_html( $jona_author['name'] ); ?>
			<?php endif; ?>
		</p>
	</div>
</article>
