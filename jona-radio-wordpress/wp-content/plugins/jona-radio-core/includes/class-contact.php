<?php
/**
 * Contact form (handoff 3.7): server-side validation, spam protection, private
 * storage with restricted access and automatic retention, authenticated email
 * (wp_mail, configured by FluentSMTP or equivalent).
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Contact {

	const ACTION        = 'jona_contact';
	const CPT           = 'jona_inquiry';
	const MIN_SECONDS   = 3;      // Faster than this is a bot.
	const MAX_AGE       = 7200;   // Form token lifetime.
	const LIMIT_PER_IP  = 5;      // Per hour.
	const LIMIT_GLOBAL  = 60;     // Per hour, all senders.
	const MAX_MESSAGE   = 5000;

	public static function subjects(): array {
		return array(
			'general'     => __( 'Demande générale', 'jona-radio' ),
			'partnership' => __( 'Partenariat', 'jona-radio' ),
			'prayer'      => __( 'Demande de prière', 'jona-radio' ),
			'suggestion'  => __( 'Suggestion d’émission', 'jona-radio' ),
			'support'     => __( 'Assistance technique', 'jona-radio' ),
		);
	}

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'jona_daily_maintenance', array( __CLASS__, 'purge' ) );
		add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'admin_boxes' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	public static function register_cpt() {
		$read   = 'read_jona_inquiries';
		$delete = 'delete_jona_inquiries';
		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'          => __( 'Messages reçus', 'jona-radio' ),
					'singular_name' => __( 'Message', 'jona-radio' ),
					'menu_name'     => __( 'Messages reçus', 'jona-radio' ),
					'edit_item'     => __( 'Message reçu', 'jona-radio' ),
					'not_found'     => __( 'Aucun message.', 'jona-radio' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'jona-radio',
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => false,
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $read,
					'read_post'              => $read,
					'delete_post'            => $delete,
					'edit_posts'             => $read,
					'edit_others_posts'      => $read,
					'edit_private_posts'     => $read,
					'edit_published_posts'   => $read,
					'read_private_posts'     => $read,
					'delete_posts'           => $delete,
					'delete_private_posts'   => $delete,
					'delete_others_posts'    => $delete,
					'delete_published_posts' => $delete,
					'publish_posts'          => 'do_not_allow',
					'create_posts'           => 'do_not_allow',
				),
			)
		);
	}

	/* --------------------------------------------------------------- tokens */

	/** Signed, time-stamped form token (works with full-page caching, unlike nonces). */
	public static function token(): string {
		$t = time();
		return $t . '.' . hash_hmac( 'sha256', 'jona-contact|' . $t, wp_salt( 'nonce' ) );
	}

	private static function token_age( string $token ): ?int {
		if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m ) ) {
			return null;
		}
		$expected = hash_hmac( 'sha256', 'jona-contact|' . $m[1], wp_salt( 'nonce' ) );
		if ( ! hash_equals( $expected, $m[2] ) ) {
			return null;
		}
		return time() - (int) $m[1];
	}

	/* ------------------------------------------------------------- handling */

	public static function handle() {
		$wants_json = isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ), 'application/json' );
		$result     = self::process( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification -- signed token checked in process().

		if ( $wants_json ) {
			wp_send_json( $result, $result['ok'] ? 200 : ( $result['status'] ?? 422 ) );
		}

		$back = wp_get_referer();
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! $back || wp_parse_url( $back, PHP_URL_HOST ) !== $home ) {
			$back = home_url( '/contact/' );
		}
		$back = remove_query_arg( array( 'envoi', 'jona_form' ), $back );
		if ( $result['ok'] ) {
			wp_safe_redirect( add_query_arg( 'envoi', 'ok', $back ) . '#formulaire' );
			exit;
		}
		$key = wp_generate_password( 20, false );
		set_transient(
			'jona_form_' . $key,
			array(
				'errors' => $result['errors'] ?? array(),
				'message' => $result['message'],
				'old'    => $result['old'] ?? array(),
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'jona_form', $key, $back ) . '#formulaire' );
		exit;
	}

	/** Returns the previous failed submission (no-JS flow), consumed once. */
	public static function flash_state(): array {
		$key = isset( $_GET['jona_form'] ) ? sanitize_key( wp_unslash( $_GET['jona_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $key ) {
			return array();
		}
		$state = get_transient( 'jona_form_' . $key );
		delete_transient( 'jona_form_' . $key );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Validates and stores a submission. Pure enough to test: takes the raw array.
	 *
	 * @return array{ok:bool,message:string,errors?:array,old?:array,status?:int}
	 */
	public static function process( array $in ): array {
		$generic_fail = array(
			'ok'      => false,
			'status'  => 400,
			'message' => __( 'Votre message n’a pas pu être envoyé. Rechargez la page et réessayez.', 'jona-radio' ),
		);

		// Same-site check (browsers send Origin on POST).
		if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			$origin = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ), PHP_URL_HOST );
			if ( $origin !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				return $generic_fail;
			}
		}

		// Honeypot: hidden field humans leave empty. Pretend success to bots.
		if ( ! empty( $in['website'] ) ) {
			return array(
				'ok'      => true,
				'message' => self::thanks(),
			);
		}

		$age = self::token_age( (string) ( $in['jona_token'] ?? '' ) );
		if ( null === $age || $age > self::MAX_AGE ) {
			return $generic_fail;
		}
		if ( $age < self::MIN_SECONDS ) {
			return array(
				'ok'      => true,
				'message' => self::thanks(),
			);
		}

		$old = array(
			'name'    => mb_substr( sanitize_text_field( (string) ( $in['name'] ?? '' ) ), 0, 120 ),
			'email'   => mb_substr( sanitize_email( (string) ( $in['email'] ?? '' ) ), 0, 190 ),
			'phone'   => mb_substr( preg_replace( '/[^0-9+().\s-]/', '', (string) ( $in['phone'] ?? '' ) ), 0, 40 ),
			'subject' => sanitize_key( (string) ( $in['subject'] ?? '' ) ),
			'message' => mb_substr( sanitize_textarea_field( (string) ( $in['message'] ?? '' ) ), 0, self::MAX_MESSAGE ),
			'consent' => ! empty( $in['consent'] ),
		);

		$errors = array();
		if ( mb_strlen( $old['name'] ) < 2 ) {
			$errors['name'] = __( 'Indiquez votre nom complet.', 'jona-radio' );
		}
		if ( ! is_email( $old['email'] ) ) {
			$errors['email'] = __( 'Indiquez une adresse email valide.', 'jona-radio' );
		}
		if ( '' !== $old['phone'] && strlen( preg_replace( '/\D/', '', $old['phone'] ) ) < 6 ) {
			$errors['phone'] = __( 'Ce numéro de téléphone semble incomplet.', 'jona-radio' );
		}
		if ( ! array_key_exists( $old['subject'], self::subjects() ) ) {
			$errors['subject'] = __( 'Choisissez un objet.', 'jona-radio' );
		}
		if ( mb_strlen( $old['message'] ) < 10 ) {
			$errors['message'] = __( 'Votre message doit contenir au moins 10 caractères.', 'jona-radio' );
		}
		if ( ! $old['consent'] ) {
			$errors['consent'] = __( 'Merci d’accepter le traitement de vos données pour que nous puissions vous répondre.', 'jona-radio' );
		}
		if ( $errors ) {
			return array(
				'ok'      => false,
				'status'  => 422,
				'message' => __( 'Merci de corriger les champs signalés.', 'jona-radio' ),
				'errors'  => $errors,
				'old'     => $old,
			);
		}

		if ( ! self::within_rate_limit() ) {
			return array(
				'ok'      => false,
				'status'  => 429,
				'message' => __( 'Trop de messages envoyés. Merci de réessayer dans une heure.', 'jona-radio' ),
			);
		}

		$id = self::store( $old );
		if ( ! $id ) {
			return array(
				'ok'      => false,
				'status'  => 500,
				'message' => __( 'Une erreur technique a empêché l’envoi. Vous pouvez aussi nous écrire directement par email.', 'jona-radio' ),
			);
		}
		self::notify( $id, $old );

		return array(
			'ok'      => true,
			'message' => self::thanks(),
		);
	}

	private static function thanks(): string {
		return __( 'Merci, votre message a bien été reçu. Nous vous répondrons dès que possible.', 'jona-radio' );
	}

	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		// Behind Cloudflare or another proxy, define JONA_TRUSTED_IP_HEADER (e.g. 'HTTP_CF_CONNECTING_IP')
		// only if the origin accepts traffic exclusively from that proxy.
		if ( defined( 'JONA_TRUSTED_IP_HEADER' ) && ! empty( $_SERVER[ JONA_TRUSTED_IP_HEADER ] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_SERVER[ JONA_TRUSTED_IP_HEADER ] ) );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
			}
		}
		return $ip;
	}

	private static function within_rate_limit(): bool {
		$bucket = gmdate( 'YmdH' );
		$ip_key = 'jona_rl_' . substr( hash_hmac( 'sha256', self::client_ip() . $bucket, wp_salt( 'auth' ) ), 0, 32 );
		$g_key  = 'jona_rl_all_' . $bucket;
		$ip_n   = (int) get_transient( $ip_key );
		$g_n    = (int) get_transient( $g_key );
		if ( $ip_n >= self::LIMIT_PER_IP || $g_n >= self::LIMIT_GLOBAL ) {
			return false;
		}
		set_transient( $ip_key, $ip_n + 1, HOUR_IN_SECONDS );
		set_transient( $g_key, $g_n + 1, HOUR_IN_SECONDS );
		return true;
	}

	private static function store( array $d ): int {
		$subjects = self::subjects();
		$id       = wp_insert_post(
			array(
				'post_type'    => self::CPT,
				'post_status'  => 'private',
				'post_title'   => $subjects[ $d['subject'] ] . ' — ' . $d['name'],
				'post_content' => $d['message'],
				'post_author'  => 0,
				'meta_input'   => array(
					'_jona_name'       => $d['name'],
					'_jona_email'      => $d['email'],
					'_jona_phone'      => $d['phone'],
					'_jona_subject'    => $d['subject'],
					'_jona_consent_at' => gmdate( 'c' ),
				),
			),
			true
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	private static function notify( int $id, array $d ) {
		$to = (string) Jona_Settings::get( 'inbox_email' );
		$to = is_email( $to ) ? $to : (string) Jona_Settings::get( 'contact_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$subjects = self::subjects();
		$label    = $subjects[ $d['subject'] ];
		$station  = (string) Jona_Settings::get( 'name', 'Jona Radio' );
		$is_prayer = 'prayer' === $d['subject'];
		$link     = admin_url( 'post.php?post=' . $id . '&action=edit' );

		$lines = array(
			/* translators: %s: subject label */
			sprintf( __( 'Nouveau message via le site : %s', 'jona-radio' ), $label ),
			'',
		);
		if ( $is_prayer && ! Jona_Settings::get( 'prayer_in_email' ) ) {
			$lines[] = __( 'Une nouvelle demande de prière a été reçue. Pour protéger la confidentialité de la personne, son contenu est consultable uniquement dans le tableau de bord :', 'jona-radio' );
			$lines[] = $link;
		} else {
			$lines[] = __( 'Nom :', 'jona-radio' ) . ' ' . $d['name'];
			$lines[] = __( 'Email :', 'jona-radio' ) . ' ' . $d['email'];
			if ( '' !== $d['phone'] ) {
				$lines[] = __( 'Téléphone :', 'jona-radio' ) . ' ' . $d['phone'];
			}
			$lines[] = '';
			$lines[] = $d['message'];
			$lines[] = '';
			$lines[] = __( 'Voir dans le tableau de bord :', 'jona-radio' ) . ' ' . $link;
		}

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( ! $is_prayer || Jona_Settings::get( 'prayer_in_email' ) ) {
			$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', '"' ), '', $d['name'] ) . ' <' . $d['email'] . '>';
		}
		$sent = wp_mail( $to, sprintf( '[%s] %s', $station, $label ), implode( "\n", $lines ), $headers );
		update_post_meta( $id, '_jona_email_sent', $sent ? 1 : 0 );
	}

	/** Daily: deletes messages older than the configured retention. */
	public static function purge(): int {
		$days = max( 1, (int) Jona_Settings::get( 'retention_days', 180 ) );
		$ids  = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'any',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'before'    => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
						'column'    => 'post_date_gmt',
						'inclusive' => true,
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		return count( $ids );
	}

	/* ---------------------------------------------------------------- admin */

	public static function admin_boxes( WP_Post $post ) {
		remove_meta_box( 'submitdiv', self::CPT, 'side' );
		remove_meta_box( 'slugdiv', self::CPT, 'normal' );
		add_meta_box( 'jona_inquiry', __( 'Message', 'jona-radio' ), array( __CLASS__, 'render_box' ), self::CPT, 'normal', 'high' );
	}

	public static function render_box( WP_Post $post ) {
		$subjects = self::subjects();
		$subject  = (string) get_post_meta( $post->ID, '_jona_subject', true );
		$rows     = array(
			__( 'Reçu le', 'jona-radio' )   => get_date_from_gmt( $post->post_date_gmt, 'd/m/Y H:i' ),
			__( 'Objet', 'jona-radio' )     => $subjects[ $subject ] ?? $subject,
			__( 'Nom', 'jona-radio' )       => get_post_meta( $post->ID, '_jona_name', true ),
			__( 'Email', 'jona-radio' )     => get_post_meta( $post->ID, '_jona_email', true ),
			__( 'Téléphone', 'jona-radio' ) => get_post_meta( $post->ID, '_jona_phone', true ),
			__( 'Notification email', 'jona-radio' ) => get_post_meta( $post->ID, '_jona_email_sent', true ) ? __( 'envoyée', 'jona-radio' ) : __( 'non envoyée — vérifier la configuration email', 'jona-radio' ),
		);
		echo '<table class="form-table" role="presentation">';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
		}
		echo '</table><div class="jona-inquiry-body">' . esc_html( $post->post_content ) . '</div>';
		$email = (string) get_post_meta( $post->ID, '_jona_email', true );
		echo '<p>';
		if ( is_email( $email ) ) {
			echo '<a class="button button-primary" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html__( 'Répondre par email', 'jona-radio' ) . '</a> ';
		}
		if ( current_user_can( 'delete_jona_inquiries' ) ) {
			echo '<a class="button" href="' . esc_url( get_delete_post_link( $post->ID, '', true ) ) . '">' . esc_html__( 'Supprimer définitivement', 'jona-radio' ) . '</a>';
		}
		echo '</p><p class="description">' . esc_html(
			sprintf(
				/* translators: %d days */
				__( 'Ce message sera supprimé automatiquement après %d jours.', 'jona-radio' ),
				(int) Jona_Settings::get( 'retention_days', 180 )
			)
		) . '</p>';
	}

	public static function columns( $cols ) {
		return array(
			'cb'           => $cols['cb'] ?? '',
			'title'        => __( 'Message', 'jona-radio' ),
			'jona_subject' => __( 'Objet', 'jona-radio' ),
			'jona_email'   => __( 'Email', 'jona-radio' ),
			'date'         => __( 'Reçu le', 'jona-radio' ),
		);
	}

	public static function column( $col, $post_id ) {
		if ( 'jona_subject' === $col ) {
			$s = self::subjects();
			$v = (string) get_post_meta( $post_id, '_jona_subject', true );
			echo esc_html( $s[ $v ] ?? $v );
		} elseif ( 'jona_email' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_jona_email', true ) );
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CPT === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Lire', 'jona-radio' ) . '</a>';
			}
		}
		return $actions;
	}

	/* ------------------------------------------------- privacy (GDPR tools) */

	public static function register_exporter( $exporters ) {
		$exporters['jona-inquiries'] = array(
			'exporter_friendly_name' => __( 'Messages du formulaire Jona Radio', 'jona-radio' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['jona-inquiries'] = array(
			'eraser_friendly_name' => __( 'Messages du formulaire Jona Radio', 'jona-radio' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	private static function by_email( string $email ): array {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'meta_key'       => '_jona_email', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	public static function export( $email, $page = 1 ) {
		$items = array();
		foreach ( self::by_email( (string) $email ) as $p ) {
			$items[] = array(
				'group_id'    => 'jona-inquiries',
				'group_label' => __( 'Messages envoyés à Jona Radio', 'jona-radio' ),
				'item_id'     => 'jona-inquiry-' . $p->ID,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'jona-radio' ),
						'value' => $p->post_date,
					),
					array(
						'name'  => __( 'Nom', 'jona-radio' ),
						'value' => get_post_meta( $p->ID, '_jona_name', true ),
					),
					array(
						'name'  => __( 'Message', 'jona-radio' ),
						'value' => $p->post_content,
					),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	public static function erase( $email, $page = 1 ) {
		$posts = self::by_email( (string) $email );
		foreach ( $posts as $p ) {
			wp_delete_post( $p->ID, true );
		}
		return array(
			'items_removed'  => count( $posts ),
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
