<?php
/**
 * Écouter en direct (/direct). Controls drive the single global <audio> in the
 * persistent player; nothing here creates a second audio element.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_artwork = jona_theme_artwork();
$jona_stream  = jona_theme_setting( 'stream_url' );
?>
<header class="page-header page-header--live">
	<div class="container"><?php jona_theme_breadcrumbs(); ?></div>
</header>
<section class="section section--tight live">
	<div class="container live__grid">
		<div class="live-card" data-live-card>
			<div class="live-card__art">
				<?php if ( $jona_artwork ) : ?>
					<img src="<?php echo esc_url( $jona_artwork['url'] ); ?>" alt="" width="320" height="320">
				<?php else : ?>
					<span class="live-card__mark" aria-hidden="true"><?php echo jona_icon( 'radio' ); // phpcs:ignore ?></span>
				<?php endif; ?>
				<span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
			</div>
			<div class="live-card__body">
				<p class="live-card__status"><span class="dot" aria-hidden="true"></span><span data-player-status><?php echo $jona_stream ? esc_html__( 'Prêt à écouter', 'jona-radio' ) : esc_html__( 'Direct bientôt disponible', 'jona-radio' ); ?></span></p>
				<h1 class="live-card__title"><?php echo esc_html( jona_theme_setting( 'name', get_bloginfo( 'name' ) ) ); ?></h1>
				<p class="live-card__slogan"><?php echo esc_html( jona_theme_setting( 'slogan' ) ); ?></p>
				<p class="live-card__np" data-now-playing hidden></p>
				<div class="live-card__actions">
					<button type="button" class="btn btn--gold btn--lg live-card__play" data-jona-play aria-pressed="false" <?php disabled( ! $jona_stream ); ?>>
						<span class="player__icon-play"><?php echo jona_icon( 'play' ); // phpcs:ignore ?></span>
						<span class="player__icon-pause"><?php echo jona_icon( 'pause' ); // phpcs:ignore ?></span>
						<span data-play-text><?php esc_html_e( 'Écouter le direct', 'jona-radio' ); ?></span>
					</button>
					<button type="button" class="btn btn--outline btn--lg" data-jona-retry hidden><?php echo jona_icon( 'retry' ); // phpcs:ignore ?><span><?php esc_html_e( 'Réessayer', 'jona-radio' ); ?></span></button>
				</div>
				<p class="live-card__help" data-player-help <?php echo $jona_stream ? 'hidden' : ''; ?>>
					<?php
					echo $jona_stream
						? ''
						: esc_html__( 'La diffusion en ligne sera disponible dès la validation du flux. Revenez bientôt ou suivez-nous sur nos réseaux.', 'jona-radio' );
					?>
				</p>
				<?php jona_theme_share( home_url( '/direct/' ), __( 'Écoutez Jona Radio en direct', 'jona-radio' ) ); ?>
			</div>
		</div>
		<aside class="live__schedule" aria-labelledby="live-schedule-title">
			<h2 id="live-schedule-title" class="section__title section__title--sm"><?php esc_html_e( 'Programme', 'jona-radio' ); ?></h2>
			<?php get_template_part( 'template-parts/now-next' ); ?>
			<p class="note"><?php esc_html_e( 'Horaires indicatifs selon la grille de la station (heure d’Haïti).', 'jona-radio' ); ?></p>
			<a class="link-arrow" href="<?php echo esc_url( home_url( '/programmes/' ) ); ?>"><?php esc_html_e( 'Voir la grille complète', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
		</aside>
	</div>
</section>
<?php
get_footer();
