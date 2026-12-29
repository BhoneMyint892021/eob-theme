<?php
/**
 * Video gallery sub-pages (v0.11.0): "Option 5: Grid with category filter"
 * + the pop-up player of design-reference/category/EOB-video-gallery-5-
 * options.html (options 1–4 not used). One shared layout for every
 * sub-page of the "Video gallery" menu item (eob_vgallery_parent()). The
 * Video gallery page itself (/event-planner-bangkok/, a category page: top
 * and cards, inc/layout-category.php) uses the same grid for its text
 * under the cards (v0.11.2, eob_vgallery_grid()).
 *
 * How (same engine as the category and sub-pages, inc/category-text.php):
 * at display time the page text is cut into its pieces as they are, and
 * each piece is placed once:
 * 1. Top (as before): the page title as the only H1, then the text before
 *    the first video heading (gallery label, the old H1, intro), as it is.
 * 2. The video heading(s) (e.g. "Check our team building event videos"),
 *    same level and link. Several groups (a heading with videos under it,
 *    more than one): filter buttons All + one per group (button = the
 *    group heading, eob_vgallery_label()), and the group headings stay in
 *    the grid above their videos. One group: no buttons.
 * 3. The grid: one card per video, 3 / 2 / 1 per row. YouTube thumbnail
 *    (img.youtube.com, lazy), gold play button; a link to the video on
 *    YouTube, so it works without JS. With JS a click opens the pop-up
 *    player (youtube-nocookie.com, autoplay; close button, Esc and a click
 *    outside close it, the video stops, the focus goes back to the card;
 *    "video_play" event for GTM). Under the thumbnail: the group label
 *    (several groups only) and the video title (box "Videos" of the page
 *    editor; empty = no title, none is made up).
 * 4. The rest (other pieces of the video blocks, "Looking for the best …?"
 *    + "Contact us now", photos, logo) under the grid, as plain text, in
 *    order.
 *
 * Unavailable videos (deleted / private on YouTube) stay in the page text
 * but are not shown: box "Videos" → "Hide on the page" (on by default for
 * the videos found unavailable on 12 Nov 2026, eob_vgallery_unavailable()).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Page template of the video gallery sub-pages (set by the converter). */
define( 'EOB_VGALLERY_TEMPLATE', 'templates/template-video-gallery.php' );

/** Page meta: video ID => title (box "Videos"). */
define( 'EOB_VIDEO_TITLES_META', '_eob_video_titles' );

/** Page meta: the video IDs hidden on the page (box "Videos"; not set = the defaults). */
define( 'EOB_VIDEO_HIDDEN_META', '_eob_video_hidden' );

/**
 * Slug of the Video gallery page (its menu item's sub-pages get this layout).
 *
 * @return string
 */
function eob_vgallery_parent_slug() {
	return (string) apply_filters( 'eob_vgallery_parent_slug', 'event-planner-bangkok' );
}

/**
 * The Video gallery page when its menu lists this page, or null.
 *
 * @param WP_Post|int $post Page.
 * @return WP_Post|null
 */
function eob_vgallery_parent( $post ) {
	$post   = get_post( $post );
	$parent = eob_page_by_slug( eob_vgallery_parent_slug() );
	if ( ! $post || ! $parent || 'page' !== $post->post_type || (int) $post->ID === (int) $parent->ID ) {
		return null;
	}
	$item = eob_category_menu_item( $parent->ID );
	return $item && in_array( (int) $post->ID, array_map( 'intval', wp_list_pluck( $item['children'], 'id' ) ), true ) ? $parent : null;
}

/**
 * YouTube videos found unavailable (deleted / private: YouTube shows its
 * grey placeholder) on 12 Nov 2026. Hidden by default; box "Videos" of each
 * page switches them on or off.
 *
 * @return string[]
 */
function eob_vgallery_unavailable() {
	return (array) apply_filters(
		'eob_vgallery_unavailable',
		array(
			'M2jmVhKuZns', // Team building videos.
			'hFWWkmPB_hk', // Party transportations ×8.
			'imjTrdd2auU',
			'_WI9NoH4Dwg',
			'YJ-FAVA1R6k',
			'sZPc0HATw3Y',
			'JtrWjWBjyeM', // Also Boat party Thailand.
			'GoZ8J0EP2VE',
			'VYJHxeao-fI',
			'6E8eXQFGgNI', // Boat party Thailand ×5 (with JtrWjWBjyeM).
			'PIqEJ1LcJJ8',
			'WWizP_08-jM',
			'0zYozD0Da6g',
			'AlgFyTfterU', // Promotional events.
			'R0fQDDtrXNI', // Birthday party planner (Adult Birthday).
			// Video gallery page itself, "Check our Bachelor party videos" (all 18 of that group are unavailable; the 6 others are above).
			'oDPtsppk3SA',
			'GbSru2QaUbA',
			'2T5riWAi2NI',
			'MMe3-KfvXvM',
			'ZqCfnmosUN0',
			'u82JL1jzygE',
			'mo1ijgynR54',
			'39llCRj0v-I',
			'uhxYrmbuihY',
			'l4s1uzsCZds',
			'INYUXcO-DSo',
			'85-v9EnPBiM',
		)
	);
}

