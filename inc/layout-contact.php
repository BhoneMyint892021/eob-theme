<?php
/**
 * Contact page layout (Design 2, design-reference/design2/contact.html),
 * for /event-organizer-contact/ (template "Contact page").
 *
 * eob_contact_map()    the page's Elementor items → the sections:
 *   hero (breadcrumb, eyebrow, the page title as the only H1, the old first
 *   heading as the gold italic line, the hero section's photo) · left: "Free
 *   quote", the old "We bring your event ideas to life!" heading and its
 *   paragraphs, the theme's quote form (inc/contact-form.php) · right: the
 *   black "Contacts" card (the old heading; green WhatsApp button with the
 *   old button's words; phone, email, address, hours from Customize → EOB
 *   contact, the same as the footer) · "Find us" card (Google Maps link) ·
 *   photo gallery: the old "event Organizer" heading and every old photo.
 *   Every word and photo of the old page is kept; the old Elementor form
 *   and map are replaced by the theme form and the "Find us" card.
 * eob_contact_render() prints them (page.php / templates/template-contact.php).
 * eob_contact_html()   the same content as clean HTML (page text, Rank Math).
 *
 * eob_page_layout() also lives here: the layout of any page (saved by the
 * converter, or made on the fly for the admin preview).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is this page the contact page (by slug)?
 *
 * @param WP_Post|int $post Page.
 * @return bool
 */
function eob_page_is_contact( $post ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && EOB_CONTACT_SLUG === $post->post_name;
}

/**
 * Maps the contact page's Elementor items to its layout.
 *
 * @param array $read eob_el_read() result.
 * @return array{layout:array,used:int[],unused:array,dropped:array,words_kept:int}
 */
function eob_contact_map( $read ) {
	$items = array();
	foreach ( $read['items'] as $i => $item ) {
		$items[] = $item + array( 'i' => $i );
	}
	$used   = array();
	$layout = array(
		'type'     => 'contact',
		'version'  => 1,
		'hero'     => array(
			'eyebrow' => 'Event Organizers Bangkok',
			'lead'    => '',
			'image'   => null,
		),
		'intro'    => array(
			'eyebrow' => 'Free quote',
			'title'   => '',
			'html'    => '',
		),
		'card'     => array(
			'title'    => 'Contacts',
			'whatsapp' => '',
			'old'      => '', // The old contact text (kept in the page text; the card shows the Customizer details).
		),
		'gallery'  => array(
			'title'  => '',
			'images' => array(),
			'html'   => '',
		),
		'extra'    => array(),
	);

	// Hero: the first heading of the first section (any level), and its photo.
	$top = $items ? $items[0]['top'] : 0;
	foreach ( $items as $item ) {
		if ( $item['top'] !== $top ) {
			break;
		}
		if ( 'heading' === $item['type'] && '' === $layout['hero']['lead'] ) {
			$layout['hero']['lead'] = $item['text'];
			$used[]                 = $item['i'];
		} elseif ( 'image' === $item['type'] && null === $layout['hero']['image'] ) {
			$layout['hero']['image'] = eob_layout_image( $item );
			$used[]                  = $item['i'];
		} elseif ( 'image' === $item['type'] && ! empty( $item['bg'] ) ) {
			$used[] = $item['i']; // Another background of the hero section: decoration.
		}
	}
	$rest = array_values(
		array_filter(
			$items,
			static function ( $item ) use ( $used ) {
				return ! in_array( $item['i'], $used, true );
			}
		)
	);

	$photos = array();
	foreach ( eob_home_blocks( $rest ) as $block ) {
		$text  = eob_block_html( $block );
		$plain = eob_plain( $text );
		// The old "Contacts" block (phone, email, address): the card.
		if ( preg_match( '/^contact/i', $block['title'] ) && ( '' === $plain || preg_match( '/phone|email|address|@|\+\d/i', $plain ) ) && '' === $layout['card']['old'] ) {
			$layout['card']['title'] = $block['title'];
			$layout['card']['old']   = $text;
			$photos                  = array_merge( $photos, $block['images'] );
			array_push( $used, ...$block['used'] );
			foreach ( $block['buttons'] as $button ) {
				$layout['card']['whatsapp'] = '' !== $layout['card']['whatsapp'] ? $layout['card']['whatsapp'] : $button['text'];
			}
			continue;
		}
		// "We bring your event ideas to life!" + its paragraphs: the intro.
		if ( '' !== $block['title'] && '' !== $plain && '' === $layout['intro']['title'] ) {
			$layout['intro']['title'] = $block['title'];
			$layout['intro']['html']  = $text;
			$photos                   = array_merge( $photos, $block['images'] );
			array_push( $used, ...$block['used'] );
			foreach ( $block['buttons'] as $button ) {
				$layout['card']['whatsapp'] = '' !== $layout['card']['whatsapp'] ? $layout['card']['whatsapp'] : $button['text'];
			}
			continue;
		}
		// "event Organizer" + photos (+ "Click here to contact Us on Whatsapp"):
		// the gallery title, the photos and the WhatsApp button's words.
		if ( $block['images'] || ( '' !== $block['title'] && '' === $plain ) ) {
			if ( '' !== $block['title'] && '' === $layout['gallery']['title'] ) {
				// "event Organizer" → "Event Organizer": capital first letter only
				// (approved text fix, developer 11 Nov 2026; every other word as it is).
				$layout['gallery']['title'] = mb_strtoupper( mb_substr( $block['title'], 0, 1 ) ) . mb_substr( $block['title'], 1 );
			} elseif ( '' !== $block['title'] ) {
				$text = '<p><strong>' . esc_html( $block['title'] ) . '</strong></p>' . $text;
			}
			$layout['gallery']['html'] .= $text;
			$photos                     = array_merge( $photos, $block['images'] );
			foreach ( $block['buttons'] as $button ) {
				if ( preg_match( '/whats\s*app/i', $button['text'] ) && '' === $layout['card']['whatsapp'] ) {
					$layout['card']['whatsapp'] = $button['text'];
				} else {
					$layout['gallery']['html'] .= '<p>' . esc_html( $button['text'] ) . '</p>';
				}
			}
			array_push( $used, ...$block['used'] );
			continue;
		}
		// Anything else: kept as text under the gallery (listed in Preview).
		foreach ( $block['buttons'] as $button ) {
			$text .= '<p>' . esc_html( $button['text'] ) . '</p>';
		}
		$layout['extra'][] = array(
			'title'  => $block['title'],
			'html'   => $text,
			'images' => array(),
		);
		array_push( $used, ...$block['used'] );
	}
	$layout['gallery']['images'] = array_map( 'eob_layout_image', $photos );
	if ( null === $layout['hero']['image'] && $photos ) {
		$layout['hero']['image'] = eob_layout_image( $photos[0] ); // No hero photo: the first photo of the page (also in the gallery).
	}

	$unused = array();
	$kept   = 0;
	foreach ( $read['items'] as $i => $item ) {
		if ( in_array( $i, $used, true ) ) {
			$kept += eob_el_item_words( $item );
		} else {
			$unused[] = $item;
		}
	}
	return array(
		'layout'     => $layout,
		'used'       => $used,
		'unused'     => $unused,
		'dropped'    => array(),
		'words_kept' => $kept,
	);
}

