<?php
/**
 * Theme supports, menu location, front-end clean-up and page lookups.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'eob_setup' );
/**
 * Registers theme features.
 */
function eob_setup() {
	load_theme_textdomain( 'eob', EOB_DIR . '/languages' );

	// WordPress (and Rank Math) build the <title> tag. Never hard-code it.
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	// No "custom-logo" support on purpose: the Site Identity logo (the old
	// white swirl, shared with the live site's settings) is never used. The
	// logos are set in Customize → EOB logo & footer (inc/contact-settings.php),
	// else the theme's red-carpet files. The saved Site Identity logo and the
	// Site Icon (favicon) are left as they are.
	// Optional: a menu assigned here replaces the built-in menu (inc/menu.php).
	register_nav_menus(
		array(
			'primary' => __( 'Main menu (optional: empty = the built-in menu)', 'eob' ),
		)
	);
}

/*
 * Front-end clean-up: things WordPress prints by default that this site
 * does not use.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Adds a "js" class to <html> as early as possible, so CSS can show the
 * JS-only controls (menu buttons) and hide the no-JS fallbacks.
 */
add_action(
	'wp_head',
	static function () {
		echo "<script>document.documentElement.classList.add('js');</script>\n";
	},
	1
);

/**
 * Is this page still built with Elementor (not converted yet)?
 *
 * @param int $post_id Post ID (0 = the current one).
 * @return bool
 */
function eob_is_elementor_page( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : (int) get_queried_object_id();
	if ( ! $post_id || ! did_action( 'elementor/loaded' ) ) {
		return false;
	}
	return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true );
}

/**
 * Body classes used by the CSS.
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_singular() && eob_is_elementor_page() ) {
			$classes[] = 'is-elementor-page';
		}
		return $classes;
	}
);

/**
 * Is this a blog page?
 *
 * @return bool
 */
function eob_is_blog_context() {
	return is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date() || is_author();
}

/**
 * A published page by its slug, at any level (a top-level one first), or null.
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function eob_page_by_slug( $slug ) {
	static $cache = array();
	if ( ! array_key_exists( $slug, $cache ) ) {
		$pages          = get_posts(
			array(
				'post_type'      => 'page',
				'name'           => $slug,
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'orderby'        => array(
					'parent' => 'ASC',
					'ID'     => 'ASC',
				),
				'no_found_rows'  => true,
			)
		);
		$cache[ $slug ] = $pages ? $pages[0] : null;
	}
	return $cache[ $slug ];
}

/**
 * The first published page using a template, or null.
 *
 * @param string $template Template file.
 * @return WP_Post|null
 */
function eob_page_by_template( $template ) {
	static $pages = array();
	if ( ! array_key_exists( $template, $pages ) ) {
		$found              = get_pages(
			array(
				'hierarchical' => false,
				'meta_key'     => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'   => $template, // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'       => 1,
				'post_status'  => 'publish',
			)
		);
		$pages[ $template ] = $found ? $found[0] : null;
	}
	return $pages[ $template ];
}

/**
 * The contact page: the page using the Contact template, else
 * /event-organizer-contact/, or null.
 *
 * @return WP_Post|null
 */
function eob_contact_page() {
	$page = eob_page_by_template( EOB_CONTACT_TEMPLATE );
	return $page ? $page : eob_page_by_slug( EOB_CONTACT_SLUG );
}

/**
 * URL of the contact page (without the form anchor), else the homepage.
 *
 * @return string
 */
