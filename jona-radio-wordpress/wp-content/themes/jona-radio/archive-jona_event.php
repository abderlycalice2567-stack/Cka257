<?php
/**
 * Événements: upcoming list (/evenements), monthly calendar (?vue=calendrier)
 * and automatic archive of past events (/evenements/archives).
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_past     = 'past' === get_query_var( 'jona_scope' );
$jona_calendar = ! $jona_past && isset( $_GET['vue'] ) && 'calendrier' === $_GET['vue']; // phpcs:ignore WordPress.Security.NonceVerification
$jona_is_tax   = is_tax( 'jona_event_cat' );
$jona_base     = home_url( '/evenements/' );

jona_theme_page_header(
	$jona_is_tax ? single_term_title( '', false ) : ( $jona_past ? __( 'Archives des événements', 'jona-radio' ) : __( 'Événements', 'jona-radio' ) ),
	$jona_past ? __( 'Les rencontres, concerts et activités déjà passés.', 'jona-radio' ) : __( 'Rencontres, concerts, conférences et activités communautaires de Jona Radio.', 'jona-radio' ),
	__( 'Agenda', 'jona-radio' )
);
?>
<section class="section section--tight">
	<div class="container">
		<?php if ( ! $jona_is_tax ) : ?>
			<nav class="view-switch" aria-label="<?php esc_attr_e( 'Affichage des événements', 'jona-radio' ); ?>">
				<a class="chip" href="<?php echo esc_url( $jona_base ); ?>"<?php echo ( ! $jona_past && ! $jona_calendar ) ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'À venir', 'jona-radio' ); ?></a>
				<a class="chip" href="<?php echo esc_url( add_query_arg( 'vue', 'calendrier', $jona_base ) ); ?>"<?php echo $jona_calendar ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Calendrier', 'jona-radio' ); ?></a>
				<a class="chip" href="<?php echo esc_url( home_url( '/evenements/archives/' ) ); ?>"<?php echo $jona_past ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Archives', 'jona-radio' ); ?></a>
			</nav>
		<?php endif; ?>

		<?php if ( $jona_calendar && function_exists( 'jona_events_month' ) ) : ?>
			<?php
			$jona_tz    = new DateTimeZone( jona_station_timezone() );
			$jona_month = isset( $_GET['mois'] ) ? sanitize_text_field( wp_unslash( $_GET['mois'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! preg_match( '/^(\d{4})-(0[1-9]|1[0-2])$/', $jona_month ) ) {
				$jona_month = wp_date( 'Y-m', null, $jona_tz );
			}
			$jona_first = new DateTimeImmutable( $jona_month . '-01 00:00:00', $jona_tz );
			$jona_days  = jona_events_month( (int) $jona_first->format( 'Y' ), (int) $jona_first->format( 'n' ) );
			$jona_prev  = $jona_first->modify( '-1 month' )->format( 'Y-m' );
			$jona_next  = $jona_first->modify( '+1 month' )->format( 'Y-m' );
			$jona_today = wp_date( 'Y-m-d', null, $jona_tz );
			$jona_lead  = (int) $jona_first->format( 'N' ) - 1;
			$jona_count = (int) $jona_first->format( 't' );
			?>
			<div class="calendar">
				<div class="calendar__head">
					<a class="icon-btn" href="<?php echo esc_url( add_query_arg( array( 'vue' => 'calendrier', 'mois' => $jona_prev ), $jona_base ) ); ?>" rel="nofollow"><span aria-hidden="true">‹</span><span class="sr-only"><?php esc_html_e( 'Mois précédent', 'jona-radio' ); ?></span></a>
					<h2 class="calendar__title"><?php echo esc_html( ucfirst( jona_date( $jona_first->getTimestamp(), 'month' ) ) ); ?></h2>
					<a class="icon-btn" href="<?php echo esc_url( add_query_arg( array( 'vue' => 'calendrier', 'mois' => $jona_next ), $jona_base ) ); ?>" rel="nofollow"><span aria-hidden="true">›</span><span class="sr-only"><?php esc_html_e( 'Mois suivant', 'jona-radio' ); ?></span></a>
				</div>
				<table class="calendar__grid">
					<thead>
						<tr>
							<?php foreach ( array( 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim' ) as $jona_i => $jona_d ) : ?>
								<th scope="col"><abbr title="<?php echo esc_attr( Jona_Fields::weekdays()[ $jona_i + 1 ] ); ?>"><?php echo esc_html( $jona_d ); ?></abbr></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<tr>
						<?php
						$jona_cell = 0;
						for ( $jona_i = 0; $jona_i < $jona_lead; $jona_i++, $jona_cell++ ) {
							echo '<td class="calendar__empty"></td>';
						}
						for ( $jona_day = 1; $jona_day <= $jona_count; $jona_day++, $jona_cell++ ) {
							if ( $jona_cell > 0 && 0 === $jona_cell % 7 ) {
								echo '</tr><tr>';
							}
							$jona_date = $jona_first->format( 'Y-m-' ) . sprintf( '%02d', $jona_day );
							$jona_list = $jona_days[ $jona_date ] ?? array();
							echo '<td class="calendar__day' . ( $jona_date === $jona_today ? ' is-today' : '' ) . ( $jona_list ? ' has-events' : '' ) . '">';
							echo '<span class="calendar__num">' . (int) $jona_day . '</span>';
							if ( $jona_list ) {
								echo '<ul>';
								foreach ( $jona_list as $jona_ev ) {
									echo '<li><a href="' . esc_url( get_permalink( $jona_ev ) ) . '">' . esc_html( get_the_title( $jona_ev ) ) . '</a></li>';
								}
								echo '</ul>';
							}
							echo '</td>';
						}
						while ( 0 !== $jona_cell % 7 ) {
							echo '<td class="calendar__empty"></td>';
							$jona_cell++;
						}
						?>
						</tr>
					</tbody>
				</table>
				<?php if ( ! $jona_days ) : ?>
					<p class="note"><?php esc_html_e( 'Aucun événement ce mois-ci.', 'jona-radio' ); ?></p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<?php jona_theme_term_filters( 'jona_event_cat', $jona_base, __( 'Filtrer par catégorie', 'jona-radio' ) ); ?>
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/card-event' );
					endwhile;
					?>
				</div>
				<?php jona_theme_pagination(); ?>
			<?php elseif ( $jona_past ) : ?>
				<?php jona_theme_empty( __( 'Aucun événement archivé pour le moment.', 'jona-radio' ), '', 'calendar' ); ?>
			<?php else : ?>
				<?php jona_theme_empty( __( 'Aucun événement annoncé pour le moment.', 'jona-radio' ), __( 'Consultez les archives ou suivez-nous sur nos réseaux pour les prochaines dates.', 'jona-radio' ), 'calendar' ); ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
