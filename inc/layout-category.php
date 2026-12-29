<?php
/**
 * Category pages (v0.7.0): "Option 5: Ivory editorial" of
 * design-reference/category/EOB-category-page-5-options.html, like the BTH
 * category page (template-category.php of bth-theme).
 *
 * Which pages: eob_category_slugs() (for now only Events,
 * /bangkok-event-planner/; client approves each other page first).
 *
 * The page, top to bottom (eob_category_render()):
 * 1. Ivory top, centred: breadcrumb (Home / the menu label), the page title
 *    as the only H1, the intro line = the first 2 short lines of the old page
 *    text ("Bangkok event planner · Let us bring your event ideas to life!",
 *    taken out of the text below so they are not shown twice), 3 white pills.
 * 2. Filter buttons All / Corporate / Parties / Transport (buttons with
 *    aria-pressed; JS only, so without JS every card shows).
 * 3. One card per sub-page of the page's menu item (same URLs as the menu):
 *    number on a thin gold line, photo (4:3, zooms on hover), sub-page
 *    title, 1 short line, "Discover →". The whole card is one link.
 * 4. ALL the page text, word for word (headings, texts, links, buttons).
 *
 * Card data (eob_category_cards()), editable per sub-page in the "Category
 * card" box of the page editor (inc/category-admin.php):
 * - short line: meta _eob_card_tagline, else the line of the design
 *   (eob_category_default_taglines()), else the sub-page's first sentence;
 * - group: meta _eob_card_group, else eob_category_default_groups(); the
 *   buttons of each category page: eob_category_groups( $page ) (Events:
 *   Corporate / Parties / Transport; Services: Entertainment / Production /
 *   Logistics & planning; Video gallery: Corporate / Parties);
 * - photo: the sub-page's featured image, else its first photo (not the
 *   old logo, not a review avatar). WebP when made by Tools → EOB tools →
 *   "5. Card photos → WebP" (meta _eob_card_webp), else the original file.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Page template of the category pages. */
define( 'EOB_CATEGORY_TEMPLATE', 'templates/template-category.php' );

/** Sub-page meta: the card's short line. */
define( 'EOB_CARD_TAGLINE_META', '_eob_card_tagline' );

/** Sub-page meta: the card's filter group (key of eob_category_groups() of its category page). */
define( 'EOB_CARD_GROUP_META', '_eob_card_group' );

/** Attachment meta: WebP copies made for the cards (width => file name, same folder). */
define( 'EOB_CARD_WEBP_META', '_eob_card_webp' );

/**
 * Slugs of the pages shown as category pages: Events, Services, Video
 * gallery (the client's OK, 12 Nov 2026). Other pages only after the client's OK.
 *
 * @return string[]
 */
function eob_category_slugs() {
	return (array) apply_filters( 'eob_category_slugs', array( 'bangkok-event-planner', 'event-services', 'event-planner-bangkok' ) );
}

/**
 * Is this page a category page (by slug, or by its page template)?
 *
 * @param WP_Post|int $post Page.
 * @return bool
 */
function eob_page_is_category( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type ) {
		return false;
	}
	return in_array( $post->post_name, eob_category_slugs(), true ) || EOB_CATEGORY_TEMPLATE === get_page_template_slug( $post );
}

/**
 * The filter groups of a category page, in their order: key => button
 * label (the client's OK, 12 Nov 2026). Each category page has its own list.
 *
 * @param WP_Post|int $page Category page (0 = the Events list).
 * @return array<string,string>
 */
function eob_category_groups( $page = 0 ) {
	$page = $page ? get_post( $page ) : null;
	switch ( $page ? $page->post_name : '' ) {
		case 'event-services':
			return array(
				'ent'  => __( 'Entertainment', 'eob' ),
				'prod' => __( 'Production', 'eob' ),
				'logi' => __( 'Logistics & planning', 'eob' ),
			);
		case 'event-planner-bangkok': // Video gallery: like Events, no Transport button.
			return array(
				'corp'  => __( 'Corporate', 'eob' ),
				'party' => __( 'Parties', 'eob' ),
			);
	}
	return array(
		'corp'  => __( 'Corporate', 'eob' ),
		'party' => __( 'Parties', 'eob' ),
		'trans' => __( 'Transport', 'eob' ),
	);
}

/**
 * Default group of each sub-page (by slug; the slugs of the 3 category
 * pages are all different).
 *
 * @return array<string,string>
 */
