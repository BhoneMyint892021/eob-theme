<?php
/**
 * Home page layout (Design 2, design-reference/design2/index.html).
 *
 * eob_home_map()    the page's Elementor items (inc/elementor-read.php) →
 *                   the Design 2 sections, in the old page's order:
 *                   hero · 6 photo tiles (each with its video) · "Contact
 *                   us now" band · service cards · event cards · videos +
 *                   reviews ("Check our team building organization
 *                   services") · "Let us take care of your next epic
 *                   event!" band · the two "Best event organizers" / "free
 *                   quote" texts · payment methods (+ the payment icons).
 *                   Anything that fits no section goes to an extra text
 *                   section near the end. Every word, image and video is
 *                   kept; what does not fit is listed in the Preview.
 * eob_home_render() prints the sections (front-page.php).
 * eob_home_html()   the same content as plain HTML for the page's text
 *                   (Rank Math reads it; also the fallback).
 *
 * How the old Home page is built (live site, Nov 2026): a hero section
 * whose H1 / H2 are typed inside text widgets; 6 tile columns (heading,
 * sub-heading, photo, video); one section per card with the photo in its
 * own column, left or right of the text; a section with an H3, a video and
 * 5 testimonials; a "Let us take care…" + "Free quote" section; two
 * heading | text sections; "Payment methods" with a text and the payment
 * icons image. The mapper groups by those sections (Elementor "top"
 * index), so a photo goes with the card of its own section.
 *
 * The converter (inc/convert.php) saves the mapped layout in the page
 * (meta _eob_layout); Undo removes it again.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Meta key of a converted page's layout. */
define( 'EOB_LAYOUT_META', '_eob_layout' );

/**
 * Pages a tile title points to when the tile has no link of its own.
 *
 * @return array<string,string> Regex → page slug.
 */
function eob_home_tile_links() {
	return array(
		'/team ?building|corporate/i' => 'team-building-event',
		'/bachelorette/i'             => 'bachelorette-party',
		'/bachelor/i'                 => 'bachelor-party',
		'/treasure/i'                 => 'treasure-hunts',
		'/birthday/i'                 => 'birthday-party',
		'/transportation|bus/i'       => 'party-transportation',
	);
}

/**
 * URL of a page slug, or ''.
 *
 * @param string $slug Slug.
 * @return string
 */
function eob_slug_url( $slug ) {
	$page = eob_page_by_slug( $slug );
	return $page ? get_permalink( $page ) : '';
}

/**
 * Splits dash lines into a list: "-Tuktuk (…)-Minivan (…)" or lines that
 * start with "-" / "–" become <ul class="ticks">. The words stay the same.
 *
 * @param string $html Clean HTML.
 * @return string
 */
function eob_dash_lists( $html ) {
	if ( preg_match( '#<(?:ul|ol)\b#i', (string) $html ) ) {
		return $html; // Already a list.
	}
	$text  = preg_replace( '#<br\s*/?>|</p>\s*<p>#i', "\n", (string) $html );
	$text  = preg_replace( '#</?p>#i', '', $text );
	$lines = array(); // [text, is a list item].
	foreach ( preg_split( '/\R/u', $text ) as $line ) {
		$line   = trim( $line );
		$starts = (bool) preg_match( '/^[-–•]\s*(?=\S)/u', $line );
		$line   = preg_replace( '/^[-–•]\s*/u', '', $line );
		// "…(we own it)-Stretch limo": a new item at each dash after ")", ".", "!" or ":".
		$parts = preg_split( '/(?<=[\)\.!:])\s*[-–]\s*(?=[A-Z])/u', $line );
		foreach ( $parts as $n => $part ) {
			$lines[] = array( trim( $part ), $starts || $n > 0 );
		}
	}
	$items = count( array_filter( array_column( $lines, 1 ) ) );
	if ( $items < 2 ) {
		return $html;
	}
	$out  = '';
	$open = false;
	foreach ( $lines as $line ) {
		if ( '' === $line[0] ) {
			continue;
		}
		if ( $line[1] ) {
			$out .= ( $open ? '' : '<ul class="ticks">' ) . '<li>' . $line[0] . '</li>';
			$open = true;
		} else {
			$out .= ( $open ? '</ul>' : '' ) . '<p>' . $line[0] . '</p>';
			$open = false;
		}
	}
	return $out . ( $open ? '</ul>' : '' );
}

/**
 * The paragraphs and lists of clean HTML, in order: each {tag, inner, outer}.
 * Text outside any tag becomes a paragraph.
 *
 * @param string $html Clean HTML.
 * @return array[]
 */
function eob_html_parts( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) {
		return array();
	}
	if ( ! preg_match( '#^<(?:p|ul|ol)\b#i', $html ) ) {
		$html = wpautop( $html );
	}
	preg_match_all( '#<(p|ul|ol)\b[^>]*>(.*?)</\1>#is', $html, $m, PREG_SET_ORDER );
	$parts = array();
	foreach ( $m as $match ) {
		if ( '' !== eob_plain( $match[2] ) ) {
			$parts[] = array(
				'tag'   => strtolower( $match[1] ),
				'inner' => trim( $match[2] ),
				'outer' => trim( $match[0] ),
			);
		}
	}
	return $parts;
}

/**
 * Groups items into blocks, section by section (Elementor "top" index):
 * - a heading starts a block; a heading right after another one (same
 *   column, nothing in between) is its subtitle;
 * - an image goes with the block of its own section: the current block
 *   when it is in the same section (same column, or the block has no
 *   photo yet: a card's photo column on the right), else the next heading
 *   of its section (a card's photo column on the left);
 * - texts, lists, buttons, videos and reviews go with the current block.
 *
 * @param array $items Items (with their index as 'i').
 * @return array[] Blocks: title, level, url, sub, texts[], lists[], buttons[], images[], videos[], quotes[], top, col, used[].
 */
