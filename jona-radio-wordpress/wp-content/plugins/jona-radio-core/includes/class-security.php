<?php
/**
 * Security hardening (handoff section 10): response headers, CSP with nonces,
 * optional HSTS, XML-RPC off, user enumeration closed, staging kept out of
 * search engines.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Security {

	/** @var string|null */
	private static $nonce = null;

	public static function boot() {
		add_action( 'send_headers', array( __CLASS__, 'headers' ) );
		add_filter( 'wp_script_attributes', array( __CLASS__, 'nonce_attr' ) );
		add_filter( 'wp_inline_script_attributes', array( __CLASS__, 'nonce_attr' ) );
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_filter( 'wp_headers', array( __CLASS__, 'drop_pingback' ) );
		add_filter( 'rest_endpoints', array( __CLASS__, 'restrict_users_endpoint' ) );
		add_action( 'template_redirect', array( __CLASS__, 'block_author_enumeration' ), 1 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 10, 2 );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		add_filter( 'the_generator', '__return_empty_string' );
	}

	public static function is_production(): bool {
		return 'production' === wp_get_environment_type();
	}

	public static function nonce(): string {
		if ( null === self::$nonce ) {
			self::$nonce = base64_encode( random_bytes( 18 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}
		return self::$nonce;
	}

	public static function nonce_attr( $attributes ) {
		if ( ! is_admin() && 'off' !== Jona_Settings::get( 'csp_mode' ) ) {
			$attributes['nonce'] = self::nonce();
		}
		return $attributes;
	}

	public static function headers() {
		if ( is_admin() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
		if ( is_ssl() && Jona_Settings::get( 'hsts' ) ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
		if ( ! self::is_production() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
		$mode = (string) Jona_Settings::get( 'csp_mode' );
		if ( 'off' !== $mode ) {
			$name = 'enforce' === $mode ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
			header( $name . ': ' . self::csp() );
		}
	}

	/** Builds the policy from configured hosts (stream, metadata, analytics, video). */
	public static function csp(): string {
		$origin = static function ( string $url ): string {
			$p = wp_parse_url( $url );
			if ( empty( $p['host'] ) ) {
				return '';
			}
			return 'https://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
		};
		$media   = array( "'self'", 'blob:' );
		$connect = array( "'self'" );
		$stream  = $origin( (string) Jona_Settings::get( 'stream_url' ) );
		if ( $stream ) {
			$media[]   = $stream;
			$connect[] = $stream;
		}
		// Teaching / episode audio may be hosted elsewhere over HTTPS.
		$media[] = 'https:';
		$script  = array( "'self'", "'nonce-" . self::nonce() . "'", "'strict-dynamic'", 'https:' );
		$img     = array( "'self'", 'data:', 'https:' );
		if ( Jona_Settings::get( 'ga4_id' ) ) {
			$connect[] = 'https://*.google-analytics.com';
			$connect[] = 'https://*.analytics.google.com';
			$connect[] = 'https://www.googletagmanager.com';
		}
		$directives = array(
			'default-src'     => array( "'self'" ),
			'script-src'      => $script,
			'style-src'       => array( "'self'", "'unsafe-inline'" ),
			'img-src'         => $img,
			'font-src'        => array( "'self'", 'data:' ),
			'media-src'       => $media,
			'connect-src'     => $connect,
			'frame-src'       => array( 'https://www.youtube-nocookie.com', 'https://player.vimeo.com' ),
			'object-src'      => array( "'none'" ),
			'base-uri'        => array( "'self'" ),
			'form-action'     => array( "'self'" ),
			'frame-ancestors' => array( "'self'" ),
		);
		if ( is_ssl() ) {
			$directives['upgrade-insecure-requests'] = array();
		}
		$directives = apply_filters( 'jona_csp_directives', $directives );
		$parts      = array();
		foreach ( $directives as $k => $v ) {
			$parts[] = trim( $k . ' ' . implode( ' ', array_unique( $v ) ) );
		}
		return implode( '; ', $parts );
	}

	public static function drop_pingback( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/** Anonymous visitors cannot list user accounts through the REST API. */
	public static function restrict_users_endpoint( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	public static function block_author_enumeration() {
		if ( ! is_user_logged_in() && ( is_author() || isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	public static function robots( array $robots ): array {
		if ( ! self::is_production() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}

	public static function robots_txt( $output, $public ) {
		if ( ! self::is_production() ) {
			return "User-agent: *\nDisallow: /\n";
		}
		return $output;
	}
}