function eob_category_default_groups() {
	return array(
		// Events.
		'corporate-event'                  => 'corp',
		'team-building-event'              => 'corp',
		'treasure-hunts'                   => 'corp',
		'birthday-party'                   => 'party',
		'bachelor-party'                   => 'party',
		'bachelorette-party'               => 'party',
		'boat-party'                       => 'party',
		'party-bus'                        => 'trans',
		'party-vehicles'                   => 'trans',
		// Services.
		'event-performers'                 => 'ent',
		'event-animations'                 => 'ent',
		'event-mc-and-speaker'             => 'ent',
		'shows-for-your-event'             => 'ent',
		'dj-for-your-event'                => 'ent',
		'virtual-reality-event'            => 'ent',
		'lighting-system-rental'           => 'prod',
		'sound-system-rental'              => 'prod',
		'event-stages-and-backdrops'       => 'prod',
		'event-photographer-and-cameraman' => 'prod',
		'party-transportation'             => 'logi',
		'event-accommodation'              => 'logi',
		'event-private-security'           => 'logi',
		'wedding-planner-2'                => 'logi',
		// Video gallery.
		'team-building-thailand'           => 'corp',
		'amazing-race-bangkok'             => 'corp',
		'promotional-events'               => 'corp',
		'bachelor-party-bangkok'           => 'party',
		'bachelorette-party-bangkok'       => 'party',
		'boat-party-thailand'              => 'party',
		'birthday-party-planner'           => 'party',
		'party-transportations'            => 'party',
	);
}

/**
 * The category page whose cards include this sub-page, or null.
 *
 * @param int $sub_id Sub-page ID.
 * @return WP_Post|null
 */
function eob_category_parent_page( $sub_id ) {
	foreach ( eob_category_slugs() as $slug ) {
		$page = eob_page_by_slug( $slug );
		$item = $page ? eob_category_menu_item( $page->ID ) : null;
		if ( $item && in_array( (int) $sub_id, array_map( 'intval', wp_list_pluck( $item['children'], 'id' ) ), true ) ) {
			return $page;
		}
	}
	return null;
}

/**
 * Default short line of each card (by slug): the lines of the approved design.
 *
 * @return array<string,string>
 */
function eob_category_default_taglines() {
	return array(
		'corporate-event'     => 'Turnkey solution for your corporate event organization.',
		'team-building-event' => 'Reward your employees and build a strong team',
		'treasure-hunts'      => 'Discover local life through a giant treasure hunt',
		'birthday-party'      => 'Bring your birthday party to the next level',
		'bachelor-party'      => 'Your epic bachelor party in Thailand!',
		'bachelorette-party'  => 'Your epic bachelorette party in Thailand!',
		'boat-party'          => 'Specialized in boat parties and boat event',
		'party-bus'           => 'The one and only party bus in Thailand!',
		'party-vehicles'      => 'Looking for the most VIP and fun vehicles?',
	);
}

/**
 * The 3 pills of the top.
 *
 * @return string[]
 */
function eob_category_pills() {
	return array(
		__( 'Bangkok & all of Thailand', 'eob' ),
		__( 'Private events only', 'eob' ),
		__( 'Free quote & personalized program', 'eob' ),
	);
}

/**
 * The menu item of a page (any level), or null.
 *
 * @param int     $page_id Page ID.
 * @param array[] $tree    Menu tree (default: the header menu).
 * @return array|null
 */
function eob_category_menu_item( $page_id, $tree = null ) {
	foreach ( null === $tree ? eob_menu_tree() : $tree as $item ) {
		if ( (int) $item['id'] === (int) $page_id && $item['children'] ) {
			return $item;
		}
		$found = $item['children'] ? eob_category_menu_item( $page_id, $item['children'] ) : null;
		if ( $found ) {
			return $found;
		}
	}
	return null;
}

/**
 * Stock lines repeated on many pages: never used as a card's short line
 * (else most Services / Video cards would show the same line).
 *
 * @return string[] Regex patterns (start of the sentence).
 */
function eob_category_stock_lines() {
	return array(
		'/^let us bring your event ideas to life/i',
		'/^get a free quote for your/i',
		'/^because when it comes to events, a video is/i',
	);
}

/**
 * The first sentence of a page's text (for a card without a short line),
 * skipping the stock lines. '' = none found (the card shows no line).
 *
 * @param WP_Post $post Page.
 * @return string
 */
