<?php
/**
 * Category pages, admin side (v0.7.0). Admins / editors only.
 *
 * 1. "Category card" box in the page editor of each sub-page shown as a card
 *    on a category page (Events → Corporate event…): the card's short line
 *    and its filter group. Empty short line = the line of the design, else
 *    the page's first sentence. Saved as page meta (_eob_card_tagline,
 *    _eob_card_group); the page text, title, slug and SEO are not touched.
 *
 * 2. Tools → EOB tools → "5. Card photos → WebP" (Preview → Apply → Undo):
 *    makes WebP copies (400, 800, 1200, 1600, 2400 px wide, quality 82) of each card photo and of
 *    the Events text photos (inc/category-text.php) NEXT TO the
 *    original file in the uploads folder. The original file, the Media
 *    Library item and every page stay the same; nothing is overwritten (a
 *    file that already exists is skipped), so no backup is needed. Undo
 *    deletes the WebP files of the last Apply and their meta.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Option: the attachment IDs of each WebP Apply (the last one is undone first). */
define( 'EOB_CARD_WEBP_RUNS', 'eob_card_webp_runs' );

/** WebP quality of the card copies (v0.19.5: 82; older copies were 80). */
const EOB_CARD_WEBP_QUALITY = 82;
/** Attachment meta: the quality the card copies were made at. */
define( 'EOB_CARD_WEBP_Q_META', '_eob_card_webp_q' );
/** Attachment meta: the older copies, put back by Undo. */
define( 'EOB_CARD_WEBP_PREV_META', '_eob_card_webp_prev' );

/**
 * The page IDs shown as cards on the category pages.
 *
 * @return int[]
 */
function eob_category_card_page_ids() {
	$ids = array();
	foreach ( eob_category_slugs() as $slug ) {
		$page = eob_page_by_slug( $slug );
		$item = $page ? eob_category_menu_item( $page->ID ) : null;
		if ( $item ) {
			foreach ( $item['children'] as $child ) {
				if ( $child['id'] ) {
					$ids[] = (int) $child['id'];
				}
			}
		}
	}
	return array_values( array_unique( $ids ) );
}

/* 1. "Category card" box ------------------------------------------------- */

add_action(
	'add_meta_boxes_page',
	static function ( $post ) {
		if ( in_array( (int) $post->ID, eob_category_card_page_ids(), true ) ) {
			add_meta_box( 'eob-category-card', __( 'Category card', 'eob' ), 'eob_category_card_box', 'page', 'side', 'default' );
		}
	}
);

/**
 * The box.
 *
 * @param WP_Post $post Page.
 */
function eob_category_card_box( $post ) {
	$tagline  = (string) get_post_meta( $post->ID, EOB_CARD_TAGLINE_META, true );
	$group    = (string) get_post_meta( $post->ID, EOB_CARD_GROUP_META, true );
	$lines    = eob_category_default_taglines();
	$defaults = eob_category_default_groups();
	$default  = $lines[ $post->post_name ] ?? eob_category_first_sentence( $post );
	$dgroup   = $defaults[ $post->post_name ] ?? '';
	$parent   = eob_category_parent_page( $post->ID );
	$groups   = eob_category_groups( $parent ? $parent->ID : 0 ); // The buttons of its own category page.
	wp_nonce_field( 'eob_card_box', 'eob_card_box_nonce' );
	?>
	<p>
		<?php
		/* translators: %s: category page title. */
		echo esc_html( sprintf( __( 'How this page shows as a card on the "%s" page.', 'eob' ), $parent ? get_the_title( $parent ) : __( 'category', 'eob' ) ) );
		?>
	</p>
	<p>
		<label for="eob-card-tagline"><strong><?php esc_html_e( 'Card tagline (1 short line)', 'eob' ); ?></strong></label><br>
		<input type="text" class="widefat" id="eob-card-tagline" name="eob_card_tagline" value="<?php echo esc_attr( $tagline ); ?>" placeholder="<?php echo esc_attr( $default ); ?>">
		<span class="description"><?php esc_html_e( 'Empty = the grey text shown here.', 'eob' ); ?></span>
	</p>
	<p>
		<label for="eob-card-group"><strong><?php esc_html_e( 'Filter group', 'eob' ); ?></strong></label><br>
		<select id="eob-card-group" name="eob_card_group">
			<option value=""><?php echo esc_html( sprintf( /* translators: %s: group. */ __( 'Default (%s)', 'eob' ), $groups[ $dgroup ] ?? __( 'none', 'eob' ) ) ); ?></option>
			<?php foreach ( $groups as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $group, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'Card photo = this page’s Featured image (else its first photo).', 'eob' ); ?></p>
	<?php
}

