<?php
/**
 * Content types and taxonomies (handoff section 6).
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Post_Types {

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'schedule_title' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
	}

	/** Teaching categories required by the proposal (section 3.4). */
	public static function teaching_categories(): array {
		return array(
			'foi-chretienne'        => 'Foi chrétienne',
			'enseignement-biblique' => 'Enseignement biblique',
			'priere'                => 'Prière',
			'education'             => 'Éducation',
			'education-civique'     => 'Éducation civique',
			'culture'               => 'Culture',
			'societe'               => 'Société',
			'musique-chretienne'    => 'Musique chrétienne',
		);
	}

	public static function register() {
		if ( post_type_exists( 'jona_program' ) ) {
			return;
		}

		$common = array(
			'map_meta_cap'  => true,
			'show_in_rest'  => true, // Needed by the block editor; public REST shows published items only.
			'menu_position' => 25,
		);

		self::cpt(
			'jona_program',
			array( __( 'Programmes', 'jona-radio' ), __( 'Programme', 'jona-radio' ) ),
			array(
				'public'       => true,
				'has_archive'  => 'programmes',
				'rewrite'      => array(
					'slug'       => 'programmes',
					'with_front' => false,
				),
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'show_in_menu' => 'jona-radio',
				'menu_icon'    => 'dashicons-microphone',
			) + $common
		);

		self::cpt(
			'jona_presenter',
			array( __( 'Présentateurs', 'jona-radio' ), __( 'Présentateur', 'jona-radio' ) ),
			array(
				'public'             => true,
				'publicly_queryable' => true,
				'has_archive'        => false,
				'rewrite'            => array(
					'slug'       => 'equipe',
					'with_front' => false,
				),
				'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions' ),
				'show_in_menu'       => 'jona-radio',
			) + $common
		);

		self::cpt(
			'jona_schedule',
			array( __( 'Grille (créneaux)', 'jona-radio' ), __( 'Créneau', 'jona-radio' ) ),
			array(
				'public'              => false,
				'show_ui'             => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'supports'            => array( 'revisions' ),
				'show_in_menu'        => 'jona-radio',
			) + array_merge( $common, array( 'show_in_rest' => false ) )
		);

		self::cpt(
			'jona_teaching',
			array( __( 'Enseignements', 'jona-radio' ), __( 'Enseignement', 'jona-radio' ) ),
			array(
				'public'      => true,
				'has_archive' => 'enseignements',
				'rewrite'     => array(
					'slug'       => 'enseignements',
					'with_front' => false,
				),
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ),
				'menu_icon'   => 'dashicons-book-alt',
			) + $common
		);

		self::cpt(
			'jona_event',
			array( __( 'Événements', 'jona-radio' ), __( 'Événement', 'jona-radio' ) ),
			array(
				'public'      => true,
				'has_archive' => 'evenements',
				'rewrite'     => array(
					'slug'       => 'evenements',
					'with_front' => false,
				),
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'menu_icon'   => 'dashicons-calendar-alt',
			) + $common
		);

		if ( Jona_Settings::get( 'replay_enabled' ) ) {
			self::cpt(
				'jona_episode',
				array( __( 'Rediffusions', 'jona-radio' ), __( 'Épisode', 'jona-radio' ) ),
				array(
					'public'       => true,
					'has_archive'  => 'rediffusions',
					'rewrite'      => array(
						'slug'       => 'rediffusions',
						'with_front' => false,
					),
					'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
					'show_in_menu' => 'jona-radio',
				) + $common
			);
		}

		self::taxonomy( 'jona_program_cat', 'jona_program', __( 'Catégories de programmes', 'jona-radio' ), __( 'Catégorie', 'jona-radio' ), 'programmes/categorie' );
		self::taxonomy( 'jona_teaching_cat', 'jona_teaching', __( 'Catégories d’enseignements', 'jona-radio' ), __( 'Catégorie', 'jona-radio' ), 'enseignements/categorie' );
		self::taxonomy( 'jona_event_cat', 'jona_event', __( 'Catégories d’événements', 'jona-radio' ), __( 'Catégorie', 'jona-radio' ), 'evenements/categorie' );

		self::register_meta();
	}

	private static function cpt( string $type, array $names, array $args ) {
		$plural = Jona_Roles::TYPES[ $type ];
		register_post_type(
			$type,
			array_merge(
				array(
					'labels'          => self::labels( $names[0], $names[1] ),
					'capability_type' => array( $type, $plural ),
					'capabilities'    => array( 'create_posts' => 'edit_' . $plural ),
				),
				$args
			)
		);
	}

	private static function taxonomy( string $tax, string $type, string $plural, string $singular, string $slug ) {
		register_taxonomy(
			$tax,
			$type,
			array(
				'labels'            => array(
					'name'          => $plural,
					'singular_name' => $singular,
					'menu_name'     => __( 'Catégories', 'jona-radio' ),
					'all_items'     => __( 'Toutes les catégories', 'jona-radio' ),
					'edit_item'     => __( 'Modifier la catégorie', 'jona-radio' ),
					'add_new_item'  => __( 'Ajouter une catégorie', 'jona-radio' ),
					'search_items'  => __( 'Rechercher', 'jona-radio' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => $slug,
					'with_front' => false,
				),
				'capabilities'      => array(
					'manage_terms' => 'manage_' . $type . '_terms',
					'edit_terms'   => 'manage_' . $type . '_terms',
					'delete_terms' => 'manage_' . $type . '_terms',
					'assign_terms' => 'edit_' . Jona_Roles::TYPES[ $type ],
				),
			)
		);
	}

	private static function labels( string $plural, string $singular ): array {
		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'menu_name'          => $plural,
			'all_items'          => $plural,
			/* translators: %s singular content name */
			'add_new_item'       => sprintf( __( 'Ajouter : %s', 'jona-radio' ), $singular ),
			'add_new'            => __( 'Ajouter', 'jona-radio' ),
			/* translators: %s singular content name */
			'edit_item'          => sprintf( __( 'Modifier : %s', 'jona-radio' ), $singular ),
			'view_item'          => __( 'Voir', 'jona-radio' ),
			'search_items'       => __( 'Rechercher', 'jona-radio' ),
			'not_found'          => __( 'Aucun élément.', 'jona-radio' ),
			'not_found_in_trash' => __( 'Aucun élément dans la corbeille.', 'jona-radio' ),
			'featured_image'     => __( 'Image mise en avant', 'jona-radio' ),
			'set_featured_image' => __( 'Définir l’image', 'jona-radio' ),
		);
	}

	/** Registers every meta field so WordPress knows its type and who may edit it. */
	private static function register_meta() {
		foreach ( array_keys( Jona_Roles::TYPES ) as $type ) {
			if ( ! post_type_exists( $type ) ) {
				continue;
			}
			$plural = Jona_Roles::TYPES[ $type ];
			foreach ( Jona_Fields::for_type( $type ) as $key => $def ) {
				$is_array = in_array( $def['type'], array( 'posts', 'gallery' ), true );
				$is_int   = in_array( $def['type'], array( 'number', 'checkbox', 'post', 'datetime' ), true );
				register_post_meta(
					$type,
					Jona_Fields::meta_key( $key ),
					array(
						'single'        => true,
						'type'          => $is_array ? 'array' : ( $is_int ? 'integer' : 'string' ),
						'show_in_rest'  => false,
						'auth_callback' => static function ( $allowed, $meta_key, $post_id ) use ( $plural ) {
							return current_user_can( 'edit_post', $post_id ) && current_user_can( 'edit_' . $plural );
						},
					)
				);
			}
		}
	}

	public static function seed_terms() {
		foreach ( self::teaching_categories() as $slug => $name ) {
			if ( ! term_exists( $slug, 'jona_teaching_cat' ) ) {
				wp_insert_term( $name, 'jona_teaching_cat', array( 'slug' => $slug ) );
			}
		}
	}

	/** Schedule slots get a readable title generated from their fields. */
	public static function schedule_title( $data, $postarr ) {
		if ( 'jona_schedule' !== $data['post_type'] || empty( $postarr['jona_fields'] ) || ! is_array( $postarr['jona_fields'] ) ) {
			return $data;
		}
		$f     = wp_unslash( $postarr['jona_fields'] );
		$days  = Jona_Fields::weekdays();
		$prog  = absint( $f['program_id'] ?? 0 );
		$name  = $prog ? get_the_title( $prog ) : __( 'Annulation', 'jona-radio' );
		$when  = ( $f['slot_type'] ?? '' ) === 'override'
			? sanitize_text_field( $f['date'] ?? '' )
			: ( $days[ absint( $f['weekday'] ?? 0 ) ] ?? '' );
		$range = sanitize_text_field( ( $f['start'] ?? '' ) . '–' . ( $f['end'] ?? '' ) );

		$data['post_title'] = wp_strip_all_tags( trim( "{$name} · {$when} {$range}" ) );
		return $data;
	}

	public static function title_placeholder( $text, $post ) {
		$map = array(
			'jona_presenter' => __( 'Nom complet', 'jona-radio' ),
			'jona_program'   => __( 'Nom du programme', 'jona-radio' ),
			'jona_event'     => __( 'Nom de l’événement', 'jona-radio' ),
			'jona_teaching'  => __( 'Titre de l’enseignement', 'jona-radio' ),
		);
		return $map[ $post->post_type ] ?? $text;
	}
}
