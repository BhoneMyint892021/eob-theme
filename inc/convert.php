<?php
/**
 * Tools → "EOB tools" → "Elementor converter" (from the BTH converter,
 * inc/elementor-convert.php of bth-theme). Admins only, every button
 * nonce-protected. Works with the Elementor plugins OFF: it reads the
 * layout Elementor left in the database (_elementor_data).
 *
 * Pages: every published page and post with Elementor data.
 * - The Home page (Settings → Reading) gets the Design 2 Home layout
 *   (inc/layout-home.php): its sections are saved in the page (meta
 *   _eob_layout) and the same content as clean HTML in the page text.
 * - A category page (eob_category_slugs(): Events) gets the same clean text
 *   as any page, plus the "Category page" template (inc/layout-category.php),
 *   so a re-convert keeps the category layout.
 * - Every other page / post: its Elementor layout becomes clean HTML in its
 *   own text (inc/elementor-read.php eob_items_html()): headings (an H1
 *   becomes H2), texts, lists, Media Library images with alt / size,
 *   questions, buttons as links, YouTube videos as click-to-play boxes.
 *
 * Preview (changes nothing): per page, words / headings / images / videos
 * before → after, flags (more than 5% of the words lost, a heading or an
 * image lost), Elementor parts left out, and "Preview on the site" (only
 * you see it). A plain-text report to send to client.
 *
 * Apply (ticked pages only): first an EXACT backup in the page (meta
 * _eob_pre_convert): the page text, every Elementor field (_elementor_*)
 * and the page template, byte for byte, read back and checked. Then the new
 * text (and the Home layout), "_elementor_edit_mode" removed (so Elementor,
 * if it is ever switched on again, does not show its old layout), and an
 * Elementor page template (Canvas / Full width) becomes the default one.
 * Page ID, URL, slug, title, date, author, status and the Rank Math title /
 * description / focus keyword / robots / canonical never change: checked
 * after Apply and shown.
 *
 * Undo last convert: the pages of the last Apply put back byte for byte,
 * then checked against the backup.
 *
 * After Apply / Undo: object cache, Breeze and Varnish cleared.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Option: the page IDs of each Apply (the last one is undone first). */
define( 'EOB_CONVERT_RUNS', 'eob_convert_runs' );

/** Meta key of the backup made by Apply. */
define( 'EOB_BACKUP_META', '_eob_pre_convert' );

/** Admin page slug. */
define( 'EOB_TOOLS_SLUG', 'eob-tools' );

/** Meta: which converter (theme version) wrote the page, and when. */
define( 'EOB_CONVERTED_META', '_eob_converted' );

/** Meta: the converted state before the last re-convert (for "Undo last re-convert"). */
define( 'EOB_PRE_RECONVERT_META', '_eob_pre_reconvert' );

/** Option: the page IDs of each re-convert (the last one is undone first). */
define( 'EOB_RECONVERT_RUNS', 'eob_reconvert_runs' );

/**
 * The stamp saved with a conversion: theme version and time.
 *
 * @return array{version:string,time:int}
 */
function eob_convert_stamp() {
	return array(
		'version' => (string) wp_get_theme( get_template() )->get( 'Version' ),
		'time'    => time(),
	);
}

/**
 * Is a converted page up to date with the current converter? Compares what
 * the converter would write now (from the ORIGINAL Elementor data, which
 * Apply never deletes) with what the page holds: its text, its Design 2
 * layout and its template.
 *
 * @param WP_Post $post Page.
 * @param array   $r    eob_convert_result().
 * @return string[] What differs ([] = up to date): text, layout, template.
 */
function eob_convert_differs( $post, $r ) {
	$diff = array();
	if ( trim( (string) $r['html'] ) !== trim( (string) get_post_field( 'post_content', $post->ID, 'raw' ) ) ) {
		$diff[] = 'text';
	}
	$saved = eob_saved_layout( $post->ID );
	if ( wp_json_encode( $r['layout'] ) !== wp_json_encode( $saved ) ) {
		$diff[] = 'layout';
	}
	if ( '' !== $r['template'] && get_page_template_slug( $post ) !== $r['template'] ) {
		$diff[] = 'template';
	}
	return $diff;
}

/**
 * Rank Math meta that must never change.
 *
 * @return string[]
 */
function eob_convert_rank_math_keys() {
	return array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword', 'rank_math_robots', 'rank_math_canonical_url' );
}

/**
 * The Rank Math values of a page (for the "unchanged" check).
 *
 * @param int $id Page ID.
 * @return array<string,string|null>
 */
function eob_convert_rank_math( $id ) {
	$out = array();
	foreach ( eob_convert_rank_math_keys() as $key ) {
		$out[ $key ] = metadata_exists( 'post', $id, $key ) ? maybe_serialize( get_post_meta( $id, $key, true ) ) : null;
	}
	return $out;
}

/**
 * The raw database rows of the Elementor fields and the page template of a
 * page, in their order: [[meta_key, meta_value], …], exactly as stored.
 *
 * @param int $id Page ID.
 * @return array[]
 */
function eob_convert_raw_meta( $id ) {
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND ( meta_key LIKE %s OR meta_key = '_wp_page_template' ) ORDER BY meta_id",
			$id,
			$wpdb->esc_like( '_elementor' ) . '%'
		),
		ARRAY_N
	);
	return is_array( $rows ) ? $rows : array();
}

/**
 * A fingerprint of raw meta rows (to check that Undo restored them exactly).
 *
 * @param array[] $rows Rows.
 * @return string
 */
function eob_convert_signature( $rows ) {
	$list = array();
	foreach ( (array) $rows as $row ) {
		$list[] = $row[0] . "\0" . $row[1];
	}
	sort( $list, SORT_STRING );
	return md5( implode( "\1", $list ) );
}

/**
 * Is this the Home page?
 *
 * @param WP_Post|int $post Post.
 * @return bool
 */
function eob_convert_is_home( $post ) {
	$id = is_object( $post ) ? (int) $post->ID : (int) $post;
	return $id && (int) get_option( 'page_on_front' ) === $id;
}

/**
 * The pages and posts the converter works on: published, with Elementor
 * data. The Home page first, then pages, then posts (by title).
 *
 * @return WP_Post[]
 */
