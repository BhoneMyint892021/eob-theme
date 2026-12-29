<?php
/**
 * Elementor reader (from the BTH converter engine): turns a page's
 * Elementor layout (_elementor_data) into a flat list of "items" in reading
 * order, which the layout mappers (inc/layout-home.php) put into the new
 * Design 2 sections. Read-only: nothing is saved here.
 *
 * Item types:
 * - heading: text, level (1–6)
 * - text:    html (cleaned: p, ul, ol, li, a, strong, em, br only)
 * - image:   id, url, alt, bg (true = a section / column background)
 * - button:  text, url
 * - list:    items (plain texts)
 * Every item also has: top (index of its top-level section), col (ID of
 * its column / container), widget (Elementor widget type).
 *
 * Widgets hidden on desktop (Elementor "Hide on desktop": phone-only
 * copies of desktop widgets) are left out, so texts are not doubled.
 * Global widgets and templates are read from their library item.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Elementor elements of a post (or a library template).
 *
 * @param int $post_id Post ID.
 * @return array
 */
function eob_el_elements( $post_id ) {
	$data = get_post_meta( $post_id, '_elementor_data', true );
	if ( is_string( $data ) ) {
		$data = json_decode( $data, true );
	}
	return is_array( $data ) ? $data : array();
}

/**
 * Words of a text (HTML allowed).
 *
 * @param string $text Text.
 * @return int
 */
function eob_words( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', (string) $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/[\p{Zs}\s]+/u', ' ', $text ) );
	return '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
}

/**
 * Plain text of a setting: tags removed, entities decoded, spaces joined.
 *
 * @param string $html HTML.
 * @return string
 */
