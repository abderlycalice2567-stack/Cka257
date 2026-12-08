<?php
/**
 * Roles and capabilities (handoff section 8), least privilege.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;

final class Jona_Roles {

	/** Content types with their own capability family: singular => plural. */
	const TYPES = array(
		'jona_program'   => 'jona_programs',
		'jona_presenter' => 'jona_presenters',
		'jona_schedule'  => 'jona_schedules',
		'jona_teaching'  => 'jona_teachings',
		'jona_event'     => 'jona_events',
		'jona_episode'   => 'jona_episodes',
	);

	public static function boot() {
		// Nothing at runtime: roles are stored in the database by install().
	}

	/** Primitive capabilities WordPress maps for a capability_type pair. */
	public static function caps_for( string $plural, bool $publish = true, bool $others = true ): array {
		$caps = array( "edit_{$plural}", "delete_{$plural}", "create_{$plural}" );
		if ( $publish ) {
			$caps = array_merge( $caps, array( "publish_{$plural}", "edit_published_{$plural}", "delete_published_{$plural}" ) );
		}
		if ( $others ) {
			$caps = array_merge( $caps, array( "edit_others_{$plural}", "delete_others_{$plural}", "read_private_{$plural}", "edit_private_{$plural}", "delete_private_{$plural}" ) );
		}
		return $caps;
	}

	private static function family( array $types, bool $publish = true, bool $others = true ): array {
		$caps = array();
		foreach ( $types as $singular ) {
			$caps = array_merge( $caps, self::caps_for( self::TYPES[ $singular ], $publish, $others ) );
			$caps[] = 'manage_' . $singular . '_terms';
		}
		return $caps;
	}

	private static function role_caps(): array {
		$base_editor = array( 'read', 'upload_files', 'edit_posts', 'level_1' );

		return array(
			'jona_station_director'   => array(
				'label' => __( 'Direction de la station', 'jona-radio' ),
				'caps'  => array_merge(
					get_role( 'editor' ) ? array_keys( array_filter( get_role( 'editor' )->capabilities ) ) : array(),
					self::family( array_keys( self::TYPES ) ),
					array( 'manage_jona_station', 'read_jona_inquiries', 'delete_jona_inquiries', 'view_jona_launch' )
				),
			),
			'jona_content_editor'     => array(
				'label' => __( 'Éditeur de contenu', 'jona-radio' ),
				'caps'  => array_merge( $base_editor, array( 'edit_others_posts', 'publish_posts', 'edit_published_posts', 'delete_posts', 'delete_published_posts' ), self::family( array( 'jona_teaching' ) ) ),
			),
			'jona_program_manager'    => array(
				'label' => __( 'Responsable de la programmation', 'jona-radio' ),
				'caps'  => array_merge( $base_editor, self::family( array( 'jona_program', 'jona_presenter', 'jona_schedule', 'jona_episode' ) ) ),
			),
			'jona_event_manager'      => array(
				'label' => __( 'Responsable des événements', 'jona-radio' ),
				'caps'  => array_merge( $base_editor, self::family( array( 'jona_event' ) ) ),
			),
		);
	}

	/** Creates/updates custom roles and grants capabilities to built-in roles. */
	public static function install() {
		foreach ( self::role_caps() as $role => $def ) {
			remove_role( $role );
			add_role( $role, $def['label'], array_fill_keys( array_unique( $def['caps'] ), true ) );
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::family( array_keys( self::TYPES ) ) as $cap ) {
				$admin->add_cap( $cap );
			}
			foreach ( array( 'manage_jona_station', 'read_jona_inquiries', 'delete_jona_inquiries', 'view_jona_launch' ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		// Contributors may draft teachings and events for approval, never publish.
		$contributor = get_role( 'contributor' );
		if ( $contributor ) {
			foreach ( array( 'jona_teaching', 'jona_event' ) as $type ) {
				foreach ( self::caps_for( self::TYPES[ $type ], false, false ) as $cap ) {
					$contributor->add_cap( $cap );
				}
			}
		}
	}

	public static function uninstall() {
		foreach ( array_keys( self::role_caps() ) as $role ) {
			remove_role( $role );
		}
	}
}
