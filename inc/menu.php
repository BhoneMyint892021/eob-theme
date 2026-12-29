<?php
/**
 * Header menu and the footer "Menu" column.
 *
 * Source of the menu, in this order:
 * 1. a menu assigned to "Main menu" in Appearance → Menus (optional);
 * 2. else the built-in menu below: the live site's menu (design-reference/
 *    pages-list.md), pages found by their slug. A page that is not
 *    published is left out; nothing links to a missing page.
 *
 * Both sources become the same tree (eob_menu_tree()), printed by
 * eob_header_nav(). Items with sub-items are dropdowns (Design 2): the
 * parent stays a link to its page, a small chevron button opens the panel
 * (hover also opens it on desktop); a parent without a page is itself the
 * button. Without JS the panel opens on hover / focus. A 3rd level (About →
 * We Hire → …) is a titled group inside the dropdown.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The built-in menu: the live site's menu. Each item: label, and either
 * 'slug' (a page), 'url' (home or another site) or nothing (a label only),
 * plus optional 'children'.
 *
 * @return array[]
 */
function eob_default_menu() {
	$p = static function ( $label, $slug, $children = array() ) {
		return array(
			'label'    => $label,
			'slug'     => $slug,
			'children' => $children,
		);
	};
	return array(
		array(
			'label' => __( 'Home', 'eob' ),
			'url'   => home_url( '/' ),
		),
		$p(
			__( 'Events', 'eob' ),
			'bangkok-event-planner',
			array(
				$p( __( 'Corporate event', 'eob' ), 'corporate-event' ),
				$p( __( 'Birthday party', 'eob' ), 'birthday-party' ),
				$p( __( 'Team building event', 'eob' ), 'team-building-event' ),
				$p( __( 'Treasure hunts', 'eob' ), 'treasure-hunts' ),
				$p( __( 'Bachelor party', 'eob' ), 'bachelor-party' ),
				$p( __( 'Bachelorette party', 'eob' ), 'bachelorette-party' ),
				$p( __( 'Boat party', 'eob' ), 'boat-party' ),
				$p( __( 'Party bus', 'eob' ), 'party-bus' ),
				$p( __( 'Party vehicles', 'eob' ), 'party-vehicles' ),
			)
		),
		$p(
			__( 'Services', 'eob' ),
			'event-services',
			array(
				$p( __( 'Party transportation', 'eob' ), 'party-transportation' ),
				$p( __( 'Event performers', 'eob' ), 'event-performers' ),
				$p( __( 'Event animations', 'eob' ), 'event-animations' ),
				$p( __( 'Event accommodation', 'eob' ), 'event-accommodation' ),
				$p( __( 'Event MC and speaker', 'eob' ), 'event-mc-and-speaker' ),
				$p( __( 'Shows for your event', 'eob' ), 'shows-for-your-event' ),
				$p( __( 'Virtual reality event', 'eob' ), 'virtual-reality-event' ),
				$p( __( 'Lighting system rental', 'eob' ), 'lighting-system-rental' ),
				$p( __( 'Event DJ', 'eob' ), 'dj-for-your-event' ),
				$p( __( 'Sound system rental', 'eob' ), 'sound-system-rental' ),
				$p( __( 'Event photographer and cameraman', 'eob' ), 'event-photographer-and-cameraman' ),
				$p( __( 'Event private security', 'eob' ), 'event-private-security' ),
				$p( __( 'Event stages and backdrops', 'eob' ), 'event-stages-and-backdrops' ),
				$p( __( 'Wedding Planner Services', 'eob' ), 'wedding-planner-2' ),
			)
		),
		$p(
			__( 'Video gallery', 'eob' ),
			'event-planner-bangkok',
			array(
				$p( __( 'Team Building videos', 'eob' ), 'team-building-thailand' ),
				$p( __( 'Amazing race Bangkok', 'eob' ), 'amazing-race-bangkok' ),
				$p( __( 'Party transportations', 'eob' ), 'party-transportations' ),
				$p( __( 'Bachelor party Bangkok', 'eob' ), 'bachelor-party-bangkok' ),
				$p( __( 'Boat party Thailand', 'eob' ), 'boat-party-thailand' ),
				$p( __( 'Bachelorette party', 'eob' ), 'bachelorette-party-bangkok' ),
				$p( __( 'Promotional events', 'eob' ), 'promotional-events' ),
				$p( __( 'Birthday party planner', 'eob' ), 'birthday-party-planner' ),
			)
		),
		$p( __( 'Blog', 'eob' ), 'blog' ),
		array(
			// Design 2: "About" links to Why We Stand Out (the About page of the samples).
			'label'    => __( 'About', 'eob' ),
			'slug'     => 'why-we-stand-out',
			'children' => array(
				$p( __( 'Why We Stand Out', 'eob' ), 'why-we-stand-out' ),
				$p( __( 'Customer Centric Approach', 'eob' ), 'customer-centric-approach' ),
				$p( __( 'Sustainability', 'eob' ), 'sustainability' ),
				array(
					'label'    => __( 'We Hire', 'eob' ),
					'children' => array(
						$p( __( 'For Managers', 'eob' ), 'hiring-event-staff-bangkok' ),
						$p( __( 'For Performers', 'eob' ), 'for-performers' ),
						array(
							'label' => __( 'For Internships', 'eob' ),
							'url'   => 'https://www.internships-thailand.com/apply-now/',
						),
					),
				),
			),
		),
		$p( __( 'Contact Us', 'eob' ), EOB_CONTACT_SLUG ),
	);
}

