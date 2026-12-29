<?php
/**
 * Sub-pages of Events and Services (v0.10.0): "Option 5: Dark luxe bands"
 * of design-reference/category/EOB-sub-pages-7-options.html (the other
 * options not used). One shared layout for both menus.
 *
 * Which pages: the sub-pages of the Events and Services menu items
 * (eob_subpage_parent()). The hidden pages, Home, Contact, Blog, About and
 * the category pages are not in those sub-menus, so they never get it.
 *
 * How (same engine as the category pages, inc/category-text.php): at
 * display time the page text (the converted HTML) is cut into its
 * top-level pieces EXACTLY as they are and each piece is placed in the
 * layout, once. The page text in the database never changes; a re-convert
 * keeps the layout (the converter also sets the "Sub-page" template). If
 * the text does not have the expected shape (no section found, e.g. not
 * converted yet), the page is shown as before (title + text), and editors
 * see the reason in a small note.
 *
 * The parts (eob_subpage_map()), top to bottom:
 * 1. Black top, centred: breadcrumb Home / Events|Services / title (gold
 *    links), the page title as the only H1, the first 2 short lines of the
 *    text (the old H1, now an H2 → gold; the tagline), 2 buttons (a copy
 *    of the "Contact us now" button and of the "Free quote" button, same
 *    links; no "Free quote" on the page → the theme's Free quote link),
 *    then the video block ("Check our …" heading, the video(s) big and
 *    centred, the review card).
 * 2. Ivory, centred: the "Let us organize / arrange your …:" heading + its
 *    "Contact us now" button.
 * 3. The sections as full-width bands, taking turns: ivory with the photo
 *    left, black with the photo right (gold heading). No photo = a
 *    full-width text band; several photos = the first in the band, the
 *    others in a small row under the text. Phones: photo on top (240px).
 *    Dash lines become real lists; videos inside a section stay in it.
 * 4. The dark "Let us take care of your next epic event!" band with its
 *    "Free quote" button (the CTA band of the category pages).
 * 5. The rest, in order: "We bring your event ideas to life" + the logo
 *    card, extra texts and buttons.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Page template of the sub-pages (set by the converter; page.php shows them the same way). */
define( 'EOB_SUBPAGE_TEMPLATE', 'templates/template-subpage.php' );

/**
 * The category pages whose sub-pages get this layout.
 *
 * @return string[]
 */
function eob_subpage_parent_slugs() {
	return (array) apply_filters( 'eob_subpage_parent_slugs', array( 'bangkok-event-planner', 'event-services' ) );
}

/**
 * The Events / Services page whose menu lists this page, or null.
 *
 * @param WP_Post|int $post Page.
 * @return WP_Post|null
 */
function eob_subpage_parent( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type ) {
		return null;
	}
	foreach ( eob_subpage_parent_slugs() as $slug ) {
		$page = eob_page_by_slug( $slug );
		$item = $page ? eob_category_menu_item( $page->ID ) : null;
		if ( $item && in_array( (int) $post->ID, array_map( 'intval', wp_list_pluck( $item['children'], 'id' ) ), true ) ) {
			return $page;
		}
	}
	return null;
}

/**
 * Every sub-page (for the tools): page => its Events / Services page.
 *
 * @return WP_Post[]
 */
function eob_subpages() {
	$out = array();
	foreach ( eob_subpage_parent_slugs() as $slug ) {
		$page = eob_page_by_slug( $slug );
		$item = $page ? eob_category_menu_item( $page->ID ) : null;
		foreach ( $item ? $item['children'] : array() as $child ) {
			$sub = $child['id'] ? get_post( $child['id'] ) : null;
			if ( $sub && 'page' === $sub->post_type ) {
				$out[ $sub->ID ] = $sub;
			}
		}
	}
	return array_values( $out );
}

/**
 * Is this piece a short line (for the top: the old H1, the tagline)?
 *
 * @param array $n Piece.
 * @return bool
 */
