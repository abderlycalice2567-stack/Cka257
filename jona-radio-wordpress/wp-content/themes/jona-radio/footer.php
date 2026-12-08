<?php
/**
 * Footer and the persistent audio player.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

$jona_address = jona_theme_setting( 'address' );
$jona_email   = jona_theme_setting( 'contact_email' );
$jona_phone   = jona_theme_setting( 'contact_phone' );
$jona_artwork = jona_theme_artwork();
$jona_stream  = jona_theme_setting( 'stream_url' );
$jona_legal   = array();
foreach ( array( 'politique-de-confidentialite' => __( 'Politique de confidentialité', 'jona-radio' ), 'mentions-legales' => __( 'Mentions légales', 'jona-radio' ) ) as $jona_slug => $jona_label ) {
	$jona_page = get_page_by_path( $jona_slug, OBJECT, 'page' );
	if ( $jona_page && 'publish' === $jona_page->post_status ) {
		$jona_legal[] = array( $jona_label, get_permalink( $jona_page ) );
	}
}
?>
	</main>
	<footer class="site-footer">
		<div class="container site-footer__grid">
			<div class="site-footer__brand">
				<?php jona_theme_logo( 'footer' ); ?>
				<p class="site-footer__slogan"><?php echo esc_html( jona_theme_setting( 'slogan' ) ); ?></p>
				<?php jona_theme_social_list( 'social social--footer' ); ?>
			</div>
			<nav class="site-footer__nav" aria-label="<?php esc_attr_e( 'Navigation du pied de page', 'jona-radio' ); ?>">
				<h2 class="site-footer__title"><?php esc_html_e( 'Navigation', 'jona-radio' ); ?></h2>
				<?php jona_theme_nav( 'footer-nav' ); ?>
			</nav>
			<div class="site-footer__contact">
				<h2 class="site-footer__title"><?php esc_html_e( 'Contact', 'jona-radio' ); ?></h2>
				<?php if ( $jona_address ) : ?>
					<p class="contact-line"><?php echo jona_icon( 'pin' ); // phpcs:ignore ?><span><?php echo nl2br( esc_html( $jona_address ) ); ?></span></p>
				<?php endif; ?>
				<?php if ( $jona_email ) : ?>
					<p class="contact-line"><?php echo jona_icon( 'mail' ); // phpcs:ignore ?><a href="<?php echo esc_url( 'mailto:' . $jona_email ); ?>"><?php echo esc_html( $jona_email ); ?></a></p>
				<?php endif; ?>
				<?php if ( $jona_phone ) : ?>
					<p class="contact-line"><?php echo jona_icon( 'phone' ); // phpcs:ignore ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $jona_phone ) ); ?>"><?php echo esc_html( $jona_phone ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<div class="container site-footer__bottom">
			<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( jona_theme_setting( 'name', get_bloginfo( 'name' ) ) ); ?> · <?php esc_html_e( 'Une réalisation de Jona Consulting', 'jona-radio' ); ?></p>
			<?php if ( $jona_legal ) : ?>
				<ul class="legal-links">
					<?php foreach ( $jona_legal as $jona_link ) : ?>
						<li><a href="<?php echo esc_url( $jona_link[1] ); ?>"><?php echo esc_html( $jona_link[0] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</footer>
</div><!-- #jona-app -->

<section class="player" id="jona-player" data-state="<?php echo $jona_stream ? 'idle' : 'unavailable'; ?>" aria-label="<?php esc_attr_e( 'Lecteur radio', 'jona-radio' ); ?>">
	<div class="player__inner container">
		<div class="player__art" aria-hidden="true">
			<?php if ( $jona_artwork ) : ?>
				<img src="<?php echo esc_url( $jona_artwork['url'] ); ?>" alt="" width="56" height="56" data-player-art>
			<?php else : ?>
				<span class="player__art-mark"><?php echo jona_icon( 'radio' ); // phpcs:ignore ?></span>
			<?php endif; ?>
		</div>
		<div class="player__meta">
			<p class="player__status"><span class="dot" aria-hidden="true"></span><span data-player-status><?php echo $jona_stream ? esc_html__( 'Prêt à écouter', 'jona-radio' ) : esc_html__( 'Direct bientôt disponible', 'jona-radio' ); ?></span></p>
			<p class="player__title" data-player-title><?php echo esc_html( jona_theme_setting( 'name', get_bloginfo( 'name' ) ) ); ?></p>
			<p class="player__sub" data-player-sub></p>
		</div>
		<div class="player__controls">
			<button type="button" class="player__btn player__retry" data-jona-retry hidden>
				<?php echo jona_icon( 'retry' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Réessayer', 'jona-radio' ); ?></span>
			</button>
			<button type="button" class="player__play" data-jona-play aria-pressed="false" <?php disabled( ! $jona_stream ); ?>>
				<span class="player__icon-play"><?php echo jona_icon( 'play' ); // phpcs:ignore ?></span>
				<span class="player__icon-pause"><?php echo jona_icon( 'pause' ); // phpcs:ignore ?></span>
				<span class="sr-only" data-play-label><?php esc_html_e( 'Écouter le direct', 'jona-radio' ); ?></span>
			</button>
			<div class="player__volume">
				<button type="button" class="player__btn" data-jona-mute aria-pressed="false">
					<span class="player__icon-vol"><?php echo jona_icon( 'volume' ); // phpcs:ignore ?></span>
					<span class="player__icon-mute"><?php echo jona_icon( 'mute' ); // phpcs:ignore ?></span>
					<span class="sr-only" data-mute-label><?php esc_html_e( 'Couper le son', 'jona-radio' ); ?></span>
				</button>
				<label class="sr-only" for="jona-volume"><?php esc_html_e( 'Volume', 'jona-radio' ); ?></label>
				<input type="range" id="jona-volume" min="0" max="100" step="5" value="80" data-jona-volume>
			</div>
			<button type="button" class="player__btn player__share" data-copy-link="<?php echo esc_url( home_url( '/direct/' ) ); ?>" data-share-title="<?php esc_attr_e( 'Écoutez Jona Radio en direct', 'jona-radio' ); ?>">
				<?php echo jona_icon( 'share' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Partager le direct', 'jona-radio' ); ?></span>
			</button>
		</div>
	</div>
	<audio id="jona-audio" preload="none"></audio>
</section>
<div class="sr-only" role="status" aria-live="polite" id="jona-announcer"></div>
<?php wp_footer(); ?>
</body>
</html>
