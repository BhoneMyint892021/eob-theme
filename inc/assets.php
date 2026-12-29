<?php
/**
 * CSS / JS / font loading (from the BTH theme).
 *
 * One stylesheet and one deferred script (no jQuery). Every file is
 * versioned with its modification date, so the "?ver=" changes on each
 * deploy and browsers / Breeze / Varnish fetch the new file.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version string for a theme file: its last-modified timestamp.
 *
 * @param string $relative_path Path inside the theme.
 * @return string
 */
function eob_asset_version( $relative_path ) {
	$file = EOB_DIR . '/' . ltrim( $relative_path, '/' );
	if ( is_readable( $file ) ) {
		return (string) filemtime( $file );
	}
	return (string) wp_get_theme( get_template() )->get( 'Version' );
}

/**
 * Public URL of a theme file.
 *
 * @param string $relative_path Path inside the theme.
 * @return string
 */
function eob_asset_url( $relative_path ) {
	return EOB_URI . '/' . ltrim( $relative_path, '/' );
}

/**
 * Page data for the tracking events (main.js): the page type. No personal
 * data.
 *
 * @return array{page_type:string}
 */
function eob_track_page() {
	$type = 'other';
	if ( is_front_page() ) {
		$type = 'home';
	} elseif ( is_singular( 'page' ) ) {
		$types = array(
			EOB_CONTACT_TEMPLATE => 'contact',
			EOB_HUB_TEMPLATE     => 'hub',
			EOB_VIDEOS_TEMPLATE  => 'videos',
		);
		$type  = $types[ get_page_template_slug( get_queried_object_id() ) ] ?? ( eob_page_is_contact( get_queried_object_id() ) ? 'contact' : 'page' );
	} elseif ( eob_is_blog_context() ) {
		$type = 'blog';
	}
	return array( 'page_type' => $type );
}

add_action( 'wp_enqueue_scripts', 'eob_enqueue_assets' );
/**
 * Enqueues the one stylesheet and the one script of the theme.
 */
function eob_enqueue_assets() {
	wp_enqueue_style( 'eob-main', eob_asset_url( 'assets/css/main.css' ), array(), eob_asset_version( 'assets/css/main.css' ) );

	wp_enqueue_script(
		'eob-main',
		eob_asset_url( 'assets/js/main.js' ),
		array(),
		eob_asset_version( 'assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'eob-main',
		'EOB',
		array(
			'track' => eob_track_page(),
		)
	);
}

add_action( 'wp_enqueue_scripts', 'eob_dequeue_block_styles', 100 );
/**
 * "classic-theme-styles" is not needed (the theme styles its own buttons).
 */
function eob_dequeue_block_styles() {
	wp_dequeue_style( 'classic-theme-styles' );
}

add_action( 'wp_head', 'eob_preload_fonts', 2 );
/**
 * Preloads the two fonts every page shows above the fold (only if the files
 * are present). The URL is exactly the one main.css asks for, so the
 * browser uses the preloaded file.
 */
function eob_preload_fonts() {
	foreach ( array( 'assets/fonts/cormorant-garamond-latin.woff2', 'assets/fonts/figtree-latin.woff2' ) as $font ) {
		if ( is_readable( EOB_DIR . '/' . $font ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( eob_asset_url( $font ) ) );
		}
	}
}
