<?php
/**
 * Event Organizers Bangkok theme bootstrap.
 *
 * Only loads the files in /inc. Each file has one job, see README.md.
 * Built on the BTH theme engine (bangkoktreasurehunts.com).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

define( 'EOB_DIR', get_template_directory() );
define( 'EOB_URI', get_template_directory_uri() );

/** Page templates (relative to the theme folder). Files come in build step 2. */
define( 'EOB_CONTACT_TEMPLATE', 'templates/template-contact.php' );
define( 'EOB_HUB_TEMPLATE', 'templates/template-hub.php' );
define( 'EOB_VIDEOS_TEMPLATE', 'templates/template-videos.php' );

/** Slug of the contact page (the "Free quote" links go there). */
define( 'EOB_CONTACT_SLUG', 'event-organizer-contact' );

require EOB_DIR . '/inc/setup.php';
require EOB_DIR . '/inc/helpers.php';
require EOB_DIR . '/inc/contact-settings.php';
require EOB_DIR . '/inc/reviews-data.php'; // Home review ribbon: the review texts (word for word).
require EOB_DIR . '/inc/menu.php';
require EOB_DIR . '/inc/assets.php';
require EOB_DIR . '/inc/gtm.php';
require EOB_DIR . '/inc/images.php'; // Image addresses: local uploads URL, never the i0.wp.com CDN.
require EOB_DIR . '/inc/elementor-read.php'; // Reads a page's Elementor data (read-only; works with Elementor off).
require EOB_DIR . '/inc/layout-home.php'; // Home page: Design 2 layout, mapping, preview.
require EOB_DIR . '/inc/layout-contact.php'; // Contact page: Design 2 layout; eob_page_layout().
require EOB_DIR . '/inc/layout-category.php'; // Category pages (Events): ivory top, filter, sub-page cards, page text.
require EOB_DIR . '/inc/category-text.php'; // Events + Services: the text under the cards (sticky side menu + bottom part).
require EOB_DIR . '/inc/subpage.php'; // Events / Services sub-pages: dark luxe bands.
require EOB_DIR . '/inc/video-gallery.php'; // Video gallery sub-pages: video grid, filter, pop-up player; "Videos" box.
require EOB_DIR . '/inc/about.php'; // About pages: side menu + clean sections.
require EOB_DIR . '/inc/job-form.php'; // For Managers / For Performers: the theme's hiring forms (uploads, email).
require EOB_DIR . '/inc/contact-form.php'; // The theme's quote form (BTH engine).
require EOB_DIR . '/inc/video.php'; // [eob_video] click-to-play YouTube box.
require EOB_DIR . '/inc/blog.php'; // Blog: /blog/ post list, single posts, category archives (post cards).

if ( is_admin() ) {
	require EOB_DIR . '/inc/convert.php'; // Tools → EOB tools: Elementor converter (Preview, Apply, Undo).
	require EOB_DIR . '/inc/elementor-check.php'; // Tools → EOB tools: Elementor leftovers check (read-only).
	require EOB_DIR . '/inc/logo-swap.php'; // Tools → EOB tools: old logo → new logo (Preview, Apply, Undo).
	require EOB_DIR . '/inc/seo-text.php'; // Tools → EOB tools: approved Rank Math title / description changes (Preview → Apply → Undo).
	require EOB_DIR . '/inc/seo-check.php'; // Tools → EOB tools: SEO check (read-only).
	require EOB_DIR . '/inc/link-check.php'; // Tools → EOB tools: Broken links check (read-only).
	require EOB_DIR . '/inc/image-check.php'; // Tools → EOB tools: Image check (read-only, finds blurry images).
	require EOB_DIR . '/inc/category-admin.php'; // "Category card" box (short line, group) + Tools → EOB tools: card photos → WebP.
}
