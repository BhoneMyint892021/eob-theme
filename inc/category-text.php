<?php
/**
 * Category pages, the part under the cards (v0.8.0): "Option 4: Sticky
 * side menu" + "Bottom of the page" of
 * design-reference/category/EOB-events-page-lower-part-5-options.html
 * (options 1, 2, 3, 5 not used). Events and Services (v0.9.0), one code
 * for both (eob_category_side_menu_pages()).
 *
 * How: at display time the page text (the converted HTML, after
 * the_content) is cut into its top-level pieces EXACTLY as they are
 * (eob_html_top_nodes(): the same strings, nothing re-written), then each
 * piece is placed in the layout. Every piece is printed once; a piece that
 * fits no part of the layout is printed as plain text in its place. If the
 * text does not have the expected shape (e.g. a page not converted yet),
 * the whole text is printed as before (plain text). The page text in the
 * database never changes, so a re-convert keeps this layout.
 *
 * The parts (eob_ctext_map()):
 * 1. intro: the blocks before the first section (a heading + "Contact us
 *    now"), centred;
 * 2. sections: the H2 or H3 blocks (Services: H2, Events: H3; all the same
 *    level, kept as they are) with text, a "Read More"-type button
 *    (p.link-button) and no video. Left: a sticky menu "Our events" /
 *    "Our services" with a link to each section (smooth scroll,
 *    the section being read is highlighted; phones / tablets: a row of
 *    chips). Right: the sections: wide photo 21:9 (the section's photo:
 *    the page's photos come one per section, in order), the H3, the full
 *    text (dash lines → a real list: Boat parties), the button(s);
 * 3. bottom: the block with the video (title + video left, the review card
 *    right; no review = the video full width); the block with only a
 *    button (dark full-width band); the blocks with only text (white cards:
 *    H4 on Events, H2 on Services); the block with the logo card (logo left
 *    of the heading).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The category pages whose text gets this layout, with the label of their
 * side menu: Events, Services (client, 12 Nov 2026).
 *
 * @return array<string,string> Slug => menu label.
 */
function eob_category_side_menu_pages() {
	return (array) apply_filters(
		'eob_category_side_menu_pages',
		array(
			'bangkok-event-planner' => __( 'Our events', 'eob' ),
			'event-services'        => __( 'Our services', 'eob' ),
		)
	);
}

/**
 * Slugs of the category pages whose text gets this layout.
 *
 * @return string[]
 */
function eob_category_side_menu_slugs() {
	return array_keys( eob_category_side_menu_pages() );
}

/**
 * Cuts HTML into its top-level pieces, as the exact same strings. Text
 * between pieces becomes a <p>; comments are left out.
 *
 * Tolerant like a browser (v0.8.1): wpautop() leaves stray "</p>" inside
 * block HTML (e.g. the review slider); a closing tag that matches nothing
 * open is ignored (it stays in its piece, as before), a <p> is closed by
 * the next block tag, and what is still open at the end is one piece.
 *
 * @param string $html HTML.
 * @return array[] Each: tag, class, html, text.
 */