/**
 * Resolves the built-in menu: page slugs become URLs and page IDs; items
 * without a link and without children are dropped.
 *
 * @param array[] $items Items of eob_default_menu().
 * @return array[] Tree: label, url ('' = none), id (page ID or 0), external, children.
 */
function eob_resolve_menu( $items ) {
	$out = array();
	foreach ( $items as $item ) {
		$url = $item['url'] ?? '';
		$id  = 0;
		if ( ! empty( $item['slug'] ) ) {
			$page = eob_page_by_slug( $item['slug'] );
			if ( $page ) {
				$url = get_permalink( $page );
				$id  = (int) $page->ID;
			}
		}
		$children = ! empty( $item['children'] ) ? eob_resolve_menu( $item['children'] ) : array();
		if ( '' === $url && ! $children ) {
			continue;
		}
		$out[] = array(
			'label'    => $item['label'],
			'url'      => $url,
			'id'       => $id,
			'external' => '' !== $url && 0 !== strpos( $url, home_url() ),
			'children' => $children,
		);
	}
	return $out;
}

/**
 * A menu label with a capital first letter (v0.18.1): "shows for your
 * event" → "Shows for your event". Only the shown label: the menu item, the
 * page title, the slug and the SEO stay as they are.
 *
 * @param string $label Label.
 * @return string
 */
function eob_menu_label( $label ) {
	$label = trim( (string) $label );
	$first = mb_substr( $label, 0, 1 );
	return preg_match( '/^\p{Ll}$/u', $first ) ? mb_strtoupper( $first ) . mb_substr( $label, 1 ) : $label;
}

/**
 * The menu assigned to "Main menu" as the same tree, or null when none.
 *
 * @return array[]|null
 */
function eob_wp_menu_tree() {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary'] ) ) {
		return null;
	}
	$items = wp_get_nav_menu_items( $locations['primary'] );
	if ( ! $items ) {
		return null;
	}
	$nodes = array();
	foreach ( $items as $item ) {
		$url                       = (string) $item->url;
		$url                       = ( '' === $url || '#' === $url ) ? '' : $url;
		$nodes[ (int) $item->ID ] = array(
			'label'    => eob_menu_label( wp_strip_all_tags( $item->title ) ),
			'url'      => $url,
			'id'       => 'post_type' === $item->type ? (int) $item->object_id : 0,
			'external' => '' !== $url && 0 !== strpos( $url, home_url() ),
			'parent'   => (int) $item->menu_item_parent,
			'children' => array(),
		);
	}
	// Attach children from the deepest items up (menu items come in order).
	foreach ( array_reverse( array_keys( $nodes ), true ) as $key ) {
		$parent = $nodes[ $key ]['parent'];
		if ( $parent && isset( $nodes[ $parent ] ) ) {
			array_unshift( $nodes[ $parent ]['children'], $nodes[ $key ] );
			unset( $nodes[ $key ] );
		}
	}
	return array_values( $nodes );
}

/**
 * The header menu tree (WordPress menu when assigned, else the built-in one).
 *
 * @return array[]
 */
function eob_menu_tree() {
	static $tree = null;
	if ( null === $tree ) {
		$tree = eob_wp_menu_tree();
		if ( null === $tree ) {
			$tree = eob_resolve_menu( eob_default_menu() );
		}
	}
	return $tree;
}

/**
 * Is the current page this item or one of its children?
 *
 * @param array $item Tree item.
 * @return bool
 */
function eob_menu_is_current( $item ) {
	$current = is_singular() ? (int) get_queried_object_id() : 0;
	if ( $current && $item['id'] === $current ) {
		return true;
	}
	// "Home" (a link, not a page item) on the front page.
	if ( $item['url'] && ! $item['children'] && is_front_page() && untrailingslashit( $item['url'] ) === untrailingslashit( home_url( '/' ) ) ) {
		return true;
	}
	if ( $item['url'] && eob_is_blog_context() && untrailingslashit( $item['url'] ) === untrailingslashit( home_url( '/blog' ) ) ) {
		return true;
	}
	foreach ( $item['children'] as $child ) {
		if ( eob_menu_is_current( $child ) ) {
			return true;
		}
	}
	return false;
}

