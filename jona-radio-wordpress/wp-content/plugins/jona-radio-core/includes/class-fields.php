<?php
/**
 * Field definitions for each content type, plus shared rendering and sanitizing.
 * No ACF dependency: everything is native post meta.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Fields {

	/**
	 * Meta fields per post type. Each field:
	 *   key => [ 'label', 'type', 'help'?, 'options'?, 'post_type'?, 'required'? ]
	 * Stored as post meta "_jona_{key}".
	 */
	public static function for_type( string $post_type ): array {
		$weekdays = self::weekdays();
		$defs     = array(
			'jona_program'   => array(
				'presenter_ids' => array(
					'label'     => __( 'Animateurs / présentateurs', 'jona-radio' ),
					'type'      => 'posts',
					'post_type' => 'jona_presenter',
				),
				'duration'      => array(
					'label' => __( 'Durée habituelle (minutes)', 'jona-radio' ),
					'type'  => 'number',
					'help'  => __( 'Indicatif. Les horaires réels viennent de la grille.', 'jona-radio' ),
				),
			),
			'jona_presenter' => array(
				'role'        => array(
					'label' => __( 'Rôle', 'jona-radio' ),
					'type'  => 'text',
					'help'  => __( 'Par exemple : Animateur, Directeur des opérations.', 'jona-radio' ),
				),
				'team_member' => array(
					'label' => __( 'Afficher dans l’équipe (page À propos)', 'jona-radio' ),
					'type'  => 'checkbox',
				),
				'team_order'  => array(
					'label' => __( 'Ordre d’affichage dans l’équipe', 'jona-radio' ),
					'type'  => 'number',
				),
			),
			'jona_schedule'  => array(
				'slot_type'  => array(
					'label'   => __( 'Type de créneau', 'jona-radio' ),
					'type'    => 'select',
					'options' => array(
						'recurring' => __( 'Hebdomadaire (récurrent)', 'jona-radio' ),
						'override'  => __( 'Exception à une date précise', 'jona-radio' ),
					),
					'help'    => __( 'Une exception remplace les créneaux hebdomadaires qui la chevauchent ce jour-là.', 'jona-radio' ),
				),
				'program_id' => array(
					'label'     => __( 'Programme', 'jona-radio' ),
					'type'      => 'post',
					'post_type' => 'jona_program',
					'help'      => __( 'Obligatoire pour un créneau hebdomadaire. Pour une exception, laisser vide signifie « pas de programme » (annulation) sur cette plage.', 'jona-radio' ),
				),
				'weekday'    => array(
					'label'   => __( 'Jour de la semaine', 'jona-radio' ),
					'type'    => 'select',
					'options' => $weekdays,
				),
				'date'       => array(
					'label' => __( 'Date de l’exception', 'jona-radio' ),
					'type'  => 'date',
				),
				'start'      => array(
					'label'    => __( 'Début (heure de la station)', 'jona-radio' ),
					'type'     => 'time',
					'required' => true,
				),
				'end'        => array(
					'label'    => __( 'Fin (heure de la station)', 'jona-radio' ),
					'type'     => 'time',
					'required' => true,
					'help'     => __( 'Une fin plus tôt que le début signifie que l’émission se termine le lendemain (émission de nuit).', 'jona-radio' ),
				),
				'from'       => array(
					'label' => __( 'En vigueur à partir du', 'jona-radio' ),
					'type'  => 'date',
				),
				'until'      => array(
					'label' => __( 'En vigueur jusqu’au (inclus)', 'jona-radio' ),
					'type'  => 'date',
				),
				'active'     => array(
					'label' => __( 'Créneau actif', 'jona-radio' ),
					'type'  => 'checkbox',
				),
			),
			'jona_teaching'  => array(
				'presenter_id' => array(
					'label'     => __( 'Auteur / intervenant', 'jona-radio' ),
					'type'      => 'post',
					'post_type' => 'jona_presenter',
					'help'      => __( 'Facultatif. À défaut, l’auteur WordPress est affiché.', 'jona-radio' ),
				),
				'audio_url'    => array(
					'label' => __( 'Audio (URL HTTPS, facultatif)', 'jona-radio' ),
					'type'  => 'url',
					'help'  => __( 'Fichier MP3/AAC hébergé. Lu dans le lecteur principal du site.', 'jona-radio' ),
				),
				'video_url'    => array(
					'label' => __( 'Vidéo YouTube ou Vimeo (facultatif)', 'jona-radio' ),
					'type'  => 'video',
				),
				'featured'     => array(
					'label' => __( 'Mettre en avant sur l’accueil', 'jona-radio' ),
					'type'  => 'checkbox',
				),
			),
			'jona_event'     => array(
				'start'            => array(
					'label'    => __( 'Début (heure de la station)', 'jona-radio' ),
					'type'     => 'datetime',
					'required' => true,
				),
				'end'              => array(
					'label' => __( 'Fin (heure de la station)', 'jona-radio' ),
					'type'  => 'datetime',
					'help'  => __( 'Facultatif. Sans fin, l’événement passe aux archives le lendemain de son début.', 'jona-radio' ),
				),
				'location'         => array(
					'label' => __( 'Lieu', 'jona-radio' ),
					'type'  => 'textarea',
				),
				'organizer'        => array(
					'label' => __( 'Organisateur', 'jona-radio' ),
					'type'  => 'text',
				),
				'registration_url' => array(
					'label' => __( 'Lien d’inscription (facultatif)', 'jona-radio' ),
					'type'  => 'url',
				),
				'event_status'     => array(
					'label'   => __( 'Statut', 'jona-radio' ),
					'type'    => 'select',
					'options' => array(
						'scheduled' => __( 'Prévu', 'jona-radio' ),
						'postponed' => __( 'Reporté', 'jona-radio' ),
						'cancelled' => __( 'Annulé', 'jona-radio' ),
					),
					'help'    => __( '« Terminé » est appliqué automatiquement après la date de fin.', 'jona-radio' ),
				),
				'gallery_ids'      => array(
					'label' => __( 'Galerie photos', 'jona-radio' ),
					'type'  => 'gallery',
					'help'  => __( 'L’affiche se règle avec l’image mise en avant.', 'jona-radio' ),
				),
			),
			'jona_episode'   => array(
				'program_id' => array(
					'label'     => __( 'Programme', 'jona-radio' ),
					'type'      => 'post',
					'post_type' => 'jona_program',
					'required'  => true,
				),
				'audio_url'  => array(
					'label'    => __( 'Audio (URL HTTPS)', 'jona-radio' ),
					'type'     => 'url',
					'required' => true,
				),
				'duration'   => array(
					'label' => __( 'Durée (minutes)', 'jona-radio' ),
					'type'  => 'number',
				),
			),
		);
		return $defs[ $post_type ] ?? array();
	}

	public static function weekdays(): array {
		return array(
			1 => __( 'Lundi', 'jona-radio' ),
			2 => __( 'Mardi', 'jona-radio' ),
			3 => __( 'Mercredi', 'jona-radio' ),
			4 => __( 'Jeudi', 'jona-radio' ),
			5 => __( 'Vendredi', 'jona-radio' ),
			6 => __( 'Samedi', 'jona-radio' ),
			7 => __( 'Dimanche', 'jona-radio' ),
		);
	}

	public static function meta_key( string $key ): string {
		return '_jona_' . $key;
	}

	/** Reads a field value for a post; datetime fields come back as UTC timestamps. */
	public static function get( int $post_id, string $key ) {
		$value = get_post_meta( $post_id, self::meta_key( $key ), true );
		return $value;
	}

	/**
	 * Sanitizes one submitted value. Returns [value, error|null].
	 */
	public static function sanitize( array $def, $raw ): array {
		$type = $def['type'];
		switch ( $type ) {
			case 'checkbox':
				return array( ! empty( $raw ) ? 1 : 0, null );
			case 'number':
				return array( '' === $raw || null === $raw ? '' : max( 0, min( 100000, absint( $raw ) ) ), null );
			case 'select':
				$raw = (string) $raw;
				return array( array_key_exists( $raw, $def['options'] ) ? $raw : (string) array_key_first( $def['options'] ), null );
			case 'textarea':
				return array( sanitize_textarea_field( (string) $raw ), null );
			case 'date':
				$raw = trim( (string) $raw );
				if ( '' === $raw ) {
					return array( '', null );
				}
				return null === Jona_Schedule_Engine::parse_date( $raw )
					? array( '', sprintf( /* translators: %s label */ __( '« %s » : date invalide.', 'jona-radio' ), $def['label'] ) )
					: array( $raw, null );
			case 'time':
				$raw = trim( (string) $raw );
				if ( '' === $raw ) {
					return array( '', null );
				}
				$raw = substr( $raw, 0, 5 );
				return null === Jona_Schedule_Engine::parse_time( $raw )
					? array( '', sprintf( /* translators: %s label */ __( '« %s » : heure invalide (HH:MM).', 'jona-radio' ), $def['label'] ) )
					: array( $raw, null );
			case 'datetime':
				$raw = trim( (string) $raw );
				if ( '' === $raw ) {
					return array( '', null );
				}
				$dt = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', substr( $raw, 0, 16 ), new DateTimeZone( Jona_Settings::timezone() ) );
				return false === $dt
					? array( '', sprintf( /* translators: %s label */ __( '« %s » : date et heure invalides.', 'jona-radio' ), $def['label'] ) )
					: array( $dt->getTimestamp(), null );
			case 'url':
				$raw = trim( (string) $raw );
				if ( '' === $raw ) {
					return array( '', null );
				}
				$url = esc_url_raw( $raw, array( 'https' ) );
				return ( '' === $url || 0 !== strpos( $url, 'https://' ) )
					? array( '', sprintf( /* translators: %s label */ __( '« %s » doit être une adresse HTTPS.', 'jona-radio' ), $def['label'] ) )
					: array( $url, null );
			case 'video':
				$raw = trim( (string) $raw );
				if ( '' === $raw ) {
					return array( '', null );
				}
				$url  = esc_url_raw( $raw, array( 'https' ) );
				$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				$ok   = in_array( $host, array( 'www.youtube.com', 'youtube.com', 'youtu.be', 'm.youtube.com', 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com' ), true );
				return $ok ? array( $url, null ) : array( '', __( 'La vidéo doit être un lien YouTube ou Vimeo en HTTPS.', 'jona-radio' ) );
			case 'post':
				$id = absint( $raw );
				if ( ! $id ) {
					return array( 0, null );
				}
				return get_post_type( $id ) === $def['post_type']
					? array( $id, null )
					: array( 0, sprintf( /* translators: %s label */ __( '« %s » : élément introuvable.', 'jona-radio' ), $def['label'] ) );
			case 'posts':
				$ids = array_filter( array_map( 'absint', (array) $raw ) );
				$ids = array_values(
					array_filter(
						$ids,
						static function ( $id ) use ( $def ) {
							return get_post_type( $id ) === $def['post_type'];
						}
					)
				);
				return array( array_unique( $ids ), null );
			case 'gallery':
				$ids = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
				$ids = array_values( array_filter( array_map( 'absint', $ids ), 'wp_attachment_is_image' ) );
				return array( array_unique( $ids ), null );
			default:
				return array( sanitize_text_field( (string) $raw ), null );
		}
	}

	/**
	 * Renders an admin form control. Shared by settings and meta boxes.
	 *
	 * @param string $type    Control type.
	 * @param string $id      HTML id.
	 * @param string $name    Field name.
	 * @param mixed  $value   Current value.
	 * @param array  $options Options for selects / post type for relations.
	 */
	public static function render_control( string $type, string $id, string $name, $value, $options = array() ) {
		switch ( $type ) {
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'checkbox':
				printf( '<input type="hidden" name="%2$s" value="0"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s>', esc_attr( $id ), esc_attr( $name ), checked( (bool) $value, true, false ) );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( (array) $options as $k => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( (string) $k ), selected( (string) $value, (string) $k, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'timezone':
				printf( '<select id="%1$s" name="%2$s">%3$s</select>', esc_attr( $id ), esc_attr( $name ), wp_timezone_choice( (string) $value, get_user_locale() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated markup.
				break;
			case 'number':
				printf( '<input type="number" min="0" step="1" id="%1$s" name="%2$s" value="%3$s" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'email':
				printf( '<input type="email" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'url':
			case 'video':
				printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="large-text" placeholder="https://" inputmode="url">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'date':
				printf( '<input type="date" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'time':
				printf( '<input type="time" id="%1$s" name="%2$s" value="%3$s" step="60">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'datetime':
				$local = '';
				if ( is_numeric( $value ) && (int) $value > 0 ) {
					$local = ( new DateTimeImmutable( '@' . (int) $value ) )->setTimezone( new DateTimeZone( Jona_Settings::timezone() ) )->format( 'Y-m-d\TH:i' );
				}
				printf( '<input type="datetime-local" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $local ) );
				break;
			case 'post':
			case 'posts':
				$multiple = 'posts' === $type;
				$selected = array_map( 'intval', (array) $value );
				$posts    = get_posts(
					array(
						'post_type'      => $options,
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'posts_per_page' => 500,
						'orderby'        => 'title',
						'order'          => 'ASC',
						'no_found_rows'  => true,
					)
				);
				printf(
					'<select id="%1$s" name="%2$s"%3$s class="jona-select">',
					esc_attr( $id ),
					esc_attr( $name . ( $multiple ? '[]' : '' ) ),
					$multiple ? ' multiple size="6"' : ''
				);
				if ( ! $multiple ) {
					echo '<option value="0">' . esc_html__( '— Aucun —', 'jona-radio' ) . '</option>';
				}
				foreach ( $posts as $p ) {
					$label = get_the_title( $p ) . ( 'publish' !== $p->post_status ? ' (' . get_post_status_object( $p->post_status )->label . ')' : '' );
					printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $p->ID, selected( in_array( (int) $p->ID, $selected, true ), true, false ), esc_html( $label ) );
				}
				echo '</select>';
				if ( $multiple ) {
					echo '<p class="description">' . esc_html__( 'Ctrl/Cmd + clic pour une sélection multiple.', 'jona-radio' ) . '</p>';
				}
				if ( ! $posts ) {
					echo '<p class="description">' . esc_html__( 'Aucun élément pour l’instant : créez-le d’abord.', 'jona-radio' ) . '</p>';
				}
				break;
			case 'media':
			case 'gallery':
				$multiple = 'gallery' === $type;
				$ids      = array_filter( array_map( 'intval', $multiple ? (array) $value : array( $value ) ) );
				printf( '<div class="jona-media" data-multiple="%1$s"><input type="hidden" id="%2$s" name="%3$s" value="%4$s"><div class="jona-media__preview">', $multiple ? '1' : '0', esc_attr( $id ), esc_attr( $name ), esc_attr( implode( ',', $ids ) ) );
				foreach ( $ids as $img ) {
					echo wp_get_attachment_image( $img, 'thumbnail' );
				}
				echo '</div><button type="button" class="button jona-media__pick">' . esc_html( $multiple ? __( 'Choisir des images', 'jona-radio' ) : __( 'Choisir une image', 'jona-radio' ) ) . '</button> ';
				echo '<button type="button" class="button-link jona-media__clear">' . esc_html__( 'Retirer', 'jona-radio' ) . '</button></div>';
				break;
			default:
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
		}
	}
}