add_action(
	'save_post_page',
	static function ( $post_id ) {
		if ( ! isset( $_POST['eob_card_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eob_card_box_nonce'] ) ), 'eob_card_box' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$tagline = isset( $_POST['eob_card_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['eob_card_tagline'] ) ) : '';
		$group   = isset( $_POST['eob_card_group'] ) ? sanitize_key( wp_unslash( $_POST['eob_card_group'] ) ) : '';
		if ( '' !== $tagline ) {
			update_post_meta( $post_id, EOB_CARD_TAGLINE_META, $tagline );
		} else {
			delete_post_meta( $post_id, EOB_CARD_TAGLINE_META );
		}
		$parent = eob_category_parent_page( $post_id );
		if ( isset( eob_category_groups( $parent ? $parent->ID : 0 )[ $group ] ) ) {
			update_post_meta( $post_id, EOB_CARD_GROUP_META, $group );
		} else {
			delete_post_meta( $post_id, EOB_CARD_GROUP_META );
		}
	}
);

/* 2. Card photos → WebP --------------------------------------------------- */

/**
 * Every card of every category page with its photo.
 *
 * @return array[] Each: page (category title), card (title), url, photo (ID).
 */
function eob_card_webp_targets() {
	$out = array();
	foreach ( eob_category_slugs() as $slug ) {
		$page = eob_page_by_slug( $slug );
		if ( ! $page ) {
			continue;
		}
		$groups = eob_category_groups( $page->ID );
		foreach ( eob_category_cards( $page->ID ) as $card ) {
			$out[] = array(
				'page'    => get_the_title( $page ),
				'glabel'  => $groups[ $card['group'] ] ?? '—',
				'card'    => $card['num'] . ' ' . $card['title'],
				'url'     => $card['url'],
				'tagline' => $card['tagline'],
				'group'   => $card['group'],
				'photo'   => (int) $card['photo'],
			);
		}
		// Events: the photos of the text under the cards (wide section photos).
		if ( in_array( $slug, eob_category_side_menu_slugs(), true ) && preg_match_all( '/wp-image-(\d+)/', (string) $page->post_content, $m ) ) {
			foreach ( array_unique( array_map( 'intval', $m[1] ) ) as $n => $photo ) {
				$out[] = array(
					'page'    => get_the_title( $page ),
					'glabel'  => '—',
					'card'    => sprintf( /* translators: %d: number. */ __( 'Text photo %d', 'eob' ), $n + 1 ),
					'url'     => get_permalink( $page ),
					'tagline' => '',
					'group'   => '',
					'photo'   => $photo,
				);
			}
		}
	}
	// Events / Services sub-pages: the photos of their bands (inc/subpage.php).
	if ( function_exists( 'eob_subpages' ) ) {
		foreach ( eob_subpages() as $sub ) {
			if ( ! preg_match_all( '/wp-image-(\d+)/', (string) $sub->post_content, $m ) ) {
				continue;
			}
			foreach ( array_unique( array_map( 'intval', $m[1] ) ) as $n => $photo ) {
				$out[] = array(
					'page'    => get_the_title( $sub ),
					'glabel'  => '—',
					'card'    => sprintf( /* translators: %d: number. */ __( 'Sub-page photo %d', 'eob' ), $n + 1 ),
					'url'     => get_permalink( $sub ),
					'tagline' => '',
					'group'   => '',
					'photo'   => $photo,
				);
			}
		}
	}
	return $out;
}

/**
 * WebP state of a photo.
 *
 * @param int $id Attachment ID.
 * @return string none|webp|made|todo
 */
function eob_card_webp_state( $id ) {
	if ( ! $id ) {
		return 'none';
	}
	if ( 'image/webp' === get_post_mime_type( $id ) ) {
		return 'webp';
	}
	$files = get_post_meta( $id, EOB_CARD_WEBP_META, true );
	if ( ! is_array( $files ) || ! $files ) {
		return 'todo';
	}
	// v0.19.5: copies made before at quality 80 are made again at 82.
	return (int) get_post_meta( $id, EOB_CARD_WEBP_Q_META, true ) >= EOB_CARD_WEBP_QUALITY ? 'made' : 'todo';
}

/**
 * Makes the WebP copies of one photo (400, 800, 1200, 1600, 2400 px wide, never wider than
 * the original), next to it, at quality 82 (v0.19.5; file names end in
 * -q82, so the older quality-80 copies stay for Undo). Existing files are
 * never overwritten.
 *
 * @param int $id Attachment ID.
 * @return array<int,string> Width => file name of the files made.
 */
function eob_card_webp_make( $id ) {
	$file = (string) get_attached_file( $id );
	if ( '' === $file || ! is_file( $file ) ) {
		return array();
	}
	$size = wp_getimagesize( $file );
	$full = $size ? (int) $size[0] : 0;
	$out  = array();
	$name = pathinfo( $file, PATHINFO_FILENAME );
	foreach ( array( 400, 800, 1200, 1600, 2400 ) as $w ) { // v0.19.5: + 1600, 2400 (sharp on retina for wide photos).
		$w = $full ? min( $w, $full ) : $w;
		if ( isset( $out[ $w ] ) ) {
			continue;
		}
		$target = trailingslashit( dirname( $file ) ) . $name . '-card-' . $w . 'w-q' . EOB_CARD_WEBP_QUALITY . '.webp';
		if ( file_exists( $target ) ) {
			continue; // Never overwrite a file.
		}
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			continue;
		}
		$editor->resize( $w, null, false );
		$editor->set_quality( EOB_CARD_WEBP_QUALITY );
		$saved = $editor->save( $target, 'image/webp' );
		if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) ) {
			$out[ $w ] = wp_basename( $saved['path'] );
		}
	}
	return $out;
}

