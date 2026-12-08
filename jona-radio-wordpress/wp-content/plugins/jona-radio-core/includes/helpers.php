<?php
/**
 * Template helpers for the theme. The theme checks function_exists() so it
 * degrades gracefully when this plugin is inactive.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

/** Station setting. */
function jona_setting( string $key, $fallback = '' ) {
	return Jona_Settings::get( $key, $fallback );
}

/** Custom field value of a post. */
function jona_field( string $key, $post = null ) {
	$post = get_post( $post );
	return $post ? Jona_Fields::get( $post->ID, $key ) : '';
}

/** Author shown for a teaching: linked presenter if published, else the WP author. */
function jona_teaching_author( $post = null ): ?array {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	$presenter = (int) Jona_Fields::get( $post->ID, 'presenter_id' );
	if ( $presenter && 'publish' === get_post_status( $presenter ) ) {
		return array(
			'name' => html_entity_decode( get_the_title( $presenter ), ENT_QUOTES, 'UTF-8' ),
			'url'  => get_permalink( $presenter ),
		);
	}
	$name = get_the_author_meta( 'display_name', (int) $post->post_author );
	return $name ? array(
		'name' => $name,
		'url'  => null,
	) : null;
}

/** Published presenters linked to a programme. */
function jona_program_presenters( $post = null ): array {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$ids = array_filter( array_map( 'intval', (array) Jona_Fields::get( $post->ID, 'presenter_ids' ) ) );
	return array_values(
		array_filter(
			array_map( 'get_post', $ids ),
			static function ( $p ) {
				return $p && 'publish' === $p->post_status;
			}
		)
	);
}

/** Current and next scheduled show (presented arrays or null). */
function jona_now_and_next(): array {
	return Jona_Schedule::current_and_next();
}

function jona_schedule_week( ?string $date = null ): array {
	$date = $date ?: wp_date( 'Y-m-d', null, new DateTimeZone( Jona_Settings::timezone() ) );
	return Jona_Schedule::week( $date );
}

function jona_program_slots( int $program_id ): array {
	return Jona_Schedule::program_slots( $program_id );
}

function jona_event_data( $post = null ): array {
	$post = get_post( $post );
	return $post ? Jona_Events::data( $post ) : array();
}

function jona_event_range( $post = null ): string {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	return Jona_Events::format_range( (int) Jona_Fields::get( $post->ID, 'start' ), (int) Jona_Fields::get( $post->ID, 'end' ) );
}

function jona_events_query( string $scope = 'upcoming', array $extra = array() ): WP_Query {
	return new WP_Query( Jona_Events::query_args( $scope, $extra ) );
}

function jona_events_month( int $year, int $month ): array {
	return Jona_Events::month( $year, $month );
}

function jona_social_links(): array {
	return Jona_Settings::social();
}

function jona_station_timezone(): string {
	return Jona_Settings::timezone();
}

/** Embeddable player HTML for a teaching video (YouTube nocookie / Vimeo), or ''. */
function jona_video_embed( string $url, string $title = '' ): string {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$src  = '';
	if ( in_array( $host, array( 'www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be' ), true ) ) {
		$id = '';
		if ( 'youtu.be' === $host ) {
			$id = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		} else {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
			$id = (string) ( $q['v'] ?? '' );
			if ( '' === $id && preg_match( '#/(?:embed|live|shorts)/([^/?]+)#', (string) wp_parse_url( $url, PHP_URL_PATH ), $m ) ) {
				$id = $m[1];
			}
		}
		if ( preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) {
			$src = 'https://www.youtube-nocookie.com/embed/' . $id;
		}
	} elseif ( in_array( $host, array( 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com' ), true ) ) {
		if ( preg_match( '#/(\d{5,12})#', (string) wp_parse_url( $url, PHP_URL_PATH ), $m ) ) {
			$src = 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
		}
	}
	if ( '' === $src ) {
		return '';
	}
	return sprintf(
		'<div class="video-embed"><iframe src="%1$s" title="%2$s" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>',
		esc_url( $src ),
		esc_attr( $title )
	);
}

/**
 * French date formatting that does not depend on an installed language pack.
 *
 * Formats: 'full' (samedi 12 décembre 2026), 'date' (12 décembre 2026),
 * 'short' (12 déc. 2026), 'daymonth' (12 déc.), 'weekday' (samedi),
 * 'month' (décembre 2026), 'time' (18:00), 'iso' (Y-m-d). Station timezone.
 */
function jona_date( int $ts, string $format = 'date' ): string {
	static $days   = array( 1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche' );
	static $months = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	static $short  = array( 1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
	$d = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( new DateTimeZone( Jona_Settings::timezone() ) );
	$j = (int) $d->format( 'j' );
	$j = 1 === $j ? '1er' : (string) $j;
	$n = (int) $d->format( 'n' );
	switch ( $format ) {
		case 'full':
			return $days[ (int) $d->format( 'N' ) ] . ' ' . $j . ' ' . $months[ $n ] . ' ' . $d->format( 'Y' );
		case 'short':
			return $j . ' ' . $short[ $n ] . ' ' . $d->format( 'Y' );
		case 'daymonth':
			return $j . ' ' . $short[ $n ];
		case 'weekday':
			return $days[ (int) $d->format( 'N' ) ];
		case 'month':
			return $months[ $n ] . ' ' . $d->format( 'Y' );
		case 'time':
			return $d->format( 'H:i' );
		case 'iso':
			return $d->format( 'Y-m-d' );
		default:
			return $j . ' ' . $months[ $n ] . ' ' . $d->format( 'Y' );
	}
}
