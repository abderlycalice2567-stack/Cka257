<?php
/**
 * Accueil (handoff 3.1): hero → current/next → introduction → categories →
 * latest teachings → upcoming events → community → footer.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_hero_img = jona_theme_plugin_active() ? Jona_Settings::image( (int) Jona_Settings::get( 'hero_image_id' ), 'large' ) : null;
$jona_about    = get_page_by_path( 'a-propos', OBJECT, 'page' );
$jona_about_ok = $jona_about && 'publish' === $jona_about->post_status;
?>
<section class="hero<?php echo $jona_hero_img ? ' hero--image' : ''; ?>">
	<div class="container hero__inner">
		<div class="hero__copy">
			<p class="eyebrow eyebrow--gold"><?php echo esc_html( jona_theme_setting( 'genre' ) ); ?></p>
			<h1 class="hero__title"><?php echo esc_html( jona_theme_setting( 'slogan', get_bloginfo( 'description' ) ) ); ?></h1>
			<p class="hero__text"><?php echo esc_html( jona_theme_setting( 'hero_text' ) ); ?></p>
			<div class="hero__actions">
				<button type="button" class="btn btn--gold btn--lg" data-jona-play><?php echo jona_icon( 'play' ); // phpcs:ignore ?><span><?php esc_html_e( 'Écouter en direct', 'jona-radio' ); ?></span></button>
				<a class="btn btn--ghost-light btn--lg" href="<?php echo esc_url( home_url( '/programmes/' ) ); ?>"><?php esc_html_e( 'Découvrir nos programmes', 'jona-radio' ); ?></a>
			</div>
		</div>
		<?php if ( $jona_hero_img ) : ?>
			<figure class="hero__media">
				<img src="<?php echo esc_url( $jona_hero_img['url'] ); ?>" width="<?php echo (int) $jona_hero_img['width']; ?>" height="<?php echo (int) $jona_hero_img['height']; ?>" alt="<?php echo esc_attr( $jona_hero_img['alt'] ); ?>" fetchpriority="high">
			</figure>
		<?php endif; ?>
	</div>
</section>

<section class="section section--tight" aria-labelledby="on-air-title">
	<div class="container">
		<div class="on-air">
			<div class="on-air__head">
				<h2 id="on-air-title" class="section__title section__title--sm"><?php esc_html_e( 'À l’antenne', 'jona-radio' ); ?></h2>
				<a class="link-arrow" href="<?php echo esc_url( home_url( '/programmes/' ) ); ?>"><?php esc_html_e( 'Toute la grille', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
			</div>
			<?php get_template_part( 'template-parts/now-next' ); ?>
		</div>
	</div>
</section>

<section class="section" aria-labelledby="intro-title">
	<div class="container intro">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Notre mission', 'jona-radio' ); ?></p>
			<h2 id="intro-title" class="section__title"><?php echo esc_html( sprintf( /* translators: %s station name */ __( 'Bienvenue sur %s', 'jona-radio' ), jona_theme_setting( 'name', get_bloginfo( 'name' ) ) ) ); ?></h2>
		</div>
		<div class="intro__body">
			<p class="lead"><?php echo esc_html( jona_theme_setting( 'intro_text' ) ); ?></p>
			<?php if ( $jona_about_ok ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( get_permalink( $jona_about ) ); ?>"><?php esc_html_e( 'En savoir plus sur la station', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
$jona_cats = get_terms(
	array(
		'taxonomy'   => 'jona_teaching_cat',
		'hide_empty' => false,
		'orderby'    => 'term_id',
	)
);
if ( ! is_wp_error( $jona_cats ) && $jona_cats ) :
	?>
<section class="section section--ivory" aria-labelledby="themes-title">
	<div class="container">
		<p class="eyebrow"><?php esc_html_e( 'Foi · Éducation · Culture', 'jona-radio' ); ?></p>
		<h2 id="themes-title" class="section__title"><?php esc_html_e( 'Nos thématiques', 'jona-radio' ); ?></h2>
		<ul class="themes">
			<?php foreach ( $jona_cats as $jona_cat ) : ?>
				<li>
					<?php if ( $jona_cat->count > 0 ) : ?>
						<a class="theme" href="<?php echo esc_url( get_term_link( $jona_cat ) ); ?>"><span><?php echo esc_html( $jona_cat->name ); ?></span><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
					<?php else : ?>
						<span class="theme theme--static"><span><?php echo esc_html( $jona_cat->name ); ?></span></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="teachings-title">
	<div class="container">
		<div class="section__head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Enseignements et messages', 'jona-radio' ); ?></p>
				<h2 id="teachings-title" class="section__title"><?php esc_html_e( 'Derniers enseignements', 'jona-radio' ); ?></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( home_url( '/enseignements/' ) ); ?>"><?php esc_html_e( 'Tous les enseignements', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<?php
		$jona_teachings = new WP_Query(
			array(
				'post_type'           => 'jona_teaching',
				'posts_per_page'      => 3,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( $jona_teachings->have_posts() ) :
			echo '<div class="grid grid--3">';
			while ( $jona_teachings->have_posts() ) :
				$jona_teachings->the_post();
				get_template_part( 'template-parts/card-teaching' );
			endwhile;
			echo '</div>';
			wp_reset_postdata();
		else :
			jona_theme_empty( __( 'Les premiers enseignements arrivent bientôt.', 'jona-radio' ), '', 'book' );
		endif;
		?>
	</div>
</section>

<section class="section section--ivory" aria-labelledby="events-title">
	<div class="container">
		<div class="section__head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Agenda', 'jona-radio' ); ?></p>
				<h2 id="events-title" class="section__title"><?php esc_html_e( 'Événements à venir', 'jona-radio' ); ?></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( home_url( '/evenements/' ) ); ?>"><?php esc_html_e( 'Tous les événements', 'jona-radio' ); ?><?php echo jona_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<?php
		if ( function_exists( 'jona_events_query' ) ) {
			$jona_events = jona_events_query( 'upcoming', array( 'posts_per_page' => 3, 'no_found_rows' => true ) );
			if ( $jona_events->have_posts() ) {
				echo '<div class="grid grid--3">';
				while ( $jona_events->have_posts() ) {
					$jona_events->the_post();
					get_template_part( 'template-parts/card-event' );
				}
				echo '</div>';
				wp_reset_postdata();
			} else {
				jona_theme_empty( __( 'Aucun événement annoncé pour le moment.', 'jona-radio' ), '', 'calendar' );
			}
		}
		?>
	</div>
</section>

<section class="section community" aria-labelledby="community-title">
	<div class="container community__inner">
		<div>
			<h2 id="community-title" class="section__title section__title--light"><?php esc_html_e( 'Restons en contact', 'jona-radio' ); ?></h2>
			<p class="community__text"><?php esc_html_e( 'Suivez la station, partagez vos suggestions d’émission ou confiez-nous une intention de prière.', 'jona-radio' ); ?></p>
		</div>
		<div class="community__actions">
			<?php jona_theme_social_list( 'social social--large' ); ?>
			<?php
			$jona_contact = get_page_by_path( 'contact', OBJECT, 'page' );
			if ( $jona_contact && 'publish' === $jona_contact->post_status ) :
				?>
				<a class="btn btn--gold" href="<?php echo esc_url( get_permalink( $jona_contact ) ); ?>"><?php esc_html_e( 'Nous écrire', 'jona-radio' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php
get_footer();