/**
 * Apply: makes the WebP copies of every card photo that has none.
 *
 * @return string[] Result lines.
 */
function eob_card_webp_apply() {
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		return array( __( 'This server cannot make WebP images. Nothing changed (the cards show the original photos).', 'eob' ) );
	}
	$lines = array();
	$done  = array();
	foreach ( eob_card_webp_targets() as $t ) {
		if ( 'todo' !== eob_card_webp_state( $t['photo'] ) || in_array( $t['photo'], $done, true ) ) {
			continue;
		}
		if ( count( $done ) >= 15 ) { // About 100 photos in all: 15 per click, so the server never times out.
			$lines[] = __( 'Stopped after 15 photos: click Preview, then Apply again for the rest.', 'eob' );
			break;
		}
		$files = eob_card_webp_make( $t['photo'] );
		if ( $files ) {
			$before = get_post_meta( $t['photo'], EOB_CARD_WEBP_META, true );
			if ( is_array( $before ) && $before ) {
				update_post_meta( $t['photo'], EOB_CARD_WEBP_PREV_META, $before ); // The quality-80 copies, put back by Undo.
			}
			update_post_meta( $t['photo'], EOB_CARD_WEBP_META, $files );
			update_post_meta( $t['photo'], EOB_CARD_WEBP_Q_META, EOB_CARD_WEBP_QUALITY );
			$done[]  = $t['photo'];
			/* translators: 1: card, 2: files. */
			$lines[] = sprintf( __( '%1$s: WebP made (%2$s).', 'eob' ), $t['card'], implode( ', ', $files ) );
		} else {
			/* translators: %s: card. */
			$lines[] = sprintf( __( '%s: WebP could not be made (the original photo is used).', 'eob' ), $t['card'] );
		}
	}
	if ( $done ) {
		$runs   = get_option( EOB_CARD_WEBP_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $done;
		update_option( EOB_CARD_WEBP_RUNS, $runs, false );
		if ( function_exists( 'eob_convert_purge' ) ) {
			$lines[] = eob_convert_purge();
		}
	}
	/* translators: %d: photos. */
	array_unshift( $lines, sprintf( _n( '%d photo done.', '%d photos done.', count( $done ), 'eob' ), count( $done ) ) );
	return $lines;
}

/**
 * Undo of the last Apply: deletes the WebP files it made and their meta.
 *
 * @return string[] Result lines.
 */
function eob_card_webp_undo() {
	$runs = get_option( EOB_CARD_WEBP_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'eob' ) );
	}
	$ids   = array_pop( $runs );
	$lines = array();
	foreach ( (array) $ids as $id ) {
		$id    = (int) $id;
		$files = get_post_meta( $id, EOB_CARD_WEBP_META, true );
		$dir   = dirname( (string) get_attached_file( $id ) );
		$n     = 0;
		foreach ( is_array( $files ) ? $files : array() as $file ) {
			$path = trailingslashit( $dir ) . wp_basename( $file );
			if ( preg_match( '/-card-\d+w(?:-q\d+)?\.webp$/', $path ) && is_file( $path ) ) { // Only files this tool made.
				wp_delete_file( $path );
				$n += file_exists( $path ) ? 0 : 1;
			}
		}
		$prev = get_post_meta( $id, EOB_CARD_WEBP_PREV_META, true );
		if ( is_array( $prev ) && $prev ) {
			update_post_meta( $id, EOB_CARD_WEBP_META, $prev ); // Back to the older copies (still on disk).
			delete_post_meta( $id, EOB_CARD_WEBP_PREV_META );
		} else {
			delete_post_meta( $id, EOB_CARD_WEBP_META );
		}
		delete_post_meta( $id, EOB_CARD_WEBP_Q_META );
		/* translators: 1: file name, 2: count. */
		$lines[] = sprintf( __( '%1$s: %2$d WebP files deleted.', 'eob' ), wp_basename( (string) get_attached_file( $id ) ), $n );
	}
	if ( $runs ) {
		update_option( EOB_CARD_WEBP_RUNS, $runs, false );
	} else {
		delete_option( EOB_CARD_WEBP_RUNS );
	}
	if ( function_exists( 'eob_convert_purge' ) ) {
		$lines[] = eob_convert_purge();
	}
	return $lines;
}

