<?php
/**
 * Tools → EOB tools → "4. Old logo → new logo" (admin only, v0.6.7; v0.6.8:
 * the official black logo in a left-aligned card, Media Library step A,
 * the cut-out PNG swapped too).
 *
 * The old round swirl logo (Media Library "2021/04/Logo-header.png" #384,
 * and older "Event-Organizers-Bangkok…" copies) is an <img> inside the saved
 * text of some pages (under "We bring your event ideas to life"). This tool
 * swaps each of those <img> tags for the [eob_logo] shortcode = the theme's
 * red-carpet logo (inc/images.php). Nothing else in the text changes: same
 * words, headings, title, slug, URL, date, author, template, Rank Math meta.
 *
 * - Preview: lists every page / post whose text holds the old logo, with the
 *   number of old logos and the words / headings before and after. Changes
 *   nothing.
 * - Apply: per page, first an exact backup of the text in the post meta
 *   "_eob_pre_logo" (read back and checked), then the swap; the words and
 *   headings are checked again after saving. The page IDs of the run are
 *   kept (option "eob_logo_runs") for Undo. Then the caches are cleared and
 *   the whole site is searched again (should be 0).
 * - Undo last logo swap: puts the saved texts of the last Apply back exactly.
 *
 * The old logo file stays in the Media Library. The old Elementor data
 * (_elementor_data, kept for the converter's Undo) still names it, but it is
 * never shown.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

const EOB_LOGO_BACKUP_META = '_eob_pre_logo';
const EOB_LOGO_RUNS        = 'eob_logo_runs';

/**
 * The text of a page with its old-logo images swapped for [eob_logo].
 *
 * @param string $html Page text.
 * @param int    $n    Number of old logos swapped (out).
 * @return string
 */
function eob_logo_swap_text( $html, &$n = 0 ) {
	return eob_old_logo_map(
		$html,
		static function () {
			return '[eob_logo]';
		},
		$n
	);
}

/**
 * Words and headings of a text (the check: they must not change).
 *
 * @param string $html Text.
 * @return array{words:int,headings:int}
 */
function eob_logo_text_counts( $html ) {
	$c = eob_counts( (string) $html );
	return array(
		'words'    => (int) $c['words'],
		'headings' => (int) $c['headings'],
	);
}

/**
 * Searches the whole site for the old logo: page / post texts, the saved
 * Design 2 layouts (Home, Contact: shown as the new logo by the theme) and
 * the old Elementor data (kept for Undo, never shown).
 *
 * @return array{texts:int,pages:int,layouts:int,elementor:int}
 */
function eob_logo_site_search() {
	global $wpdb;
	$texts = 0;
	$pages = eob_old_logo_pages();
	foreach ( $pages as $p ) {
		$texts += eob_old_logo_count( $p->post_content );
	}
	$count_meta = static function ( $key ) use ( $wpdb ) {
		$like = array();
		foreach ( eob_old_logo_needles() as $needle ) {
			$like[] = $wpdb->prepare( 'meta_value LIKE %s', '%' . $wpdb->esc_like( $needle ) . '%' );
		}
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND (", $key ) . implode( ' OR ', $like ) . ')'
		);
	};
	return array(
		'texts'     => $texts,
		'pages'     => count( $pages ),
		'layouts'   => $count_meta( '_eob_layout' ),
		'elementor' => $count_meta( '_elementor_data' ),
	);
}

/**
 * Apply: swaps the old logo on every page / post that has it.
 *
 * @return string[] Result lines.
 */
