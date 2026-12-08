<?php
/**
 * Plugin Name:       Jona Radio — Fonctionnalités
 * Description:       Logique métier de Jona Radio : programmes, grille, enseignements, événements, direct, API jona/v1, formulaire de contact, rôles et sécurité. Indépendant du thème.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Jona Consulting
 * License:           GPL-2.0-or-later
 * Text Domain:       jona-radio
 * Domain Path:       /languages
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

define( 'JONA_CORE_VERSION', '1.0.0' );
define( 'JONA_CORE_FILE', __FILE__ );
define( 'JONA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'JONA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once JONA_CORE_DIR . 'includes/class-schedule-engine.php';
require_once JONA_CORE_DIR . 'includes/class-settings.php';
require_once JONA_CORE_DIR . 'includes/class-roles.php';
require_once JONA_CORE_DIR . 'includes/class-fields.php';
require_once JONA_CORE_DIR . 'includes/class-post-types.php';
require_once JONA_CORE_DIR . 'includes/class-meta-boxes.php';
require_once JONA_CORE_DIR . 'includes/class-schedule.php';
require_once JONA_CORE_DIR . 'includes/class-events.php';
require_once JONA_CORE_DIR . 'includes/class-live.php';
require_once JONA_CORE_DIR . 'includes/class-rest.php';
require_once JONA_CORE_DIR . 'includes/class-contact.php';
require_once JONA_CORE_DIR . 'includes/class-security.php';
require_once JONA_CORE_DIR . 'includes/class-seo.php';
require_once JONA_CORE_DIR . 'includes/class-routes.php';
require_once JONA_CORE_DIR . 'includes/class-admin.php';
require_once JONA_CORE_DIR . 'includes/helpers.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once JONA_CORE_DIR . 'includes/class-cli.php';
}

add_action( 'plugins_loaded', 'jona_core_boot' );

/**
 * Wires every module. Each class only registers hooks in boot().
 */
function jona_core_boot() {
	load_plugin_textdomain( 'jona-radio', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	Jona_Settings::boot();
	Jona_Roles::boot();
	Jona_Post_Types::boot();
	Jona_Meta_Boxes::boot();
	Jona_Schedule::boot();
	Jona_Events::boot();
	Jona_Live::boot();
	Jona_Rest::boot();
	Jona_Contact::boot();
	Jona_Security::boot();
	Jona_SEO::boot();
	Jona_Routes::boot();
	Jona_Admin::boot();

	// Re-run installation steps (roles, rewrite rules) after an update.
	if ( get_option( 'jona_core_version' ) !== JONA_CORE_VERSION ) {
		add_action( 'init', array( 'Jona_Core_Installer', 'upgrade' ), 99 );
	}
}

/**
 * Activation / deactivation.
 */
final class Jona_Core_Installer {

	public static function activate() {
		jona_core_boot_for_install();
		self::upgrade();
		self::create_pages();
		if ( ! wp_next_scheduled( 'jona_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'jona_daily_maintenance' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'jona_daily_maintenance' );
		flush_rewrite_rules();
	}

	public static function upgrade() {
		Jona_Roles::install();
		Jona_Post_Types::register();
		Jona_Post_Types::seed_terms();
		Jona_Routes::add_rules();
		flush_rewrite_rules();
		update_option( 'jona_core_version', JONA_CORE_VERSION );
	}

	/**
	 * Creates the editable pages. Only "Contact" is published: its content comes from
	 * verified station settings. Pages with copy that still needs approval are drafts.
	 */
	public static function create_pages() {
		$pages = array(
			'contact'                      => array(
				'title'   => __( 'Contact', 'jona-radio' ),
				'status'  => 'publish',
				'content' => '',
			),
			'a-propos'                     => array(
				'title'   => __( 'À propos', 'jona-radio' ),
				'status'  => 'draft',
				'content' => self::about_draft(),
			),
			'politique-de-confidentialite' => array(
				'title'   => __( 'Politique de confidentialité', 'jona-radio' ),
				'status'  => 'draft',
				'content' => '<!-- wp:paragraph --><p>' . esc_html__( 'Texte juridique à fournir et à faire approuver avant publication.', 'jona-radio' ) . '</p><!-- /wp:paragraph -->',
			),
			'mentions-legales'             => array(
				'title'   => __( 'Mentions légales', 'jona-radio' ),
				'status'  => 'draft',
				'content' => '<!-- wp:paragraph --><p>' . esc_html__( 'Texte juridique à fournir et à faire approuver avant publication.', 'jona-radio' ) . '</p><!-- /wp:paragraph -->',
			),
		);
		foreach ( $pages as $slug => $page ) {
			if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
				continue;
			}
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_name'    => $slug,
					'post_title'   => $page['title'],
					'post_status'  => $page['status'],
					'post_content' => $page['content'],
				)
			);
		}
		if ( ! get_option( 'wp_page_for_privacy_policy' ) || 'publish' !== get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) {
			$privacy = get_page_by_path( 'politique-de-confidentialite', OBJECT, 'page' );
			if ( $privacy ) {
				update_option( 'wp_page_for_privacy_policy', $privacy->ID );
			}
		}
	}

	/** Draft "À propos" copy from the client proposal (section 3.6), pending approval. */
	private static function about_draft() {
		$paragraphs = array(
			'Jona Radio est une radio chrétienne, éducative et socioculturelle portée par Jona Consulting. Elle offre un espace d’écoute, d’apprentissage et de partage, accessible à tous, où la foi chrétienne, l’éducation et la culture se rencontrent au service de la communauté.',
			'<strong>Notre mission</strong> — Édifier, instruire et divertir sainement les auditeurs à travers une programmation ancrée dans les valeurs chrétiennes, l’éducation et la culture.',
			'<strong>Notre objectif</strong> — Unir la foi chrétienne, l’éducation et la culture dans une plateforme d’écoute accessible.',
			'<strong>Ligne éditoriale</strong> — Enseignements bibliques, culture générale, éducation civique et valorisation du patrimoine culturel, dans le respect et la bienveillance.',
			'<strong>Direction des opérations</strong> — Allan Altero, Directeur des opérations.',
		);
		$out = '';
		foreach ( $paragraphs as $p ) {
			$out .= '<!-- wp:paragraph --><p>' . $p . '</p><!-- /wp:paragraph -->' . "\n";
		}
		return $out;
	}
}

/** Registers what activation needs before plugins_loaded hooks have fired. */
function jona_core_boot_for_install() {
	if ( ! did_action( 'plugins_loaded' ) ) {
		jona_core_boot();
	}
}

register_activation_hook( __FILE__, array( 'Jona_Core_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Jona_Core_Installer', 'deactivate' ) );
