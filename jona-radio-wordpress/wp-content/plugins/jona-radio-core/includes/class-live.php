<?php
/**
 * Live stream status. The server only reads the provider's metadata endpoint
 * (with a short timeout and cache); browsers connect to the stream directly.
 *
 * Status values:
 *   online         — metadata endpoint reports an active source
 *   offline        — metadata endpoint answered and reports no active source
 *   unknown        — no metadata configured, or the endpoint failed
 *   not_configured — no stream URL at all
 * "unknown" is never presented as offline, and nothing here is presented as
 * "live": only the browser's audio element can confirm that.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Live {

	const CACHE_KEY   = 'jona_live_status';
	const TTL_OK      = 20;
	const TTL_FAIL    = 10;
	const HTTP_TIMEOUT = 4;

	public static function boot() {
	}

	public static function status(): array {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$result = self::fetch();
		set_transient( self::CACHE_KEY, $result, 'unknown' === $result['status'] && $result['metadata_configured'] ? self::TTL_FAIL : self::TTL_OK );
		return $result;
	}

	private static function fetch(): array {
		$stream = (string) Jona_Settings::get( 'stream_url' );
		$format = (string) Jona_Settings::get( 'metadata_format' );
		$url    = (string) Jona_Settings::get( 'metadata_url' );
		$base   = array(
			'status'              => '' === $stream ? 'not_configured' : 'unknown',
			'stream_configured'   => '' !== $stream,
			'metadata_configured' => '' !== $url && 'none' !== $format,
			'now_playing'         => null,
			'source'              => 'none',
			'last_updated'        => gmdate( 'c' ),
		);
		if ( '' === $stream || ! $base['metadata_configured'] ) {
			return $base;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => self::HTTP_TIMEOUT,
				'redirection'         => 2,
				'limit_response_size' => 512 * 1024,
				'headers'             => array( 'Accept' => 'application/json' ),
				'user-agent'          => 'JonaRadio/' . JONA_CORE_VERSION . '; ' . home_url(),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return $base;
		}
		$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $json ) ) {
			return $base;
		}
		$parsed = self::parse( $format, $json, $stream );
		if ( null === $parsed ) {
			return $base;
		}
		$base['status']      = $parsed['online'] ? 'online' : 'offline';
		$base['now_playing'] = $parsed['online'] && ( '' !== $parsed['title'] || '' !== $parsed['artist'] )
			? array(
				'title'  => $parsed['title'],
				'artist' => $parsed['artist'],
			)
			: null;
		$base['source']      = 'stream_metadata';
		return $base;
	}

	/**
	 * Parses a provider payload. Returns null when the payload is not recognised.
	 *
	 * @return array{online:bool,title:string,artist:string}|null
	 */
	public static function parse( string $format, array $json, string $stream_url = '' ): ?array {
		$clean = static function ( $v ) {
			return mb_substr( trim( wp_strip_all_tags( (string) $v ) ), 0, 200 );
		};
		switch ( $format ) {
			case 'icecast':
				if ( ! isset( $json['icestats'] ) || ! is_array( $json['icestats'] ) ) {
					return null;
				}
				$sources = $json['icestats']['source'] ?? array();
				if ( isset( $sources['listenurl'] ) || isset( $sources['title'] ) ) {
					$sources = array( $sources );
				}
				$sources = is_array( $sources ) ? array_values( array_filter( $sources, 'is_array' ) ) : array();
				if ( ! $sources ) {
					return array(
						'online' => false,
						'title'  => '',
						'artist' => '',
					);
				}
				// Prefer the mount matching the configured stream path.
				$path   = (string) wp_parse_url( $stream_url, PHP_URL_PATH );
				$source = $sources[0];
				foreach ( $sources as $s ) {
					if ( '' !== $path && isset( $s['listenurl'] ) && (string) wp_parse_url( (string) $s['listenurl'], PHP_URL_PATH ) === $path ) {
						$source = $s;
						break;
					}
				}
				$title  = $clean( $source['title'] ?? '' );
				$artist = $clean( $source['artist'] ?? '' );
				if ( '' === $artist && false !== strpos( $title, ' - ' ) ) {
					list( $artist, $title ) = array_map( 'trim', explode( ' - ', $title, 2 ) );
				}
				return array(
					'online' => true,
					'title'  => $title,
					'artist' => $artist,
				);

			case 'shoutcast':
				if ( ! array_key_exists( 'streamstatus', $json ) ) {
					return null;
				}
				$title  = $clean( $json['songtitle'] ?? '' );
				$artist = '';
				if ( false !== strpos( $title, ' - ' ) ) {
					list( $artist, $title ) = array_map( 'trim', explode( ' - ', $title, 2 ) );
				}
				return array(
					'online' => 1 === (int) $json['streamstatus'],
					'title'  => $title,
					'artist' => $artist,
				);

			case 'azuracast':
				$np = isset( $json['is_online'] ) ? $json : ( $json[0] ?? null );
				if ( ! is_array( $np ) || ! array_key_exists( 'is_online', $np ) ) {
					return null;
				}
				$song = $np['now_playing']['song'] ?? array();
				return array(
					'online' => (bool) $np['is_online'],
					'title'  => $clean( $song['title'] ?? '' ),
					'artist' => $clean( $song['artist'] ?? '' ),
				);
		}
		return null;
	}
}
