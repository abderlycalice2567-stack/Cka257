<?php
/**
 * Event card.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

$jona_e = function_exists( 'jona_event_data' ) ? jona_event_data() : array();
if ( ! $jona_e ) {
	return;
}
?>
<article class="card card--event card--status-<?php echo esc_attr( $jona_e['status'] ); ?>">
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'jona-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder"><?php echo jona_icon( 'calendar' ); // phpcs:ignore ?></span>
		<?php endif; ?>
		<?php if ( $jona_e['start_ts'] ) : ?>
			<span class="date-chip" aria-hidden="true">
				<span class="date-chip__day"><?php echo esc_html( jona_date( $jona_e['start_ts'], 'daymonth' ) ); ?></span>
			</span>
		<?php endif; ?>
	</a>
	<div class="card__body">
		<p class="card__eyebrow">
			<?php if ( 'scheduled' !== $jona_e['status'] ) : ?>
				<span class="tag tag--<?php echo esc_attr( $jona_e['status'] ); ?>"><?php echo esc_html( $jona_e['status_label'] ); ?></span>
			<?php endif; ?>
			<?php echo esc_html( $jona_e['categories'][0] ?? '' ); ?>
		</p>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if ( $jona_e['start_ts'] ) : ?>
			<p class="card__meta"><?php echo jona_icon( 'calendar' ); // phpcs:ignore ?><time datetime="<?php echo esc_attr( $jona_e['start'] ); ?>"><?php echo esc_html( jona_event_range() ); ?></time></p>
		<?php endif; ?>
		<?php if ( $jona_e['location'] ) : ?>
			<p class="card__meta"><?php echo jona_icon( 'pin' ); // phpcs:ignore ?><?php echo esc_html( strtok( $jona_e['location'], "\n" ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