function eob_plain( $html ) {
	$text = preg_replace( '#<br\s*/?>#i', ' ', (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/[\p{Zs}\s]+/u', ' ', $text ) );
}

/**
 * Cleans the HTML of a text widget: only p, ul, ol, li, a, strong, em, br;
 * no style / class attributes; empty paragraphs removed; plain text gets
 * paragraphs. Links to the live domain become links to this site.
 *
 * @param string $html HTML.
 * @return string
 */
function eob_clean_html( $html ) {
	$allowed = array(
		'p'      => array(),
		'br'     => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'a'      => array( 'href' => true ),
	);
	$html    = preg_replace( '#</(?:div|h[1-6])>#i', '</p>', (string) $html );
	$html    = preg_replace( '#<(?:div|h[1-6])\b[^>]*>#i', '<p>', $html );
	$html    = wp_kses( $html, $allowed );
	$html    = preg_replace( '#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#i', '', $html );
	$html    = preg_replace_callback(
		'#href="([^"]*)"#i',
		static function ( $m ) {
			return 'href="' . esc_url( eob_local_url( html_entity_decode( $m[1] ) ) ) . '"';
		},
		$html
	);
	$html = trim( $html );
	if ( '' !== $html && ! preg_match( '#<(?:p|ul|ol)\b#i', $html ) ) {
		$html = wpautop( $html );
	}
	return trim( $html );
}

/**
 * A link of the old site made local: a link to eventorganizersbangkok.com
 * (the live domain, still in the staging copy) points to the same path on
 * this site, so staging links stay on staging. Other links are unchanged.
 *
 * @param string $url URL.
 * @return string
 */
function eob_local_url( $url ) {
	return eob_fix_url( $url ); // inc/images.php: CDN wrapper removed, this site's host.
}

/**
 * The Media Library attachment of an uploads URL, or 0: the exact file, else
 * the original of a resized / "-scaled" copy (photo-1024x684.jpg → photo.jpg).
 *
 * @param string $url Local uploads URL.
 * @return int
 */
function eob_attachment_id( $url ) {
	$id = (int) attachment_url_to_postid( $url );
	if ( ! $id ) {
		$plain = preg_replace( '/-(?:\d+x\d+|scaled)(?=\.[a-z0-9]+$)/i', '', (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( $plain !== (string) wp_parse_url( $url, PHP_URL_PATH ) ) {
			$id = (int) attachment_url_to_postid( home_url( $plain ) );
		}
	}
	return $id;
}

/**
 * An image of the Media Library from an Elementor image setting (or an
 * <img>): its attachment ID (checked; found from the URL when missing), its
 * local URL (no CDN, no "www."), alt. Images that are not in this site's
 * uploads are ignored (never hotlinked).
 *
 * @param mixed $image Setting {id, url, alt}.
 * @return array|null {id, url, alt}
 */
function eob_el_image( $image ) {
	if ( ! is_array( $image ) || ( empty( $image['url'] ) && empty( $image['id'] ) ) ) {
		return null;
	}
	$id = (int) ( $image['id'] ?? 0 );
	if ( $id && 'attachment' !== get_post_type( $id ) ) {
		$id = 0;
	}
	$url = $id ? (string) wp_get_attachment_url( $id ) : '';
	if ( '' === $url ) {
		$url = eob_fix_url( (string) ( $image['url'] ?? '' ) );
	}
	if ( false === strpos( $url, '/wp-content/uploads/' ) ) {
		return null;
	}
	if ( 0 !== strpos( $url, home_url() ) && 0 !== strpos( $url, '/' ) ) {
		return null; // Another site's uploads: not ours.
	}
	if ( ! $id ) {
		$id = eob_attachment_id( $url );
	}
	return array(
		'id'  => $id,
		'url' => $url,
		'alt' => trim( (string) ( $image['alt'] ?? '' ) ),
	);
}

/**
 * The HTML of a text widget as items, in order: headings typed inside the
 * text (<h1>–<h6>: the Home hero's H1 is one), images inside the text
 * (<img>, with their wp-image-ID), and the text between them (cleaned).
 *
 * @param array  $ctx    Context, by reference.
 * @param string $html   HTML.
 * @param string $widget Widget type.
 */
function eob_el_html_items( &$ctx, $html, $widget ) {
	$parts = preg_split( '#(<h[1-6]\b[^>]*>.*?</h[1-6]>|<img\b[^>]*>)#is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	foreach ( $parts as $part ) {
		if ( preg_match( '#^<h([1-6])\b[^>]*>(.*)</h\1>$#is', $part, $m ) ) {
			$url = preg_match( '#<a\b[^>]*href=(["\'])(.*?)\1#i', $m[2], $a ) ? eob_local_url( html_entity_decode( $a[2] ) ) : '';
			if ( '' !== eob_plain( $m[2] ) ) {
				eob_el_add( $ctx, 'heading', array( 'text' => eob_plain( $m[2] ), 'level' => (int) $m[1], 'url' => $url ), $widget );
			}
			continue;
		}
		if ( preg_match( '#^<img\b#i', $part ) ) {
			$src   = preg_match( '#\bsrc=(["\'])(.*?)\1#i', $part, $s ) ? html_entity_decode( $s[2] ) : '';
			$alt   = preg_match( '#\balt=(["\'])(.*?)\1#i', $part, $a ) ? html_entity_decode( $a[2] ) : '';
			$id    = preg_match( '#wp-image-(\d+)#', $part, $w ) ? (int) $w[1] : 0;
			$image = eob_el_image(
				array(
					'id'  => $id,
					'url' => $src,
					'alt' => $alt,
				)
			);
			if ( $image ) {
				eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $widget );
			}
			continue;
		}
		$text = eob_clean_html( $part );
		if ( '' !== eob_plain( $text ) ) {
			eob_el_add( $ctx, 'text', array( 'html' => $text ), $widget );
		}
	}
}

/**
 * The YouTube ID of a video URL, or ''.
 *
 * @param string $url URL.
 * @return string
 */
function eob_youtube_id( $url ) {
	return preg_match( '~(?:youtu\.be/|[?&]v=|embed/|shorts/|live/)([A-Za-z0-9_-]{11})~', (string) $url, $m ) ? $m[1] : '';
}

/**
 * Is an element hidden on desktop (a phone-only copy)?
 *
 * @param array $settings Settings.
 * @return bool
 */
function eob_el_hidden_desktop( $settings ) {
	return ! empty( $settings['hide_desktop'] );
}

/**
 * Text keys of widgets the reader does not know (ElementsKit, Ultimate
 * Addons…): headings, then texts.
 *
 * @return array{0:string[],1:string[]}
 */
function eob_el_generic_keys() {
	return array(
		array( 'title', 'title_text', 'heading', 'heading_title', 'ekit_heading_title', 'infobox_title', 'uael_heading_title', 'box_title', 'ekit_icon_box_title_text', 'ekit_image_box_title_text' ),
		array( 'editor', 'text', 'description', 'description_text', 'content', 'infobox_description', 'ekit_heading_extra_title', 'ekit_icon_box_description_text', 'ekit_image_box_description_text', 'sub_heading', 'subtitle' ),
	);
}

/**
 * Flattens an element tree into items (see the file header).
 *
 * @param array $elements Elements.
 * @param array $ctx      By reference: items[], skipped[label => count], top, col, depth.
 */
function eob_el_walk( $elements, &$ctx ) {
	foreach ( (array) $elements as $index => $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		if ( 0 === $ctx['level'] ) {
			$ctx['top'] = (int) $index;
		}
		$type     = (string) ( $el['elType'] ?? '' );
		$settings = (array) ( $el['settings'] ?? array() );
		if ( eob_el_hidden_desktop( $settings ) ) {
			$ctx['skipped']['hidden on desktop (phone copy)'] = ( $ctx['skipped']['hidden on desktop (phone copy)'] ?? 0 ) + 1;
			continue;
		}
		if ( 'widget' !== $type ) {
			$col = $ctx['col'];
			if ( in_array( $type, array( 'column', 'container' ), true ) ) {
				$ctx['col'] = (string) ( $el['id'] ?? uniqid() );
			}
			// Background images of sections, columns and containers.
			foreach ( array( 'background_image', 'background_overlay_image' ) as $key ) {
				$image = eob_el_image( $settings[ $key ] ?? null );
				if ( $image ) {
					eob_el_add( $ctx, 'image', $image + array( 'bg' => true ), 'background' );
					break;
				}
			}
			++$ctx['level'];
			eob_el_walk( (array) ( $el['elements'] ?? array() ), $ctx );
			--$ctx['level'];
			$ctx['col'] = $col;
			continue;
		}
		eob_el_widget( (string) ( $el['widgetType'] ?? '' ), $settings, $el, $ctx );
	}
}

/**
 * Adds an item.
 *
 * @param array  $ctx    Context, by reference.
 * @param string $type   Item type.
 * @param array  $data   Item data.
 * @param string $widget Widget type.
 */
function eob_el_add( &$ctx, $type, $data, $widget ) {
	$ctx['items'][] = array_merge(
		array(
			'type'   => $type,
			'top'    => $ctx['top'],
			'col'    => $ctx['col'],
			'widget' => $widget,
		),
		$data
	);
}

/**
 * One widget → items.
 *
 * @param string $type     Widget type.
 * @param array  $s        Settings.
 * @param array  $el       Element.
 * @param array  $ctx      Context, by reference.
 */
function eob_el_widget( $type, $s, $el, &$ctx ) {
	$level = static function ( $tag, $default ) {
		return preg_match( '/^h([1-6])$/', (string) $tag, $m ) ? (int) $m[1] : $default;
	};
	switch ( $type ) {
		case 'global':
		case 'template':
			$library = 'global' === $type ? (int) ( $el['templateID'] ?? 0 ) : (int) ( $s['template_id'] ?? 0 );
			if ( $library && $ctx['depth'] < 3 ) {
				++$ctx['depth'];
				eob_el_walk( eob_el_elements( $library ), $ctx );
				--$ctx['depth'];
			}
			return;
		case 'heading':
			$text = eob_plain( $s['title'] ?? '' );
			if ( '' !== $text ) {
				$url = trim( (string) ( $s['link']['url'] ?? '' ) );
				eob_el_add( $ctx, 'heading', array( 'text' => $text, 'level' => $level( $s['header_size'] ?? '', 2 ), 'url' => eob_local_url( $url ) ), $type );
			}
			return;
		case 'text-editor':
			eob_el_html_items( $ctx, (string) ( $s['editor'] ?? '' ), $type );
			return;
		case 'image':
			$image = eob_el_image( $s['image'] ?? null );
			if ( $image ) {
				eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $type );
			}
			return;
		case 'image-box':
		case 'icon-box':
			$image = eob_el_image( $s['image'] ?? null );
			if ( $image ) {
				eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $type );
			}
			if ( '' !== eob_plain( $s['title_text'] ?? '' ) ) {
				eob_el_add( $ctx, 'heading', array( 'text' => eob_plain( $s['title_text'] ), 'level' => $level( $s['title_size'] ?? '', 3 ), 'url' => eob_local_url( (string) ( $s['link']['url'] ?? '' ) ) ), $type );
			}
			if ( '' !== eob_plain( $s['description_text'] ?? '' ) ) {
				eob_el_add( $ctx, 'text', array( 'html' => eob_clean_html( $s['description_text'] ) ), $type );
			}
			return;
		case 'button':
			$text = eob_plain( $s['text'] ?? '' );
			if ( '' !== $text ) {
				eob_el_add( $ctx, 'button', array( 'text' => $text, 'url' => eob_local_url( (string) ( $s['link']['url'] ?? '' ) ) ), $type );
			}
			return;
		case 'icon-list':
			$items = array();
			foreach ( (array) ( $s['icon_list'] ?? array() ) as $row ) {
				$text = eob_plain( $row['text'] ?? '' );
				if ( '' !== $text ) {
					$items[] = $text;
				}
			}
			if ( $items ) {
				eob_el_add( $ctx, 'list', array( 'items' => $items ), $type );
			}
			return;
		case 'html':
			eob_el_html_items( $ctx, (string) ( $s['html'] ?? '' ), $type );
			return;
		case 'image-gallery':
		case 'gallery':
		case 'image-carousel':
		case 'media-carousel':
			foreach ( (array) ( $s['wp_gallery'] ?? $s['gallery'] ?? $s['carousel'] ?? $s['slides'] ?? array() ) as $image ) {
				$image = eob_el_image( isset( $image['image'] ) ? $image['image'] : $image );
				if ( $image ) {
					eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $type );
				}
			}
			return;
		case 'video':
			$url = trim( (string) ( $s['youtube_url'] ?? $s['vimeo_url'] ?? $s['dailymotion_url'] ?? '' ) );
			if ( '' !== $url ) {
				eob_el_add( $ctx, 'video', array( 'url' => $url, 'youtube' => eob_youtube_id( $url ) ), $type );
			}
			return;
		case 'accordion':
		case 'toggle':
		case 'nested-accordion':
			// Questions and answers: each question an H3, its answer a text (every word kept).
			foreach ( (array) ( $s['tabs'] ?? $s['items'] ?? array() ) as $row ) {
				$q = eob_plain( $row['tab_title'] ?? $row['item_title'] ?? '' );
				$a = eob_clean_html( (string) ( $row['tab_content'] ?? '' ) );
				if ( '' !== $q ) {
					eob_el_add( $ctx, 'heading', array( 'text' => $q, 'level' => 3, 'url' => '' ), $type );
				}
				if ( '' !== eob_plain( $a ) ) {
					eob_el_add( $ctx, 'text', array( 'html' => $a ), $type );
				}
			}
			return;
		case 'testimonial':
			// A review: its text, name, job and photo (all kept).
			$text = eob_clean_html( (string) ( $s['testimonial_content'] ?? '' ) );
			if ( '' !== eob_plain( $text ) ) {
				eob_el_add(
					$ctx,
					'quote',
					array(
						'html'  => $text,
						'name'  => eob_plain( $s['testimonial_name'] ?? '' ),
						'job'   => eob_plain( $s['testimonial_job'] ?? '' ),
						'image' => eob_el_image( $s['testimonial_image'] ?? null ),
					),
					$type
				);
			}
			return;
		case 'counter':
			$number = trim( ( $s['prefix'] ?? '' ) . ( $s['ending_number'] ?? '' ) . ( $s['suffix'] ?? '' ) );
			$title  = eob_plain( $s['title'] ?? '' );
			if ( '' !== $number . $title ) {
				eob_el_add( $ctx, 'text', array( 'html' => '<p><strong>' . esc_html( $number ) . '</strong> ' . esc_html( $title ) . '</p>' ), $type );
			}
			return;
		case 'slides':
			foreach ( (array) ( $s['slides'] ?? array() ) as $row ) {
				$image = eob_el_image( $row['background_image'] ?? null );
				if ( $image ) {
					eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $type );
				}
				if ( '' !== eob_plain( $row['heading'] ?? '' ) ) {
					eob_el_add( $ctx, 'heading', array( 'text' => eob_plain( $row['heading'] ), 'level' => 2, 'url' => '' ), $type );
				}
				if ( '' !== eob_plain( $row['description'] ?? '' ) ) {
					eob_el_add( $ctx, 'text', array( 'html' => eob_clean_html( $row['description'] ) ), $type );
				}
				if ( '' !== eob_plain( $row['button_text'] ?? '' ) ) {
					eob_el_add( $ctx, 'button', array( 'text' => eob_plain( $row['button_text'] ), 'url' => eob_local_url( (string) ( $row['link']['url'] ?? '' ) ) ), $type );
				}
			}
			return;
		case 'shortcode':
			$code = trim( (string) ( $s['shortcode'] ?? '' ) );
			if ( '' !== $code ) {
				eob_el_add( $ctx, 'shortcode', array( 'code' => $code ), $type );
			}
			return;
		case 'spacer':
		case 'divider':
		case 'menu-anchor':
		case 'icon':
			return;
	}
	// A widget the reader does not know (forms, sliders, maps… or an add-on
	// widget): its image, headings, texts and link, so no word is lost.
	list( $head_keys, $text_keys ) = eob_el_generic_keys();
	$found                         = false;
	foreach ( $s as $key => $value ) {
		if ( is_array( $value ) && ! empty( $value['url'] ) && preg_match( '/image|img|photo|picture/i', (string) $key ) ) {
			$image = eob_el_image( $value );
			if ( $image ) {
				eob_el_add( $ctx, 'image', $image + array( 'bg' => false ), $type );
				$found = true;
			}
		}
	}
	foreach ( $head_keys as $key ) {
		if ( isset( $s[ $key ] ) && is_string( $s[ $key ] ) && '' !== eob_plain( $s[ $key ] ) ) {
			eob_el_add( $ctx, 'heading', array( 'text' => eob_plain( $s[ $key ] ), 'level' => 3, 'url' => '' ), $type );
			$found = true;
		}
	}
	foreach ( $text_keys as $key ) {
		if ( isset( $s[ $key ] ) && is_string( $s[ $key ] ) && '' !== eob_plain( $s[ $key ] ) ) {
			eob_el_add( $ctx, 'text', array( 'html' => eob_clean_html( $s[ $key ] ) ), $type );
			$found = true;
		}
	}
	if ( $found ) {
		$ctx['skipped'][ 'read as text: ' . $type ] = ( $ctx['skipped'][ 'read as text: ' . $type ] ?? 0 ) + 1;
	} elseif ( '' !== $type ) {
		$ctx['skipped'][ 'left out: ' . $type ] = ( $ctx['skipped'][ 'left out: ' . $type ] ?? 0 ) + 1;
	}
}

