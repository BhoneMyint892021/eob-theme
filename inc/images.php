<?php
/**
 * Image addresses: always this site's own uploads, never an image CDN.
 *
 * On staging the photos were broken: their addresses went through the
 * WordPress.com image CDN ("Photon": https://i0.wp.com/…?w=600&ssl=1), which
 * cannot fetch from the password-protected staging site, and the host had
 * a wrong "www." in front of the staging domain. The live site shows plain
 * addresses, so the wrapper is added on staging when a page is shown (see
 * Tools → EOB tools → "Image addresses check", which names the plugin /
 * setting that does it).
 *
 * This file puts every image address the theme outputs back to the local
 * uploads URL built from home_url() (no hard-coded domain, no "www."):
 * - eob_fix_url(): i0 / i1 / i2 / i3.wp.com wrapper removed, its ?w= / h= /
 *   ssl= / resize= / fit= parameters removed, the host of this site (with
 *   or without "www.") or of the live domain replaced by home_url()'s host;
 * - filters, run last (PHP_INT_MAX), on the attachment URL, image src,
 *   srcset, image attributes, post thumbnails and the page text, so Media
 *   Library images keep their attachment ID and srcset, with local URLs.
 * The converter (inc/elementor-read.php) uses eob_fix_url() too, so the
 * text it writes into the pages holds local addresses only.
 *
 * Nothing is saved: the stored data stays as it is.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hosts that mean "this site": the live domain and home_url()'s host, each
 * with and without "www.".
 *
 * @return string[]
 */
function eob_own_hosts() {
	static $hosts = null;
	if ( null === $hosts ) {
		$own   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$own   = preg_replace( '/^www\./', '', $own );
		$hosts = array_values( array_unique( array( $own, 'www.' . $own, 'eventorganizersbangkok.com', 'www.eventorganizersbangkok.com' ) ) );
	}
	return $hosts;
}

/**
 * An address made local: CDN wrapper and its size parameters removed, this
 * site's / the live site's host replaced by home_url()'s. Other addresses
 * are returned unchanged.
 *
 * @param string $url URL.
 * @return string
 */
function eob_fix_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || '#' === $url[0] ) {
		return $url;
	}
	// 1. https://i0.wp.com/host/path?w=600&ssl=1 → https://host/path.
	if ( preg_match( '~^(?:https?:)?//i[0-3]\.wp\.com/(.+)$~i', $url, $m ) ) {
		$url   = 'https://' . $m[1];
		$parts = explode( '?', $url, 2 );
		$url   = $parts[0];
		if ( isset( $parts[1] ) ) {
			parse_str( html_entity_decode( $parts[1] ), $query );
			foreach ( array( 'w', 'h', 'ssl', 'resize', 'fit', 'quality', 'strip', 'zoom', 'crop', 'lb', 'ulb' ) as $key ) {
				unset( $query[ $key ] );
			}
			if ( $query ) {
				$url .= '?' . http_build_query( $query );
			}
		}
	}
	// 2. Host of this site (with or without "www.") or of the live site → home_url()'s.
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host || ! in_array( $host, eob_own_hosts(), true ) ) {
		return $url;
	}
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	$frag  = (string) wp_parse_url( $url, PHP_URL_FRAGMENT );
	return home_url( ( '' !== $path ? $path : '/' ) . ( '' !== $query ? '?' . $query : '' ) . ( '' !== $frag ? '#' . $frag : '' ) );
}

/**
 * A srcset value with every address fixed ("url 600w, url 300w").
 *
 * @param string $srcset Srcset.
 * @return string
 */
function eob_fix_srcset( $srcset ) {
	$items = array();
	foreach ( explode( ',', (string) $srcset ) as $item ) {
		$bits = preg_split( '/\s+/', trim( $item ), 2 );
		if ( '' !== $bits[0] ) {
			$items[] = eob_fix_url( $bits[0] ) . ( isset( $bits[1] ) ? ' ' . $bits[1] : '' );
		}
	}
	return implode( ', ', $items );
}

