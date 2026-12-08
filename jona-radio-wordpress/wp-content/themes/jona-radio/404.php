<?php
/**
 * Not found.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
jona_theme_page_header( __( 'Page introuvable', 'jona-radio' ), __( 'Cette page n’existe pas ou a été déplacée. La radio continue de jouer : choisissez une autre destination.', 'jona-radio' ) );
?>
<section class="section section--tight">
	<div class="container container--narrow">
		<form class="search-inline search-inline--lg" role="search" method="get" action="<?php echo esc_url( home_url( '/recherche/' ) ); ?>">
			<label class="sr-only" for="nf-search"><?php esc_html_e( 'Rechercher sur le site', 'jona-radio' ); ?></label>
			<?php echo jona_icon( 'search' ); // phpcs:ignore ?>
			<input type="search" id="nf-search" name="q" placeholder="<?php esc_attr_e( 'Rechercher…', 'jona-radio' ); ?>" maxlength="100">
			<button type="submit" class="btn btn--navy"><?php esc_html_e( 'Rechercher', 'jona-radio' ); ?></button>
		</form>
		<ul class="link-list">
			<?php foreach ( jona_theme_nav_items() as $jona_item ) : ?>
				<li><a href="<?php echo esc_url( $jona_item[1] ); ?>"><?php echo esc_html( $jona_item[0] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php
get_footer();
