<?php
/**
 * Tools → "EOB tools" → "Elementor leftovers check" (from BTH's
 * inc/elementor-check.php). Changes nothing. Run it before and after
 * converting.
 *
 * Lists:
 * 1. every published page and post whose Elementor data holds widgets that
 *    show nothing once Elementor is off (forms, post lists, carousels,
 *    sliders, menus, maps, video playlists, shortcodes, templates…), plus
 *    the add-on widgets (ElementsKit, Ultimate Addons…) the converter could
 *    not read any text from;
 * 2. published pages whose current text (what shows now, without
 *    Elementor) is under 40 words — not the Home page or the blog page,
 *    which a template fills.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Pages under this many words are listed. */
define( 'EOB_SHORT_PAGE_WORDS', 40 );

/**
 * Elementor widgets that show nothing without Elementor: type => label.
 *
 * @return array<string,string>
 */
function eob_check_empty_widgets() {
	return array(
		'form'                 => __( 'Form', 'eob' ),
		'login'                => __( 'Login form', 'eob' ),
		'posts'                => __( 'Posts', 'eob' ),
		'loop-grid'            => __( 'Loop grid', 'eob' ),
		'loop-carousel'        => __( 'Loop carousel', 'eob' ),
		'archive-posts'        => __( 'Archive posts', 'eob' ),
		'gallery'              => __( 'Gallery', 'eob' ),
		'image-carousel'       => __( 'Image carousel', 'eob' ),
		'media-carousel'       => __( 'Media carousel', 'eob' ),
		'slides'               => __( 'Slides', 'eob' ),
		'testimonial-carousel' => __( 'Testimonial carousel', 'eob' ),
		'reviews'              => __( 'Reviews', 'eob' ),
		'nav-menu'             => __( 'Nav menu', 'eob' ),
		'google_maps'          => __( 'Map', 'eob' ),
		'video'                => __( 'Video', 'eob' ),
		'video-playlist'       => __( 'Video playlist', 'eob' ),
		'shortcode'            => __( 'Shortcode', 'eob' ),
		'template'             => __( 'Template', 'eob' ),
		'social-icons'         => __( 'Social icons', 'eob' ),
		'share-buttons'        => __( 'Share buttons', 'eob' ),
		'price-table'          => __( 'Price table', 'eob' ),
		'countdown'            => __( 'Countdown', 'eob' ),
	);
}

/**
 * Counts the listed widgets (and every add-on widget) in a post's
 * Elementor data.
 *
 * @param array             $elements Elements.
 * @param array<string,int> $found    Counts, by reference.
 */
function eob_check_walk( $elements, &$found ) {
	$types = eob_check_empty_widgets();
	foreach ( (array) $elements as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		$type = (string) ( $el['widgetType'] ?? '' );
		if ( 'widget' === ( $el['elType'] ?? '' ) ) {
			if ( isset( $types[ $type ] ) ) {
				$found[ $types[ $type ] ] = ( $found[ $types[ $type ] ] ?? 0 ) + 1;
			} elseif ( preg_match( '/^(?:ekit|elementskit|uael|hfe|uae)[-_]/i', $type ) ) {
				/* translators: %s: widget type. */
				$label           = sprintf( __( 'Add-on widget %s', 'eob' ), $type );
				$found[ $label ] = ( $found[ $label ] ?? 0 ) + 1;
			}
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			eob_check_walk( $el['elements'], $found );
		}
	}
}

/**
 * Runs the check.
 *
 * @return array{checked:int,elementor:int,widgets:array,short:array}
 */
function eob_check_run() {
	$ids    = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$result = array(
		'checked'   => count( $ids ),
		'elementor' => 0,
		'widgets'   => array(),
		'short'     => array(),
	);
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$found = array();
		if ( metadata_exists( 'post', $id, '_elementor_data' ) ) {
			++$result['elementor'];
			eob_check_walk( eob_el_elements( $id ), $found );
		}
		$row = array(
			'post'      => $post,
			'widgets'   => $found,
			'words'     => eob_words( (string) $post->post_content ),
			'converted' => function_exists( 'eob_convert_done' ) && eob_convert_done( $id ),
		);
		if ( $found ) {
			$result['widgets'][] = $row;
		}
		$templated = (int) get_option( 'page_on_front' ) === (int) $id || (int) get_option( 'page_for_posts' ) === (int) $id || 'blog' === $post->post_name;
		if ( 'page' === $post->post_type && ! $templated && $row['words'] < EOB_SHORT_PAGE_WORDS ) {
			$result['short'][] = $row;
		}
	}
	return $result;
}

/**
 * The section on the Tools page (its own form: read-only).
 */
