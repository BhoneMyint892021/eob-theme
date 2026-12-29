<?php
/**
 * Tools → EOB tools → 7. Image check (v0.19.4). READ-ONLY: changes nothing.
 *
 * For every published page and post (and the post category archives), the
 * admin's own browser loads the page as visitors get it, puts it in a hidden
 * 1440 px wide frame with all scripts removed (no tracking, no lazy-load
 * script), and measures every image as it is laid out on desktop:
 * - the page, where the image sits (the CSS classes around it), file name,
 *   attachment ID, the original file's width × height (Media Library);
 * - the size in the src (thumbnail / medium / medium_large / large / full /
 *   custom) and its width;
 * - the width it is shown at on a 1440 px desktop (measured, CSS px);
 * - the width a retina (2×) screen loads, worked out from srcset + sizes
 *   like a browser does;
 * - status: OK (loaded ≥ shown × 2), FIX (code) (a bigger size of the same
 *   file exists but is not used), TOO SMALL (the original file is smaller
 *   than shown × 1.5), OK (largest file) (the biggest file is used and is at
 *   least 1.5 ×), NOT SHOWN (hidden on desktop, e.g. a closed pop-up);
 * - Photon (i0.wp.com) or a lazy-load placeholder (data-src, data: image);
 *   loading / fetchpriority; the alt text as printed (v0.19.7; "(empty)" is
 *   right for the YouTube thumbnails of the video cards, decorative).
 * Images of the header, footer and the bottom band are listed once ("All
 * pages"). CSS background images are listed too. "Download CSV" saves the
 * table. The server part only looks files up in the Media Library
 * (admin-ajax, nonce, manage_options).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pages to check: published pages and posts, and the category archives
 * that have posts.
 *
 * @return array<int,array{title:string,url:string,type:string}>
 */
function eob_imgcheck_targets() {
	$out   = array();
	$posts = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'type'       => 'ASC',
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);
	foreach ( $posts as $p ) {
		$out[] = array(
			'title' => wp_strip_all_tags( get_the_title( $p ) ),
			'url'   => get_permalink( $p ),
			'type'  => $p->post_type,
		);
	}
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $cat ) {
		$out[] = array(
			'title' => wp_strip_all_tags( $cat->name ) . ' (category)',
			'url'   => get_category_link( $cat ),
			'type'  => 'category',
		);
	}
	return $out;
}

/**
 * What the Media Library knows about an image address.
 *
 * @param string $url Image address (as in the page).
 * @param int    $id  Attachment ID from the img class (wp-image-N), or 0.
 * @return array
 */
function eob_imgcheck_info( $url, $id = 0 ) {
	$clean = function_exists( 'eob_fix_url' ) ? eob_fix_url( $url ) : $url;
	$clean = preg_replace( '/[?#].*$/', '', (string) $clean );
	$name  = wp_basename( (string) $clean );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		$id   = 0;
		$base = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', (string) $clean );
		$try  = array( $base, preg_replace( '/(\.[a-z0-9]+)$/i', '-scaled$1', $base ) );
		foreach ( $try as $u ) {
			$id = (int) attachment_url_to_postid( $u );
			if ( $id ) {
				break;
			}
		}
	}
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return array(
			'id'   => 0,
			'name' => $name,
		);
	}
	$meta  = wp_get_attachment_metadata( $id );
	$meta  = is_array( $meta ) ? $meta : array();
	$full  = wp_basename( (string) ( $meta['file'] ?? get_attached_file( $id ) ) );
	$ow    = (int) ( $meta['width'] ?? 0 );
	$oh    = (int) ( $meta['height'] ?? 0 );
	$sizes = array();
	$size  = '';
	$sw    = 0;
	if ( $name === $full ) {
		$size = 'full';
		$sw   = $ow;
	}
	if ( ! empty( $meta['original_image'] ) && $name === wp_basename( (string) $meta['original_image'] ) ) {
		$size = 'original (unscaled upload)';
		$sw   = 0;
	}
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $sname => $s ) {
		$w       = (int) ( $s['width'] ?? 0 );
		$sizes[] = array(
			'name' => (string) $sname,
			'w'    => $w,
		);
		if ( '' === $size && isset( $s['file'] ) && $name === $s['file'] ) {
			$size = (string) $sname;
			$sw   = $w;
		}
	}
	if ( '' === $size ) {
		$size = 'custom';
		if ( preg_match( '/-(\d+)x\d+\.[a-z0-9]+$/i', $name, $m ) ) {
			$sw = (int) $m[1];
		}
	}
	$max = $ow;
	foreach ( $sizes as $s ) {
		$max = max( $max, $s['w'] );
	}
	return array(
		'id'     => (int) $id,
		'name'   => $name,
		'file'   => $full,
		'ow'     => $ow,
		'oh'     => $oh,
		'size'   => $size,
		'sw'     => (int) $sw,
		'max'    => (int) $max,
		'scaled' => ! empty( $meta['original_image'] ),
		'sizes'  => $sizes,
	);
}

