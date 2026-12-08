<?php
/**
 * Station settings (one WordPress option, "jona_station") and their admin page.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Settings {

	const OPTION = 'jona_station';
	const PAGE   = 'jona-station';

	/** @var array|null */
	private static $cache = null;

	public static function boot() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_filter(
			'option_page_capability_jona_station_group',
			static function () {
				return 'manage_jona_station';
			}
		);
	}

	public static function flush() {
		self::$cache = null;
		delete_transient( 'jona_live_status' );
	}

	/**
	 * Field definitions: key => [label, type, section, default, help, options].
	 * Defaults come only from the client proposal (verified address and email,
	 * approved slogan and mission). Anything unverified defaults to empty.
	 */
	public static function fields(): array {
		return array(
			// Identité.
			'name'               => array( __( 'Nom de la station', 'jona-radio' ), 'text', 'identity', 'Jona Radio' ),
			'slogan'             => array( __( 'Slogan', 'jona-radio' ), 'text', 'identity', 'Une voix qui éclaire, éduque et rassemble' ),
			'genre'              => array( __( 'Genre', 'jona-radio' ), 'text', 'identity', 'Radio chrétienne, éducative et socioculturelle' ),
			'logo_id'            => array( __( 'Logo officiel', 'jona-radio' ), 'media', 'identity', 0, __( 'Version haute résolution fournie par le client (SVG ou PNG transparent).', 'jona-radio' ) ),
			'artwork_id'         => array( __( 'Visuel de secours du lecteur', 'jona-radio' ), 'media', 'identity', 0, __( 'Image carrée affichée dans le lecteur et sur les appareils (au moins 512 × 512).', 'jona-radio' ) ),
			'hero_text'          => array( __( 'Texte d’accueil', 'jona-radio' ), 'textarea', 'identity', 'Bienvenue sur Jona Radio, votre radio chrétienne, éducative et socioculturelle. Découvrez une programmation inspirante qui nourrit la foi, enrichit les connaissances et rapproche les communautés.' ),
			'hero_image_id'      => array( __( 'Photo d’accueil', 'jona-radio' ), 'media', 'identity', 0, __( 'Photo authentique du studio ou de l’équipe. Laisser vide plutôt que d’utiliser une image générique.', 'jona-radio' ) ),
			'intro_text'         => array( __( 'Présentation de la station (accueil)', 'jona-radio' ), 'textarea', 'identity', 'Édifier, instruire et divertir sainement les auditeurs à travers une programmation ancrée dans les valeurs chrétiennes, l’éducation et la culture.' ),

			// Direct.
			'stream_url'         => array( __( 'URL du flux (HTTPS)', 'jona-radio' ), 'url', 'live', '', __( 'Adresse de diffusion vérifiée auprès du fournisseur. Tant qu’elle est vide, le lecteur affiche « Direct indisponible ».', 'jona-radio' ) ),
			'stream_provider'    => array( __( 'Fournisseur de diffusion', 'jona-radio' ), 'text', 'live', '', __( 'Par exemple le nom du service d’hébergement du flux. Information interne.', 'jona-radio' ) ),
			'metadata_format'    => array(
				__( 'Format des métadonnées', 'jona-radio' ),
				'select',
				'live',
				'none',
				__( 'Le serveur interroge ce point d’accès avec cache et délai court. Sans métadonnées, le site affiche seulement le programme prévu.', 'jona-radio' ),
				array(
					'none'      => __( 'Aucune', 'jona-radio' ),
					'icecast'   => 'Icecast (status-json.xsl)',
					'shoutcast' => 'SHOUTcast v2 (stats?json=1)',
					'azuracast' => 'AzuraCast (API nowplaying)',
				),
			),
			'metadata_url'       => array( __( 'URL des métadonnées (HTTPS)', 'jona-radio' ), 'url', 'live', '', __( 'Jamais affichée publiquement.', 'jona-radio' ) ),
			'timezone'           => array( __( 'Fuseau horaire de la station', 'jona-radio' ), 'timezone', 'live', 'America/Port-au-Prince' ),

			// Contact.
			'contact_email'      => array( __( 'Adresse email publique', 'jona-radio' ), 'email', 'contact', 'services@assohaiti.net' ),
			'contact_phone'      => array( __( 'Téléphone public', 'jona-radio' ), 'text', 'contact', '', __( 'En attente de confirmation par le client.', 'jona-radio' ) ),
			'address'            => array( __( 'Adresse', 'jona-radio' ), 'textarea', 'contact', "75, rue Faubert\nPétion-Ville, Haïti" ),
			'inbox_email'        => array( __( 'Destinataire des messages du formulaire', 'jona-radio' ), 'email', 'contact', '', __( 'Laisser vide pour utiliser l’adresse publique. Les envois passent par le service d’email authentifié (FluentSMTP).', 'jona-radio' ) ),
			'prayer_in_email'    => array( __( 'Inclure le texte des demandes de prière dans l’email', 'jona-radio' ), 'checkbox', 'contact', false, __( 'Désactivé par défaut : l’email signale seulement une nouvelle demande, à lire dans le tableau de bord (informations sensibles).', 'jona-radio' ) ),
			'retention_days'     => array( __( 'Conservation des messages (jours)', 'jona-radio' ), 'number', 'contact', 180, __( 'Les messages plus anciens sont supprimés automatiquement chaque jour.', 'jona-radio' ) ),

			// Réseaux sociaux.
			'social_facebook'    => array( 'Facebook', 'url', 'social', '' ),
			'social_instagram'   => array( 'Instagram', 'url', 'social', '' ),
			'social_youtube'     => array( 'YouTube', 'url', 'social', '' ),
			'social_whatsapp'    => array( __( 'WhatsApp (lien wa.me ou chaîne)', 'jona-radio' ), 'url', 'social', '' ),
			'social_tiktok'      => array( 'TikTok', 'url', 'social', '' ),
			'social_x'           => array( 'X', 'url', 'social', '' ),

			// Options.
			'ga4_id'             => array( __( 'Identifiant Google Analytics 4', 'jona-radio' ), 'text', 'options', '', __( 'Format G-XXXXXXX. Laisser vide pour ne charger aucun outil de mesure. Les coordonnées et demandes de prière ne sont jamais transmises.', 'jona-radio' ) ),
			'replay_enabled'     => array( __( 'Activer la bibliothèque de rediffusions', 'jona-radio' ), 'checkbox', 'options', false, __( 'Extension proposée : à activer seulement avec les droits d’enregistrement confirmés.', 'jona-radio' ) ),
			'csp_mode'           => array(
				__( 'Politique de sécurité du contenu (CSP)', 'jona-radio' ),
				'select',
				'options',
				'report',
				__( 'Commencer en mode « rapport » sur la préproduction, puis passer en « appliquer » une fois validé.', 'jona-radio' ),
				array(
					'off'     => __( 'Désactivée', 'jona-radio' ),
					'report'  => __( 'Rapport uniquement', 'jona-radio' ),
					'enforce' => __( 'Appliquer', 'jona-radio' ),
				),
			),
			'hsts'               => array( __( 'Activer HSTS', 'jona-radio' ), 'checkbox', 'options', false, __( 'Seulement après validation complète du HTTPS sur le domaine et ses sous-domaines.', 'jona-radio' ) ),
		);
	}

	public static function sections(): array {
		return array(
			'identity' => __( 'Identité', 'jona-radio' ),
			'live'     => __( 'Radio en direct', 'jona-radio' ),
			'contact'  => __( 'Contact', 'jona-radio' ),
			'social'   => __( 'Réseaux sociaux', 'jona-radio' ),
			'options'  => __( 'Mesure d’audience et sécurité', 'jona-radio' ),
		);
	}

	public static function all(): array {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );
			$stored = is_array( $stored ) ? $stored : array();
			$out    = array();
			foreach ( self::fields() as $key => $def ) {
				$out[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : $def[3];
			}
			self::$cache = $out;
		}
		return self::$cache;
	}

	public static function get( string $key, $fallback = '' ) {
		$all = self::all();
		return $all[ $key ] ?? $fallback;
	}

	public static function timezone(): string {
		$tz = (string) self::get( 'timezone', 'America/Port-au-Prince' );
		return in_array( $tz, timezone_identifiers_list(), true ) ? $tz : 'America/Port-au-Prince';
	}

	public static function social(): array {
		$labels = array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'youtube'   => 'YouTube',
			'whatsapp'  => 'WhatsApp',
			'tiktok'    => 'TikTok',
			'x'         => 'X',
		);
		$out = array();
		foreach ( $labels as $key => $label ) {
			$url = (string) self::get( 'social_' . $key );
			if ( '' !== $url ) {
				$out[ $key ] = array(
					'label' => $label,
					'url'   => $url,
				);
			}
		}
		return $out;
	}

	/** Settings safe to publish (REST /station, front-end script data). */
	public static function public_data(): array {
		$s = self::all();
		return array(
			'name'     => (string) $s['name'],
			'slogan'   => (string) $s['slogan'],
			'genre'    => (string) $s['genre'],
			'logo'     => self::image( (int) $s['logo_id'], 'full' ),
			'artwork'  => self::image( (int) $s['artwork_id'], 'large' ),
			'stream'   => array(
				'url'        => (string) $s['stream_url'],
				'configured' => '' !== (string) $s['stream_url'],
			),
			'timezone' => self::timezone(),
			'contact'  => array(
				'email'   => (string) $s['contact_email'],
				'phone'   => (string) $s['contact_phone'],
				'address' => (string) $s['address'],
			),
			'social'   => array_map(
				static function ( $item ) {
					return $item['url'];
				},
				self::social()
			),
			'links'    => array(
				'home'      => home_url( '/' ),
				'live'      => home_url( '/direct/' ),
				'schedule'  => home_url( '/programmes/' ),
				'teachings' => home_url( '/enseignements/' ),
				'events'    => home_url( '/evenements/' ),
				'contact'   => home_url( '/contact/' ),
			),
		);
	}

	public static function image( int $id, string $size ): ?array {
		if ( $id <= 0 ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, $size );
		if ( ! $src ) {
			return null;
		}
		return array(
			'url'    => $src[0],
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
			'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	/* ------------------------------------------------------------------ admin */

	public static function register() {
		register_setting(
			'jona_station_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	public static function sanitize( $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$current = self::all();
		$out     = array();
		foreach ( self::fields() as $key => $def ) {
			$type  = $def[1];
			$value = $input[ $key ] ?? null;
			switch ( $type ) {
				case 'checkbox':
					$out[ $key ] = ! empty( $value );
					break;
				case 'number':
					$out[ $key ] = max( 1, min( 3650, absint( $value ) ) );
					break;
				case 'media':
					$id          = absint( $value );
					$out[ $key ] = ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
					break;
				case 'email':
					$email = sanitize_email( (string) $value );
					if ( '' !== (string) $value && ! is_email( $email ) ) {
						add_settings_error( self::OPTION, $key, sprintf( /* translators: %s field label */ __( '« %s » : adresse email invalide.', 'jona-radio' ), $def[0] ) );
						$email = (string) $current[ $key ];
					}
					$out[ $key ] = $email;
					break;
				case 'url':
					$out[ $key ] = self::sanitize_https_url( (string) $value, $def[0], (string) $current[ $key ] );
					break;
				case 'select':
					$value       = (string) $value;
					$out[ $key ] = array_key_exists( $value, $def[5] ) ? $value : $def[3];
					break;
				case 'timezone':
					$value       = (string) $value;
					$out[ $key ] = in_array( $value, timezone_identifiers_list(), true ) ? $value : 'America/Port-au-Prince';
					break;
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( (string) $value );
					break;
				default:
					$out[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		if ( '' !== $out['ga4_id'] && ! preg_match( '/^G-[A-Z0-9]{4,16}$/', $out['ga4_id'] ) ) {
			add_settings_error( self::OPTION, 'ga4_id', __( 'Identifiant GA4 invalide (format G-XXXXXXX).', 'jona-radio' ) );
			$out['ga4_id'] = (string) $current['ga4_id'];
		}
		if ( 'none' !== $out['metadata_format'] && '' === $out['metadata_url'] ) {
			add_settings_error( self::OPTION, 'metadata_url', __( 'Un format de métadonnées est choisi sans URL : aucune métadonnée ne sera lue.', 'jona-radio' ), 'warning' );
		}
		if ( $out['replay_enabled'] !== (bool) $current['replay_enabled'] ) {
			update_option( 'jona_flush_rewrites', 1 );
		}
		return $out;
	}

	/** Only https:// URLs are accepted (stream, metadata, social). */
	private static function sanitize_https_url( string $value, string $label, string $previous ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$clean = esc_url_raw( $value, array( 'https' ) );
		if ( '' === $clean || 0 !== strpos( $clean, 'https://' ) || ! wp_parse_url( $clean, PHP_URL_HOST ) ) {
			add_settings_error( self::OPTION, sanitize_key( $label ), sprintf( /* translators: %s field label */ __( '« %s » doit être une adresse HTTPS valide.', 'jona-radio' ), $label ) );
			return $previous;
		}
		return $clean;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_jona_station' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'jona-radio' ), 403 );
		}
		wp_enqueue_media();
		$values = self::all();
		?>
		<div class="wrap jona-admin">
			<h1><?php esc_html_e( 'Réglages de la station', 'jona-radio' ); ?></h1>
			<?php settings_errors( self::OPTION ); ?>
			<form method="post" action="options.php" novalidate>
				<?php settings_fields( 'jona_station_group' ); ?>
				<?php foreach ( self::sections() as $section => $title ) : ?>
					<h2 class="title"><?php echo esc_html( $title ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						foreach ( self::fields() as $key => $def ) {
							if ( $def[2] !== $section ) {
								continue;
							}
							$id   = 'jona_' . $key;
							$name = self::OPTION . '[' . $key . ']';
							echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $def[0] ) . '</label></th><td>';
							Jona_Fields::render_control( $def[1], $id, $name, $values[ $key ], $def[5] ?? array() );
							if ( ! empty( $def[4] ) ) {
								echo '<p class="description">' . esc_html( $def[4] ) . '</p>';
							}
							echo '</td></tr>';
						}
						?>
					</table>
				<?php endforeach; ?>
				<?php submit_button( __( 'Enregistrer les réglages', 'jona-radio' ) ); ?>
			</form>
		</div>
		<?php
	}
}
