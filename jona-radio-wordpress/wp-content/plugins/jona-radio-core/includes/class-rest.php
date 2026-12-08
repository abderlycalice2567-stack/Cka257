<?php
/**
 * Public read-only API: /wp-json/jona/v1/ (handoff section 7).
 *
 * Success:  { "data": ..., "meta": { ... } }       (collections add meta.pagination)
 * Error:    { "code": "...", "message": "...", "data": { "status": 4xx } }  (WordPress standard)
 * Published content only; no drafts, private submissions or secrets.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Rest {

	const NS          = 'jona/v1';
	const MAX_PER_PAGE = 50;

	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'cache_headers' ), 10, 3 );
	}

	public static function routes() {
		$public = '__return_true';
		$paging = array(
			'page'     => array(
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
				'maximum' => 1000,
			),
			'per_page' => array(
				'type'    => 'integer',
				'default' => 12,
				'minimum' => 1,
				'maximum' => self::MAX_PER_PAGE,
			),
		);
		$category = array(
			'type'              => 'string',
			'pattern'           => '^[a-z0-9-]{1,80}$',
			'sanitize_callback' => 'sanitize_title',
		);
		$search   = array(
			'type'              => 'string',
			'maxLength'         => 100,
			'sanitize_callback' => 'sanitize_text_field',
		);

		register_rest_route( self::NS, '/station', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'station' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/live', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'live' ), 'permission_callback' => $public ) );
		register_rest_route(
			self::NS,
			'/schedule',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'schedule' ),
				'permission_callback' => $public,
				'args'                => array(
					'date' => array(
						'type'    => 'string',
						'pattern' => '^\d{4}-\d{2}-\d{2}$',
					),
				),
			)
		);
		register_rest_route( self::NS, '/schedule/current', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'schedule_current' ), 'permission_callback' => $public ) );
		register_rest_route(
			self::NS,
			'/programs',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'programs' ),
				'permission_callback' => $public,
				'args'                => $paging + array(
					'category' => $category,
					'search'   => $search,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/teachings',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'teachings' ),
				'permission_callback' => $public,
				'args'                => $paging + array(
					'category' => $category,
					'search'   => $search,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/events',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'events' ),
				'permission_callback' => $public,
				'args'                => $paging + array(
					'category' => $category,
					'scope'    => array(
						'type'    => 'string',
						'enum'    => array( 'upcoming', 'past' ),
						'default' => 'upcoming',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => $public,
				'args'                => $paging + array(
					'q'    => array_merge( $search, array( 'required' => true, 'minLength' => 2 ) ),
					'type' => array(
						'type' => 'string',
						'enum' => array( 'all', 'program', 'teaching', 'event', 'page' ),
						'default' => 'all',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/episodes',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'episodes' ),
				'permission_callback' => $public,
				'args'                => $paging + array(
					'program' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
			)
		);
	}

	/* ------------------------------------------------------------ endpoints */

	public static function station() {
		return self::ok( Jona_Settings::public_data() );
	}

	public static function live() {
		$status = Jona_Live::status();
		$sched  = Jona_Schedule::current_and_next();
		return self::ok(
			array(
				'status'       => $status['status'],
				'stream'       => array(
					'url'        => (string) Jona_Settings::get( 'stream_url' ),
					'configured' => $status['stream_configured'],
				),
				'now_playing'  => $status['now_playing'],
				'source'       => $status['source'],
				'scheduled'    => array(
					'current' => $sched['current'],
					'next'    => $sched['next'],
					'note'    => __( 'Programme prévu selon la grille, non confirmé par le flux.', 'jona-radio' ),
				),
				'last_updated' => $status['last_updated'],
			),
			array( 'cache_ttl' => Jona_Live::TTL_OK )
		);
	}

	public static function schedule( WP_REST_Request $req ) {
		$tz   = new DateTimeZone( Jona_Settings::timezone() );
		$date = (string) $req->get_param( 'date' );
		if ( '' === $date ) {
			$date = wp_date( 'Y-m-d', null, $tz );
		} elseif ( null === Jona_Schedule_Engine::parse_date( $date ) ) {
			return new WP_Error( 'jona_invalid_date', __( 'Date invalide.', 'jona-radio' ), array( 'status' => 400 ) );
		}
		return self::ok(
			Jona_Schedule::week( $date ),
			array(
				'timezone' => Jona_Settings::timezone(),
				'week_of'  => $date,
			)
		);
	}

	public static function schedule_current() {
		$cn = Jona_Schedule::current_and_next();
		return self::ok(
			$cn,
			array(
				'timezone' => Jona_Settings::timezone(),
				'now'      => gmdate( 'c' ),
				'note'     => __( 'Programme prévu selon la grille, non confirmé par le flux.', 'jona-radio' ),
			)
		);
	}

	public static function programs( WP_REST_Request $req ) {
		$args = self::list_args( 'jona_program', $req, array( 'orderby' => 'title', 'order' => 'ASC' ) );
		self::tax_filter( $args, 'jona_program_cat', $req );
		return self::collection( new WP_Query( $args ), array( __CLASS__, 'program_item' ), $req );
	}

	public static function teachings( WP_REST_Request $req ) {
		$args = self::list_args( 'jona_teaching', $req );
		self::tax_filter( $args, 'jona_teaching_cat', $req );
		return self::collection( new WP_Query( $args ), array( __CLASS__, 'teaching_item' ), $req );
	}

	public static function events( WP_REST_Request $req ) {
		$args = Jona_Events::query_args( (string) $req->get_param( 'scope' ), self::paging( $req ) );
		self::tax_filter( $args, 'jona_event_cat', $req );
		return self::collection( new WP_Query( $args ), array( __CLASS__, 'event_item' ), $req );
	}

	public static function search( WP_REST_Request $req ) {
		$map   = array(
			'program'  => 'jona_program',
			'teaching' => 'jona_teaching',
			'event'    => 'jona_event',
			'page'     => 'page',
		);
		$type  = (string) $req->get_param( 'type' );
		$types = 'all' === $type ? array_values( $map ) : array( $map[ $type ] );
		$args  = array_merge(
			array(
				'post_type'   => $types,
				'post_status' => 'publish',
				's'           => (string) $req->get_param( 'q' ),
			),
			self::paging( $req )
		);
		return self::collection( new WP_Query( $args ), array( __CLASS__, 'search_item' ), $req );
	}

	public static function episodes( WP_REST_Request $req ) {
		if ( ! Jona_Settings::get( 'replay_enabled' ) || ! post_type_exists( 'jona_episode' ) ) {
			return new WP_Error( 'jona_replay_disabled', __( 'La bibliothèque de rediffusions n’est pas activée.', 'jona-radio' ), array( 'status' => 404 ) );
		}
		$args = self::list_args( 'jona_episode', $req );
		if ( $req->get_param( 'program' ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'   => '_jona_program_id',
					'value' => (int) $req->get_param( 'program' ),
					'type'  => 'NUMERIC',
				),
			);
		}
		return self::collection( new WP_Query( $args ), array( __CLASS__, 'episode_item' ), $req );
	}

	/* -------------------------------------------------------------- shaping */

	public static function program_item( WP_Post $p ): array {
		return Jona_Schedule::program_summary( $p ) + array(
			'excerpt'  => self::excerpt( $p ),
			'duration' => (int) Jona_Fields::get( $p->ID, 'duration' ) ?: null,
			'slots'    => Jona_Schedule::program_slots( $p->ID ),
		);
	}

	public static function teaching_item( WP_Post $p ): array {
		$terms = get_the_terms( $p, 'jona_teaching_cat' );
		return array(
			'id'         => $p->ID,
			'title'      => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'slug'       => $p->post_name,
			'url'        => get_permalink( $p ),
			'excerpt'    => self::excerpt( $p ),
			'author'     => jona_teaching_author( $p ),
			'date'       => get_post_time( 'c', true, $p ),
			'image'      => Jona_Settings::image( (int) get_post_thumbnail_id( $p ), 'medium_large' ),
			'categories' => is_array( $terms ) ? array_map(
				static function ( $t ) {
					return array(
						'name' => $t->name,
						'slug' => $t->slug,
					);
				},
				$terms
			) : array(),
			'audio_url'  => (string) Jona_Fields::get( $p->ID, 'audio_url' ) ?: null,
			'video_url'  => (string) Jona_Fields::get( $p->ID, 'video_url' ) ?: null,
		);
	}

	public static function event_item( WP_Post $p ): array {
		return Jona_Events::data( $p );
	}

	public static function episode_item( WP_Post $p ): array {
		$program = (int) Jona_Fields::get( $p->ID, 'program_id' );
		return array(
			'id'        => $p->ID,
			'title'     => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'url'       => get_permalink( $p ),
			'excerpt'   => self::excerpt( $p ),
			'program'   => $program && 'publish' === get_post_status( $program ) ? array(
				'id'    => $program,
				'title' => html_entity_decode( get_the_title( $program ), ENT_QUOTES, 'UTF-8' ),
			) : null,
			'audio_url' => (string) Jona_Fields::get( $p->ID, 'audio_url' ),
			'duration'  => (int) Jona_Fields::get( $p->ID, 'duration' ) ?: null,
			'date'      => get_post_time( 'c', true, $p ),
			'artwork'   => Jona_Settings::image( (int) get_post_thumbnail_id( $p ), 'medium' ),
		);
	}

	public static function search_item( WP_Post $p ): array {
		$types = array(
			'jona_program'  => 'program',
			'jona_teaching' => 'teaching',
			'jona_event'    => 'event',
			'page'          => 'page',
		);
		return array(
			'id'      => $p->ID,
			'type'    => $types[ $p->post_type ] ?? $p->post_type,
			'title'   => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'url'     => get_permalink( $p ),
			'excerpt' => self::excerpt( $p ),
		);
	}

	/* -------------------------------------------------------------- helpers */

	private static function excerpt( WP_Post $p ): string {
		return html_entity_decode( wp_strip_all_tags( get_the_excerpt( $p ) ), ENT_QUOTES, 'UTF-8' );
	}

	private static function paging( WP_REST_Request $req ): array {
		return array(
			'posts_per_page' => min( self::MAX_PER_PAGE, max( 1, (int) $req->get_param( 'per_page' ) ) ),
			'paged'          => max( 1, (int) $req->get_param( 'page' ) ),
		);
	}

	private static function list_args( string $type, WP_REST_Request $req, array $extra = array() ): array {
		$args = array_merge(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
			),
			self::paging( $req ),
			$extra
		);
		$search = (string) $req->get_param( 'search' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		return $args;
	}

	private static function tax_filter( array &$args, string $taxonomy, WP_REST_Request $req ) {
		$cat = (string) $req->get_param( 'category' );
		if ( '' === $cat ) {
			return;
		}
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $cat,
			),
		);
	}

	private static function collection( WP_Query $q, callable $shape, WP_REST_Request $req ) {
		$page     = max( 1, (int) $req->get_param( 'page' ) );
		$per_page = (int) $q->get( 'posts_per_page' );
		$total    = (int) $q->found_posts;
		$pages    = $per_page > 0 ? (int) ceil( $total / $per_page ) : 1;
		if ( $page > 1 && $page > $pages ) {
			return new WP_Error( 'jona_page_out_of_range', __( 'Page hors limites.', 'jona-radio' ), array( 'status' => 400 ) );
		}
		$response = self::ok(
			array_map( $shape, $q->posts ),
			array(
				'pagination' => array(
					'page'        => $page,
					'per_page'    => $per_page,
					'total'       => $total,
					'total_pages' => $pages,
				),
			)
		);
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) $pages );
		return $response;
	}

	private static function ok( $data, array $meta = array() ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'data' => $data,
				'meta' => (object) $meta,
			),
			200
		);
	}

	/** Short public caching for our namespace; live data is the shortest. */
	public static function cache_headers( $response, $server, $request ) {
		if ( ! $response instanceof WP_REST_Response || 0 !== strpos( $request->get_route(), '/' . self::NS ) ) {
			return $response;
		}
		if ( $response->get_status() >= 400 || is_user_logged_in() ) {
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		}
		$ttl = in_array( $request->get_route(), array( '/' . self::NS . '/live', '/' . self::NS . '/schedule/current' ), true ) ? 15 : 120;
		$response->header( 'Cache-Control', 'public, max-age=' . $ttl );
		return $response;
	}
}