/**
 * The items of a page, plus what was skipped and the words before.
 *
 * @param int $post_id Page ID.
 * @return array{items:array,skipped:array,words:int}
 */
function eob_el_read( $post_id ) {
	$ctx = array(
		'items'   => array(),
		'skipped' => array(),
		'top'     => 0,
		'col'     => '',
		'level'   => 0,
		'depth'   => 0,
	);
	eob_el_walk( eob_el_elements( $post_id ), $ctx );
	$words = 0;
	foreach ( $ctx['items'] as $item ) {
		$words += eob_el_item_words( $item );
	}
	return array(
		'items'   => $ctx['items'],
		'skipped' => $ctx['skipped'],
		'words'   => $words,
	);
}

/**
 * Words of one item.
 *
 * @param array $item Item.
 * @return int
 */
function eob_el_item_words( $item ) {
	switch ( $item['type'] ) {
		case 'heading':
		case 'button':
			return eob_words( $item['text'] );
		case 'text':
			return eob_words( $item['html'] );
		case 'list':
			return eob_words( implode( ' ', $item['items'] ) );
		case 'quote':
			return eob_words( $item['html'] . ' ' . $item['name'] . ' ' . $item['job'] );
	}
	return 0;
}

/**
 * Words the theme leaves out on purpose, with approval (rule 2 exception):
 * the reviewers' titles ("CEO") on review cards (developer, 11 Nov 2026).
 *
 * @param array $items Items.
 * @return array{words:int,what:string[]}
 */