/**
 * Prints the contact layout.
 *
 * @param array $layout Layout.
 */
function eob_contact_render( $layout ) {
	$hero    = $layout['hero'];
	$card    = $layout['card'];
	$address = eob_contact( 'eob_address' );
	?>
	<section class="hero hero-sm contact-hero<?php echo $hero['image'] ? '' : ' hero--plain'; ?>">
		<?php echo eob_layout_img( $hero['image'], 'full', '100vw', true, 'hero__img' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="wrap hero__in">
			<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?php echo esc_html( eob_title() ); ?></span>
			</nav>
			<p class="eyebrow"><?php echo esc_html( $hero['eyebrow'] ); ?></p>
			<h1><?php echo esc_html( eob_title() ); ?></h1>
			<?php if ( '' !== $hero['lead'] ) : ?>
				<p class="lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="sec contact-top">
		<div class="wrap contact-grid">
			<div class="contact-form">
				<p class="eyebrow"><?php echo esc_html( $layout['intro']['eyebrow'] ); ?></p>
				<?php if ( '' !== $layout['intro']['title'] ) : ?>
					<h2><?php echo esc_html( $layout['intro']['title'] ); ?></h2>
				<?php endif; ?>
				<p class="contact-form__line"><?php esc_html_e( 'Fill in the form and our team will get back to you with a free quote.', 'eob' ); ?></p>
				<?php eob_quote_form(); ?>
			</div>
			<aside class="contact-card" data-eob-location="contact_page">
				<h2><?php echo esc_html( $card['title'] ); ?></h2>
				<?php eob_whatsapp_link( 'contact_page', 'wa-btn', '' !== $card['whatsapp'] ? $card['whatsapp'] : __( 'Click here to contact us on WhatsApp', 'eob' ) ); ?>
				<?php if ( eob_phones() ) : ?>
					<h3><?php esc_html_e( 'Phone', 'eob' ); ?></h3>
					<p>
						<?php foreach ( eob_phones() as $n => $phone ) : ?>
							<?php echo $n ? '<br>' : ''; ?><?php eob_phone_link( 'contact_page', '', false, $phone ); ?>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<?php if ( eob_emails() ) : ?>
					<h3><?php esc_html_e( 'Email', 'eob' ); ?></h3>
					<p>
						<?php foreach ( eob_emails() as $n => $email ) : ?>
							<?php echo $n ? '<br>' : ''; ?><?php eob_email_link( 'contact_page', '', false, $email ); ?>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<?php if ( '' !== $address ) : ?>
					<h3><?php esc_html_e( 'Address', 'eob' ); ?></h3>
					<address><?php echo nl2br( esc_html( $address ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped first. ?></address>
				<?php endif; ?>
				<?php if ( '' !== eob_contact( 'eob_hours' ) ) : ?>
					<h3><?php esc_html_e( 'Opening hours', 'eob' ); ?></h3>
					<p><?php echo esc_html( eob_contact( 'eob_hours' ) ); ?></p>
				<?php endif; ?>
			</aside>
		</div>
	</section>

	<?php if ( '' !== trim( $layout['intro']['html'] ) ) : ?>
		<?php // The old page's 2 intro paragraphs (same words, same links), under the form. ?>
		<section class="sec contact-why">
			<div class="wrap">
				<p class="eyebrow"><?php esc_html_e( 'Why choose us', 'eob' ); ?></p>
				<div class="prose contact-why__text"><?php echo wp_kses( $layout['intro']['html'], eob_layout_kses() ); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// v0.6.11: "Our events" photos + "Find us" in ONE section (design-reference/
	// contact/EOB-contact-photos-and-map-combined.html, Option C): label + the
	// old heading (H2, same words), a moving photo ribbon (the old page's photos
	// + the 6th photo from Customize → EOB contact; shown twice for a seamless
	// loop, the copy aria-hidden; pauses on hover / keyboard focus; no movement
	// with prefers-reduced-motion), then one white card: the Google Map left
	// (Customize → EOB contact → map embed address) and the details right
	// (address; hours, phone, email from the same settings as the top bar;
	// "Open in Google Maps" + "WhatsApp us"). Phones: details, then the map.
	$eob_photos = array_values( array_filter( $layout['gallery']['images'] ) );
	$eob_extra  = (int) eob_contact( 'eob_contact_photo6' );
	if ( $eob_extra && wp_attachment_is_image( $eob_extra ) && ! in_array( $eob_extra, array_map( 'intval', array_column( $eob_photos, 'id' ) ), true ) ) {
		$eob_photos[] = array(
			'id'  => $eob_extra,
			'url' => (string) wp_get_attachment_url( $eob_extra ),
			'alt' => (string) get_post_meta( $eob_extra, '_wp_attachment_image_alt', true ),
		);
	}
	$eob_embed = eob_map_embed_url(); // v0.6.12: the cleaned Customizer link (pb= link or <iframe> code), else the default map. Never ''.
	$eob_hours = eob_contact( 'eob_hours' );
	$eob_phone = eob_phone_display();
	$eob_mail  = eob_email();
	?>
	<section class="sec sec-cream ev-sec" data-eob-location="contact_find">
		<?php if ( '' !== $layout['gallery']['title'] || '' !== $layout['gallery']['html'] ) : ?>
			<div class="wrap">
				<?php if ( '' !== $layout['gallery']['title'] ) : ?>
					<p class="ev-eb"><?php esc_html_e( 'Our events', 'eob' ); ?></p>
					<h2 class="ev-h"><?php echo esc_html( $layout['gallery']['title'] ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $layout['gallery']['html'] ) : ?>
					<div class="prose ev-text"><?php echo wp_kses( $layout['gallery']['html'], eob_layout_kses() ); ?></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $eob_photos ) : ?>
			<div class="ev-marq" role="region" aria-label="<?php esc_attr_e( 'Event photos', 'eob' ); ?>" tabindex="0">
				<div class="ev-track">
					<?php foreach ( array( false, true ) as $eob_copy ) : // The 2nd pass = the copy (seamless loop). ?>
						<?php foreach ( $eob_photos as $image ) : ?>
							<figure class="ev-photo"<?php echo $eob_copy ? ' aria-hidden="true"' : ''; ?>><?php echo eob_layout_img( $image, 'medium_large', '(max-width: 960px) 280px, 320px' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
		<div class="wrap">
			<div class="ev-card<?php echo '' === $eob_embed ? ' ev-card--nomap' : ''; ?>">
				<?php if ( '' !== $eob_embed ) : ?>
					<?php // skip-lazy / data-no-lazy: cache plugins' "lazy-load iframes" (Breeze and others) leave this map alone; the browser's own loading="lazy" stays. ?>
					<div class="ev-map"><iframe class="skip-lazy no-lazy" data-no-lazy="1" src="<?php echo esc_url( $eob_embed, array( 'https' ) ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: place. */ __( 'Map: %s', 'eob' ), eob_contact( 'eob_map_title' ) ) ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
				<?php endif; ?>
				<div class="ev-det">
					<p class="ev-eb"><?php esc_html_e( 'Find us', 'eob' ); ?></p>
					<h3 class="ev-ah"><?php echo esc_html( eob_contact( 'eob_map_title' ) ); ?></h3>
					<p class="ev-ad"><?php echo esc_html( eob_contact( 'eob_map_line' ) ); ?></p>
					<ul class="ev-info">
						<?php if ( '' !== $eob_hours ) : ?>
							<li><span class="ev-ic" aria-hidden="true">◷</span><span><b><?php esc_html_e( 'Opening hours', 'eob' ); ?></b><br><?php echo esc_html( $eob_hours ); ?></span></li>
						<?php endif; ?>
						<?php if ( '' !== $eob_phone ) : ?>
							<li><span class="ev-ic" aria-hidden="true">✆</span><span><b><?php esc_html_e( 'Phone', 'eob' ); ?></b><br><?php eob_phone_link( 'contact_find', '', false, $eob_phone ); ?></span></li>
						<?php endif; ?>
						<?php if ( '' !== $eob_mail ) : ?>
							<li><span class="ev-ic" aria-hidden="true">✉</span><span><b><?php esc_html_e( 'Email', 'eob' ); ?></b><br><?php eob_email_link( 'contact_find', '', false, $eob_mail ); ?></span></li>
						<?php endif; ?>
					</ul>
					<div class="ev-btns">
						<a class="ev-b ev-b--wine" href="<?php echo esc_url( eob_contact( 'eob_map_url' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in Google Maps', 'eob' ); ?></a>
						<?php eob_whatsapp_link( 'contact_find', 'ev-b ev-b--wa', __( 'WhatsApp us', 'eob' ) ); ?>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php foreach ( $layout['extra'] as $block ) : ?>
		<section class="sec sec--extra">
			<div class="wrap prose">
				<?php if ( '' !== $block['title'] ) : ?>
					<h2><?php echo esc_html( $block['title'] ); ?></h2>
				<?php endif; ?>
				<?php echo wp_kses( $block['html'], eob_layout_kses() ); ?>
			</div>
		</section>
	<?php endforeach; ?>
	<?php
}

/**
 * The contact layout as clean HTML for the page text (same words and
 * photos; the old contact text as it was).
 *
 * @param array $layout Layout.
 * @return string
 */
function eob_contact_html( $layout ) {
	$out  = '' !== $layout['hero']['lead'] ? '<h2>' . esc_html( $layout['hero']['lead'] ) . '</h2>' : '';
	$out .= $layout['hero']['image'] ? eob_figure( $layout['hero']['image'] ) : '';
	$out .= '' !== $layout['intro']['title'] ? '<h2>' . esc_html( $layout['intro']['title'] ) . '</h2>' : '';
	$out .= $layout['intro']['html'];
	$out .= '<h2>' . esc_html( $layout['card']['title'] ) . '</h2>' . $layout['card']['old'];
	$out .= '' !== $layout['card']['whatsapp'] ? '<p><a href="' . esc_attr( eob_whatsapp_url() ) . '">' . esc_html( $layout['card']['whatsapp'] ) . '</a></p>' : '';
	$out .= '' !== $layout['gallery']['title'] ? '<h2>' . esc_html( $layout['gallery']['title'] ) . '</h2>' : '';
	$out .= $layout['gallery']['html'];
	foreach ( array_filter( $layout['gallery']['images'] ) as $image ) {
		$out .= eob_figure( $image );
	}
	foreach ( $layout['extra'] as $block ) {
		$out .= ( '' !== $block['title'] ? '<h2>' . esc_html( $block['title'] ) . '</h2>' : '' ) . $block['html'];
	}
	return eob_fix_html_urls( $out );
}

/**
 * The layout of a page: the one saved by the converter, or (admin preview
 * link of Tools → EOB tools) one made on the fly from the Elementor data,
 * for the pages that have a Design 2 layout (Home, Contact). Else null.
 *
 * @param int $post_id Page ID.
 * @return array|null
 */
function eob_page_layout( $post_id ) {
	if ( ! $post_id ) {
		return null;
	}
	if ( eob_is_layout_preview() ) {
		if ( (int) get_option( 'page_on_front' ) === (int) $post_id ) {
			return eob_home_map( eob_el_read( $post_id ) )['layout'];
		}
		if ( eob_page_is_contact( $post_id ) ) {
			return eob_contact_map( eob_el_read( $post_id ) )['layout'];
		}
	}
	return eob_saved_layout( $post_id );
}