function eob_home_blocks( $items ) {
	$blocks  = array();
	$cur     = null;
	$pending = array();
	$new     = static function ( $item ) {
		return array(
			'title'   => '',
			'level'   => 0,
			'url'     => '',
			'sub'     => '',
			'texts'   => array(),
			'lists'   => array(),
			'buttons' => array(),
			'images'  => array(),
			'videos'  => array(),
			'quotes'  => array(),
			'top'     => $item['top'],
			'col'     => $item['col'],
			'used'    => array(),
		);
	};
	$add_image = static function ( &$block, $image ) {
		$block['images'][] = $image;
		$block['used'][]   = $image['i'];
	};
	foreach ( $items as $item ) {
		if ( 'heading' === $item['type'] ) {
			$empty = null !== $cur && '' !== $cur['title'] && '' === $cur['sub'] && ! $cur['texts'] && ! $cur['lists'] && ! $cur['buttons'] && ! $cur['videos'] && ! $cur['quotes'];
			if ( $empty && $cur['col'] === $item['col'] ) {
				$cur['sub']    = $item['text'];
				$cur['used'][] = $item['i'];
				continue;
			}
			if ( null !== $cur ) {
				$blocks[] = $cur;
			}
			$cur           = $new( $item );
			$cur['title']  = $item['text'];
			$cur['level']  = $item['level'];
			$cur['url']    = $item['url'];
			$cur['used'][] = $item['i'];
			$keep          = array();
			foreach ( $pending as $image ) {
				if ( $image['top'] === $item['top'] ) {
					$add_image( $cur, $image );
				} elseif ( $blocks && $blocks[ count( $blocks ) - 1 ]['top'] === $image['top'] ) {
					$add_image( $blocks[ count( $blocks ) - 1 ], $image );
				} else {
					$keep[] = $image;
				}
			}
			foreach ( $keep as $image ) {
				$add_image( $cur, $image ); // A photo alone in a section: with the next block.
			}
			$pending = array();
			continue;
		}
		if ( 'image' === $item['type'] ) {
			if ( null !== $cur && $cur['top'] === $item['top'] && ( $cur['col'] === $item['col'] || ! $cur['images'] ) ) {
				$add_image( $cur, $item );
			} else {
				$pending[] = $item;
			}
			continue;
		}
		if ( null === $cur ) {
			$cur = $new( $item );
		}
		$key = array(
			'text'   => 'texts',
			'list'   => 'lists',
			'button' => 'buttons',
			'video'  => 'videos',
			'quote'  => 'quotes',
		)[ $item['type'] ] ?? '';
		if ( '' !== $key ) {
			$cur[ $key ][] = $item;
			$cur['used'][] = $item['i'];
		}
	}
	if ( null !== $cur ) {
		$blocks[] = $cur;
	}
	foreach ( $pending as $image ) {
		if ( $blocks ) {
			$add_image( $blocks[ count( $blocks ) - 1 ], $image );
		}
	}
	// Section / column backgrounds are decoration: a block shows its real
	// photos; only a block without any photo uses its first background.
	foreach ( $blocks as $n => $block ) {
		$real = array_values(
			array_filter(
				$block['images'],
				static function ( $image ) {
					return empty( $image['bg'] );
				}
			)
		);
		if ( ! $real && $block['images'] ) {
			$real = array( $block['images'][0] );
		}
		$blocks[ $n ]['images'] = $real;
	}
	return $blocks;
}

/**
 * The HTML of a block's texts and lists (dash lines as ticks).
 *
 * @param array $block Block.
 * @return string
 */
function eob_block_html( $block ) {
	$html = '';
	foreach ( $block['texts'] as $text ) {
		$html .= eob_dash_lists( $text['html'] );
	}
	foreach ( $block['lists'] as $list ) {
		$html .= '<ul class="ticks"><li>' . implode( '</li><li>', array_map( 'esc_html', $list['items'] ) ) . '</li></ul>';
	}
	return $html;
}

/**
 * The image of an item for the layout: {id, url, alt}.
 *
 * @param array|null $item Image item.
 * @return array|null
 */
function eob_layout_image( $item ) {
	return $item ? array(
		'id'  => (int) $item['id'],
		'url' => (string) $item['url'],
		'alt' => (string) $item['alt'],
	) : null;
}

/**
 * The videos of a block for the layout: YouTube IDs (or URLs when not
 * YouTube).
 *
 * @param array $block Block.
 * @return array[] Each {youtube, url}.
 */
function eob_layout_videos( $block ) {
	$out = array();
	foreach ( $block['videos'] as $video ) {
		$out[] = array(
			'youtube' => (string) $video['youtube'],
			'url'     => (string) $video['url'],
		);
	}
	return $out;
}

/**
 * The reviews of a block for the layout.
 *
 * @param array $block Block.
 * @return array[] Each {html, name, job, image}.
 */
function eob_layout_quotes( $block ) {
	$out = array();
	foreach ( $block['quotes'] as $quote ) {
		$out[] = array(
			'html'  => (string) $quote['html'],
			'name'  => (string) $quote['name'],
			'job'   => (string) $quote['job'],
			'image' => ! empty( $quote['image'] ) ? eob_layout_image( $quote['image'] ) : null,
		);
	}
	return $out;
}

/**
 * A card of a block: title, html, image (+ more photos), videos, url, more.
 *
 * @param array $block Block.
 * @return array
 */
function eob_home_card( $block ) {
	$url  = $block['url'];
	$more = '';
	// "Read More" typed as a text (not a button): the card's link text.
	foreach ( $block['texts'] as $n => $text ) {
		if ( preg_match( '/^read more\W*$/i', eob_plain( $text['html'] ) ) ) {
			$more = eob_plain( $text['html'] );
			unset( $block['texts'][ $n ] );
		}
	}
	foreach ( $block['buttons'] as $button ) {
		if ( '' === $url && '' !== $button['url'] && '#' !== $button['url'] ) {
			$url = $button['url'];
		}
		$more = $button['text'];
	}
	return array(
		'title'  => $block['title'],
		'html'   => eob_block_html( $block ),
		'image'  => eob_layout_image( $block['images'][0] ?? null ),
		'images' => array_map( 'eob_layout_image', array_slice( $block['images'], 1 ) ),
		'videos' => eob_layout_videos( $block ),
		'url'    => $url,
		'more'   => '' !== $more ? $more : 'Read more',
	);
}

/**
 * Paragraphs of a block's texts, each paragraph split at its line breaks
 * (the payment text is one paragraph with <br>s on the old page).
 *
 * @param array $block Block.
 * @return string[] Inner HTML of each line.
 */
function eob_block_lines( $block ) {
	$lines = array();
	foreach ( $block['texts'] as $text ) {
		foreach ( eob_html_parts( $text['html'] ) as $part ) {
			if ( 'p' !== $part['tag'] ) {
				$lines[] = $part['outer'];
				continue;
			}
			foreach ( preg_split( '#<br\s*/?>#i', $part['inner'] ) as $line ) {
				if ( '' !== eob_plain( $line ) ) {
					$lines[] = trim( $line );
				}
			}
		}
	}
	return $lines;
}

/**
 * Maps a page's Elementor items to the Home layout.
 *
 * @param array $read eob_el_read() result.
 * @return array{layout:array,used:int[],unused:array,dropped:array,words_kept:int}
 */