function eob_logo_apply() {
	global $wpdb;
	$done  = array();
	$lines = array();
	foreach ( eob_old_logo_pages() as $post ) {
		$id  = (int) $post->ID;
		$n   = 0;
		$new = eob_logo_swap_text( $post->post_content, $n );
		if ( ! $n || $new === $post->post_content ) {
			continue;
		}
		$before = eob_logo_text_counts( $post->post_content );
		if ( eob_logo_text_counts( $new ) !== $before ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: skipped (the words or headings would change; nothing saved).', 'eob' ), $post->post_title );
			continue;
		}
		// 1. Exact backup, read back and checked before anything changes.
		$backup = array(
			'content'      => $post->post_content,
			'modified'     => $post->post_modified,
			'modified_gmt' => $post->post_modified_gmt,
			'after'        => md5( $new ),
			'time'         => time(),
			'user'         => get_current_user_id(),
		);
		delete_post_meta( $id, EOB_LOGO_BACKUP_META );
		add_post_meta( $id, EOB_LOGO_BACKUP_META, wp_slash( $backup ), true );
		$check = get_post_meta( $id, EOB_LOGO_BACKUP_META, true );
		if ( ! is_array( $check ) || ( $check['content'] ?? null ) !== $post->post_content ) {
			delete_post_meta( $id, EOB_LOGO_BACKUP_META );
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: skipped (the backup could not be saved exactly; nothing changed).', 'eob' ), $post->post_title );
			continue;
		}
		// 2. The swap (text only; title, slug, date, author, template, SEO meta untouched).
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $new,
				'post_modified'     => current_time( 'mysql' ),
				'post_modified_gmt' => current_time( 'mysql', true ),
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );
		$saved  = get_post( $id );
		$done[] = $id;
		$ok     = $saved && eob_logo_text_counts( $saved->post_content ) === $before && 0 === eob_old_logo_count( $saved->post_content );
		$lines[] = sprintf(
			/* translators: 1: page title, 2: address, 3: number of logos, 4: words, 5: check. */
			__( '%1$s (%2$s): %3$d old logo swapped; %4$d words, unchanged. %5$s', 'eob' ),
			$post->post_title,
			wp_make_link_relative( get_permalink( $id ) ),
			$n,
			$before['words'],
			$ok ? __( 'Check OK.', 'eob' ) : __( 'WARNING: check failed, use "Undo last logo swap".', 'eob' )
		);
	}
	if ( $done ) {
		$runs   = get_option( EOB_LOGO_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $done;
		update_option( EOB_LOGO_RUNS, $runs, false );
		if ( function_exists( 'eob_convert_purge' ) ) {
			$lines[] = eob_convert_purge();
		}
	}
	/* translators: %d: pages. */
	array_unshift( $lines, sprintf( _n( '%d page changed.', '%d pages changed.', count( $done ), 'eob' ), count( $done ) ) );
	return $lines;
}

/**
 * Undo of the last Apply: the saved texts back exactly.
 *
 * @return string[] Result lines.
 */
function eob_logo_undo() {
	global $wpdb;
	$runs = get_option( EOB_LOGO_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'eob' ) );
	}
	$ids   = array_pop( $runs );
	$lines = array();
	foreach ( (array) $ids as $id ) {
		$id     = (int) $id;
		$post   = get_post( $id );
		$backup = get_post_meta( $id, EOB_LOGO_BACKUP_META, true );
		if ( ! $post || ! is_array( $backup ) || ! isset( $backup['content'] ) ) {
			/* translators: %d: page ID. */
			$lines[] = sprintf( __( 'Page %d: no backup found (skipped).', 'eob' ), $id );
			continue;
		}
		$edited = md5( $post->post_content ) !== ( $backup['after'] ?? '' );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $backup['content'],
				'post_modified'     => $backup['modified'],
				'post_modified_gmt' => $backup['modified_gmt'],
			),
			array( 'ID' => $id )
		);
		delete_post_meta( $id, EOB_LOGO_BACKUP_META );
		clean_post_cache( $id );
		$lines[] = sprintf(
			/* translators: 1: page title, 2: note. */
			__( '%1$s: put back. %2$s', 'eob' ),
			$post->post_title,
			$edited ? __( 'Note: the text had been changed after the swap (e.g. a re-convert); those changes are undone too.', 'eob' ) : ''
		);
	}
	update_option( EOB_LOGO_RUNS, $runs, false );
	if ( function_exists( 'eob_convert_purge' ) ) {
		$lines[] = eob_convert_purge();
	}
	array_unshift( $lines, __( 'Undo done.', 'eob' ) );
	return $lines;
}

