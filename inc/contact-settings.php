<?php
/**
 * Business details, editable in Appearance > Customize > "EOB contact"
 * (and "EOB logo & footer").
 *
 * Defaults = the details of the current live site (developer, 11 Nov 2026):
 * phones, WhatsApp, emails, address, hours. They are used only while the
 * Customizer field is empty: a value typed in the Customizer always wins,
 * so client can change them later without code. (Emptying a field brings the
 * default back; it does not hide it.)
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings: key => [default, label, type, section]. Type is text, emails /
 * phones (a comma list), textarea, checkbox or image (attachment ID).
 *
 * @return array<string,array{0:string,1:string,2:string,3:string}>
 */
function eob_contact_fields() {
	return array(
		'eob_phone'       => array( '+66 64 932 3315, +66 98 665 0127, +66 80 619 3928', __( 'Phone numbers in the footer (comma list, in this order). Empty = the live site’s numbers.', 'eob' ), 'phones', 'eob_contact' ),
		'eob_topbar_phone' => array( '+66 98 665 0127', __( 'Phone in the top bar. Empty = +66 98 665 0127.', 'eob' ), 'phones', 'eob_contact' ),
		'eob_whatsapp'    => array( '66986650127', __( 'WhatsApp number (country code, digits only). Empty = 66986650127.', 'eob' ), 'text', 'eob_contact' ),
		'eob_email'       => array( 'info@bangkokpartyplanner.com, sales@bangkokpartyplanner.com, contact@bangkokpartyplanner.com', __( 'Emails shown on the site (comma list): the first one is in the top bar, all of them in the footer. They do not receive the forms (see the 3 form email settings below). Empty = the live site’s emails.', 'eob' ), 'emails', 'eob_contact' ),
		'eob_hours'       => array( 'Mon – Sat: 10:00 – 20:30', __( 'Opening hours (top bar, footer). Empty = Mon – Sat: 10:00 – 20:30.', 'eob' ), 'text', 'eob_contact' ),
		'eob_address'     => array( "Event Organizers Bangkok Co., Ltd.\nSukhumvit 26 Road, 39/4 Soi Atthakrawi1 Khwang, Khlong Tan, Ket, Khlong Toei, Bangkok 10110", __( 'Office address (footer, Contact page), one line per line. Default = the Google Business profile address, word for word (client, 17 Nov 2026).', 'eob' ), 'textarea', 'eob_contact' ),
		'eob_form_emails' => array( '', __( 'Contact / Quote email: who receives the Contact Us page form and every quote form. Several addresses: separate them with commas; wrong ones are dropped when you publish. Empty = the site’s admin email (Settings → General).', 'eob' ), 'emails', 'eob_contact' ),
		'eob_form_emails_corporate' => array( '', __( 'Quote email – Corporate event / Team building / Treasure hunt: who receives quote forms with one of these 3 types. Several addresses: separate them with commas. Empty = the Contact / Quote email.', 'eob' ), 'emails', 'eob_contact' ),
		'eob_hiring_email_managers' => array( '', __( 'Hiring email – Managers: who receives the applications of /hiring-event-staff-bangkok/ (For Managers), with the uploaded files attached. Several addresses: separate them with commas; wrong ones are dropped when you publish. Empty = the form shows a friendly error and nothing is sent.', 'eob' ), 'emails', 'eob_contact' ),
		'eob_hiring_email_performers' => array( '', __( 'Hiring email – Performers: who receives the applications of /for-performers/ (For Performers), with the uploaded files attached. Several addresses: separate them with commas; wrong ones are dropped when you publish. Empty = the form shows a friendly error and nothing is sent.', 'eob' ), 'emails', 'eob_contact' ),
		'eob_map_title'   => array( 'Sukhumvit 26 Road, 39/4 Soi Atthakrawi1 Khwang', __( 'Contact page "Find us" card: title.', 'eob' ), 'text', 'eob_contact' ),
		'eob_map_line'    => array( 'Khlong Tan, Ket, Khlong Toei, Bangkok 10110', __( 'Contact page "Find us" card: line under the title.', 'eob' ), 'text', 'eob_contact' ),
		'eob_map_url'     => array( 'https://www.google.com/maps/search/?api=1&query=Sukhumvit+26+Road%2C+39%2F4+Soi+Atthakrawi1+Khwang%2C+Khlong+Tan%2C+Ket%2C+Khlong+Toei%2C+Bangkok+10110', __( 'Contact page "Open in Google Maps" link.', 'eob' ), 'text', 'eob_contact' ),
		'eob_map_embed'   => array( EOB_MAP_EMBED_DEFAULT, __( 'Contact page map: paste the Google Maps "Embed a map" link (https://www.google.com/maps/embed?pb=…) or the whole <iframe …> code; a …&output=embed link works too. No API key. Empty or not a Google Maps embed = the default map (the Google Business address, Sukhumvit 26).', 'eob' ), 'mapembed', 'eob_contact' ),
		'eob_contact_photo6' => array( '', __( 'Contact page "Our events" photo row: the 6th photo (Media Library; use the optimised WebP, alt text set in the Media Library). Empty = 5 photos.', 'eob' ), 'image', 'eob_contact' ),
		'eob_google_rating' => array( '5.0', __( 'Google rating shown on the Home reviews (e.g. 5.0).', 'eob' ), 'text', 'eob_reviews' ),
		'eob_google_count'  => array( '27', __( 'Number of Google reviews (e.g. 27).', 'eob' ), 'text', 'eob_reviews' ),
		'eob_google_url'    => array( 'https://share.google/qZphFxE58iH8yPUM9', __( '"Read all reviews on Google" link (the Google profile). Opens in a new tab.', 'eob' ), 'url', 'eob_reviews' ),
		'eob_company'     => array( 'Event Organizers Bangkok Co., Ltd.', __( 'Company name (footer copyright line).', 'eob' ), 'text', 'eob_contact' ),
		'eob_gtm_id'      => array( '', __( 'Google Tag Manager ID (GTM-XXXXXXX). Empty = GTM is not loaded by the theme. Never set it while the GTM4WP plugin also loads GTM.', 'eob' ), 'text', 'eob_contact' ),
		'eob_header_logo' => array( '', __( 'Header logo (icon, transparent background). Empty = the red-carpet icon of the theme. The Site Identity logo is not used.', 'eob' ), 'image', 'eob_brand' ),
		'eob_show_name'   => array( '1', __( 'Show "Event Organizers / BANGKOK" in gold next to the header logo (untick if the uploaded logo already has the name in it).', 'eob' ), 'checkbox', 'eob_brand' ),
		'eob_footer_logo' => array( '', __( 'Footer logo (full logo, transparent background). Empty = the red-carpet logo of the theme.', 'eob' ), 'image', 'eob_brand' ),
		'eob_footer_line' => array( 'We bring your event ideas to life, in Bangkok and all over Thailand.', __( 'Line under the footer logo. Empty = the default line.', 'eob' ), 'text', 'eob_brand' ),
		'eob_payment'     => array( 'Payment: Wise · Credit card · Bank transfer · USDT', __( 'Payment line (footer bottom). Empty = the default line.', 'eob' ), 'text', 'eob_brand' ),
	);
}