function eob_convert_targets() {
	$ids   = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'meta_key'               => '_elementor_data', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'                => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$home  = array();
	$pages = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post || '' === trim( (string) get_post_meta( $id, '_elementor_data', true ) ) ) {
			continue;
		}
		if ( eob_convert_is_home( $post ) ) {
			$home[] = $post;
		} else {
			$pages[] = $post;
		}
	}
	return array_merge( $home, $pages );
}

/**
 * Is a page converted (backup present)?
 *
 * @param int $id Page ID.
 * @return bool
 */
function eob_convert_done( $id ) {
	return metadata_exists( 'post', $id, EOB_BACKUP_META );
}

/**
 * The conversion of one page: the new text (and the Home layout) and the
 * before / after counts.
 *
 * @param WP_Post $post Page or post.
 * @return array
 */
function eob_convert_result( $post ) {
	$read   = eob_el_read( $post->ID );
	$before = eob_counts( $read['items'] );
	$layout   = null;
	$map      = null;
	$template = '';
	if ( eob_convert_is_home( $post ) ) {
		$map    = eob_home_map( $read );
		$layout = $map['layout'];
		$html   = eob_home_html( $layout );
		$kept   = $map['words_kept'];
	} elseif ( eob_page_is_contact( $post ) ) {
		$map      = eob_contact_map( $read );
		$layout   = $map['layout'];
		$html     = eob_contact_html( $layout );
		$kept     = $map['words_kept'];
		$template = EOB_CONTACT_TEMPLATE;
	} else {
		$html = eob_items_html( $read['items'] );
		if ( eob_page_is_category( $post ) ) {
			$template = EOB_CATEGORY_TEMPLATE; // Same clean text; the "Category page" template adds the top and the cards (re-convert keeps it).
		} elseif ( eob_subpage_parent( $post ) ) {
			$template = EOB_SUBPAGE_TEMPLATE; // Same clean text; the "Sub-page" template shows it as bands (re-convert keeps it).
		} elseif ( eob_is_about_page( $post ) ) {
			$template = EOB_ABOUT_TEMPLATE; // Same clean text; the "About page" template shows it with the side menu.
		} elseif ( eob_vgallery_parent( $post ) ) {
			$template = EOB_VGALLERY_TEMPLATE; // Same clean text; the "Video gallery page" template shows the videos as a grid.
		}
	}
	$after = eob_counts( $html );
	if ( null !== $map ) {
		// The Home layout adds the design's own short texts (eyebrows, section
		// titles): the kept words are counted from the Elementor items used.
		$after['words'] = $kept;
	}
	$flags = array();
	if ( ! $read['items'] ) {
		$flags[] = __( 'no Elementor content found', 'eob' );
	}
	// Approved removals (reviewer titles, "CEO"…) are not a loss: they are
	// listed as such, and the word check compares with the rest.
	$approved = eob_approved_removals( $read['items'] );
	$expected = $before['words'] - $approved['words'];
	if ( $expected > 0 && $after['words'] < 0.95 * $expected ) {
		/* translators: %d: percent. */
		$flags[] = sprintf( __( 'loses %d%% of its words', 'eob' ), (int) round( 100 - 100 * $after['words'] / $expected ) );
	}
	if ( $after['headings'] < $before['headings'] && null === $map ) {
		$flags[] = __( 'loses a heading', 'eob' );
	}
	if ( $after['images'] < $before['images'] ) {
		$flags[] = __( 'loses an image', 'eob' );
	}
	if ( $after['videos'] < $before['videos'] ) {
		$flags[] = __( 'loses a video', 'eob' );
	}
	if ( null !== $map && $layout['extra'] ) {
		$flags[] = __( 'some blocks did not match a Design 2 section (shown as plain text near the end)', 'eob' );
	}
	if ( null !== $map && $map['unused'] ) {
		/* translators: %d: count. */
		$flags[] = sprintf( __( '%d Elementor parts not used (see the details)', 'eob' ), count( $map['unused'] ) );
	}
	$left = array();
	foreach ( $read['skipped'] as $label => $count ) {
		if ( 0 === strpos( $label, 'left out: ' ) ) {
			$left[] = substr( $label, 10 ) . ' × ' . (int) $count;
		}
	}
	return array(
		'read'     => $read,
		'map'      => $map,
		'layout'   => $layout,
		'template' => $template,
		'html'     => $html,
		'before' => $before,
		'after'  => $after,
		'flags'  => $flags,
		'left'   => $left,
		'notes'  => $approved['words'] ? array(
			/* translators: 1: words, 2: the titles. */
			sprintf( __( 'Approved text removal: reviewer titles, %1$d words (%2$s)', 'eob' ), $approved['words'], implode( ', ', array_unique( $approved['what'] ) ) ),
		) : array(),
	);
}

/**
 * Clears the caches so the change shows at once.
 *
 * @return string Result line.
 */