function eob_approved_removals( $items ) {
	$words = 0;
	$what  = array();
	foreach ( (array) $items as $item ) {
		if ( 'quote' === $item['type'] && '' !== trim( (string) $item['job'] ) ) {
			$words += eob_words( $item['job'] );
			$what[] = $item['job'];
		}
	}
	return array(
		'words' => $words,
		'what'  => $what,
	);
}

/**
 * A review as HTML: photo, text, "— name, job".
 *
 * @param array $item Quote item.
 * @return string
 */
function eob_quote_html( $item ) {
	return eob_review_html( $item );
}

/**
 * A review card (v0.6.3, reviews slider): round avatar + name + title at the
 * top, 5 gold stars (decoration, hidden from screen readers), the review
 * text (clamped to about 4 lines by CSS; main.js adds "Read more" only when
 * the text is longer — the full text is always in the HTML), a gold quote
 * mark as accent. White / ivory card, soft shadow. Site testimonials: no
 * Google logo, no dates, no "verified" badge.
 *
 * @param array $q {html, name, job, image}.
 * @return string
 */
function eob_review_html( $q ) {
	$img = ! empty( $q['image'] ) ? eob_layout_img( $q['image'], 'thumbnail', '56px', false, 'review__img' ) : '<span class="review__img review__img--empty" aria-hidden="true"></span>';
	return '<figure class="review">'
		. '<figcaption class="review__who">' . $img
		// The reviewer's title ("CEO") is not shown: approved text removal
		// (developer, 11 Nov 2026), reported by the converter's word check.
		. '<span class="review__id">' . ( '' !== (string) $q['name'] ? '<span class="review__name">' . esc_html( $q['name'] ) . '</span>' : '' ) . '</span>'
		. '<span class="review__mark" aria-hidden="true">”</span></figcaption>'
		. '<span class="review__stars" aria-hidden="true">★★★★★</span>'
		. '<blockquote class="review__text">' . $q['html'] . '</blockquote>'
		. "</figure>\n";
}