function eob_contact_page_url() {
	$page = eob_contact_page();
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/**
 * The link of EVERY "Contact us now", "Free quote", "Get a free quote",
 * "Free quote →" and "Contact us" button (v0.12.0): Customize → EOB contact
 * → "Quote / contact page link" (a page, saved by its ID, so it keeps
 * working if the slug changes). Not set = the contact page. When the page
 * is the contact page, the link goes straight to its form (#quote, the id
 * of the form in inc/contact-form.php).
 *
 * @param bool $relative A link without the domain (for texts saved in the database).
 * @return string
 */
function eob_quote_url( $relative = false ) {
	$id      = absint( get_theme_mod( 'eob_quote_page', 0 ) );
	$page    = $id && 'publish' === get_post_status( $id ) ? get_post( $id ) : eob_contact_page();
	$contact = eob_contact_page();
	if ( ! $page ) {
		return $relative ? '/' : home_url( '/' );
	}
	$url = get_permalink( $page );
	$url = $relative ? wp_make_link_relative( $url ) : $url;
	return $url . ( $contact && (int) $contact->ID === (int) $page->ID ? '#quote' : '' );
}

/**
 * Which call-to-action a link text is: 'quote' ("Contact us now", "Free
 * quote", "Get a free quote", "Free quote →", "Contact us"), 'whatsapp'
 * (a text with "WhatsApp"), else ''. Other links ("Read More", "Discover →",
 * menu, video and blog links) are never touched.
 *
 * @param string $text Link text (HTML allowed).
 * @return string
 */
function eob_cta_kind( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
	if ( preg_match( '/^(?:contact us now|contact us|get a free quote|free quote)\s*(?:→|->|›|»)?$/iu', $text ) ) {
		return 'quote';
	}
	if ( preg_match( '/whats\s*app/i', $text ) ) {
		return 'whatsapp';
	}
	return '';
}

/**
 * Points every call-to-action link of an HTML text to the right place:
 * quote / contact buttons → eob_quote_url() (+ data-eob-quote, so GTM gets
 * "quote_click"); WhatsApp buttons → the WhatsApp setting (GTM gets
 * "whatsapp_click" from the wa.me address). The link text and every other
 * link stay as they are; an old target="_blank" is removed from quote
 * links (the contact page opens in the same tab).
 *
 * @param string $html     HTML.
 * @param bool   $tracking Add the data-eob-quote attribute (page display).
 * @param bool   $relative Quote links without the domain (converter).
 * @return string
 */
function eob_cta_links( $html, $tracking = true, $relative = false ) {
	// A button the converter could not link (its old link was "#" or empty) is
	// a paragraph with only its words ("<p>Contact us now</p>"): it becomes
	// the same button with a link (same words).
	$html = preg_replace_callback(
		'#<p(\s[^>]*)?>([^<]{3,40})</p>#i',
		static function ( $m ) {
			return '' !== eob_cta_kind( $m[2] ) ? '<p class="link-button"><a href="#">' . $m[2] . '</a></p>' : $m[0];
		},
		(string) $html
	);
	if ( false === stripos( (string) $html, '<a' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<a\b([^>]*)>(.*?)</a>#is',
		static function ( $m ) use ( $tracking, $relative ) {
			$kind = eob_cta_kind( $m[2] );
			if ( '' === $kind ) {
				return $m[0];
			}
			$attrs = preg_replace( '/\s(?:href|target|rel)\s*=\s*(["\']).*?\1/is', '', $m[1] );
			if ( 'quote' === $kind ) {
				$attrs .= ' href="' . esc_url( eob_quote_url( $relative ) ) . '"';
				if ( $tracking && false === stripos( $attrs, 'data-eob-quote' ) ) {
					$attrs .= ' data-eob-quote';
				}
			} else {
				if ( '' === eob_whatsapp_number() ) {
					return $m[0];
				}
				$attrs .= ' href="' . esc_attr( eob_whatsapp_url() ) . '" target="_blank" rel="noopener"';
			}
			return '<a' . $attrs . '>' . $m[2] . '</a>';
		},
		(string) $html
	);
}
// Every page and post text, after the shortcodes (11) and before the image address fix (PHP_INT_MAX).
add_filter( 'the_content', 'eob_cta_links', 20 );

/**
 * Apple touch icon (v0.19.1): iPhones show a transparent icon on black, so
 * the home-screen icon is the theme's copy of the symbol on cream
 * (assets/img/eob-site-icon-180.png), also when a Site Icon is set in
 * Customize → Site Identity (WordPress would make it from that transparent
 * icon). The browser-tab icons stay the Site Icon.
 *
 * @return string
 */
function eob_apple_icon_url() {
	$file = 'assets/img/eob-site-icon-180.png';
	$time = file_exists( EOB_DIR . '/' . $file ) ? (string) filemtime( EOB_DIR . '/' . $file ) : '';
	return add_query_arg( 'v', $time, eob_asset_url( $file ) );
}
add_filter(
	'site_icon_meta_tags',
	static function ( $tags ) {
		foreach ( (array) $tags as $i => $tag ) {
			if ( false !== strpos( (string) $tag, 'apple-touch-icon' ) ) {
				$tags[ $i ] = '<link rel="apple-touch-icon" href="' . esc_url( eob_apple_icon_url() ) . '" />';
			}
		}
		return $tags;
	}
);

/**
 * The first letter as a capital, the rest exactly the same (v0.19.3):
 * "shows for your event" → "Shows for your event". Leading spaces, quotes,
 * HTML tags and entities are skipped and left as they are; a text that
 * starts with a number is not changed.
 *
 * @param string $text Text (plain, or HTML: the first letter of its text).
 * @return string
 */
function eob_ucfirst( $text ) {
	return (string) preg_replace_callback(
		'/^((?:<[^>]*>|&[#a-zA-Z0-9]+;|[^\p{L}\p{N}<&])*+)(\p{Ll})/u', // Not after a number: "5 reasons" stays.
		static function ( $m ) {
			return $m[1] . mb_strtoupper( $m[2], 'UTF-8' );
		},
		(string) $text,
		1
	);
}

/**
 * A page or post title as shown on the site (H1, breadcrumb, cards): the
 * WordPress title with its first letter as a capital (v0.19.3). Display
 * only: the title in WP admin, the slug, the URL, the menu and the Rank
 * Math SEO title stay as they are (the_title is not filtered, so Rank
 * Math's %title% is unchanged).
 *
 * @param WP_Post|int|null $post Post (null = current).
 * @return string
 */
function eob_title( $post = null ) {
	return eob_ucfirst( get_the_title( $post ) );
}

/* Sharp images (v0.19.5) ------------------------------------------------- */

add_action(
	'after_setup_theme',
	static function () {
		// Extra widths for srcset (no crop: same shape as the original). They
		// exist for an image only once its thumbnails are (re)made: new uploads
		// get them at once; old ones after "Regenerate Thumbnails".
		add_image_size( 'eob-800', 800, 0, false );
		add_image_size( 'eob-1200', 1200, 0, false );
		add_image_size( 'eob-1600', 1600, 0, false );
		add_image_size( 'eob-2400', 2400, 0, false );
	},
	20
);

// srcset may list files up to 2400 px wide (WordPress stops at 2048).
add_filter(
	'max_srcset_image_width',
	static function () {
		return 2400;
	}
);

/**
 * A YouTube thumbnail that stays sharp on retina screens (v0.19.5): src =
 * YouTube's "hq" picture (480 px, always there), srcset adds the "maxres"
 * one (1280 px), so the browser takes it when the slot needs it. Some old
 * videos have no maxres picture (YouTube then sends a 120 px grey image):
 * main.js sees that and goes back to the hq picture.
 *
 * @param string $vid   YouTube ID.
 * @param string $sizes The sizes attribute (the shown width).
 * @param array  $attr  Extra attributes: class, loading, fetchpriority, alt.
 * @return string <img>.
 */
function eob_yt_img( $vid, $sizes, $attr = array() ) {
	$base = 'https://i.ytimg.com/vi/' . rawurlencode( (string) $vid ) . '/';
	$attr = array_merge(
		array(
			'class'    => '',
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		),
		$attr
	);
	$out = '<img src="' . esc_url( $base . 'hqdefault.jpg' ) . '" srcset="' . esc_attr( $base . 'hqdefault.jpg 480w, ' . $base . 'maxresdefault.jpg 1280w' ) . '" sizes="' . esc_attr( $sizes ) . '" width="480" height="360" data-yt-hq="' . esc_url( $base . 'hqdefault.jpg' ) . '"';
	foreach ( $attr as $k => $v ) {
		if ( '' !== $v || 'alt' === $k ) {
			$out .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
	}
	return $out . '>';
}

/* Alt text from the Media Library (v0.19.9) ------------------------------ */

/**
 * Alt text for images whose Media Library alt is empty, by attachment ID
 * (v0.19.9). The Sustainability page's partner logos (#2903–#2910): the
 * partner's name from the list next to them, word for word (matched by
 * looking at each logo, 18 Nov 2026; "The Orphanage Foundation of
 * Thailand" has no logo). An alt typed in the Media Library always wins.
 *
 * @return array<int,string>
 */
function eob_default_alts() {
	return (array) apply_filters(
		'eob_default_alts',
		array(
			2903 => 'The Foundation for Community Health',
			2904 => 'Helmet Heroes Thailand',
			2905 => 'Bangkok Community Help Foundation',
			2906 => 'Second Chance Bangkok',
			2907 => 'Foundation for the Blind in Thailand',
			2908 => 'Thailand Accident Research Center',
			2909 => 'ChildSafe Movement',
			2910 => 'Refill the World',
		)
	);
}

/**
 * Content images (page and post texts): when the <img> alt is empty or
 * missing, print the Media Library alt of the same image (wp-image-ID), so
 * an alt added or changed in Media → Library always shows. The alt was
 * copied into the text when the image was inserted, so it never updated.
 * An alt already filled in the text is never changed. Display only: the
 * page text in the database is not changed.
 *
 * @param string $tag           The <img> tag.
 * @param string $context       Context.
 * @param int    $attachment_id Attachment ID (0 = unknown).
 * @return string
 */
function eob_content_img_alt( $tag, $context, $attachment_id ) {
	$alt_re = '/\salt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i';
	$has    = (bool) preg_match( $alt_re, $tag, $a );
	if ( $has && '' !== trim( html_entity_decode( ( $a[1] ?? '' ) . ( $a[2] ?? '' ), ENT_QUOTES, 'UTF-8' ) ) ) {
		return $tag; // Already has an alt: keep it.
	}
	$id = (int) $attachment_id;
	if ( ! $id && preg_match( '/\bwp-image-(\d+)\b/', $tag, $m ) ) {
		$id = (int) $m[1];
	}
	if ( ! $id ) {
		return $tag;
	}
	$alt = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
	if ( '' === $alt ) {
		$defaults = eob_default_alts();
		$alt      = isset( $defaults[ $id ] ) ? (string) $defaults[ $id ] : '';
	}
	if ( '' === $alt ) {
		return $tag;
	}
	$attr = 'alt="' . esc_attr( $alt ) . '"';
	if ( $has ) {
		return (string) preg_replace( $alt_re, ' ' . $attr, $tag, 1 );
	}
	return (string) preg_replace( '/^<img\b/i', '<img ' . $attr, $tag, 1 );
}
add_filter( 'wp_content_img_tag', 'eob_content_img_alt', 20, 3 );

// Theme images made with wp_get_attachment_image(): same fallback for the
// partner logos when the Media Library alt is empty.
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment ) {
		if ( isset( $attr['alt'] ) && '' === trim( (string) $attr['alt'] ) && $attachment ) {
			$defaults = eob_default_alts();
			if ( isset( $defaults[ (int) $attachment->ID ] ) ) {
				$attr['alt'] = $defaults[ (int) $attachment->ID ];
			}
		}
		return $attr;
	},
	20,
	2
);