function eob_home_map( $read ) {
	$items = array();
	foreach ( $read['items'] as $i => $item ) {
		$items[] = $item + array( 'i' => $i );
	}
	$used   = array();
	$layout = array(
		'type'     => 'home',
		'version'  => 2,
		'hero'     => array(
			'eyebrow' => 'Event Organizers Bangkok',
			'title'   => '',
			'lead'    => '',
			'image'   => null,
			'buttons' => array(), // The old hero buttons (kept: rule "every word").
		),
		'tiles'    => array(),
		'band'     => null,
		'services' => array(
			'eyebrow' => 'What we do',
			'title'   => 'Our event services',
			'intro'   => 'Everything you need for your event, from one team.',
			'button'  => '',
			'cards'   => array(),
		),
		'events'   => array(
			'eyebrow' => 'Events',
			'title'   => 'Events we organize',
			'intro'   => '',
			'button'  => '',
			'cards'   => array(),
		),
		'showcase' => array(), // Videos + reviews sections.
		'band2'    => null,    // "Let us take care of your next epic event!" + "Free quote".
		'texts'    => array(),
		'payment'  => null,
		'extra'    => array(),
	);

	// 1. Hero: the H1 (else the first heading), the heading / text right
	// after it in the same section, the section's first photo (background
	// or image) and its buttons.
	$h = null;
	foreach ( $items as $n => $item ) {
		if ( 'heading' === $item['type'] && 1 === $item['level'] ) {
			$h = $n;
			break;
		}
	}
	if ( null === $h ) {
		foreach ( $items as $n => $item ) {
			if ( 'heading' === $item['type'] ) {
				$h = $n;
				break;
			}
		}
	}
	if ( null !== $h ) {
		$layout['hero']['title'] = $items[ $h ]['text'];
		$used[]                  = $items[ $h ]['i'];
		$top                     = $items[ $h ]['top'];
		$next                    = $items[ $h + 1 ] ?? null;
		if ( $next && in_array( $next['type'], array( 'heading', 'text' ), true ) && $next['top'] === $top ) {
			$layout['hero']['lead'] = 'heading' === $next['type'] ? $next['text'] : eob_plain( $next['html'] );
			$used[]                 = $next['i'];
		}
		foreach ( $items as $item ) {
			if ( $item['top'] !== $top ) {
				continue;
			}
			if ( 'image' === $item['type'] && null === $layout['hero']['image'] ) {
				$layout['hero']['image'] = eob_layout_image( $item );
				$used[]                  = $item['i'];
			} elseif ( 'image' === $item['type'] && ! empty( $item['bg'] ) ) {
				$used[] = $item['i']; // A second background of the hero section: decoration.
			}
			if ( 'button' === $item['type'] ) {
				$used[]                      = $item['i'];
				$layout['hero']['buttons'][] = array(
					'text' => $item['text'],
					'url'  => $item['url'],
				);
			}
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

	// 2. Blocks, then each block to its section.
	$cards     = array();
	$band_seen = false;
	foreach ( eob_home_blocks( $rest ) as $block ) {
		$has_text  = (bool) ( $block['texts'] || $block['lists'] );
		$has_media = (bool) ( $block['videos'] || $block['quotes'] );
		$words     = 0;
		foreach ( $block['texts'] as $text ) {
			$words += eob_words( $text['html'] );
		}
		$read_more = false;
		foreach ( $block['buttons'] as $button ) {
			$read_more = $read_more || preg_match( '/read more|more|learn/i', $button['text'] );
		}
		foreach ( $block['texts'] as $text ) {
			$read_more = $read_more || preg_match( '/^read more\W*$/i', eob_plain( $text['html'] ) );
		}

		// Payment methods: the intro, one box per method, the payment icons image.
		if ( preg_match( '/payment/i', $block['title'] ) ) {
			$lines = eob_block_lines( $block );
			$intro = $lines && preg_match( '/^you can|several ways/i', eob_plain( $lines[0] ) ) ? array_shift( $lines ) : '';
			$pay   = array();
			foreach ( $lines as $line ) {
				$plain = eob_plain( $line );
				$title = trim( preg_split( '/\s*\(|,|\s+is\s+|\s+which\s+|\s+requires\s+/i', $plain )[0] );
				$pay[] = array(
					'title' => eob_words( $title ) <= 4 ? $title : '',
					'html'  => $line,
				);
			}
			$layout['payment'] = array(
				'eyebrow' => 'Payments',
				'title'   => $block['title'],
				'intro'   => $intro,
				'items'   => $pay,
				'images'  => array_map( 'eob_layout_image', $block['images'] ),
			);
			array_push( $used, ...$block['used'] );
			continue;
		}

		// Photo tiles: a title + subtitle, no text, before the band; each
		// keeps its photo and its video.
		if ( ! $band_seen && ! $cards && '' !== $block['sub'] && $words < 6 && ! $block['lists'] && ! $block['quotes'] ) {
			$url = $block['url'];
			foreach ( $block['buttons'] as $button ) {
				$url = '' !== $url ? $url : $button['url'];
			}
			if ( '' === $url ) {
				foreach ( eob_home_tile_links() as $regex => $slug ) {
					if ( preg_match( $regex, $block['title'] ) ) {
						$url = eob_slug_url( $slug );
						break;
					}
				}
			}
			$layout['tiles'][] = array(
				'title'  => $block['title'],
				'sub'    => $block['sub'],
				'image'  => eob_layout_image( $block['images'][0] ?? null ),
				'images' => array_map( 'eob_layout_image', array_slice( $block['images'], 1 ) ),
				'videos' => eob_layout_videos( $block ),
				'texts'  => eob_block_html( $block ),
				'url'    => '' !== $url ? $url : eob_slug_url( 'bangkok-event-planner' ),
			);
			array_push( $used, ...$block['used'] );
			continue;
		}

		// "Looking for the best event organizers …?" + "Contact us now".
		if ( ! $band_seen && '' !== $block['title'] && ( '?' === substr( $block['title'], -1 ) || ( $block['buttons'] && ! $has_text ) ) && ! $read_more && ! $has_media ) {
			$button = $block['buttons'][0]['text'] ?? '';
			if ( '' === $button && 1 === count( $block['texts'] ) && $words <= 4 ) {
				$button = eob_plain( $block['texts'][0]['html'] ); // "Contact us now" typed as text.
			}
			$layout['band'] = array(
				'title'  => $block['title'],
				'button' => $button,
				'images' => array_map( 'eob_layout_image', $block['images'] ),
			);
			$band_seen      = true;
			array_push( $used, ...$block['used'] );
			continue;
		}

		// Cards: a title, a text and a "Read More" link (+ the photo of its section).
		if ( '' !== $block['title'] && $has_text && ( $read_more || '' !== $block['url'] ) && ! $block['quotes'] ) {
			$cards[] = array( eob_home_card( $block ), $block['top'] );
			array_push( $used, ...$block['used'] );
			continue;
		}

		// Videos + reviews ("Check our team building organization services").
		if ( $has_media ) {
			$layout['showcase'][] = array(
				'title'   => $block['title'],
				'sub'     => $block['sub'],
				'html'    => eob_block_html( $block ),
				'videos'  => eob_layout_videos( $block ),
				'quotes'  => eob_layout_quotes( $block ),
				'images'  => array_map( 'eob_layout_image', $block['images'] ),
				'buttons' => array_column( $block['buttons'], 'text' ),
			);
			array_push( $used, ...$block['used'] );
			continue;
		}

		// "Let us take care of your next epic event!" + "Free quote": a light band.
		if ( $cards && null === $layout['band2'] && '' !== $block['title'] && $block['buttons'] && ! $has_text ) {
			$layout['band2'] = array(
				'title'  => $block['title'],
				'sub'    => $block['sub'],
				'button' => implode( ' ', array_column( $block['buttons'], 'text' ) ),
				'images' => array_map( 'eob_layout_image', $block['images'] ),
			);
			array_push( $used, ...$block['used'] );
			continue;
		}

		// A title + subtitle pair after the cards (sample layout): the events intro.
		if ( $cards && '' !== $block['sub'] && ! $has_text ) {
			$layout['events']['intro'] = esc_html( $block['title'] ) . '<br>' . esc_html( $block['sub'] );
			array_push( $used, ...$block['used'] );
			foreach ( $block['buttons'] as $button ) {
				$layout['events']['button'] = $button['text'];
			}
			continue;
		}

		// The two texts ("Best Event organizers in Bangkok", "Event services
		// free quote"): title, paragraphs; the last short line becomes the
		// gold line, or the button in the "quote" text.
		if ( '' !== $block['title'] && $has_text && count( $layout['texts'] ) < 2 ) {
			$paras = array();
			foreach ( $block['texts'] as $text ) {
				$paras = array_merge( $paras, eob_html_parts( $text['html'] ) );
			}
			$quote = (bool) preg_match( '/quote/i', $block['title'] );
			$last  = '';
			if ( count( $paras ) > 1 && 'p' === end( $paras )['tag'] && eob_words( end( $paras )['inner'] ) <= 14 ) {
				$last = eob_plain( array_pop( $paras )['inner'] );
			}
			$paras  = array_column( $paras, 'outer' );
			$button = implode( ' ', array_column( $block['buttons'], 'text' ) );
			if ( $quote && '' === $button ) {
				$button = $last;
				$last   = '';
			}
			$layout['texts'][] = array(
				'eyebrow' => $quote ? 'Free quote' : ( $layout['texts'] ? '' : 'Why us' ),
				'title'   => $block['title'],
				'html'    => implode( '', $paras ),
				'gold'    => $last,
				'button'  => $button,
				'lists'   => eob_block_html(
					array(
						'texts' => array(),
						'lists' => $block['lists'],
					)
				),
				'images'  => array_map( 'eob_layout_image', $block['images'] ),
			);
			array_push( $used, ...$block['used'] );
			continue;
		}

		// Anything else: kept as plain text near the end (listed in Preview).
		$html = eob_block_html( $block );
		foreach ( $block['buttons'] as $button ) {
			$html .= '<p>' . esc_html( $button['text'] ) . '</p>';
		}
		if ( '' !== $block['title'] || '' !== $html || $block['images'] ) {
			$layout['extra'][] = array(
				'title'  => $block['title'],
				'sub'    => $block['sub'],
				'html'   => $html,
				'images' => array_map( 'eob_layout_image', $block['images'] ),
			);
			array_push( $used, ...$block['used'] );
		}
	}

	// 3. Cards: services first, then events (from the "Treasure hunts" card,
	// as in the sample; else where the Elementor section changes, when the
	// cards are in exactly two sections).
	$split = null;
	foreach ( $cards as $n => $card ) {
		if ( preg_match( '/treasure hunt/i', $card[0]['title'] ) ) {
			$split = $n;
			break;
		}
	}
	$tops = array_values( array_unique( array_column( $cards, 1 ) ) );
	if ( null === $split && 2 === count( $tops ) ) {
		foreach ( $cards as $n => $card ) {
			if ( $card[1] === $tops[1] ) {
				$split = $n;
				break;
			}
		}
	}
	foreach ( $cards as $n => $card ) {
		$layout[ null !== $split && $n >= $split ? 'events' : 'services' ]['cards'][] = $card[0];
	}

	// What was not used (listed in Preview).
	$unused = array();
	$kept   = 0;
	foreach ( $read['items'] as $i => $item ) {
		if ( in_array( $i, $used, true ) ) {
			$kept += eob_el_item_words( $item );
		} else {
			$unused[] = $item;
		}
	}
	$kept -= eob_approved_removals( $read['items'] )['words']; // Reviewer titles: shown nowhere (approved).
	return array(
		'layout'     => $layout,
		'used'       => $used,
		'unused'     => $unused,
		'dropped'    => array(),
		'words_kept' => $kept,
	);
}

/**
 * Prints an image of the layout from the Media Library.
 *
 * @param array|null $image   {id, url, alt}.
 * @param string     $size    Image size.
 * @param string     $sizes   The sizes attribute.
 * @param bool       $eager   Load at once (hero) instead of lazy.
 * @param string     $class   CSS class.
 * @return string
 */
function eob_layout_img( $image, $size = 'medium_large', $sizes = '', $eager = false, $class = '' ) {
	if ( ! $image ) {
		return '';
	}
	$attr = array(
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( $eager ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( '' !== $sizes ) {
		$attr['sizes'] = $sizes;
	}
	if ( '' !== $class ) {
		$attr['class'] = $class;
	}
	if ( ! empty( $image['id'] ) ) {
		if ( '' === (string) get_post_meta( $image['id'], '_wp_attachment_image_alt', true ) ) {
			$attr['alt'] = (string) $image['alt'];
		}
		$html = wp_get_attachment_image( (int) $image['id'], $size, false, $attr );
		if ( '' !== $html ) {
			return $html;
		}
	}
	if ( empty( $image['url'] ) ) {
		return '';
	}
	if ( eob_is_old_logo( $image['url'] ) ) {
		return 'thumbnail' === $size ? eob_new_logo_img( true, $class ) : eob_content_logo_img(); // Old swirl logo → the new logo card (inc/images.php).
	}
	return sprintf(
		'<img src="%1$s" alt="%2$s" loading="%3$s" decoding="async"%4$s>',
		esc_url( eob_fix_url( $image['url'] ) ),
		esc_attr( (string) $image['alt'] ),
		$eager ? 'eager' : 'lazy',
		'' !== $class ? ' class="' . esc_attr( $class ) . '"' : ''
	);
}

/**
 * Prints the click-to-play boxes of a list of videos.
 *
 * @param array[] $videos {youtube, url}.
 * @return string
 */
function eob_layout_videos_html( $videos ) {
	$out = '';
	foreach ( (array) $videos as $video ) {
		$out .= '' !== $video['youtube']
			? eob_video_shortcode( array( 'id' => $video['youtube'] ) )
			: '<p><a href="' . esc_url( $video['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $video['url'] ) . '</a></p>';
	}
	return $out;
}

/**
 * Allowed HTML of the layout texts.
 *
 * @return array
 */
function eob_layout_kses() {
	return array(
		'p'      => array( 'class' => true ),
		'br'     => array(),
		'ul'     => array( 'class' => true ),
		'ol'     => array(),
		'li'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'a'      => array( 'href' => true ),
	);
}

/**
 * Prints a card (services / events), BTH card style (v0.6.9): photo (16:10,
 * rounded, inside the card), title, the text cut to 3 lines (2 on phones)
 * by CSS, then a bottom line with "Read More →". The FULL text stays in the
 * HTML (every word kept; only what is visible is shorter). The whole card
 * is clickable: the title link is stretched over the card (one link, same
 * URL as "Read More"); links inside the text stay clickable on top of it.
 *
 * @param array $card Card.
 */
function eob_home_card_html( $card ) {
	$url = '' !== $card['url'] ? $card['url'] : '';
	echo '<article class="card' . ( '' !== $url ? ' card--link' : '' ) . '">';
	if ( $card['image'] ) {
		$img = eob_layout_img( $card['image'], 'medium_large', '(max-width: 760px) 92vw, (max-width: 1100px) 46vw, 380px' );
		echo '<span class="card-img">' . $img . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<div class="card-body"><h3>' . ( '' !== $url ? '<a class="card-link" href="' . esc_url( $url ) . '">' . esc_html( $card['title'] ) . '</a>' : esc_html( $card['title'] ) ) . '</h3>';
	echo '<div class="card-text">' . wp_kses( $card['html'], eob_layout_kses() );
	foreach ( array_filter( (array) ( $card['images'] ?? array() ) ) as $image ) {
		echo eob_layout_img( $image, 'medium_large', '380px', false, 'card-more-img' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo eob_layout_videos_html( $card['videos'] ?? array() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( '' !== $url ) {
		echo '<p class="card-foot"><a class="more" href="' . esc_url( $url ) . '" tabindex="-1">' . esc_html( $card['more'] ) . ' <span aria-hidden="true">→</span></a></p>';
	}
	echo '</div></article>';
}

/**
 * Is this the old payment icons strip (Bank transfer, Credit card, Wise,
 * USDT in one image: "payment-icons-logo-blue-alt.png")?
 *
 * @param array $image {id, url}.
 * @return bool
 */
function eob_is_pay_icons_image( $image ) {
	$file = ! empty( $image['id'] ) ? (string) get_post_meta( (int) $image['id'], '_wp_attached_file', true ) : '';
	$file = '' !== $file ? $file : (string) ( $image['url'] ?? '' );
	return (bool) preg_match( '/payment-icons/i', wp_basename( (string) wp_parse_url( $file, PHP_URL_PATH ) ) );
}

/**
 * Full-size address of the payment icons image (1199 × 331, the size the
 * card icons are cut from), or ''.
 *
 * @param array $images The payment section's images.
 * @return string
 */
function eob_pay_icons_url( $images ) {
	foreach ( array_filter( $images ) as $image ) {
		if ( ! eob_is_pay_icons_image( $image ) ) {
			continue;
		}
		$url = ! empty( $image['id'] ) ? (string) wp_get_attachment_url( (int) $image['id'] ) : '';
		$url = '' !== $url ? $url : (string) $image['url'];
		return eob_fix_url( preg_replace( '/-\d+x\d+(?=\.\w+(?:\?.*)?$)/', '', $url ) ); // The full image (sharpest); any copy would still line up (same proportions).
	}
	return '';
}

/**
 * Which icon goes with a payment card title: wise, card, bank, usdt or ''.
 *
 * @param string $title Card title.
 * @return string
 */
function eob_pay_icon_key( $title ) {
	foreach ( array( 'wise' => '/wise/i', 'card' => '/credit|card/i', 'bank' => '/bank/i', 'usdt' => '/crypto|usdt|tether/i' ) as $key => $re ) {
		if ( preg_match( $re, (string) $title ) ) {
			return $key;
		}
	}
	return '';
}

/**
 * Prints a review.
 *
 * @param array $quote {html, name, job, image}.
 */
function eob_home_quote_html( $quote ) {
	$quote['html'] = wp_kses( $quote['html'], eob_layout_kses() );
	echo eob_review_html( $quote ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in eob_review_html().
}

/**
 * A saved Home layout with every key the current template expects (a page
 * converted by an older converter version lacks the newer parts: videos,
 * reviews, second band…). Missing parts are empty, never an error.
 *
 * @param array $layout Layout.
 * @return array
 */
function eob_home_normalize( $layout ) {
	$layout          = (array) $layout + array(
		'hero'     => array(),
		'tiles'    => array(),
		'band'     => null,
		'services' => array(),
		'events'   => array(),
		'showcase' => array(),
		'band2'    => null,
		'texts'    => array(),
		'payment'  => null,
		'extra'    => array(),
	);
	$layout['hero'] += array(
		'eyebrow' => '',
		'title'   => '',
		'lead'    => '',
		'image'   => null,
		'buttons' => array(),
	);
	foreach ( $layout['tiles'] as $n => $tile ) {
		$layout['tiles'][ $n ] = (array) $tile + array(
			'title'  => '',
			'sub'    => '',
			'image'  => null,
			'images' => array(),
			'videos' => array(),
			'texts'  => '',
			'url'    => '',
		);
	}
	foreach ( array( 'services', 'events' ) as $key ) {
		$layout[ $key ] = (array) $layout[ $key ] + array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'button'  => '',
			'cards'   => array(),
		);
		foreach ( $layout[ $key ]['cards'] as $n => $card ) {
			$layout[ $key ]['cards'][ $n ] = (array) $card + array(
				'title'  => '',
				'html'   => '',
				'image'  => null,
				'images' => array(),
				'videos' => array(),
				'url'    => '',
				'more'   => 'Read more',
			);
		}
	}
	foreach ( $layout['texts'] as $n => $text ) {
		$layout['texts'][ $n ] = (array) $text + array(
			'eyebrow' => '',
			'title'   => '',
			'html'    => '',
			'gold'    => '',
			'button'  => '',
			'lists'   => '',
			'images'  => array(),
		);
	}
	if ( $layout['band'] ) {
		$layout['band'] += array(
			'title'  => '',
			'button' => '',
			'images' => array(),
		);
	}
	if ( $layout['payment'] ) {
		$layout['payment'] += array(
			'eyebrow' => '',
			'title'   => '',
			'intro'   => '',
			'items'   => array(),
			'images'  => array(),
		);
	}
	foreach ( $layout['extra'] as $n => $block ) {
		$layout['extra'][ $n ] = (array) $block + array(
			'title'  => '',
			'sub'    => '',
			'html'   => '',
			'images' => array(),
		);
	}
	return $layout;
}

/**
 * Prints the Home layout.
 *
 * @param array $layout Layout (eob_home_map()['layout']).
 */
function eob_home_render( $layout ) {
	$layout = eob_home_normalize( $layout );
	$events = eob_slug_url( 'bangkok-event-planner' );
	$hero   = $layout['hero'];
	$extra  = static function ( $images, $size = 'large' ) {
		foreach ( array_filter( (array) $images ) as $image ) {
			echo eob_layout_img( $image, $size, '(max-width: 860px) 92vw, 820px', false, 'sec-img' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	};
	?>
	<section class="hero<?php echo $hero['image'] ? '' : ' hero--plain'; ?>" data-eob-location="home_hero">
		<?php echo eob_layout_img( $hero['image'], 'full', '100vw', true, 'hero__img' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="wrap hero__in">
			<?php if ( '' !== $hero['eyebrow'] ) : ?>
				<p class="eyebrow"><?php echo esc_html( $hero['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( '' !== $hero['title'] ? $hero['title'] : get_the_title() ); ?></h1>
			<?php if ( '' !== $hero['lead'] ) : ?>
				<p class="lead"><?php echo esc_html( $hero['lead'] ); ?></p>
			<?php endif; ?>
			<div class="hero__btns">
				<?php
				// The old hero buttons keep their words: the first is the gold quote button.
				$eob_buttons = ! empty( $hero['buttons'] ) ? $hero['buttons'] : array(
					array(
						'text' => __( 'Get a free quote', 'eob' ),
						'url'  => '',
					),
				);
				foreach ( $eob_buttons as $n => $button ) {
					// v0.12.0: a quote / contact button (by its words) always goes to the quote link.
					if ( 0 === $n || '' === $button['url'] || 'quote' === eob_cta_kind( $button['text'] ) || untrailingslashit( $button['url'] ) === untrailingslashit( eob_contact_page_url() ) ) {
						eob_quote_link( 'home_hero', 0 === $n ? 'btn btn--gold' : 'btn btn--ghost', $button['text'] );
					} else {
						echo '<a class="btn btn--ghost" href="' . esc_url( $button['url'] ) . '">' . esc_html( $button['text'] ) . '</a>';
					}
				}
				?>
				<?php if ( '' !== $events ) : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( $events ); ?>"><?php esc_html_e( 'Explore our events', 'eob' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if ( $layout['tiles'] ) : ?>
		<section class="feat" aria-label="<?php esc_attr_e( 'Our main events', 'eob' ); ?>" data-eob-location="home_tiles">
			<div class="wrap feat-grid">
				<?php foreach ( $layout['tiles'] as $tile ) : ?>
					<?php $video = $tile['videos'][0]['youtube'] ?? ''; ?>
					<div class="feat-card">
						<a class="feat-link" href="<?php echo esc_url( $tile['url'] ); ?>">
							<?php echo eob_layout_img( $tile['image'], 'medium_large', '(max-width: 760px) 92vw, (max-width: 1100px) 46vw, 390px' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="feat-txt"><strong><?php echo esc_html( $tile['title'] ); ?></strong><em><?php echo esc_html( $tile['sub'] ); ?></em></span>
						</a>
						<?php if ( '' !== $video ) : ?>
							<?php /* translators: %s: tile title. */ ?>
							<a class="feat-play" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $video ); ?>" data-video="<?php echo esc_attr( $video ); ?>" data-video-title="<?php echo esc_attr( $tile['title'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( 'Watch the video: %s', 'eob' ), $tile['title'] ) ); ?>"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13l11-6.5z"/></svg></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			// Anything else a tile held (a second video, photo or text) stays under the tiles.
			$more = '';
			foreach ( $layout['tiles'] as $tile ) {
				$more .= eob_layout_videos_html( array_slice( $tile['videos'], 1 ) ) . wp_kses( $tile['texts'], eob_layout_kses() );
				foreach ( array_filter( $tile['images'] ) as $image ) {
					$more .= eob_layout_img( $image, 'medium_large', '380px' );
				}
			}
			if ( '' !== trim( $more ) ) {
				echo '<div class="wrap feat-more">' . $more . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</section>
	<?php endif; ?>

	<?php if ( $layout['band'] ) : ?>
		<section class="band" data-eob-location="home_band">
			<div class="wrap band-in">
				<h2><?php echo esc_html( $layout['band']['title'] ); ?></h2>
				<?php eob_quote_link( 'home_band', 'btn btn--gold', '' !== $layout['band']['button'] ? $layout['band']['button'] : __( 'Contact us now', 'eob' ) ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php foreach ( array( 'services' => '', 'events' => ' sec-cream' ) as $key => $class ) : ?>
		<?php
		$group = $layout[ $key ];
		if ( ! $group['cards'] ) {
			continue;
		}
		?>
		<section class="sec<?php echo esc_attr( $class ); ?>">
			<div class="wrap">
				<div class="sec-head">
					<p class="eyebrow"><?php echo esc_html( $group['eyebrow'] ); ?></p>
					<h2><?php echo esc_html( $group['title'] ); ?></h2>
					<?php if ( '' !== $group['intro'] ) : ?>
						<p><?php echo wp_kses( $group['intro'], array( 'br' => array() ) ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $group['button'] ) ) : ?>
						<?php eob_quote_link( 'home_' . $key, 'btn btn--gold', $group['button'] ); ?>
					<?php endif; ?>
				</div>
				<div class="grid3">
					<?php
					foreach ( $group['cards'] as $card ) {
						eob_home_card_html( $card );
					}
					?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<?php foreach ( $layout['showcase'] as $show ) : ?>
		<?php
		// The old reviews section ("Check our team building organization services"):
		// its review slider is replaced by the ribbon below (v0.6.5), its video is not
		// shown (v0.6.6), and its label "Videos & reviews" + heading are not shown
		// either (v0.6.10, approved by client and developer, 11 Nov 2026; recorded in
		// design-reference/removed-from-home.md). They stay in the saved layout and
		// the page text. Any other text, photo or button of that old section would
		// still show here (none today).
		if ( '' === $show['sub'] && '' === trim( wp_strip_all_tags( $show['html'] ) ) && ! array_filter( (array) $show['images'] ) && ! $show['buttons'] ) {
			continue;
		}
		?>
		<section class="sec showcase" data-eob-location="home_showcase">
			<div class="wrap">
				<?php if ( '' !== $show['sub'] || '' !== trim( wp_strip_all_tags( $show['html'] ) ) ) : ?>
					<div class="sec-head">
						<?php if ( '' !== $show['sub'] ) : ?>
							<p><?php echo esc_html( $show['sub'] ); ?></p>
						<?php endif; ?>
						<?php echo wp_kses( $show['html'], eob_layout_kses() ); ?>
					</div>
				<?php endif; ?>
				<?php $extra( $show['images'] ); ?>
				<?php foreach ( $show['buttons'] as $text ) : ?>
					<p><?php eob_quote_link( 'home_showcase', 'btn btn--gold', $text ); ?></p>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endforeach; ?>

	<?php // Home reviews: the moving review ribbon (template-parts/reviews-ribbon.php, texts in inc/reviews-data.php). ?>
	<?php get_template_part( 'template-parts/reviews-ribbon' ); ?>

	<?php if ( $layout['band2'] ) : ?>
		<section class="band band-light" data-eob-location="home_band2">
			<div class="wrap band-in">
				<div>
					<h2><?php echo esc_html( $layout['band2']['title'] ); ?></h2>
					<?php if ( '' !== $layout['band2']['sub'] ) : ?>
						<p><?php echo esc_html( $layout['band2']['sub'] ); ?></p>
					<?php endif; ?>
				</div>
				<?php eob_quote_link( 'home_band2', 'btn btn--wine', '' !== $layout['band2']['button'] ? $layout['band2']['button'] : __( 'Free quote', 'eob' ) ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $layout['texts'] ) : ?>
		<section class="sec">
			<div class="wrap two-col">
				<?php foreach ( $layout['texts'] as $text ) : ?>
					<div class="prose">
						<?php if ( '' !== $text['eyebrow'] ) : ?>
							<p class="eyebrow"><?php echo esc_html( $text['eyebrow'] ); ?></p>
						<?php endif; ?>
						<h2><?php echo esc_html( $text['title'] ); ?></h2>
						<?php echo wp_kses( $text['html'] . $text['lists'], eob_layout_kses() ); ?>
						<?php if ( '' !== $text['gold'] ) : ?>
							<p class="gold-line"><?php echo esc_html( $text['gold'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $text['button'] ) : ?>
							<?php eob_quote_link( 'home_text', 'btn btn--wine', $text['button'] ); ?>
						<?php endif; ?>
						<?php $extra( $text['images'] ?? array() ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php foreach ( $layout['extra'] as $block ) : ?>
		<section class="sec sec--extra">
			<div class="wrap prose">
				<?php if ( '' !== $block['title'] ) : ?>
					<h2><?php echo esc_html( $block['title'] ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $block['sub'] ) : ?>
					<p class="gold-line"><?php echo esc_html( $block['sub'] ); ?></p>
				<?php endif; ?>
				<?php echo wp_kses( $block['html'], eob_layout_kses() ); ?>
				<?php $extra( $block['images'] ); ?>
			</div>
		</section>
	<?php endforeach; ?>

	<?php if ( $layout['payment'] ) : ?>
		<?php $pay = $layout['payment']; ?>
		<section class="sec sec-dark">
			<div class="wrap">
				<div class="sec-head light">
					<p class="eyebrow"><?php echo esc_html( $pay['eyebrow'] ); ?></p>
					<h2><?php echo esc_html( $pay['title'] ); ?></h2>
					<?php if ( '' !== $pay['intro'] ) : ?>
						<p><?php echo wp_kses( $pay['intro'], eob_layout_kses() ); ?></p>
					<?php endif; ?>
				</div>
				<?php
				// v0.6.10: each card shows its icon left of its title, cut from the SAME
				// payment icons image the strip used (Media Library
				// "payment-icons-logo-blue-alt.png"); the strip itself is then not shown.
				$eob_icons = eob_pay_icons_url( (array) ( $pay['images'] ?? array() ) );
				$eob_shown = array();
				?>
				<?php if ( $pay['items'] ) : ?>
					<div class="grid4"<?php echo '' !== $eob_icons ? ' style="--pay-icons:url(\'' . esc_url( $eob_icons ) . '\')"' : ''; ?>>
						<?php foreach ( $pay['items'] as $item ) : ?>
							<?php $eob_icon = '' !== $eob_icons ? eob_pay_icon_key( $item['title'] ) : ''; ?>
							<?php
							if ( '' !== $eob_icon ) {
								$eob_shown[] = $eob_icon;
							}
							?>
							<div class="pay">
								<?php if ( '' !== $item['title'] ) : ?>
									<h3 class="pay__title"><?php echo '' !== $eob_icon ? '<span class="pay__icon pay__icon--' . esc_attr( $eob_icon ) . '" aria-hidden="true"></span>' : ''; ?><span><?php echo esc_html( $item['title'] ); ?></span></h3>
								<?php endif; ?>
								<p><?php echo wp_kses( $item['html'], eob_layout_kses() ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php foreach ( array_filter( (array) ( $pay['images'] ?? array() ) ) as $image ) : ?>
					<?php
					if ( $eob_shown && eob_is_pay_icons_image( $image ) ) {
						continue; // The icons are in the cards now.
					}
					?>
					<div class="pay-logos"><?php echo eob_layout_img( $image, 'large', '(max-width: 760px) 92vw, 640px' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
	<?php
}

/**
 * The layout as plain HTML for the page's text (Rank Math's content
 * analysis, search, fallback). Same words, photos and videos as the layout;
 * the hero title is an H2 here (the page's only H1 is printed by
 * front-page.php).
 *
 * @param array $layout Layout.
 * @return string
 */
function eob_home_html( $layout ) {
	$layout = eob_home_normalize( $layout );
	$img    = static function ( $image ) {
		if ( ! $image ) {
			return '';
		}
		return eob_figure( $image );
	};
	$imgs   = static function ( $images ) use ( $img ) {
		$out = '';
		foreach ( array_filter( (array) $images ) as $image ) {
			$out .= $img( $image );
		}
		return $out;
	};
	$videos = static function ( $list ) {
		$out = '';
		foreach ( (array) $list as $video ) {
			$out .= '' !== $video['youtube'] ? '[eob_video id="' . esc_attr( $video['youtube'] ) . "\"]\n" : '<p><a href="' . esc_url( $video['url'] ) . '">' . esc_html( $video['url'] ) . '</a></p>';
		}
		return $out;
	};
	$quote  = static function ( $q ) {
		return eob_review_html( $q );
	};
	$out  = '<h2>' . esc_html( $layout['hero']['title'] ) . '</h2>';
	$out .= '' !== $layout['hero']['lead'] ? '<p>' . esc_html( $layout['hero']['lead'] ) . '</p>' : '';
	$out .= $img( $layout['hero']['image'] );
	foreach ( (array) ( $layout['hero']['buttons'] ?? array() ) as $button ) {
		$out .= '<p><a href="' . esc_url( '' !== $button['url'] && 'quote' !== eob_cta_kind( $button['text'] ) ? $button['url'] : eob_quote_url( true ) ) . '">' . esc_html( $button['text'] ) . '</a></p>';
	}
	foreach ( $layout['tiles'] as $tile ) {
		$out .= $img( $tile['image'] ) . '<h3><a href="' . esc_url( $tile['url'] ) . '">' . esc_html( $tile['title'] ) . '</a></h3><p>' . esc_html( $tile['sub'] ) . '</p>' . $tile['texts'] . $imgs( $tile['images'] ) . $videos( $tile['videos'] );
	}
	if ( $layout['band'] ) {
		$out .= '<h2>' . esc_html( $layout['band']['title'] ) . '</h2><p><a href="' . esc_url( eob_quote_url( true ) ) . '">' . esc_html( $layout['band']['button'] ) . '</a></p>' . $imgs( $layout['band']['images'] ?? array() );
	}
	foreach ( array( 'services', 'events' ) as $key ) {
		$group = $layout[ $key ];
		if ( ! $group['cards'] ) {
			continue;
		}
		$out .= '<h2>' . esc_html( $group['title'] ) . '</h2>' . ( '' !== $group['intro'] ? '<p>' . $group['intro'] . '</p>' : '' );
		$out .= ! empty( $group['button'] ) ? '<p><a href="' . esc_url( eob_quote_url( true ) ) . '">' . esc_html( $group['button'] ) . '</a></p>' : '';
		foreach ( $group['cards'] as $card ) {
			$out .= $img( $card['image'] ) . '<h3>' . esc_html( $card['title'] ) . '</h3>' . $card['html'] . $imgs( $card['images'] ?? array() ) . $videos( $card['videos'] ?? array() );
			$out .= '' !== $card['url'] ? '<p><a href="' . esc_url( $card['url'] ) . '">' . esc_html( $card['more'] ) . '</a></p>' : '';
		}
	}
	foreach ( $layout['showcase'] as $show ) {
		$out .= ( '' !== $show['title'] ? '<h2>' . esc_html( $show['title'] ) . '</h2>' : '' ) . ( '' !== $show['sub'] ? '<p>' . esc_html( $show['sub'] ) . '</p>' : '' ) . $show['html'] . $videos( $show['videos'] );
		$cards = '';
		foreach ( $show['quotes'] as $q ) {
			$cards .= $quote( $q );
		}
		$out .= '' !== $cards ? eob_reviews_slider_html( $cards ) : '';
		$out .= $imgs( $show['images'] );
		foreach ( $show['buttons'] as $text ) {
			$out .= '<p><a href="' . esc_url( eob_quote_url( true ) ) . '">' . esc_html( $text ) . '</a></p>';
		}
	}
	if ( $layout['band2'] ) {
		$out .= '<h2>' . esc_html( $layout['band2']['title'] ) . '</h2>' . ( '' !== $layout['band2']['sub'] ? '<p>' . esc_html( $layout['band2']['sub'] ) . '</p>' : '' ) . '<p><a href="' . esc_url( eob_quote_url( true ) ) . '">' . esc_html( $layout['band2']['button'] ) . '</a></p>' . $imgs( $layout['band2']['images'] );
	}
	foreach ( $layout['texts'] as $text ) {
		$out .= '<h2>' . esc_html( $text['title'] ) . '</h2>' . $text['html'] . $text['lists'];
		$out .= '' !== $text['gold'] ? '<p>' . esc_html( $text['gold'] ) . '</p>' : '';
		$out .= '' !== $text['button'] ? '<p><a href="' . esc_url( eob_quote_url( true ) ) . '">' . esc_html( $text['button'] ) . '</a></p>' : '';
		$out .= $imgs( $text['images'] ?? array() );
	}
	foreach ( $layout['extra'] as $block ) {
		$out .= ( '' !== $block['title'] ? '<h2>' . esc_html( $block['title'] ) . '</h2>' : '' ) . ( '' !== $block['sub'] ? '<p>' . esc_html( $block['sub'] ) . '</p>' : '' ) . $block['html'] . $imgs( $block['images'] );
	}
	if ( $layout['payment'] ) {
		$out .= '<h2>' . esc_html( $layout['payment']['title'] ) . '</h2>' . ( '' !== $layout['payment']['intro'] ? '<p>' . $layout['payment']['intro'] . '</p>' : '' );
		foreach ( $layout['payment']['items'] as $item ) {
			$out .= ( '' !== $item['title'] ? '<h3>' . esc_html( $item['title'] ) . '</h3>' : '' ) . '<p>' . $item['html'] . '</p>';
		}
		$out .= $imgs( $layout['payment']['images'] ?? array() );
	}
	return eob_fix_html_urls( $out );
}

/**
 * Is this an admin's preview of a converted layout (?eob_preview=<nonce>,
 * the link of Tools → EOB tools)? Nothing is saved; only that user sees it.
 *
 * @return bool
 */
function eob_is_layout_preview() {
	static $ok = null;
	if ( null === $ok ) {
		$nonce = isset( $_GET['eob_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['eob_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ok    = '' !== $nonce && current_user_can( 'edit_pages' ) && wp_verify_nonce( $nonce, 'eob_preview_' . (int) get_queried_object_id() );
	}
	return $ok;
}

add_action(
	'template_redirect',
	static function () {
		if ( eob_is_layout_preview() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // Breeze and other page caches.
			}
			nocache_headers();
		}
	}
);

add_filter( 'the_content', 'eob_preview_content', 1 );
/**
 * Admin preview of a standard page or post (the "Preview on the site" link
 * of Tools → EOB tools): its text as the converter would write it, made
 * from the Elementor data. Nothing is saved.
 *
 * @param string $content Content.
 * @return string
 */
function eob_preview_content( $content ) {
	if ( ! eob_is_layout_preview() || ! in_the_loop() || ! is_main_query() || is_front_page() || (int) get_the_ID() !== (int) get_queried_object_id() ) {
		return $content;
	}
	$read = eob_el_read( (int) get_the_ID() );
	return '<p class="preview-note">' . esc_html__( 'Preview of the converted page (made from the Elementor data, nothing saved yet). Only you see this.', 'eob' ) . "</p>\n" . eob_items_html( $read['items'] );
}

/**
 * The saved layout of a page, or null.
 *
 * @param int $post_id Page ID.
 * @return array|null
 */
function eob_saved_layout( $post_id ) {
	$layout = get_post_meta( $post_id, EOB_LAYOUT_META, true );
	return is_array( $layout ) && ! empty( $layout['type'] ) ? $layout : null;
}
