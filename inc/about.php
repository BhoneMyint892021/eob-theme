<?php
/**
 * About pages (v0.17.0): "Option 2: Side menu + clean sections" of
 * design-reference/category/EOB-about-pages-3-options.html (options 1 and
 * 3 not used), for /why-we-stand-out/, /customer-centric-approach/ and
 * /sustainability/ (eob_about_slugs()).
 *
 * Same engine as the other layouts (inc/category-text.php): the page text
 * (the converted HTML) is cut into its pieces as the same strings and each
 * piece is printed once, in its place:
 * 1. Cream top: breadcrumb (Home / About / title), the page title as the
 *    only H1 (first letter shown as a capital by CSS only), a short gold
 *    line, the first heading of the text (H2, burgundy) and the paragraphs
 *    under it; Why we stand out: number boxes (eob_about_numbers(), only
 *    while their words are in the text).
 * 2. Two columns: left, the sticky "On this page" menu (the Events menu:
 *    smooth scroll, the part being read highlighted, chips on phones) with
 *    the headings (H2 bold) and the points under them; right, the content:
 *    each point = a section with a gold left line: an H3 + its text; a
 *    paragraph that starts with a bold title ("Our People are …"); the
 *    items of a list that start with a bold title (Road Safety Art …),
 *    still a real list. Headings, bold text, lists, links stay as they are.
 *    Sustainability, "Our Community Partners": the partner list + the logos
 *    under it = one grid of white tiles (logo, name, the existing link).
 * 3. The last part ("Conclusion", "Plan Your Socially Responsible Event
 *    Today") in a dark box with a gold "Get a free quote" button (the quote
 *    link, Customize → EOB contact).
 * Not the expected shape (no heading): the page as before + a note for
 * editors. The page text in the database never changes.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Page template of the About pages (set by the converter; page.php shows them the same way). */
define( 'EOB_ABOUT_TEMPLATE', 'templates/template-about.php' );

/**
 * The About pages with this layout (client: these 3; the others after his OK).
 *
 * @return string[]
 */
function eob_about_slugs() {
	return (array) apply_filters( 'eob_about_slugs', array( 'why-we-stand-out', 'customer-centric-approach', 'sustainability' ) );
}

/**
 * Is this page one of the About pages with this layout?
 *
 * @param WP_Post|int $post Page.
 * @return bool
 */
function eob_is_about_page( $post ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && in_array( $post->post_name, eob_about_slugs(), true );
}

/**
 * Number boxes (only numbers written in the page's text; a box shows only
 * while its words are in the text). Slug => [number, label, words].
 *
 * @return array<string,array[]>
 */
function eob_about_numbers() {
	return (array) apply_filters(
		'eob_about_numbers',
		array(
			'why-we-stand-out' => array(
				array( '5 min', 'WhatsApp reply', 'within five minutes' ),
				array( '1 hour', 'email reply', 'within one hour' ),
				array( '48 h', 'quotation', 'within 48 hours' ),
				array( '20', 'dedicated team', 'dedicated team of 20' ),
			),
		)
	);
}

/**
 * Logo file ↔ partner (Sustainability, "Our Community Partners"): the
 * start of the logo's file name (without size / edit suffixes) => words of
 * the partner's name. Checked by eye on 13 Nov 2026.
 *
 * @return array<string,string>
 */
function eob_about_partner_logos() {
	return (array) apply_filters(
		'eob_about_partner_logos',
		array(
			'fch-footer-logos'             => 'Foundation for Community Health',
			'helmetheroeslogo'             => 'Helmet Heroes',
			'1'                            => 'Bangkok Community Help',
			'scb_logo'                     => 'Second Chance Bangkok',
			'logo_new2'                    => 'Foundation for the Blind',
			'logo_0'                       => 'Thailand Accident Research',
			'CS_Logo'                      => 'ChildSafe',
			'2'                            => 'Refill the World',
		)
	);
}

/**
 * The stem of an image file: "2-e1756805074107-300x85.png" → "2".
 *
 * @param string $html An <img> or <figure>.
 * @return string
 */