/**
 * The video IDs hidden on a page.
 *
 * @param int $post_id Page ID.
 * @return string[]
 */
function eob_vgallery_hidden( $post_id ) {
	if ( metadata_exists( 'post', $post_id, EOB_VIDEO_HIDDEN_META ) ) {
		$saved = get_post_meta( $post_id, EOB_VIDEO_HIDDEN_META, true );
		return is_array( $saved ) ? array_map( 'strval', $saved ) : array();
	}
	return eob_vgallery_unavailable();
}

/**
 * The YouTube IDs of a page text, in order (the [eob_video] boxes).
 *
 * @param string $text Page text (raw: shortcodes) or HTML (data-video).
 * @return string[]
 */
function eob_vgallery_ids( $text ) {
	preg_match_all( '/(?:\[eob_video[^\]]*\bid="|data-video=")([A-Za-z0-9_-]{11})"/', (string) $text, $m );
	return $m[1];
}

/** Option: the YouTube titles, saved once (video ID => [t: title, at: time, ok: found]). */
define( 'EOB_YT_TITLES_OPTION', 'eob_yt_titles' );

/**
 * The saved YouTube titles.
 *
 * @return array<string,array{t:string,at:int,ok:bool}>
 */
function eob_yt_titles_saved() {
	$saved = get_option( EOB_YT_TITLES_OPTION, array() );
	return is_array( $saved ) ? $saved : array();
}

/**
 * Does this video need its YouTube title (again)? Not saved yet; found but
 * older than a month; not found (deleted, private, YouTube down) and older
 * than a day.
 *
 * @param string $id YouTube ID.
 * @return bool
 */
function eob_yt_title_due( $id ) {
	$saved = eob_yt_titles_saved();
	if ( ! isset( $saved[ $id ] ) ) {
		return true;
	}
	$age = time() - (int) $saved[ $id ]['at'];
	return ! empty( $saved[ $id ]['ok'] ) ? $age > MONTH_IN_SECONDS : $age > DAY_IN_SECONDS;
}

/**
 * Asks YouTube (oEmbed, from the server, no key) for the titles of some
 * videos and saves them. A video YouTube does not know is saved as "not
 * found" (asked again after a day).
 *
 * @param string[] $ids     YouTube IDs.
 * @param int      $max     How many to ask at most in this call.
 * @param int      $timeout Seconds per request.
 * @return int How many were asked.
 */
function eob_yt_titles_fetch( $ids, $max = 8, $timeout = 4 ) {
	$saved = eob_yt_titles_saved();
	$asked = 0;
	foreach ( array_unique( (array) $ids ) as $id ) {
		if ( $asked >= $max ) {
			break;
		}
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $id ) || ! eob_yt_title_due( $id ) ) {
			continue;
		}
		++$asked;
		$res   = wp_remote_get(
			'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( 'https://www.youtube.com/watch?v=' . $id ),
			array(
				'timeout'    => $timeout,
				'user-agent' => 'WordPress theme (oEmbed title)',
			)
		);
		$code  = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$json  = 200 === $code ? json_decode( (string) wp_remote_retrieve_body( $res ), true ) : null;
		$title = is_array( $json ) && isset( $json['title'] ) ? trim( wp_strip_all_tags( (string) $json['title'] ) ) : '';
		if ( 0 === $code && isset( $saved[ $id ] ) ) {
			$saved[ $id ]['at'] = time(); // Network error: keep the title we have, ask again later.
			continue;
		}
		$saved[ $id ] = array(
			't'  => $title,
			'at' => time(),
			'ok' => '' !== $title,
		);
	}
	if ( $asked ) {
		update_option( EOB_YT_TITLES_OPTION, $saved, false );
	}
	return $asked;
}

/**
 * The titles of a page's videos: the title typed in the page's "Videos" box,
 * else YouTube's saved title, else ''. Titles not saved yet are asked to
 * YouTube here, a few per page view (so a visit never waits long); Tools →
 * EOB tools → "6. Video titles from YouTube" fetches them all at once.
 *
 * @param int      $page_id Page ID.
 * @param string[] $ids     YouTube IDs shown on the page.
 * @return array<string,string>
 */
function eob_vgallery_titles( $page_id, $ids ) {
	$mine = get_post_meta( $page_id, EOB_VIDEO_TITLES_META, true );
	$mine = is_array( $mine ) ? $mine : array();
	$need = array();
	foreach ( $ids as $id ) {
		if ( '' === trim( (string) ( $mine[ $id ] ?? '' ) ) && eob_yt_title_due( $id ) ) {
			$need[] = $id;
		}
	}
	if ( $need ) {
		eob_yt_titles_fetch( $need, 6, 3 );
	}
	$saved = eob_yt_titles_saved();
	$out   = array();
	foreach ( $ids as $id ) {
		$own        = trim( (string) ( $mine[ $id ] ?? '' ) );
		$out[ $id ] = '' !== $own ? $own : (string) ( $saved[ $id ]['t'] ?? '' );
	}
	return $out;
}

