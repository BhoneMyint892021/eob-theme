<?php
/**
 * Homepage (Design 2, design-reference/design2/index.html).
 *
 * - Converted page (Tools → EOB tools → Apply): the Design 2 layout from
 *   the page's saved layout (meta _eob_layout, inc/layout-home.php).
 * - Admin preview (the "Preview on the site" link of Tools → EOB tools):
 *   the layout made on the fly from the Elementor data, nothing saved.
 * - Not converted yet: the old Elementor layout inside the new header and
 *   footer (as before).
 *
 * The page's only H1 is the hero title.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

$eob_id     = (int) get_queried_object_id();
$eob_layout = $eob_id ? eob_saved_layout( $eob_id ) : null;
if ( eob_is_layout_preview() && $eob_id ) {
	$eob_layout = eob_home_map( eob_el_read( $eob_id ) )['layout'];
}

get_header();
?>
<main id="main" class="site-main<?php echo $eob_layout ? ' eob-l' : ''; ?>">
	<?php if ( eob_is_layout_preview() ) : ?>
		<p class="preview-note"><?php esc_html_e( 'Preview of the converted Home page (made from the Elementor data, nothing saved yet). Only you see this.', 'eob' ); ?></p>
	<?php endif; ?>
	<?php
	if ( $eob_layout && 'home' === $eob_layout['type'] ) {
		eob_home_render( $eob_layout );
	} else {
		while ( have_posts() ) {
			the_post();
			if ( eob_is_elementor_page() ) {
				the_content();
			} else {
				?>
				<article <?php post_class( 'container page-body' ); ?>>
					<h1 class="page-title"><?php the_title(); ?></h1>
					<div class="prose"><?php the_content(); ?></div>
				</article>
				<?php
			}
		}
	}
	?>
</main>
<?php
get_footer();