function eob_about_img_stem( $html ) {
	if ( ! preg_match( '/\bsrc="([^"]+)"/', $html, $m ) ) {
		return '';
	}
	$stem = pathinfo( wp_parse_url( html_entity_decode( $m[1] ), PHP_URL_PATH ), PATHINFO_FILENAME );
	$stem = preg_replace( '/-\d+x\d+$/', '', $stem );
	$stem = preg_replace( '/-(?:e\d{10,}|scaled)$/', '', $stem );
	return (string) $stem;
}

/**
 * An anchor id from a text.
 *
 * @param string $text Text.
 * @param array  $used Ids already used (by reference).
 * @return string
 */
function eob_about_id( $text, &$used ) {
	$slug = sanitize_title( wp_trim_words( $text, 8, '' ) );
	$id   = 'ab-' . ( '' !== $slug ? $slug : 'part' );
	$n    = 2;
	$base = $id;
	while ( isset( $used[ $id ] ) ) {
		$id = $base . '-' . $n++;
	}
	$used[ $id ] = true;
	return $id;
}

/**
 * The bold title at the very start of a piece ("<p><strong>Our People</strong> are …"), or ''.
 *
 * @param string $html Piece / list item HTML.
 * @return string
 */
function eob_about_lead( $html ) {
	if ( preg_match( '#^\s*<(?:p|li)\b[^>]*>\s*(?:<p\b[^>]*>\s*)?<(strong|b)\b[^>]*>(.*?)</\1>#is', $html, $m ) ) {
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) ) );
		return rtrim( $text, ' :' );
	}
	return '';
}

/**
 * The partner tiles: the links of the list (name = the link's own HTML, so a
 * line-through or any style stays) with their logo, then any logo without a
 * partner (shown alone). Every link and logo is kept.
 *
 * @param string   $ul   The list (<ul>) of the partners.
 * @param string[] $figs The logos (<figure>s) under it.
 * @param string[] $none Set to the partners without a logo / logos without a partner.
 * @return string
 */
function eob_about_partner_tiles( $ul, $figs, &$none = array() ) {
	preg_match_all( '#<a\b([^>]*)>(.*?)</a>#is', $ul, $links, PREG_SET_ORDER );
	$map   = eob_about_partner_logos();
	$left  = $figs;
	$tiles = '';
	foreach ( $links as $a ) {
		$name = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $a[2] ), ENT_QUOTES, 'UTF-8' ) ) );
		$logo = '';
		foreach ( $left as $k => $fig ) {
			$stem = eob_about_img_stem( $fig );
			foreach ( $map as $start => $words ) {
				// The file name is the key, or starts with it + "-" / "_" ("fch-footer-logos-76ab2a1d").
				$same = $stem === (string) $start || 0 === strpos( $stem, $start . '-' ) || 0 === strpos( $stem, $start . '_' );
				if ( $same && false !== stripos( $name, $words ) ) {
					$logo = $fig;
					unset( $left[ $k ] );
					break 2;
				}
			}
		}
		if ( '' === $logo ) {
			$none[] = $name . ' (no logo)';
		}
		$href   = preg_match( '/\bhref="([^"]*)"/i', $a[1], $h ) ? $h[1] : '';
		$tiles .= '<li class="ab-tile"><a class="ab-tile__a" href="' . esc_url( html_entity_decode( $href ) ) . '" target="_blank" rel="noopener">'
			. '<span class="ab-tile__logo">' . ( '' !== $logo ? eob_about_logo_img( $logo ) : '' ) . '</span>'
			. '<span class="ab-tile__name">' . $a[2] . '</span></a></li>';
	}
	foreach ( $left as $fig ) { // A logo without a partner name: kept, shown alone.
		$none[] = 'logo ' . eob_about_img_stem( $fig ) . ' (no partner name)';
		$tiles .= '<li class="ab-tile"><span class="ab-tile__a"><span class="ab-tile__logo">' . eob_about_logo_img( $fig ) . '</span></span></li>';
	}
	return '<ul class="ab-tiles" role="list">' . $tiles . '</ul>';
}

/**
 * The <img> of a logo figure (the same image, as it is).
 *
 * @param string $fig <figure>.
 * @return string
 */
function eob_about_logo_img( $fig ) {
	return preg_match( '#<img\b[^>]*>#i', $fig, $m ) ? $m[0] : $fig;
}

/**
 * Prints an About page (inside the loop).
 */