/**
 * The filter button (and card label) of a group: its heading text. Very
 * long headings get a shorter button here, only with the client's OK. The
 * heading itself on the page stays word for word.
 *
 * @param string $heading Group heading (plain text).
 * @return string
 */
function eob_vgallery_label( $heading ) {
	$short = (array) apply_filters(
		'eob_vgallery_labels',
		array(
			// Birthday party planner + Video gallery page (OK 12 Nov 2026).
			'Kid birthday (not much videos here as we protect the children privacy)' => 'Kid birthday',
			// Video gallery page /event-planner-bangkok/ (OK 12 Nov 2026).
			'Check our team building event videos'                                   => 'Team building',
			'Check our cultural Amazing Race videos'                                 => 'Amazing Race',
			'Check our party vehicles videos'                                        => 'Party vehicles',
			'Check our bachelorette party videos'                                    => 'Bachelorette party',
			'Check our promotional event videos'                                     => 'Promotional events',
			// Same pattern, for the 2 groups whose videos are all hidden today (shown only if client shows them again).
			'Check our Bachelor party videos'                                        => 'Bachelor party',
			'Check our boat party videos'                                            => 'Boat party',
			// v0.14.0: the card label of the Bachelor party Bangkok sub-page (same pattern).
			'Check our Bachelor party Bangkok videos'                                => 'Bachelor party',
		)
	); // Heading => shorter button text.
	$heading = trim( preg_replace( '/\s+/u', ' ', $heading ) );
	foreach ( $short as $long => $label ) {
		if ( 0 === strcasecmp( $long, $heading ) ) { // Same words, any capitals.
			return (string) $label;
		}
	}
	return $heading;
}

/**
 * Maps a gallery page text to the layout parts.
 *
 * @param string $html Page text (after the_content).
 * @param string $why  Set to the reason when null is returned.
 * @return array|null top, heads, groups, rest; null = no video found.
 */
function eob_vgallery_map( $html, &$why = '' ) {
	$nodes = eob_ctext_nodes( $html );
	$first = null;
	foreach ( $nodes as $k => $n ) {
		if ( eob_ctext_is( $n, 'video' ) ) {
			$first = $k;
			break;
		}
	}
	if ( null === $first ) {
		$why = 'no video found in the page text';
		return null;
	}
	// The heading(s) right before the first video start the gallery part;
	// everything before them is the top.
	$start = $first;
	while ( $start > 0 && eob_ctext_is( $nodes[ $start - 1 ], 'heading' ) ) {
		--$start;
	}
	$top  = array_slice( $nodes, 0, $start );
	$rest = array_slice( $nodes, $start );

	// Blocks: heading + what follows; a group = a block with videos.
	$blocks = array();
	foreach ( $rest as $n ) {
		if ( eob_ctext_is( $n, 'heading' ) || ! $blocks ) {
			$blocks[] = array(
				'head'  => eob_ctext_is( $n, 'heading' ) ? $n : null,
				'nodes' => eob_ctext_is( $n, 'heading' ) ? array() : array( $n ),
			);
			continue;
		}
		$blocks[ count( $blocks ) - 1 ]['nodes'][] = $n;
	}
	$heads   = array(); // Headings above the grid (no video of their own).
	$groups  = array();
	$after   = array(); // Other pieces of the video blocks, then the blocks after them.
	$pending = array(); // A heading without videos BETWEEN groups ("Check our Birthday party videos" before "Adult Birthday").
	$done    = false;
	foreach ( $blocks as $b ) {
		$videos = array();
		$other  = array();
		foreach ( $b['nodes'] as $n ) {
			if ( eob_ctext_is( $n, 'video' ) ) {
				$videos = array_merge( $videos, eob_vgallery_ids( $n['html'] ) );
			} else {
				$other[] = $n;
			}
		}
		if ( ! $done && $videos ) {
			$groups[] = array(
				'head'   => $b['head'],
				'videos' => $videos,
				'pre'    => $pending, // Printed just before this group's heading.
			);
			$pending  = array();
			$after    = array_merge( $after, $other );
		} elseif ( ! $done && ! $b['nodes'] && $b['head'] ) {
			if ( $groups ) {
				$pending[] = $b['head'];
			} else {
				$heads[] = $b['head'];
			}
		} else {
			$done    = true;
			$after   = array_merge( $after, $pending, $b['head'] ? array( $b['head'] ) : array(), $b['nodes'] );
			$pending = array();
		}
	}
	$after = array_merge( $after, $pending );
	return array(
		'top'    => $top,
		'heads'  => $heads,
		'groups' => $groups,
		'rest'   => $after,
	);
}

