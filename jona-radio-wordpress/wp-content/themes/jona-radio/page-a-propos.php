<?php
/**
 * À propos: editable page content plus team profiles (presenters flagged
 * "Afficher dans l'équipe").
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	jona_theme_page_header( get_the_title(), jona_theme_setting( 'slogan' ), jona_theme_setting( 'genre' ) );
	?>
	<section class="section section--tight">
		<div class="container container--narrow prose">
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;

$jona_team = new WP_Query(
	array(
		'post_type'      => 'jona_presenter',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'   => '_jona_team_member',
				'value' => 1,
				'type'  => 'NUMERIC',
			),
		),
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);
// Explicit display order first (members without one keep alphabetical order, last).
usort(
	$jona_team->posts,
	static function ( $a, $b ) {
		$oa = get_post_meta( $a->ID, '_jona_team_order', true );
		$ob = get_post_meta( $b->ID, '_jona_team_order', true );
		$oa = '' === $oa ? PHP_INT_MAX : (int) $oa;
		$ob = '' === $ob ? PHP_INT_MAX : (int) $ob;
		return $oa <=> $ob ?: strcasecmp( $a->post_title, $b->post_title );
	}
);
if ( post_type_exists( 'jona_presenter' ) && $jona_team->have_posts() ) :
	?>
	<section class="section section--ivory" aria-labelledby="team-title">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'L’équipe', 'jona-radio' ); ?></p>
			<h2 id="team-title" class="section__title"><?php esc_html_e( 'Les voix de la station', 'jona-radio' ); ?></h2>
			<ul class="grid grid--4 people people--grid">
				<?php
				while ( $jona_team->have_posts() ) :
					$jona_team->the_post();
					?>
					<li class="person">
						<a class="person__link" href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'jona-square', array( 'class' => 'person__photo', 'alt' => '', 'loading' => 'lazy' ) ); ?>
							<?php else : ?>
								<span class="person__photo person__photo--empty"><?php echo jona_icon( 'user' ); // phpcs:ignore ?></span>
							<?php endif; ?>
							<span class="person__name"><?php the_title(); ?></span>
						</a>
						<?php $jona_role = jona_field( 'role' ); ?>
						<?php if ( $jona_role ) : ?><span class="person__role"><?php echo esc_html( $jona_role ); ?></span><?php endif; ?>
					</li>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</ul>
		</div>
	</section>
	<?php
endif;
get_footer();