/**
 * Fixes the image / link addresses inside HTML (src, srcset, data-src,
 * href, poster): see eob_fix_url().
 *
 * @param string $html HTML.
 * @return string
 */
function eob_fix_html_urls( $html ) {
	$html = (string) $html;
	if ( false === stripos( $html, 'wp.com' ) && false === stripos( $html, 'www.' ) && false === stripos( $html, 'eventorganizersbangkok.com' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#\b(src|srcset|data-src|data-srcset|href|poster)=(["\'])(.*?)\2#i',
		static function ( $m ) {
			$value = html_entity_decode( $m[3], ENT_QUOTES );
			$value = false !== stripos( $m[1], 'srcset' ) ? eob_fix_srcset( $value ) : eob_fix_url( $value );
			return $m[1] . '=' . $m[2] . esc_attr( $value ) . $m[2];
		},
		$html
	);
}

/*
 * Run last, after any plugin that wraps image addresses.
 */
add_filter( 'wp_get_attachment_url', 'eob_fix_url', PHP_INT_MAX );
add_filter(
	'wp_get_attachment_image_src',
	static function ( $image ) {
		if ( is_array( $image ) && isset( $image[0] ) ) {
			$image[0] = eob_fix_url( $image[0] );
		}
		return $image;
	},
	PHP_INT_MAX
);
add_filter(
	'wp_calculate_image_srcset',
	static function ( $sources ) {
		foreach ( (array) $sources as $width => $source ) {
			if ( isset( $source['url'] ) ) {
				$sources[ $width ]['url'] = eob_fix_url( $source['url'] );
			}
		}
		return $sources;
	},
	PHP_INT_MAX
);
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr ) {
		foreach ( array( 'src', 'data-src' ) as $key ) {
			if ( isset( $attr[ $key ] ) ) {
				$attr[ $key ] = eob_fix_url( $attr[ $key ] );
			}
		}
		if ( ! empty( $attr['srcset'] ) ) {
			$attr['srcset'] = eob_fix_srcset( $attr['srcset'] );
		}
		return $attr;
	},
	PHP_INT_MAX
);
add_filter( 'the_content', 'eob_fix_html_urls', PHP_INT_MAX );
add_filter( 'wp_content_img_tag', 'eob_fix_html_urls', PHP_INT_MAX );
add_filter( 'post_thumbnail_html', 'eob_fix_html_urls', PHP_INT_MAX );

/**
 * Where image addresses get rewritten (for the "Image addresses check"):
 * the address settings, and every function hooked on the image hooks, with
 * the plugin / file it comes from.
 *
 * @return array{settings:array,hooks:array}
 */
function eob_image_diagnostic() {
	global $wp_filter;
	$uploads  = wp_upload_dir( null, false );
	$settings = array(
		'home_url()'                    => home_url(),
		'site_url()'                    => site_url(),
		'Uploads URL (wp_upload_dir)'   => (string) $uploads['baseurl'],
		'Settings → Media "upload_url_path"' => (string) get_option( 'upload_url_path' ),
		'Jetpack "Site accelerator" (photon)' => class_exists( 'Jetpack' ) && method_exists( 'Jetpack', 'is_module_active' ) && Jetpack::is_module_active( 'photon' ) ? 'ON' : ( class_exists( 'Jetpack' ) ? 'off' : 'Jetpack not loaded' ),
		'jetpack_photon_url() exists'   => function_exists( 'jetpack_photon_url' ) ? 'yes' : 'no',
	);
	$hooks    = array();
	foreach ( array( 'image_downsize', 'wp_get_attachment_url', 'wp_get_attachment_image_src', 'wp_calculate_image_srcset', 'wp_get_attachment_image_attributes', 'wp_content_img_tag', 'the_content' ) as $hook ) {
		if ( empty( $wp_filter[ $hook ] ) ) {
			continue;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $item ) {
				$fn   = $item['function'];
				$name = '';
				$file = '';
				try {
					if ( is_array( $fn ) ) {
						$name = ( is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0] ) . '::' . $fn[1];
						$ref  = new ReflectionMethod( is_object( $fn[0] ) ? get_class( $fn[0] ) : $fn[0], $fn[1] );
					} elseif ( is_string( $fn ) ) {
						$name = $fn;
						$ref  = false !== strpos( $fn, '::' ) ? new ReflectionMethod( $fn ) : new ReflectionFunction( $fn );
					} else {
						$name = 'closure';
						$ref  = new ReflectionFunction( $fn );
					}
					$file = (string) $ref->getFileName();
				} catch ( ReflectionException $e ) {
					$file = '?';
				}
				$file = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $file ) );
				// Only plugins, mu-plugins and themes: WordPress core is not the cause.
				if ( ! preg_match( '#wp-content/#', $file ) ) {
					continue;
				}
				$hooks[] = array( $hook, (int) $priority, $name, $file );
			}
		}
	}
	return array(
		'settings' => $settings,
		'hooks'    => $hooks,
	);
}