function eob_html_top_nodes( $html ) {
	$html   = preg_replace( '/<!--.*?-->/s', '', (string) $html );
	$void   = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' );
	$blocks = array( 'address', 'article', 'aside', 'blockquote', 'details', 'div', 'dl', 'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'main', 'nav', 'ol', 'p', 'pre', 'section', 'table', 'ul' );
	$nodes  = array();
	$stack  = array(); // Open elements (names).
	$start  = 0; // Start of the current top-level element.
	$pos    = 0; // End of the last top-level piece.
	$add    = static function ( $piece ) use ( &$nodes ) {
		if ( '' === trim( wp_strip_all_tags( $piece ) ) && ! preg_match( '#<(?:img|iframe|video|svg|picture)\b#i', $piece ) ) {
			return; // Only whitespace or stray tags: nothing to show.
		}
		if ( ! preg_match( '#^\s*<([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*)>#', $piece, $m ) ) {
			$piece = '<p>' . trim( $piece ) . '</p>'; // Loose text.
			$m     = array( '', 'p', '' );
		}
		$nodes[] = array(
			'tag'   => strtolower( $m[1] ),
			'class' => preg_match( '/\bclass=(["\'])(.*?)\1/i', $m[2], $c ) ? ' ' . $c[2] . ' ' : '',
			'html'  => trim( $piece ),
			'text'  => trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $piece ), ENT_QUOTES, 'UTF-8' ) ) ),
		);
	};
	if ( ! preg_match_all( '#<(/?)([a-zA-Z][a-zA-Z0-9-]*)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?(/?)>#', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		$add( $html );
		return $nodes;
	}
	foreach ( $tags as $t ) {
		$at      = $t[0][1];
		$len     = strlen( $t[0][0] );
		$closing = '/' === $t[1][0];
		$name    = strtolower( $t[2][0] );
		$self    = '/' === $t[3][0] || in_array( $name, $void, true );
		if ( $closing ) {
			$open = array_search( $name, array_reverse( $stack, true ), true );
			if ( false === $open ) {
				continue; // Stray closing tag (wpautop): ignored, like a browser.
			}
			$stack = array_slice( $stack, 0, $open ); // Closes it (and anything left open inside).
			if ( ! $stack ) {
				$add( substr( $html, $start, $at + $len - $start ) );
				$pos = $at + $len;
			}
			continue;
		}
		// A block tag closes an open <p> (browser rule).
		if ( $stack && 'p' === end( $stack ) && in_array( $name, $blocks, true ) ) {
			array_pop( $stack );
			if ( ! $stack ) {
				$add( substr( $html, $start, $at - $start ) );
				$pos = $at;
			}
		}
		if ( ! $stack ) {
			$add( substr( $html, $pos, $at - $pos ) ); // Loose text before.
			$start = $at;
			if ( $self ) {
				$add( $t[0][0] );
				$pos = $at + $len;
				continue;
			}
		}
		if ( ! $self ) {
			$stack[] = $name;
		}
	}
	$add( substr( $html, $stack ? $start : $pos ) ); // Still open at the end: one piece.
	return $nodes;
}

/**
 * The top-level pieces of a page text; one wrapper around everything (a
 * plugin, an old Elementor box) is opened. Shared by the category pages and
 * the sub-pages (inc/subpage.php).
 *
 * @param string $html Page text.
 * @return array[]
 */
function eob_ctext_nodes( $html ) {
	$nodes = eob_html_top_nodes( $html );
	while ( 1 === count( $nodes ) && 'div' === $nodes[0]['tag'] && preg_match( '#^<div\b[^>]*>(.*)</div>$#is', $nodes[0]['html'], $inner ) ) {
		$nodes = eob_html_top_nodes( $inner[1] );
	}
	return $nodes;
}

/**
 * Small tests on a piece.
 *
 * @param array  $n    Piece.
 * @param string $what heading|button|photo|logo|video|reviews.
 * @return bool
 */
function eob_ctext_is( $n, $what ) {
	switch ( $what ) {
		case 'heading':
			return (bool) preg_match( '/^h[2-4]$/', $n['tag'] );
		case 'button':
			return 'p' === $n['tag'] && false !== strpos( $n['class'], ' link-button ' );
		case 'logo':
			return false !== strpos( $n['html'], 'eob-logo-card' );
		case 'photo':
			return 'figure' === $n['tag'] && false !== stripos( $n['html'], '<img' ) && ! eob_ctext_is( $n, 'logo' );
		case 'video':
			return (bool) preg_match( '/class="video"/', $n['html'] );
		case 'reviews':
			return (bool) preg_match( '/class="(?:rslider|review)"/', $n['html'] );
	}
	return false;
}

/**
 * Maps the page text (after the split of the top) to the layout parts.
 *
 * @param string $html Page text.
 * @param string $why  Set to the reason when null is returned.
 * @return array|null intro, sections, bottom; null = not the expected shape.
 */
