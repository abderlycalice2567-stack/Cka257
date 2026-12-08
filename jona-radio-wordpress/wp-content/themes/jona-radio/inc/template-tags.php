<?php
/**
 * Template helpers for the Jona Radio theme.
 *
 * @package JonaRadioTheme
 */

defined( 'ABSPATH' ) || exit;

function jona_theme_plugin_active(): bool {
	return class_exists( 'Jona_Settings' );
}

function jona_theme_setting( string $key, string $fallback = '' ): string {
	if ( ! jona_theme_plugin_active() ) {
		return $fallback;
	}
	$value = Jona_Settings::get( $key, $fallback );
	return is_scalar( $value ) ? (string) $value : $fallback;
}

/** Player artwork: fallback artwork, else the logo. */
function jona_theme_artwork(): ?array {
	if ( ! jona_theme_plugin_active() ) {
		return null;
	}
	return Jona_Settings::image( (int) Jona_Settings::get( 'artwork_id' ), 'jona-square' )
		?? Jona_Settings::image( (int) Jona_Settings::get( 'logo_id' ), 'medium' );
}

/** Logo: station logo setting, else the Customizer logo, else a typographic wordmark. */
function jona_theme_logo( string $context = 'header' ) {
	$name = jona_theme_setting( 'name', get_bloginfo( 'name' ) );
	$logo = jona_theme_plugin_active() ? Jona_Settings::image( (int) Jona_Settings::get( 'logo_id' ), 'medium' ) : null;
	echo '<a class="brand brand--' . esc_attr( $context ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	if ( $logo ) {
		printf( '<img class="brand__logo" src="%1$s" width="%2$d" height="%3$d" alt="%4$s">', esc_url( $logo['url'] ), (int) $logo['width'], (int) $logo['height'], esc_attr( $name ) );
	} elseif ( has_custom_logo() ) {
		$id  = (int) get_theme_mod( 'custom_logo' );
		echo wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'brand__logo', 'alt' => $name ) );
	} else {
		echo '<span class="brand__mark" aria-hidden="true">' . jona_icon( 'radio' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
		echo '<span class="brand__text"><span class="brand__name">' . esc_html( $name ) . '</span>';
		if ( 'footer' !== $context ) {
			echo '<span class="brand__tag">' . esc_html( jona_theme_setting( 'genre' ) ) . '</span>';
		}
		echo '</span>';
	}
	echo '</a>';
}

/** Is this URL the current section? */
function jona_theme_is_current( string $url ): bool {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$req  = trailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
	$path = trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$home = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	if ( $path === $home ) {
		return $req === $home;
	}
	return 0 === strpos( $req, $path );
}

/** The seven primary modules. Unpublished pages are not linked. */
function jona_theme_nav_items(): array {
	$items = array(
		array( __( 'Accueil', 'jona-radio' ), home_url( '/' ) ),
		array( __( 'Écouter en direct', 'jona-radio' ), home_url( '/direct/' ) ),
		array( __( 'Programmes', 'jona-radio' ), home_url( '/programmes/' ) ),
		array( __( 'Enseignements', 'jona-radio' ), home_url( '/enseignements/' ) ),
		array( __( 'Événements', 'jona-radio' ), home_url( '/evenements/' ) ),
	);
	foreach ( array( 'a-propos' => __( 'À propos', 'jona-radio' ), 'contact' => __( 'Contact', 'jona-radio' ) ) as $slug => $label ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page && 'publish' === $page->post_status ) {
			$items[] = array( $label, get_permalink( $page ) );
		}
	}
	return $items;
}

function jona_theme_nav( string $class = 'nav' ) {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => $class . '__list',
				'depth'          => 1,
			)
		);
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '__list">';
	foreach ( jona_theme_nav_items() as $item ) {
		$current = jona_theme_is_current( $item[1] );
		printf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $item[1] ),
			$current ? ' aria-current="page"' : '',
			esc_html( $item[0] )
		);
	}
	echo '</ul>';
}

function jona_theme_breadcrumbs() {
	if ( ! class_exists( 'Jona_SEO' ) ) {
		return;
	}
	$trail = Jona_SEO::breadcrumbs();
	if ( count( $trail ) < 2 ) {
		return;
	}
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Fil d’Ariane', 'jona-radio' ) . '"><ol>';
	$last = count( $trail ) - 1;
	foreach ( $trail as $i => $crumb ) {
		if ( $crumb[1] && $i !== $last ) {
			echo '<li><a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $crumb[0] ) . '</a></li>';
		} else {
			echo '<li><span aria-current="page">' . esc_html( $crumb[0] ) . '</span></li>';
		}
	}
	echo '</ol></nav>';
}

/** WhatsApp, Facebook and copy-link sharing (no third-party scripts). */
function jona_theme_share( string $url, string $title ) {
	$wa = 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url );
	$fb = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url );
	?>
	<div class="share" role="group" aria-label="<?php esc_attr_e( 'Partager', 'jona-radio' ); ?>">
		<span class="share__label"><?php esc_html_e( 'Partager', 'jona-radio' ); ?></span>
		<a class="share__btn" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener noreferrer" data-track="social_click" data-network="whatsapp"><?php echo jona_icon( 'whatsapp' ); // phpcs:ignore ?><span class="sr-only">WhatsApp</span></a>
		<a class="share__btn" href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener noreferrer" data-track="social_click" data-network="facebook"><?php echo jona_icon( 'facebook' ); // phpcs:ignore ?><span class="sr-only">Facebook</span></a>
		<button type="button" class="share__btn" data-copy-link="<?php echo esc_url( $url ); ?>" data-share-title="<?php echo esc_attr( $title ); ?>"><?php echo jona_icon( 'link' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Copier le lien', 'jona-radio' ); ?></span></button>
		<span class="share__status" role="status" aria-live="polite"></span>
	</div>
	<?php
}

