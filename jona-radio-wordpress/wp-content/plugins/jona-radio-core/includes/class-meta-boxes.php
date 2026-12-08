<?php
/**
 * Editing screens for custom fields (one meta box per content type).
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Meta_Boxes {

	const NONCE = 'jona_fields_nonce';

	public static function boot() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function add() {
		$titles = array(
			'jona_program'   => __( 'Détails du programme', 'jona-radio' ),
			'jona_presenter' => __( 'Profil', 'jona-radio' ),
			'jona_schedule'  => __( 'Créneau de la grille', 'jona-radio' ),
			'jona_teaching'  => __( 'Détails de l’enseignement', 'jona-radio' ),
			'jona_event'     => __( 'Date, lieu et statut', 'jona-radio' ),
			'jona_episode'   => __( 'Détails de l’épisode', 'jona-radio' ),
		);
		foreach ( $titles as $type => $title ) {
			add_meta_box( 'jona_fields', $title, array( __CLASS__, 'render' ), $type, 'normal', 'high' );
		}
	}

	public static function render( WP_Post $post ) {
		$fields = Jona_Fields::for_type( $post->post_type );
		wp_nonce_field( 'jona_save_' . $post->ID, self::NONCE );
		$is_new = 'auto-draft' === $post->post_status;

		if ( 'jona_schedule' === $post->post_type ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s timezone */
					__( 'Les heures sont celles de la station (%s). Deux créneaux hebdomadaires actifs ne peuvent pas se chevaucher : utilisez une exception pour une modification ponctuelle.', 'jona-radio' ),
					Jona_Settings::timezone()
				)
			) . '</p>';
		}

		echo '<table class="form-table jona-fields" role="presentation">';
		foreach ( $fields as $key => $def ) {
			$value = Jona_Fields::get( $post->ID, $key );
			if ( $is_new ) {
				if ( 'active' === $key ) {
					$value = 1;
				} elseif ( 'event_status' === $key ) {
					$value = 'scheduled';
				}
			}
			$id = 'jona_field_' . $key;
			printf( '<tr class="jona-field jona-field--%s"><th scope="row"><label for="%s">%s%s</label></th><td>', esc_attr( $key ), esc_attr( $id ), esc_html( $def['label'] ), ! empty( $def['required'] ) ? ' <span aria-hidden="true">*</span>' : '' );
			Jona_Fields::render_control( $def['type'], $id, 'jona_fields[' . $key . ']', $value, $def['options'] ?? ( $def['post_type'] ?? array() ) );
			if ( ! empty( $def['help'] ) ) {
				echo '<p class="description">' . esc_html( $def['help'] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}

	public static function save( int $post_id, WP_Post $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'jona_save_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$fields = Jona_Fields::for_type( $post->post_type );
		if ( ! $fields ) {
			return;
		}
		$input  = isset( $_POST['jona_fields'] ) && is_array( $_POST['jona_fields'] ) ? wp_unslash( $_POST['jona_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		$errors = array();
		$values = array();
		foreach ( $fields as $key => $def ) {
			list( $value, $error ) = Jona_Fields::sanitize( $def, $input[ $key ] ?? null );
			if ( $error ) {
				$errors[] = $error;
			}
			$values[ $key ] = $value;
		}

		$errors = array_merge( $errors, self::validate( $post->post_type, $values, $fields ) );

		foreach ( $values as $key => $value ) {
			if ( '' === $value || array() === $value ) {
				delete_post_meta( $post_id, Jona_Fields::meta_key( $key ) );
			} else {
				update_post_meta( $post_id, Jona_Fields::meta_key( $key ), $value );
			}
		}

		/**
		 * Lets modules add cross-record validation (schedule overlaps). Return error strings.
		 */
		$errors = apply_filters( 'jona_validate_post', $errors, $post_id, $post, $values );

		if ( $errors ) {
			self::flash( $errors );
			if ( in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
				self::unpublish( $post_id );
			}
		}
		do_action( 'jona_fields_saved', $post_id, $post, $values );
	}

	/** Field-level rules that concern one record. */
	private static function validate( string $type, array $v, array $fields ): array {
		$errors = array();
		foreach ( $fields as $key => $def ) {
			if ( ! empty( $def['required'] ) && ( '' === $v[ $key ] || 0 === $v[ $key ] ) ) {
				/* translators: %s field label */
				$errors[] = sprintf( __( '« %s » est obligatoire.', 'jona-radio' ), $def['label'] );
			}
		}
		if ( 'jona_schedule' === $type ) {
			if ( 'recurring' === $v['slot_type'] && ! $v['program_id'] ) {
				$errors[] = __( 'Un créneau hebdomadaire doit être lié à un programme.', 'jona-radio' );
			}
			if ( 'override' === $v['slot_type'] && '' === $v['date'] ) {
				$errors[] = __( 'Une exception doit avoir une date.', 'jona-radio' );
			}
			if ( '' !== $v['start'] && $v['start'] === $v['end'] ) {
				$errors[] = __( 'Le début et la fin ne peuvent pas être identiques.', 'jona-radio' );
			}
			if ( '' !== $v['from'] && '' !== $v['until'] && $v['from'] > $v['until'] ) {
				$errors[] = __( 'La date de fin de validité précède la date de début.', 'jona-radio' );
			}
		}
		if ( 'jona_event' === $type && '' !== $v['end'] && '' !== $v['start'] && (int) $v['end'] < (int) $v['start'] ) {
			$errors[] = __( 'La fin de l’événement précède son début.', 'jona-radio' );
		}
		return $errors;
	}

	/** Reverts an invalid record to draft so it never appears publicly. */
	public static function unpublish( int $post_id ) {
		remove_action( 'save_post', array( __CLASS__, 'save' ), 10 );
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		self::flash( array( __( 'Le contenu a été remis en brouillon tant que ces erreurs ne sont pas corrigées.', 'jona-radio' ) ) );
	}

	public static function flash( array $messages ) {
		$key      = 'jona_notices_' . get_current_user_id();
		$existing = get_transient( $key );
		$existing = is_array( $existing ) ? $existing : array();
		set_transient( $key, array_values( array_unique( array_merge( $existing, $messages ) ) ), 120 );
	}

	public static function notices() {
		$key      = 'jona_notices_' . get_current_user_id();
		$messages = get_transient( $key );
		if ( ! is_array( $messages ) || ! $messages ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error"><ul>';
		foreach ( $messages as $m ) {
			echo '<li>' . esc_html( $m ) . '</li>';
		}
		echo '</ul></div>';
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( isset( Jona_Roles::TYPES[ $screen->post_type ] ) || false !== strpos( (string) $hook, 'jona' ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'jona-admin', JONA_CORE_URL . 'assets/admin.js', array( 'jquery' ), JONA_CORE_VERSION, true );
		wp_localize_script(
			'jona-admin',
			'JonaAdmin',
			array(
				'pick'  => __( 'Choisir', 'jona-radio' ),
				'title' => __( 'Sélectionner une image', 'jona-radio' ),
			)
		);
		wp_enqueue_style( 'jona-admin', JONA_CORE_URL . 'assets/admin.css', array(), JONA_CORE_VERSION );
	}
}