function eob_category_first_sentence( $post ) {
	$html = (string) $post->post_content;
	$html = preg_replace( '#<h[1-6]\b.*?</h[1-6]>#is', ' ', $html ); // Headings are not sentences.
	$html = preg_replace( '/\[[^\]]+\]/', ' ', $html ); // Shortcodes.
	if ( preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $html, $m ) ) {
		foreach ( $m[1] as $p ) {
			$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $p ), ENT_QUOTES, 'UTF-8' ) ) );
			// Sentence by sentence: a paragraph may start with a stock line.
			foreach ( preg_split( '/(?<=[.!?])\s+/u', $text ) as $sentence ) {
				$stock = false;
				foreach ( eob_category_stock_lines() as $re ) {
					$stock = $stock || preg_match( $re, $sentence );
				}
				if ( ! $stock && str_word_count( $sentence ) >= 6 ) {
					return $sentence;
				}
			}
		}
	}
	return '';
}

/**
 * Is this image a card photo candidate (not the old logo, not a review
 * avatar / screenshot, not tiny)?
 *
 * @param int $id Attachment ID.
 * @return bool
 */
function eob_category_photo_ok( $id ) {
	$file = (string) get_post_meta( $id, '_wp_attached_file', true );
	if ( ! $id || '' === $file || ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	if ( eob_is_old_logo( $file ) || preg_match( '/logo|review|credential|avatar|icon/i', wp_basename( $file ) ) ) {
		return false;
	}
	$meta = wp_get_attachment_metadata( $id );
	return empty( $meta['width'] ) || (int) $meta['width'] >= 300;
}

/**
 * The card photo of a sub-page: its featured image, else its first good
 * photo (page text, else the old Elementor data). Cached per page version.
 *
 * @param WP_Post $post Sub-page.
 * @return int Attachment ID (0 = none).
 */
function eob_category_photo_id( $post ) {
	$thumb = (int) get_post_thumbnail_id( $post );
	if ( $thumb && wp_attachment_is_image( $thumb ) && ! eob_is_old_logo( (string) get_post_meta( $thumb, '_wp_attached_file', true ) ) ) {
		return $thumb;
	}
	$key    = 'eob_card_photo_' . $post->ID;
	$cached = get_transient( $key );
	if ( is_array( $cached ) && ( $cached['v'] ?? '' ) === $post->post_modified_gmt ) {
		return (int) $cached['id'];
	}
	$found = 0;
	if ( preg_match_all( '/wp-image-(\d+)/', (string) $post->post_content, $m ) ) {
		foreach ( $m[1] as $id ) {
			if ( eob_category_photo_ok( (int) $id ) ) {
				$found = (int) $id;
				break;
			}
		}
	}
	if ( ! $found && function_exists( 'eob_el_read' ) && '' !== (string) get_post_meta( $post->ID, '_elementor_data', true ) ) {
		$read = eob_el_read( $post->ID );
		foreach ( $read['items'] as $item ) {
			if ( 'image' === $item['type'] && empty( $item['bg'] ) && ! empty( $item['id'] ) && eob_category_photo_ok( (int) $item['id'] ) ) {
				$found = (int) $item['id'];
				break;
			}
		}
	}
	set_transient(
		$key,
		array(
			'v'  => $post->post_modified_gmt,
			'id' => $found,
		),
		WEEK_IN_SECONDS
	);
	return $found;
}

/**
 * The cards of a category page: the sub-pages of its menu item (else its
 * child pages), sorted by group (Corporate, Parties, Transport, others),
 * menu order inside a group.
 *
 * @param int $page_id Category page ID.
 * @return array[] Each: id, url, title, tagline, group, photo, num.
 */
function eob_category_cards( $page_id ) {
	$item  = eob_category_menu_item( $page_id );
	$links = array();
	if ( $item ) {
		foreach ( $item['children'] as $child ) {
			if ( '' !== $child['url'] ) {
				$links[] = array(
					'id'    => (int) $child['id'],
					'url'   => $child['url'],
					'label' => $child['label'],
				);
			}
		}
	} else {
		$children = get_pages(
			array(
				'parent'       => $page_id,
				'hierarchical' => false, // Else get_pages() keeps only top-level pages.
				'sort_column'  => 'menu_order,post_title',
				'post_status'  => 'publish',
			)
		);
		foreach ( $children as $child ) {
			$links[] = array(
				'id'    => (int) $child->ID,
				'url'   => get_permalink( $child ),
				'label' => eob_title( $child ),
			);
		}
	}

	$groups   = eob_category_groups( $page_id );
	$order    = array_flip( array_keys( $groups ) );
	$defaults = eob_category_default_groups();
	$lines    = eob_category_default_taglines();
	$cards    = array();
	foreach ( $links as $n => $link ) {
		$post    = $link['id'] ? get_post( $link['id'] ) : null;
		$slug    = $post ? $post->post_name : '';
		$group   = $post ? (string) get_post_meta( $post->ID, EOB_CARD_GROUP_META, true ) : '';
		$group   = isset( $groups[ $group ] ) ? $group : ( $defaults[ $slug ] ?? '' );
		$group   = isset( $groups[ $group ] ) ? $group : ''; // Only a group of THIS category page.
		$tagline = $post ? trim( (string) get_post_meta( $post->ID, EOB_CARD_TAGLINE_META, true ) ) : '';
		if ( '' === $tagline ) {
			$tagline = $lines[ $slug ] ?? ( $post ? eob_category_first_sentence( $post ) : '' );
		}
		$cards[] = array(
			'id'      => $post ? (int) $post->ID : 0,
			'url'     => $link['url'],
			'title'   => $post ? eob_title( $post ) : eob_ucfirst( $link['label'] ),
			'tagline' => $tagline,
			'group'   => $group,
			'photo'   => $post ? eob_category_photo_id( $post ) : 0,
			'sort'    => ( isset( $order[ $group ] ) ? $order[ $group ] : count( $order ) ) * 1000 + $n,
		);
	}
	usort(
		$cards,
		static function ( $a, $b ) {
			return $a['sort'] <=> $b['sort'];
		}
	);
	foreach ( $cards as $n => &$card ) {
		$card['num'] = sprintf( '%02d', $n + 1 );
		unset( $card['sort'] );
	}
	unset( $card );
	return $cards;
}

/**
 * The card photo: <picture> with the WebP copies (when made) and the
 * original as the fallback; lazy loaded, 4:3 by CSS.
 *
 * @param int    $id    Attachment ID.
 * @param string $alt   Alt text when the Media Library has none.
 * @param string $size  Image size of the fallback <img>.
 * @param string $sizes The sizes attribute ('' = the card's).
 * @return string
 */
function eob_category_img( $id, $alt, $size = 'medium_large', $sizes = '' ) {
	if ( ! $id ) {
		return '';
	}
	$sizes = '' !== $sizes ? $sizes : '(max-width: 620px) 92vw, (max-width: 960px) 45vw, 380px';
	$attr  = array(
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
	);
	if ( '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
		$attr['alt'] = $alt;
	}
	$img = wp_get_attachment_image( $id, $size, false, $attr );
	if ( '' === $img ) {
		return '';
	}
	$webp  = '';
	$files = get_post_meta( $id, EOB_CARD_WEBP_META, true );
	if ( 'image/webp' !== get_post_mime_type( $id ) && is_array( $files ) && $files ) {
		$base = trailingslashit( dirname( (string) wp_get_attachment_url( $id ) ) );
		$set  = array();
		foreach ( $files as $w => $file ) {
			$set[] = esc_url( $base . rawurlencode( $file ) ) . ' ' . (int) $w . 'w';
		}
		$webp = '<source type="image/webp" srcset="' . esc_attr( implode( ', ', $set ) ) . '" sizes="' . esc_attr( $sizes ) . '">';
	}
	return '<picture>' . $webp . $img . '</picture>';
}

/**
 * Splits the page text: the first 2 short lines (headings or lines of 90
 * characters or less, no link, no image) become the intro line of the top;
 * the rest is shown under the cards. Nothing else is touched.
 *
 * @param string $html Page text (after the_content filters).
 * @return array{lead:string[],rest:string}
 */
function eob_category_split( $html ) {
	$lead = array();
	$rest = (string) $html;
	for ( $i = 0; $i < 2; $i++ ) {
		// A heading or a short line (Services starts with 2 text lines).
		if ( ! preg_match( '#^\s*<(h[1-6]|p)\b[^>]*>(.*?)</\1>\s*#is', $rest, $m ) ) {
			break;
		}
		if ( preg_match( '#<(?:a|img|figure|iframe)\b#i', $m[2] ) ) {
			break;
		}
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' === $text || mb_strlen( $text ) > 90 ) {
			break;
		}
		$lead[] = $text;
		$rest   = substr( $rest, strlen( $m[0] ) );
	}
	return array(
		'lead' => $lead,
		'rest' => $rest,
	);
}