function eob_subpage_is_short( $n ) {
	return (bool) preg_match( '/^(?:h[1-6]|p)$/', $n['tag'] )
		&& ! eob_ctext_is( $n, 'button' )
		&& ! preg_match( '#<(?:a|img|figure|iframe)\b#i', $n['html'] )
		&& '' !== $n['text'] && mb_strlen( $n['text'] ) <= 90;
}

/**
 * Maps a sub-page's text to the layout parts.
 *
 * @param string $html Page text (after the_content).
 * @param string $why  Set to the reason when null is returned.
 * @return array|null lead, video, organize, bands, cta, end; null = not the expected shape.
 */
function eob_subpage_map( $html, &$why = '' ) {
	$nodes = eob_ctext_nodes( $html );
	if ( ! $nodes ) {
		$why = 'the page text is empty';
		return null;
	}
	// The top: the first 2 pieces when both are short lines.
	$lead = array();
	if ( count( $nodes ) > 2 && eob_subpage_is_short( $nodes[0] ) && eob_subpage_is_short( $nodes[1] ) ) {
		$lead = array_splice( $nodes, 0, 2 );
	}
	// Blocks: heading(s) + what follows. A heading with nothing after it
	// (e.g. "Why Choose Us…" then "1. Years…") joins the next block.
	$blocks  = array();
	$pending = array();
	$current = null;
	foreach ( $nodes as $n ) {
		if ( eob_ctext_is( $n, 'heading' ) ) {
			if ( null !== $current ) {
				$blocks[] = $current;
			}
			$current = null;
			$pending[] = $n;
			continue;
		}
		if ( null === $current ) {
			$current = array(
				'heads' => $pending,
				'nodes' => array(),
			);
			$pending = array();
		}
		$current['nodes'][] = $n;
	}
	if ( null !== $current ) {
		$blocks[] = $current;
	}
	if ( $pending ) {
		$blocks[] = array(
			'heads' => $pending,
			'nodes' => array(),
		);
	}

	$map = array(
		'lead'     => $lead,
		'video'    => null,
		'organize' => null,
		'bands'    => array(),
		'cta'      => null,
		'end'      => array(),
	);
	foreach ( $blocks as $b ) {
		$k = array( 'button' => 0, 'video' => 0, 'reviews' => 0, 'logo' => 0, 'photo' => 0, 'text' => 0 );
		$free = false;
		foreach ( $b['nodes'] as $n ) {
			foreach ( array( 'button', 'video', 'reviews', 'logo', 'photo' ) as $what ) {
				if ( eob_ctext_is( $n, $what ) ) {
					++$k[ $what ];
					continue 2;
				}
			}
			if ( '' !== $n['text'] ) {
				++$k['text'];
			}
		}
		foreach ( $b['nodes'] as $n ) {
			$free = $free || ( eob_ctext_is( $n, 'button' ) && preg_match( '/free\s*quote/i', $n['text'] ) );
		}
		$title   = $b['heads'] ? $b['heads'][0]['text'] : '';
		$buttons = $b['nodes'] && $k['button'] === count( $b['nodes'] );
		if ( null === $map['video'] && ( $k['video'] || $k['reviews'] ) && ! $k['text'] && ! $k['photo'] && ! $k['button'] ) {
			$map['video'] = $b;
		} elseif ( $buttons && $free && null === $map['cta'] ) {
			$map['cta'] = $b;
		} elseif ( $buttons && null === $map['organize'] && ! $map['bands'] && ! preg_match( '/^we bring your event ideas/i', $title ) ) {
			$map['organize'] = $b;
		} elseif ( $k['logo'] || preg_match( '/^we bring your event ideas/i', $title ) || ! ( $k['text'] || $k['photo'] ) ) {
			$map['end'][] = $b;
		} else {
			$map['bands'][] = $b;
		}
	}
	if ( ! $map['bands'] ) {
		$tags = array_count_values( wp_list_pluck( $nodes, 'tag' ) );
		$list = array();
		foreach ( $tags as $tag => $n ) {
			$list[] = $tag . ' ×' . $n;
		}
		$why = 'no section found (a heading followed by text or a photo). Pieces of the text: ' . implode( ', ', $list );
		return null;
	}
	return $map;
}

