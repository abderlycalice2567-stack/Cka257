<?php
/**
 * Programme detail: description, weekly slots, presenters, related teachings.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$jona_terms      = get_the_terms( get_the_ID(), 'jona_program_cat' );
	$jona_slots      = function_exists( 'jona_program_slots' ) ? jona_program_slots( get_the_ID() ) : array();
	$jona_presenters = function_exists( 'jona_program_presenters' ) ? jona_program_presenters() : array();
	?>
	<article class="entry entry--program" data-track-view="program_view" data-track-id="<?php the_ID(); ?>">
		<header class="page-header page-header--split">
			<div class="container page-header__grid">
				<div>
					<?php jona_theme_breadcrumbs(); ?>
					<?php if ( is_array( $jona_terms ) && $jona_terms ) : ?>
						<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( $jona_terms[0] ) ); ?>"><?php echo esc_html( $jona_terms[0]->name ); ?></a></p>
					<?php endif; ?>
					<h1 class="page-header__title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="page-header__intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<div class="page-header__actions">
						<button type="button" class="btn btn--gold" data-jona-play><?php echo jona_icon( 'play' ); // phpcs:ignore ?><span><?php esc_html_e( 'Écouter le direct', 'jona-radio' ); ?></span></button>
					</div>
				</div>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="page-header__media"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?></figure>
				<?php endif; ?>
			</div>
		</header>
		<div class="container entry__layout">
			<div class="entry__content prose">
				<?php the_content(); ?>
				<?php jona_theme_share( get_permalink(), get_the_title() ); ?>
			</div>
			<aside class="entry__aside">
				<div class="panel">
					<h2 class="panel__title"><?php esc_html_e( 'Horaires de diffusion', 'jona-radio' ); ?></h2>
					<?php if ( $jona_slots ) : ?>
						<ul class="slot-list">
							<?php foreach ( $jona_slots as $jona_slot ) : ?>
								<li><span><?php echo esc_html( $jona_slot['label'] ); ?></span><span><?php echo esc_html( $jona_slot['start'] . ' – ' . $jona_slot['end'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
						<p class="note"><?php esc_html_e( 'Heure de la station. Des exceptions ponctuelles peuvent s’appliquer : consultez la grille.', 'jona-radio' ); ?></p>
					<?php else : ?>
						<p class="note"><?php esc_html_e( 'Horaires à venir.', 'jona-radio' ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( $jona_presenters ) : ?>
					<div class="panel">
						<h2 class="panel__title"><?php echo esc_html( _n( 'Présentation', 'Présentation', count( $jona_presenters ), 'jona-radio' ) ); ?></h2>
						<ul class="people">
							<?php foreach ( $jona_presenters as $jona_person ) : ?>
								<li class="person person--compact">
									<?php if ( has_post_thumbnail( $jona_person ) ) : ?>
										<?php echo get_the_post_thumbnail( $jona_person, 'thumbnail', array( 'class' => 'person__photo', 'alt' => '' ) ); ?>
									<?php else : ?>
										<span class="person__photo person__photo--empty"><?php echo jona_icon( 'user' ); // phpcs:ignore ?></span>
									<?php endif; ?>
									<span>
										<a class="person__name" href="<?php echo esc_url( get_permalink( $jona_person ) ); ?>"><?php echo esc_html( get_the_title( $jona_person ) ); ?></a>
										<?php $jona_role = function_exists( 'jona_field' ) ? jona_field( 'role', $jona_person ) : ''; ?>
										<?php if ( $jona_role ) : ?><span class="person__role"><?php echo esc_html( $jona_role ); ?></span><?php endif; ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</aside>
		</div>
	</article>
	<?php
endwhile;
get_footer();
