<?php
/**
 * Jona Radio theme. Presentation only: content types, schedule, API and forms
 * live in the jona-radio-core plugin.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

define( 'JONA_THEME_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/template-tags.php';

add_action( 'after_setup_theme', 'jona_theme_setup' );
function jona_theme_setup() {
	load_theme_textdomain( 'jona-radio', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 360, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );
	register_nav_menus(
		array(
			'primary' => __( 'Navigation principale', 'jona-radio' ),
			'footer'  => __( 'Liens du pied de page', 'jona-radio' ),
		)
	);
	add_image_size( 'jona-card', 720, 450, true );
	add_image_size( 'jona-square', 600, 600, true );
}

add_action( 'wp_enqueue_scripts', 'jona_theme_assets' );
function jona_theme_assets() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'jona-main', $uri . '/assets/css/main.css', array(), JONA_THEME_VERSION . '.' . filemtime( $dir . '/assets/css/main.css' ) );
	wp_enqueue_script(
		'jona-app',
		$uri . '/assets/js/app.js',
		array(),
		JONA_THEME_VERSION . '.' . filemtime( $dir . '/assets/js/app.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$artwork = jona_theme_artwork();
	$data    = array(
		'api'         => esc_url_raw( rest_url( 'jona/v1/' ) ),
		'home'        => esc_url_raw( home_url( '/' ) ),
		'liveUrl'     => esc_url_raw( home_url( '/direct/' ) ),
		'streamUrl'   => jona_theme_setting( 'stream_url' ),
		'stationName' => jona_theme_setting( 'name', get_bloginfo( 'name' ) ),
		'slogan'      => jona_theme_setting( 'slogan' ),
		'artwork'     => $artwork ? $artwork['url'] : '',
		'analytics'   => '' !== jona_theme_setting( 'ga4_id' ),
		'i18n'        => array(
			'idle'         => __( 'Prêt à écouter', 'jona-radio' ),
			'connecting'   => __( 'Connexion…', 'jona-radio' ),
			'buffering'    => __( 'Reconnexion…', 'jona-radio' ),
			'live'         => __( 'En direct', 'jona-radio' ),
			'playing'      => __( 'Lecture', 'jona-radio' ),
			'paused'       => __( 'En pause', 'jona-radio' ),
			'error'        => __( 'Flux indisponible', 'jona-radio' ),
			'offline'      => __( 'Pas de connexion internet', 'jona-radio' ),
			'unavailable'  => __( 'Direct bientôt disponible', 'jona-radio' ),
			'play'         => __( 'Écouter le direct', 'jona-radio' ),
			'pause'        => __( 'Mettre en pause', 'jona-radio' ),
			'playItem'     => __( 'Écouter', 'jona-radio' ),
			'retry'        => __( 'Réessayer', 'jona-radio' ),
			'retrying'     => __( 'Nouvelle tentative dans %s s…', 'jona-radio' ),
			'errorHelp'    => __( 'Le flux ne répond pas. Vérifiez votre connexion ou réessayez dans un instant.', 'jona-radio' ),
			'scheduled'    => __( 'Programmé', 'jona-radio' ),
			'scheduledNow' => __( 'Prévu maintenant', 'jona-radio' ),
			'next'         => __( 'Ensuite', 'jona-radio' ),
			'onAir'        => __( 'Titre en cours', 'jona-radio' ),
			'noSchedule'   => __( 'Grille des programmes à venir', 'jona-radio' ),
			'mute'         => __( 'Couper le son', 'jona-radio' ),
			'unmute'       => __( 'Rétablir le son', 'jona-radio' ),
			'copied'       => __( 'Lien copié', 'jona-radio' ),
			'shareTitle'   => __( 'Écoutez Jona Radio en direct', 'jona-radio' ),
			'pageLoaded'   => __( 'Page chargée : %s', 'jona-radio' ),
			'sending'      => __( 'Envoi en cours…', 'jona-radio' ),
			'sendError'    => __( 'Votre message n’a pas pu être envoyé. Réessayez ou écrivez-nous par email.', 'jona-radio' ),
		),
	);
	wp_add_inline_script( 'jona-app', 'window.JonaRadio=' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

	$ga = jona_theme_setting( 'ga4_id' );
	if ( '' !== $ga && preg_match( '/^G-[A-Z0-9]{4,16}$/', $ga ) ) {
		wp_enqueue_script( 'jona-gtag', 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ga ), array(), null, array( 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_add_inline_script(
			'jona-gtag',
			'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config",' . wp_json_encode( $ga ) . ',{anonymize_ip:true,allow_google_signals:false,allow_ad_personalization_signals:false});',
			'before'
		);
	}

	// No comments anywhere on this site.
	wp_dequeue_script( 'comment-reply' );
}

/** Preload the two Latin font files used above the fold. */
add_action( 'wp_head', 'jona_theme_preload_fonts', 1 );
function jona_theme_preload_fonts() {
	$uri = get_template_directory_uri() . '/assets/fonts/';
	foreach ( array( 'inter-latin-wght-normal.woff2', 'playfair-display-latin-wght-normal.woff2' ) as $file ) {
		echo '<link rel="preload" href="' . esc_url( $uri . $file ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
	echo '<meta name="theme-color" content="#10233F">' . "\n";
}

/** Comments are not part of the scope. */
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

add_filter( 'excerpt_length', static fn() => 28 );
add_filter( 'excerpt_more', static fn() => '…' );

/** Teaching archive filters: ?categorie=slug narrows to a category. */
add_action( 'pre_get_posts', 'jona_theme_archive_filters', 20 );
function jona_theme_archive_filters( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	$cat = isset( $_GET['categorie'] ) ? sanitize_title( wp_unslash( $_GET['categorie'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $cat ) {
		return;
	}
	$map = array(
		'jona_teaching' => 'jona_teaching_cat',
		'jona_program'  => 'jona_program_cat',
		'jona_event'    => 'jona_event_cat',
	);
	foreach ( $map as $type => $tax ) {
		if ( $q->is_post_type_archive( $type ) ) {
			$q->set(
				'tax_query',
				array(
					array(
						'taxonomy' => $tax,
						'field'    => 'slug',
						'terms'    => $cat,
					),
				)
			);
		}
	}
}

/** Taxonomy archives reuse the post type archive templates. */
add_filter( 'taxonomy_template', 'jona_theme_taxonomy_template' );
function jona_theme_taxonomy_template( $template ) {
	$map = array(
		'jona_teaching_cat' => 'archive-jona_teaching.php',
		'jona_program_cat'  => 'archive-jona_program.php',
		'jona_event_cat'    => 'archive-jona_event.php',
	);
	foreach ( $map as $tax => $file ) {
		if ( is_tax( $tax ) ) {
			$found = locate_template( $file );
			return $found ? $found : $template;
		}
	}
	return $template;
}