/**
 * A photo of the page text as the same Media Library image (by its
 * wp-image-ID): <picture> with the WebP copies when made, lazy. Without an
 * ID: the original <figure> as it is.
 *
 * @param string $figure The <figure>.
 * @param string $class  CSS class of the wrapper.
 * @param string $sizes  The sizes attribute.
 * @return string
 */
function eob_subpage_photo( $figure, $class, $sizes ) {
	$id  = preg_match( '/wp-image-(\d+)/', $figure, $m ) ? (int) $m[1] : 0;
	$alt = preg_match( '/\balt="([^"]*)"/', $figure, $a ) ? html_entity_decode( $a[1], ENT_QUOTES, 'UTF-8' ) : '';
	$img = $id ? eob_category_img( $id, $alt, 'large', $sizes ) : '';
	return '' !== $img
		? '<figure class="' . esc_attr( $class ) . '">' . $img . '</figure>'
		: '<div class="' . esc_attr( $class ) . ' sp-photo--raw">' . $figure . '</div>';
}

/**
 * The category pages whose sub-pages show the review as the dark glass card
 * (v0.13.0, "Option 3: Review overlapping the video" of design-reference/
 * category/EOB-events-review-6-options.html). Events only for now (client
 * decides about Services).
 *
 * @return string[]
 */
function eob_review_overlap_parents() {
	return (array) apply_filters( 'eob_review_overlap_parents', array( 'bangkok-event-planner' ) );
}

/**
 * The review(s) of the page text as the dark glass card: reviewer photo
 * (round, gold border) left; name + 5 gold stars on one line, the review
 * text under it (3 lines, then "Read more" — main.js). Several reviews: one
 * at a time with ‹ › and dots. With a video the card overlaps the video's
 * bottom (CSS, never the play button); without, it is centred under the
 * heading. Every word, name and photo of the old review card is kept (taken
 * from it as it is); the stars are the same 5 as before. '' = the review
 * card could not be read (the caller then prints the old card).
 *
 * @param string $html      The review card(s) (eob_review_html() markup).
 * @param bool   $has_video The block has a video.
 * @return string
 */
function eob_review_overlap_html( $html, $has_video ) {
	if ( ! preg_match_all( '#<figure class="review">(.*?)</figure>#s', $html, $m ) ) {
		return '';
	}
	$slides = array();
	foreach ( $m[1] as $n => $inner ) {
		if ( ! preg_match( '#<blockquote class="review__text">(.*?)</blockquote>#s', $inner, $text ) ) {
			return '';
		}
		$name  = preg_match( '#<span class="review__name">(.*?)</span>#s', $inner, $nm ) ? $nm[1] : '';
		$photo = preg_match( '#<img\b[^>]*>#i', $inner, $im ) ? $im[0] : '';
		if ( '' !== $photo ) {
			$photo = preg_match( '/\bclass="/', $photo ) ? preg_replace( '/\bclass="[^"]*"/', 'class="rv__av"', $photo, 1 ) : str_replace( '<img', '<img class="rv__av"', $photo );
		}
		$slides[] = '<figure class="rv__slide">' // main.js shows one at a time; without JS every review shows.
			. $photo
			. '<div class="rv__body">'
			. '<div class="rv__row">' . ( '' !== $name ? '<span class="rv__name">' . $name . '</span>' : '' ) . '<span class="rv__stars" aria-hidden="true">★★★★★</span></div>'
			. '<blockquote class="rv__text">' . $text[1] . '</blockquote>'
			. '<button type="button" class="rv__more" aria-expanded="false" hidden>' . esc_html__( 'Read more', 'eob' ) . '</button>'
			. '</div></figure>';
	}
	$nav = '';
	if ( count( $slides ) > 1 ) {
		$dots = '';
		foreach ( $slides as $n => $slide ) {
			/* translators: %d: review number. */
			$dots .= '<button type="button" class="rv__dot" data-rv-dot="' . (int) $n . '" aria-label="' . esc_attr( sprintf( __( 'Review %d', 'eob' ), $n + 1 ) ) . '"' . ( $n ? '' : ' aria-current="true"' ) . '></button>';
		}
		$nav = '<div class="rv__nav js-only">'
			. '<button type="button" class="rv__arrow" data-rv-prev aria-label="' . esc_attr__( 'Previous review', 'eob' ) . '">‹</button>'
			. '<span class="rv__dots">' . $dots . '</span>'
			. '<button type="button" class="rv__arrow" data-rv-next aria-label="' . esc_attr__( 'Next review', 'eob' ) . '">›</button>'
			. '</div>';
	}
	return '<div class="rv ' . ( $has_video ? 'rv--over' : 'rv--alone' ) . '" data-rv><div class="rv__card">' . implode( '', $slides ) . $nav . '</div></div>';
}

