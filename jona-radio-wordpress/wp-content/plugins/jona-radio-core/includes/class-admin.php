<?php
/**
 * "Jona Radio" admin area: overview, station settings and launch readiness.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Admin {

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'menu_late' ), 99 );
	}

	public static function menu() {
		add_menu_page(
			__( 'Jona Radio', 'jona-radio' ),
			__( 'Jona Radio', 'jona-radio' ),
			'edit_posts',
			'jona-radio',
			array( __CLASS__, 'overview' ),
			'dashicons-format-audio',
			3
		);
		add_submenu_page( 'jona-radio', __( 'Vue d’ensemble', 'jona-radio' ), __( 'Vue d’ensemble', 'jona-radio' ), 'edit_posts', 'jona-radio', array( __CLASS__, 'overview' ) );
	}

	public static function menu_late() {
		add_submenu_page( 'jona-radio', __( 'Réglages de la station', 'jona-radio' ), __( 'Réglages de la station', 'jona-radio' ), 'manage_jona_station', Jona_Settings::PAGE, array( 'Jona_Settings', 'render_page' ) );
	}

	/** Launch checklist derived from real configuration (handoff sections 13–14). */
	public static function checklist(): array {
		$s     = Jona_Settings::all();
		$page  = static function ( $slug ) {
			$p = get_page_by_path( $slug, OBJECT, 'page' );
			return $p && 'publish' === $p->post_status;
		};
		$count = static function ( $type ) {
			$c = wp_count_posts( $type );
			return $c ? (int) $c->publish : 0;
		};
		return array(
			array( __( 'Logo officiel haute résolution', 'jona-radio' ), (bool) $s['logo_id'] ),
			array( __( 'URL du flux vérifiée', 'jona-radio' ), '' !== $s['stream_url'] ),
			array( __( 'Métadonnées du flux (facultatif)', 'jona-radio' ), 'none' !== $s['metadata_format'] && '' !== $s['metadata_url'], true ),
			array( __( 'Grille hebdomadaire réelle', 'jona-radio' ), $count( 'jona_schedule' ) > 0 ),
			array( __( 'Programmes publiés', 'jona-radio' ), $count( 'jona_program' ) > 0 ),
			array( __( 'Profils de l’équipe (photos et biographies)', 'jona-radio' ), $count( 'jona_presenter' ) > 0 ),
			array( __( 'Enseignements initiaux', 'jona-radio' ), $count( 'jona_teaching' ) > 0 ),
			array( __( 'Événements initiaux', 'jona-radio' ), $count( 'jona_event' ) > 0, true ),
			array( __( 'Téléphone public', 'jona-radio' ), '' !== $s['contact_phone'] ),
			array( __( 'Liens Facebook / Instagram / YouTube', 'jona-radio' ), '' !== $s['social_facebook'] || '' !== $s['social_instagram'] || '' !== $s['social_youtube'] ),
			array( __( 'Page « À propos » approuvée et publiée', 'jona-radio' ), $page( 'a-propos' ) ),
			array( __( 'Politique de confidentialité publiée', 'jona-radio' ), $page( 'politique-de-confidentialite' ) ),
			array( __( 'Mentions légales publiées', 'jona-radio' ), $page( 'mentions-legales' ) ),
			array( __( 'Visuel de secours du lecteur', 'jona-radio' ), (bool) $s['artwork_id'] ),
			array( __( 'Email d’envoi authentifié (FluentSMTP ou équivalent)', 'jona-radio' ), defined( 'FLUENTMAIL_PLUGIN_VERSION' ) || has_action( 'phpmailer_init' ) ),
			array( __( 'Extension SEO unique (Rank Math ou Yoast)', 'jona-radio' ), Jona_SEO::has_seo_plugin(), true ),
			array( __( 'Environnement de production', 'jona-radio' ), Jona_Security::is_production(), true ),
			array( __( 'Indexation autorisée (Réglages › Lecture)', 'jona-radio' ), (bool) get_option( 'blog_public' ), true ),
			array( __( 'CSP en mode « appliquer »', 'jona-radio' ), 'enforce' === $s['csp_mode'], true ),
		);
	}

	public static function overview() {
		$cn    = Jona_Schedule::current_and_next();
		$live  = Jona_Live::status();
		$names = array(
			'online'         => __( 'En ligne (selon les métadonnées)', 'jona-radio' ),
			'offline'        => __( 'Hors ligne (selon les métadonnées)', 'jona-radio' ),
			'unknown'        => __( 'Inconnu (pas de métadonnées exploitables)', 'jona-radio' ),
			'not_configured' => __( 'Flux non configuré', 'jona-radio' ),
		);
		$fmt   = static function ( $occ ) {
			if ( ! $occ || ! $occ['program'] ) {
				return '—';
			}
			return $occ['program']['title'] . ' · ' . $occ['local']['start'] . '–' . $occ['local']['end'] . ' (' . $occ['local']['date'] . ')';
		};
		?>
		<div class="wrap jona-admin">
			<h1><?php esc_html_e( 'Jona Radio — vue d’ensemble', 'jona-radio' ); ?></h1>
			<?php if ( ! Jona_Security::is_production() ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s environment */ __( 'Environnement : %s. Le site est exclu des moteurs de recherche.', 'jona-radio' ), wp_get_environment_type() ) ); ?></p></div>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Antenne', 'jona-radio' ); ?></h2>
			<table class="widefat striped" style="max-width:820px">
				<tbody>
					<tr><th><?php esc_html_e( 'État du flux', 'jona-radio' ); ?></th><td><?php echo esc_html( $names[ $live['status'] ] ); ?></td></tr>
					<?php if ( $live['now_playing'] ) : ?>
						<tr><th><?php esc_html_e( 'Titre diffusé', 'jona-radio' ); ?></th><td><?php echo esc_html( trim( $live['now_playing']['artist'] . ' — ' . $live['now_playing']['title'], ' —' ) ); ?></td></tr>
					<?php endif; ?>
					<tr><th><?php esc_html_e( 'Programme prévu maintenant', 'jona-radio' ); ?></th><td><?php echo esc_html( $fmt( $cn['current'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Programme suivant', 'jona-radio' ); ?></th><td><?php echo esc_html( $fmt( $cn['next'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Fuseau horaire', 'jona-radio' ); ?></th><td><?php echo esc_html( Jona_Settings::timezone() ); ?></td></tr>
				</tbody>
			</table>
			<p>
				<?php if ( current_user_can( 'edit_jona_schedules' ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=jona_schedule' ) ); ?>"><?php esc_html_e( 'Gérer la grille', 'jona-radio' ); ?></a>
				<?php endif; ?>
				<?php if ( current_user_can( 'manage_jona_station' ) ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Jona_Settings::PAGE ) ); ?>"><?php esc_html_e( 'Réglages de la station', 'jona-radio' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( home_url( '/direct/' ) ); ?>"><?php esc_html_e( 'Voir la page du direct', 'jona-radio' ); ?></a>
			</p>

			<?php if ( current_user_can( 'view_jona_launch' ) ) : ?>
				<h2><?php esc_html_e( 'Préparation du lancement', 'jona-radio' ); ?></h2>
				<p><?php esc_html_e( 'Éléments attendus avant la mise en ligne. Le lancement reste soumis à l’approbation de la direction des opérations.', 'jona-radio' ); ?></p>
				<table class="widefat striped jona-launch" style="max-width:820px">
					<tbody>
					<?php foreach ( self::checklist() as $item ) : ?>
						<tr>
							<td style="width:2.5em"><?php echo $item[1] ? '<span class="ok" aria-label="' . esc_attr__( 'Fait', 'jona-radio' ) . '">✓</span>' : '<span class="todo" aria-label="' . esc_attr__( 'À faire', 'jona-radio' ) . '">✗</span>'; ?></td>
							<td><?php echo esc_html( $item[0] ); ?><?php echo ! empty( $item[2] ) ? ' <em>(' . esc_html__( 'recommandé', 'jona-radio' ) . ')</em>' : ''; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