function eob_ctext_map( $html, &$why = '' ) {
	$nodes = eob_ctext_nodes( $html );
	if ( ! $nodes ) {
		$why = 'the page text is empty';
		return null;
	}
	// Blocks: a heading (H2–H4) and what follows it (a first block may have no heading).
	$blocks = array();
	foreach ( $nodes as $n ) {
		if ( eob_ctext_is( $n, 'heading' ) || ! $blocks ) {
			$blocks[] = array(
				'head'  => eob_ctext_is( $n, 'heading' ) ? $n : null,
				'nodes' => eob_ctext_is( $n, 'heading' ) ? array() : array( $n ),
			);
			continue;
		}
		$blocks[ count( $blocks ) - 1 ]['nodes'][] = $n;
	}
	// A section: an H2 or H3 block with text, a "Read More"-type button
	// (p.link-button) and no video / review. Events: H3; Services: H2 (v0.9.0).
	$is_section = static function ( $b ) {
		if ( ! $b['head'] || ! in_array( $b['head']['tag'], array( 'h2', 'h3' ), true ) ) {
			return false;
		}
		$has = array( 'button' => false, 'video' => false, 'reviews' => false, 'text' => false );
		foreach ( $b['nodes'] as $n ) {
			foreach ( array( 'button', 'video', 'reviews' ) as $k ) {
				$has[ $k ] = $has[ $k ] || eob_ctext_is( $n, $k );
			}
			$has['text'] = $has['text'] || ( ! eob_ctext_is( $n, 'button' ) && ! eob_ctext_is( $n, 'photo' ) && '' !== $n['text'] );
		}
		return $has['button'] && $has['text'] && ! $has['video'] && ! $has['reviews'];
	};
	// 1. Intro: the blocks before the first section (the heading + "Contact
	// us now": a button, no text, so not a section).
	$intro = array();
	while ( $blocks && ! $is_section( $blocks[0] ) ) {
		$b = array_shift( $blocks );
		if ( $b['head'] ) {
			$intro[] = $b['head'];
		}
		$intro = array_merge( $intro, $b['nodes'] );
	}
	// 2. Sections: the section blocks that follow, all with the same heading level.
	$sections = array();
	while ( $blocks && $is_section( $blocks[0] ) && ( ! $sections || $sections[0]['head']['tag'] === $blocks[0]['head']['tag'] ) ) {
		$sections[] = array_shift( $blocks );
	}
	if ( count( $sections ) < 2 ) {
		$tags = array_count_values( wp_list_pluck( $nodes, 'tag' ) );
		ksort( $tags );
		$list = array();
		foreach ( $tags as $tag => $n ) {
			$list[] = $tag . ' ×' . $n;
		}
		$why = sprintf(
			'%d sections found (2 or more needed: an H2 or H3 with text and a "Read More" button, before the video). Pieces of the text: %s. First piece: %s',
			count( $sections ),
			implode( ', ', $list ),
			$intro ? '<' . $intro[0]['tag'] . '> ' . wp_trim_words( $intro[0]['text'], 8 ) : '-'
		);
		return null;
	}
	// Photos: one per section in order (the old 2-column rows put each
	// section's photo after the text before it); else each keeps its own.
	$photos = array();
	foreach ( $sections as $s => $b ) {
		foreach ( $b['nodes'] as $k => $n ) {
			if ( eob_ctext_is( $n, 'photo' ) ) {
				$photos[] = array( $s, $k );
			}
		}
	}
	$one_each = count( $photos ) === count( $sections );
	$ids      = array();
	foreach ( $sections as $s => &$b ) {
		$b['photo'] = null;
		$b['text']  = array();
		$b['btns']  = array();
		$b['more']  = array(); // Extra photos (none on Events).
		foreach ( $b['nodes'] as $n ) {
			if ( eob_ctext_is( $n, 'button' ) ) {
				$b['btns'][] = $n['html'];
			} elseif ( eob_ctext_is( $n, 'photo' ) && ! $one_each && null === $b['photo'] ) {
				$b['photo'] = $n['html'];
			} elseif ( eob_ctext_is( $n, 'photo' ) ) {
				$b['more'][] = $n['html'];
			} else {
				$b['text'][] = $n;
			}
		}
		$id = 'ev-' . sanitize_title( $b['head']['text'] );
		$id = isset( $ids[ $id ] ) ? $id . '-' . ( $s + 1 ) : $id;
		$ids[ $id ] = true;
		$b['id']    = $id;
	}
	unset( $b );
	if ( $one_each ) {
		foreach ( $photos as $p => $where ) {
			$sections[ $p ]['photo'] = $sections[ $where[0] ]['nodes'][ $where[1] ]['html'];
			$sections[ $where[0] ]['more'] = array_values(
				array_diff( $sections[ $where[0] ]['more'], array( $sections[ $where[0] ]['nodes'][ $where[1] ]['html'] ) )
			);
		}
	}
	// 3. Bottom: each remaining block gets its part.
	$bottom = array();
	foreach ( $blocks as $b ) {
		$type = 'text';
		$h    = $b['head'] ? $b['head']['tag'] : '';
		$kinds = array();
		foreach ( $b['nodes'] as $n ) {
			foreach ( array( 'button', 'video', 'reviews', 'logo' ) as $k ) {
				if ( eob_ctext_is( $n, $k ) ) {
					$kinds[ $k ] = true;
				}
			}
		}
		if ( '' !== $h && isset( $kinds['video'] ) ) {
			$type = 'video';
		} elseif ( '' !== $h && isset( $kinds['button'] ) && count( $b['nodes'] ) === count( array_filter( $b['nodes'], static function ( $n ) { return eob_ctext_is( $n, 'button' ); } ) ) ) { // phpcs:ignore
			$type = 'cta';
		} elseif ( '' !== $h && ! $kinds && $b['nodes'] ) {
			$type = 'card'; // The long texts: H4 on Events, H2 on Services.
		} elseif ( isset( $kinds['logo'] ) ) {
			$type = 'sign';
		}
		$b['type'] = $type;
		$bottom[]  = $b;
	}
	return array(
		'intro'    => $intro,
		'sections' => $sections,
		'bottom'   => $bottom,
	);
}

