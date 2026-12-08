<?php
/**
 * Presenter / team member profile.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$jona_role     = function_exists( 'jona_field' ) ? (string) jona_field( 'role' ) : '';
	$jona_programs = get_posts(
		array(
			'post_type'      => 'jona_program',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_jona_presenter_ids',
					'value'   => 'i:' . get_the_ID() . ';',
					'compare' => 'LIKE',
				),
			),
		)
	);
	?>
	<article class="entry entry--person">
		<header class="page-header">
			<div class="container container--narrow profile">
				<?php jona_theme_breadcrumbs(); ?>
				<div class="profile__head">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'jona-square', array( 'class' => 'profile__photo', 'alt' => '' ) ); ?>
					<?php endif; ?>
					<div>
						<h1 class="page-header__title"><?php the_title(); ?></h1>
						<?php if ( $jona_role ) : ?><p class="page-header__intro"><?php echo esc_html( $jona_role ); ?></p><?php endif; ?>
					</div>
				</div>
			</div>
		</header>
		<div class="container container--narrow">
			<div class="entry__content prose"><?php the_content(); ?></div>
			<?php if ( $jona_programs ) : ?>
				<h2 class="section__title section__title--sm"><?php esc_html_e( 'Émissions', 'jona-radio' ); ?></h2>
				<ul class="link-list">
					<?php foreach ( $jona_programs as $jona_p ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $jona_p ) ); ?>"><?php echo esc_html( get_the_title( $jona_p ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
