/* Guía Viajero · directorio: filtros sin recargar, estado «abierto ahora», compartir y medición de Meta.
   Todo funciona sin JavaScript (formulario y paginación normales); esto solo mejora la experiencia. */
( function () {
	'use strict';

	var cfg = window.gvdConfig || { i18n: {} };
	var t = cfg.i18n || {};
	document.documentElement.classList.add( 'gvd-js' );

	function uid() {
		return 'gvd-' + Date.now().toString( 36 ) + '-' + Math.random().toString( 36 ).slice( 2, 10 );
	}
	function cookie( name ) {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ) : '';
	}

	/* ---------- Medición (Pixel + API de Conversiones), apagada si no está configurada ---------- */
	var STANDARD = [ 'Contact', 'FindLocation', 'Schedule', 'Search', 'ViewContent' ];
	function track( event, data ) {
		if ( ! cfg.tracking ) {
			return;
		}
		var eventId = uid();
		data = data || {};
		if ( typeof window.fbq === 'function' ) {
			window.fbq( STANDARD.indexOf( event ) > -1 ? 'track' : 'trackCustom', event, data, { eventID: eventId } );
		}
		if ( cfg.endpoint ) {
			var body = JSON.stringify( {
				event: event,
				event_id: eventId,
				post_id: data.content_ids ? Number( data.content_ids[ 0 ] ) : 0,
				action: data.action || '',
				search: data.search_string || '',
				url: location.href,
				fbp: cookie( '_fbp' ),
				fbc: cookie( '_fbc' )
			} );
			if ( navigator.sendBeacon ) {
				navigator.sendBeacon( cfg.endpoint, new Blob( [ body ], { type: 'application/json' } ) );
			} else {
				fetch( cfg.endpoint, { method: 'POST', body: body, headers: { 'Content-Type': 'application/json' }, keepalive: true } ).catch( function () {} );
			}
		}
	}
	track( 'PageView' );
	if ( window.gvdView ) {
		track( 'ViewContent', window.gvdView );
	}
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( '[data-gvd-event]' );
		if ( a ) {
			track( a.getAttribute( 'data-gvd-event' ), { content_ids: [ a.getAttribute( 'data-gvd-id' ) ], content_type: 'establecimiento', action: a.getAttribute( 'data-gvd-action' ) } );
		}
	} );

	/* ---------- Horario: abierto ahora (hora de Colombia) ---------- */
	var DAY_KEYS = [ 'dom', 'lun', 'mar', 'mie', 'jue', 'vie', 'sab' ];
	function nowInColombia() {
		try {
			var parts = new Intl.DateTimeFormat( 'en-US', { timeZone: 'America/Bogota', weekday: 'short', hour: '2-digit', minute: '2-digit', hour12: false } ).formatToParts( new Date() );
			var get = function ( type ) {
				return ( parts.filter( function ( p ) { return p.type === type; } )[ 0 ] || {} ).value;
			};
			var day = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ].indexOf( get( 'weekday' ) );
			return { day: day, min: ( Number( get( 'hour' ) ) % 24 ) * 60 + Number( get( 'minute' ) ) };
		} catch ( err ) {
			var d = new Date();
			return { day: d.getDay(), min: d.getHours() * 60 + d.getMinutes() };
		}
	}
	function toMin( hhmm ) {
		var p = String( hhmm || '' ).split( ':' );
		return p.length === 2 ? Number( p[ 0 ] ) * 60 + Number( p[ 1 ] ) : null;
	}
	function label( hhmm ) {
		var m = toMin( hhmm );
		if ( m === null ) {
			return '';
		}
		var h = Math.floor( m / 60 ), mm = m % 60, h12 = h % 12 || 12;
		return h12 + ':' + ( mm < 10 ? '0' : '' ) + mm + ( h < 12 ? ' a. m.' : ' p. m.' );
	}
	function status( week ) {
		var now = nowInColombia();
		var today = week[ now.day ];
		var yest = week[ ( now.day + 6 ) % 7 ];
		// Turno de ayer que cruza la medianoche.
		if ( yest && ! yest.x && ! yest.a && toMin( yest.c ) !== null && toMin( yest.c ) < toMin( yest.o ) && now.min < toMin( yest.c ) ) {
			return { open: true, until: label( yest.c ) };
		}
		if ( ! today ) {
			return null;
		}
		if ( today.x ) {
			return { open: false, text: t.closedToday || 'Hoy cerrado' };
		}
		if ( today.a ) {
			return { open: true, text: t.open24 || 'Abierto 24 horas' };
		}
		var o = toMin( today.o ), c = toMin( today.c );
		if ( o === null || c === null ) {
			return null;
		}
		var overnight = c <= o;
		if ( now.min >= o && ( overnight || now.min < c ) ) {
			return { open: true, until: label( today.c ) };
		}
		if ( now.min < o ) {
			return { open: false, text: ( t.opensAt || 'Abre a las %s' ).replace( '%s', label( today.o ) ) };
		}
		return { open: false, text: t.closedNow || 'Cerrado ahora' };
	}
	function paintHours( root ) {
		( root || document ).querySelectorAll( '[data-gvd-hours]' ).forEach( function ( el ) {
			var week;
			try {
				week = JSON.parse( el.getAttribute( 'data-gvd-hours' ) );
			} catch ( err ) {
				return;
			}
			var s = status( week );
			var out = el.querySelector( '[data-gvd-hours-text]' );
			if ( ! s || ! out ) {
				return;
			}
			out.textContent = '';
			var b = document.createElement( s.open ? 'b' : 'span' );
			b.className = s.open ? '' : 'is-closed';
			b.textContent = s.open ? ( t.openNow || 'Abierto ahora' ) : ( s.text || '' );
			out.appendChild( b );
			if ( s.open && ( s.until || s.text ) ) {
				out.appendChild( document.createTextNode( ' · ' + ( s.until ? ( t.closesAt || 'cierra a las %s' ).replace( '%s', s.until ) : s.text ) ) );
			}
			el.hidden = false;
		} );
		var week = document.querySelector( '[data-gvd-week]' );
		if ( week ) {
			var row = week.querySelector( '[data-day="' + DAY_KEYS[ nowInColombia().day ] + '"]' );
			if ( row ) {
				row.classList.add( 'is-today' );
				var th = row.querySelector( 'th' );
				if ( th && ! th.querySelector( '.gvd-hoy' ) ) {
					var hoy = document.createElement( 'span' );
					hoy.className = 'gvd-hoy';
					hoy.textContent = ' (' + ( t.today || 'hoy' ) + ')';
					th.appendChild( hoy );
				}
			}
		}
	}
	paintHours();

	/* ---------- Directorio: filtros sin recargar ---------- */
	var form = document.querySelector( '[data-gvd-filters]' );
	var results = document.querySelector( '[data-gvd-results]' );
	var tipo = document.querySelector( '[data-gvd-tipo]' );
	var cat = form ? form.querySelector( '[name="cat"]' ) : null;

	// Tipo de servicio: solo los de la categoría elegida.
	function syncTipo() {
		if ( ! tipo || ! cat ) {
			return;
		}
		var groups = tipo.querySelectorAll( 'optgroup' );
		groups.forEach( function ( g ) {
			var show = ! cat.value || g.getAttribute( 'data-parent' ) === cat.value;
			g.hidden = ! show;
			g.disabled = ! show;
		} );
		var sel = tipo.options[ tipo.selectedIndex ];
		if ( sel && sel.parentNode.tagName === 'OPTGROUP' && sel.parentNode.disabled ) {
			tipo.value = '';
		}
	}
	syncTipo();

	function urlFromForm() {
		var params = new URLSearchParams( new FormData( form ) );
		Array.from( params.keys() ).forEach( function ( k ) {
			if ( ! params.get( k ) ) {
				params.delete( k );
			}
		} );
		var q = params.toString();
		return form.action + ( q ? ( form.action.indexOf( '?' ) > -1 ? '&' : '?' ) + q : '' );
	}

	var controller = null;
	function load( url, push, focusResults ) {
		if ( controller ) {
			controller.abort();
		}
		controller = window.AbortController ? new AbortController() : null;
		results.setAttribute( 'aria-busy', 'true' );
		return fetch( url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined } )
			.then( function ( r ) {
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var next = doc.querySelector( '[data-gvd-results]' );
				if ( ! next ) {
					location.href = url;
					return;
				}
				results.innerHTML = next.innerHTML;
				var h1 = document.querySelector( '.gvd-page-head h1' );
				var newH1 = doc.querySelector( '.gvd-page-head h1' );
				if ( h1 && newH1 ) {
					h1.textContent = newH1.textContent;
				}
				if ( doc.title ) {
					document.title = doc.title;
				}
				if ( push ) {
					history.pushState( { gvd: 1 }, '', url );
				}
				paintHours( results );
				results.removeAttribute( 'aria-busy' );
				if ( focusResults ) {
					var count = results.querySelector( '.gvd-count' );
					if ( count ) {
						count.setAttribute( 'tabindex', '-1' );
						count.focus();
					}
				}
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) {
					return;
				}
				results.removeAttribute( 'aria-busy' );
				location.href = url;
			} );
	}

	if ( form && results && window.fetch && window.DOMParser ) {
		var timer;
		var last = location.href;
		var refresh = function () {
			var url = urlFromForm();
			if ( url === last ) {
				return;
			}
			last = url;
			load( url, true, false );
			track( 'Search', { search_string: new URL( url ).search } );
		};
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			clearTimeout( timer );
			last = '';
			refresh();
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( e.target === cat ) {
				syncTipo();
			}
			if ( e.target.tagName === 'SELECT' ) {
				refresh();
			}
		} );
		form.addEventListener( 'input', function ( e ) {
			if ( e.target.type === 'search' ) {
				clearTimeout( timer );
				timer = setTimeout( refresh, 400 );
			}
		} );
		// Paginación, chips y «Limpiar filtros» sin recargar; la URL queda en el historial.
		results.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '.gvd-pages a, .gvd-active a, .gvd-empty-actions a' );
			if ( ! a || e.metaKey || e.ctrlKey || e.shiftKey ) {
				return;
			}
			e.preventDefault();
			var u = new URL( a.href );
			[ 'buscar', 'mun', 'cat', 'tipo' ].forEach( function ( k ) {
				var field = form.querySelector( '[name="' + k + '"]' );
				if ( field ) {
					field.value = u.searchParams.get( k ) || '';
				}
			} );
			syncTipo();
			last = a.href;
			var isPage = !! a.closest( '.gvd-pages' );
			load( a.href, true, true ).then( function () {
				if ( isPage ) {
					form.scrollIntoView( { block: 'start' } );
				}
			} );
		} );
		window.addEventListener( 'popstate', function () {
			last = location.href;
			load( location.href, false, false );
		} );
	}

	/* ---------- Ficha: compartir ---------- */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-gvd-share]' );
		if ( ! btn ) {
			return;
		}
		var url = btn.getAttribute( 'data-url' );
		var out = document.querySelector( '.gvd-share-status' );
		var say = function ( msg ) {
			if ( out ) {
				out.textContent = msg;
			}
		};
		track( 'Share', { content_ids: [ btn.getAttribute( 'data-gvd-id' ) ], action: navigator.share ? 'nativo' : 'copiar' } );
		if ( navigator.share ) {
			navigator.share( { title: btn.getAttribute( 'data-title' ), url: url } ).catch( function () {} );
			return;
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( url ).then( function () {
				say( t.copied || 'Enlace copiado' );
			}, function () {
				say( ( t.copyFail || 'Copia este enlace:' ) + ' ' + url );
			} );
		} else {
			say( ( t.copyFail || 'Copia este enlace:' ) + ' ' + url );
		}
	} );
}() );