function eob_about_render() {
	$id    = get_the_ID();
	$html  = (string) apply_filters( 'the_content', get_the_content() );
	$nodes = eob_ctext_nodes( $html );
	$is_h  = static function ( $n ) {
		return (bool) preg_match( '/^h[2-4]$/', $n['tag'] );
	};
	$first = null;
	foreach ( $nodes as $k => $n ) {
		if ( $is_h( $n ) ) {
			$first = $k;
			break;
		}
	}
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	if ( null === $first ) {
		echo "\n<!-- eob-about: plain text shown: no heading in the page text -->\n";
		?>
		<article <?php post_class( 'container page-body' ); ?>>
			<h1 class="page-title"><?php echo esc_html( eob_title() ); ?></h1>
			<div class="prose"><?php echo $html; ?></div>
		</article>
		<?php
		return;
	}
	// Top: everything up to the first heading, the heading, and the paragraphs under it.
	$top = array_slice( $nodes, 0, $first + 1 );
	$k   = $first + 1;
	while ( isset( $nodes[ $k ] ) && ! $is_h( $nodes[ $k ] ) ) {
		$top[] = $nodes[ $k ];
		++$k;
	}
	$rest = array_slice( $nodes, $k );
	// The last part (the conclusion): the last H2 and what follows it.
	$end = array();
	for ( $i = count( $rest ) - 1; $i >= 0; $i-- ) {
		if ( 'h2' === $rest[ $i ]['tag'] ) {
			if ( preg_match( '/^(?:conclusion|plan your)/i', $rest[ $i ]['text'] ) ) {
				$end  = array_slice( $rest, $i );
				$rest = array_slice( $rest, 0, $i );
			}
			break;
		}
	}
	// Number boxes.
	$text  = trim( preg_replace( '/\s+/u', ' ', implode( ' ', wp_list_pluck( $nodes, 'text' ) ) ) );
	$boxes = array();
	foreach ( eob_about_numbers()[ (string) get_post_field( 'post_name', $id ) ] ?? array() as $box ) {
		if ( false !== mb_stripos( $text, $box[2] ) ) {
			$boxes[] = $box;
		}
	}
	// The content: sections + the menu.
	$used = array();
	$menu = array(); // [id, text, main].
	$body = '';
	$open = false; // An H3 section is open.
	$n    = count( $rest );
	for ( $i = 0; $i < $n; $i++ ) {
		$node = $rest[ $i ];
		if ( 'h2' === $node['tag'] ) {
			$body .= $open ? '</section>' : '';
			$open  = false;
			$aid   = eob_about_id( $node['text'], $used );
			$menu[] = array( $aid, $node['text'], true );
			$body .= '<div class="ab-h" id="' . esc_attr( $aid ) . '">' . $node['html'] . '</div>';
			// Sustainability partners: the list of links + the logos under it = tiles.
			if ( preg_match( '/partners/i', $node['text'] ) ) {
				$j    = $i + 1;
				$ul   = null;
				$figs = array();
				$pre  = '';
				while ( $j < $n && ! $is_h( $rest[ $j ] ) ) {
					$r = $rest[ $j ];
					if ( null === $ul && 'ul' === $r['tag'] && substr_count( $r['html'], '<a ' ) >= 2 ) {
						$ul = $r['html'];
					} elseif ( null !== $ul && 'figure' === $r['tag'] && false !== stripos( $r['html'], '<img' ) ) {
						$figs[] = $r['html'];
					} elseif ( null === $ul ) {
						$pre .= '<div class="ab-gi">' . $r['html'] . '</div>';
					} else {
						break;
					}
					++$j;
				}
				if ( null !== $ul ) {
					$none  = array();
					$body .= $pre . eob_about_partner_tiles( $ul, $figs, $none );
					if ( $none && current_user_can( 'edit_pages' ) ) {
						$body .= '<!-- eob-about partners: ' . esc_html( implode( '; ', $none ) ) . ' -->';
					}
					$i = $j - 1;
				}
			}
			continue;
		}
		if ( 'h3' === $node['tag'] || 'h4' === $node['tag'] ) {
			$body .= $open ? '</section>' : '';
			$aid    = eob_about_id( $node['text'], $used );
			$menu[] = array( $aid, $node['text'], false );
			$body  .= '<section class="ab-sec" id="' . esc_attr( $aid ) . '">' . $node['html'];
			$open   = true;
			continue;
		}
		if ( $open ) {
			$body .= $node['html'];
			continue;
		}
		$lead = 'p' === $node['tag'] ? eob_about_lead( $node['html'] ) : '';
		if ( '' !== $lead ) { // "Our People are …": a point of its own.
			$aid    = eob_about_id( $lead, $used );
			$menu[] = array( $aid, $lead, false );
			$body  .= '<section class="ab-sec" id="' . esc_attr( $aid ) . '">' . $node['html'] . '</section>';
			continue;
		}
		if ( in_array( $node['tag'], array( 'ul', 'ol' ), true ) && preg_match_all( '#<li\b[^>]*>.*?</li>#is', $node['html'], $items ) && count( array_filter( array_map( 'eob_about_lead', $items[0] ) ) ) === count( $items[0] ) ) {
			// A list of bold-titled points: still the same list, each item a section.
			$list = preg_replace_callback(
				'#<li\b([^>]*)>(.*?)</li>#is',
				static function ( $m ) use ( &$used, &$menu ) {
					$lead   = eob_about_lead( $m[0] );
					$aid    = eob_about_id( $lead, $used );
					$menu[] = array( $aid, $lead, false );
					return '<li' . $m[1] . ' id="' . esc_attr( $aid ) . '">' . $m[2] . '</li>';
				},
				$node['html']
			);
			$body .= preg_replace( '#^<(ul|ol)\b#i', '<$1 class="ab-pts"', $list, 1 );
			continue;
		}
		$body .= '<div class="ab-gi">' . $node['html'] . '</div>';
	}
	$body .= $open ? '</section>' : '';
	if ( $end ) {
		$aid    = eob_about_id( $end[0]['text'], $used );
		$menu[] = array( $aid, $end[0]['text'], true );
	}
	$parent = null;
	foreach ( eob_menu_tree() as $item ) {
		foreach ( $item['children'] as $child ) {
			if ( (int) $child['id'] === (int) $id ) {
				$parent = $item;
			}
		}
	}
	?>
	<section class="ab-top">
		<div class="wrap">
			<nav class="crumbs ab-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a>
				<?php if ( $parent ) : ?>
					<span aria-hidden="true">/</span> <?php echo '' !== $parent['url'] ? '<a href="' . esc_url( $parent['url'] ) . '">' . esc_html( $parent['label'] ) . '</a>' : esc_html( $parent['label'] ); ?>
				<?php endif; ?>
				<span aria-hidden="true">/</span> <span aria-current="page"><?php echo esc_html( eob_title() ); ?></span>
			</nav>
			<h1 class="ab-title"><?php echo esc_html( eob_title() ); ?></h1>
			<span class="ab-gline" aria-hidden="true"></span>
			<div class="ab-intro"><?php echo implode( "\n", wp_list_pluck( $top, 'html' ) ); ?></div>
			<?php if ( $boxes ) : ?>
				<ul class="vt-stats ab-stats" role="list">
					<?php foreach ( $boxes as $box ) : ?>
						<li><b><?php echo esc_html( $box[0] ); ?></b><span><?php echo esc_html( $box[1] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>

	<div class="wrap ev-grid ab-grid">
		<nav class="ev-nav ab-nav" aria-label="<?php esc_attr_e( 'On this page', 'eob' ); ?>" data-ev-nav>
			<p class="ev-nav__label"><?php esc_html_e( 'On this page', 'eob' ); ?></p>
			<?php foreach ( $menu as $m ) : ?>
				<a class="<?php echo $m[2] ? 'ab-nav__main' : 'ab-nav__sub'; ?>" href="#<?php echo esc_attr( $m[0] ); ?>"><?php echo esc_html( $m[1] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="ab-body">
			<?php echo $body; ?>
			<?php if ( $end ) : ?>
				<div class="ab-cbox" id="<?php echo esc_attr( $menu[ count( $menu ) - 1 ][0] ); ?>" data-eob-location="about_conclusion">
					<?php echo implode( "\n", wp_list_pluck( $end, 'html' ) ); ?>
					<p class="ab-cbox__btn"><?php eob_quote_link( 'about_conclusion', 'ab-btn', __( 'Get a free quote', 'eob' ) ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
	// phpcs:enable
}
