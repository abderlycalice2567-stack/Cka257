<?php
/**
 * Fallback template (blog posts, archives without a dedicated template).
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( is_singular() ) :
	while ( have_posts() ) :
		the_post();
		jona_theme_page_header( get_the_title() );
		?>
		<section class="section section--tight">
			<div class="container container--narrow">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="entry__hero"><?php the_post_thumbnail( 'large' ); ?></figure>
				<?php endif; ?>
				<div class="prose"><?php the_content(); ?></div>
				<?php jona_theme_share( get_permalink(), get_the_title() ); ?>
			</div>
		</section>
		<?php
	endwhile;
else :
	jona_theme_page_header( wp_strip_all_tags( get_the_archive_title() ) );
	?>
	<section class="section section--tight">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<article class="card">
							<div class="card__body">
								<h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
								<p class="card__text"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
							</div>
						</article>
						<?php
					endwhile;
					?>
				</div>
				<?php jona_theme_pagination(); ?>
			<?php else : ?>
				<?php jona_theme_empty( __( 'Rien à afficher pour le moment.', 'jona-radio' ) ); ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
endif;
get_footer();
