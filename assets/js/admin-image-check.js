/**
 * Tools → EOB tools → 7. Image check (inc/image-check.php). READ-ONLY.
 * Loads each page, lays it out in a hidden 1440 px frame without scripts,
 * measures every image and CSS background, asks the server what the Media
 * Library has for each file, then fills the table. Nothing is saved.
 */
( function () {
	'use strict';
	var D = window.eobImgCheck;
	var run = document.getElementById( 'eob-ic-run' );
	if ( ! D || ! run ) {
		return;
	}
	var csvBtn = document.getElementById( 'eob-ic-csv' );
	var onlyBad = document.getElementById( 'eob-ic-bad' );
	var prog = document.getElementById( 'eob-ic-progress' );
	var sum = document.getElementById( 'eob-ic-sum' );
	var tbody = document.querySelector( '#eob-ic-table tbody' );
	var frame = document.getElementById( 'eob-ic-frame' );
	var rows = [];
	var seenGlobal = {};
	var VW = 1440;

	function sleep( ms ) {
		return new Promise( function ( r ) {
			setTimeout( r, ms );
		} );
	}

	// "url 300w, url2 600w" → [{u, w, x}]
	function parseSrcset( s ) {
		var out = [];
		( s || '' ).split( /,\s+(?=\S)/ ).forEach( function ( part ) {
			var bits = part.trim().split( /\s+/ );
			if ( ! bits[ 0 ] ) {
				return;
			}
			var d = bits[ 1 ] || '1x';
			out.push( {
				u: bits[ 0 ],
				w: /w$/.test( d ) ? parseFloat( d ) : 0,
				x: /x$/.test( d ) ? parseFloat( d ) : 0
			} );
		} );
		return out;
	}

	// The slot width (CSS px) the sizes attribute gives at this viewport, or null.
	function evalSizes( sizes, win, shown ) {
		if ( ! sizes ) {
			return null;
		}
		var parts = [];
		var depth = 0;
		var cur = '';
		for ( var i = 0; i < sizes.length; i++ ) {
			var c = sizes[ i ];
			if ( '(' === c ) {
				depth++;
			} else if ( ')' === c ) {
				depth--;
			}
			if ( ',' === c && 0 === depth ) {
				parts.push( cur.trim() );
				cur = '';
			} else {
				cur += c;
			}
		}
		parts.push( cur.trim() );
		for ( var j = 0; j < parts.length; j++ ) {
			var p = parts[ j ];
			if ( 'auto' === p ) {
				return shown;
			}
			var m = p.match( /^(.*?)\s*(calc\(.*\)|[\d.]+(?:px|vw|em|rem))$/ );
			if ( ! m ) {
				continue;
			}
			var media = m[ 1 ].trim();
			if ( media && ! win.matchMedia( media ).matches ) {
				continue;
			}
			var len = m[ 2 ];
			var n = parseFloat( len );
			if ( /px$/.test( len ) ) {
				return n;
			}
			if ( /vw$/.test( len ) ) {
				return n * VW / 100;
			}
			if ( /r?em$/.test( len ) ) {
				return n * 16;
			}
			return shown; // calc(): use the measured width.
		}
		return null;
	}

	// What a 2× screen at 1440 px loads: {u, w (descriptor or 0)}.
	function chooseLoaded( src, srcset, sizes, win, shown ) {
		var c = parseSrcset( srcset );
		var ws = c.filter( function ( e ) {
			return e.w;
		} );
		if ( ws.length ) {
			var slot = evalSizes( sizes, win, shown );
			if ( null === slot ) {
				slot = sizes ? shown : VW;
			}
			var need = slot * 2;
			ws.sort( function ( a, b ) {
				return a.w - b.w;
			} );
			for ( var i = 0; i < ws.length; i++ ) {
				if ( ws[ i ].w >= need ) {
					return ws[ i ];
				}
			}
			return ws[ ws.length - 1 ];
		}
		var xs = c.filter( function ( e ) {
			return e.x >= 2;
		} );
		if ( xs.length ) {
			return { u: xs[ 0 ].u, w: 0 };
		}
		return { u: src, w: 0 };
	}

	function where( el ) {
		var names = [];
		var n = el.parentElement;
		var skip = /^(wp-|is-|has-|aligncenter|alignleft|alignright|size-|attachment-)/;
		while ( n && names.length < 3 && 'BODY' !== n.tagName ) {
			var cls = ( n.getAttribute( 'class' ) || '' ).split( /\s+/ ).filter( function ( k ) {
				return k && ! skip.test( k );
			} );
			if ( cls.length ) {
				names.unshift( cls[ 0 ] );
			}
			n = n.parentElement;
		}
		return names.join( ' > ' );
	}

	function isGlobal( el ) {
		return !! el.closest( 'header, footer, .site-header, .site-footer, .topbar, .cta-band' );
	}

	function absUrl( u, base ) {
		try {
			return new URL( u, base ).href;
		} catch ( e ) {
			return u;
		}
	}

	// Page HTML → document for the frame: no scripts, no inline handlers,
	// lazy images made real, stylesheets loaded as normal.
	function prepare( html, url ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		doc.querySelectorAll( 'link[rel="preload"][as="style"]' ).forEach( function ( l ) {
			l.setAttribute( 'rel', 'stylesheet' );
		} );
		doc.querySelectorAll( 'link[rel="stylesheet"][media="print"][onload]' ).forEach( function ( l ) {
			l.setAttribute( 'media', 'all' );
		} );
		doc.querySelectorAll( 'script, noscript, iframe' ).forEach( function ( s ) {
			s.remove();
		} );
		doc.querySelectorAll( '*' ).forEach( function ( el ) {
			for ( var i = el.attributes.length - 1; i >= 0; i-- ) {
				if ( /^on/i.test( el.attributes[ i ].name ) ) {
					el.removeAttribute( el.attributes[ i ].name );
				}
			}
		} );
		var info = [];
		doc.querySelectorAll( 'img' ).forEach( function ( img, k ) {
			var src = img.getAttribute( 'src' ) || '';
			var lazySrc = img.getAttribute( 'data-src' ) || img.getAttribute( 'data-lazy-src' ) || img.getAttribute( 'data-orig-src' ) || '';
			var lazySet = img.getAttribute( 'data-srcset' ) || img.getAttribute( 'data-lazy-srcset' ) || '';
			var srcset = img.getAttribute( 'srcset' ) || '';
			// <picture>: browsers take the WebP <source> (theme copies), so count that one.
			var pic = img.parentElement && 'PICTURE' === img.parentElement.tagName ? img.parentElement.querySelector( 'source[type="image/webp"][srcset]' ) : null;
			var placeholder = /^data:/.test( src ) || ( !! lazySrc && lazySrc !== src ) || /\blazyload\b/.test( img.className );
			var realSrc = lazySrc && placeholder ? lazySrc : src;
			var realSet = lazySet && placeholder ? lazySet : srcset;
			var m = ( img.className || '' ).match( /wp-image-(\d+)/ );
			info.push( {
				k: k,
				src: absUrl( realSrc, url ),
				srcset: pic ? pic.getAttribute( 'srcset' ) : realSet,
				sizes: ( pic && pic.getAttribute( 'sizes' ) ) || img.getAttribute( 'sizes' ) || img.getAttribute( 'data-sizes' ) || '',
				id: m ? parseInt( m[ 1 ], 10 ) : 0,
				placeholder: placeholder,
				alt: img.hasAttribute( 'alt' ) ? img.getAttribute( 'alt' ) : null, // null = no alt attribute at all.
				photon: /\/\/i[0-3]\.wp\.com\//.test( src + ' ' + srcset + ' ' + lazySrc + ' ' + lazySet ),
				loading: ( img.getAttribute( 'loading' ) || 'auto' ) + ( img.getAttribute( 'fetchpriority' ) ? ' / ' + img.getAttribute( 'fetchpriority' ) : '' )
			} );
			img.setAttribute( 'data-eobk', String( k ) );
			img.setAttribute( 'src', realSrc );
			if ( realSet ) {
				img.setAttribute( 'srcset', realSet );
			}
			img.setAttribute( 'loading', 'eager' );
		} );
		var base = doc.createElement( 'base' );
		base.setAttribute( 'href', url );
		doc.head.insertBefore( base, doc.head.firstChild );
		return { html: '<!doctype html>' + doc.documentElement.outerHTML, info: info };
	}

	function loadFrame( html ) {
		return new Promise( function ( resolve ) {
			var done = false;
			frame.onload = function () {
				if ( ! done ) {
					done = true;
					resolve();
				}
			};
			frame.srcdoc = html;
			setTimeout( function () {
				if ( ! done ) {
					done = true;
					resolve();
				}
			}, 20000 );
		} );
	}

	async function waitImages( doc ) {
		var imgs = Array.prototype.slice.call( doc.images );
		var t0 = Date.now();
		while ( Date.now() - t0 < 12000 ) {
			if ( imgs.every( function ( i ) {
				return i.complete;
			} ) ) {
				break;
			}
			await sleep( 250 );
		}
		try {
			await doc.fonts.ready;
		} catch ( e ) {}
		await sleep( 300 );
	}

	async function lookup( items ) {
		var out = {};
		for ( var i = 0; i < items.length; i += 200 ) {
			var body = new FormData();
			body.append( 'action', 'eob_imgcheck' );
			body.append( 'nonce', D.nonce );
			body.append( 'items', JSON.stringify( items.slice( i, i + 200 ) ) );
			var r = await fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
			var j = await r.json();
			if ( j && j.success ) {
				Object.assign( out, j.data );
			}
		}
		return out;
	}

	function natural( u ) {
		return new Promise( function ( resolve ) {
			var im = new Image();
			im.onload = function () {
				resolve( im.naturalWidth );
			};
			im.onerror = function () {
				resolve( 0 );
			};
			im.src = u;
			setTimeout( function () {
				resolve( 0 );
			}, 8000 );
		} );
	}

	function ytBigger( u ) {
		return /(img\.youtube\.com|i\.ytimg\.com)\/vi(_webp)?\/[^/]+\/(hq|mq|sd)?default\.(jpg|webp)/.test( u );
	}

	function status( r ) {
		if ( r.shown < 1 ) {
			return 'NOT SHOWN';
		}
		var need = r.shown * 2;
		if ( r.loaded >= need ) {
			return 'OK';
		}
		if ( r.id ) {
			if ( r.ow && r.ow < r.shown * 1.5 ) {
				return 'TOO SMALL';
			}
			if ( r.max > r.loaded ) {
				return 'FIX (code)';
			}
			return 'OK (largest file)';
		}
		if ( ytBigger( r.url ) ) {
			return 'FIX (code)';
		}
		if ( r.loaded && r.loaded < r.shown * 1.5 ) {
			return 'TOO SMALL';
		}
		return r.loaded ? 'OK (largest file)' : '?';
	}

	async function checkPage( t ) {
		var res = await fetch( t.url, { credentials: 'same-origin', cache: 'no-store' } );
		if ( ! res.ok ) {
			rows.push( { page: t.title, pageUrl: t.url, where: 'HTTP ' + res.status, file: '', status: 'ERROR' } );
			return;
		}
		var prep = prepare( await res.text(), res.url || t.url );
		await loadFrame( prep.html );
		var win = frame.contentWindow;
		var doc = frame.contentDocument;
		await waitImages( doc );
		var found = [];
		prep.info.forEach( function ( inf ) {
			var el = doc.querySelector( 'img[data-eobk="' + inf.k + '"]' );
			if ( ! el ) {
				return;
			}
			var rect = el.getBoundingClientRect();
			var visible = rect.width > 0 && 'hidden' !== win.getComputedStyle( el ).visibility;
			var shown = visible ? Math.round( rect.width ) : 0;
			var ch = chooseLoaded( inf.src, inf.srcset, inf.sizes, win, shown );
			found.push( {
				inf: inf,
				el: el,
				global: isGlobal( el ),
				where: where( el ),
				shown: shown,
				loadUrl: absUrl( ch.u, t.url ),
				loadW: ch.w,
				nat: el.currentSrc === absUrl( ch.u, t.url ) || ! inf.srcset ? el.naturalWidth : 0
			} );
		} );
		// CSS background images.
		Array.prototype.forEach.call( doc.querySelectorAll( 'body *' ), function ( el ) {
			var bg = win.getComputedStyle( el ).backgroundImage;
			var m = bg && bg.match( /url\(["']?([^"')]+)["']?\)/ );
			if ( ! m || /^data:/.test( m[ 1 ] ) ) {
				return;
			}
			var rect = el.getBoundingClientRect();
			found.push( {
				inf: { src: absUrl( m[ 1 ], t.url ), srcset: '', sizes: '', id: 0, placeholder: false, photon: /\/\/i[0-3]\.wp\.com\//.test( m[ 1 ] ), loading: 'CSS background' },
				el: el,
				global: isGlobal( el ),
				where: 'CSS background: ' + where( el ),
				shown: Math.round( rect.width ),
				loadUrl: absUrl( m[ 1 ], t.url ),
				loadW: 0,
				nat: 0
			} );
		} );
		var items = [];
		var seen = {};
		found.forEach( function ( f ) {
			[ f.inf.src, f.loadUrl ].forEach( function ( u ) {
				if ( u && ! seen[ u ] ) {
					seen[ u ] = 1;
					items.push( { u: u, id: f.inf.id } );
				}
			} );
		} );
		var lib = items.length ? await lookup( items ) : {};
		for ( var i = 0; i < found.length; i++ ) {
			var f = found[ i ];
			var key = f.inf.src + '|' + f.where;
			if ( f.global ) {
				if ( seenGlobal[ key ] ) {
					continue;
				}
				seenGlobal[ key ] = 1;
			}
			var a = lib[ f.inf.src ] || { id: 0, name: f.inf.src.split( '/' ).pop() };
			var l = lib[ f.loadUrl ] || a;
			var loaded = f.loadW || ( l.id ? l.sw : 0 ) || f.nat;
			if ( ! loaded && ! l.id ) {
				loaded = await natural( f.loadUrl );
			}
			var r = {
				page: f.global ? 'All pages (header / footer / bottom band)' : t.title,
				pageUrl: f.global ? '' : t.url,
				where: f.where,
				file: a.id ? a.file : a.name,
				url: f.inf.src,
				id: a.id || '',
				ow: a.ow || 0,
				oh: a.oh || 0,
				size: a.id ? a.size + ( a.sw ? ' (' + a.sw + ')' : '' ) : ( f.nat ? 'not in Media Library (' + f.nat + ')' : 'not in Media Library' ),
				shown: f.shown,
				loaded: Math.round( loaded || 0 ),
				max: a.max || 0,
				photon: [ f.inf.photon ? 'Photon i0.wp.com' : '', f.inf.placeholder ? 'lazy placeholder' : '' ].filter( Boolean ).join( ', ' ),
				loading: f.inf.loading,
				alt: undefined === f.inf.alt ? '(CSS background)' : ( null === f.inf.alt ? '(no alt attribute)' : ( '' === f.inf.alt.trim() ? '(empty)' : f.inf.alt ) )
			};
			r.status = status( r );
			rows.push( r );
		}
	}

	function cells( r ) {
		return [
			r.page,
			r.where,
			r.file,
			r.id,
			r.ow ? r.ow + '×' + r.oh : '',
			r.size,
			r.shown ? r.shown + ' px' : '',
			r.loaded ? r.loaded + ' px' : '',
			r.max ? r.max + ' px' : '',
			r.status,
			r.photon,
			r.loading,
			r.alt || ''
		];
	}

	function render() {
		var bad = onlyBad.checked;
		tbody.textContent = '';
		var count = {};
		rows.forEach( function ( r ) {
			count[ r.status ] = ( count[ r.status ] || 0 ) + 1;
			if ( bad && 'FIX (code)' !== r.status && 'TOO SMALL' !== r.status ) {
				return;
			}
			var tr = document.createElement( 'tr' );
			cells( r ).forEach( function ( v, i ) {
				var td = document.createElement( 'td' );
				if ( 0 === i && r.pageUrl ) {
					var a = document.createElement( 'a' );
					a.href = r.pageUrl;
					a.target = '_blank';
					a.rel = 'noopener';
					a.textContent = v;
					td.appendChild( a );
				} else if ( 2 === i && r.url ) {
					var b = document.createElement( 'a' );
					b.href = r.url;
					b.target = '_blank';
					b.rel = 'noopener';
					b.textContent = v;
					td.appendChild( b );
				} else {
					td.textContent = v;
				}
				if ( 9 === i ) {
					td.style.fontWeight = '700';
					td.style.color = 'OK' === v ? '#1a7f37' : ( 'FIX (code)' === v ? '#b45309' : ( 'TOO SMALL' === v || 'ERROR' === v ? '#b91c1c' : '' ) );
				}
				tr.appendChild( td );
			} );
			tbody.appendChild( tr );
		} );
		sum.textContent = rows.length + ' images · ' + Object.keys( count ).map( function ( k ) {
			return k + ': ' + count[ k ];
		} ).join( ' · ' );
	}

	function csv() {
		var head = [ 'Page', 'Page URL', 'Where', 'File', 'File URL', 'Attachment ID', 'Original width', 'Original height', 'Size in src (width)', 'Shown on desktop (px)', 'Loaded on retina (px)', 'Biggest file (px)', 'Status', 'Photon / placeholder', 'Loading', 'Alt text' ];
		var lines = [ head ].concat( rows.map( function ( r ) {
			return [ r.page, r.pageUrl, r.where, r.file, r.url || '', r.id, r.ow || '', r.oh || '', r.size || '', r.shown || '', r.loaded || '', r.max || '', r.status, r.photon || '', r.loading || '', r.alt || '' ];
		} ) );
		var text = lines.map( function ( l ) {
			return l.map( function ( v ) {
				v = String( null === v || undefined === v ? '' : v );
				return /[",\n]/.test( v ) ? '"' + v.replace( /"/g, '""' ) + '"' : v;
			} ).join( ',' );
		} ).join( '\r\n' );
		var blob = new Blob( [ '﻿' + text ], { type: 'text/csv;charset=utf-8' } );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = 'eob-image-check-' + new Date().toISOString().slice( 0, 10 ) + '.csv';
		document.body.appendChild( a );
		a.click();
		a.remove();
	}

	run.addEventListener( 'click', async function () {
		run.disabled = true;
		csvBtn.disabled = true;
		rows = [];
		seenGlobal = {};
		tbody.textContent = '';
		for ( var i = 0; i < D.targets.length; i++ ) {
			var t = D.targets[ i ];
			prog.textContent = ( i + 1 ) + ' / ' + D.targets.length + ': ' + t.title;
			try {
				await checkPage( t );
			} catch ( e ) {
				rows.push( { page: t.title, pageUrl: t.url, where: String( e && e.message ? e.message : e ), file: '', status: 'ERROR' } );
			}
			render();
			await sleep( 300 );
		}
		frame.srcdoc = '';
		prog.textContent = 'Done.';
		run.disabled = false;
		csvBtn.disabled = ! rows.length;
	} );
	csvBtn.addEventListener( 'click', csv );
	onlyBad.addEventListener( 'change', render );
}() );