/**
 * The default Contact page map (no API key), used when the Customizer field
 * is empty or does not hold a Google Maps embed (v0.6.12).
 */
const EOB_MAP_EMBED_DEFAULT = 'https://maps.google.com/maps?q=Sukhumvit%2026%20Road%2C%2039%2F4%20Soi%20Atthakrawi1%20Khwang%2C%20Khlong%20Tan%2C%20Ket%2C%20Khlong%20Toei%2C%20Bangkok%2010110&z=16&output=embed';

/**
 * A Google Maps embed address from what was pasted, or '' (v0.6.12).
 *
 * Accepts: an embed link (https://www.google.com/maps/embed?pb=…), a
 * …/maps?q=…&output=embed link, the whole <iframe src="…"> code from Google
 * ("Share → Embed a map"), a // link, and a value saved by an older theme
 * version after WordPress's URL cleaner removed the quotes of pasted
 * <iframe> code (iframe%20src=https://…%20width=600…).
 *
 * @param string $raw What is in the field.
 * @return string
 */
function eob_map_embed_clean( $raw ) {
	$raw = html_entity_decode( trim( (string) $raw ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '#\bsrc\s*=\s*(["\'])(.*?)\1#is', $raw, $m ) ) { // Whole <iframe> code.
		$raw = $m[2];
	}
	if ( ! preg_match( '#(?:https?:)?//(?:www\.|maps\.)?google\.[a-z.]{2,8}/maps\b[^\s"\'<>]*#i', $raw, $m ) ) {
		return '';
	}
	$url = preg_replace( '#%20(?:width|height|style|frameborder|allowfullscreen|loading|referrerpolicy|title|class|id)\b.*$#i', '', $m[0] ); // Leftover iframe attributes.
	$url = 0 === strpos( $url, '//' ) ? 'https:' . $url : preg_replace( '#^http:#i', 'https:', $url );
	$parts = wp_parse_url( $url );
	$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
	$path  = (string) ( $parts['path'] ?? '' );
	$query = (string) ( $parts['query'] ?? '' );
	if ( ! preg_match( '/^(?:www\.|maps\.)?google\.[a-z.]{2,8}$/', $host ) ) {
		return '';
	}
	$is_embed = 0 === strpos( $path, '/maps/embed' ) || preg_match( '/(?:^|&)output=embed(?:&|$)/', $query );
	return $is_embed ? $url : '';
}

