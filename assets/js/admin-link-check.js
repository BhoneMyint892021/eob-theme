/**
 * Tools → EOB tools → 8. Broken links check (inc/link-check.php). READ-ONLY.
 * Opens each page, collects the links to this site, checks each address
 * once (HTTP answer + what WordPress has there), fills the table.
 */
( function () {
	'use strict';
	var D = window.eobLinkCheck;
	var run = document.getElementById( 'eob-lc-run' );
	if ( ! D || ! run ) {
		return;
	}
	var csvBtn = document.getElementById( 'eob-lc-csv' );
	var onlyBad = document.getElementById( 'eob-lc-bad' );
	var prog = document.getElementById( 'eob-lc-progress' );
	var sum = document.getElementById( 'eob-lc-sum' );
	var tbody = document.querySelector( '#eob-lc-table tbody' );
	var home = new URL( D.home );
	var rows = [];

	function sleep( ms ) {
		return new Promise( function ( r ) {
			setTimeout( r, ms );
		} );
	}

	// A link to this site (or to the live domain) → {check: address here, live: bool}, else null.
	function internal( href, base ) {
		var u;
		try {
			u = new URL( href, base );
		} catch ( e ) {
			return null;
		}
		if ( ! /^https?:$/.test( u.protocol ) ) {
			return null;
		}
		var live = -1 !== D.live.indexOf( u.hostname ) && u.hostname !== home.hostname;
		if ( u.hostname !== home.hostname && ! live ) {
			return null;
		}
		// Not pages: admin, API, feeds, and Cloudflare's email-protection links (they work through Cloudflare's script).
		if ( /^\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed|comments\/feed|cdn-cgi\/)/.test( u.pathname ) ) {
			return null;
		}
		var check = home.origin + u.pathname + u.search;
		return { check: check, shown: u.href, live: live };
	}

	function where( a ) {
		if ( a.closest( 'header, .site-header, .topbar' ) ) {
			return 'header / menu';
		}
		if ( a.closest( 'footer, .site-footer, .cta-band' ) ) {
			return 'footer';
		}
		var names = [];
		var n = a.parentElement;
		while ( n && names.length < 2 && 'BODY' !== n.tagName ) {
			var c = ( n.getAttribute( 'class' ) || '' ).split( /\s+/ ).filter( function ( k ) {
				return k && ! /^(wp-|is-|has-)/.test( k );
			} );
			if ( c.length ) {
				names.unshift( c[ 0 ] );
			}
			n = n.parentElement;
		}
		return names.join( ' > ' );
	}

	function text( a ) {
		var t = ( a.textContent || '' ).replace( /\s+/g, ' ' ).trim();
		if ( ! t ) {
			t = a.getAttribute( 'aria-label' ) || '';
		}
		if ( ! t ) {
			var img = a.querySelector( 'img[alt]' );
			t = img ? '[image] ' + img.getAttribute( 'alt' ) : '[image]';
		}
		return t.length > 90 ? t.slice( 0, 88 ) + '…' : t;
	}

	var checked = {};
	async function answer( url ) {
		if ( checked[ url ] ) {
			return checked[ url ];
		}
		var out = { code: 0, final: url };
		try {
			var r = await fetch( url, { method: 'HEAD', credentials: 'same-origin', redirect: 'follow', cache: 'no-store' } );
			if ( 405 === r.status || 501 === r.status ) {
				r = await fetch( url, { credentials: 'same-origin', redirect: 'follow', cache: 'no-store' } );
			}
			out = { code: r.status, final: r.url || url, redirected: r.redirected };
		} catch ( e ) {
			out = { code: 0, final: url, error: String( e && e.message ? e.message : e ) };
		}
		checked[ url ] = out;
		return out;
	}

	async function lookup( urls ) {
		var res = {};
		for ( var i = 0; i < urls.length; i += 150 ) {
			var body = new FormData();
			body.append( 'action', 'eob_linkcheck' );
			body.append( 'nonce', D.nonce );
			body.append( 'urls', JSON.stringify( urls.slice( i, i + 150 ) ) );
			var r = await fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
			var j = await r.json();
			if ( j && j.success ) {
				Object.assign( res, j.data );
			}
		}
		return res;
	}

	function render() {
		var bad = onlyBad.checked;
		tbody.textContent = '';
		var count = {};
		rows.forEach( function ( r ) {
			count[ r.status ] = ( count[ r.status ] || 0 ) + 1;
			if ( bad && 'OK' === r.status ) {
				return;
			}
			var tr = document.createElement( 'tr' );
			[ r.page, r.where, r.text, r.url, r.answer, r.wp, r.status ].forEach( function ( v, i ) {
				var td = document.createElement( 'td' );
				if ( ( 0 === i && r.pageUrl ) || 3 === i ) {
					var a = document.createElement( 'a' );
					a.href = 0 === i ? r.pageUrl : r.url;
					a.target = '_blank';
					a.rel = 'noopener';
					a.textContent = v;
					td.appendChild( a );
				} else {
					td.textContent = v;
				}
				if ( 6 === i ) {
					td.style.fontWeight = '700';
					td.style.color = 'OK' === v ? '#1a7f37' : ( /^BROKEN/.test( v ) ? '#b91c1c' : '#b45309' );
				}
				tr.appendChild( td );
			} );
			tbody.appendChild( tr );
		} );
		sum.textContent = rows.length + ' links · ' + Object.keys( count ).map( function ( k ) {
			return k + ': ' + count[ k ];
		} ).join( ' · ' );
	}

	function csv() {
		var head = [ 'Page', 'Page URL', 'Where', 'Link text', 'Link address', 'Answer', 'WordPress has', 'Status' ];
		var lines = [ head ].concat( rows.map( function ( r ) {
			return [ r.page, r.pageUrl, r.where, r.text, r.url, r.answer, r.wp, r.status ];
		} ) );
		var t = lines.map( function ( l ) {
			return l.map( function ( v ) {
				v = String( null === v || undefined === v ? '' : v );
				return /[",\n]/.test( v ) ? '"' + v.replace( /"/g, '""' ) + '"' : v;
			} ).join( ',' );
		} ).join( '\r\n' );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( new Blob( [ '﻿' + t ], { type: 'text/csv;charset=utf-8' } ) );
		a.download = 'eob-broken-links-' + new Date().toISOString().slice( 0, 10 ) + '.csv';
		document.body.appendChild( a );
		a.click();
		a.remove();
	}

	run.addEventListener( 'click', async function () {
		run.disabled = true;
		csvBtn.disabled = true;
		rows = [];
		checked = {};
		var found = [];
		var seenGlobal = {};
		// 1. Collect the links of every page.
		for ( var i = 0; i < D.targets.length; i++ ) {
			var t = D.targets[ i ];
			prog.textContent = 'Reading ' + ( i + 1 ) + ' / ' + D.targets.length + ': ' + t.title;
			try {
				var res = await fetch( t.url, { credentials: 'same-origin', cache: 'no-store' } );
				var doc = new DOMParser().parseFromString( await res.text(), 'text/html' );
				doc.querySelectorAll( '#wpadminbar' ).forEach( function ( n ) {
					n.remove();
				} );
				doc.querySelectorAll( 'a[href]' ).forEach( function ( a ) {
					var l = internal( a.getAttribute( 'href' ), t.url );
					if ( ! l ) {
						return;
					}
					var w = where( a );
					var global = 'header / menu' === w || 'footer' === w;
					var key = w + '|' + text( a ) + '|' + l.shown;
					if ( global ) {
						if ( seenGlobal[ key ] ) {
							return;
						}
						seenGlobal[ key ] = 1;
					}
					found.push( { page: global ? 'All pages (header / menu / footer)' : t.title, pageUrl: global ? '' : t.url, where: w, text: text( a ), url: l.shown, check: l.check, live: l.live } );
				} );
			} catch ( e ) {
				rows.push( { page: t.title, pageUrl: t.url, where: '', text: '', url: '', answer: 'page could not be read', wp: '', status: 'BROKEN (page)' } );
			}
			await sleep( 150 );
		}
		// 2. Check every address once.
		var unique = [];
		found.forEach( function ( f ) {
			var u = f.check.split( '#' )[ 0 ];
			if ( -1 === unique.indexOf( u ) ) {
				unique.push( u );
			}
		} );
		for ( var k = 0; k < unique.length; k++ ) {
			prog.textContent = 'Checking ' + ( k + 1 ) + ' / ' + unique.length;
			await answer( unique[ k ] );
		}
		prog.textContent = 'Asking WordPress…';
		var lib = await lookup( unique.map( function ( u ) {
			return checked[ u ].final || u;
		} ).concat( unique ) );
		// 3. Rows.
		found.forEach( function ( f ) {
			var u = f.check.split( '#' )[ 0 ];
			var a = checked[ u ];
			var info = lib[ u ] || lib[ a.final ] || { id: 0 };
			var redirected = a.redirected && a.final.split( '#' )[ 0 ].replace( /\/$/, '' ) !== u.replace( /\/$/, '' );
			var status = 'OK';
			if ( ! a.code || a.code >= 400 ) {
				status = 'BROKEN (' + ( a.code || 'no answer' ) + ')';
			} else if ( info.id && 'publish' !== info.status ) {
				status = 'BROKEN (' + info.status + ')';
			} else if ( redirected ) {
				status = 'REDIRECT';
			}
			if ( f.live && 'OK' === status ) {
				status = 'LIVE DOMAIN';
			}
			rows.push( {
				page: f.page,
				pageUrl: f.pageUrl,
				where: f.where,
				text: f.text,
				url: f.url,
				answer: ( a.code || 'no answer' ) + ( redirected ? ' → ' + a.final : '' ),
				wp: info.id ? info.type + ' #' + info.id + ' "' + info.title + '" (' + info.status + ')' : 'nothing',
				status: status
			} );
		} );
		render();
		prog.textContent = 'Done.';
		run.disabled = false;
		csvBtn.disabled = ! rows.length;
	} );
	csvBtn.addEventListener( 'click', csv );
	onlyBad.addEventListener( 'change', render );
}() );
