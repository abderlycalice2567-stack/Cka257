<?php
/**
 * Enseignements et messages: searchable library with category filters.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_is_tax = is_tax( 'jona_teaching_cat' );
$jona_q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$jona_action = $jona_is_tax ? get_term_link( get_queried_object() ) : home_url( '/enseignements/' );

jona_theme_page_header(
	$jona_is_tax ? single_term_title( '', false ) : __( 'Enseignements et messages', 'jona-radio' ),
	$jona_is_tax ? wp_strip_all_tags( term_description() ) : __( 'Enseignements bibliques, prière, éducation, culture et société : nourrir la foi et enrichir les connaissances.', 'jona-radio' ),
	__( 'Bibliothèque', 'jona-radio' )
);
?>
<section class="section section--tight">
	<div class="container">
		<div class="toolbar">
			<form class="search-inline" role="search" method="get" action="<?php echo esc_url( $jona_action ); ?>">
				<label class="sr-only" for="teaching-search"><?php esc_html_e( 'Rechercher un enseignement', 'jona-radio' ); ?></label>
				<?php echo jona_icon( 'search' ); // phpcs:ignore ?>
				<input type="search" id="teaching-search" name="q" value="<?php echo esc_attr( $jona_q ); ?>" placeholder="<?php esc_attr_e( 'Rechercher un enseignement…', 'jona-radio' ); ?>" maxlength="100">
				<button type="submit" class="btn btn--navy btn--sm"><?php esc_html_e( 'Rechercher', 'jona-radio' ); ?></button>
			</form>
		</div>
		<?php jona_theme_term_filters( 'jona_teaching_cat', home_url( '/enseignements/' ), __( 'Filtrer par catégorie', 'jona-radio' ) ); ?>

		<?php if ( '' !== $jona_q ) : ?>
			<p class="results-count" role="status">
				<?php
				global $wp_query;
				echo esc_html( sprintf( /* translators: 1: count 2: query */ _n( '%1$d résultat pour « %2$s »', '%1$d résultats pour « %2$s »', (int) $wp_query->found_posts, 'jona-radio' ), (int) $wp_query->found_posts, $jona_q ) );
				?>
				<a href="<?php echo esc_url( $jona_action ); ?>"><?php esc_html_e( 'Effacer', 'jona-radio' ); ?></a>
			</p>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="grid grid--3">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card-teaching' );
				endwhile;
				?>
			</div>
			<?php jona_theme_pagination(); ?>
		<?php elseif ( '' !== $jona_q ) : ?>
			<?php jona_theme_empty( __( 'Aucun enseignement ne correspond à votre recherche.', 'jona-radio' ), __( 'Essayez un autre mot ou parcourez les catégories.', 'jona-radio' ), 'search' ); ?>
		<?php else : ?>
			<?php jona_theme_empty( __( 'Les premiers enseignements seront publiés prochainement.', 'jona-radio' ), '', 'book' ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
