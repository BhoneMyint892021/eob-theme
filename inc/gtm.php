<?php
/**
 * Google Tag Manager (from the BTH theme): loaded only when Customize → EOB
 * contact → "Google Tag Manager ID" holds a valid ID (GTM-XXXXXXX). The
 * theme prints no other tag: Analytics, Ads and pixels are set up inside
 * GTM, from the events assets/js/main.js pushes to the dataLayer.
 *
 * While the GTM4WP plugin is active, leave the theme's ID empty: GTM must
 * never load twice.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', 'eob_gtm_head', 1 );
/**
 * The GTM snippet, as high in the <head> as possible.
 */
function eob_gtm_head() {
	$id = eob_gtm_id();
	if ( '' === $id || is_customize_preview() ) {
		return;
	}
	?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $id ); ?>');</script>
	<?php
}

add_action( 'wp_body_open', 'eob_gtm_body', 1 );
/**
 * The GTM <noscript> fallback, right after <body>.
 */
function eob_gtm_body() {
	$id = eob_gtm_id();
	if ( '' === $id || is_customize_preview() ) {
		return;
	}
	printf(
		'<noscript><iframe src="%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
		esc_url( 'https://www.googletagmanager.com/ns.html?id=' . rawurlencode( $id ) )
	);
}