/**
 * The first "link-button" of a block (for the copies in the top), or ''.
 *
 * @param array|null $b Block.
 * @return string
 */
function eob_subpage_first_button( $b ) {
	foreach ( $b ? $b['nodes'] : array() as $n ) {
		if ( eob_ctext_is( $n, 'button' ) ) {
			return $n['html'];
		}
	}
	return '';
}

/**
 * Prints a sub-page (inside the loop). Not the expected shape: the page
 * as before (title + text) and, for editors, the reason.
 */
function eob_subpage_render() {
	$id     = get_the_ID();
	$parent = eob_subpage_parent( $id );
	$html   = (string) apply_filters( 'the_content', get_the_content() );
	$why    = '';
	$map    = eob_subpage_map( $html, $why );
	if ( ! $map ) {
		echo "\n<!-- eob-subpage: plain text shown: " . esc_html( str_replace( '--', '-', $why ) ) . " -->\n";
		?>
		<article <?php post_class( 'container page-body' ); ?>>
			<h1 class="page-title"><?php echo esc_html( eob_title() ); ?></h1>
			<?php if ( current_user_can( 'edit_pages' ) ) : ?>
				<p class="preview-note"><?php echo esc_html( 'EOB theme (only editors see this): the sub-page layout is not used on this page because ' . $why . '. Send this line to the developer.' ); ?></p>
			<?php endif; ?>
			<div class="prose"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?></div>
		</article>
		<?php
		return;
	}
	$heads = static function ( $b ) {
		return $b ? implode( "\n", wp_list_pluck( $b['heads'], 'html' ) ) : '';
	};
	$join  = static function ( $nodes ) {
		return implode( "\n", wp_list_pluck( $nodes, 'html' ) );
	};
	// v0.19.3: the first heading of the top text (the gold H2 under the H1, often
	// the old Elementor title, e.g. "shows for your event") shows with a capital
	// first letter. Display only: the page text in the database is unchanged.
	foreach ( (array) $map['lead'] as $i => $n ) {
		if ( preg_match( '/^h[1-6]$/', $n['tag'] ) ) {
			$map['lead'][ $i ]['html'] = (string) preg_replace_callback(
				'#^(<h[1-6]\b[^>]*>)(.*)$#is',
				static function ( $m ) {
					return $m[1] . eob_ucfirst( $m[2] );
				},
				$n['html']
			);
			break;
		}
	}
	$item     = $parent ? eob_category_menu_item( $parent->ID ) : null;
	$more_ids = array(); // The top videos after the first one ("More videos").
	$wine     = eob_subpage_first_button( $map['organize'] );
	$gold  = eob_subpage_first_button( $map['cta'] );
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	?>
	<div class="sp">
		<section class="sp-top">
			<div class="wrap sp-top__in">
				<nav class="crumbs sp-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a>
					<?php if ( $parent ) : ?>
						<span aria-hidden="true">/</span> <a href="<?php echo esc_url( get_permalink( $parent ) ); ?>"><?php echo esc_html( $item ? eob_ucfirst( $item['label'] ) : eob_title( $parent ) ); ?></a>
					<?php endif; ?>
					<span aria-hidden="true">/</span> <span aria-current="page"><?php echo esc_html( eob_title() ); ?></span>
				</nav>
				<h1 class="sp-title"><?php echo esc_html( eob_title() ); ?></h1>
				<?php if ( $map['lead'] ) : ?>
					<div class="sp-lead"><?php echo $join( $map['lead'] ); ?></div>
				<?php endif; ?>
				<div class="sp-btns" data-eob-location="subpage_top">
					<?php if ( '' !== $wine ) : ?>
						<div class="sp-btn sp-btn--wine"><?php echo $wine; ?></div>
					<?php endif; ?>
					<div class="sp-btn sp-btn--gold">
						<?php
						if ( '' !== $gold ) {
							echo $gold;
						} else {
							echo '<p class="link-button">';
							eob_quote_link( 'subpage_top', '' ); // The page has no "Free quote": the theme's (contact page).
							echo '</p>';
						}
						?>
					</div>
				</div>
				<?php if ( $map['video'] ) : ?>
					<?php
					$vids = '';
					$revs = '';
					$seen = false;
					foreach ( $map['video']['nodes'] as $n ) {
						if ( eob_ctext_is( $n, 'reviews' ) ) {
							$revs .= eob_ctext_reviews( $n['html'] );
						} elseif ( eob_ctext_is( $n, 'video' ) && $seen ) {
							// v0.15.0: only the FIRST video stays at the top; the others go
							// to "More videos" (same videos, same links), before the Free quote band.
							$more_ids = array_merge( $more_ids, eob_vgallery_ids( $n['html'] ) );
						} else {
							$seen  = $seen || eob_ctext_is( $n, 'video' );
							$vids .= $n['html'];
						}
					}
					?>
					<div class="sp-vid"><?php echo $heads( $map['video'] ) . $vids; ?></div>
					<?php
					$rv = '' !== $revs && $parent && in_array( $parent->post_name, eob_review_overlap_parents(), true ) ? eob_review_overlap_html( $revs, '' !== trim( $vids ) ) : '';
					?>
					<?php if ( '' !== $rv ) : ?>
						<?php echo $rv; // Events sub-pages: the review as a dark glass card over the bottom of the video (v0.13.0). ?>
					<?php elseif ( '' !== $revs ) : ?>
						<div class="sp-rev"><?php echo $revs; ?></div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( $map['organize'] ) : ?>
			<section class="wrap sp-org"><?php echo $heads( $map['organize'] ) . $join( $map['organize']['nodes'] ); ?></section>
		<?php endif; ?>

		<div class="sp-bands">
			<?php foreach ( $map['bands'] as $i => $b ) : ?>
				<?php
				$photos = array();
				$rest   = array();
				foreach ( $b['nodes'] as $n ) {
					if ( eob_ctext_is( $n, 'photo' ) ) {
						$photos[] = $n['html'];
					} else {
						$rest[] = $n;
					}
				}
				$dark  = 1 === $i % 2;
				$first = array_shift( $photos );
				?>
				<section class="sp-band<?php echo $dark ? ' sp-band--dark' : ''; ?><?php echo null === $first ? ' sp-band--text' : ''; ?>">
					<?php if ( null !== $first ) : ?>
						<?php echo eob_subpage_photo( $first, 'sp-band__img', '(max-width: 900px) 100vw, 50vw' ); ?>
					<?php endif; ?>
					<div class="sp-band__txt">
						<div class="sp-band__in">
							<?php echo $heads( $b ); ?>
							<div class="sp-band__body"><?php echo eob_ctext_text( $rest ); ?></div>
							<?php if ( $photos ) : ?>
								<div class="sp-more">
									<?php
									foreach ( $photos as $p ) {
										echo eob_subpage_photo( $p, 'sp-more__img', '(max-width: 900px) 30vw, 180px' );
									}
									?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</section>
			<?php endforeach; ?>
		</div>

		<?php
		echo eob_more_videos_html( $id, $more_ids, $map['video'] ? $map['video']['heads'] : array() ); // v0.15.0: '' when there is none.
		?>

		<?php if ( $map['cta'] ) : ?>
			<div class="ev-cta" data-eob-location="subpage_cta">
				<div class="wrap ev-cta__in"><?php echo $heads( $map['cta'] ) . $join( $map['cta']['nodes'] ); ?></div>
			</div>
		<?php endif; ?>

		<?php foreach ( $map['end'] as $b ) : ?>
			<?php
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
			<?php if ( '' !== $logo ) : ?>
				<div class="wrap ev-bot sp-end">
					<div class="ev-sign"><?php echo $logo; ?><div class="ev-sign__txt"><?php echo $heads( $b ) . $rest; ?></div></div>
				</div>
			<?php else : ?>
				<div class="wrap ev-bot sp-end"><div class="prose sp-end__txt"><?php echo $heads( $b ) . $rest; ?></div></div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
	if ( $more_ids ) {
		eob_vgallery_modal(); // The pop-up player of the "More videos" cards.
	}
	// phpcs:enable
}

