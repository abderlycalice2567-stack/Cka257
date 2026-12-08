<?php
/**
 * Current and next scheduled programme. Server-rendered, then refreshed by
 * app.js from /jona/v1/schedule/current so cached pages stay accurate.
 * Always labelled "Programmé": the schedule is not confirmed on-air metadata.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

$jona_cn = function_exists( 'jona_now_and_next' ) ? jona_now_and_next() : array( 'current' => null, 'next' => null );
$jona_slot = static function ( $occ, $label ) {
	echo '<div class="now-next__item">';
	echo '<p class="now-next__label">' . esc_html( $label ) . ' <span class="tag tag--muted">' . esc_html__( 'Programmé', 'jona-radio' ) . '</span></p>';
	if ( $occ && $occ['program'] ) {
		echo '<p class="now-next__title"><a href="' . esc_url( $occ['program']['url'] ) . '">' . esc_html( $occ['program']['title'] ) . '</a></p>';
		echo '<p class="now-next__time">' . jona_icon( 'clock' ) . '<time datetime="' . esc_attr( $occ['start'] ) . '">' . esc_html( $occ['local']['start'] ) . '</time>–<time datetime="' . esc_attr( $occ['end'] ) . '">' . esc_html( $occ['local']['end'] ) . '</time>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
		if ( $occ['program']['presenters'] ) {
			echo ' · ' . esc_html( implode( ', ', $occ['program']['presenters'] ) );
		}
		echo '</p>';
	} else {
		echo '<p class="now-next__title now-next__title--empty">' . esc_html__( 'Aucun programme annoncé', 'jona-radio' ) . '</p>';
	}
	echo '</div>';
};
?>
<div class="now-next" data-now-next aria-live="off">
	<?php
	$jona_slot( $jona_cn['current'], __( 'Maintenant', 'jona-radio' ) );
	$jona_slot( $jona_cn['next'], __( 'Ensuite', 'jona-radio' ) );
	?>
</div>