/**
 * Prints a video gallery sub-page (inside the loop). No video found: the
 * page as before, and the reason for editors.
 */
function eob_vgallery_render() {
	$id   = get_the_ID();
	$html = (string) apply_filters( 'the_content', get_the_content() );
	$why  = '';
	$map  = eob_vgallery_map( $html, $why );
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	if ( ! $map ) {
		echo "\n<!-- eob-vgallery: plain text shown: " . esc_html( $why ) . " -->\n";
		?>
		<article <?php post_class( 'container page-body' ); ?>>
			<h1 class="page-title"><?php echo esc_html( eob_title() ); ?></h1>
			<?php if ( current_user_can( 'edit_pages' ) ) : ?>
				<p class="preview-note"><?php echo esc_html( 'EOB theme (only editors see this): the video grid is not used on this page because ' . $why . '. Send this line to the developer.' ); ?></p>
			<?php endif; ?>
			<div class="prose"><?php echo $html; ?></div>
		</article>
		<?php
		return;
	}
	// phpcs:enable
	eob_vgallery_top( $map, $id ); // v0.16.0: video-picture hero + number boxes + intro.
	eob_vgallery_grid( $map, $id );
}

/**
 * The number boxes of the video gallery pages (v0.16.0): ONLY numbers
 * written in the page's own text, with a label made of words of the same
 * sentence (client checks them). Each box shows only while its "source"
 * words are still in the page text. Page slug => [number, label, source].
 *
 * @return array<string,array[]>
 */
function eob_vgallery_numbers() {
	return (array) apply_filters(
		'eob_vgallery_numbers',
		array(
			'team-building-thailand' => array(
				array( '800+', 'team building events', 'With 800+ team building events' ),
				array( '2008', 'organized since', 'organized since 2008' ),
				array( '500+', 'video teasers', 'more than 500 team building event video teasers' ),
			),
			'amazing-race-bangkok'   => array(
				array( '450+', 'video teasers', 'more than 450 video teasers' ),
			),
			'bachelor-party-bangkok' => array(
				array( '1000+', 'bachelor parties', 'more than 1000 bachelor parties' ),
			),
		)
	);
}

/**
 * The top of a video gallery sub-page (v0.16.0, "Option 2: Video-picture
 * hero + numbers" of design-reference/category/EOB-video-page-top-5-
 * options.html). Every piece of the text before the first video heading is
 * printed once, as it is (same heading levels and links):
 * - hero (the first SHOWN video's YouTube picture, maxres when it exists,
 *   else hq, under a dark gradient; no picture = plain dark): breadcrumb,
 *   the page title as the only H1, the gallery H2 ("TEAM BUILDING EVENT
 *   VIDEO GALLERY") as a small gold label, the "Get a free quote …" line
 *   (its link = the quote link, shown as a gold button);
 * - number boxes (eob_vgallery_numbers(), only numbers of the text);
 * - intro, centred: the intro heading, the first paragraph bigger in
 *   italic, then the other paragraphs.
 *
 * @param array $map     eob_vgallery_map().
 * @param int   $page_id Page ID.
 */