/**
 * How many pages / posts hold CDN or "www." image addresses in their saved
 * text (post_content) and in their Elementor data.
 *
 * @return array<string,int>
 */
function eob_image_address_counts() {
	global $wpdb;
	$own = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	$out = array();
	foreach (
		array(
			'Page text with i0–i3.wp.com'             => array( $wpdb->posts, 'post_content', '%.wp.com/%', "post_type IN ('page','post') AND post_status = 'publish'" ),
			'Page text with www.' . $own              => array( $wpdb->posts, 'post_content', '%www.' . $wpdb->esc_like( $own ) . '%', "post_type IN ('page','post') AND post_status = 'publish'" ),
			'Elementor data with i0–i3.wp.com'        => array( $wpdb->postmeta, 'meta_value', '%.wp.com\\\\/%', "meta_key = '_elementor_data'" ),
			'Elementor data with www.' . $own         => array( $wpdb->postmeta, 'meta_value', '%www.' . $wpdb->esc_like( $own ) . '%', "meta_key = '_elementor_data'" ),
		) as $label => $q
	) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out[ $label ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$q[0]} WHERE {$q[3]} AND {$q[1]} LIKE %s", $q[2] ) );
	}
	return $out;
}

/*
 * Old logo → new red-carpet logo (v0.6.3, extended v0.6.7).
 *
 * The old round black-and-white swirl logo was an image inside the old
 * Elementor pages, next to "We bring your event ideas to life" on 14 pages:
 * Media Library "2021/04/Logo-header.png" (#384). Older copies:
 * "Event-Organizers-Bangkok-3.png" (#2815) and the old site icon
 * "cropped-Event-Organizers-Bangkok-Logo…".
 *
 * - Saved page texts: Tools → EOB tools → "4. Old logo → new logo" swaps
 *   each old-logo <img> for the [eob_logo] shortcode (Preview → Apply →
 *   Undo, inc/logo-swap.php). The converter writes [eob_logo] too
 *   (eob_figure()), so a re-convert or Apply never brings the old logo back.
 * - Display safety net: wherever the site still shows an old-logo image, the
 *   new logo is shown instead.
 * - v0.6.8: [eob_logo] = the official logo "eob-logo-final-black.jpeg" (gold
 *   and red ribbon on black, not edited) as a small LEFT-aligned "logo card"
 *   (rounded corners, thin gold border, soft shadow; 240px wide, 180px on
 *   phones; .eob-logo-card in main.css). From the Media Library once Tools →
 *   EOB tools → 4 → "Add the new logo to the Media Library" has run (JPEG +
 *   WebP versions, alt "Event Organizers Bangkok"); until then from the
 *   theme file assets/img/eob-logo-final-black.jpeg. The cut-out PNG
 *   (eob-logo-red-carpet-cutout.png) is no longer used in page texts: in a
 *   page text it is swapped like the old logo. The header / footer logos are
 *   not touched. A shortcode, not an address, so the text never holds the
 *   staging domain.
 * Nothing is deleted: the old files stay in the Media Library.
 */

