/* Guía Viajero · escritorio: pestañas accesibles, contador, horarios, ayuda de WhatsApp y selector de medios. */
( function () {
	'use strict';

	// Pestañas (patrón ARIA: flechas, Inicio y Fin). Sin JS todas las secciones se ven seguidas.
	document.querySelectorAll( '[data-gv-tabs]' ).forEach( function ( box ) {
		var list = box.querySelector( '[role="tablist"]' );
		var tabs = Array.prototype.slice.call( box.querySelectorAll( '[role="tab"]' ) );
		if ( ! list || ! tabs.length ) {
			return;
		}
		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				document.getElementById( t.getAttribute( 'aria-controls' ) ).hidden = ! on;
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		list.hidden = false;
		box.classList.add( 'is-ready' );
		select( tabs[ 0 ], false );
		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				select( tab, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[ e.key ];
				if ( undefined === next ) {
					return;
				}
				e.preventDefault();
				select( tabs[ ( next + tabs.length ) % tabs.length ], true );
			} );
		} );
		// Si el navegador marca un campo inválido dentro de una pestaña oculta, se abre esa pestaña.
		box.addEventListener( 'invalid', function ( e ) {
			var panel = e.target.closest( '[role="tabpanel"]' );
			if ( panel && panel.hidden ) {
				select( document.getElementById( panel.getAttribute( 'aria-labelledby' ) ), false );
			}
		}, true );
	} );

	// Contador de la descripción breve.
	document.querySelectorAll( '[data-gv-count]' ).forEach( function ( field ) {
		var out = field.parentNode.querySelector( '[data-gv-counter]' );
		if ( ! out ) {
			return;
		}
		field.addEventListener( 'input', function () {
			out.textContent = field.value.length;
		} );
	} );

	// Horarios: «Cerrado» atenúa las horas; «Copiar el lunes» replica la primera fila.
	var rows = Array.prototype.slice.call( document.querySelectorAll( '[data-gv-day]' ) );
	function syncRow( row ) {
		var closed = row.querySelector( 'input[name$="[closed]"]' );
		row.classList.toggle( 'is-closed', !! ( closed && closed.checked ) );
	}
	rows.forEach( function ( row ) {
		syncRow( row );
		row.addEventListener( 'change', function () {
			syncRow( row );
		} );
	} );
	var copy = document.querySelector( '[data-gv-copy-monday]' );
	if ( copy && rows.length > 1 ) {
		copy.hidden = false;
		copy.addEventListener( 'click', function () {
			var src = rows[ 0 ].querySelectorAll( 'input' );
			rows.slice( 1 ).forEach( function ( row ) {
				row.querySelectorAll( 'input' ).forEach( function ( input, i ) {
					if ( 'checkbox' === input.type ) {
						input.checked = src[ i ].checked;
					} else {
						input.value = src[ i ].value;
					}
				} );
				syncRow( row );
			} );
		} );
	}

	// WhatsApp: muestra cómo quedará el enlace.
	document.querySelectorAll( '[data-gv-whatsapp]' ).forEach( function ( input ) {
		var hint = document.createElement( 'p' );
		hint.className = 'description gv-hint';
		hint.setAttribute( 'aria-live', 'polite' );
		input.parentNode.appendChild( hint );
		function update() {
			var d = input.value.replace( /\D+/g, '' );
			if ( ! d ) {
				hint.textContent = '';
				return;
			}
			if ( 10 === d.length && '3' === d.charAt( 0 ) ) {
				d = '57' + d;
			}
			var ok = d.length >= 10 && d.length <= 15;
			hint.classList.toggle( 'is-error', ! ok );
			hint.textContent = ok ? 'Enlace: wa.me/' + d : 'Revisa el número: debe tener 10 dígitos (celular) o el indicativo del país.';
		}
		input.addEventListener( 'input', update );
		update();
	} );

	// Selector de imagen de la biblioteca de medios (Configuración).
	document.querySelectorAll( '[data-gv-media]' ).forEach( function ( button ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var input = document.getElementById( button.getAttribute( 'data-gv-media' ) );
		var frame;
		button.hidden = false;
		button.addEventListener( 'click', function () {
			frame = frame || window.wp.media( { library: { type: 'image' }, multiple: false } );
			frame.off( 'select' ).on( 'select', function () {
				input.value = frame.state().get( 'selection' ).first().get( 'url' );
				input.dispatchEvent( new Event( 'change' ) );
			} );
			frame.open();
		} );
	} );
}() );
