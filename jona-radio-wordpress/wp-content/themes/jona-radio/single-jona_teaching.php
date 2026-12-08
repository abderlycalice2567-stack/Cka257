<?php
/**
 * Teaching detail: rich text, optional audio (played in the global player) or
 * video, sharing and related teachings.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$jona_terms  = get_the_terms( get_the_ID(), 'jona_teaching_cat' );
	$jona_author = function_exists( 'jona_teaching_author' ) ? jona_teaching_author() : null;
	$jona_audio  = function_exists( 'jona_field' ) ? (string) jona_field( 'audio_url' ) : '';
	$jona_video  = function_exists( 'jona_field' ) ? (string) jona_field( 'video_url' ) : '';
	?>
	<article class="entry entry--teaching" data-track-view="teaching_view" data-track-id="<?php the_ID(); ?>">
		<header class="page-header">
			<div class="container container--narrow">
				<?php jona_theme_breadcrumbs(); ?>
				<?php if ( is_array( $jona_terms ) && $jona_terms ) : ?>
					<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( $jona_terms[0] ) ); ?>"><?php echo esc_html( $jona_terms[0]->name ); ?></a></p>
				<?php endif; ?>
				<h1 class="page-header__title"><?php the_title(); ?></h1>
				<p class="entry__byline">
					<?php if ( $jona_author ) : ?>
						<?php echo jona_icon( 'user' ); // phpcs:ignore ?>
						<?php if ( $jona_author['url'] ) : ?>
							<a href="<?php echo esc_url( $jona_author['url'] ); ?>"><?php echo esc_html( $jona_author['name'] ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( $jona_author['name'] ); ?></span>
						<?php endif; ?>
						<span aria-hidden="true">·</span>
					<?php endif; ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( function_exists( 'jona_date' ) ? jona_date( (int) get_post_time( 'U', true ), 'date' ) : get_the_date() ); ?></time>
				</p>
			</div>
		</header>
		<div class="container container--narrow">
			<?php if ( $jona_video && function_exists( 'jona_video_embed' ) ) : ?>
				<?php echo jona_video_embed( $jona_video, get_the_title() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper. ?>
			<?php elseif ( has_post_thumbnail() ) : ?>
				<figure class="entry__hero"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?></figure>
			<?php endif; ?>

			<?php if ( $jona_audio ) : ?>
				<div class="audio-cta">
					<button type="button" class="btn btn--navy" data-jona-play-item data-src="<?php echo esc_url( $jona_audio ); ?>" data-title="<?php echo esc_attr( get_the_title() ); ?>" data-kind="teaching" data-id="<?php the_ID(); ?>">
						<?php echo jona_icon( 'play' ); // phpcs:ignore ?><span><?php esc_html_e( 'Écouter cet enseignement', 'jona-radio' ); ?></span>
					</button>
					<p class="note"><?php esc_html_e( 'La lecture se poursuit pendant que vous naviguez sur le site.', 'jona-radio' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="entry__content prose">
				<?php the_content(); ?>
			</div>
			<?php jona_theme_share( get_permalink(), get_the_title() ); ?>
		</div>
	</article>

	<?php
	$jona_related_args = array(
		'post_type'      => 'jona_teaching',
		'posts_per_page' => 3,
		'post__not_in'   => array( get_the_ID() ),
		'no_found_rows'  => true,
	);
	if ( is_array( $jona_terms ) && $jona_terms ) {
		$jona_related_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'jona_teaching_cat',
				'field'    => 'term_id',
				'terms'    => wp_list_pluck( $jona_terms, 'term_id' ),
			),
		);
	}
	$jona_related = new WP_Query( $jona_related_args );
	if ( $jona_related->have_posts() ) :
		?>
		<section class="section section--ivory" aria-labelledby="related-title">
			<div class="container">
				<h2 id="related-title" class="section__title"><?php esc_html_e( 'À découvrir aussi', 'jona-radio' ); ?></h2>
				<div class="grid grid--3">
					<?php
					while ( $jona_related->have_posts() ) :
						$jona_related->the_post();
						get_template_part( 'template-parts/card-teaching' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;
get_footer();
