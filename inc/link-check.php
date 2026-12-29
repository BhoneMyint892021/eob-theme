<?php
/**
 * Tools → EOB tools → 8. Broken links check (v0.19.6). READ-ONLY: changes
 * nothing.
 *
 * The admin's browser opens every published page and post (and the post
 * category archives) as visitors get it, collects every link to this site
 * (text links, "Read More", "Discover →", cards, side menus, buttons,
 * header, menu and footer), and checks each address once:
 * - the HTTP answer (200, 301 → where, 404…);
 * - what WordPress has at that address (url_to_postid): published, draft,
 *   private, pending, trash or nothing.
 * A link is BROKEN when the answer is 4xx / 5xx, or the page is not
 * published (an admin can see drafts, visitors get a 404). Links that still
 * point to the live domain (eventorganizersbangkok.com) are checked at the
 * same path here and flagged. Header / menu / footer links are listed once
 * ("All pages"). "Download CSV" saves the table.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * What WordPress has at an address on this site.
 *
 * @param string $url Address (this site).
 * @return array{id:int,status:string,type:string,title:string}
 */
function eob_linkcheck_info( $url ) {
	$id = (int) url_to_postid( $url );
	if ( ! $id ) {
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' !== $path ) {
			$page = get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );
			$id   = $page ? (int) $page->ID : 0;
		}
	}
	if ( ! $id ) {
		return array(
			'id'     => 0,
			'status' => '',
			'type'   => '',
			'title'  => '',
		);
	}
	return array(
		'id'     => $id,
		'status' => (string) get_post_status( $id ),
		'type'   => (string) get_post_type( $id ),
		'title'  => wp_strip_all_tags( get_the_title( $id ) ),
	);
}

add_action(
	'wp_ajax_eob_linkcheck',
	static function () {
		check_ajax_referer( 'eob_linkcheck', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$urls = json_decode( (string) wp_unslash( $_POST['urls'] ?? '[]' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded, each value cleaned below.
		$out  = array();
		foreach ( is_array( $urls ) ? array_slice( $urls, 0, 300 ) : array() as $u ) {
			$clean = esc_url_raw( (string) $u );
			if ( '' !== $clean ) {
				$out[ (string) $u ] = eob_linkcheck_info( $clean );
			}
		}
		wp_send_json_success( $out );
	}
);

/**
 * The Broken links check section of Tools → EOB tools.
 */
function eob_linkcheck_section() {
	$data = array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'eob_linkcheck' ),
		'home'    => home_url( '/' ),
		'live'    => array( 'eventorganizersbangkok.com', 'www.eventorganizersbangkok.com' ),
		'targets' => function_exists( 'eob_imgcheck_targets' ) ? eob_imgcheck_targets() : array(),
	);
	?>
	<h2 id="eob-linkcheck"><?php esc_html_e( '8. Broken links check (read-only)', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'Finds links to pages that do not exist (404) or are not published (draft, private, trash). Your browser opens every published page and post, collects every link to this site (text, Read More, cards, side menus, buttons, header, menu, footer) and checks each address once. Nothing is changed or saved. Takes 1–3 minutes; keep this tab open.', 'eob' ); ?></p>
	<p>
		<button type="button" class="button button-primary" id="eob-lc-run"><?php esc_html_e( 'Run broken links check', 'eob' ); ?></button>
		<button type="button" class="button" id="eob-lc-csv" disabled><?php esc_html_e( 'Download CSV', 'eob' ); ?></button>
		<label style="margin-left:12px"><input type="checkbox" id="eob-lc-bad" checked> <?php esc_html_e( 'Only problems (broken, redirect, live domain)', 'eob' ); ?></label>
		<span id="eob-lc-progress" style="margin-left:12px"></span>
	</p>
	<p id="eob-lc-sum"></p>
	<div style="overflow:auto;max-height:70vh">
		<table class="widefat striped" id="eob-lc-table" style="font-size:12px">
			<thead><tr>
				<th><?php esc_html_e( 'Page', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Where', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Link text', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Link address', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Answer', 'eob' ); ?></th>
				<th><?php esc_html_e( 'WordPress has', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Status', 'eob' ); ?></th>
			</tr></thead>
			<tbody></tbody>
		</table>
	</div>
	<script>
	window.eobLinkCheck = <?php echo wp_json_encode( $data ); ?>;
	</script>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'tools_page_' . EOB_TOOLS_SLUG !== $hook ) {
			return;
		}
		$file = '/assets/js/admin-link-check.js';
		wp_enqueue_script( 'eob-link-check', EOB_URI . $file, array(), (string) filemtime( EOB_DIR . $file ), true );
	}
);