/**
 * One link of a list.
 *
 * @param array  $item  Tree item.
 * @param string $class CSS class of the link.
 * @return string
 */
function eob_menu_anchor( $item, $class ) {
	$current = is_singular() ? (int) get_queried_object_id() : 0;
	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s%4$s>%5$s</a>',
		esc_attr( $class ),
		esc_url( $item['url'] ),
		$item['external'] ? ' target="_blank" rel="noopener"' : '',
		$current && $item['id'] === $current ? ' aria-current="page"' : '',
		esc_html( $item['label'] )
	);
}

/**
 * Prints the header navigation.
 */
function eob_header_nav() {
	echo '<ul class="nav-list">';
	foreach ( eob_menu_tree() as $n => $item ) {
		$here = eob_menu_is_current( $item ) ? ' is-current' : '';
		if ( ! $item['children'] ) {
			echo '<li class="nav-item' . esc_attr( $here ) . '">' . eob_menu_anchor( $item, 'nav-link' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in eob_menu_anchor().
			continue;
		}
		$panel = 'drop-' . ( sanitize_title( $item['label'] ) ? sanitize_title( $item['label'] ) : $n );
		$count = 0;
		foreach ( $item['children'] as $child ) {
			$count += $child['children'] ? count( $child['children'] ) + 1 : 1;
		}
		echo '<li class="nav-item nav-item--drop' . esc_attr( $here ) . '">';
		if ( '' !== $item['url'] ) {
			// Design 2: the parent stays a link (its hub page), a small button opens the dropdown.
			echo eob_menu_anchor( $item, 'nav-link' ); // phpcs:ignore WordPress.Security.EscapeOutput
			printf(
				'<button class="sub-toggle js-only" type="button" aria-expanded="false" aria-controls="%1$s" aria-label="%2$s">%3$s</button>',
				esc_attr( $panel ),
				/* translators: %s: menu item, e.g. "Events". */
				esc_attr( sprintf( __( 'Open %s menu', 'eob' ), $item['label'] ) ),
				eob_icon( 'chevron' ) // phpcs:ignore WordPress.Security.EscapeOutput
			);
		} else {
			// No page of its own: the name itself opens the dropdown.
			echo '<span class="nav-link nojs-only" tabindex="0">' . esc_html( $item['label'] ) . '</span>';
			printf(
				'<button class="nav-link nav-btn js-only" type="button" aria-expanded="false" aria-controls="%1$s">%2$s%3$s</button>',
				esc_attr( $panel ),
				esc_html( $item['label'] ),
				eob_icon( 'chevron' ) // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
		// Long lists (Services: 14) in two columns on desktop.
		printf( '<div class="drop%1$s" id="%2$s" hidden>', $count > 10 ? ' drop--cols' : '', esc_attr( $panel ) );
		echo '<ul class="drop__list">';
		foreach ( $item['children'] as $child ) {
			if ( $child['children'] ) {
				echo '<li class="drop__group"><p class="drop__title">';
				echo '' !== $child['url'] ? eob_menu_anchor( $child, 'drop__title-link' ) : esc_html( $child['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</p><ul class="drop__sub">';
				foreach ( $child['children'] as $grandchild ) {
					if ( '' !== $grandchild['url'] ) {
						echo '<li>' . eob_menu_anchor( $grandchild, 'drop__link' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
				}
				echo '</ul></li>';
			} elseif ( '' !== $child['url'] ) {
				echo '<li>' . eob_menu_anchor( $child, 'drop__link' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</ul></div></li>';
	}
	echo '</ul>';
}

/**
 * Footer "Menu" column (Design 2): the top-level menu items that have a
 * page (Home, Events, Services, Video gallery, Blog, About, Contact Us).
 *
 * @return array[] Tree items.
 */
function eob_footer_menu() {
	$out = array();
	foreach ( eob_menu_tree() as $item ) {
		// A top item without a page of its own (About, when /why-we-stand-out/
		// is not found) links to its first sub-page, so it is never missing.
		if ( '' === $item['url'] ) {
			foreach ( $item['children'] as $child ) {
				if ( '' !== $child['url'] ) {
					$item['url']      = $child['url'];
					$item['id']       = $child['id'];
					$item['external'] = $child['external'];
					break;
				}
			}
		}
		if ( '' !== $item['url'] ) {
			$out[] = $item;
		}
	}
	return $out;
}
