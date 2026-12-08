<?php
/**
 * Standalone tests for Jona_Live::parse (provider metadata formats).
 * Run: php tests/live-parse-test.php
 */

define( 'ABSPATH', __DIR__ );
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
require __DIR__ . '/../wp-content/plugins/jona-radio-core/includes/class-live.php';

$failures = 0;
$count    = 0;
function check( $label, $cond ) {
	global $failures, $count;
	$count++;
	if ( ! $cond ) {
		$failures++;
		fwrite( STDERR, "FAIL: $label\n" );
	}
}

// Icecast: single source object.
$r = Jona_Live::parse( 'icecast', array( 'icestats' => array( 'source' => array( 'listenurl' => 'https://s.example/live', 'title' => 'Artiste - Chant <b>de louange</b>' ) ) ), 'https://s.example/live' );
check( 'icecast single online', true === $r['online'] );
check( 'icecast splits artist', 'Artiste' === $r['artist'] && 'Chant de louange' === $r['title'] );

// Icecast: several mounts, pick the configured one.
$r = Jona_Live::parse(
	'icecast',
	array( 'icestats' => array( 'source' => array(
		array( 'listenurl' => 'https://s.example/other', 'title' => 'Autre' ),
		array( 'listenurl' => 'https://s.example/jona', 'title' => 'Bon', 'artist' => 'Chorale' ),
	) ) ),
	'https://s.example/jona'
);
check( 'icecast picks matching mount', 'Bon' === $r['title'] && 'Chorale' === $r['artist'] );

// Icecast: no source = offline (answered, but nothing streaming).
$r = Jona_Live::parse( 'icecast', array( 'icestats' => array( 'admin' => 'x' ) ) );
check( 'icecast no source offline', false === $r['online'] );

// Unrecognised payload = null (status stays unknown, never "offline").
check( 'icecast garbage null', null === Jona_Live::parse( 'icecast', array( 'foo' => 1 ) ) );
check( 'unknown format null', null === Jona_Live::parse( 'nope', array( 'is_online' => true ) ) );

// SHOUTcast v2.
$r = Jona_Live::parse( 'shoutcast', array( 'streamstatus' => 1, 'songtitle' => 'A - B' ) );
check( 'shoutcast online', true === $r['online'] && 'A' === $r['artist'] && 'B' === $r['title'] );
$r = Jona_Live::parse( 'shoutcast', array( 'streamstatus' => 0, 'songtitle' => '' ) );
check( 'shoutcast offline', false === $r['online'] );
check( 'shoutcast garbage null', null === Jona_Live::parse( 'shoutcast', array( 'x' => 1 ) ) );

// AzuraCast (object or list of stations).
$r = Jona_Live::parse( 'azuracast', array( 'is_online' => true, 'now_playing' => array( 'song' => array( 'title' => 'T', 'artist' => 'A' ) ) ) );
check( 'azuracast object', true === $r['online'] && 'T' === $r['title'] );
$r = Jona_Live::parse( 'azuracast', array( array( 'is_online' => false ) ) );
check( 'azuracast list offline', false === $r['online'] );
check( 'azuracast garbage null', null === Jona_Live::parse( 'azuracast', array( 'x' => 1 ) ) );

echo "$count checks, $failures failed\n";
exit( $failures ? 1 : 0 );
