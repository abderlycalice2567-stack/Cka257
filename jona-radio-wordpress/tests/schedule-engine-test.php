<?php
/**
 * Standalone tests for Jona_Schedule_Engine (no WordPress needed).
 * Run: php tests/schedule-engine-test.php
 */

define( 'JONA_ENGINE_STANDALONE', true );
require __DIR__ . '/../wp-content/plugins/jona-radio-core/includes/class-schedule-engine.php';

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
function ts( $local, $tz = 'America/Port-au-Prince' ) {
	return ( new DateTimeImmutable( $local, new DateTimeZone( $tz ) ) )->getTimestamp();
}

// 2026-12-07 is a Monday.
$slots = array(
	array( 'id' => 1, 'type' => 'recurring', 'program_id' => 10, 'weekday' => 1, 'start' => '06:00', 'end' => '07:00', 'active' => true ),
	array( 'id' => 2, 'type' => 'recurring', 'program_id' => 11, 'weekday' => 1, 'start' => '07:00', 'end' => '09:00', 'active' => true ),
	array( 'id' => 3, 'type' => 'recurring', 'program_id' => 12, 'weekday' => 1, 'start' => '23:00', 'end' => '01:00', 'active' => true ), // overnight
	array( 'id' => 4, 'type' => 'recurring', 'program_id' => 13, 'weekday' => 2, 'start' => '12:00', 'end' => '13:00', 'active' => false ), // inactive
	array( 'id' => 5, 'type' => 'recurring', 'program_id' => 14, 'weekday' => 3, 'start' => '16:00', 'end' => '17:00', 'active' => true, 'from' => '2026-12-10', 'until' => '' ),
);
$e = new Jona_Schedule_Engine( $slots );

// Invalid slots are dropped.
check( 'normalize rejects equal start/end', null === Jona_Schedule_Engine::normalize( array( 'type' => 'recurring', 'program_id' => 1, 'weekday' => 1, 'start' => '06:00', 'end' => '06:00' ) ) );
check( 'normalize rejects bad weekday', null === Jona_Schedule_Engine::normalize( array( 'type' => 'recurring', 'program_id' => 1, 'weekday' => 8, 'start' => '06:00', 'end' => '07:00' ) ) );
check( 'normalize rejects 24:00', null === Jona_Schedule_Engine::normalize( array( 'type' => 'recurring', 'program_id' => 1, 'weekday' => 1, 'start' => '23:00', 'end' => '24:00' ) ) );
check( 'normalize rejects bad date', null === Jona_Schedule_Engine::normalize( array( 'type' => 'override', 'program_id' => 1, 'date' => '2026-02-30', 'start' => '06:00', 'end' => '07:00' ) ) );
check( 'normalize rejects until before from', null === Jona_Schedule_Engine::normalize( array( 'type' => 'recurring', 'program_id' => 1, 'weekday' => 1, 'start' => '06:00', 'end' => '07:00', 'from' => '2026-12-10', 'until' => '2026-12-01' ) ) );

// Monday occurrences.
$mon = $e->occurrences_on( '2026-12-07' );
check( 'monday has 3 occurrences', 3 === count( $mon ) );
check( 'monday first starts 06:00 local', $mon[0]['start'] === ts( '2026-12-07 06:00' ) );
check( 'overnight ends next day 01:00', $mon[2]['end'] === ts( '2026-12-08 01:00' ) );

// Current / next.
$cn = $e->current_and_next( ts( '2026-12-07 06:30' ) );
check( 'current at 06:30 is program 10', 10 === $cn['current']['program_id'] );
check( 'next at 06:30 is program 11', 11 === $cn['next']['program_id'] );
$cn = $e->current_and_next( ts( '2026-12-08 00:30' ) );
check( 'current at Tue 00:30 is the overnight show', 12 === ( $cn['current']['program_id'] ?? null ) );
$cn = $e->current_and_next( ts( '2026-12-07 10:00' ) );
check( 'no current at 10:00', null === $cn['current'] );
check( 'next after Mon 10:00 is overnight 23:00', 12 === $cn['next']['program_id'] );

