<?php
/**
 * SEO fallbacks (handoff section 11). When Rank Math or Yoast is active they own
 * titles, descriptions, social tags and general schema; this class then only adds
 * the radio-specific Event schema they do not produce for custom types.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_SEO {

	public static function boot() {
		add_filter( 'document_title_parts', array( __CLASS__, 'title_parts' ) );
		add_filter( 'document_title_separator', array( __CLASS__, 'separator' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
	}

	public static function has_seo_plugin(): bool {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' );
	}

	public static function separator() {
		return '|';
	}

	public static function home_title(): string {
		return Jona_Settings::get( 'name', 'Jona Radio' ) . ' | ' . Jona_Settings::get( 'genre', '' );
	}

	public static function home_description(): string {
		return 'Écoutez Jona Radio en direct et découvrez nos émissions chrétiennes, nos enseignements bibliques, nos programmes éducatifs et nos événements culturels.';
	}

	public static function title_parts( $parts ) {
		if ( self::has_seo_plugin() ) {
			return $parts;
		}
		if ( is_front_page() ) {
			return array( 'title' => self::home_title() );
		}
		if ( is_post_type_archive( 'jona_program' ) ) {
			$parts['title'] = __( 'Grille des programmes', 'jona-radio' );
		} elseif ( is_post_type_archive( 'jona_teaching' ) ) {
			$parts['title'] = __( 'Enseignements et messages', 'jona-radio' );
		} elseif ( is_post_type_archive( 'jona_event' ) ) {
			$parts['title'] = __( 'Événements', 'jona-radio' );
		}
		$parts['site'] = Jona_Settings::get( 'name', 'Jona Radio' );
		unset( $parts['tagline'] );
		return $parts;
	}

	private static function description(): string {
		if ( is_front_page() ) {
			return self::home_description();
		}
		if ( is_singular() ) {
			$post = get_queried_object();
			$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
			return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
		}
		$map = array(
			'jona_program'  => __( 'La grille hebdomadaire de Jona Radio : horaires, émissions et présentateurs.', 'jona-radio' ),
			'jona_teaching' => __( 'Enseignements bibliques, prière, éducation, culture et société : la bibliothèque de Jona Radio.', 'jona-radio' ),
			'jona_event'    => __( 'Les événements à venir de Jona Radio et les archives des rencontres passées.', 'jona-radio' ),
		);
		foreach ( $map as $type => $text ) {
			if ( is_post_type_archive( $type ) ) {
				return $text;
			}
		}
		if ( is_tax() ) {
			$term = get_queried_object();
			return $term && $term->description ? wp_strip_all_tags( $term->description ) : '';
		}
		return '';
	}

	public static function head() {
		$schemas = array();

		if ( ! self::has_seo_plugin() ) {
			$desc  = self::description();
			$title = wp_get_document_title();
			$url   = self::canonical();
			$image = self::social_image();
			if ( '' !== $desc ) {
				echo '<meta name="description" content="' . esc_attr( mb_substr( $desc, 0, 300 ) ) . '">' . "\n";
			}
			if ( $url && ! is_singular() ) {
				// Core prints rel=canonical for singular content already.
				echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			}
			$og = array(
				'og:locale'    => 'fr_FR',
				'og:site_name' => Jona_Settings::get( 'name', 'Jona Radio' ),
				'og:type'      => is_singular( array( 'jona_teaching', 'post' ) ) ? 'article' : 'website',
				'og:title'     => $title,
				'og:description' => $desc,
				'og:url'       => $url,
				'og:image'     => $image,
			);
			foreach ( $og as $prop => $value ) {
				if ( $value ) {
					echo '<meta property="' . esc_attr( $prop ) . '" content="' . esc_attr( $value ) . '">' . "\n";
				}
			}
			echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";

			if ( is_front_page() ) {
				$schemas[] = self::station_schema();
			}
			if ( is_singular( 'jona_teaching' ) ) {
				$schemas[] = self::article_schema( get_queried_object() );
			}
			$crumbs = self::breadcrumb_schema();
			if ( $crumbs ) {
				$schemas[] = $crumbs;
			}
		}
		if ( is_singular( 'jona_event' ) ) {
			$schemas[] = self::event_schema( get_queried_object() );
		}

		foreach ( array_filter( $schemas ) as $schema ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
		}
	}

	private static function canonical(): string {
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		if ( is_singular() ) {
			return (string) get_permalink();
		}
		$route = Jona_Routes::current();
		if ( 'direct' === $route ) {
			return home_url( '/direct/' );
		}
		if ( 'recherche' === $route ) {
			return '';
		}
		if ( is_post_type_archive( 'jona_event' ) && 'past' === get_query_var( 'jona_scope' ) ) {
			return home_url( '/evenements/archives/' );
		}
		if ( is_post_type_archive() ) {
			return (string) get_post_type_archive_link( get_query_var( 'post_type' ) );
		}
		if ( is_tax() ) {
			return (string) get_term_link( get_queried_object() );
		}
		return '';
	}

	private static function social_image(): string {
		if ( is_singular() && has_post_thumbnail() ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
			if ( $src ) {
				return $src[0];
			}
		}
		foreach ( array( 'hero_image_id', 'artwork_id', 'logo_id' ) as $key ) {
			$img = Jona_Settings::image( (int) Jona_Settings::get( $key ), 'large' );
			if ( $img ) {
				return $img['url'];
			}
		}
		return '';
	}

	public static function station_schema(): array {
		$s      = Jona_Settings::all();
		$logo   = Jona_Settings::image( (int) $s['logo_id'], 'full' );
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'RadioStation',
			'name'        => $s['name'],
			'slogan'      => $s['slogan'],
			'description' => $s['genre'],
			'url'         => home_url( '/' ),
			'parentOrganization' => array(
				'@type' => 'Organization',
				'name'  => 'Jona Consulting',
			),
			'sameAs'      => array_values( wp_list_pluck( Jona_Settings::social(), 'url' ) ),
		);
		if ( $logo ) {
			$schema['logo'] = $logo['url'];
		}
		if ( $s['contact_email'] ) {
			$schema['email'] = $s['contact_email'];
		}
		if ( $s['contact_phone'] ) {
			$schema['telephone'] = $s['contact_phone'];
		}
		if ( $s['address'] ) {
			$schema['address'] = array(
				'@type'         => 'PostalAddress',
				'streetAddress' => trim( strtok( $s['address'], "\n" ) ),
				'addressCountry' => 'HT',
			);
		}
		if ( ! $schema['sameAs'] ) {
			unset( $schema['sameAs'] );
		}
		return $schema;
	}

	private static function article_schema( WP_Post $post ): array {
		$author = jona_teaching_author( $post );
		$img    = Jona_Settings::image( (int) get_post_thumbnail_id( $post ), 'large' );
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'datePublished' => get_post_time( 'c', true, $post ),
			'dateModified'  => get_post_modified_time( 'c', true, $post ),
			'mainEntityOfPage' => get_permalink( $post ),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => Jona_Settings::get( 'name', 'Jona Radio' ),
			),
			'inLanguage'    => 'fr',
		);
		if ( $author ) {
			$schema['author'] = array(
				'@type' => 'Person',
				'name'  => $author['name'],
			);
		}
		if ( $img ) {
			$schema['image'] = $img['url'];
		}
		return $schema;
	}

	private static function event_schema( WP_Post $post ): ?array {
		$d = Jona_Events::data( $post );
		if ( ! $d['start'] ) {
			return null;
		}
		$status = array(
			'scheduled' => 'https://schema.org/EventScheduled',
			'completed' => 'https://schema.org/EventScheduled',
			'postponed' => 'https://schema.org/EventPostponed',
			'cancelled' => 'https://schema.org/EventCancelled',
		);
		$schema = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'name'                => $d['title'],
			'startDate'           => $d['start'],
			'eventStatus'         => $status[ $d['status'] ],
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'url'                 => $d['url'],
			'description'         => $d['excerpt'],
		);
		if ( $d['end'] ) {
			$schema['endDate'] = $d['end'];
		}
		if ( $d['location'] ) {
			$schema['location'] = array(
				'@type'   => 'Place',
				'name'    => trim( strtok( $d['location'], "\n" ) ),
				'address' => preg_replace( '/\s*\n\s*/', ', ', $d['location'] ),
			);
		}
		if ( $d['organizer'] ) {
			$schema['organizer'] = array(
				'@type' => 'Organization',
				'name'  => $d['organizer'],
			);
		}
		if ( $d['image'] ) {
			$schema['image'] = $d['image']['url'];
		}
		return $schema;
	}

	/** Breadcrumb trail used for schema and by the theme. [ [label, url|null], ... ] */
	public static function breadcrumbs(): array {
		if ( is_front_page() ) {
			return array();
		}
		$trail   = array( array( __( 'Accueil', 'jona-radio' ), home_url( '/' ) ) );
		$archive = array(
			'jona_program'  => array( __( 'Grille des programmes', 'jona-radio' ), home_url( '/programmes/' ) ),
			'jona_teaching' => array( __( 'Enseignements', 'jona-radio' ), home_url( '/enseignements/' ) ),
			'jona_event'    => array( __( 'Événements', 'jona-radio' ), home_url( '/evenements/' ) ),
			'jona_episode'  => array( __( 'Rediffusions', 'jona-radio' ), home_url( '/rediffusions/' ) ),
		);
		$route = Jona_Routes::current();
		if ( 'direct' === $route ) {
			$trail[] = array( __( 'Écouter en direct', 'jona-radio' ), null );
		} elseif ( 'recherche' === $route ) {
			$trail[] = array( __( 'Recherche', 'jona-radio' ), null );
		} elseif ( is_singular() ) {
			$type = get_post_type();
			if ( isset( $archive[ $type ] ) ) {
				$trail[] = $archive[ $type ];
			} elseif ( 'jona_presenter' === $type ) {
				$trail[] = array( __( 'À propos', 'jona-radio' ), home_url( '/a-propos/' ) );
			}
			$trail[] = array( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ), null );
		} elseif ( is_post_type_archive( 'jona_event' ) && 'past' === get_query_var( 'jona_scope' ) ) {
			$trail[] = $archive['jona_event'];
			$trail[] = array( __( 'Archives', 'jona-radio' ), null );
		} elseif ( is_post_type_archive() ) {
			$type = get_query_var( 'post_type' );
			$type = is_array( $type ) ? reset( $type ) : $type;
			if ( isset( $archive[ $type ] ) ) {
				$trail[] = array( $archive[ $type ][0], null );
			}
		} elseif ( is_tax() ) {
			$term = get_queried_object();
			$tax  = get_taxonomy( $term->taxonomy );
			$type = $tax->object_type[0] ?? '';
			if ( isset( $archive[ $type ] ) ) {
				$trail[] = $archive[ $type ];
			}
			$trail[] = array( $term->name, null );
		} elseif ( is_404() ) {
			$trail[] = array( __( 'Page introuvable', 'jona-radio' ), null );
		}
		return $trail;
	}

	private static function breadcrumb_schema(): ?array {
		$trail = self::breadcrumbs();
		if ( count( $trail ) < 2 ) {
			return null;
		}
		$items = array();
		foreach ( $trail as $i => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $crumb[0],
			);
			if ( $crumb[1] ) {
				$item['item'] = $crumb[1];
			}
			$items[] = $item;
		}
		return array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}
}
