<?php
/**
 * Small helpers: logos, icons, tracked links, site name.
 *
 * Tracked links carry data-eob-location (click_location of the GTM event,
 * assets/js/main.js); "Free quote" links also carry data-eob-quote.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Default header icon and footer logo (Design 2, red-carpet logo). */
define( 'EOB_ICON_FILE', 'assets/img/eob-icon-red-carpet-cutout.png' );
define( 'EOB_LOGO_FILE', 'assets/img/eob-logo-red-carpet-cutout.png' );

/**
 * The site's name: the Site Title, or "Event Organizers Bangkok" when the
 * title looks like a server name (a fresh Cloudways copy).
 *
 * @return string
 */
function eob_site_name() {
	$name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
	if ( '' === $name || preg_match( '/cloudwaysapps|wordpress-/i', $name ) ) {
		return 'Event Organizers Bangkok';
	}
	return $name;
}

/**
 * Prints the header brand: the logo (Customize → EOB logo & footer → Header
 * logo, else the theme's red-carpet icon) and, unless switched off there,
 * "Event Organizers / BANGKOK" in metallic gold.
 *
 * The Site Identity logo (custom_logo) is never used: staging and live
 * still hold the old white swirl logo there.
 */
function eob_logo() {
	$logo_id = absint( eob_contact( 'eob_header_logo' ) );
	$img     = $logo_id ? wp_get_attachment_image(
		$logo_id,
		'medium',
		false,
		array(
			'class'         => 'brand__img',
			'alt'           => '',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		)
	) : '';
	if ( '' === $img ) {
		$img = sprintf(
			'<img class="brand__img" src="%s" alt="" width="240" height="165" loading="eager" fetchpriority="high">',
			esc_url( eob_asset_url( EOB_ICON_FILE ) )
		);
	}
	$text = '1' === eob_contact( 'eob_show_name' )
		? '<span class="brand__text"><span class="brand__name">Event Organizers</span><span class="brand__city">Bangkok</span></span>'
		: '';
	printf(
		'<a class="brand" href="%1$s" rel="home" aria-label="%2$s">%3$s%4$s</a>',
		esc_url( home_url( '/' ) ),
		/* translators: %s: site name. */
		esc_attr( sprintf( __( '%s, home', 'eob' ), eob_site_name() ) ),
		$img, // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
		$text // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
	);
}

/**
 * Prints the footer logo: Customize → EOB logo & footer → Footer logo, else
 * the theme's full red-carpet logo.
 */
function eob_footer_logo() {
	$logo_id = absint( eob_contact( 'eob_footer_logo' ) );
	$img     = $logo_id ? wp_get_attachment_image(
		$logo_id,
		'medium_large',
		false,
		array(
			'class'   => 'foot-brand__img',
			'alt'     => eob_site_name(),
			'loading' => 'lazy',
		)
	) : '';
	if ( '' === $img ) {
		$img = sprintf(
			'<img class="foot-brand__img" src="%1$s" alt="%2$s" width="640" height="441" loading="lazy" decoding="async">',
			esc_url( eob_asset_url( EOB_LOGO_FILE ) ),
			esc_attr( eob_site_name() )
		);
	}
	printf( '<a class="foot-brand__link" href="%1$s" rel="home">%2$s</a>', esc_url( home_url( '/' ) ), $img ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
}

/**
 * Inline SVG icon (tiny, no icon font).
 *
 * @param string $name whatsapp|phone|mail|clock|pin|chevron|arrow.
 * @return string SVG markup.
 */
function eob_icon( $name ) {
	$paths = array(
		'whatsapp' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.4 8.4 0 1 1 21 11.5z"/>',
		'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'      => '<path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Zm0-9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>',
		'chevron'  => '<path d="M6 9l6 6 6-6"/>',
		'arrow'    => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Prints a "Free quote" link to the contact page (tracked as quote_click).
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param string $label    Text ('' = "Free quote").
 */
function eob_quote_link( $location, $class = 'btn btn--gold', $label = '' ) {
	printf(
		'<a class="%1$s" href="%2$s" data-eob-quote data-eob-location="%3$s">%4$s</a>',
		esc_attr( $class ),
		esc_url( eob_quote_url() ), // Customize → EOB contact → "Quote / contact page link" (v0.12.0).
		esc_attr( $location ),
		esc_html( '' !== $label ? $label : __( 'Free quote', 'eob' ) )
	);
}

/**
 * Prints a WhatsApp link, or nothing while no WhatsApp number is set.
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param string $label    Text ('' = "WhatsApp us").
 * @param bool   $icon     Show the WhatsApp icon before the text.
 */
function eob_whatsapp_link( $location, $class = '', $label = '', $icon = false ) {
	if ( '' === eob_whatsapp_number() ) {
		return;
	}
	printf(
		'<a class="%1$s" href="%2$s" target="_blank" rel="noopener" data-eob-location="%3$s">%4$s%5$s</a>',
		esc_attr( $class ),
		esc_attr( eob_whatsapp_url() ), // esc_attr: esc_url() would drop encoded line breaks.
		esc_attr( $location ),
		$icon ? eob_icon( 'whatsapp' ) : '', // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( '' !== $label ? $label : __( 'WhatsApp us', 'eob' ) )
	);
}

/**
 * Prints a phone link, or nothing while no phone is set.
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param bool   $icon     Show the phone icon before the number.
 * @param string $phone    Number ('' = the first one).
 */
function eob_phone_link( $location, $class = '', $icon = false, $phone = '' ) {
	$phone = '' !== $phone ? $phone : eob_phone_display();
	if ( '' === $phone ) {
		return;
	}
	printf(
		'<a class="%1$s" href="%2$s" data-eob-location="%3$s">%4$s%5$s</a>',
		esc_attr( $class ),
		esc_url( eob_phone_href( $phone ) ),
		esc_attr( $location ),
		$icon ? eob_icon( 'phone' ) : '', // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $phone )
	);
}

/**
 * Prints an email link, or nothing while no email is set.
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param bool   $icon     Show the mail icon before the address.
 * @param string $email    Address ('' = the first one).
 */
function eob_email_link( $location, $class = '', $icon = false, $email = '' ) {
	$email = '' !== $email ? $email : eob_email();
	if ( '' === $email ) {
		return;
	}
	printf(
		'<a class="%1$s" href="%2$s" data-eob-location="%3$s">%4$s%5$s</a>',
		esc_attr( $class ),
		esc_url( 'mailto:' . $email ),
		esc_attr( $location ),
		$icon ? eob_icon( 'mail' ) : '', // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $email )
	);
}
