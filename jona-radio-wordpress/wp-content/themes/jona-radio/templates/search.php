<?php
/**
 * Recherche (/recherche?q=…): programmes, teachings, events and pages.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_q     = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 100 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$jona_paged = max( 1, (int) get_query_var( 'paged' ) );
$jona_types = array(
	'jona_program'  => __( 'Programme', 'jona-radio' ),
	'jona_teaching' => __( 'Enseignement', 'jona-radio' ),
	'jona_event'    => __( 'Événement', 'jona-radio' ),
	'page'          => __( 'Page', 'jona-radio' ),
);
$jona_results = null;
if ( mb_strlen( $jona_q ) >= 2 ) {
	$jona_results = new WP_Query(
		array(
			'post_type'      => array_keys( $jona_types ),
			'post_status'    => 'publish',
			's'              => $jona_q,
			'posts_per_page' => 10,
			'paged'          => $jona_paged,
		)
	);
}

jona_theme_page_header( __( 'Recherche', 'jona-radio' ), '', '' );
?>
<section class="section section--tight">
	<div class="container container--narrow">
		<form class="search-inline search-inline--lg" role="search" method="get" action="<?php echo esc_url( home_url( '/recherche/' ) ); ?>">
			<label class="sr-only" for="site-search"><?php esc_html_e( 'Rechercher sur le site', 'jona-radio' ); ?></label>
			<?php echo jona_icon( 'search' ); // phpcs:ignore ?>
			<input type="search" id="site-search" name="q" value="<?php echo esc_attr( $jona_q ); ?>" placeholder="<?php esc_attr_e( 'Émission, enseignement, événement…', 'jona-radio' ); ?>" maxlength="100" minlength="2" required>
			<button type="submit" class="btn btn--navy"><?php esc_html_e( 'Rechercher', 'jona-radio' ); ?></button>
		</form>

		<?php if ( $jona_results ) : ?>
			<p class="results-count" role="status"><?php echo esc_html( sprintf( /* translators: 1: count 2: query */ _n( '%1$d résultat pour « %2$s »', '%1$d résultats pour « %2$s »', (int) $jona_results->found_posts, 'jona-radio' ), (int) $jona_results->found_posts, $jona_q ) ); ?></p>
			<?php if ( $jona_results->have_posts() ) : ?>
				<ol class="results">
					<?php
					while ( $jona_results->have_posts() ) :
						$jona_results->the_post();
						?>
						<li class="result">
							<p class="result__type"><?php echo esc_html( $jona_types[ get_post_type() ] ?? '' ); ?></p>
							<h2 class="result__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p class="result__text"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
						</li>
						<?php
					endwhile;
					?>
				</ol>
				<?php
				$jona_links = paginate_links(
					array(
						'base'      => home_url( '/recherche/page/%#%/' ) . '?q=' . rawurlencode( $jona_q ),
						'format'    => '',
						'current'   => $jona_paged,
						'total'     => (int) $jona_results->max_num_pages,
						'type'      => 'array',
						'prev_text' => __( 'Précédent', 'jona-radio' ),
						'next_text' => __( 'Suivant', 'jona-radio' ),
					)
				);
				if ( $jona_links ) {
					echo '<nav class="pagination" aria-label="' . esc_attr__( 'Pagination', 'jona-radio' ) . '"><ul>';
					foreach ( $jona_links as $jona_link ) {
						echo '<li>' . wp_kses_post( $jona_link ) . '</li>';
					}
					echo '</ul></nav>';
				}
				wp_reset_postdata();
				?>
			<?php else : ?>
				<?php jona_theme_empty( __( 'Aucun résultat.', 'jona-radio' ), __( 'Vérifiez l’orthographe ou essayez un mot plus général.', 'jona-radio' ), 'search' ); ?>
			<?php endif; ?>
		<?php elseif ( '' !== $jona_q ) : ?>
			<p class="note"><?php esc_html_e( 'Saisissez au moins deux caractères.', 'jona-radio' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
