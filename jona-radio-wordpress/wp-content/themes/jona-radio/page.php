<?php
/**
 * Generic page (legal pages, editor-built pages).
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	jona_theme_page_header( get_the_title() );
	?>
	<section class="section section--tight">
		<div class="container container--narrow prose"><?php the_content(); ?></div>
	</section>
	<?php
endwhile;
get_footer();