function eob_convert_purge() {
	$done = array();
	wp_cache_flush();
	$done[] = 'object cache';
	if ( has_action( 'breeze_clear_all_cache' ) ) {
		do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$done[] = 'Breeze';
	}
	if ( has_action( 'breeze_clear_varnish' ) ) {
		do_action( 'breeze_clear_varnish' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$done[] = 'Varnish';
	}
	/* translators: %s: list of caches. */
	return sprintf( __( 'Caches cleared: %s.', 'eob' ), implode( ', ', $done ) );
}

/**
 * Apply: converts the ticked pages (see the file header).
 *
 * @param int[] $ids Page IDs.
 * @return string[] Result lines.
 */
function eob_convert_apply( $ids ) {
	global $wpdb;
	$allowed = array_map( 'intval', wp_list_pluck( eob_convert_targets(), 'ID' ) );
	$done    = array();
	$lines   = array();
	foreach ( array_unique( array_map( 'intval', (array) $ids ) ) as $id ) {
		$post = get_post( $id );
		if ( ! $post || ! in_array( $id, $allowed, true ) ) {
			continue;
		}
		if ( eob_convert_done( $id ) ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: already converted (skipped).', 'eob' ), $post->post_title );
			continue;
		}
		$result = eob_convert_result( $post );
		if ( ! $result['read']['items'] ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: not converted (no Elementor content could be read).', 'eob' ), $post->post_title );
			continue;
		}

		// 1. Exact backup, read back and checked before anything changes.
		$backup              = array(
			'content'      => $post->post_content,
			'modified'     => $post->post_modified,
			'modified_gmt' => $post->post_modified_gmt,
			'meta'         => eob_convert_raw_meta( $id ),
			'rank_math'    => eob_convert_rank_math( $id ),
			'slug'         => $post->post_name,
			'title'        => $post->post_title,
			'date'         => $post->post_date,
			'author'       => (int) $post->post_author,
			'status'       => $post->post_status,
			'time'         => time(),
			'user'         => get_current_user_id(),
		);
		$backup['signature'] = eob_convert_signature( $backup['meta'] );
		add_post_meta( $id, EOB_BACKUP_META, wp_slash( $backup ), true );
		$check = get_post_meta( $id, EOB_BACKUP_META, true );
		if ( ! is_array( $check ) || ( $check['signature'] ?? '' ) !== eob_convert_signature( $check['meta'] ?? array() ) || $check['signature'] !== $backup['signature'] || $check['content'] !== $post->post_content ) {
			delete_post_meta( $id, EOB_BACKUP_META );
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: not converted (the backup could not be saved and read back exactly; nothing changed).', 'eob' ), $post->post_title );
			continue;
		}

		// 2. The new text (and the Home layout).
		if ( $result['layout'] ) {
			update_post_meta( $id, EOB_LAYOUT_META, wp_slash( $result['layout'] ) );
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $result['html'],
				'post_modified'     => current_time( 'mysql' ),
				'post_modified_gmt' => current_time( 'mysql', true ),
			),
			array( 'ID' => $id )
		);
		// 3. Elementor will not show its old layout (its data stays for Undo).
		delete_post_meta( $id, '_elementor_edit_mode' );
		if ( '' !== $result['template'] ) {
			update_post_meta( $id, '_wp_page_template', $result['template'] ); // E.g. "Contact page" (restored by Undo).
		} elseif ( 0 === strpos( (string) get_post_meta( $id, '_wp_page_template', true ), 'elementor_' ) ) {
			update_post_meta( $id, '_wp_page_template', 'default' );
		}
		update_post_meta( $id, EOB_CONVERTED_META, eob_convert_stamp() );
		clean_post_cache( $id );
		$done[]  = $id;
		$changed = eob_convert_check( $id );
		$lines[] = sprintf(
			/* translators: 1: page title, 2: words after, 3: words before, 4: check result. */
			__( '%1$s: converted (%2$d of %3$d words). %4$s', 'eob' ),
			$post->post_title,
			$result['after']['words'],
			$result['before']['words'],
			$changed
				/* translators: %s: list. */
				? sprintf( __( 'WARNING, changed: %s. Use "Undo last convert".', 'eob' ), implode( ', ', $changed ) )
				: __( 'ID, slug, title, date, author, status and Rank Math SEO unchanged.', 'eob' )
		);
	}
	if ( $done ) {
		$runs   = get_option( EOB_CONVERT_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $done;
		update_option( EOB_CONVERT_RUNS, $runs, false );
		$lines[] = eob_convert_purge();
	}
	/* translators: %d: pages. */
	array_unshift( $lines, sprintf( _n( '%d page converted.', '%d pages converted.', count( $done ), 'eob' ), count( $done ) ) );
	return $lines;
}

/**
 * What changed on a converted page that must not: [] = nothing.
 *
 * @param int $id Page ID.
 * @return string[]
 */
function eob_convert_check( $id ) {
	$backup = get_post_meta( $id, EOB_BACKUP_META, true );
	clean_post_cache( $id );
	$post = get_post( $id );
	if ( ! is_array( $backup ) || ! $post ) {
		return array( 'page' );
	}
	$changed = array();
	foreach ( array( 'slug' => $post->post_name, 'title' => $post->post_title, 'date' => $post->post_date, 'author' => (int) $post->post_author, 'status' => $post->post_status ) as $key => $now ) {
		if ( (string) $backup[ $key ] !== (string) $now ) {
			$changed[] = $key;
		}
	}
	foreach ( eob_convert_rank_math( $id ) as $key => $value ) {
		if ( ( $backup['rank_math'][ $key ] ?? null ) !== $value ) {
			$changed[] = $key;
		}
	}
	return $changed;
}

/**
 * Undo of the last Apply: everything back byte for byte, then checked.
 *
 * @return string[] Result lines.
 */
function eob_convert_undo() {
	global $wpdb;
	$runs = get_option( EOB_CONVERT_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'eob' ) );
	}
	$ids   = array_pop( $runs );
	$lines = array();
	foreach ( (array) $ids as $id ) {
		$id     = (int) $id;
		$backup = get_post_meta( $id, EOB_BACKUP_META, true );
		if ( ! is_array( $backup ) || ! get_post( $id ) ) {
			/* translators: %d: page ID. */
			$lines[] = sprintf( __( 'Page %d: no backup found, nothing changed.', 'eob' ), $id );
			continue;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $backup['content'],
				'post_modified'     => $backup['modified'],
				'post_modified_gmt' => $backup['modified_gmt'],
			),
			array( 'ID' => $id )
		);
		// The Elementor fields and the template: removed, then the saved rows written back as they were.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND ( meta_key LIKE %s OR meta_key = '_wp_page_template' )",
				$id,
				$wpdb->esc_like( '_elementor' ) . '%'
			)
		);
		foreach ( (array) $backup['meta'] as $row ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->postmeta,
				array(
					'post_id'    => $id,
					'meta_key'   => $row[0], // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value' => $row[1], // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
		}
		delete_post_meta( $id, EOB_LAYOUT_META );
		delete_post_meta( $id, EOB_CONVERTED_META );
		delete_post_meta( $id, EOB_PRE_RECONVERT_META ); // A re-convert of this page cannot be undone any more: the page is back to Elementor.
		wp_cache_delete( $id, 'post_meta' );
		clean_post_cache( $id );
		$same    = eob_convert_signature( eob_convert_raw_meta( $id ) ) === $backup['signature'];
		$content = get_post_field( 'post_content', $id, 'raw' ) === $backup['content'];
		if ( $same && $content ) {
			delete_post_meta( $id, EOB_BACKUP_META );
			/* translators: 1: page title, 2: number of fields. */
			$lines[] = sprintf( __( '%1$s: put back exactly as before (page text + %2$d Elementor / template fields, checked).', 'eob' ), get_the_title( $id ), count( $backup['meta'] ) );
		} else {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: put back, but the check found a difference. The backup is kept in the page; tell the developer.', 'eob' ), get_the_title( $id ) );
		}
	}
	if ( $runs ) {
		update_option( EOB_CONVERT_RUNS, $runs, false );
	} else {
		delete_option( EOB_CONVERT_RUNS );
	}
	$lines[] = eob_convert_purge();
	return $lines;
}