/**
 * Prints a category page (see the file header).
 */
function eob_category_render() {
	$id    = get_the_ID();
	$item  = eob_category_menu_item( $id );
	$cards = eob_category_cards( $id );
	$split = eob_category_split( (string) apply_filters( 'the_content', get_the_content() ) );
	$used  = array_unique( array_filter( wp_list_pluck( $cards, 'group' ) ) );
	$groups = array_intersect_key( eob_category_groups( $id ), array_flip( $used ) );
	?>
	<section class="cat-top">
		<div class="wrap cat-top__in">
			<nav class="crumbs cat-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?php echo esc_html( $item ? eob_ucfirst( $item['label'] ) : eob_title() ); ?></span>
			</nav>
			<h1 class="cat-title"><?php echo esc_html( eob_title() ); ?></h1>
			<?php if ( $split['lead'] ) : ?>
				<p class="cat-lead"><?php echo esc_html( implode( ' · ', $split['lead'] ) ); ?></p>
			<?php endif; ?>
			<ul class="cat-pills" role="list">
				<?php foreach ( eob_category_pills() as $pill ) : ?>
					<li><?php echo esc_html( $pill ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<?php if ( $cards ) : ?>
		<section class="wrap cat-body" aria-label="<?php echo esc_attr( $item ? $item['label'] : get_the_title() ); ?>" data-cat-filter>
			<?php if ( count( $groups ) > 1 ) : ?>
				<div class="cat-chips js-only" role="group" aria-label="<?php esc_attr_e( 'Filter', 'eob' ); ?>">
					<button type="button" aria-pressed="true" data-f="all"><?php esc_html_e( 'All', 'eob' ); ?></button>
					<?php foreach ( $groups as $key => $label ) : ?>
						<button type="button" aria-pressed="false" data-f="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<ul class="cat-grid" role="list">
				<?php foreach ( $cards as $card ) : ?>
					<li class="cat-card" data-g="<?php echo esc_attr( $card['group'] ); ?>">
						<a class="cat-card__link" href="<?php echo esc_url( $card['url'] ); ?>">
							<span class="cat-card__num" aria-hidden="true"><?php echo esc_html( $card['num'] ); ?></span>
							<span class="cat-card__img"><?php echo eob_category_img( $card['photo'], $card['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped. ?></span>
							<h2 class="cat-card__title"><?php echo esc_html( $card['title'] ); ?></h2>
							<?php if ( '' !== $card['tagline'] ) : ?>
								<span class="cat-card__line"><?php echo esc_html( $card['tagline'] ); ?></span>
							<?php endif; ?>
							<span class="cat-card__more"><?php esc_html_e( 'Discover', 'eob' ); ?> <span aria-hidden="true">→</span></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php
	// Events: the text under the cards in "Option 4: Sticky side menu" +
	// the bottom part (inc/category-text.php). Not the expected shape (or
	// another category page): the plain text, as before.
	$menu_pages = eob_category_side_menu_pages();
	$slug       = (string) get_post_field( 'post_name', $id );
	if ( isset( $menu_pages[ $slug ] ) && eob_ctext_render( $split['rest'], $menu_pages[ $slug ] ) ) {
		return;
	}
	// The Video gallery page: its text under the cards as the video grid with
	// the filter and the pop-up player (inc/video-gallery.php, v0.11.2).
	if ( eob_vgallery_parent_slug() === $slug ) {
		$why = '';
		$vg  = eob_vgallery_map( $split['rest'], $why );
		if ( $vg ) {
			if ( $vg['top'] ) {
				echo '<div class="container vg-intro"><div class="prose">' . implode( "\n", wp_list_pluck( $vg['top'], 'html' ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output.
			}
			eob_vgallery_grid( $vg, $id );
			return;
		}
		echo "\n<!-- eob-vgallery: plain text shown: " . esc_html( $why ) . " -->\n";
	}
	?>
	<?php if ( '' !== trim( wp_strip_all_tags( $split['rest'] ) ) || false !== strpos( $split['rest'], '<img' ) ) : ?>
		<article <?php post_class( 'wrap cat-text' ); ?>>
			<div class="prose"><?php echo $split['rest']; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?></div>
		</article>
	<?php endif; ?>
	<?php
}