add_action(
	'wp_ajax_eob_imgcheck',
	static function () {
		check_ajax_referer( 'eob_imgcheck', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$items = json_decode( (string) wp_unslash( $_POST['items'] ?? '[]' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded, then every value cast below.
		$out   = array();
		foreach ( is_array( $items ) ? array_slice( $items, 0, 400 ) : array() as $item ) {
			$url = esc_url_raw( (string) ( $item['u'] ?? '' ) );
			if ( '' !== $url ) {
				$out[ (string) $item['u'] ] = eob_imgcheck_info( $url, absint( $item['id'] ?? 0 ) );
			}
		}
		wp_send_json_success( $out );
	}
);

/**
 * The Image check section of Tools → EOB tools.
 */
function eob_imgcheck_section() {
	$sizes = array();
	foreach ( wp_get_registered_image_subsizes() as $name => $s ) {
		$sizes[] = $name . ' ' . (int) $s['width'] . '×' . (int) $s['height'] . ( ! empty( $s['crop'] ) ? ' (crop)' : '' );
	}
	$data = array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'eob_imgcheck' ),
		'targets' => eob_imgcheck_targets(),
	);
	?>
	<h2 id="eob-imgcheck"><?php esc_html_e( '7. Image check (read-only)', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'Finds blurry images. Your browser opens every published page and post in a hidden 1440 px wide frame (scripts removed: no tracking, no lazy-load script) and measures every image as shown on desktop. Then it compares with the files in the Media Library. Nothing is changed or saved. Takes about 1–3 minutes; keep this tab open.', 'eob' ); ?></p>
	<p><strong><?php esc_html_e( 'Status:', 'eob' ); ?></strong>
		<?php esc_html_e( 'OK = a retina (2×) screen gets a file at least twice the shown width. FIX (code) = a bigger size of the same file exists but is not used (the theme can fix it). TOO SMALL = the original file is smaller than 1.5 × the shown width (a bigger photo is needed). OK (largest file) = the biggest file is used and is at least 1.5 ×. NOT SHOWN = hidden on desktop (e.g. a pop-up).', 'eob' ); ?>
	</p>
	<p><strong><?php esc_html_e( 'Image sizes registered now:', 'eob' ); ?></strong> <code><?php echo esc_html( implode( ' · ', $sizes ) ); ?></code>
		· <?php echo esc_html( sprintf( /* translators: %s: width in px or "off". */ __( 'big image scaling: %s', 'eob' ), (string) ( apply_filters( 'big_image_size_threshold', 2560, array( 0, 0 ), '', 0 ) ?: 'off' ) ) ); ?></p>
	<p>
		<button type="button" class="button button-primary" id="eob-ic-run"><?php esc_html_e( 'Run image check', 'eob' ); ?></button>
		<button type="button" class="button" id="eob-ic-csv" disabled><?php esc_html_e( 'Download CSV', 'eob' ); ?></button>
		<label style="margin-left:12px"><input type="checkbox" id="eob-ic-bad"> <?php esc_html_e( 'Only FIX (code) and TOO SMALL', 'eob' ); ?></label>
		<span id="eob-ic-progress" style="margin-left:12px"></span>
	</p>
	<p id="eob-ic-sum"></p>
	<div style="overflow:auto;max-height:70vh">
		<table class="widefat striped" id="eob-ic-table" style="font-size:12px">
			<thead><tr>
				<th><?php esc_html_e( 'Page', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Where', 'eob' ); ?></th>
				<th><?php esc_html_e( 'File', 'eob' ); ?></th>
				<th><?php esc_html_e( 'ID', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Original W×H', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Size in src (width)', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Shown on desktop', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Loaded on retina', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Biggest file', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Status', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Photon / placeholder', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Loading', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Alt text', 'eob' ); ?></th>
			</tr></thead>
			<tbody></tbody>
		</table>
	</div>
	<iframe id="eob-ic-frame" title="image check" aria-hidden="true" tabindex="-1" style="position:absolute;left:-20000px;top:0;width:1440px;height:900px;border:0;visibility:hidden"></iframe>
	<script>
	window.eobImgCheck = <?php echo wp_json_encode( $data ); ?>;
	</script>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'tools_page_' . EOB_TOOLS_SLUG !== $hook ) {
			return;
		}
		$file = '/assets/js/admin-image-check.js';
		wp_enqueue_script( 'eob-image-check', EOB_URI . $file, array(), (string) filemtime( EOB_DIR . $file ), true );
	}
);