/**
 * Re-convert: for pages ALREADY converted (by an older converter), writes
 * what the current converter makes from the ORIGINAL Elementor data (which
 * Apply never deletes): the page text, the Design 2 layout (Home, Contact)
 * and its template.
 *
 * Safe by design:
 * - the original backup (_eob_pre_convert) is never written: it is read
 *   before and after, and must be byte-identical (checked, shown);
 *   "Undo last convert" still puts the original Elementor page back;
 * - the converted state before this run is kept in the page
 *   (_eob_pre_reconvert) for "Undo last re-convert";
 * - only pages with a backup are re-converted (never a page that was not
 *   converted: that is Apply's job);
 * - slug, title, date, author, status and Rank Math are checked afterwards.
 *
 * @param int[] $ids Page IDs.
 * @return string[] Result lines.
 */
function eob_convert_reapply( $ids ) {
	global $wpdb;
	$allowed = array_map( 'intval', wp_list_pluck( eob_convert_targets(), 'ID' ) );
	$done    = array();
	$lines   = array();
	foreach ( array_unique( array_map( 'intval', (array) $ids ) ) as $id ) {
		$post = get_post( $id );
		if ( ! $post || ! in_array( $id, $allowed, true ) ) {
			continue;
		}
		if ( ! eob_convert_done( $id ) ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: not converted yet: use Apply, not Re-convert (skipped).', 'eob' ), $post->post_title );
			continue;
		}
		$original = md5( maybe_serialize( get_post_meta( $id, EOB_BACKUP_META, true ) ) );
		$result   = eob_convert_result( $post );
		if ( ! $result['read']['items'] ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: skipped (no Elementor data could be read).', 'eob' ), $post->post_title );
			continue;
		}
		if ( ! eob_convert_differs( $post, $result ) ) {
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: already up to date (nothing changed).', 'eob' ), $post->post_title );
			continue;
		}
		// The converted state now (for "Undo last re-convert").
		$template = metadata_exists( 'post', $id, '_wp_page_template' ) ? (string) get_post_meta( $id, '_wp_page_template', true ) : null;
		$before   = array(
			'content'      => $post->post_content,
			'modified'     => $post->post_modified,
			'modified_gmt' => $post->post_modified_gmt,
			'layout'       => metadata_exists( 'post', $id, EOB_LAYOUT_META ) ? get_post_meta( $id, EOB_LAYOUT_META, true ) : null,
			'template'     => $template,
			'converted'    => metadata_exists( 'post', $id, EOB_CONVERTED_META ) ? get_post_meta( $id, EOB_CONVERTED_META, true ) : null,
			'time'         => time(),
		);
		update_post_meta( $id, EOB_PRE_RECONVERT_META, wp_slash( $before ) );

		if ( $result['layout'] ) {
			update_post_meta( $id, EOB_LAYOUT_META, wp_slash( $result['layout'] ) );
		} else {
			delete_post_meta( $id, EOB_LAYOUT_META );
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $result['html'],
				'post_modified'     => current_time( 'mysql' ),
				'post_modified_gmt' => current_time( 'mysql', true ),
			),
			array( 'ID' => $id )
		);
		if ( '' !== $result['template'] ) {
			update_post_meta( $id, '_wp_page_template', $result['template'] );
		}
		update_post_meta( $id, EOB_CONVERTED_META, eob_convert_stamp() );
		clean_post_cache( $id );
		$done[] = $id;

		$kept    = md5( maybe_serialize( get_post_meta( $id, EOB_BACKUP_META, true ) ) ) === $original;
		$changed = eob_convert_check( $id );
		$lines[] = sprintf(
			/* translators: 1: page title, 2: words after, 3: words before, 4: backup check, 5: SEO check. */
			__( '%1$s: re-converted (%2$d of %3$d words). %4$s %5$s', 'eob' ),
			$post->post_title,
			$result['after']['words'],
			$result['before']['words'],
			$kept ? __( 'Original Elementor backup unchanged (checked).', 'eob' ) : __( 'WARNING: the original backup changed — tell the developer.', 'eob' ),
			$changed
				/* translators: %s: list. */
				? sprintf( __( 'WARNING, changed: %s.', 'eob' ), implode( ', ', $changed ) )
				: __( 'ID, slug, title, date, author, status and Rank Math SEO unchanged.', 'eob' )
		);
	}
	if ( $done ) {
		$runs   = get_option( EOB_RECONVERT_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $done;
		update_option( EOB_RECONVERT_RUNS, $runs, false );
		$lines[] = eob_convert_purge();
	}
	/* translators: %d: pages. */
	array_unshift( $lines, sprintf( _n( '%d page re-converted.', '%d pages re-converted.', count( $done ), 'eob' ), count( $done ) ) );
	return $lines;
}

/**
 * Undo of the last re-convert: each page back to its converted state before
 * that run (text, layout, template). The original backup is not touched.
 *
 * @return string[] Result lines.
 */
function eob_convert_reundo() {
	global $wpdb;
	$runs = get_option( EOB_RECONVERT_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'eob' ) );
	}
	$ids   = array_pop( $runs );
	$lines = array();
	foreach ( (array) $ids as $id ) {
		$id     = (int) $id;
		$before = get_post_meta( $id, EOB_PRE_RECONVERT_META, true );
		if ( ! is_array( $before ) || ! get_post( $id ) ) {
			/* translators: %d: page ID. */
			$lines[] = sprintf( __( 'Page %d: nothing to put back (already undone, or back to Elementor).', 'eob' ), $id );
			continue;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_content'      => $before['content'],
				'post_modified'     => $before['modified'],
				'post_modified_gmt' => $before['modified_gmt'],
			),
			array( 'ID' => $id )
		);
		foreach ( array( EOB_LAYOUT_META => 'layout', '_wp_page_template' => 'template', EOB_CONVERTED_META => 'converted' ) as $key => $field ) {
			if ( null === $before[ $field ] ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $before[ $field ] ) );
			}
		}
		delete_post_meta( $id, EOB_PRE_RECONVERT_META );
		clean_post_cache( $id );
		/* translators: %s: page title. */
		$lines[] = sprintf( __( '%s: back to its converted state before the re-convert.', 'eob' ), get_the_title( $id ) );
	}
	if ( $runs ) {
		update_option( EOB_RECONVERT_RUNS, $runs, false );
	} else {
		delete_option( EOB_RECONVERT_RUNS );
	}
	$lines[] = eob_convert_purge();
	return $lines;
}

