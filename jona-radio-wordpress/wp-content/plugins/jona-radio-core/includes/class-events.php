<?php
/**
 * Events: upcoming list, automatic archive, calendar and display status.
 *
 * Meta: _jona_start (UTC ts), _jona_end (UTC ts, optional) and _jona_until, the
 * effective end used for queries (end, or the end of the start day if no end).
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Events {

	const PER_PAGE = 9;

	public static function boot() {
		add_action( 'jona_fields_saved', array( __CLASS__, 'sync_until' ), 10, 3 );
		add_action( 'pre_get_posts', array( __CLASS__, 'archive_query' ) );
		add_filter( 'manage_jona_event_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_jona_event_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function sync_until( int $post_id, WP_Post $post, array $values ) {
		if ( 'jona_event' !== $post->post_type ) {
			return;
		}
		$start = (int) $values['start'];
		$end   = (int) $values['end'];
		if ( ! $start ) {
			delete_post_meta( $post_id, '_jona_until' );
			return;
		}
		if ( ! $end ) {
			$tz  = new DateTimeZone( Jona_Settings::timezone() );
			$end = ( new DateTimeImmutable( '@' . $start ) )->setTimezone( $tz )->setTime( 23, 59, 59 )->getTimestamp();
		}
		update_post_meta( $post_id, '_jona_until', $end );
	}

	/** Upcoming or past query args. */
	public static function query_args( string $scope = 'upcoming', array $extra = array() ): array {
		$now  = time();
		$past = 'past' === $scope;
		return array_merge(
			array(
				'post_type'      => 'jona_event',
				'post_status'    => 'publish',
				'posts_per_page' => self::PER_PAGE,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'until' => array(
						'key'     => '_jona_until',
						'value'   => $now,
						'compare' => $past ? '<' : '>=',
						'type'    => 'NUMERIC',
					),
					'start' => array(
						'key'  => '_jona_start',
						'type' => 'NUMERIC',
					),
				),
				'orderby'        => array( 'start' => $past ? 'DESC' : 'ASC' ),
			),
			$extra
		);
	}

	/** Main query on /evenements/ (upcoming) and /evenements/archives/ (past). */
	public static function archive_query( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'jona_event' ) || $q->is_tax( 'jona_event_cat' ) ) {
			$scope = 'past' === $q->get( 'jona_scope' ) ? 'past' : 'upcoming';
			$view  = isset( $_GET['vue'] ) && 'calendrier' === $_GET['vue']; // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
			if ( $view && 'upcoming' === $scope ) {
				// Calendar view renders its own month query; keep the main query light.
				$q->set( 'posts_per_page', 1 );
			}
			foreach ( self::query_args( $scope ) as $k => $v ) {
				if ( 'post_type' === $k && $q->is_tax() ) {
					continue;
				}
				if ( 'posts_per_page' === $k && $view ) {
					continue;
				}
				$q->set( $k, $v );
			}
		}
		if ( $q->is_post_type_archive( 'jona_program' ) || $q->is_tax( 'jona_program_cat' ) ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 60 );
		}
		if ( $q->is_post_type_archive( 'jona_teaching' ) || $q->is_tax( 'jona_teaching_cat' ) ) {
			$q->set( 'posts_per_page', 12 );
			$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( '' !== $search ) {
				$q->set( 's', mb_substr( $search, 0, 100 ) );
			}
		}
	}

	/**
	 * Display status: scheduled | postponed | cancelled | completed.
	 */
	public static function status( int $post_id ): string {
		$status = (string) Jona_Fields::get( $post_id, 'event_status' );
		$status = in_array( $status, array( 'scheduled', 'postponed', 'cancelled' ), true ) ? $status : 'scheduled';
		$until  = (int) get_post_meta( $post_id, '_jona_until', true );
		if ( 'scheduled' === $status && $until && $until < time() ) {
			return 'completed';
		}
		return $status;
	}

	public static function status_label( string $status ): string {
		$labels = array(
			'scheduled' => __( 'Prévu', 'jona-radio' ),
			'postponed' => __( 'Reporté', 'jona-radio' ),
			'cancelled' => __( 'Annulé', 'jona-radio' ),
			'completed' => __( 'Terminé', 'jona-radio' ),
		);
		return $labels[ $status ] ?? $labels['scheduled'];
	}

	/** Event fields as one array (templates and API). */
	public static function data( WP_Post $post ): array {
		$start = (int) Jona_Fields::get( $post->ID, 'start' );
		$end   = (int) Jona_Fields::get( $post->ID, 'end' );
		$terms = get_the_terms( $post, 'jona_event_cat' );
		$status = self::status( $post->ID );
		return array(
			'id'               => $post->ID,
			'title'            => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'slug'             => $post->post_name,
			'url'              => get_permalink( $post ),
			'excerpt'          => html_entity_decode( wp_strip_all_tags( get_the_excerpt( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'start'            => $start ? gmdate( 'c', $start ) : null,
			'end'              => $end ? gmdate( 'c', $end ) : null,
			'start_ts'         => $start,
			'end_ts'           => $end,
			'location'         => (string) Jona_Fields::get( $post->ID, 'location' ),
			'organizer'        => (string) Jona_Fields::get( $post->ID, 'organizer' ),
			'registration_url' => (string) Jona_Fields::get( $post->ID, 'registration_url' ),
			'status'           => $status,
			'status_label'     => self::status_label( $status ),
			'image'            => Jona_Settings::image( (int) get_post_thumbnail_id( $post ), 'large' ),
			'categories'       => is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array(),
		);
	}

	/**
	 * Events overlapping a local month, grouped by local day: [ 'Y-m-d' => WP_Post[] ].
	 */
	public static function month( int $year, int $month ): array {
		$tz    = new DateTimeZone( Jona_Settings::timezone() );
		$first = new DateTimeImmutable( sprintf( '%04d-%02d-01 00:00:00', $year, $month ), $tz );
		$next  = $first->modify( 'first day of next month' );
		$posts = get_posts(
			array(
				'post_type'      => 'jona_event',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'start' => array(
						'key'     => '_jona_start',
						'value'   => $next->getTimestamp(),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_jona_until',
						'value'   => $first->getTimestamp(),
						'compare' => '>=',
						'type'    => 'NUMERIC',
					),
				),
				'orderby'        => array( 'start' => 'ASC' ),
			)
		);
		$days = array();
		foreach ( $posts as $p ) {
			$start = (int) Jona_Fields::get( $p->ID, 'start' );
			$until = (int) get_post_meta( $p->ID, '_jona_until', true );
			$day   = ( new DateTimeImmutable( '@' . max( $start, $first->getTimestamp() ) ) )->setTimezone( $tz )->setTime( 0, 0 );
			$last  = ( new DateTimeImmutable( '@' . min( $until, $next->getTimestamp() - 1 ) ) )->setTimezone( $tz );
			for ( $i = 0; $day <= $last && $i < 31; $i++, $day = $day->modify( '+1 day' ) ) {
				$days[ $day->format( 'Y-m-d' ) ][] = $p;
			}
		}
		return $days;
	}

	/** "samedi 12 décembre 2026 · 18:00 – 21:00" in the station timezone. */
	public static function format_range( int $start, int $end = 0 ): string {
		if ( ! $start ) {
			return '';
		}
		$out = jona_date( $start, 'full' ) . ' · ' . jona_date( $start, 'time' );
		if ( $end ) {
			$same_day = jona_date( $start, 'iso' ) === jona_date( $end, 'iso' );
			$out     .= ' – ' . ( $same_day ? jona_date( $end, 'time' ) : jona_date( $end, 'full' ) . ' · ' . jona_date( $end, 'time' ) );
		}
		return $out;
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['jona_start']  = __( 'Date', 'jona-radio' );
				$new['jona_status'] = __( 'Statut', 'jona-radio' );
			}
		}
		unset( $new['date'] );
		return $new;
	}

	public static function column( $col, $post_id ) {
		if ( 'jona_start' === $col ) {
			echo esc_html( self::format_range( (int) Jona_Fields::get( (int) $post_id, 'start' ), (int) Jona_Fields::get( (int) $post_id, 'end' ) ) );
		} elseif ( 'jona_status' === $col ) {
			echo esc_html( self::status_label( self::status( (int) $post_id ) ) );
		}
	}
}