/**
 * A Media Library item that already holds the official logo (uploaded by
 * hand, or by an earlier run), or 0.
 *
 * @return int
 */
function eob_logo_find_upload() {
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id", '%' . $wpdb->esc_like( 'eob-logo-final-black' ) . '%' ),
		ARRAY_N
	);
	foreach ( (array) $rows as $row ) {
		if ( preg_match( '/(^|\/)eob-logo-final-black(?:-\d+)?\.jpe?g$/i', (string) $row[1] ) && 'attachment' === get_post_type( (int) $row[0] ) ) {
			return (int) $row[0];
		}
	}
	return 0;
}

/**
 * Makes the WebP versions of the logo (240, 480, 720 px wide: 1×, 2×, 3× of
 * the card) next to its JPEG in the uploads folder. The JPEG stays the
 * fallback.
 *
 * @param int $id Attachment ID.
 * @return string Result line.
 */
function eob_logo_make_webp( $id ) {
	$file = (string) get_attached_file( $id );
	if ( '' === $file || ! is_file( $file ) ) {
		return __( 'WebP: the JPEG file was not found.', 'eob' );
	}
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		return __( 'WebP: this server cannot make WebP images (the JPEG is used; it still looks sharp).', 'eob' );
	}
	$out  = array();
	$name = pathinfo( $file, PATHINFO_FILENAME );
	$how  = array();
	foreach ( array( 240, 480, 720 ) as $w ) {
		$target = trailingslashit( dirname( $file ) ) . $name . '-' . $w . 'w.webp';
		$mode   = eob_webp_lossless( $file, $w, $target ); // v0.19.5: the logo is lossless (no blur on its fine lines).
		if ( '' !== $mode ) {
			$out[ $w ] = wp_basename( $target );
			$how[]     = $mode;
		}
	}
	if ( ! $out ) {
		return __( 'WebP: could not be made (the JPEG is used).', 'eob' );
	}
	update_post_meta( $id, EOB_CARD_LOGO_WEBP, $out );
	update_post_meta( $id, '_eob_webp_mode', in_array( 'quality 100', $how, true ) ? 'quality 100' : 'lossless' );
	/* translators: 1: list of sizes, 2: lossless or quality 100. */
	return sprintf( __( 'WebP made (%2$s): %1$s px wide (the JPEG stays as the fallback).', 'eob' ), implode( ', ', array_keys( $out ) ), in_array( 'quality 100', $how, true ) ? __( 'quality 100: this server cannot write lossless WebP', 'eob' ) : __( 'lossless', 'eob' ) );
}

/**
 * Writes a LOSSLESS WebP copy of an image, $w px wide (v0.19.5). The resize
 * goes through WordPress's editor into a temporary PNG (no loss), then
 * Imagick (webp:lossless) or GD (PHP 8.1+: IMG_WEBP_LOSSLESS) writes the
 * WebP. A server with neither: WordPress's editor at quality 100.
 *
 * @param string $file   Source image path.
 * @param int    $w      Width.
 * @param string $target WebP path.
 * @return string 'lossless', 'quality 100' or '' (failed).
 */
function eob_webp_lossless( $file, $w, $target ) {
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return '';
	}
	$editor->resize( $w, null, false );
	$tmp   = wp_tempnam( 'eob-logo' ) . '.png';
	$saved = $editor->save( $tmp, 'image/png' );
	$png   = ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) ) ? $saved['path'] : '';
	$done  = false;
	if ( '' !== $png && class_exists( 'Imagick' ) ) {
		try {
			$im = new Imagick( $png );
			$im->setImageFormat( 'webp' );
			$im->setOption( 'webp:lossless', 'true' );
			$done = $im->writeImage( $target );
			$im->clear();
		} catch ( Exception $e ) {
			$done = false;
		}
	}
	if ( ! $done && '' !== $png && defined( 'IMG_WEBP_LOSSLESS' ) && function_exists( 'imagewebp' ) && function_exists( 'imagecreatefrompng' ) ) {
		$gd = imagecreatefrompng( $png );
		if ( $gd ) {
			imagepalettetotruecolor( $gd );
			imagealphablending( $gd, false );
			imagesavealpha( $gd, true );
			$done = imagewebp( $gd, $target, IMG_WEBP_LOSSLESS );
			imagedestroy( $gd );
		}
	}
	foreach ( array( $png, preg_replace( '/\.png$/', '', $tmp ) ) as $f ) {
		if ( '' !== $f && is_file( $f ) ) {
			wp_delete_file( $f );
		}
	}
	if ( $done && is_file( $target ) ) {
		return 'lossless';
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return '';
	}
	$editor->resize( $w, null, false );
	$editor->set_quality( 100 );
	$saved = $editor->save( $target, 'image/webp' );
	return ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) ) ? 'quality 100' : '';
}