function eob_check_section() {
	$run = isset( $_POST['eob_check_run'] ) && check_admin_referer( 'eob_check', 'eob_check_nonce' );
	?>
	<h2 id="eob-check"><?php esc_html_e( '2. Elementor leftovers check', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'Changes nothing. Lists the Elementor widgets that show nothing without Elementor (forms, sliders, carousels, post lists, menus, maps, videos, shortcodes, add-on widgets…) and the pages whose text is under 40 words. Run it before and after converting.', 'eob' ); ?></p>
	<form method="post" action="#eob-check">
		<?php wp_nonce_field( 'eob_check', 'eob_check_nonce' ); ?>
		<?php submit_button( __( 'Run the leftovers check', 'eob' ), 'secondary', 'eob_check_run', false ); ?>
	</form>
	<?php
	if ( ! $run ) {
		return;
	}
	$r      = eob_check_run();
	$report = array( 'EOB leftovers check — ' . wp_date( 'j M Y H:i' ) );
	?>
	<p>
		<?php
		/* translators: 1: checked, 2: with Elementor data, 3: with widgets, 4: short. */
		printf( esc_html__( '%1$d published pages and posts checked · %2$d with Elementor data · %3$d with widgets to look at · %4$d pages under 40 words.', 'eob' ), (int) $r['checked'], (int) $r['elementor'], count( $r['widgets'] ), count( $r['short'] ) );
		?>
	</p>
	<h3><?php esc_html_e( 'Widgets that show nothing without Elementor', 'eob' ); ?></h3>
	<?php if ( $r['widgets'] ) : ?>
		<table class="widefat striped" style="max-width:1200px">
			<thead><tr><th><?php esc_html_e( 'Page', 'eob' ); ?></th><th><?php esc_html_e( 'Widgets', 'eob' ); ?></th><th><?php esc_html_e( 'Words now', 'eob' ); ?></th><th><?php esc_html_e( 'Converted', 'eob' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $r['widgets'] as $row ) : ?>
					<?php
					$list = array();
					foreach ( $row['widgets'] as $label => $count ) {
						$list[] = $label . ' × ' . (int) $count;
					}
					$path     = wp_make_link_relative( get_permalink( $row['post'] ) );
					$report[] = $path . ' — ' . implode( ', ', $list );
					?>
					<tr>
						<td><strong><?php echo esc_html( get_the_title( $row['post'] ) ); ?></strong><br><a href="<?php echo esc_url( get_permalink( $row['post'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $path ); ?></a> · <a href="<?php echo esc_url( get_edit_post_link( $row['post']->ID ) ); ?>"><?php esc_html_e( 'Edit', 'eob' ); ?></a></td>
						<td><?php echo esc_html( implode( ', ', $list ) ); ?></td>
						<td><?php echo (int) $row['words']; ?></td>
						<td><?php echo $row['converted'] ? '✓' : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p><?php esc_html_e( 'None.', 'eob' ); ?></p>
	<?php endif; ?>
	<h3><?php esc_html_e( 'Pages under 40 words (current text)', 'eob' ); ?></h3>
	<?php if ( $r['short'] ) : ?>
		<ul style="list-style:disc;padding-left:20px">
			<?php foreach ( $r['short'] as $row ) : ?>
				<?php
				$path     = wp_make_link_relative( get_permalink( $row['post'] ) );
				$report[] = $path . ' — ' . (int) $row['words'] . ' words';
				?>
				<li><a href="<?php echo esc_url( get_permalink( $row['post'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $row['post'] ) . ' (' . $path . ')' ); ?></a>: <?php echo (int) $row['words']; ?> <?php esc_html_e( 'words', 'eob' ); ?><?php echo $row['converted'] ? '' : ' — ' . esc_html__( 'not converted yet', 'eob' ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'None.', 'eob' ); ?></p>
	<?php endif; ?>
	<h3><?php esc_html_e( 'Report to send to client', 'eob' ); ?></h3>
	<textarea readonly rows="8" style="width:100%;max-width:1200px;font-family:monospace" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $report ) ); ?></textarea>
	<?php
}

/**
 * Tools → EOB tools → "3. Image addresses check" (read-only): where the
 * i0.wp.com / "www." image addresses come from (settings, plugins hooked on
 * the image functions, saved page texts, Elementor data), and a test of
 * one Media Library image address before and after the theme's fix.
 */