const EOB_CARD_LOGO_FILE   = 'assets/img/eob-logo-final-black.jpeg'; // 1254 × 1254, the official logo, unedited.
const EOB_CARD_LOGO_OPTION = 'eob_logo_attachment'; // Media Library ID of that logo (set by the tool).
const EOB_CARD_LOGO_WEBP   = '_eob_webp'; // Attachment meta: width => WebP file name (same folder).

/**
 * Text pieces found in the file names of the logos swapped in page texts
 * (quick search).
 *
 * @return string[]
 */
function eob_old_logo_needles() {
	return array( 'Logo-header', 'Event-Organizers-Bangkok', 'red-carpet-cutout' );
}

/**
 * Is this the theme's cut-out PNG logo (no longer used inside page texts)?
 * Only checked in page texts: the header / footer logos are not touched.
 *
 * @param string $url URL or path.
 * @return bool
 */
function eob_is_cutout_logo( $url ) {
	$file = wp_basename( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) );
	return (bool) preg_match( '/^eob-logo-red-carpet-cutout(?:-\d+)*(?:-\d+x\d+)?\.png$/i', $file );
}

/**
 * Is this the address (or file name) of an old logo image?
 *
 * @param string $url URL or path.
 * @return bool
 */
function eob_is_old_logo( $url ) {
	$file = wp_basename( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) );
	return (bool) preg_match( '/^(?:(?:cropped-)?Event-Organizers-Bangkok(?:-Logo)?|Logo-header)(?:-\d+)*(?:-scaled)?(?:-\d+x\d+)?\.(?:png|jpe?g|webp|gif|svg)$/i', $file );
}

/**
 * The red-carpet logo <img> of the theme (full logo, or the icon when small).
 *
 * @param bool   $small Use the icon.
 * @param string $class CSS class.
 * @return string
 */
function eob_new_logo_img( $small = false, $class = '' ) {
	return sprintf(
		'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" loading="lazy" decoding="async" class="eob-logo-swap%5$s">',
		esc_url( eob_asset_url( $small ? EOB_ICON_FILE : EOB_LOGO_FILE ) ),
		esc_attr__( 'Event Organizers Bangkok', 'eob' ),
		$small ? 240 : 640,
		$small ? 165 : 441,
		'' !== $class ? ' ' . esc_attr( $class ) : ''
	);
}

/**
 * The Media Library ID of the official logo, or 0 (not added yet).
 *
 * @return int
 */
function eob_card_logo_id() {
	$id = (int) get_option( EOB_CARD_LOGO_OPTION, 0 );
	return ( $id && 'attachment' === get_post_type( $id ) ) ? $id : 0;
}

/**
 * The logo in a page text ([eob_logo]): the official logo in a small
 * left-aligned card. WebP first (when made), the JPEG as the fallback.
 *
 * @return string
 */