/**
 * The Tools section.
 */
function eob_card_webp_section() {
	$lines = array();
	$show  = false;
	if ( isset( $_POST['eob_webp_preview'] ) ) {
		check_admin_referer( 'eob_card_webp', 'eob_webp_nonce' );
		$show = true;
	} elseif ( isset( $_POST['eob_webp_apply'] ) ) {
		check_admin_referer( 'eob_card_webp', 'eob_webp_nonce' );
		$lines = eob_card_webp_apply();
		$show  = true;
	} elseif ( isset( $_POST['eob_webp_undo'] ) ) {
		check_admin_referer( 'eob_card_webp', 'eob_webp_nonce' );
		$lines = eob_card_webp_undo();
		$show  = true;
	}
	$runs = get_option( EOB_CARD_WEBP_RUNS, array() );
	?>
	<h2 id="eob-webp"><?php esc_html_e( '5. Category cards: photos → WebP', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'The cards of the category pages (Events…) show each sub-page’s Featured image (else its first photo). The Events / Services text photos and the photos of the Events and Services sub-pages are listed too (15 photos per Apply click). Apply makes WebP copies (400, 800, 1200, 1600, 2400 px wide, never wider than the original, quality 82) next to each original photo; copies made before at quality 80 show as "to make" and are made again (Undo puts the older copies back); the page then loads the WebP and keep the original as the fallback. Originals, Media Library items and pages are not changed. Undo deletes the WebP copies of the last Apply. Preview also lists each card with its photo and short line.', 'eob' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?></div>
	<?php endif; ?>
	<form method="post" action="#eob-webp">
		<?php wp_nonce_field( 'eob_card_webp', 'eob_webp_nonce' ); ?>
		<p>
			<?php submit_button( __( 'Preview', 'eob' ), 'secondary', 'eob_webp_preview', false ); ?>
			<?php if ( is_array( $runs ) && $runs ) : ?>
				<?php submit_button( __( 'Undo last WebP', 'eob' ), 'secondary', 'eob_webp_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Delete the WebP copies made by the last Apply?', 'eob' ) ) . "');" ) ); ?>
			<?php endif; ?>
		</p>
		<?php if ( $show ) : ?>
			<?php
			$targets = eob_card_webp_targets();
			$todo    = 0;
			$labels  = array(
				'none' => __( 'NO PHOTO: set a Featured image on the sub-page', 'eob' ),
				'webp' => __( 'already WebP', 'eob' ),
				'made' => __( 'WebP made', 'eob' ),
				'todo' => __( 'to make', 'eob' ),
			);
			?>
			<?php if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) : ?>
				<p><strong><?php esc_html_e( 'This server cannot make WebP images: Apply would change nothing.', 'eob' ); ?></strong></p>
			<?php endif; ?>
			<table class="widefat striped" style="max-width:1100px">
				<thead><tr><th><?php esc_html_e( 'Card', 'eob' ); ?></th><th><?php esc_html_e( 'Group', 'eob' ); ?></th><th><?php esc_html_e( 'Short line', 'eob' ); ?></th><th><?php esc_html_e( 'Photo', 'eob' ); ?></th><th><?php esc_html_e( 'WebP', 'eob' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $targets as $t ) : ?>
						<?php
						$state = eob_card_webp_state( $t['photo'] );
						$todo += 'todo' === $state ? 1 : 0;
						?>
						<tr>
							<td><a href="<?php echo esc_url( $t['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $t['card'] ); ?></a><br><small><?php echo esc_html( $t['page'] ); ?></small></td>
							<td><?php echo esc_html( $t['glabel'] ); ?></td>
							<td><?php echo esc_html( $t['tagline'] ); ?></td>
							<td><?php echo $t['photo'] ? wp_get_attachment_image( $t['photo'], array( 80, 60 ) ) . '<br><code>' . esc_html( wp_basename( (string) get_attached_file( $t['photo'] ) ) ) . '</code>' : '—'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td><?php echo esc_html( $labels[ $state ] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $todo ) : ?>
				<p>
					<?php
					submit_button(
						/* translators: %d: photos. */
						sprintf( _n( 'Apply: make WebP for %d photo', 'Apply: make WebP for %d photos', $todo, 'eob' ), $todo ),
						'primary',
						'eob_webp_apply',
						false,
						array( 'onclick' => "return confirm('" . esc_js( __( 'Make the WebP copies now? (New files only; originals are not changed.)', 'eob' ) ) . "');" )
					);
					?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</form>
	<?php
}