function eob_vgallery_top( $map, $page_id ) {
	$nodes = $map['top'];
	$heads = array_values(
		array_filter(
			array_keys( $nodes ),
			static function ( $k ) use ( $nodes ) {
				return eob_ctext_is( $nodes[ $k ], 'heading' );
			}
		)
	);
	// The gold label = the first heading when there are two (or the only one
	// when it says "gallery"); the intro heading = the next one.
	$label = null;
	$intro = null;
	if ( count( $heads ) >= 2 ) {
		$label = $heads[0];
		$intro = $heads[1];
	} elseif ( 1 === count( $heads ) ) {
		if ( preg_match( '/gallery/i', $nodes[ $heads[0] ]['text'] ) ) {
			$label = $heads[0];
		} else {
			$intro = $heads[0];
		}
	}
	// The "Get a free quote …" line: the paragraph with the quote link.
	$cta = null;
	foreach ( $nodes as $k => $n ) {
		if ( 'p' === $n['tag'] && ( false !== strpos( $n['html'], 'data-eob-quote' ) || preg_match( '#<a\b[^>]*>\s*get a free quote\s*</a>#i', $n['html'] ) ) ) {
			$cta = $k;
			break;
		}
	}
	// The intro: everything else, in order; the first paragraph is the lead.
	$rest = array();
	$lead = null;
	foreach ( $nodes as $k => $n ) {
		if ( $k === $label || $k === $intro || $k === $cta ) {
			continue;
		}
		if ( null === $lead && 'p' === $n['tag'] && ( null === $intro || $k > $intro ) ) {
			$lead = $k;
			continue;
		}
		$rest[] = $k;
	}
	// The hero picture: the first video shown on the page.
	$hidden = eob_vgallery_hidden( $page_id );
	$pic    = '';
	foreach ( $map['groups'] as $group ) {
		$shown = array_values( array_diff( $group['videos'], $hidden ) );
		if ( $shown ) {
			$pic = $shown[0];
			break;
		}
	}
	// Number boxes: only those whose words are in the page text.
	$text  = trim( preg_replace( '/\s+/u', ' ', implode( ' ', wp_list_pluck( $nodes, 'text' ) ) ) );
	$boxes = array();
	foreach ( eob_vgallery_numbers()[ (string) get_post_field( 'post_name', $page_id ) ] ?? array() as $box ) {
		if ( false !== mb_stripos( $text, $box[2] ) ) {
			$boxes[] = $box;
		}
	}
	$parent = eob_vgallery_parent( $page_id );
	$item   = $parent ? eob_category_menu_item( $parent->ID ) : null;
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	?>
	<section class="vt-hero<?php echo '' === $pic ? ' vt-hero--plain' : ''; ?>">
		<?php if ( '' !== $pic ) : ?>
			<?php echo eob_yt_img( $pic, '100vw', array( 'class' => 'vt-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); // Full-width top picture: sharp (maxres) on retina, first image of the page. ?>
		<?php endif; ?>
		<div class="wrap vt-hero__in">
			<nav class="crumbs vt-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a>
				<?php if ( $parent ) : ?>
					<span aria-hidden="true">/</span> <a href="<?php echo esc_url( get_permalink( $parent ) ); ?>"><?php echo esc_html( $item ? eob_ucfirst( $item['label'] ) : eob_title( $parent ) ); ?></a>
				<?php endif; ?>
				<span aria-hidden="true">/</span> <span aria-current="page"><?php echo esc_html( eob_title( $page_id ) ); ?></span>
			</nav>
			<h1 class="vt-title"><?php echo esc_html( eob_title( $page_id ) ); ?></h1>
			<?php if ( null !== $label ) : ?>
				<div class="vt-label"><?php echo $nodes[ $label ]['html']; ?></div>
			<?php endif; ?>
			<?php if ( null !== $cta ) : ?>
				<div class="vt-cta" data-eob-location="video_page_top"><?php echo $nodes[ $cta ]['html']; ?></div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $boxes || null !== $intro || null !== $lead || $rest ) : ?>
		<section class="wrap vt-intro">
			<?php if ( $boxes ) : ?>
				<ul class="vt-stats" role="list">
					<?php foreach ( $boxes as $box ) : ?>
						<li><b><?php echo esc_html( $box[0] ); ?></b><span><?php echo esc_html( $box[1] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="vt-text">
				<?php echo null !== $intro ? '<div class="vt-sh">' . $nodes[ $intro ]['html'] . '</div>' : ''; ?>
				<?php echo null !== $lead ? '<div class="vt-lead">' . $nodes[ $lead ]['html'] . '</div>' : ''; ?>
				<?php
				foreach ( $rest as $k ) {
					echo $nodes[ $k ]['html'];
				}
				?>
			</div>
		</section>
	<?php endif; ?>
	<?php
	// phpcs:enable
}

/**
 * Prints the video part of a gallery map: the video heading(s), the filter
 * buttons, the grid, the rest of the text and the pop-up player. Used by the
 * Video gallery sub-pages and, under its cards, by the Video gallery page
 * itself (inc/layout-category.php).
 *
 * @param array $map     eob_vgallery_map().
 * @param int   $page_id Page ID (for its "Videos" box: titles, hidden videos).
 */
function eob_vgallery_grid( $map, $page_id ) {
	$join   = static function ( $nodes ) {
		return implode( "\n", wp_list_pluck( $nodes, 'html' ) );
	};
	$hidden = eob_vgallery_hidden( $page_id );
	// The groups, with the videos still to show.
	$groups = array();
	$all    = array();
	foreach ( $map['groups'] as $g => $group ) {
		$group['videos'] = array_values( array_diff( $group['videos'], $hidden ) );
		$group['key']    = 'g' . ( $g + 1 );
		$groups[]        = $group;
		$all             = array_merge( $all, $group['videos'] );
	}
	$titles = eob_vgallery_titles( $page_id, $all ); // Your title, else YouTube's (saved), else ''.
	// A heading between groups shows with every group after it (until the next
	// such heading) — and only while one of those groups has a video to show.
	foreach ( $groups as $g => $group ) {
		$keys = array();
		foreach ( array_slice( $groups, $g ) as $k => $next ) {
			if ( $k > 0 && $next['pre'] ) {
				break;
			}
			if ( $next['videos'] ) {
				$keys[] = $next['key'];
			}
		}
		$groups[ $g ]['pre_keys'] = implode( ' ', $keys );
	}
	// v0.14.0: a group with no video to show (all its videos hidden) shows
	// neither its heading nor its filter button. Nothing is deleted from the
	// page text: they come back as soon as a video of the group is shown.
	$shown  = array_filter(
		$groups,
		static function ( $group ) {
			return (bool) $group['videos'];
		}
	);
	$filter = count( $shown ) > 1;
	$n      = 0;
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	?>
	<section class="wrap vg" data-vg data-eob-location="video_gallery">
		<?php echo $join( $map['heads'] ); ?>
		<?php
		if ( ! $filter ) {
			foreach ( $groups as $group ) {
				if ( '' !== $group['pre_keys'] ) {
					echo $join( $group['pre'] );
				}
				if ( $group['videos'] && $group['head'] ) {
					echo $group['head']['html']; // One group shown: its heading above the grid.
				}
			}
		}
		?>
		<?php if ( $filter ) : ?>
			<div class="cat-chips vg-chips js-only" role="group" aria-label="<?php esc_attr_e( 'Filter the videos', 'eob' ); ?>">
				<button type="button" aria-pressed="true" data-f="all"><?php esc_html_e( 'All', 'eob' ); ?></button>
				<?php foreach ( $shown as $group ) : ?>
					<button type="button" aria-pressed="false" data-f="<?php echo esc_attr( $group['key'] ); ?>"><?php echo esc_html( eob_vgallery_label( $group['head'] ? $group['head']['text'] : '' ) ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<ul class="vg-grid" role="list">
			<?php foreach ( $groups as $group ) : ?>
				<?php if ( $filter && '' !== $group['pre_keys'] ) : ?>
					<?php foreach ( $group['pre'] as $pre ) : ?>
						<li class="vg-ghead vg-ghead--pre" data-g="<?php echo esc_attr( $group['pre_keys'] ); ?>"><?php echo $pre['html']; ?></li>
					<?php endforeach; ?>
				<?php endif; ?>
				<?php if ( $filter && $group['head'] && $group['videos'] ) : ?>
					<li class="vg-ghead" data-g="<?php echo esc_attr( $group['key'] ); ?>"><?php echo $group['head']['html']; ?></li>
				<?php endif; ?>
				<?php $tag = $group['head'] ? eob_vgallery_label( $group['head']['text'] ) : ''; ?>
				<?php foreach ( $group['videos'] as $vid ) : ?>
					<?php
					++$n;
					echo eob_vgallery_card( $vid, isset( $titles[ $vid ] ) ? $titles[ $vid ] : '', $tag, $n, $group['key'] );
					?>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php if ( $map['rest'] ) : ?>
		<div class="container vg-rest"><div class="prose"><?php echo $join( $map['rest'] ); ?></div></div>
	<?php endif; ?>

	<?php
	eob_vgallery_modal();
	// phpcs:enable
}

/**
 * One white video card ("Option C: White card", v0.14.0): thumbnail with
 * the gold play button, gold label, title (2 lines max), "Watch video ▸".
 * The whole card is one link (to YouTube without JS; the pop-up player with
 * JS, eob_vgallery_modal()). Shared by the video gallery and the "More
 * videos" section of the sub-pages (inc/subpage.php).
 *
 * @param string $vid   YouTube ID.
 * @param string $title Title ('' = none; the card then has no title).
 * @param string $tag   Gold label ('' = none).
 * @param int    $n     Number of the video on the page (name when there is no title).
 * @param string $group Filter group key ('' = none).
 * @return string <li>.
 */
function eob_vgallery_card( $vid, $title, $tag, $n, $group = '' ) {
	$title = trim( (string) $title );
	/* translators: %d: number of the video on the page. */
	$name = '' !== $title ? $title : sprintf( __( 'Video %d', 'eob' ), $n );
	return '<li class="vg-card"' . ( '' !== $group ? ' data-g="' . esc_attr( $group ) . '"' : '' ) . '>'
		/* translators: %s: video title. */
		. '<a class="vg-c" href="' . esc_url( 'https://www.youtube.com/watch?v=' . $vid ) . '" data-vg-video="' . esc_attr( $vid ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( sprintf( __( 'Play: %s', 'eob' ), $name ) ) . '">'
		. '<span class="vg-th">' . eob_yt_img( $vid, '(max-width: 600px) 92vw, (max-width: 900px) 46vw, 380px' ) . '<span class="vg-play" aria-hidden="true"></span></span>'
		. '<span class="vg-body">'
		. ( '' !== $tag ? '<small class="vg-lab">' . esc_html( $tag ) . '</small>' : '' )
		. ( '' !== $title ? '<b class="vg-tt">' . esc_html( $title ) . '</b>' : '' )
		. '<span class="vg-w" aria-hidden="true">' . esc_html__( 'Watch video', 'eob' ) . ' ▸</span>'
		. '</span></a></li>';
}

/**
 * Prints the pop-up video player (once per page; main.js opens it).
 */
function eob_vgallery_modal() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<div class="vg-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Video player', 'eob' ); ?>" hidden data-vg-modal>
		<div class="vg-modal__box">
			<button type="button" class="vg-modal__x" aria-label="<?php esc_attr_e( 'Close the video', 'eob' ); ?>" data-vg-close>✕</button>
			<div class="vg-modal__frame" data-vg-frame></div>
		</div>
	</div>
	<?php
}

/* Box "Videos" in the page editor -------------------------------------- */

add_action(
	'add_meta_boxes_page',
	static function ( $post ) {
		// The Video gallery page, its sub-pages, and (v0.15.0, "More videos") the Events / Services sub-pages.
		if ( eob_vgallery_parent( $post ) || eob_vgallery_parent_slug() === $post->post_name || ( function_exists( 'eob_subpage_parent' ) && eob_subpage_parent( $post ) ) ) {
			add_meta_box( 'eob-videos', __( 'Videos (video gallery)', 'eob' ), 'eob_vgallery_box', 'page', 'normal', 'default' );
		}
	}
);

/**
 * The box: each video of the page with its title field and "Hide on the
 * page" (unavailable videos are pre-ticked until the box is saved once).
 *
 * @param WP_Post $post Page.
 */
function eob_vgallery_box( $post ) {
	$ids    = array_values( array_unique( eob_vgallery_ids( $post->post_content ) ) );
	$titles = get_post_meta( $post->ID, EOB_VIDEO_TITLES_META, true );
	$titles = is_array( $titles ) ? $titles : array();
	$hidden = eob_vgallery_hidden( $post->ID );
	$bad    = eob_vgallery_unavailable();
	wp_nonce_field( 'eob_videos_box', 'eob_videos_nonce' );
	if ( ! $ids ) {
		echo '<p>' . esc_html__( 'No video in the page text yet (convert the page first: Tools → EOB tools).', 'eob' ) . '</p>';
		return;
	}
	?>
	<?php $yt = eob_yt_titles_saved(); ?>
	<p><?php esc_html_e( 'Video title: shown on the video card. Empty = the video\'s title on YouTube (the grey text; saved by the theme, refreshed once a month); no YouTube title either = no title. "Hide": the video stays in the page text but is not shown (use it for videos that are deleted or private on YouTube).', 'eob' ); ?></p>
	<table class="widefat striped">
		<thead><tr><th></th><th><?php esc_html_e( 'Video', 'eob' ); ?></th><th><?php esc_html_e( 'Video title', 'eob' ); ?></th><th><?php esc_html_e( 'Hide on the page', 'eob' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $ids as $n => $vid ) : ?>
				<tr>
					<td><img src="<?php echo esc_url( 'https://img.youtube.com/vi/' . $vid . '/mqdefault.jpg' ); ?>" alt="" width="120" height="68" loading="lazy"></td>
					<td><a href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $vid ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ( $n + 1 ) . '. ' . $vid ); ?></a><?php echo in_array( $vid, $bad, true ) ? '<br><strong style="color:#b32d2e">' . esc_html__( 'Unavailable on YouTube (12 Nov 2026)', 'eob' ) . '</strong>' : ''; ?></td>
					<td><input type="text" class="widefat" name="eob_video_title[<?php echo esc_attr( $vid ); ?>]" value="<?php echo esc_attr( (string) ( $titles[ $vid ] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( (string) ( $yt[ $vid ]['t'] ?? '' ) ); ?>"></td>
					<td><label><input type="checkbox" name="eob_video_hide[]" value="<?php echo esc_attr( $vid ); ?>"<?php checked( in_array( $vid, $hidden, true ) ); ?>> <?php esc_html_e( 'Hide', 'eob' ); ?></label></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

add_action(
	'save_post_page',
	static function ( $post_id ) {
		if ( ! isset( $_POST['eob_videos_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eob_videos_nonce'] ) ), 'eob_videos_box' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$titles = array();
		foreach ( (array) wp_unslash( $_POST['eob_video_title'] ?? array() ) as $vid => $title ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
			$vid   = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $vid );
			$title = sanitize_text_field( (string) $title );
			if ( 11 === strlen( $vid ) && '' !== $title ) {
				$titles[ $vid ] = $title;
			}
		}
		$hide = array();
		foreach ( (array) wp_unslash( $_POST['eob_video_hide'] ?? array() ) as $vid ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
			$vid = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $vid );
			if ( 11 === strlen( $vid ) ) {
				$hide[] = $vid;
			}
		}
		update_post_meta( $post_id, EOB_VIDEO_TITLES_META, $titles );
		update_post_meta( $post_id, EOB_VIDEO_HIDDEN_META, $hide ); // Saved once = this list (an empty list shows every video).
	}
);

/* Tools → EOB tools → "6. Video titles from YouTube" -------------------- */

/**
 * The video gallery pages (the Video gallery page + its sub-pages) and
 * their video IDs (hidden ones left out).
 *
 * @return array<int,array{page:WP_Post,ids:string[]}>
 */
function eob_vgallery_pages_videos() {
	$out    = array();
	$parent = eob_page_by_slug( eob_vgallery_parent_slug() );
	$pages  = $parent ? array( $parent ) : array();
	$item   = $parent ? eob_category_menu_item( $parent->ID ) : null;
	foreach ( $item ? $item['children'] : array() as $child ) {
		$p = $child['id'] ? get_post( $child['id'] ) : null;
		if ( $p ) {
			$pages[] = $p;
		}
	}
	foreach ( $pages as $p ) {
		$ids          = array_values( array_diff( array_unique( eob_vgallery_ids( $p->post_content ) ), eob_vgallery_hidden( $p->ID ) ) );
		$out[ $p->ID ] = array(
			'page' => $p,
			'ids'  => $ids,
		);
	}
	return $out;
}

/**
 * The Tools section: Preview (every shown video with its title and where
 * the title comes from), "Get the missing titles" (40 per click), "Forget
 * the saved titles" (undo: the cards show no YouTube title until asked
 * again). Only the saved titles option changes: no page, no text.
 */
function eob_yt_titles_section() {
	$lines = array();
	$show  = false;
	if ( isset( $_POST['eob_ytt_preview'] ) ) {
		check_admin_referer( 'eob_ytt', 'eob_ytt_nonce' );
		$show = true;
	} elseif ( isset( $_POST['eob_ytt_fetch'] ) ) {
		check_admin_referer( 'eob_ytt', 'eob_ytt_nonce' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 180 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
		}
		$ids = array();
		foreach ( eob_vgallery_pages_videos() as $row ) {
			$ids = array_merge( $ids, $row['ids'] );
		}
		$n       = eob_yt_titles_fetch( $ids, 40, 5 );
		/* translators: %d: number of videos. */
		$lines[] = sprintf( __( '%d videos asked to YouTube. Click again if some are still missing, then purge the caches (Breeze, Varnish).', 'eob' ), $n );
		$show    = true;
	} elseif ( isset( $_POST['eob_ytt_forget'] ) ) {
		check_admin_referer( 'eob_ytt', 'eob_ytt_nonce' );
		delete_option( EOB_YT_TITLES_OPTION );
		$lines[] = __( 'Saved YouTube titles forgotten. Your own titles (page "Videos" boxes) are kept.', 'eob' );
		$show    = true;
	}
	?>
	<h2 id="eob-ytt"><?php esc_html_e( '6. Video titles from YouTube', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'The video cards of the Video gallery pages show each video\'s title: the one typed in the page\'s "Videos" box, else its title on YouTube (asked once from the server with YouTube oEmbed, saved, refreshed once a month), else no title. Pages ask for a few missing titles per visit; this tool gets them all now.', 'eob' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?></div>
	<?php endif; ?>
	<form method="post" action="#eob-ytt">
		<?php wp_nonce_field( 'eob_ytt', 'eob_ytt_nonce' ); ?>
		<p>
			<?php submit_button( __( 'Preview', 'eob' ), 'secondary', 'eob_ytt_preview', false ); ?>
			<?php submit_button( __( 'Get the missing titles from YouTube', 'eob' ), 'primary', 'eob_ytt_fetch', false ); ?>
			<?php submit_button( __( 'Forget the saved titles (undo)', 'eob' ), 'secondary', 'eob_ytt_forget', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Forget the saved YouTube titles? (Your own titles are kept.)', 'eob' ) ) . "');" ) ); ?>
		</p>
		<?php if ( $show ) : ?>
			<?php
			$saved = eob_yt_titles_saved();
			$none  = array();
			?>
			<table class="widefat striped" style="max-width:1100px">
				<thead><tr><th><?php esc_html_e( 'Page', 'eob' ); ?></th><th><?php esc_html_e( 'Video', 'eob' ); ?></th><th><?php esc_html_e( 'Title shown', 'eob' ); ?></th><th><?php esc_html_e( 'From', 'eob' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( eob_vgallery_pages_videos() as $pid => $row ) : ?>
						<?php
						$mine = get_post_meta( $pid, EOB_VIDEO_TITLES_META, true );
						$mine = is_array( $mine ) ? $mine : array();
						?>
						<?php foreach ( $row['ids'] as $vid ) : ?>
							<?php
							$own  = trim( (string) ( $mine[ $vid ] ?? '' ) );
							$yt   = (string) ( $saved[ $vid ]['t'] ?? '' );
							$from = '' !== $own ? __( 'your title', 'eob' ) : ( '' !== $yt ? 'YouTube' : ( isset( $saved[ $vid ] ) ? __( 'NO TITLE (YouTube did not give one)', 'eob' ) : __( 'not asked yet', 'eob' ) ) );
							if ( '' === $own && '' === $yt ) {
								$none[] = get_the_title( $row['page'] ) . ': ' . $vid;
							}
							?>
							<tr>
								<td><?php echo esc_html( get_the_title( $row['page'] ) ); ?></td>
								<td><a href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $vid ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $vid ); ?></a></td>
								<td><?php echo esc_html( '' !== $own ? $own : $yt ); ?></td>
								<td><?php echo esc_html( $from ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $none ) : ?>
				<p><strong><?php esc_html_e( 'Videos without a title (shown without one):', 'eob' ); ?></strong> <?php echo esc_html( implode( ' · ', $none ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</form>
	<?php
}