<?php
/**
 * Grille des programmes (/programmes): weekly day selector, current-show
 * highlight (refreshed client-side), category filters and programme list.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_tz    = function_exists( 'jona_station_timezone' ) ? jona_station_timezone() : 'UTC';
$jona_today = wp_date( 'Y-m-d', null, new DateTimeZone( $jona_tz ) );
$jona_week  = function_exists( 'jona_schedule_week' ) ? jona_schedule_week( $jona_today ) : array();
$jona_is_tax = is_tax( 'jona_program_cat' );

jona_theme_page_header(
	$jona_is_tax ? single_term_title( '', false ) : __( 'Grille des programmes', 'jona-radio' ),
	$jona_is_tax ? wp_strip_all_tags( term_description() ) : __( 'Retrouvez chaque jour nos émissions de foi, d’éducation et de culture.', 'jona-radio' ),
	__( 'Programmation', 'jona-radio' )
);
?>
<?php if ( ! $jona_is_tax ) : ?>
<section class="section section--tight" aria-labelledby="week-title">
	<div class="container">
		<h2 id="week-title" class="sr-only"><?php esc_html_e( 'Grille de la semaine', 'jona-radio' ); ?></h2>
		<?php
		$jona_has_items = false;
		foreach ( $jona_week as $jona_day ) {
			if ( $jona_day['items'] ) {
				$jona_has_items = true;
				break;
			}
		}
		?>
		<?php if ( $jona_has_items ) : ?>
			<div class="schedule" data-tabs>
				<div class="schedule__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Jour de la semaine', 'jona-radio' ); ?>">
					<?php foreach ( $jona_week as $jona_day ) : ?>
						<?php $jona_sel = $jona_day['date'] === $jona_today; ?>
						<button type="button" role="tab" class="schedule__tab" id="tab-<?php echo esc_attr( $jona_day['date'] ); ?>" aria-controls="panel-<?php echo esc_attr( $jona_day['date'] ); ?>" aria-selected="<?php echo $jona_sel ? 'true' : 'false'; ?>" tabindex="<?php echo $jona_sel ? '0' : '-1'; ?>">
							<span class="schedule__tab-day"><?php echo esc_html( $jona_day['label'] ); ?></span>
							<?php if ( $jona_sel ) : ?><span class="schedule__tab-today"><?php esc_html_e( 'Aujourd’hui', 'jona-radio' ); ?></span><?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
				<?php foreach ( $jona_week as $jona_day ) : ?>
					<div class="schedule__panel" role="tabpanel" id="panel-<?php echo esc_attr( $jona_day['date'] ); ?>" aria-labelledby="tab-<?php echo esc_attr( $jona_day['date'] ); ?>" tabindex="0" data-panel-today="<?php echo $jona_day['date'] === $jona_today ? '1' : '0'; ?>">
						<h3 class="schedule__day-title"><?php echo esc_html( $jona_day['label'] . ' ' . jona_date( strtotime( $jona_day['date'] . ' 12:00:00 UTC' ), 'daymonth' ) ); ?></h3>
						<?php if ( $jona_day['items'] ) : ?>
							<ol class="slots">
								<?php foreach ( $jona_day['items'] as $jona_item ) : ?>
									<?php if ( ! $jona_item['program'] ) { continue; } ?>
									<li class="slot" data-start="<?php echo (int) $jona_item['start_ts']; ?>" data-end="<?php echo (int) $jona_item['end_ts']; ?>">
										<p class="slot__time"><time datetime="<?php echo esc_attr( $jona_item['start'] ); ?>"><?php echo esc_html( $jona_item['local']['start'] ); ?></time><span aria-hidden="true">–</span><span class="sr-only"><?php esc_html_e( 'à', 'jona-radio' ); ?></span><time datetime="<?php echo esc_attr( $jona_item['end'] ); ?>"><?php echo esc_html( $jona_item['local']['end'] ); ?></time></p>
										<div class="slot__body">
											<p class="slot__title"><a href="<?php echo esc_url( $jona_item['program']['url'] ); ?>"><?php echo esc_html( $jona_item['program']['title'] ); ?></a></p>
											<p class="slot__meta">
												<?php echo esc_html( implode( ' · ', array_filter( array( $jona_item['program']['categories'][0]['name'] ?? '', implode( ', ', $jona_item['program']['presenters'] ) ) ) ) ); ?>
												<?php if ( $jona_item['is_override'] ) : ?><span class="tag tag--muted"><?php esc_html_e( 'Exceptionnel', 'jona-radio' ); ?></span><?php endif; ?>
											</p>
										</div>
										<span class="slot__now" hidden><?php esc_html_e( 'En cours', 'jona-radio' ); ?></span>
									</li>
								<?php endforeach; ?>
							</ol>
						<?php else : ?>
							<?php jona_theme_empty( __( 'Aucune émission annoncée ce jour-là.', 'jona-radio' ), '', 'clock' ); ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="note"><?php echo esc_html( sprintf( /* translators: %s timezone */ __( 'Horaires affichés à l’heure de la station (%s). « En cours » indique le programme prévu, non une confirmation d’antenne.', 'jona-radio' ), $jona_tz ) ); ?></p>
		<?php else : ?>
			<?php jona_theme_empty( __( 'La grille hebdomadaire sera publiée prochainement.', 'jona-radio' ), __( 'En attendant, le direct reste accessible depuis le lecteur.', 'jona-radio' ), 'clock' ); ?>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<section class="section section--ivory" aria-labelledby="programs-title">
	<div class="container">
		<div class="section__head">
			<h2 id="programs-title" class="section__title"><?php esc_html_e( 'Nos émissions', 'jona-radio' ); ?></h2>
		</div>
		<?php jona_theme_term_filters( 'jona_program_cat', home_url( '/programmes/' ), __( 'Filtrer par catégorie', 'jona-radio' ) ); ?>
		<?php if ( have_posts() ) : ?>
			<div class="grid grid--3">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card-program' );
				endwhile;
				?>
			</div>
			<?php jona_theme_pagination(); ?>
		<?php else : ?>
			<?php jona_theme_empty( __( 'Les émissions seront présentées ici prochainement.', 'jona-radio' ) ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
