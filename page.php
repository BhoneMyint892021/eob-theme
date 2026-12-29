<?php
/**
 * Default page template.
 *
 * - A page with a Design 2 layout (the Contact page once converted, or its
 *   admin preview from Tools → EOB tools): that layout
 *   (inc/layout-contact.php), with the page title as the only H1.
 * - The Blog page (/blog/, inc/blog.php): breadcrumb, H1, its own text,
 *   then every published post as cards, newest first, 12 per page.
 * - A category page (Events…, inc/layout-category.php): ivory top with the
 *   title as the only H1, filter, sub-page cards, then all the page text.
 * - A sub-page of the Events or Services menu (inc/subpage.php): black top
 *   with the title as the only H1, then the text as bands.
 * - A sub-page of the Video gallery menu (inc/video-gallery.php): the top
 *   as before, then the videos as a grid with a pop-up player.
 * - Else the title as the only H1, then the page text (converted pages hold
 *   clean HTML; not-yet-converted pages show Elementor's old plain text).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

$eob_layout = eob_page_layout( (int) get_queried_object_id() );

get_header();
?>
<main id="main" class="site-main<?php echo $eob_layout ? ' eob-l' : ''; ?>">
	<?php if ( $eob_layout && eob_is_layout_preview() ) : ?>
		<p class="preview-note"><?php esc_html_e( 'Preview of the converted page (made from the Elementor data, nothing saved yet). Only you see this.', 'eob' ); ?></p>
	<?php endif; ?>
	<?php
	while ( have_posts() ) :
		the_post();
		if ( $eob_layout && 'contact' === $eob_layout['type'] ) :
			eob_contact_render( $eob_layout );
		elseif ( eob_is_elementor_page() ) :
			the_content();
		elseif ( eob_is_blog_page( get_the_ID() ) ) :
			eob_blog_render(); // Blog page: breadcrumb, H1, its text, then every post as cards, 12 per page (inc/blog.php).
		elseif ( eob_page_is_category( get_the_ID() ) ) :
			eob_category_render(); // Category page: ivory top, filter, cards, then all the page text (inc/layout-category.php).
		elseif ( eob_subpage_parent( get_the_ID() ) || EOB_SUBPAGE_TEMPLATE === get_page_template_slug() ) :
			eob_subpage_render(); // Events / Services sub-page: dark luxe bands (inc/subpage.php).
		elseif ( eob_job_form_of( get_the_ID() ) ) :
			eob_job_render(); // For Managers / For Performers: side panel + the theme's hiring form (inc/job-form.php).
		elseif ( eob_is_about_page( get_the_ID() ) || EOB_ABOUT_TEMPLATE === get_page_template_slug() ) :
			eob_about_render(); // About pages: cream top, side menu, sections, dark conclusion box (inc/about.php).
		elseif ( eob_vgallery_parent( get_the_ID() ) || EOB_VGALLERY_TEMPLATE === get_page_template_slug() ) :
			eob_vgallery_render(); // Video gallery sub-page: video grid + pop-up player (inc/video-gallery.php).
		else :
			?>
			<article <?php post_class( 'container page-body' ); ?>>
				<h1 class="page-title"><?php echo esc_html( eob_title() ); ?></h1>
				<div class="prose">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endif;
	endwhile;
	?>
</main>
<?php
get_footer();