add_action( 'admin_menu', 'eob_tools_menu' );
/**
 * Tools → EOB tools.
 */
function eob_tools_menu() {
	add_management_page( __( 'EOB tools', 'eob' ), __( 'EOB tools', 'eob' ), 'manage_options', EOB_TOOLS_SLUG, 'eob_tools_page' );
}

/**
 * Short text of an item for the report.
 *
 * @param array $item Item.
 * @return string
 */
function eob_convert_item_label( $item ) {
	switch ( $item['type'] ) {
		case 'heading':
			return 'H' . $item['level'] . ': ' . $item['text'];
		case 'button':
			return __( 'Button', 'eob' ) . ': ' . $item['text'];
		case 'text':
			return __( 'Text', 'eob' ) . ': ' . wp_trim_words( eob_plain( $item['html'] ), 18 );
		case 'list':
			return __( 'List', 'eob' ) . ': ' . wp_trim_words( implode( ' · ', $item['items'] ), 18 );
		case 'image':
			return ( empty( $item['bg'] ) ? __( 'Image', 'eob' ) : __( 'Background', 'eob' ) ) . ': ' . wp_basename( $item['url'] );
		case 'video':
			return __( 'Video', 'eob' ) . ': ' . $item['url'];
		case 'shortcode':
			return __( 'Shortcode', 'eob' ) . ': ' . $item['code'];
	}
	return $item['type'];
}

/**
 * The Tools page: the converter, then the leftovers check.
 */
function eob_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$lines = array();
	$show  = false;
	if ( isset( $_POST['eob_conv_preview'] ) ) {
		check_admin_referer( 'eob_convert', 'eob_conv_nonce' );
		$show = true;
	} elseif ( isset( $_POST['eob_conv_apply'] ) ) {
		check_admin_referer( 'eob_convert', 'eob_conv_nonce' );
		$lines = eob_convert_apply( array_map( 'absint', (array) wp_unslash( $_POST['eob_conv'] ?? array() ) ) );
		$show  = true;
	} elseif ( isset( $_POST['eob_conv_undo'] ) ) {
		check_admin_referer( 'eob_convert', 'eob_conv_nonce' );
		$lines = eob_convert_undo();
		$show  = true;
	} elseif ( isset( $_POST['eob_conv_reapply'] ) ) {
		check_admin_referer( 'eob_convert', 'eob_conv_nonce' );
		$lines = eob_convert_reapply( array_map( 'absint', (array) wp_unslash( $_POST['eob_reconv'] ?? array() ) ) );
		$show  = true;
	} elseif ( isset( $_POST['eob_conv_reundo'] ) ) {
		check_admin_referer( 'eob_convert', 'eob_conv_nonce' );
		$lines = eob_convert_reundo();
		$show  = true;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'EOB tools', 'eob' ); ?></h1>
		<p><?php esc_html_e( 'Every tool that changes content works in three steps: Preview (nothing saved) → Apply (backup first) → Undo. Take a Cloudways backup of the staging app before a big Apply.', 'eob' ); ?></p>
		<hr>
		<?php eob_convert_section( $lines, $show ); ?>
		<hr>
		<?php
		if ( function_exists( 'eob_check_section' ) ) {
			eob_check_section();
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_images_section' ) ) {
			eob_images_section();
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_logo_section' ) ) {
			eob_logo_section(); // 4. Old logo → new logo (inc/logo-swap.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_card_webp_section' ) ) {
			eob_card_webp_section(); // 5. Category cards: photos → WebP (inc/category-admin.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_yt_titles_section' ) ) {
			eob_yt_titles_section(); // 6. Video titles from YouTube (inc/video-gallery.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_imgcheck_section' ) ) {
			eob_imgcheck_section(); // 7. Image check, read-only (inc/image-check.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_linkcheck_section' ) ) {
			eob_linkcheck_section(); // 8. Broken links check, read-only (inc/link-check.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_seocheck_section' ) ) {
			eob_seocheck_section(); // 9. SEO check, read-only (inc/seo-check.php).
		}
		?>
		<hr>
		<?php
		if ( function_exists( 'eob_seo_text_section' ) ) {
			eob_seo_text_section(); // 10. SEO text changes: Preview → Apply → Undo (inc/seo-text.php).
		}
		?>
	</div>
	<?php
}

/**
 * The converter section.
 *
 * @param string[] $lines Result lines of the last action.
 * @param bool     $show  Show the preview table.
 */
function eob_convert_section( $lines, $show ) {
	$runs = get_option( EOB_CONVERT_RUNS, array() );
	?>
	<h2 id="eob-convert"><?php esc_html_e( '1. Elementor converter', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'Moves each page’s old Elementor layout into the new theme: the Home page into the Design 2 Home layout, every other page and post into clean text (headings, paragraphs, lists, Media Library images, questions, buttons as links, YouTube videos). Page ID, URL, slug, title, date, author and Rank Math SEO never change. Apply first saves an exact backup in each page; "Undo last convert" puts the last Apply back exactly. Pages that would lose more than 5% of their words, or a heading, an image or a video, are flagged.', 'eob' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?></div>
	<?php endif; ?>
	<form method="post" action="#eob-convert">
		<?php wp_nonce_field( 'eob_convert', 'eob_conv_nonce' ); ?>
		<p>
			<?php submit_button( __( 'Preview', 'eob' ), 'secondary', 'eob_conv_preview', false ); ?>
			<?php if ( is_array( $runs ) && $runs ) : ?>
				<?php submit_button( __( 'Undo last convert', 'eob' ), 'secondary', 'eob_conv_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put the pages of the last Apply back to their ORIGINAL Elementor version? (This is the full undo, not the re-convert undo.)', 'eob' ) ) . "');" ) ); ?>
			<?php endif; ?>
			<?php $reruns = get_option( EOB_RECONVERT_RUNS, array() ); ?>
			<?php if ( is_array( $reruns ) && $reruns ) : ?>
				<?php submit_button( __( 'Undo last re-convert', 'eob' ), 'secondary', 'eob_conv_reundo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put the pages of the last re-convert back to their converted state before it? (The original Elementor backup is not touched.)', 'eob' ) ) . "');" ) ); ?>
			<?php endif; ?>
		</p>
		<?php
		if ( $show ) {
			eob_convert_table();
		}
		?>
	</form>
	<?php
}