/** Page meta: the heading of the "More videos" section (box "More videos"; empty = the default). */
define( 'EOB_MORE_VIDEOS_HEADING_META', '_eob_more_videos_heading' );

/**
 * The topic of a sub-page's video heading: "Check our team building events"
 * → "team building events" ('' when the heading has another form).
 *
 * @param string $heading Video heading (plain text).
 * @return string
 */
function eob_more_videos_topic( $heading ) {
	return preg_match( '/^check\s+(?:out\s+)?our\s+(.+?)\s*[:.!]?$/iu', trim( (string) $heading ), $m ) ? $m[1] : '';
}

/**
 * The default heading of "More videos": "More of our [topic]" (e.g. "More
 * of our team building events"); else "More of our [page title] events".
 *
 * @param int    $page_id Page ID.
 * @param string $heading The page's video heading (plain text).
 * @return string
 */
function eob_more_videos_default_heading( $page_id, $heading ) {
	$topic = eob_more_videos_topic( $heading );
	/* translators: %s: topic, e.g. "team building events". */
	return sprintf( __( 'More of our %s', 'eob' ), '' !== $topic ? $topic : mb_strtolower( get_the_title( $page_id ) ) . ' ' . __( 'events', 'eob' ) );
}

/**
 * The page "See all our videos ▸" opens: the matching Video gallery page of
 * the sub-page (the client's OK, 13 Nov 2026: Team building event → Team Building
 * videos), else the Video gallery page itself.
 *
 * @param int $page_id Sub-page ID.
 * @return WP_Post|null
 */