/**
 * Adds the official logo to the Media Library once (or reuses the one
 * already there), sets its alt text, makes the WebP versions and makes it
 * the logo of [eob_logo].
 *
 * @return string[] Result lines.
 */
function eob_logo_import() {
	$lines = array();
	$prev  = (int) get_option( EOB_CARD_LOGO_OPTION, 0 );
	$id    = eob_card_logo_id();
	if ( ! $id ) {
		$id = eob_logo_find_upload();
		if ( $id ) {
			/* translators: %d: attachment ID. */
			$lines[] = sprintf( __( 'The logo is already in the Media Library (#%d): used, not uploaded again.', 'eob' ), $id );
		}
	}
	if ( ! $id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( 'eob-logo-final-black.jpeg' );
		if ( ! $tmp || ! copy( EOB_DIR . '/' . EOB_CARD_LOGO_FILE, $tmp ) ) {
			return array( __( 'Could not copy the logo file from the theme. Nothing changed.', 'eob' ) );
		}
		$id = media_handle_sideload(
			array(
				'name'     => 'eob-logo-final-black.jpeg',
				'tmp_name' => $tmp,
			),
			0,
			__( 'Event Organizers Bangkok logo', 'eob' )
		);
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			/* translators: %s: error. */
			return array( sprintf( __( 'Upload failed: %s. Nothing changed.', 'eob' ), $id->get_error_message() ) );
		}
		/* translators: %d: attachment ID. */
		$lines[] = sprintf( __( 'Logo added to the Media Library (#%d).', 'eob' ), $id );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', 'Event Organizers Bangkok' );
	$lines[] = __( 'Alt text: "Event Organizers Bangkok".', 'eob' );
	$lines[] = eob_logo_make_webp( $id );
	if ( $prev !== $id ) {
		update_option( 'eob_logo_attachment_prev', $prev, false );
	}
	update_option( EOB_CARD_LOGO_OPTION, $id, false );
	$lines[] = __( 'Every [eob_logo] now shows this Media Library logo.', 'eob' );
	if ( function_exists( 'eob_convert_purge' ) ) {
		$lines[] = eob_convert_purge();
	}
	return $lines;
}

/**
 * Undo of the Media Library step: [eob_logo] goes back to the theme's copy
 * of the same logo. The Media Library item and its WebP files are kept.
 *
 * @return string[] Result lines.
 */
function eob_logo_import_undo() {
	$prev = (int) get_option( 'eob_logo_attachment_prev', 0 );
	update_option( EOB_CARD_LOGO_OPTION, $prev, false );
	delete_option( 'eob_logo_attachment_prev' );
	$lines = array( __( 'Undo done: [eob_logo] uses the theme’s copy of the same logo again. The Media Library item is kept (nothing deleted).', 'eob' ) );
	if ( function_exists( 'eob_convert_purge' ) ) {
		$lines[] = eob_convert_purge();
	}
	return $lines;
}

/**
 * The tool section on Tools → EOB tools.
 */