/**
 * A section's photo: the same Media Library image (by its wp-image-ID), as
 * <picture> with the WebP copies when made (Tools → EOB tools → 5), lazy.
 * An image without an ID: the original <figure> as it is.
 *
 * @param string $figure The <figure> of the page text.
 * @return string
 */
function eob_ctext_photo( $figure ) {
	$id  = preg_match( '/wp-image-(\d+)/', $figure, $m ) ? (int) $m[1] : 0;
	$alt = preg_match( '/\balt="([^"]*)"/', $figure, $a ) ? html_entity_decode( $a[1], ENT_QUOTES, 'UTF-8' ) : '';
	$img = $id ? eob_category_img( $id, $alt, 'large', '(max-width: 900px) 92vw, 920px' ) : '';
	return '' !== $img ? '<figure class="ev-photo">' . $img . '</figure>' : '<div class="ev-photo ev-photo--raw">' . $figure . '</div>';
}

/**
 * The plain paragraphs of a section with dash lines as a real list
 * (Boat parties: "– More than 100 boats…" → <ul>). Same words; anything
 * that is not a plain <p> is printed as it is.
 *
 * @param array[] $nodes Pieces.
 * @return string
 */
function eob_ctext_text( $nodes ) {
	$out   = '';
	$plain = '';
	foreach ( $nodes as $n ) {
		if ( 'p' === $n['tag'] && '' === trim( $n['class'] ) && preg_match( '#^<p>#i', $n['html'] ) ) {
			$plain .= $n['html'];
			continue;
		}
		$out  .= ( '' !== $plain ? eob_dash_lists( $plain ) : '' ) . $n['html'];
		$plain = '';
	}
	return $out . ( '' !== $plain ? eob_dash_lists( $plain ) : '' );
}

/**
 * The review cards of a piece: a slider with ONE review → that card alone;
 * else the piece as it is.
 *
 * @param string $html Piece.
 * @return string
 */
function eob_ctext_reviews( $html ) {
	if ( 1 === preg_match_all( '#<figure class="review">.*?</figure>#s', $html, $m ) && false !== strpos( $html, 'class="rslider"' ) ) {
		return $m[0][0];
	}
	return $html;
}

/**
 * Prints the layout. Returns false (and prints nothing) when the text does
 * not have the expected shape: the caller then prints it as plain text.
 *
 * @param string $html  Page text (after the split of the top).
 * @param string $label Label of the side menu ("Our events", "Our services").
 * @return bool
 */
