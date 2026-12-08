<?php
/**
 * Header. Everything inside #jona-app is replaced on internal navigation; the
 * audio player (footer.php) sits outside it so playback is never interrupted.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Aller au contenu', 'jona-radio' ); ?></a>
<div id="jona-app" data-title="<?php echo esc_attr( wp_get_document_title() ); ?>" data-body-class="<?php echo esc_attr( implode( ' ', get_body_class() ) ); ?>">
	<?php if ( 'production' !== wp_get_environment_type() ) : ?>
		<div class="env-banner" role="note"><?php echo esc_html( sprintf( /* translators: %s environment name */ __( 'Version de %s — non publique, exclue des moteurs de recherche', 'jona-radio' ), 'staging' === wp_get_environment_type() ? __( 'préproduction', 'jona-radio' ) : __( 'développement', 'jona-radio' ) ) ); ?></div>
	<?php endif; ?>
	<header class="site-header">
		<div class="container site-header__inner">
			<?php jona_theme_logo(); ?>
			<nav class="nav nav--desktop" aria-label="<?php esc_attr_e( 'Navigation principale', 'jona-radio' ); ?>">
				<?php jona_theme_nav( 'nav' ); ?>
			</nav>
			<div class="site-header__actions">
				<a class="icon-btn" href="<?php echo esc_url( home_url( '/recherche/' ) ); ?>"><?php echo jona_icon( 'search' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Rechercher', 'jona-radio' ); ?></span></a>
				<button type="button" class="btn btn--gold btn--sm site-header__live" data-jona-play aria-label="<?php esc_attr_e( 'Écouter en direct', 'jona-radio' ); ?>">
					<?php echo jona_icon( 'play' ); // phpcs:ignore ?><span><?php esc_html_e( 'Écouter en direct', 'jona-radio' ); ?></span>
				</button>
				<button type="button" class="icon-btn menu-toggle" aria-expanded="false" aria-controls="mobile-menu">
					<?php echo jona_icon( 'menu' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Ouvrir le menu', 'jona-radio' ); ?></span>
				</button>
			</div>
		</div>
		<div class="mobile-menu" id="mobile-menu" hidden>
			<nav class="nav nav--mobile" aria-label="<?php esc_attr_e( 'Menu mobile', 'jona-radio' ); ?>">
				<?php jona_theme_nav( 'nav' ); ?>
			</nav>
			<?php jona_theme_social_list( 'social social--menu' ); ?>
		</div>
	</header>
	<main id="main" tabindex="-1">