function eob_logo_section() {
	$lines = array();
	$show  = false;
	if ( isset( $_POST['eob_logo_preview'] ) ) {
		check_admin_referer( 'eob_logo', 'eob_logo_nonce' );
		$show = true;
	} elseif ( isset( $_POST['eob_logo_apply'] ) ) {
		check_admin_referer( 'eob_logo', 'eob_logo_nonce' );
		$lines = eob_logo_apply();
		$show  = true;
	} elseif ( isset( $_POST['eob_logo_undo'] ) ) {
		check_admin_referer( 'eob_logo', 'eob_logo_nonce' );
		$lines = eob_logo_undo();
		$show  = true;
	} elseif ( isset( $_POST['eob_logo_import'] ) ) {
		check_admin_referer( 'eob_logo', 'eob_logo_nonce' );
		$lines = eob_logo_import();
		$show  = true;
	} elseif ( isset( $_POST['eob_logo_import_undo'] ) ) {
		check_admin_referer( 'eob_logo', 'eob_logo_nonce' );
		$lines = eob_logo_import_undo();
		$show  = true;
	}
	$runs  = get_option( EOB_LOGO_RUNS, array() );
	$media = eob_card_logo_id();
	$webp  = $media ? get_post_meta( $media, EOB_CARD_LOGO_WEBP, true ) : array();
	?>
	<h2 id="eob-logo"><?php esc_html_e( '4. Old logo → new logo', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'The logo under "We bring your event ideas to life": the old round swirl logo (Logo-header.png) and the cut-out PNG are swapped in the page texts for [eob_logo] = the official logo (gold and red ribbon on black) in a small left-aligned card, 240px wide (180px on phones), alt "Event Organizers Bangkok". Only that image changes: words, headings, titles, slugs, URLs and Rank Math stay the same. Old files stay in the Media Library. The header logo is not touched.', 'eob' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?></div>
	<?php endif; ?>
	<form method="post" action="#eob-logo">
		<?php wp_nonce_field( 'eob_logo', 'eob_logo_nonce' ); ?>
		<h3><?php esc_html_e( 'Step A — the logo in the Media Library', 'eob' ); ?></h3>
		<p>
			<?php if ( $media ) : ?>
				<?php
				/* translators: 1: attachment ID, 2: WebP sizes. */
				echo esc_html( sprintf( __( 'Done: Media Library #%1$d, alt "Event Organizers Bangkok", WebP: %2$s.', 'eob' ), $media, is_array( $webp ) && $webp ? implode( ', ', array_keys( $webp ) ) . ' px' : __( 'none (JPEG only)', 'eob' ) ) );
				$mode = (string) get_post_meta( $media, '_eob_webp_mode', true );
				if ( is_array( $webp ) && $webp ) {
					echo ' ' . esc_html( '' !== $mode ? sprintf( /* translators: %s: lossless / quality 100. */ __( '(WebP: %s)', 'eob' ), $mode ) : __( '(WebP made at quality 82 before v0.19.5: click "Make the WebP versions again" for lossless.)', 'eob' ) );
				}
				?>
				<?php submit_button( __( 'Make the WebP versions again', 'eob' ), 'secondary', 'eob_logo_import', false ); ?>
				<?php submit_button( __( 'Undo (use the theme copy)', 'eob' ), 'secondary', 'eob_logo_import_undo', false ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Not yet: [eob_logo] shows the theme’s copy of the same logo (JPEG). Add it to the Media Library once (JPEG + WebP versions, alt text):', 'eob' ); ?>
				<?php submit_button( __( 'Add the new logo to the Media Library', 'eob' ), 'primary', 'eob_logo_import', false ); ?>
			<?php endif; ?>
		</p>
		<h3><?php esc_html_e( 'Step B — swap the old logos in the page texts', 'eob' ); ?></h3>
		<p>
			<?php submit_button( __( 'Preview', 'eob' ), 'secondary', 'eob_logo_preview', false ); ?>
			<?php if ( is_array( $runs ) && $runs ) : ?>
				<?php submit_button( __( 'Undo last logo swap', 'eob' ), 'secondary', 'eob_logo_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put the old logo back in the pages of the last Apply?', 'eob' ) ) . "');" ) ); ?>
			<?php endif; ?>
		</p>
		<?php
		if ( $show ) {
			eob_logo_table();
		}
		?>
	</form>
	<?php
}

