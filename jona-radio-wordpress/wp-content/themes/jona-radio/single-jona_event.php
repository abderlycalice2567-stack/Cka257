<?php
/**
 * Event detail: dates, status, place, organiser, flyer, gallery, registration
 * and sharing via WhatsApp / Facebook / link.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$jona_e       = function_exists( 'jona_event_data' ) ? jona_event_data() : array();
	$jona_gallery = function_exists( 'jona_field' ) ? array_filter( array_map( 'intval', (array) jona_field( 'gallery_ids' ) ) ) : array();
	?>
	<article class="entry entry--event" data-track-view="event_view" data-track-id="<?php the_ID(); ?>">
		<header class="page-header page-header--split">
			<div class="container page-header__grid">
				<div>
					<?php jona_theme_breadcrumbs(); ?>
					<p class="eyebrow">
						<?php if ( $jona_e && 'scheduled' !== $jona_e['status'] ) : ?>
							<span class="tag tag--<?php echo esc_attr( $jona_e['status'] ); ?>"><?php echo esc_html( $jona_e['status_label'] ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $jona_e['categories'][0] ?? __( 'Événement', 'jona-radio' ) ); ?>
					</p>
					<h1 class="page-header__title"><?php the_title(); ?></h1>
					<?php if ( $jona_e ) : ?>
						<ul class="facts">
							<?php if ( $jona_e['start_ts'] ) : ?>
								<li><?php echo jona_icon( 'calendar' ); // phpcs:ignore ?><time datetime="<?php echo esc_attr( $jona_e['start'] ); ?>"><?php echo esc_html( jona_event_range() ); ?></time></li>
							<?php endif; ?>
							<?php if ( $jona_e['location'] ) : ?>
								<li><?php echo jona_icon( 'pin' ); // phpcs:ignore ?><span><?php echo nl2br( esc_html( $jona_e['location'] ) ); ?></span></li>
							<?php endif; ?>
							<?php if ( $jona_e['organizer'] ) : ?>
								<li><?php echo jona_icon( 'user' ); // phpcs:ignore ?><span><?php echo esc_html( sprintf( /* translators: %s organiser */ __( 'Organisé par %s', 'jona-radio' ), $jona_e['organizer'] ) ); ?></span></li>
							<?php endif; ?>
						</ul>
						<?php if ( 'cancelled' === $jona_e['status'] ) : ?>
							<p class="alert alert--warning" role="note"><?php esc_html_e( 'Cet événement est annulé.', 'jona-radio' ); ?></p>
						<?php elseif ( 'postponed' === $jona_e['status'] ) : ?>
							<p class="alert alert--warning" role="note"><?php esc_html_e( 'Cet événement est reporté. La nouvelle date sera annoncée ici.', 'jona-radio' ); ?></p>
						<?php elseif ( 'completed' === $jona_e['status'] ) : ?>
							<p class="alert" role="note"><?php esc_html_e( 'Cet événement est terminé.', 'jona-radio' ); ?></p>
						<?php endif; ?>
						<?php if ( $jona_e['registration_url'] && 'scheduled' === $jona_e['status'] ) : ?>
							<div class="page-header__actions">
								<a class="btn btn--gold" href="<?php echo esc_url( $jona_e['registration_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'S’inscrire', 'jona-radio' ); ?></a>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="page-header__media page-header__media--flyer"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?></figure>
				<?php endif; ?>
			</div>
		</header>
		<div class="container container--narrow">
			<div class="entry__content prose">
				<?php the_content(); ?>
			</div>
			<?php if ( $jona_gallery ) : ?>
				<section class="gallery-block" aria-labelledby="gallery-title">
					<h2 id="gallery-title" class="section__title section__title--sm"><?php esc_html_e( 'Galerie', 'jona-radio' ); ?></h2>
					<ul class="gallery-grid">
						<?php foreach ( $jona_gallery as $jona_img ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) wp_get_attachment_image_url( $jona_img, 'full' ) ); ?>" data-no-swap>
									<?php echo wp_get_attachment_image( $jona_img, 'jona-square', false, array( 'loading' => 'lazy' ) ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
			<?php jona_theme_share( get_permalink(), get_the_title() ); ?>
			<p><a class="link-arrow" href="<?php echo esc_url( home_url( 'completed' === ( $jona_e['status'] ?? '' ) ? '/evenements/archives/' : '/evenements/' ) ); ?>"><?php esc_html_e( 'Tous les événements', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a></p>
		</div>
	</article>
	<?php
endwhile;
get_footer();