/**
 * Customizer sanitizer of the map field: keeps only a clean Google Maps
 * embed address ('' = the default map).
 *
 * @param string $value Value.
 * @return string
 */
function eob_sanitize_map_embed( $value ) {
	return eob_map_embed_clean( $value );
}

/**
 * The Contact page map address: the Customizer value when it is a Google
 * Maps embed, else the default. Never '' (the map always shows).
 *
 * @return string
 */
function eob_map_embed_url() {
	$url = eob_map_embed_clean( (string) get_theme_mod( 'eob_map_embed', '' ) );
	return '' !== $url ? $url : EOB_MAP_EMBED_DEFAULT;
}

/**
 * Reads one setting (Customizer value or default).
 *
 * @param string $key A key of eob_contact_fields().
 * @return string
 */
function eob_contact( $key ) {
	$fields  = eob_contact_fields();
	$default = $fields[ $key ][0] ?? '';
	$value   = trim( (string) get_theme_mod( $key, $default ) );
	// An empty field uses the default (not for checkboxes / images: there
	// empty means "off" / "the theme's file").
	if ( '' === $value && ! in_array( $fields[ $key ][2] ?? '', array( 'checkbox', 'image' ), true ) ) {
		$value = $default;
	}
	return $value;
}

/**
 * Splits a comma list.
 *
 * @param string $value Value.
 * @return string[]
 */
function eob_list( $value ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/[,;\n]+/', (string) $value ) ) ) );
}

/**
 * The phone numbers shown on the site.
 *
 * @return string[]
 */
function eob_phones() {
	return eob_list( eob_contact( 'eob_phone' ) );
}

/**
 * The top bar phone number (else the first footer number), or ''.
 *
 * @return string
 */
function eob_phone_display() {
	$top = eob_list( eob_contact( 'eob_topbar_phone' ) );
	if ( $top ) {
		return $top[0];
	}
	$phones = eob_phones();
	return $phones ? $phones[0] : '';
}

/**
 * A phone number for tel: links, e.g. "tel:+66986650127".
 *
 * @param string $phone Number ('' = the first one).
 * @return string
 */
function eob_phone_href( $phone = '' ) {
	$phone = '' !== $phone ? $phone : eob_phone_display();
	return 'tel:+' . preg_replace( '/\D+/', '', $phone );
}

/**
 * WhatsApp number in the digits-only format wa.me expects.
 *
 * @return string
 */
function eob_whatsapp_number() {
	return preg_replace( '/\D+/', '', eob_contact( 'eob_whatsapp' ) );
}

/**
 * wa.me link with an optional pre-filled message. Print it with
 * esc_attr(), not esc_url().
 *
 * @param string $message Text to pre-fill.
 * @return string
 */