/**
 * The preview table (inside the form: the Apply checkboxes), the Home
 * details and the plain-text report.
 */
function eob_convert_table() {
	$targets = eob_convert_targets();
	if ( ! $targets ) {
		echo '<p>' . esc_html__( 'No published page or post with Elementor data was found.', 'eob' ) . '</p>';
		return;
	}
	$report  = array();
	$home    = null;
	$contact = null;
	$todo    = 0;
	$older   = 0;
	$flagged = 0;
	?>
	<table class="widefat striped" style="max-width:1400px">
		<thead>
			<tr>
				<td class="check-column"><input type="checkbox" id="eob-conv-all" onclick="document.querySelectorAll('.eob-conv').forEach(function(c){c.checked=this.checked;}.bind(this));"></td>
				<th><?php esc_html_e( 'Page', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Words before → after', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Headings', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Images', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Videos', 'eob' ); ?></th>
				<th><?php esc_html_e( 'Flags / left out', 'eob' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $targets as $post ) : ?>
				<?php
				$done = eob_convert_done( $post->ID );
				$path = wp_make_link_relative( get_permalink( $post ) );
				if ( $done ) {
					// Converted: up to date with the current converter, or an older conversion to re-convert.
					$r     = eob_convert_result( $post );
					$diff  = eob_convert_differs( $post, $r );
					$stamp = get_post_meta( $post->ID, EOB_CONVERTED_META, true );
					$with  = is_array( $stamp ) && ! empty( $stamp['version'] ) ? 'v' . $stamp['version'] : __( 'an older converter (before v0.6.1)', 'eob' );
					$link  = add_query_arg( 'eob_preview', wp_create_nonce( 'eob_preview_' . $post->ID ), get_permalink( $post ) );
					if ( $diff ) {
						++$older;
						if ( eob_convert_is_home( $post ) ) {
							$home = array( $post, $r );
						} elseif ( eob_page_is_contact( $post ) ) {
							$contact = array( $post, $r );
						}
					}
					$report[] = $path . ' — converted with ' . $with . ( $diff ? ' — OLDER: differs in ' . implode( ', ', $diff ) . ' → re-convert (words ' . $r['before']['words'] . '→' . $r['after']['words'] . ', images ' . $r['before']['images'] . '→' . $r['after']['images'] . ', videos ' . $r['before']['videos'] . '→' . $r['after']['videos'] . ( $r['flags'] ? '; FLAG: ' . implode( '; ', $r['flags'] ) : '' ) . ( $r['notes'] ? '; ' . implode( '; ', $r['notes'] ) : '' ) . ')' : ' — up to date' );
					?>
					<tr<?php echo $diff ? ' style="background:#fcf6e8"' : ''; ?>>
						<th class="check-column"><?php if ( $diff ) : ?><input type="checkbox" class="eob-reconv" name="eob_reconv[]" value="<?php echo (int) $post->ID; ?>"><?php endif; ?></th>
						<td>
							<strong><?php echo esc_html( get_the_title( $post ) ); ?></strong>
							<?php echo eob_convert_is_home( $post ) ? ' <em>(' . esc_html__( 'Home: Design 2 layout', 'eob' ) . ')</em>' : ''; ?>
							<?php echo eob_page_is_contact( $post ) ? ' <em>(' . esc_html__( 'Contact: Design 2 layout + form', 'eob' ) . ')</em>' : ''; ?>
							<br><a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $path ); ?></a>
							<?php if ( $diff ) : ?>
								· <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview the re-convert ↗', 'eob' ); ?></a>
							<?php endif; ?>
						</td>
						<?php if ( $diff ) : ?>
							<td><?php echo (int) $r['before']['words'] . ' → ' . (int) $r['after']['words']; ?></td>
							<td><?php echo (int) $r['before']['headings'] . ' → ' . (int) $r['after']['headings']; ?></td>
							<td><?php echo (int) $r['before']['images'] . ' → ' . (int) $r['after']['images']; ?></td>
							<td><?php echo (int) $r['before']['videos'] . ' → ' . (int) $r['after']['videos']; ?></td>
							<td>
								<strong style="color:#996800">
									<?php
									/* translators: 1: converter version, 2: what differs. */
									echo esc_html( sprintf( __( 'Converted with %1$s. Differs from the current converter in: %2$s → tick to re-convert.', 'eob' ), $with, implode( ', ', $diff ) ) );
									?>
								</strong>
								<?php echo $r['flags'] ? '<br><span style="color:#b32d2e">' . esc_html( implode( '; ', $r['flags'] ) ) . '</span>' : ''; ?>
							<?php echo $r['notes'] ? '<br><small style="color:#2271b1">' . esc_html( implode( '; ', $r['notes'] ) ) . '</small>' : ''; ?>
							</td>
						<?php else : ?>
							<td colspan="5"><span style="color:#00a32a">✓</span>
								<?php
								/* translators: %s: converter version. */
								echo esc_html( sprintf( __( 'Converted, up to date (converted with %s). Original backup saved in the page.', 'eob' ), $with ) );
								?>
							</td>
						<?php endif; ?>
					</tr>
					<?php
					continue;
				}
				++$todo;
				$r = eob_convert_result( $post );
				if ( eob_convert_is_home( $post ) ) {
					$home = array( $post, $r );
				} elseif ( eob_page_is_contact( $post ) ) {
					$contact = array( $post, $r );
				}
				$flagged += $r['flags'] ? 1 : 0;
				$link     = add_query_arg( 'eob_preview', wp_create_nonce( 'eob_preview_' . $post->ID ), get_permalink( $post ) );
				$b        = $r['before'];
				$a        = $r['after'];
				$report[] = sprintf(
					'%1$s — words %2$d→%3$d, headings %4$d→%5$d, images %6$d→%7$d, videos %8$d→%9$d%10$s%11$s',
					$path,
					$b['words'],
					$a['words'],
					$b['headings'],
					$a['headings'],
					$b['images'],
					$a['images'],
					$b['videos'],
					$a['videos'],
					$r['flags'] ? ' — FLAG: ' . implode( '; ', $r['flags'] ) : '',
					$r['left'] ? ' — left out: ' . implode( ', ', $r['left'] ) : ''
				) . ( $r['notes'] ? ' — ' . implode( '; ', $r['notes'] ) : '' );
				?>
				<tr>
					<th class="check-column"><input type="checkbox" class="eob-conv" name="eob_conv[]" value="<?php echo (int) $post->ID; ?>"></th>
					<td>
						<strong><?php echo esc_html( get_the_title( $post ) ); ?></strong>
						<?php echo eob_convert_is_home( $post ) ? ' <em>(' . esc_html__( 'Home: Design 2 layout', 'eob' ) . ')</em>' : ''; ?>
						<?php echo eob_page_is_contact( $post ) ? ' <em>(' . esc_html__( 'Contact: Design 2 layout + form', 'eob' ) . ')</em>' : ''; ?>
						<?php echo 'post' === $post->post_type ? ' <em>(' . esc_html__( 'post', 'eob' ) . ')</em>' : ''; ?>
						<br><a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $path ); ?></a>
						· <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on the site ↗', 'eob' ); ?></a>
					</td>
					<td><?php echo (int) $b['words'] . ' → ' . (int) $a['words']; ?></td>
					<td><?php echo (int) $b['headings'] . ' → ' . (int) $a['headings']; ?></td>
					<td><?php echo (int) $b['images'] . ' → ' . (int) $a['images'] . ( $b['backgrounds'] ? ' <small>(+' . (int) $b['backgrounds'] . ' ' . esc_html__( 'backgrounds', 'eob' ) . ')</small>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo (int) $b['videos'] . ' → ' . (int) $a['videos']; ?></td>
					<td>
						<?php if ( $r['flags'] ) : ?>
							<span style="color:#b32d2e;font-weight:600"><?php echo esc_html( implode( '; ', $r['flags'] ) ); ?></span><br>
						<?php else : ?>
							<span style="color:#00a32a">✓ <?php esc_html_e( 'OK', 'eob' ); ?></span><br>
						<?php endif; ?>
						<?php echo $r['left'] ? '<small>' . esc_html__( 'Left out:', 'eob' ) . ' ' . esc_html( implode( ', ', $r['left'] ) ) . '</small>' : ''; ?>
						<?php echo $r['notes'] ? '<br><small style="color:#2271b1">' . esc_html( implode( '; ', $r['notes'] ) ) . '</small>' : ''; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p>
		<?php
		/* translators: 1: pages, 2: to convert, 3: flagged. */
		printf( esc_html__( '%1$d pages / posts with Elementor data · %2$d to convert · %3$d flagged.', 'eob' ), count( $targets ), (int) $todo, (int) $flagged );
		?>
		<?php esc_html_e( 'Background images of sections are not put into the text (they are decoration); the Home layout uses its hero photo.', 'eob' ); ?>
	</p>
	<?php if ( $older ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<strong>
					<?php
					/* translators: %d: pages. */
					echo esc_html( sprintf( _n( '%d converted page differs from the current converter (yellow row).', '%d converted pages differ from the current converter (yellow rows).', $older, 'eob' ), $older ) );
					?>
				</strong>
				<?php esc_html_e( 'Re-convert rewrites their text / layout / template from the ORIGINAL Elementor data. The original backup is never touched ("Undo last convert" still puts the Elementor page back); "Undo last re-convert" puts the current converted state back.', 'eob' ); ?>
			</p>
			<p><?php submit_button( __( 'Re-convert the ticked pages (keeps the original backup)', 'eob' ), 'primary', 'eob_conv_reapply', false, array( 'onclick' => "if(!document.querySelector('.eob-reconv:checked')){alert('" . esc_js( __( 'Tick at least one yellow row.', 'eob' ) ) . "');return false;}return confirm('" . esc_js( __( 'Re-convert the ticked pages from their original Elementor data? The original backup is kept; "Undo last re-convert" puts the current state back.', 'eob' ) ) . "');" ) ); ?></p>
		</div>
	<?php endif; ?>
	<?php if ( $todo ) : ?>
		<p><?php submit_button( __( 'Apply to the ticked pages', 'eob' ), 'primary', 'eob_conv_apply', false, array( 'onclick' => "if(!document.querySelector('.eob-conv:checked')){alert('" . esc_js( __( 'Tick at least one page.', 'eob' ) ) . "');return false;}return confirm('" . esc_js( __( 'Convert the ticked pages now? An exact backup is saved in each page first; Undo puts them back.', 'eob' ) ) . "');" ) ); ?></p>
	<?php endif; ?>

	<?php
	if ( $home ) {
		eob_convert_home_details( $home[0], $home[1] );
	}
	if ( $contact ) {
		eob_convert_contact_details( $contact[1] );
	}
	?>
	<h3><?php esc_html_e( 'Report to send to client', 'eob' ); ?></h3>
	<textarea readonly rows="12" style="width:100%;max-width:1400px;font-family:monospace" onclick="this.select()"><?php echo esc_textarea( 'EOB converter preview — ' . wp_date( 'j M Y H:i' ) . "\n" . implode( "\n", $report ) ); ?></textarea>
	<?php
}

/**
 * The Home page details: which Elementor block went to which section.
 *
 * @param WP_Post $post Home page.
 * @param array   $r    eob_convert_result().
 */
function eob_convert_home_details( $post, $r ) {
	$layout = $r['layout'];
	$titles = static function ( $list, $key = 'title' ) {
		return implode( ' · ', array_map( 'strval', wp_list_pluck( $list, $key ) ) );
	};
	$hero   = $layout['hero'];
	?>
	<h3><?php esc_html_e( 'Home page: where each part goes (Design 2)', 'eob' ); ?></h3>
	<table class="widefat striped" style="max-width:1400px">
		<tbody>
			<tr><th style="width:220px"><?php esc_html_e( 'Hero', 'eob' ); ?></th><td><strong>H1: <?php echo esc_html( $hero['title'] ); ?></strong><br><?php echo esc_html( $hero['lead'] ); ?><br><?php echo $hero['image'] ? esc_html( wp_basename( $hero['image']['url'] ) ) . ( $hero['image']['id'] ? ' (Media Library #' . (int) $hero['image']['id'] . ')' : ' ' . esc_html__( '(not found in the Media Library)', 'eob' ) ) : esc_html__( 'no photo found', 'eob' ); ?><?php echo $hero['buttons'] ? '<br>' . esc_html__( 'Buttons:', 'eob' ) . ' ' . esc_html( $titles( $hero['buttons'], 'text' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><th><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Photo tiles (%d)', 'eob' ), count( $layout['tiles'] ) ) ); ?></th><td><?php echo esc_html( $titles( $layout['tiles'] ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Band', 'eob' ); ?></th><td><?php echo $layout['band'] ? esc_html( $layout['band']['title'] . ' [' . $layout['band']['button'] . ']' ) : '—'; ?></td></tr>
			<tr><th><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Service cards (%d)', 'eob' ), count( $layout['services']['cards'] ) ) ); ?></th><td><?php echo esc_html( $titles( $layout['services']['cards'] ) ); ?></td></tr>
			<tr><th><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Event cards (%d)', 'eob' ), count( $layout['events']['cards'] ) ) ); ?></th><td><?php echo esc_html( $titles( $layout['events']['cards'] ) ); ?><?php echo '' !== $layout['events']['intro'] ? '<br><em>' . esc_html( wp_strip_all_tags( str_replace( '<br>', ' / ', $layout['events']['intro'] ) ) ) . ( '' !== $layout['events']['button'] ? ' [' . esc_html( $layout['events']['button'] ) . ']' : '' ) . '</em>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><th><?php esc_html_e( 'Videos + reviews', 'eob' ); ?></th><td>
				<?php
				foreach ( $layout['showcase'] as $show ) {
					/* translators: 1: title, 2: videos, 3: reviews. */
					echo esc_html( sprintf( __( '%1$s (%2$d videos, %3$d reviews)', 'eob' ), $show['title'], count( $show['videos'] ), count( $show['quotes'] ) ) ) . '<br>';
				}
				echo $layout['showcase'] ? '' : '—';
				?>
			</td></tr>
			<tr><th><?php esc_html_e( 'Second band', 'eob' ); ?></th><td><?php echo $layout['band2'] ? esc_html( $layout['band2']['title'] . ' [' . $layout['band2']['button'] . ']' ) : '—'; ?></td></tr>
			<tr><th><?php esc_html_e( 'Tile videos', 'eob' ); ?></th><td>
				<?php
				$tile_videos = 0;
				foreach ( $layout['tiles'] as $tile ) {
					$tile_videos += count( $tile['videos'] );
				}
				echo (int) $tile_videos;
				?>
			</td></tr>
			<tr><th><?php esc_html_e( 'Texts', 'eob' ); ?></th><td><?php echo esc_html( $titles( $layout['texts'] ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Payment methods', 'eob' ); ?></th><td><?php echo $layout['payment'] ? esc_html( $titles( $layout['payment']['items'] ) ) : '—'; ?></td></tr>
			<tr><th><?php esc_html_e( 'Extra (plain text near the end)', 'eob' ); ?></th><td><?php echo $layout['extra'] ? esc_html( implode( ' · ', array_map( static function ( $e ) { return '' !== $e['title'] ? $e['title'] : wp_trim_words( eob_plain( $e['html'] ), 8 ); }, $layout['extra'] ) ) ) : '—'; ?></td></tr>
			<tr><th><?php esc_html_e( 'Not used', 'eob' ); ?></th><td><?php echo $r['map']['unused'] ? wp_kses( implode( '<br>', array_map( 'esc_html', array_map( 'eob_convert_item_label', $r['map']['unused'] ) ) ), array( 'br' => array() ) ) : '—'; ?></td></tr>
		</tbody>
	</table>
	<details style="margin-top:12px;max-width:1400px">
		<summary><?php esc_html_e( 'For the developer: the Home items read from Elementor', 'eob' ); ?></summary>
		<p><?php esc_html_e( 'If something lands in the wrong section, copy this box and send it to the developer.', 'eob' ); ?></p>
		<textarea readonly rows="10" style="width:100%;font-family:monospace" onclick="this.select()"><?php echo esc_textarea( implode( "\n", array_map( static function ( $item ) { return '[' . $item['top'] . '] ' . eob_convert_item_label( $item ) . ( in_array( $item['type'], array( 'button', 'heading' ), true ) && '' !== (string) ( $item['url'] ?? '' ) ? ' → ' . $item['url'] : '' ); }, $r['read']['items'] ) ) ); ?></textarea>
	</details>
	<?php
}

/**
 * The Contact page details: where each part goes.
 *
 * @param array $r eob_convert_result().
 */
function eob_convert_contact_details( $r ) {
	$layout = $r['layout'];
	?>
	<h3><?php esc_html_e( 'Contact page: where each part goes (Design 2)', 'eob' ); ?></h3>
	<table class="widefat striped" style="max-width:1400px">
		<tbody>
			<tr><th style="width:220px"><?php esc_html_e( 'Hero', 'eob' ); ?></th><td><strong>H1: <?php esc_html_e( '(the page title)', 'eob' ); ?></strong><br><?php echo esc_html( $layout['hero']['lead'] ); ?><br><?php echo $layout['hero']['image'] ? esc_html( wp_basename( $layout['hero']['image']['url'] ) ) : esc_html__( 'no photo', 'eob' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Intro (left, above the form)', 'eob' ); ?></th><td><?php echo esc_html( $layout['intro']['title'] . ' — ' . wp_trim_words( eob_plain( $layout['intro']['html'] ), 14 ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Contacts card (right)', 'eob' ); ?></th><td><?php echo esc_html( $layout['card']['title'] . ' · WhatsApp button: "' . $layout['card']['whatsapp'] . '"' ); ?><br><small><?php esc_html_e( 'Old text (kept in the page text):', 'eob' ); ?> <?php echo esc_html( wp_trim_words( eob_plain( $layout['card']['old'] ), 30 ) ); ?></small></td></tr>
			<tr><th><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Photo gallery (%d)', 'eob' ), count( $layout['gallery']['images'] ) ) ); ?></th><td><?php echo esc_html( $layout['gallery']['title'] . ' — ' . implode( ', ', array_map( static function ( $i ) { return wp_basename( $i['url'] ); }, array_filter( $layout['gallery']['images'] ) ) ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Replaced', 'eob' ); ?></th><td><?php esc_html_e( 'The old Elementor form → the theme’s quote form; the old Google map → the "Find us" card.', 'eob' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Extra / not used', 'eob' ); ?></th><td><?php echo esc_html( count( $layout['extra'] ) . ' / ' . count( $r['map']['unused'] ) ); ?></td></tr>
		</tbody>
	</table>
	<?php
}
