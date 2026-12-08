<?php
/**
 * WP-CLI commands: wp jona <command>
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_CLI {

	/**
	 * Shows the current and next scheduled programme.
	 *
	 * ## EXAMPLES
	 *     wp jona now
	 */
	public function now() {
		$cn = Jona_Schedule::current_and_next();
		foreach ( array( 'current' => 'Maintenant', 'next' => 'Ensuite' ) as $k => $label ) {
			$o = $cn[ $k ];
			WP_CLI::line( $label . ' : ' . ( $o && $o['program'] ? sprintf( '%s (%s %s–%s)', $o['program']['title'], $o['local']['date'], $o['local']['start'], $o['local']['end'] ) : '—' ) );
		}
	}

	/**
	 * Prints the week containing a date.
	 *
	 * ## OPTIONS
	 * [--date=<date>]
	 * : Y-m-d (default: today, station time).
	 *
	 * @param array $args  Positional.
	 * @param array $assoc Options.
	 */
	public function week( $args, $assoc ) {
		$rows = array();
		foreach ( jona_schedule_week( $assoc['date'] ?? null ) as $day ) {
			foreach ( $day['items'] as $o ) {
				$rows[] = array(
					'jour'      => $day['label'] . ' ' . $day['date'],
					'horaire'   => $o['local']['start'] . '–' . $o['local']['end'],
					'programme' => $o['program'] ? $o['program']['title'] : '—',
					'exception' => $o['is_override'] ? 'oui' : '',
				);
			}
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'jour', 'horaire', 'programme', 'exception' ) );
	}

	/**
	 * Lists overlapping published slots (should be none).
	 */
	public function check() {
		$slots = Jona_Schedule::slots( true );
		$slots = array_filter(
			$slots,
			static function ( $s ) {
				return 'publish' === get_post_status( $s['id'] );
			}
		);
		$found = 0;
		foreach ( $slots as $s ) {
			foreach ( Jona_Schedule_Engine::conflicts( $s, $slots ) as $other ) {
				if ( $other > $s['id'] ) {
					WP_CLI::warning( sprintf( 'Chevauchement : #%d « %s » et #%d « %s »', $s['id'], get_the_title( $s['id'] ), $other, get_the_title( $other ) ) );
					$found++;
				}
			}
		}
		$found ? WP_CLI::error( "$found chevauchement(s)." ) : WP_CLI::success( 'Aucun chevauchement.' );
	}

	/**
	 * Shows the live status as the API reports it (bypasses the cache).
	 */
	public function live() {
		delete_transient( Jona_Live::CACHE_KEY );
		WP_CLI::line( wp_json_encode( Jona_Live::status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Deletes contact messages older than the retention period.
	 */
	public function purge_inquiries() {
		WP_CLI::success( Jona_Contact::purge() . ' message(s) supprimé(s).' );
	}

	/**
	 * Re-applies roles, terms and rewrite rules.
	 */
	public function repair() {
		Jona_Core_Installer::upgrade();
		WP_CLI::success( 'Rôles, catégories et règles de réécriture réappliqués.' );
	}
}

WP_CLI::add_command( 'jona', 'Jona_CLI' );
