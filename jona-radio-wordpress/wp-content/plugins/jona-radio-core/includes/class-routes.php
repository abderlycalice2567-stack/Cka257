<?php
/**
 * Routes that are not plain posts/pages: /direct, /recherche and
 * /evenements/archives (handoff section 2).
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Routes {

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'add_rules' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_native_search' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ) );
		add_filter( 'redirect_canonical', array( __CLASS__, 'no_canonical_redirect' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'light_main_query' ) );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'sitemap_post_types' ) );
	}

	public static function add_rules() {
		add_rewrite_rule( '^direct/?$', 'index.php?jona_route=direct', 'top' );
		add_rewrite_rule( '^recherche/?$', 'index.php?jona_route=recherche', 'top' );
		add_rewrite_rule( '^recherche/page/([0-9]+)/?$', 'index.php?jona_route=recherche&paged=$matches[1]', 'top' );
		add_rewrite_rule( '^evenements/archives/?$', 'index.php?post_type=jona_event&jona_scope=past', 'top' );
		add_rewrite_rule( '^evenements/archives/page/([0-9]+)/?$', 'index.php?post_type=jona_event&jona_scope=past&paged=$matches[1]', 'top' );
	}

	public static function maybe_flush() {
		if ( get_option( 'jona_flush_rewrites' ) ) {
			delete_option( 'jona_flush_rewrites' );
			flush_rewrite_rules();
		}
	}

	public static function query_vars( $vars ) {
		$vars[] = 'jona_route';
		$vars[] = 'jona_scope';
		return $vars;
	}

	/** Virtual routes must not be "corrected" by canonical redirects. */
	public static function no_canonical_redirect( $redirect ) {
		return '' !== self::current() ? false : $redirect;
	}

	/** Virtual routes render their own queries; keep the unused main query minimal. */
	public static function light_main_query( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && '' !== (string) $q->get( 'jona_route' ) ) {
			$q->set( 'posts_per_page', 1 );
			$q->set( 'no_found_rows', true );
		}
	}

	public static function current(): string {
		return (string) get_query_var( 'jona_route' );
	}

	/** WordPress' ?s= search goes to the French /recherche page. */
	public static function redirect_native_search() {
		if ( is_search() && ! is_admin() && '' === self::current() ) {
			wp_safe_redirect( add_query_arg( 'q', rawurlencode( get_search_query( false ) ), home_url( '/recherche/' ) ), 301 );
			exit;
		}
	}

	public static function template( $template ) {
		$route = self::current();
		if ( '' === $route ) {
			return $template;
		}
		// These routes are not 404s even though no post matched.
		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_home = false;
		status_header( 200 );

		$file  = 'direct' === $route ? 'templates/direct.php' : 'templates/search.php';
		$theme = locate_template( $file );
		return $theme ? $theme : JONA_CORE_DIR . 'templates/fallback.php';
	}

	public static function title( $title ) {
		$route = self::current();
		$name  = (string) Jona_Settings::get( 'name', 'Jona Radio' );
		if ( 'direct' === $route ) {
			return __( 'Écouter en direct', 'jona-radio' ) . ' | ' . $name;
		}
		if ( 'recherche' === $route ) {
			return __( 'Recherche', 'jona-radio' ) . ' | ' . $name;
		}
		if ( is_post_type_archive( 'jona_event' ) && 'past' === get_query_var( 'jona_scope' ) ) {
			return __( 'Archives des événements', 'jona-radio' ) . ' | ' . $name;
		}
		return $title;
	}

	public static function body_class( $classes ) {
		$route = self::current();
		if ( $route ) {
			$classes[] = 'route-' . sanitize_html_class( $route );
		}
		return $classes;
	}

	/** Keep users and schedule slots out of the XML sitemap. */
	public static function sitemap_providers( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	public static function sitemap_post_types( $types ) {
		unset( $types['jona_schedule'], $types['jona_inquiry'] );
		return $types;
	}
}