function eob_content_logo_img() {
	$alt   = esc_attr__( 'Event Organizers Bangkok', 'eob' );
	$sizes = '(max-width: 760px) 180px, 240px';
	$id    = eob_card_logo_id();
	$webp  = '';
	if ( $id && ( $src = wp_get_attachment_image_src( $id, 'full' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
		$srcset = (string) wp_get_attachment_image_srcset( $id, 'full' );
		$files  = get_post_meta( $id, EOB_CARD_LOGO_WEBP, true );
		if ( is_array( $files ) && $files ) {
			$base = trailingslashit( dirname( (string) wp_get_attachment_url( $id ) ) );
			$set  = array();
			foreach ( $files as $w => $file ) {
				$set[] = esc_url( $base . rawurlencode( $file ) ) . ' ' . (int) $w . 'w';
			}
			$webp = '<source type="image/webp" srcset="' . implode( ', ', $set ) . '" sizes="' . $sizes . '">';
		}
		$img = sprintf(
			'<img src="%1$s"%2$s alt="%3$s" width="%4$d" height="%5$d" loading="lazy" decoding="async" class="eob-logo-card__img wp-image-%6$d">',
			esc_url( $src[0] ),
			'' !== $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="' . $sizes . '"' : '',
			$alt,
			(int) $src[1],
			(int) $src[2],
			$id
		);
	} else {
		$img = sprintf( '<img src="%1$s" alt="%2$s" width="1254" height="1254" loading="lazy" decoding="async" class="eob-logo-card__img">', esc_url( eob_asset_url( EOB_CARD_LOGO_FILE ) ), $alt );
	}
	return '<span class="eob-logo-card"><picture>' . $webp . $img . '</picture></span>';
}
add_shortcode( 'eob_logo', 'eob_content_logo_img' );

/**
 * Calls $fn on every old-logo <img> tag of an HTML text.
 *
 * @param string   $html HTML.
 * @param callable $fn   Gets the tag, returns its replacement.
 * @param int      $n    Number of old-logo tags found (out).
 * @return string
 */
function eob_old_logo_map( $html, $fn, &$n = 0 ) {
	$n    = 0;
	$html = (string) $html;
	$hit  = false;
	foreach ( eob_old_logo_needles() as $needle ) {
		$hit = $hit || false !== stripos( $html, $needle );
	}
	if ( ! $hit ) {
		return $html;
	}
	return preg_replace_callback(
		'#<img\b[^>]*>#i',
		static function ( $m ) use ( $fn, &$n ) {
			$src = preg_match( '#\bsrc=(["\'])(.*?)\1#i', $m[0], $s ) ? html_entity_decode( $s[2] ) : '';
			if ( ! eob_is_old_logo( $src ) && ! eob_is_cutout_logo( $src ) ) {
				return $m[0];
			}
			++$n;
			return $fn( $m[0] );
		},
		$html
	);
}

/**
 * Number of old-logo images in an HTML text.
 *
 * @param string $html HTML.
 * @return int
 */
function eob_old_logo_count( $html ) {
	$n = 0;
	eob_old_logo_map( $html, static function ( $tag ) { return $tag; }, $n );
	return $n;
}

/**
 * Display safety net: old-logo <img> tags → the red-carpet logo.
 *
 * @param string $html HTML.
 * @return string
 */
function eob_swap_old_logo( $html ) {
	return eob_old_logo_map( $html, static function () { return eob_content_logo_img(); } );
}
add_filter( 'the_content', 'eob_swap_old_logo', PHP_INT_MAX );
add_filter( 'post_thumbnail_html', 'eob_swap_old_logo', PHP_INT_MAX );
add_filter(
	'wp_get_attachment_image',
	static function ( $html, $id, $size ) {
		$file = (string) get_post_meta( (int) $id, '_wp_attached_file', true );
		if ( '' === $file || ! eob_is_old_logo( $file ) ) {
			return $html;
		}
		$small = is_array( $size ) ? ( (int) $size[0] <= 120 ) : in_array( $size, array( 'thumbnail', 'site_icon' ), true );
		return $small ? eob_new_logo_img( true ) : eob_content_logo_img();
	},
	PHP_INT_MAX,
	3
);

/**
 * The pages / posts (any status but trash) whose saved text holds an old
 * logo image.
 *
 * @return WP_Post[]
 */
function eob_old_logo_pages() {
	global $wpdb;
	$like = array();
	foreach ( eob_old_logo_needles() as $needle ) {
		$like[] = $wpdb->prepare( 'post_content LIKE %s', '%' . $wpdb->esc_like( $needle ) . '%' );
	}
	$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		"SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','private','draft','pending','future') AND post_type IN ('page','post') AND (" . implode( ' OR ', $like ) . ') ORDER BY post_type, post_title'
	);
	return array_values(
		array_filter(
			array_map( 'get_post', (array) $ids ),
			static function ( $p ) {
				return $p && eob_old_logo_count( $p->post_content ) > 0;
			}
		)
	);
}