/**
 * Review cards in a slider: a scroll-snap track (swipe on phones, 3 cards
 * visible on desktop, 2 on tablets, 1 on phones) with < > buttons (added to
 * the keyboard order, disabled at the ends; main.js). Without JavaScript the
 * track still scrolls sideways.
 *
 * @param string $cards Cards HTML (eob_review_html()).
 * @return string
 */
function eob_reviews_slider_html( $cards ) {
	$arrow = static function ( $d ) {
		return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . ( 'prev' === $d ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7' ) . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	};
	return '<div class="rslider" data-rslider>'
		. '<div class="rslider__track" tabindex="0" role="region" aria-label="' . esc_attr__( 'Client reviews (scroll sideways)', 'eob' ) . '">' . $cards . '</div>'
		. '<div class="rslider__nav js-only">'
		. '<button type="button" class="rslider__btn" data-rslider-prev aria-label="' . esc_attr__( 'Previous reviews', 'eob' ) . '">' . $arrow( 'prev' ) . '</button>'
		. '<button type="button" class="rslider__btn" data-rslider-next aria-label="' . esc_attr__( 'Next reviews', 'eob' ) . '">' . $arrow( 'next' ) . '</button>'
		. "</div></div>\n";
}

/**
 * A Media Library image as a <figure> for the page text: <img> with its alt,
 * width, height and the wp-image-ID class (WordPress then adds srcset and
 * lazy loading on display).
 *
 * @param array $image {id, url, alt}.
 * @return string
 */
function eob_figure( $image ) {
	$id = (int) ( $image['id'] ?? 0 );
	// The old swirl logo → the red-carpet logo ([eob_logo], inc/images.php), so a
	// re-convert or Apply never brings the old logo back (v0.6.7).
	if ( eob_is_old_logo( (string) ( $image['url'] ?? '' ) ) || ( $id && eob_is_old_logo( (string) get_post_meta( $id, '_wp_attached_file', true ) ) ) ) {
		return "<figure class=\"wp-block-image size-large\">[eob_logo]</figure>\n";
	}
	$alt = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	$alt = '' !== $alt ? $alt : (string) ( $image['alt'] ?? '' );
	$src = $id ? wp_get_attachment_image_src( $id, 'large' ) : false;
	if ( $src ) {
		$img = sprintf( '<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" class="wp-image-%5$d">', esc_url( $src[0] ), esc_attr( $alt ), (int) $src[1], (int) $src[2], $id );
	} elseif ( ! empty( $image['url'] ) ) {
		$img = sprintf( '<img src="%1$s" alt="%2$s">', esc_url( $image['url'] ), esc_attr( $alt ) );
	} else {
		return '';
	}
	return '<figure class="wp-block-image size-large">' . $img . "</figure>\n";
}

/**
 * Items → clean HTML for a standard page or post (BTH converter rules):
 * headings H2–H6 (an H1 becomes H2: the page title is the only H1), texts,
 * lists, images (not section backgrounds), buttons as links, YouTube videos
 * as [eob_video] (click-to-play), shortcodes kept.
 *
 * @param array $items Items (eob_el_read()).
 * @return string
 */
function eob_items_html( $items ) {
	$html    = '';
	$reviews = ''; // Consecutive reviews share one slider.
	foreach ( $items as $item ) {
		if ( 'quote' !== $item['type'] && '' !== $reviews ) {
			$html   .= eob_reviews_slider_html( $reviews );
			$reviews = '';
		}
		if ( 'quote' === $item['type'] ) {
			$reviews .= eob_quote_html( $item );
			continue;
		}
		switch ( $item['type'] ) {
			case 'heading':
				$level = max( 2, min( 6, (int) $item['level'] ) );
				$text  = esc_html( $item['text'] );
				$html .= "<h{$level}>" . ( '' !== $item['url'] ? '<a href="' . esc_url( $item['url'] ) . '">' . $text . '</a>' : $text ) . "</h{$level}>\n";
				break;
			case 'text':
				$html .= $item['html'] . "\n";
				break;
			case 'list':
				$html .= '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $item['items'] ) ) . "</li></ul>\n";
				break;
			case 'image':
				if ( empty( $item['bg'] ) ) {
					$html .= eob_figure( $item );
				}
				break;
			case 'button':
				$url   = trim( (string) $item['url'] );
				$html .= '' !== $url && '#' !== $url
					? '<p class="link-button"><a href="' . esc_url( $url ) . '">' . esc_html( $item['text'] ) . "</a></p>\n"
					: '<p>' . esc_html( $item['text'] ) . "</p>\n";
				break;
			case 'video':
				$html .= '' !== $item['youtube']
					? '[eob_video id="' . esc_attr( $item['youtube'] ) . "\"]\n"
					: '<p><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['url'] ) . "</a></p>\n";
				break;
			case 'shortcode':
				$html .= $item['code'] . "\n";
				break;
		}
	}
	if ( '' !== $reviews ) {
		$html .= eob_reviews_slider_html( $reviews );
	}
	// v0.12.0: "Contact us now", "Free quote"… → the quote link (without the
	// domain); "WhatsApp" buttons → the WhatsApp setting. Same words.
	return eob_cta_links( trim( $html ), false, true );
}

/**
 * Counts of a page's Elementor items (before) or of an HTML text (after):
 * words, headings, images (not backgrounds), videos.
 *
 * @param array|string $source Items, or HTML.
 * @return array{words:int,headings:int,images:int,videos:int,backgrounds:int}
 */
function eob_counts( $source ) {
	if ( is_string( $source ) ) {
		$text = preg_replace( '/\[eob_(?:video|logo)[^\]]*\]/', '', $source );
		return array(
			'words'       => eob_words( $text ),
			'headings'    => preg_match_all( '#<h[1-6]\b#i', $source ),
			'images'      => preg_match_all( '#<img\b#i', $source ) + preg_match_all( '/\[eob_logo\b/', $source ), // [eob_logo] = the logo image.
			'videos'      => preg_match_all( '/\[eob_video\b/', $source ) + preg_match_all( '#youtube\.com|youtu\.be#i', wp_strip_all_tags( $text ) ),
			'backgrounds' => 0,
		);
	}
	$out = array(
		'words'       => 0,
		'headings'    => 0,
		'images'      => 0,
		'videos'      => 0,
		'backgrounds' => 0,
	);
	foreach ( (array) $source as $item ) {
		$out['words'] += eob_el_item_words( $item );
		if ( 'heading' === $item['type'] ) {
			++$out['headings'];
		} elseif ( 'image' === $item['type'] ) {
			++$out[ empty( $item['bg'] ) ? 'images' : 'backgrounds' ];
		} elseif ( 'video' === $item['type'] ) {
			++$out['videos'];
		} elseif ( 'quote' === $item['type'] && ! empty( $item['image'] ) ) {
			++$out['images'];
		}
	}
	return $out;
}