function jona_theme_social_list( string $class = 'social' ) {
	if ( ! function_exists( 'jona_social_links' ) ) {
		return;
	}
	$links = jona_social_links();
	if ( ! $links ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $links as $key => $link ) {
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener noreferrer me" data-track="social_click" data-network="%2$s">%3$s<span class="sr-only">%4$s</span></a></li>',
			esc_url( $link['url'] ),
			esc_attr( $key ),
			jona_icon( $key ), // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
			esc_html( $link['label'] )
		);
	}
	echo '</ul>';
}

function jona_theme_empty( string $title, string $text = '', string $icon = 'radio' ) {
	echo '<div class="empty">' . jona_icon( $icon ) . '<p class="empty__title">' . esc_html( $title ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
	if ( '' !== $text ) {
		echo '<p class="empty__text">' . esc_html( $text ) . '</p>';
	}
	echo '</div>';
}

function jona_theme_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_text' => __( 'Précédent', 'jona-radio' ),
			'next_text' => __( 'Suivant', 'jona-radio' ),
			'mid_size'  => 1,
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="pagination" aria-label="' . esc_attr__( 'Pagination', 'jona-radio' ) . '"><ul>';
	foreach ( $links as $link ) {
		echo '<li>' . wp_kses_post( $link ) . '</li>';
	}
	echo '</ul></nav>';
}

/** Category chips linking to taxonomy archives (crawlable, no JS needed). */
function jona_theme_term_filters( string $taxonomy, string $all_url, string $label ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$current = is_tax( $taxonomy ) ? get_queried_object_id() : 0;
	echo '<nav class="filters" aria-label="' . esc_attr( $label ) . '"><ul>';
	printf( '<li><a class="chip" href="%1$s"%2$s>%3$s</a></li>', esc_url( $all_url ), $current ? '' : ' aria-current="page"', esc_html__( 'Tout', 'jona-radio' ) );
	foreach ( $terms as $term ) {
		printf(
			'<li><a class="chip" href="%1$s"%2$s>%3$s</a></li>',
			esc_url( get_term_link( $term ) ),
			$current === $term->term_id ? ' aria-current="page"' : '',
			esc_html( $term->name )
		);
	}
	echo '</ul></nav>';
}

function jona_theme_page_header( string $title, string $intro = '', string $eyebrow = '' ) {
	echo '<header class="page-header"><div class="container">';
	jona_theme_breadcrumbs();
	if ( '' !== $eyebrow ) {
		echo '<p class="eyebrow">' . esc_html( $eyebrow ) . '</p>';
	}
	echo '<h1 class="page-header__title">' . esc_html( $title ) . '</h1>';
	if ( '' !== $intro ) {
		echo '<p class="page-header__intro">' . esc_html( $intro ) . '</p>';
	}
	echo '</div></header>';
}

/** Inline SVG icons (decorative: aria-hidden). */
function jona_icon( string $name ): string {
	$paths = array(
		'play'      => '<path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z" fill="currentColor" stroke="none"/>',
		'pause'     => '<rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor" stroke="none"/><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor" stroke="none"/>',
		'volume'    => '<path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/>',
		'mute'      => '<path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="m22 9-6 6M16 9l6 6"/>',
		'share'     => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
		'link'      => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
		'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'       => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'phone'     => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'radio'     => '<path d="M4.9 19.1a10 10 0 0 1 0-14.2M7.8 16.2a6 6 0 0 1 0-8.4M16.2 7.8a6 6 0 0 1 0 8.4M19.1 4.9a10 10 0 0 1 0 14.2"/><circle cx="12" cy="12" r="2" fill="currentColor"/>',
		'retry'     => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
		'book'      => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14Z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
		'facebook'  => '<path d="M14 9h3V5h-3a4 4 0 0 0-4 4v2H7v4h3v7h4v-7h3l1-4h-4V9.5a.5.5 0 0 1 .5-.5Z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
		'youtube'   => '<path d="M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1c.3-1.2.4-2.5.4-3.8s-.1-2.6-.4-3.8Z"/><path d="m10 15 5-3-5-3v6Z" fill="currentColor"/>',
		'whatsapp'  => '<path d="M3 21l1.7-5A8.5 8.5 0 1 1 8 19.4L3 21Z"/><path d="M9 9.5c.3 1.6 1.9 3.6 3.6 4.4l1.2-1.1 2 .9c-.2 1-1 1.8-2 1.8A6 6 0 0 1 8 9.7c0-1 .8-1.8 1.8-2l.9 2-1.1 1.2"/>',
		'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.6 2.3 4.4 5 4.8"/>',
		'x'         => '<path d="M4 4l16 16M20 4 4 20"/>',
	);
	$inner = $paths[ $name ] ?? $paths['radio'];
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}
