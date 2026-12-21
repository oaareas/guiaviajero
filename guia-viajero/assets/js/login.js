/* Guía Viajero · acceso, registro y «Mi negocio»: ver/ocultar contraseña, estado de envío y foco en errores. */
( function () {
	'use strict';

	var t = window.gvLogin || {};

	// Ver/ocultar contraseña del registro propio (WordPress ya trae el suyo en «Entrar»).
	document.querySelectorAll( '[data-gv-toggle]' ).forEach( function ( btn ) {
		var input = document.getElementById( btn.getAttribute( 'data-gv-toggle' ) );
		if ( ! input ) {
			return;
		}
		btn.hidden = false;
		btn.setAttribute( 'aria-label', t.show || 'Mostrar contraseña' );
		btn.addEventListener( 'click', function () {
			var show = 'password' === input.type;
			input.type = show ? 'text' : 'password';
			btn.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', show ? ( t.hide || 'Ocultar contraseña' ) : ( t.show || 'Mostrar contraseña' ) );
			btn.textContent = show ? ( btn.dataset.hideText || 'Ocultar' ) : ( btn.dataset.showText || 'Mostrar' );
			input.focus();
		} );
	} );

	// El botón de envío queda ocupado mientras su propia solicitud está en curso (evita cuentas o envíos dobles).
	document.querySelectorAll( '#loginform, #registerform, #lostpasswordform, #resetpassform, form[data-gv-busy]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			var btn = form.querySelector( '[type="submit"]' );
			if ( ! btn || btn.getAttribute( 'aria-busy' ) === 'true' ) {
				return;
			}
			window.setTimeout( function () {
				btn.setAttribute( 'aria-busy', 'true' );
				btn.disabled = true;
				if ( t.sending ) {
					var isInput = 'INPUT' === btn.tagName;
					btn.dataset.label = isInput ? btn.value : btn.textContent;
					if ( isInput ) {
						btn.value = t.sending;
					} else {
						btn.textContent = t.sending;
					}
				}
			}, 0 );
		} );
	} );

	// Al volver con errores, el resumen recibe el foco para que lectores de pantalla lo anuncien.
	var summary = document.getElementById( 'gvp-errors' );
	if ( summary ) {
		summary.focus();
	}

	// Si el navegador restaura la página desde la caché (botón Atrás), el botón vuelve a estar disponible.
	window.addEventListener( 'pageshow', function ( e ) {
		if ( ! e.persisted ) {
			return;
		}
		document.querySelectorAll( '[aria-busy="true"]' ).forEach( function ( btn ) {
			btn.disabled = false;
			btn.removeAttribute( 'aria-busy' );
			if ( btn.dataset.label ) {
				if ( 'INPUT' === btn.tagName ) {
					btn.value = btn.dataset.label;
				} else {
					btn.textContent = btn.dataset.label;
				}
			}
		} );
	} );
} )();