function eob_more_videos_gallery( $page_id ) {
	$match = (array) apply_filters(
		'eob_more_videos_links',
		array(
			'team-building-event' => 'team-building-thailand', // Sub-page slug => video gallery page slug.
		)
	);
	$slug  = (string) get_post_field( 'post_name', $page_id );
	$page  = isset( $match[ $slug ] ) ? eob_page_by_slug( $match[ $slug ] ) : null;
	return $page ? $page : eob_page_by_slug( eob_vgallery_parent_slug() );
}

/**
 * "More videos" (v0.15.0, "Option 1: White cards (ivory)" of design-
 * reference/category/EOB-extra-videos-5-options.html): the top videos
 * after the first one, as the white video cards of the video gallery (same
 * links, same pop-up player), in a cream band before the Free quote band:
 * gold "Videos" label, the heading (H2; box "More videos" of the page, else
 * the default), 3 / 2 / 1 cards per row, the gold "See all our videos ▸"
 * link to the Video gallery page. Hidden videos (box "Videos") are left out.
 * '' when no video is left.
 *
 * @param int     $page_id Page ID.
 * @param array   $ids     YouTube IDs (the top videos after the first one).
 * @param array[] $heads   The headings of the page's video block.
 * @return string
 */
function eob_more_videos_html( $page_id, $ids, $heads ) {
	$ids = array_values( array_diff( array_unique( (array) $ids ), eob_vgallery_hidden( $page_id ) ) );
	if ( ! $ids ) {
		return '';
	}
	$vhead   = $heads ? (string) $heads[0]['text'] : '';
	$heading = trim( (string) get_post_meta( $page_id, EOB_MORE_VIDEOS_HEADING_META, true ) );
	$heading = '' !== $heading ? $heading : eob_more_videos_default_heading( $page_id, $vhead );
	// Gold label of the cards: the short name of the video group ("Team building").
	$tag = eob_vgallery_label( $vhead );
	if ( $tag === $vhead ) {
		$topic = preg_replace( '/\s+(?:events?|videos?)$/iu', '', eob_more_videos_topic( $vhead ) );
		$tag   = '' !== $topic ? mb_strtoupper( mb_substr( $topic, 0, 1 ) ) . mb_substr( $topic, 1 ) : '';
	}
	$titles  = eob_vgallery_titles( $page_id, $ids );
	$gallery = eob_more_videos_gallery( $page_id );
	$cards   = '';
	foreach ( $ids as $n => $vid ) {
		$cards .= eob_vgallery_card( $vid, $titles[ $vid ] ?? '', $tag, $n + 2 ); // Video 1 is the one at the top.
	}
	return '<section class="vm" data-eob-location="more_videos"><div class="wrap vm__in">'
		. '<p class="vm__eb">' . esc_html__( 'Videos', 'eob' ) . '</p>'
		. '<h2 class="vm__h">' . esc_html( $heading ) . '</h2>'
		. '<ul class="vg-grid vm__grid" role="list">' . $cards . '</ul>'
		. ( $gallery ? '<p class="vm__all"><a class="vm__btn" href="' . esc_url( get_permalink( $gallery ) ) . '">' . esc_html__( 'See all our videos', 'eob' ) . ' ▸</a></p>' : '' )
		. '</div></section>';
}

