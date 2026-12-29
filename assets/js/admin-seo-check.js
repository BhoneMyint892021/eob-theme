/**
 * Tools → EOB tools → 9. SEO check (inc/seo-check.php). READ-ONLY.
 * Loads every page as visitors get it, reads its SEO data, asks the server
 * for the word counts, checks the internal links once, fills the table.
 */
( function () {
	'use strict';
	var D = window.eobSeoCheck;
	var run = document.getElementById( 'eob-sc-run' );
	if ( ! D || ! run ) {
		return;
	}
	var csvBtn = document.getElementById( 'eob-sc-csv' );
	var onlyBad = document.getElementById( 'eob-sc-bad' );
	var prog = document.getElementById( 'eob-sc-progress' );
	var sum = document.getElementById( 'eob-sc-sum' );
	var tbody = document.querySelector( '#eob-sc-table tbody' );
	var home = new URL( D.home );
	var rows = [];

	function sleep( ms ) {
		return new Promise( function ( r ) {
			setTimeout( r, ms );
		} );
	}
	function norm( s ) {
		return ( s || '' ).replace( /\s+/g, ' ' ).trim();
	}
	function len( s ) {
		return Array.from( s || '' ).length;
	}
	function path( u ) {
		try {
			var x = new URL( u, D.home );
			return x.pathname + x.search;
		} catch ( e ) {
			return u;
		}
	}

	async function words( id ) {
		var body = new FormData();
		body.append( 'action', 'eob_seocheck' );
		body.append( 'nonce', D.nonce );
		body.append( 'id', String( id ) );
		try {
			var r = await fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
			var j = await r.json();
			return j && j.success ? j.data : null;
		} catch ( e ) {
			return null;
		}
	}

	// Read the SEO data of one page from its HTML.
	function read( html, url ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		doc.querySelectorAll( '#wpadminbar' ).forEach( function ( n ) {
			n.remove();
		} );
		var meta = function ( sel, attr ) {
			var el = doc.querySelector( sel );
			return el ? norm( el.getAttribute( attr || 'content' ) ) : '';
		};
		var h1s = Array.prototype.map.call( doc.querySelectorAll( 'h1' ), function ( h ) {
			return norm( h.textContent );
		} );
		var types = [];
		doc.querySelectorAll( 'script[type="application/ld+json"]' ).forEach( function ( s ) {
			try {
				var j = JSON.parse( s.textContent );
				( j[ '@graph' ] || [ j ] ).forEach( function ( n ) {
					[].concat( n[ '@type' ] || [] ).forEach( function ( t ) {
						if ( -1 === types.indexOf( t ) ) {
							types.push( t );
						}
					} );
				} );
			} catch ( e ) {}
		} );
		var rmSchema = !! doc.querySelector( 'script.rank-math-schema, script.rank-math-schema-pro' );
		// Real photos without alt: Media Library images (wp-image-N / attachment-*),
		// not in the header / footer, not YouTube thumbnails, not icons.
		var noAlt = [];
		doc.querySelectorAll( 'img' ).forEach( function ( img ) {
			var src = img.getAttribute( 'src' ) || '';
			var cls = img.getAttribute( 'class' ) || '';
			if ( img.closest( 'header, footer, .site-header, .site-footer, .topbar, .cta-band' ) ) {
				return;
			}
			if ( /youtube\.com\/vi|ytimg\.com/.test( src ) || ! /wp-content\/uploads/.test( src + ' ' + ( img.getAttribute( 'srcset' ) || '' ) ) ) {
				return;
			}
			var w = parseInt( img.getAttribute( 'width' ) || '0', 10 );
			if ( ( w && w < 80 ) || /\b(review__img|rv__av|pay__icon|brand__img)\b/.test( cls ) ) {
				return; // Icons and 52 px review avatars.
			}
			if ( '' === norm( img.getAttribute( 'alt' ) ) ) {
				var m = cls.match( /wp-image-(\d+)/ );
				noAlt.push( src.split( '/' ).pop().split( '?' )[ 0 ] + ( m ? ' #' + m[ 1 ] : '' ) );
			}
		} );
		var links = {};
		doc.querySelectorAll( 'a[href]' ).forEach( function ( a ) {
			var u;
			try {
				u = new URL( a.getAttribute( 'href' ), url );
			} catch ( e ) {
				return;
			}
			if ( u.hostname !== home.hostname || ! /^https?:$/.test( u.protocol ) ) {
				return;
			}
			if ( /^\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed|cdn-cgi\/|wp-content\/)/.test( u.pathname ) ) {
				return;
			}
			links[ u.origin + u.pathname + u.search ] = 1;
		} );
		return {
			title: norm( doc.title ),
			desc: meta( 'meta[name="description"]' ),
			canonical: meta( 'link[rel="canonical"]', 'href' ),
			robots: meta( 'meta[name="robots"]' ),
			h1s: h1s,
			types: types,
			rmSchema: rmSchema,
			og: meta( 'meta[property="og:image"]' ),
			noAlt: noAlt,
			links: Object.keys( links )
		};
	}

	var checked = {};
	async function status( u ) {
		if ( undefined !== checked[ u ] ) {
			return checked[ u ];
		}
		var code = 0;
		try {
			var r = await fetch( u, { method: 'HEAD', credentials: 'same-origin', cache: 'no-store' } );
			if ( 405 === r.status ) {
				r = await fetch( u, { credentials: 'same-origin', cache: 'no-store' } );
			}
			code = r.status;
		} catch ( e ) {
			code = 0;
		}
		checked[ u ] = code;
		return code;
	}

	function render() {
		var bad = onlyBad.checked;
		tbody.textContent = '';
		rows.forEach( function ( r ) {
			if ( bad && ! r.flags.length ) {
				return;
			}
			var tr = document.createElement( 'tr' );
			cells( r ).forEach( function ( v, i ) {
				var td = document.createElement( 'td' );
				if ( 0 === i ) {
					var a = document.createElement( 'a' );
					a.href = r.url;
					a.target = '_blank';
					a.rel = 'noopener';
					a.textContent = r.page;
					td.appendChild( a );
					td.appendChild( document.createElement( 'br' ) );
					var s = document.createElement( 'small' );
					s.textContent = path( r.url );
					td.appendChild( s );
				} else {
					td.textContent = v;
				}
				if ( 12 === i ) {
					td.style.fontWeight = '700';
					td.style.color = v ? '#b91c1c' : '#1a7f37';
					td.textContent = v || 'OK';
				}
				tr.appendChild( td );
			} );
			tbody.appendChild( tr );
		} );
	}

	function cells( r ) {
		return [
			r.page,
			r.answer,
			r.title + ' (' + len( r.title ) + ')',
			r.desc ? r.desc + ' (' + len( r.desc ) + ')' : '(empty)',
			r.h1s.length + ': ' + r.h1s.join( ' | ' ),
			r.words,
			r.noAlt.length ? r.noAlt.length + ': ' + r.noAlt.join( ', ' ) : '0',
			r.links + ( r.broken.length ? ' (' + r.broken.length + ' broken: ' + r.broken.join( ', ' ) + ')' : '' ),
			r.canonical === r.url ? 'self' : ( r.canonical || '(none)' ),
			r.robots || '(none)',
			r.schema,
			r.og ? 'yes' : 'no',
			r.flags.join( '; ' )
		];
	}

	function totals() {
		var n = rows.length;
		var c = function ( f ) {
			return rows.filter( f ).length;
		};
		var parts = [
			n + ' pages',
			c( function ( r ) {
				return '200' !== String( r.code );
			} ) + ' not 200',
			c( function ( r ) {
				return ! r.title;
			} ) + ' without SEO title',
			c( function ( r ) {
				return r.dupTitle;
			} ) + ' with a duplicate title',
			c( function ( r ) {
				return len( r.title ) > 60;
			} ) + ' with a title > 60',
			c( function ( r ) {
				return ! r.desc;
			} ) + ' without meta description',
			c( function ( r ) {
				return r.dupDesc;
			} ) + ' with a duplicate description',
			c( function ( r ) {
				return len( r.desc ) > 160;
			} ) + ' with a description > 160',
			c( function ( r ) {
				return 0 === r.h1s.length;
			} ) + ' without H1',
			c( function ( r ) {
				return r.h1s.length > 1;
			} ) + ' with two or more H1s',
			c( function ( r ) {
				return r.wordLoss;
			} ) + ' with > 5% fewer words',
			rows.reduce( function ( a, r ) {
				return a + r.noAlt.length;
			}, 0 ) + ' photos without alt',
			rows.reduce( function ( a, r ) {
				return a + r.broken.length;
			}, 0 ) + ' broken links',
			c( function ( r ) {
				return /noindex/i.test( r.robots );
			} ) + ' noindex (expected on staging)',
			c( function ( r ) {
				return 'no' === r.schema;
			} ) + ' without schema',
			c( function ( r ) {
				return ! r.og;
			} ) + ' without OG image'
		];
		sum.textContent = parts.join( ' · ' );
	}

	function csv() {
		var head = [ 'Page', 'URL', 'Answer', 'SEO title', 'Title length', 'Meta description', 'Description length', 'H1 count', 'H1 text', 'Words: original → now', 'Photos without alt', 'Internal links', 'Broken links', 'Canonical', 'Robots', 'Schema', 'OG image', 'Flags' ];
		var lines = [ head ].concat( rows.map( function ( r ) {
			return [ r.page, r.url, r.answer, r.title, len( r.title ), r.desc, len( r.desc ), r.h1s.length, r.h1s.join( ' | ' ), r.words, r.noAlt.join( ', ' ), r.links, r.broken.join( ' ' ), r.canonical, r.robots, r.schema, r.og ? 'yes' : 'no', r.flags.join( '; ' ) ];
		} ) );
		var t = lines.map( function ( l ) {
			return l.map( function ( v ) {
				v = String( null === v || undefined === v ? '' : v );
				return /[",\n]/.test( v ) ? '"' + v.replace( /"/g, '""' ) + '"' : v;
			} ).join( ',' );
		} ).join( '\r\n' );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( new Blob( [ '﻿' + t ], { type: 'text/csv;charset=utf-8' } ) );
		a.download = 'eob-seo-check-' + new Date().toISOString().slice( 0, 10 ) + '.csv';
		document.body.appendChild( a );
		a.click();
		a.remove();
	}

	run.addEventListener( 'click', async function () {
		run.disabled = true;
		csvBtn.disabled = true;
		rows = [];
		checked = {};
		var i;
		for ( i = 0; i < D.targets.length; i++ ) {
			var t = D.targets[ i ];
			prog.textContent = 'Reading ' + ( i + 1 ) + ' / ' + D.targets.length + ': ' + t.title;
			var r = { page: t.title, url: t.url, flags: [], broken: [], noAlt: [], h1s: [], title: '', desc: '', canonical: '', robots: '', og: '', schema: 'no', links: 0, words: '', code: 0, answer: '' };
			try {
				var res = await fetch( t.url, { credentials: 'same-origin', cache: 'no-store' } );
				if ( res.status >= 500 ) {
					// Server busy ("Error establishing a database connection"): wait, try once more.
					prog.textContent = 'Server busy, trying ' + t.title + ' again…';
					await sleep( 5000 );
					res = await fetch( t.url, { credentials: 'same-origin', cache: 'no-store' } );
					r.retried = true;
				}
				r.code = res.status;
				r.answer = res.status + ( res.redirected ? ' → ' + res.url : '' );
				if ( res.redirected ) {
					r.flags.push( 'redirects' );
				}
				var s = read( await res.text(), res.url || t.url );
				r.title = s.title;
				r.desc = s.desc;
				r.canonical = s.canonical;
				r.robots = s.robots;
				r.h1s = s.h1s;
				r.og = s.og;
				r.schema = s.types.length ? ( s.rmSchema ? 'yes (Rank Math): ' : 'yes: ' ) + s.types.join( ', ' ) : 'no';
				r.noAlt = s.noAlt;
				r.linkList = s.links;
				r.links = s.links.length;
			} catch ( e ) {
				r.answer = 'could not be read';
			}
			var w = await words( t.id );
			if ( w ) {
				r.words = w.before ? w.expected + ' → ' + w.now : '— → ' + w.now + ( w.note ? ' (' + w.note + ')' : '' );
				r.wordLoss = w.expected > 0 && w.now < 0.95 * w.expected;
			}
			rows.push( r );
			await sleep( 1000 ); // One page at a time, 1 second apart: staging must not get overloaded.
		}
		// Broken internal links: each address once.
		var all = [];
		rows.forEach( function ( r ) {
			( r.linkList || [] ).forEach( function ( u ) {
				if ( -1 === all.indexOf( u ) ) {
					all.push( u );
				}
			} );
		} );
		for ( i = 0; i < all.length; i++ ) {
			prog.textContent = 'Checking links ' + ( i + 1 ) + ' / ' + all.length;
			await status( all[ i ] );
			await sleep( 250 );
		}
		// Flags.
		var titles = {};
		var descs = {};
		rows.forEach( function ( r ) {
			if ( r.title ) {
				titles[ r.title.toLowerCase() ] = ( titles[ r.title.toLowerCase() ] || 0 ) + 1;
			}
			if ( r.desc ) {
				descs[ r.desc.toLowerCase() ] = ( descs[ r.desc.toLowerCase() ] || 0 ) + 1;
			}
		} );
		rows.forEach( function ( r ) {
			r.broken = ( r.linkList || [] ).filter( function ( u ) {
				return ! checked[ u ] || checked[ u ] >= 400;
			} ).map( path );
			r.dupTitle = !! r.title && titles[ r.title.toLowerCase() ] > 1;
			r.dupDesc = !! r.desc && descs[ r.desc.toLowerCase() ] > 1;
			if ( 200 !== r.code ) {
				r.flags.unshift( 'answer ' + ( r.code || 'none' ) + ( r.retried ? ' (also on the 2nd try)' : '' ) );
			}
			if ( ! r.title ) {
				r.flags.push( 'no SEO title' );
			} else if ( len( r.title ) > 60 ) {
				r.flags.push( 'title > 60' );
			}
			if ( r.dupTitle ) {
				r.flags.push( 'duplicate title' );
			}
			if ( ! r.desc ) {
				r.flags.push( 'no meta description' );
			} else if ( len( r.desc ) > 160 ) {
				r.flags.push( 'description > 160' );
			}
			if ( r.dupDesc ) {
				r.flags.push( 'duplicate description' );
			}
			if ( 1 !== r.h1s.length ) {
				r.flags.push( r.h1s.length + ' H1' );
			}
			if ( r.wordLoss ) {
				r.flags.push( 'words > 5% lower' );
			}
			if ( r.noAlt.length ) {
				r.flags.push( r.noAlt.length + ' photo(s) without alt' );
			}
			if ( r.broken.length ) {
				r.flags.push( r.broken.length + ' broken link(s)' );
			}
			if ( 'no' === r.schema ) {
				r.flags.push( 'no schema' );
			}
			if ( ! r.og ) {
				r.flags.push( 'no OG image' );
			}
		} );
		totals();
		render();
		prog.textContent = 'Done.';
		run.disabled = false;
		csvBtn.disabled = ! rows.length;
	} );
	csvBtn.addEventListener( 'click', csv );
	onlyBad.addEventListener( 'change', render );
}() );