function eob_images_section() {
	$run = isset( $_POST['eob_img_run'] ) && check_admin_referer( 'eob_img', 'eob_img_nonce' );
	?>
	<h2 id="eob-images"><?php esc_html_e( '3. Image addresses check', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'Changes nothing. Shows where the broken photo addresses (i0.wp.com image CDN, "www." in front of the staging domain) come from. The theme already shows every image with the local address (inc/images.php).', 'eob' ); ?></p>
	<form method="post" action="#eob-images">
		<?php wp_nonce_field( 'eob_img', 'eob_img_nonce' ); ?>
		<?php submit_button( __( 'Run the image addresses check', 'eob' ), 'secondary', 'eob_img_run', false ); ?>
	</form>
	<?php
	if ( ! $run ) {
		return;
	}
	$diag   = eob_image_diagnostic();
	$counts = eob_image_address_counts();
	$report = array( 'EOB image addresses check — ' . wp_date( 'j M Y H:i' ) );
	// One real image: its address as WordPress (and plugins) make it, and after the theme's fix.
	$sample = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	?>
	<h3><?php esc_html_e( 'Settings', 'eob' ); ?></h3>
	<table class="widefat striped" style="max-width:1100px"><tbody>
		<?php foreach ( $diag['settings'] as $label => $value ) : ?>
			<?php $report[] = $label . ': ' . ( '' !== $value ? $value : '(empty)' ); ?>
			<tr><th style="width:340px"><?php echo esc_html( $label ); ?></th><td><code><?php echo esc_html( '' !== $value ? $value : '(empty)' ); ?></code></td></tr>
		<?php endforeach; ?>
		<?php if ( $sample ) : ?>
			<?php
			remove_filter( 'wp_get_attachment_url', 'eob_fix_url', PHP_INT_MAX );
			$raw = (string) wp_get_attachment_url( $sample[0] );
			add_filter( 'wp_get_attachment_url', 'eob_fix_url', PHP_INT_MAX );
			$src      = wp_get_attachment_image_src( $sample[0], 'large' );
			$report[] = 'Sample image address before the theme fix: ' . $raw;
			$report[] = 'Sample image address shown by the theme: ' . ( $src ? $src[0] : '' );
			?>
			<tr><th><?php esc_html_e( 'One Media Library image, address before the theme’s fix', 'eob' ); ?></th><td><code><?php echo esc_html( $raw ); ?></code></td></tr>
			<tr><th><?php esc_html_e( 'Same image as the theme shows it now', 'eob' ); ?></th><td><code><?php echo esc_html( $src ? $src[0] : '' ); ?></code></td></tr>
		<?php endif; ?>
	</tbody></table>

	<h3><?php esc_html_e( 'Plugins / theme code hooked on the image functions', 'eob' ); ?></h3>
	<p><?php esc_html_e( 'Whatever adds i0.wp.com is in this list (WordPress itself is left out). The theme’s own fix is in themes/eob/inc/images.php.', 'eob' ); ?></p>
	<table class="widefat striped" style="max-width:1100px">
		<thead><tr><th><?php esc_html_e( 'Hook', 'eob' ); ?></th><th><?php esc_html_e( 'Priority', 'eob' ); ?></th><th><?php esc_html_e( 'Function', 'eob' ); ?></th><th><?php esc_html_e( 'File', 'eob' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $diag['hooks'] as $row ) : ?>
				<?php $report[] = implode( ' | ', $row ); ?>
				<tr><td><?php echo esc_html( $row[0] ); ?></td><td><?php echo (int) $row[1]; ?></td><td><code><?php echo esc_html( $row[2] ); ?></code></td><td><code><?php echo esc_html( $row[3] ); ?></code></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h3><?php esc_html_e( 'Pages whose text holds the OLD swirl logo (shown as the red-carpet logo by the theme)', 'eob' ); ?></h3>
	<?php $old = eob_old_logo_pages(); ?>
	<?php $report[] = 'Old logo in the text of: ' . ( $old ? implode( ', ', array_map( static function ( $p ) { return wp_make_link_relative( get_permalink( $p ) ); }, $old ) ) : 'none' ); ?>
	<?php if ( $old ) : ?>
		<ul style="list-style:disc;padding-left:20px">
			<?php foreach ( $old as $p ) : ?>
				<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $p ) . ' (' . wp_make_link_relative( get_permalink( $p ) ) . ')' ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'None.', 'eob' ); ?></p>
	<?php endif; ?>
	<p><?php esc_html_e( 'Pages with a Design 2 layout (Home, Contact) are also covered: any old-logo image they show is swapped too.', 'eob' ); ?></p>

	<h3><?php esc_html_e( 'Saved addresses (published pages and posts)', 'eob' ); ?></h3>
	<table class="widefat striped" style="max-width:1100px"><tbody>
		<?php foreach ( $counts as $label => $count ) : ?>
			<?php $report[] = $label . ': ' . (int) $count; ?>
			<tr><th style="width:340px"><?php echo esc_html( $label ); ?></th><td><?php echo (int) $count; ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>
	<h3><?php esc_html_e( 'Report to send', 'eob' ); ?></h3>
	<textarea readonly rows="10" style="width:100%;max-width:1100px;font-family:monospace" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $report ) ); ?></textarea>
	<?php
}