function eob_whatsapp_url( $message = '' ) {
	$url = 'https://wa.me/' . eob_whatsapp_number();
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * The enquiry emails (valid addresses only).
 *
 * @return string[]
 */
function eob_emails() {
	return array_values( array_filter( array_map( 'sanitize_email', eob_list( eob_contact( 'eob_email' ) ) ), 'is_email' ) );
}

/**
 * The first email (top bar), or ''.
 *
 * @return string
 */
function eob_email() {
	$emails = eob_emails();
	return $emails ? $emails[0] : '';
}

/**
 * Customizer sanitizer of a comma list of emails.
 *
 * @param string $value Value.
 * @return string
 */
function eob_sanitize_emails( $value ) {
	return implode( ', ', eob_valid_emails( $value ) );
}

/**
 * The valid addresses of a comma list: spaces trimmed, wrong addresses
 * dropped, each address once (v0.19.2).
 *
 * @param string $value Comma list.
 * @return string[]
 */
function eob_valid_emails( $value ) {
	$out = array();
	foreach ( eob_list( $value ) as $email ) {
		$email = sanitize_email( $email );
		if ( is_email( $email ) && ! isset( $out[ strtolower( $email ) ] ) ) {
			$out[ strtolower( $email ) ] = $email;
		}
	}
	return array_values( $out );
}

/**
 * The recipients of a form: the valid addresses of one Customizer setting
 * (Customize → EOB contact). No address is written in the code.
 *
 * @param string $key Setting: eob_form_emails, eob_hiring_email_managers or eob_hiring_email_performers.
 * @return string[]
 */
function eob_form_email_list( $key ) {
	return eob_valid_emails( eob_contact( $key ) );
}

/**
 * Customizer sanitizer of a comma list of phone numbers (digits, spaces,
 * +, -, brackets only).
 *
 * @param string $value Value.
 * @return string
 */
function eob_sanitize_phones( $value ) {
	$phones = array();
	foreach ( eob_list( $value ) as $phone ) {
		$phone = trim( preg_replace( '/[^\d\s+\-()]/', '', $phone ) );
		if ( preg_match( '/\d{6,}/', preg_replace( '/\D+/', '', $phone ) ) ) {
			$phones[] = $phone;
		}
	}
	return implode( ', ', $phones );
}

/**
 * A Customizer checkbox: '1' or ''.
 *
 * @param mixed $value Value.
 * @return string
 */
function eob_sanitize_checkbox( $value ) {
	return empty( $value ) ? '' : '1';
}

/**
 * The GTM container ID when it is valid ("GTM-XXXXXXX"), else ''.
 *
 * @return string
 */
function eob_gtm_id() {
	$id = strtoupper( eob_contact( 'eob_gtm_id' ) );
	return preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $id ) ? $id : '';
}

add_action( 'customize_register', 'eob_customize_register' );
/**
 * Adds the "EOB contact" and "EOB logo & footer" Customizer sections.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function eob_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'eob_contact',
		array(
			'title'       => __( 'EOB contact', 'eob' ),
			'description' => __( 'Shown in the top bar and the footer. Empty fields are left out of the site.', 'eob' ),
			'priority'    => 30,
		)
	);
	$wp_customize->add_section(
		'eob_brand',
		array(
			'title'       => __( 'EOB logo & footer', 'eob' ),
			'description' => __( 'Header and footer logos of the theme. Empty = the red-carpet logos of the theme. The Site Identity logo is not used (Site Identity stays as it is).', 'eob' ),
			'priority'    => 31,
		)
	);
	$wp_customize->add_section(
		'eob_reviews',
		array(
			'title'       => __( 'EOB Reviews', 'eob' ),
			'description' => __( 'The Home reviews ribbon: Google rating, number of Google reviews and the Google profile link. The review texts are in the theme file inc/reviews-data.php.', 'eob' ),
			'priority'    => 32,
		)
	);
	$sanitize = array(
		'text'     => 'sanitize_text_field',
		'emails'   => 'eob_sanitize_emails',
		'phones'   => 'eob_sanitize_phones',
		'textarea' => 'sanitize_textarea_field',
		'checkbox' => 'eob_sanitize_checkbox',
		'image'    => 'absint',
		'url'      => 'esc_url_raw',
		'mapembed' => 'eob_sanitize_map_embed', // Not esc_url_raw: it breaks pasted <iframe> code.
	);
	foreach ( eob_contact_fields() as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $field[0],
				'sanitize_callback' => $sanitize[ $field[2] ],
			)
		);
		if ( 'image' === $field[2] ) {
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					$key,
					array(
						'label'     => $field[1],
						'section'   => $field[3],
						'mime_type' => 'image',
					)
				)
			);
			continue;
		}
		$types = array(
			'textarea' => 'textarea',
			'checkbox' => 'checkbox',
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field[1],
				'section' => $field[3],
				'type'    => $types[ $field[2] ] ?? 'text',
			)
		);
	}

	// v0.12.0: the link of every "Contact us now", "Free quote", "Get a free
	// quote", "Free quote →" and "Contact us" button (eob_quote_url()).
	$wp_customize->add_setting(
		'eob_quote_page',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'eob_quote_page',
		array(
			'label'       => __( 'Quote / contact page link', 'eob' ),
			'description' => __( 'Every "Contact us now", "Free quote", "Get a free quote", "Free quote →" and "Contact us" button of the site opens this page (saved by its ID: it keeps working if the address changes). "— Select —" = the Contact page. On the Contact page the buttons open its form directly (#quote). WhatsApp buttons use the WhatsApp number above.', 'eob' ),
			'section'     => 'eob_contact',
			'type'        => 'dropdown-pages',
			'priority'    => 5,
		)
	);
}
