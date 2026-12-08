<?php
/**
 * Contact (handoff 3.7): verified details from station settings and the form.
 * Works without JavaScript (POST + redirect); app.js submits it with fetch so
 * the radio keeps playing.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();

$jona_state   = class_exists( 'Jona_Contact' ) ? Jona_Contact::flash_state() : array();
$jona_errors  = $jona_state['errors'] ?? array();
$jona_old     = $jona_state['old'] ?? array();
$jona_sent    = isset( $_GET['envoi'] ) && 'ok' === $_GET['envoi']; // phpcs:ignore WordPress.Security.NonceVerification
$jona_privacy = get_page_by_path( 'politique-de-confidentialite', OBJECT, 'page' );
$jona_email   = jona_theme_setting( 'contact_email' );
$jona_phone   = jona_theme_setting( 'contact_phone' );
$jona_address = jona_theme_setting( 'address' );

$jona_field = static function ( $key ) use ( $jona_errors ) {
	return isset( $jona_errors[ $key ] ) ? ' aria-invalid="true" aria-describedby="err-' . esc_attr( $key ) . '"' : '';
};
$jona_error = static function ( $key ) use ( $jona_errors ) {
	echo '<p class="field__error" id="err-' . esc_attr( $key ) . '"' . ( isset( $jona_errors[ $key ] ) ? '' : ' hidden' ) . '>' . esc_html( $jona_errors[ $key ] ?? '' ) . '</p>';
};

while ( have_posts() ) :
	the_post();
	jona_theme_page_header( get_the_title(), __( 'Une question, une proposition de partenariat, une intention de prière ? Écrivez-nous.', 'jona-radio' ), __( 'Nous joindre', 'jona-radio' ) );
	?>
	<section class="section section--tight">
		<div class="container contact">
			<aside class="contact__info">
				<?php if ( get_the_content() ) : ?>
					<div class="prose"><?php the_content(); ?></div>
				<?php endif; ?>
				<ul class="contact-list">
					<?php if ( $jona_address ) : ?>
						<li><?php echo jona_icon( 'pin' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Adresse', 'jona-radio' ); ?></strong><br><?php echo nl2br( esc_html( $jona_address ) ); ?></span></li>
					<?php endif; ?>
					<?php if ( $jona_email ) : ?>
						<li><?php echo jona_icon( 'mail' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Email', 'jona-radio' ); ?></strong><br><a href="<?php echo esc_url( 'mailto:' . $jona_email ); ?>"><?php echo esc_html( $jona_email ); ?></a></span></li>
					<?php endif; ?>
					<?php if ( $jona_phone ) : ?>
						<li><?php echo jona_icon( 'phone' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Téléphone', 'jona-radio' ); ?></strong><br><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $jona_phone ) ); ?>"><?php echo esc_html( $jona_phone ); ?></a></span></li>
					<?php endif; ?>
				</ul>
				<?php jona_theme_social_list( 'social social--large social--dark' ); ?>
			</aside>

			<div class="contact__form-wrap" id="formulaire">
				<?php if ( class_exists( 'Jona_Contact' ) ) : ?>
					<div class="form-status<?php echo $jona_sent ? ' form-status--ok' : ( $jona_state ? ' form-status--error' : '' ); ?>" role="status" aria-live="polite" tabindex="-1" data-form-status <?php echo ( $jona_sent || $jona_state ) ? '' : 'hidden'; ?>>
						<?php
						if ( $jona_sent ) {
							esc_html_e( 'Merci, votre message a bien été reçu. Nous vous répondrons dès que possible.', 'jona-radio' );
						} elseif ( $jona_state ) {
							echo esc_html( $jona_state['message'] ?? '' );
						}
						?>
					</div>
					<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-contact-form>
						<input type="hidden" name="action" value="jona_contact">
						<input type="hidden" name="jona_token" value="<?php echo esc_attr( Jona_Contact::token() ); ?>">
						<div class="hp" aria-hidden="true">
							<label for="c-website"><?php esc_html_e( 'Ne pas remplir', 'jona-radio' ); ?></label>
							<input type="text" id="c-website" name="website" tabindex="-1" autocomplete="off">
						</div>

						<div class="form__row">
							<div class="field">
								<label for="c-name"><?php esc_html_e( 'Nom complet', 'jona-radio' ); ?> <span class="req" aria-hidden="true">*</span></label>
								<input type="text" id="c-name" name="name" required maxlength="120" autocomplete="name" value="<?php echo esc_attr( $jona_old['name'] ?? '' ); ?>"<?php echo $jona_field( 'name' ); // phpcs:ignore ?>>
								<?php $jona_error( 'name' ); ?>
							</div>
							<div class="field">
								<label for="c-email"><?php esc_html_e( 'Adresse email', 'jona-radio' ); ?> <span class="req" aria-hidden="true">*</span></label>
								<input type="email" id="c-email" name="email" required maxlength="190" autocomplete="email" value="<?php echo esc_attr( $jona_old['email'] ?? '' ); ?>"<?php echo $jona_field( 'email' ); // phpcs:ignore ?>>
								<?php $jona_error( 'email' ); ?>
							</div>
						</div>
						<div class="form__row">
							<div class="field">
								<label for="c-phone"><?php esc_html_e( 'Téléphone', 'jona-radio' ); ?> <span class="field__opt"><?php esc_html_e( '(facultatif)', 'jona-radio' ); ?></span></label>
								<input type="tel" id="c-phone" name="phone" maxlength="40" autocomplete="tel" value="<?php echo esc_attr( $jona_old['phone'] ?? '' ); ?>"<?php echo $jona_field( 'phone' ); // phpcs:ignore ?>>
								<?php $jona_error( 'phone' ); ?>
							</div>
							<div class="field">
								<label for="c-subject"><?php esc_html_e( 'Objet', 'jona-radio' ); ?> <span class="req" aria-hidden="true">*</span></label>
								<select id="c-subject" name="subject" required<?php echo $jona_field( 'subject' ); // phpcs:ignore ?> data-subject>
									<option value=""><?php esc_html_e( 'Choisir…', 'jona-radio' ); ?></option>
									<?php foreach ( Jona_Contact::subjects() as $jona_k => $jona_label ) : ?>
										<option value="<?php echo esc_attr( $jona_k ); ?>" <?php selected( $jona_old['subject'] ?? '', $jona_k ); ?>><?php echo esc_html( $jona_label ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php $jona_error( 'subject' ); ?>
							</div>
						</div>
						<p class="note note--prayer" data-prayer-note hidden><?php esc_html_e( 'Votre demande de prière est confidentielle : elle n’est accessible qu’à l’équipe pastorale autorisée et supprimée automatiquement après la durée de conservation.', 'jona-radio' ); ?></p>
						<div class="field">
							<label for="c-message"><?php esc_html_e( 'Message', 'jona-radio' ); ?> <span class="req" aria-hidden="true">*</span></label>
							<textarea id="c-message" name="message" rows="7" required maxlength="5000"<?php echo $jona_field( 'message' ); // phpcs:ignore ?>><?php echo esc_textarea( $jona_old['message'] ?? '' ); ?></textarea>
							<?php $jona_error( 'message' ); ?>
						</div>
						<div class="field field--check">
							<input type="checkbox" id="c-consent" name="consent" value="1" required <?php checked( ! empty( $jona_old['consent'] ) ); ?><?php echo $jona_field( 'consent' ); // phpcs:ignore ?>>
							<label for="c-consent">
								<?php esc_html_e( 'J’accepte que Jona Radio utilise ces informations uniquement pour répondre à mon message.', 'jona-radio' ); ?>
								<?php if ( $jona_privacy && 'publish' === $jona_privacy->post_status ) : ?>
									<a href="<?php echo esc_url( get_permalink( $jona_privacy ) ); ?>"><?php esc_html_e( 'Politique de confidentialité', 'jona-radio' ); ?></a>
								<?php endif; ?>
							</label>
							<?php $jona_error( 'consent' ); ?>
						</div>
						<button type="submit" class="btn btn--navy btn--lg"><?php esc_html_e( 'Envoyer le message', 'jona-radio' ); ?></button>
					</form>
				<?php else : ?>
					<?php jona_theme_empty( __( 'Le formulaire sera disponible prochainement.', 'jona-radio' ), '', 'mail' ); ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