// Inactive slots never appear.
check( 'inactive tuesday slot hidden', 0 === count( $e->occurrences_on( '2026-12-08' ) ) );
// Effective dates.
check( 'before effective date hidden', 0 === count( $e->occurrences_on( '2026-12-09' ) ) );
check( 'after effective date shown', 1 === count( $e->occurrences_on( '2026-12-16' ) ) );

// Overrides take precedence and cancel.
$with_override = array_merge(
	$slots,
	array(
		array( 'id' => 20, 'type' => 'override', 'program_id' => 99, 'date' => '2026-12-14', 'start' => '06:30', 'end' => '08:00', 'active' => true ),
		array( 'id' => 21, 'type' => 'override', 'program_id' => 0, 'date' => '2026-12-21', 'start' => '23:00', 'end' => '23:30', 'active' => true ), // cancel
	)
);
$e2  = new Jona_Schedule_Engine( $with_override );
$mon = $e2->occurrences_on( '2026-12-14' );
$ids = array_column( $mon, 'program_id' );
check( 'override replaces both overlapped shows', array( 99, 12 ) === $ids );
$mon = $e2->occurrences_on( '2026-12-21' );
check( 'cancel override removes overnight show', array( 10, 11 ) === array_column( $mon, 'program_id' ) );

// Week view.
$week = $e->week_of( '2026-12-10' );
check( 'week starts Monday', '2026-12-07' === array_key_first( $week ) );
check( 'week has 7 days', 7 === count( $week ) );

// Conflicts.
check( 'overlapping recurring conflicts', array( 2 ) === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 1, 'start' => '08:00', 'end' => '10:00', 'active' => true ), $slots ) );
check( 'adjacent slots do not conflict', array() === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 1, 'start' => '09:00', 'end' => '10:00', 'active' => true ), $slots ) );
check( 'overnight spill conflicts with next-day slot', array( 3 ) === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 2, 'start' => '00:30', 'end' => '02:00', 'active' => true ), $slots ) );
check( 'sunday overnight wraps into monday', array( 1 ) === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 7, 'start' => '22:00', 'end' => '06:30', 'active' => true ), $slots ) );
check( 'inactive slot ignored for conflicts', array() === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 2, 'start' => '12:00', 'end' => '13:00', 'active' => true ), $slots ) );
check( 'disjoint effective ranges do not conflict', array() === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 3, 'start' => '16:00', 'end' => '17:00', 'active' => true, 'until' => '2026-12-09' ), $slots ) );
check( 'override does not conflict with recurring', array() === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'override', 'program_id' => 1, 'date' => '2026-12-07', 'start' => '06:00', 'end' => '07:00', 'active' => true ), $slots ) );
check( 'overrides on same date conflict', array( 20 ) === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'override', 'program_id' => 1, 'date' => '2026-12-14', 'start' => '07:30', 'end' => '09:00', 'active' => true ), $with_override ) );
check( 'override overnight conflicts with next-day override', array( 20 ) === Jona_Schedule_Engine::conflicts( array( 'id' => 50, 'type' => 'override', 'program_id' => 1, 'date' => '2026-12-13', 'start' => '23:00', 'end' => '07:00', 'active' => true ), $with_override ) );

// DST: Haiti switches on the 2nd Sunday of March (2027-03-14). A 06:00 show stays at 06:00 local.
$dst  = new Jona_Schedule_Engine( array( array( 'id' => 1, 'type' => 'recurring', 'program_id' => 1, 'weekday' => 7, 'start' => '06:00', 'end' => '07:00', 'active' => true ) ) );
$occ  = $dst->occurrences_on( '2027-03-14' );
check( 'DST day keeps local wall time', 1 === count( $occ ) && $occ[0]['start'] === ts( '2027-03-14 06:00' ) );
check( 'DST day occurrence lasts one hour', 3600 === $occ[0]['end'] - $occ[0]['start'] );

echo "$count checks, $failures failed\n";
exit( $failures ? 1 : 0 );