/* Box "More videos" (heading) in the page editor of the sub-pages ------- */

add_action(
	'add_meta_boxes_page',
	static function ( $post ) {
		if ( eob_subpage_parent( $post ) ) {
			add_meta_box( 'eob-more-videos', __( 'More videos (section heading)', 'eob' ), 'eob_more_videos_box', 'page', 'side', 'default' );
		}
	}
);

/**
 * The box: the heading of the "More videos" section (shown only when the
 * page has more than one video at the top).
 *
 * @param WP_Post $post Page.
 */
function eob_more_videos_box( $post ) {
	$value = (string) get_post_meta( $post->ID, EOB_MORE_VIDEOS_HEADING_META, true );
	$vhead = '';
	if ( preg_match( '#<h[2-4][^>]*>\s*(check\s+(?:out\s+)?our\b[^<]*)</h[2-4]>#i', (string) $post->post_content, $m ) ) {
		$vhead = html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' );
	}
	wp_nonce_field( 'eob_more_videos_box', 'eob_more_videos_nonce' );
	?>
	<p><?php esc_html_e( 'When this page has more than one video at the top, the others are shown in a "More videos" section before the Free quote band. Its heading:', 'eob' ); ?></p>
	<input type="text" class="widefat" name="eob_more_videos_heading" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( eob_more_videos_default_heading( $post->ID, $vhead ) ); ?>">
	<p class="description"><?php esc_html_e( 'Empty = the grey text. The video titles and "Hide" are in the "Videos" box.', 'eob' ); ?></p>
	<?php
}

add_action(
	'save_post_page',
	static function ( $post_id ) {
		if ( ! isset( $_POST['eob_more_videos_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eob_more_videos_nonce'] ) ), 'eob_more_videos_box' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$value = isset( $_POST['eob_more_videos_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['eob_more_videos_heading'] ) ) : '';
		if ( '' !== $value ) {
			update_post_meta( $post_id, EOB_MORE_VIDEOS_HEADING_META, $value );
		} else {
			delete_post_meta( $post_id, EOB_MORE_VIDEOS_HEADING_META );
		}
	}
);