/**
 * Preview table + site search + report (inside the form: the Apply button).
 */
function eob_logo_table() {
	$pages  = eob_old_logo_pages();
	$search = eob_logo_site_search();
	$report = array( 'EOB old logo → new logo — ' . wp_date( 'j M Y H:i' ) );
	if ( $pages ) :
		?>
		<table class="widefat striped" style="max-width:1100px">
			<thead><tr><th><?php esc_html_e( 'Page', 'eob' ); ?></th><th><?php esc_html_e( 'Old logos', 'eob' ); ?></th><th><?php esc_html_e( 'Words before → after', 'eob' ); ?></th><th><?php esc_html_e( 'Headings before → after', 'eob' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $pages as $p ) : ?>
					<?php
					$n      = 0;
					$new    = eob_logo_swap_text( $p->post_content, $n );
					$before = eob_logo_text_counts( $p->post_content );
					$after  = eob_logo_text_counts( $new );
					$url    = wp_make_link_relative( get_permalink( $p ) );
					$same   = $before === $after;
					$report[] = sprintf( '%s | %d old logo | words %d → %d | headings %d → %d%s', $url, $n, $before['words'], $after['words'], $before['headings'], $after['headings'], $same ? '' : ' | CHANGE!' );
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_permalink( $p ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $p ) ); ?></a><br><code><?php echo esc_html( $url ); ?></code></td>
						<td><?php echo (int) $n; ?></td>
						<td<?php echo $same ? '' : ' style="color:#b32d2e;font-weight:700"'; ?>><?php echo (int) $before['words'] . ' → ' . (int) $after['words']; ?></td>
						<td><?php echo (int) $before['headings'] . ' → ' . (int) $after['headings']; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<?php
			submit_button(
				/* translators: %d: pages. */
				sprintf( _n( 'Apply on %d page', 'Apply on all %d pages', count( $pages ), 'eob' ), count( $pages ) ),
				'primary',
				'eob_logo_apply',
				false,
				array( 'onclick' => "return confirm('" . esc_js( __( 'Did you take a Cloudways backup of the staging app? Swap the old logo on these pages now?', 'eob' ) ) . "');" )
			);
			?>
		</p>
		<?php
	else :
		$report[] = 'No page or post text holds the old logo.';
		?>
		<p><strong><?php esc_html_e( 'No page or post text holds the old logo.', 'eob' ); ?></strong></p>
		<?php
	endif;
	$report[] = 'Site search — old swirl logo or cut-out PNG in page/post texts: ' . $search['texts'] . ' (on ' . $search['pages'] . ' pages)';
	$report[] = 'Saved Design 2 layouts naming it (shown as the new logo by the theme): ' . $search['layouts'];
	$report[] = 'Old Elementor data naming it (kept for Undo, never shown): ' . $search['elementor'];
	?>
	<h3><?php esc_html_e( 'Site search', 'eob' ); ?></h3>
	<table class="widefat striped" style="max-width:1100px"><tbody>
		<tr><th style="width:420px"><?php esc_html_e( 'Old swirl logo or cut-out PNG in page / post texts (goal: 0)', 'eob' ); ?></th><td><strong><?php echo (int) $search['texts']; ?></strong></td></tr>
		<tr><th><?php esc_html_e( 'Saved Design 2 layouts naming it (Home / Contact: always shown as the new logo)', 'eob' ); ?></th><td><?php echo (int) $search['layouts']; ?></td></tr>
		<tr><th><?php esc_html_e( 'Old Elementor data naming it (kept for Undo, never shown)', 'eob' ); ?></th><td><?php echo (int) $search['elementor']; ?></td></tr>
	</tbody></table>
	<h3><?php esc_html_e( 'Report to send', 'eob' ); ?></h3>
	<textarea readonly rows="10" style="width:100%;max-width:1100px;font-family:monospace" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $report ) ); ?></textarea>
	<?php
}
