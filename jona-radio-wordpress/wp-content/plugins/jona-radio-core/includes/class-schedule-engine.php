<?php
/**
 * Pure schedule engine: no WordPress dependency, so it can be unit tested alone.
 *
 * Slots are plain arrays:
 *   [
 *     'id'         => int,
 *     'type'       => 'recurring' | 'override',
 *     'program_id' => int (0 on an override = "cancel": nothing airs in that window),
 *     'weekday'    => 1..7 (ISO-8601, Monday = 1)          — recurring only
 *     'date'       => 'Y-m-d'                              — override only
 *     'start'      => 'HH:MM' (station local time)
 *     'end'        => 'HH:MM' (end <= start means the show runs past midnight)
 *     'from'       => 'Y-m-d' | ''   effective from (inclusive) — recurring only
 *     'until'      => 'Y-m-d' | ''   effective until (inclusive) — recurring only
 *     'active'     => bool
 *   ]
 *
 * Occurrences are returned with UTC timestamps; display code converts them back to
 * the station timezone. Overrides take precedence: any recurring occurrence that
 * overlaps an override window that day is dropped.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || defined( 'JONA_ENGINE_STANDALONE' ) || exit;

final class Jona_Schedule_Engine {

	/** @var DateTimeZone */
	private $tz;

	/** @var array<int,array> */
	private $slots;

	/**
	 * @param array  $slots    Slot arrays (see class doc).
	 * @param string $timezone IANA timezone of the station.
	 */
	public function __construct( array $slots, string $timezone = 'America/Port-au-Prince' ) {
		$this->tz    = new DateTimeZone( $timezone );
		$this->slots = array_values( array_filter( array_map( array( __CLASS__, 'normalize' ), $slots ) ) );
	}

	public function timezone(): DateTimeZone {
		return $this->tz;
	}

	/**
	 * Normalizes and validates a slot. Returns null for an unusable slot.
	 */
	public static function normalize( $slot ): ?array {
		if ( ! is_array( $slot ) ) {
			return null;
		}
		$type  = ( $slot['type'] ?? 'recurring' ) === 'override' ? 'override' : 'recurring';
		$start = self::parse_time( $slot['start'] ?? '' );
		$end   = self::parse_time( $slot['end'] ?? '' );
		if ( null === $start || null === $end || $start === $end ) {
			return null;
		}
		$out = array(
			'id'         => (int) ( $slot['id'] ?? 0 ),
			'type'       => $type,
			'program_id' => max( 0, (int) ( $slot['program_id'] ?? 0 ) ),
			'start'      => $start,
			'end'        => $end,
			'active'     => ! empty( $slot['active'] ),
			'weekday'    => 0,
			'date'       => '',
			'from'       => self::parse_date( $slot['from'] ?? '' ) ?? '',
			'until'      => self::parse_date( $slot['until'] ?? '' ) ?? '',
		);
		if ( 'recurring' === $type ) {
			$weekday = (int) ( $slot['weekday'] ?? 0 );
			if ( $weekday < 1 || $weekday > 7 || 0 === $out['program_id'] ) {
				return null;
			}
			if ( '' !== $out['from'] && '' !== $out['until'] && $out['from'] > $out['until'] ) {
				return null;
			}
			$out['weekday'] = $weekday;
		} else {
			$date = self::parse_date( $slot['date'] ?? '' );
			if ( null === $date ) {
				return null;
			}
			$out['date']  = $date;
			$out['from']  = '';
			$out['until'] = '';
		}
		return $out;
	}

	/** Minutes since midnight for 'HH:MM', or null. 24:00 is not accepted; use 00:00. */
	public static function parse_time( $value ): ?int {
		if ( ! is_string( $value ) || ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $value, $m ) ) {
			return null;
		}
		return (int) $m[1] * 60 + (int) $m[2];
	}

	public static function parse_date( $value ): ?string {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return null;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : null;
	}

	public static function format_time( int $minutes ): string {
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}

	/**
	 * Occurrences intersecting [$from_ts, $to_ts) (UTC timestamps), sorted by start.
	 *
	 * @return array<int,array{slot_id:int,type:string,program_id:int,start:int,end:int,local_date:string}>
	 */
	public function occurrences_between( int $from_ts, int $to_ts ): array {
		if ( $to_ts <= $from_ts ) {
			return array();
		}
		// Local dates to scan: one day earlier for shows that started the night before.
		$first = ( new DateTimeImmutable( '@' . $from_ts ) )->setTimezone( $this->tz )->setTime( 0, 0 )->modify( '-1 day' );
		$last  = ( new DateTimeImmutable( '@' . $to_ts ) )->setTimezone( $this->tz )->setTime( 0, 0 );

		$recurring = array();
		$overrides = array();
		for ( $day = $first; $day <= $last; $day = $day->modify( '+1 day' ) ) {
			$date    = $day->format( 'Y-m-d' );
			$weekday = (int) $day->format( 'N' );
			foreach ( $this->slots as $slot ) {
				if ( ! $slot['active'] ) {
					continue;
				}
				if ( 'override' === $slot['type'] ) {
					if ( $slot['date'] === $date ) {
						$overrides[] = $this->occurrence( $slot, $day );
					}
					continue;
				}
				if ( $slot['weekday'] !== $weekday ) {
					continue;
				}
				if ( ( '' !== $slot['from'] && $date < $slot['from'] ) || ( '' !== $slot['until'] && $date > $slot['until'] ) ) {
					continue;
				}
				$recurring[] = $this->occurrence( $slot, $day );
			}
		}

		$result = array();
		foreach ( $recurring as $occ ) {
			foreach ( $overrides as $ov ) {
				if ( $occ['start'] < $ov['end'] && $ov['start'] < $occ['end'] ) {
					continue 2; // Overridden.
				}
			}
			$result[] = $occ;
		}
		foreach ( $overrides as $ov ) {
			if ( $ov['program_id'] > 0 ) {
				$result[] = $ov;
			}
		}

		$result = array_values(
			array_filter(
				$result,
				static function ( $o ) use ( $from_ts, $to_ts ) {
					return $o['start'] < $to_ts && $o['end'] > $from_ts;
				}
			)
		);
		usort(
			$result,
			static function ( $a, $b ) {
				return $a['start'] <=> $b['start'] ?: $a['slot_id'] <=> $b['slot_id'];
			}
		);
		return $result;
	}

	/**
	 * Occurrences that START on a given local date.
	 */
	public function occurrences_on( string $date ): array {
		$day = new DateTimeImmutable( $date . ' 00:00:00', $this->tz );
		$beg = $day->getTimestamp();
		$end = $day->modify( '+1 day' )->getTimestamp();
		return array_values(
			array_filter(
				$this->occurrences_between( $beg, $end ),
				static function ( $o ) use ( $beg, $end ) {
					return $o['start'] >= $beg && $o['start'] < $end;
				}
			)
		);
	}

	/**
	 * The week (Monday..Sunday) containing $date: [ 'Y-m-d' => occurrences[] ].
	 */
	public function week_of( string $date ): array {
		$day    = new DateTimeImmutable( $date . ' 00:00:00', $this->tz );
		$monday = $day->modify( '-' . ( (int) $day->format( 'N' ) - 1 ) . ' days' );
		$week   = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$d                          = $monday->modify( "+{$i} days" )->format( 'Y-m-d' );
			$week[ $d ]                 = $this->occurrences_on( $d );
		}
		return $week;
	}

	/**
	 * Current and next scheduled occurrence at $now (UTC timestamp).
	 *
	 * @return array{current:?array,next:?array}
	 */
	public function current_and_next( int $now ): array {
		$list    = $this->occurrences_between( $now - DAY_IN_SECONDS_ENGINE, $now + 8 * DAY_IN_SECONDS_ENGINE );
		$current = null;
		$next    = null;
		foreach ( $list as $occ ) {
			if ( null === $current && $occ['start'] <= $now && $now < $occ['end'] ) {
				$current = $occ;
				continue;
			}
			if ( $occ['start'] > $now ) {
				$next = $occ;
				break;
			}
		}
		return array(
			'current' => $current,
			'next'    => $next,
		);
	}

	/**
	 * Slots in $slots that conflict with $candidate (same kind only: overrides are
	 * allowed to sit on top of recurring slots, that is their purpose).
	 *
	 * @return int[] Conflicting slot IDs.
	 */
	public static function conflicts( array $candidate, array $slots ): array {
		$c = self::normalize( $candidate );
		if ( null === $c || ! $c['active'] ) {
			return array();
		}
		$ids = array();
		foreach ( $slots as $other ) {
			$o = self::normalize( $other );
			if ( null === $o || ! $o['active'] || $o['id'] === $c['id'] || $o['type'] !== $c['type'] ) {
				continue;
			}
			if ( 'override' === $c['type'] ) {
				if ( self::windows_overlap( self::day_index( $c['date'] ), $c, self::day_index( $o['date'] ), $o ) ) {
					$ids[] = $o['id'];
				}
				continue;
			}
			if ( ! self::ranges_intersect( $c['from'], $c['until'], $o['from'], $o['until'] ) ) {
				continue;
			}
			// Compare on a weekly circle: place both in a 3-week window to catch wrap-around.
			foreach ( array( -7, 0, 7 ) as $shift ) {
				if ( self::windows_overlap( $c['weekday'], $c, $o['weekday'] + $shift, $o ) ) {
					$ids[] = $o['id'];
					break;
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	private static function day_index( string $date ): int {
		return intdiv( (int) ( new DateTimeImmutable( $date . ' 00:00:00', new DateTimeZone( 'UTC' ) ) )->getTimestamp(), 86400 );
	}

	private static function windows_overlap( int $day_a, array $a, int $day_b, array $b ): bool {
		$a_start = $day_a * 1440 + $a['start'];
		$a_end   = $day_a * 1440 + ( $a['end'] > $a['start'] ? $a['end'] : $a['end'] + 1440 );
		$b_start = $day_b * 1440 + $b['start'];
		$b_end   = $day_b * 1440 + ( $b['end'] > $b['start'] ? $b['end'] : $b['end'] + 1440 );
		return $a_start < $b_end && $b_start < $a_end;
	}

	private static function ranges_intersect( string $a_from, string $a_until, string $b_from, string $b_until ): bool {
		$a_from  = '' === $a_from ? '0000-01-01' : $a_from;
		$b_from  = '' === $b_from ? '0000-01-01' : $b_from;
		$a_until = '' === $a_until ? '9999-12-31' : $a_until;
		$b_until = '' === $b_until ? '9999-12-31' : $b_until;
		return $a_from <= $b_until && $b_from <= $a_until;
	}

	private function occurrence( array $slot, DateTimeImmutable $day ): array {
		$start = $day->setTime( intdiv( $slot['start'], 60 ), $slot['start'] % 60 );
		$end   = $day->setTime( intdiv( $slot['end'], 60 ), $slot['end'] % 60 );
		if ( $slot['end'] <= $slot['start'] ) {
			$end = $end->modify( '+1 day' );
		}
		return array(
			'slot_id'    => $slot['id'],
			'type'       => $slot['type'],
			'program_id' => $slot['program_id'],
			'start'      => $start->getTimestamp(),
			'end'        => $end->getTimestamp(),
			'local_date' => $day->format( 'Y-m-d' ),
		);
	}
}

if ( ! defined( 'DAY_IN_SECONDS_ENGINE' ) ) {
	define( 'DAY_IN_SECONDS_ENGINE', 86400 );
}
