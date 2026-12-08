<?php
/**
 * WordPress side of the programme schedule: loads slots, rejects overlaps, and
 * shapes occurrences for templates and the API.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Schedule {

	const CACHE_KEY = 'jona_schedule_slots';

	/** @var Jona_Schedule_Engine|null */
	private static $engine = null;

	public static function boot() {
		add_filter( 'jona_validate_post', array( __CLASS__, 'validate_overlap' ), 10, 4 );
		add_action( 'save_post_jona_schedule', array( __CLASS__, 'flush' ) );
		add_action( 'jona_fields_saved', array( __CLASS__, 'flush' ) );
		add_action( 'save_post_jona_program', array( __CLASS__, 'flush' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush' ) );
		add_action( 'trashed_post', array( __CLASS__, 'flush' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'flush' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'flush_on_status' ), 10, 3 );
		add_action( 'update_option_' . Jona_Settings::OPTION, array( __CLASS__, 'flush' ) );
		add_filter( 'manage_jona_schedule_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_jona_schedule_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function flush() {
		delete_transient( self::CACHE_KEY );
		self::$engine = null;
	}

	public static function flush_on_status( $new, $old, $post ) {
		if ( $post instanceof WP_Post && in_array( $post->post_type, array( 'jona_schedule', 'jona_program' ), true ) && $new !== $old ) {
			self::flush();
		}
	}

	/**
	 * Every published slot as an engine array. Slots whose programme is not
	 * published are left out so the public site never links to a draft.
	 *
	 * @param bool $include_drafts Include unpublished slots (for validation).
	 */
	public static function slots( bool $include_drafts = false ): array {
		if ( ! $include_drafts ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}
		$ids   = get_posts(
			array(
				'post_type'      => 'jona_schedule',
				'post_status'    => $include_drafts ? array( 'publish', 'draft', 'pending', 'future' ) : 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$slots = array();
		foreach ( $ids as $id ) {
			$slot = self::slot_from_post( (int) $id );
			if ( ! $include_drafts && $slot['program_id'] && 'publish' !== get_post_status( $slot['program_id'] ) ) {
				continue;
			}
			$slots[] = $slot;
		}
		if ( ! $include_drafts ) {
			set_transient( self::CACHE_KEY, $slots, HOUR_IN_SECONDS );
		}
		return $slots;
	}

	public static function slot_from_post( int $id, array $override_values = array() ): array {
		$get = static function ( $key ) use ( $id, $override_values ) {
			return array_key_exists( $key, $override_values ) ? $override_values[ $key ] : Jona_Fields::get( $id, $key );
		};
		return array(
			'id'         => $id,
			'type'       => 'override' === $get( 'slot_type' ) ? 'override' : 'recurring',
			'program_id' => (int) $get( 'program_id' ),
			'weekday'    => (int) $get( 'weekday' ),
			'date'       => (string) $get( 'date' ),
			'start'      => (string) $get( 'start' ),
			'end'        => (string) $get( 'end' ),
			'from'       => (string) $get( 'from' ),
			'until'      => (string) $get( 'until' ),
			'active'     => (bool) $get( 'active' ),
		);
	}

	public static function engine(): Jona_Schedule_Engine {
		if ( null === self::$engine ) {
			self::$engine = new Jona_Schedule_Engine( self::slots(), Jona_Settings::timezone() );
		}
		return self::$engine;
	}

	/** Rejects a slot that overlaps another active slot of the same kind. */
	public static function validate_overlap( array $errors, int $post_id, WP_Post $post, array $values ): array {
		if ( 'jona_schedule' !== $post->post_type || $errors ) {
			return $errors;
		}
		$candidate = self::slot_from_post( $post_id, $values );
		if ( ! $candidate['active'] ) {
			return $errors;
		}
		$others = array_filter(
			self::slots( true ),
			static function ( $s ) use ( $post_id ) {
				return $s['id'] !== $post_id && 'publish' === get_post_status( $s['id'] );
			}
		);
		$conflicts = Jona_Schedule_Engine::conflicts( $candidate, $others );
		foreach ( $conflicts as $id ) {
			$errors[] = sprintf(
				/* translators: %s: conflicting slot title */
				__( 'Ce créneau chevauche « %s ». Modifiez les horaires ou créez une exception datée.', 'jona-radio' ),
				get_the_title( $id )
			);
		}
		return $errors;
	}

	/* -------------------------------------------------------------- shaping */

	/** Occurrence → public array (programme summary, ISO times in UTC and local). */
	public static function present( ?array $occ ): ?array {
		if ( null === $occ ) {
			return null;
		}
		$tz      = new DateTimeZone( Jona_Settings::timezone() );
		$program = get_post( $occ['program_id'] );
		$start   = ( new DateTimeImmutable( '@' . $occ['start'] ) )->setTimezone( $tz );
		$end     = ( new DateTimeImmutable( '@' . $occ['end'] ) )->setTimezone( $tz );
		return array(
			'program'    => $program ? self::program_summary( $program ) : null,
			'start'      => gmdate( 'c', $occ['start'] ),
			'end'        => gmdate( 'c', $occ['end'] ),
			'start_ts'   => $occ['start'],
			'end_ts'     => $occ['end'],
			'local'      => array(
				'date'  => $occ['local_date'],
				'start' => $start->format( 'H:i' ),
				'end'   => $end->format( 'H:i' ),
			),
			'is_override' => 'override' === $occ['type'],
			'source'     => 'schedule',
		);
	}

	public static function program_summary( WP_Post $program ): array {
		$terms = get_the_terms( $program, 'jona_program_cat' );
		return array(
			'id'         => $program->ID,
			'title'      => html_entity_decode( get_the_title( $program ), ENT_QUOTES, 'UTF-8' ),
			'slug'       => $program->post_name,
			'url'        => get_permalink( $program ),
			'image'      => Jona_Settings::image( (int) get_post_thumbnail_id( $program ), 'medium_large' ),
			'categories' => is_array( $terms ) ? array_map(
				static function ( $t ) {
					return array(
						'name' => $t->name,
						'slug' => $t->slug,
					);
				},
				$terms
			) : array(),
			'presenters' => array_map(
				static function ( $id ) {
					return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
				},
				array_filter(
					(array) Jona_Fields::get( $program->ID, 'presenter_ids' ),
					static function ( $id ) {
						return 'publish' === get_post_status( (int) $id );
					}
				)
			),
		);
	}

	public static function current_and_next( ?int $now = null ): array {
		$cn = self::engine()->current_and_next( $now ?? time() );
		return array(
			'current' => self::present( $cn['current'] ),
			'next'    => self::present( $cn['next'] ),
		);
	}

	/** Week (Mon..Sun) containing $date, shaped for output. */
	public static function week( string $date ): array {
		$days  = array();
		$names = Jona_Fields::weekdays();
		foreach ( self::engine()->week_of( $date ) as $d => $occs ) {
			$n      = (int) ( new DateTimeImmutable( $d ) )->format( 'N' );
			$days[] = array(
				'date'    => $d,
				'weekday' => $n,
				'label'   => $names[ $n ],
				'items'   => array_map( array( __CLASS__, 'present' ), $occs ),
			);
		}
		return $days;
	}

	/** Weekly recurring slots of one programme, for its detail page. */
	public static function program_slots( int $program_id ): array {
		$names = Jona_Fields::weekdays();
		$out   = array();
		$today = wp_date( 'Y-m-d', null, new DateTimeZone( Jona_Settings::timezone() ) );
		foreach ( self::slots() as $slot ) {
			$s = Jona_Schedule_Engine::normalize( $slot );
			if ( ! $s || ! $s['active'] || 'recurring' !== $s['type'] || $s['program_id'] !== $program_id ) {
				continue;
			}
			if ( '' !== $s['until'] && $s['until'] < $today ) {
				continue;
			}
			$out[] = array(
				'weekday' => $s['weekday'],
				'label'   => $names[ $s['weekday'] ],
				'start'   => Jona_Schedule_Engine::format_time( $s['start'] ),
				'end'     => Jona_Schedule_Engine::format_time( $s['end'] ),
				'from'    => $s['from'],
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return array( $a['weekday'], $a['start'] ) <=> array( $b['weekday'], $b['start'] );
			}
		);
		return $out;
	}

	/* ---------------------------------------------------------------- admin */

	public static function columns( $cols ) {
		return array(
			'cb'           => $cols['cb'] ?? '',
			'title'        => __( 'Créneau', 'jona-radio' ),
			'jona_type'    => __( 'Type', 'jona-radio' ),
			'jona_active'  => __( 'Actif', 'jona-radio' ),
			'jona_validity' => __( 'Validité', 'jona-radio' ),
			'date'         => $cols['date'] ?? __( 'Date', 'jona-radio' ),
		);
	}

	public static function column( $col, $post_id ) {
		$slot = self::slot_from_post( (int) $post_id );
		switch ( $col ) {
			case 'jona_type':
				echo esc_html( 'override' === $slot['type'] ? __( 'Exception', 'jona-radio' ) : __( 'Hebdomadaire', 'jona-radio' ) );
				break;
			case 'jona_active':
				echo $slot['active'] ? '✓' : '—';
				break;
			case 'jona_validity':
				if ( 'override' === $slot['type'] ) {
					echo esc_html( $slot['date'] );
				} else {
					echo esc_html( trim( ( $slot['from'] ? $slot['from'] : '…' ) . ' → ' . ( $slot['until'] ? $slot['until'] : '…' ) ) );
				}
				break;
		}
	}
}
