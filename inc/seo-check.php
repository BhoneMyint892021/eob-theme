<?php
/**
 * Tools → EOB tools → 9. SEO check (v0.19.8). READ-ONLY: changes nothing.
 *
 * For every published page and post, the admin's browser loads the page as
 * visitors get it and reads: HTTP answer (200 / redirect / 404), the SEO
 * title and meta description as printed by Rank Math (with lengths), H1s,
 * canonical, robots, Rank Math schema types, og:image, internal links (and
 * which of them are broken), real photos without alt text (Media Library
 * images; not the YouTube card thumbnails, not icons). The server adds, per
 * page, the word counts: the original Elementor text (_elementor_data, the
 * same count as the converter Preview, approved removals left out) and the
 * text in the page now. Flags: empty / duplicate title or description,
 * title > 60, description > 160 characters, not exactly one H1, words more
 * than 5% lower, photos without alt, broken links, no schema, no og:image.
 * Totals at the top; "Download CSV" saves the table.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pages to check: every published page and post.
 *
 * @return array<int,array{id:int,title:string,url:string,type:string}>
 */
function eob_seocheck_targets() {
	$out = array();
	foreach ( get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'  => true,
		)
	) as $p ) {
		$out[] = array(
			'id'    => (int) $p->ID,
			'title' => wp_strip_all_tags( get_the_title( $p ) ),
			'url'   => get_permalink( $p ),
			'type'  => $p->post_type,
		);
	}
	return $out;
}

/**
 * Word counts of a page: original Elementor text vs now.
 *
 * @param int $id Page ID.
 * @return array
 */
function eob_seocheck_words( $id ) {
	$post = get_post( $id );
	$out  = array(
		'before'   => 0,
		'expected' => 0,
		'now'      => 0,
		'kept'     => 0,
		'converted' => function_exists( 'eob_convert_done' ) ? eob_convert_done( $id ) : false,
		'note'     => '',
	);
	if ( ! $post ) {
		return $out;
	}
	$now        = function_exists( 'eob_counts' ) ? eob_counts( (string) $post->post_content ) : array( 'words' => eob_words( $post->post_content ) );
	$out['now'] = (int) $now['words'];
	if ( ! function_exists( 'eob_convert_result' ) || '' === (string) get_post_meta( $id, '_elementor_data', true ) ) {
		$out['note'] = 'no Elementor data';
		return $out;
	}
	$res             = eob_convert_result( $post );
	$approved        = function_exists( 'eob_approved_removals' ) ? eob_approved_removals( $res['read']['items'] ) : array( 'words' => 0 );
	$out['before']   = (int) $res['before']['words'];
	$out['expected'] = max( 0, $out['before'] - (int) $approved['words'] );
	$out['kept']     = (int) $res['after']['words'];
	if ( null !== $res['map'] ) {
		// Home / Contact: the saved text holds the layout's own words too, so
		// the converter's count of the old words kept is the fair "now".
		$out['now']  = $out['kept'];
		$out['note'] = 'Design 2 layout: words kept counted by the converter';
	}
	return $out;
}

add_action(
	'wp_ajax_eob_seocheck',
	static function () {
		check_ajax_referer( 'eob_seocheck', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		wp_send_json_success( eob_seocheck_words( absint( $_POST['id'] ?? 0 ) ) );
	}
);

/**
 * The SEO check section of Tools → EOB tools.
 */
function eob_seocheck_section() {
	$data = array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'eob_seocheck' ),
		'home'    => home_url( '/' ),
		'targets' => eob_seocheck_targets(),
	);
	?>
	<h2 id="eob-seocheck"><?php esc_html_e( '9. SEO check (read-only)', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'For every published page and post: HTTP answer, SEO title and meta description (as Rank Math prints them, with lengths), H1, words now vs the original Elementor text, real photos without alt text, internal links and broken ones, canonical, robots, Rank Math schema, Open Graph image. Nothing is changed or saved. noindex is expected on staging (just noted). One page at a time, 1 second apart (a page that answers 500 is tried once more). Takes about 3–5 minutes; keep this tab open.', 'eob' ); ?></p>
	<p>
		<button type="button" class="button button-primary" id="eob-sc-run"><?php esc_html_e( 'Run SEO check', 'eob' ); ?></button>
		<button type="button" class="button" id="eob-sc-csv" disabled><?php esc_html_e( 'Download CSV', 'eob' ); ?></button>
		<label style="margin-left:12px"><input type="checkbox" id="eob-sc-bad"> <?php esc_html_e( 'Only pages with a flag', 'eob' ); ?></label>
		<span id="eob-sc-progress" style="margin-left:12px"></span>
	</p>
	<p id="eob-sc-sum" style="font-size:14px;font-weight:600"></p>
	<div style="overflow:auto;max-height:70vh">
		<table class="widefat striped" id="eob-sc-table" style="font-size:12px">
			<thead><tr>
				<th><?php esc_html_e( 'Page', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Answer', 'eob' ); ?></th>
				<th><?php esc_html_e( 'SEO title (length)', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Meta description (length)', 'eob' ); ?></th>
				<th><?php esc_html_e( 'H1', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Words: original → now', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Photos without alt', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Internal links (broken)', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Canonical', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Robots', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Schema', 'eob' ); ?></th>
				<th><?php esc_html_e( 'OG image', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Flags', 'eob' ); ?></th>
			</tr></thead>
			<tbody></tbody>
		</table>
	</div>
	<script>
	window.eobSeoCheck = <?php echo wp_json_encode( $data ); ?>;
	</script>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'tools_page_' . EOB_TOOLS_SLUG !== $hook ) {
			return;
		}
		$file = '/assets/js/admin-seo-check.js';
		wp_enqueue_script( 'eob-seo-check', EOB_URI . $file, array(), (string) filemtime( EOB_DIR . $file ), true );
	}
);
