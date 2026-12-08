<?php
/**
 * Minimal fallback for /direct and /recherche when the Jona theme is not active.
 *
 * @package JonaRadio
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="jona-fallback" style="max-width:720px;margin:2rem auto;padding:0 1rem">
	<h1><?php echo esc_html( wp_get_document_title() ); ?></h1>
	<p><?php esc_html_e( 'Cette page nécessite le thème Jona Radio.', 'jona-radio' ); ?></p>
</main>
<?php
get_footer();