function eob_ctext_render( $html, $label = '' ) {
	$label = '' !== $label ? $label : __( 'Our events', 'eob' );
	$why = '';
	$map = eob_ctext_map( $html, $why );
	if ( ! $map ) {
		// Why the plain text is shown: an HTML comment for everyone (no words
		// on the page), and a small note for logged-in editors (staging check).
		echo "\n<!-- eob-ctext: plain text shown: " . esc_html( str_replace( '--', '-', $why ) ) . " -->\n";
		if ( current_user_can( 'edit_pages' ) ) {
			echo '<p class="wrap preview-note">' . esc_html( 'EOB theme (only editors see this): the sticky-menu layout is not used on this page because ' . $why . '. Send this line to the developer.' ) . '</p>';
		}
		return false;
	}
	$join = static function ( $nodes ) {
		return implode( "\n", wp_list_pluck( $nodes, 'html' ) );
	};
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	?>
	<div class="ev">
		<?php if ( $map['intro'] ) : ?>
			<div class="wrap ev-intro"><?php echo $join( $map['intro'] ); ?></div>
		<?php endif; ?>

		<div class="wrap ev-grid">
			<nav class="ev-nav" aria-label="<?php echo esc_attr( $label ); ?>" data-ev-nav>
				<p class="ev-nav__label"><?php echo esc_html( $label ); ?></p>
				<?php foreach ( $map['sections'] as $s ) : ?>
					<a href="#<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['head']['text'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="ev-secs">
				<?php foreach ( $map['sections'] as $s ) : ?>
					<article class="ev-sec" id="<?php echo esc_attr( $s['id'] ); ?>">
						<?php echo $s['photo'] ? eob_ctext_photo( $s['photo'] ) : ''; ?>
						<?php echo $s['head']['html']; ?>
						<div class="ev-sec__text"><?php echo eob_ctext_text( $s['text'] ); ?></div>
						<?php echo implode( "\n", $s['more'] ); ?>
						<?php echo implode( "\n", $s['btns'] ); ?>
					</article>
				<?php endforeach; ?>
			</div>
		</div>

		<?php
		$open_cards = false;
		foreach ( $map['bottom'] as $b ) :
			if ( 'card' !== $b['type'] && $open_cards ) {
				echo '</div></div>';
				$open_cards = false;
			}
			$head = $b['head'] ? $b['head']['html'] : '';
			switch ( $b['type'] ) :
				case 'video':
					$left  = '';
					$right = '';
					foreach ( $b['nodes'] as $n ) {
						if ( eob_ctext_is( $n, 'reviews' ) ) {
							$right .= eob_ctext_reviews( $n['html'] );
						} else {
							$left .= $n['html'];
						}
					}
					?>
					<div class="wrap ev-bot">
						<div class="ev-vr<?php echo '' === $right ? ' ev-vr--one' : ''; ?>">
							<div class="ev-vr__vid"><?php echo $head . $left; ?></div>
							<?php if ( '' !== $right ) : ?>
								<div class="ev-rev"><?php echo $right; ?></div>
							<?php endif; ?>
						</div>
					</div>
					<?php
					break;
				case 'cta':
					?>
					<div class="ev-cta" data-eob-location="category_cta">
						<div class="wrap ev-cta__in"><?php echo $head . $join( $b['nodes'] ); ?></div>
					</div>
					<?php
					break;
				case 'card':
					if ( ! $open_cards ) {
						echo '<div class="wrap ev-bot"><div class="ev-seo">';
						$open_cards = true;
					}
					echo '<div class="ev-seo__card">' . $head . $join( $b['nodes'] ) . '</div>';
					break;
				case 'sign':
					$logo = '';
					$rest = '';
					foreach ( $b['nodes'] as $n ) {
						if ( eob_ctext_is( $n, 'logo' ) && '' === $logo ) {
							$logo = $n['html'];
						} else {
							$rest .= $n['html'];
						}
					}
					?>
					<div class="wrap ev-bot ev-bot--sign">
						<div class="ev-sign"><?php echo $logo; ?><div class="ev-sign__txt"><?php echo $head . $rest; ?></div></div>
					</div>
					<?php
					break;
				default:
					?>
					<div class="wrap ev-bot"><div class="prose"><?php echo $head . $join( $b['nodes'] ); ?></div></div>
					<?php
			endswitch;
		endforeach;
		if ( $open_cards ) {
			echo '</div></div>';
		}
		?>
	</div>
	<?php
	// phpcs:enable
	return true;
}
