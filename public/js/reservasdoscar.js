/**
 * Flujo de reserva público.
 *
 * Un único motor sirve a las dos presentaciones:
 *   - "bares": todo en una pantalla (calendario + selects).
 *   - "pasos": asistente de 4 pasos.
 * Ambas comparten los mismos ids de control, así que la lógica es la misma y
 * sólo cambia qué se muestra en cada momento.
 */
( function () {
	'use strict';

	var root = document.getElementById( 'rd-booking' );
	var verReserva = document.getElementById( 'rd-reserva-ver' );

	if ( verReserva ) {
		initCancelacion( verReserva );
	}
	if ( ! root || typeof RD_CFG === 'undefined' ) {
		return;
	}

	var CFG  = RD_CFG;
	var modo = root.dataset.modo || 'bares';

	var $ = function ( id ) { return document.getElementById( id ); };

	var selServicio = $( 'rd-servicio' );
	var selRecurso  = $( 'rd-recurso' );
	var selHora     = $( 'rd-hora' );
	var btnSeguir   = $( 'rd-continuar' );
	var errBox      = $( 'rd-error' );
	var panelDatos  = $( 'rd-datos' );

	var hoy = new Date();
	hoy.setHours( 0, 0, 0, 0 );

	var estado = {
		year:    hoy.getFullYear(),
		month:   hoy.getMonth() + 1, // 1..12
		fecha:   null,               // 'YYYY-MM-DD'
		dias:    {},                 // 'YYYY-MM-DD' => available|full|closed
		paso:    1
	};

	/* ------------------------------------------------------------- Utilidades */

	function pad( n ) { return n < 10 ? '0' + n : '' + n; }

	function iso( y, m, d ) { return y + '-' + pad( m ) + '-' + pad( d ); }

	function fechaLarga( isoStr ) {
		var p  = isoStr.split( '-' ).map( Number );
		var dt = new Date( p[0], p[1] - 1, p[2] );
		// getDay(): 0=Domingo. Nuestro array empieza en Lunes.
		var idx = ( dt.getDay() + 6 ) % 7;
		return CFG.diasLargo[ idx ] + ', ' + p[2] + ' ' + CFG.meses[ p[1] - 1 ] + ' ' + p[0];
	}

	function error( msg, caja ) {
		var box = caja || errBox;
		if ( ! box ) { return; }
		box.textContent = msg || '';
		box.classList.toggle( 'rd-on', !! msg );
	}

	function api( ruta, params ) {
		var url = CFG.rest + ruta;
		if ( params ) {
			url += '?' + new URLSearchParams( params ).toString();
		}
		return fetch( url, { headers: { 'X-WP-Nonce': CFG.nonce } } ).then( function ( r ) { return r.json(); } );
	}

	function post( ruta, body ) {
		return fetch( CFG.rest + ruta, {
			method:  'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': CFG.nonce },
			body:    JSON.stringify( body )
		} ).then( function ( r ) {
			return r.json().then( function ( data ) {
				return { ok: r.ok, data: data };
			} );
		} );
	}

	/* ------------------------------------------------------------ Calendario */

	function pintarCabeceraDias() {
		var cont = $( 'rd-cal-dows' );
		if ( ! cont ) { return; }
		cont.innerHTML = '';
		CFG.dias.forEach( function ( d ) {
			var el = document.createElement( 'div' );
			el.className = 'rd-cal-dow';
			el.textContent = d;
			cont.appendChild( el );
		} );
	}

	function pintarCalendario() {
		var grid = $( 'rd-cal-grid' );
		if ( ! grid ) { return; }

		$( 'rd-cal-title' ).textContent = CFG.meses[ estado.month - 1 ] + ' ' + estado.year;

		var esMesActual = ( estado.year === hoy.getFullYear() && estado.month === hoy.getMonth() + 1 );
		$( 'rd-cal-prev' ).disabled = esMesActual;

		grid.innerHTML = '';

		var primero  = new Date( estado.year, estado.month - 1, 1 );
		var offset   = ( primero.getDay() + 6 ) % 7; // semana empieza en lunes
		var totalDias = new Date( estado.year, estado.month, 0 ).getDate();

		for ( var i = 0; i < offset; i++ ) {
			grid.appendChild( celdaVacia() );
		}

		for ( var d = 1; d <= totalDias; d++ ) {
			var key   = iso( estado.year, estado.month, d );
			var celda = document.createElement( 'button' );
			celda.type = 'button';
			celda.className = 'rd-dia';
			celda.textContent = d;

			var fecha = new Date( estado.year, estado.month - 1, d );

			if ( fecha < hoy ) {
				celda.classList.add( 'rd-pasado' );
				celda.disabled = true;
			} else {
				var st = estado.dias[ key ];
				if ( 'closed' === st || 'full' === st ) {
					celda.classList.add( 'rd-' + st );
					celda.disabled = true;
				} else {
					// Sin datos todavía (aún no hay servicio elegido): clicable.
					celda.classList.add( 'rd-libre' );
					( function ( k ) {
						celda.addEventListener( 'click', function () { elegirDia( k ); } );
					} )( key );
				}
				if ( key === estado.fecha ) {
					celda.classList.add( 'rd-sel' );
				}
			}
			grid.appendChild( celda );
		}

		// Relleno final para que la rejilla cierre en múltiplos de 7.
		var sobran = ( 7 - ( ( offset + totalDias ) % 7 ) ) % 7;
		for ( var j = 0; j < sobran; j++ ) {
			grid.appendChild( celdaVacia() );
		}
	}

	function celdaVacia() {
		var el = document.createElement( 'div' );
		el.className = 'rd-dia rd-vacio';
		return el;
	}

	function cargarMes() {
		if ( ! selServicio || ! selServicio.value ) {
			estado.dias = {};
			pintarCalendario();
			return Promise.resolve();
		}
		var params = {
			servicio_id: selServicio.value,
			year:        estado.year,
			month:       estado.month
		};
		if ( selRecurso && selRecurso.value ) {
			params.recurso_id = selRecurso.value;
		}
		return api( '/dias', params ).then( function ( data ) {
			estado.dias = data.estados || {};
			pintarCalendario();
		} ).catch( function () {
			estado.dias = {};
			pintarCalendario();
		} );
	}

	function elegirDia( key ) {
		estado.fecha = key;
		error( '' );

		var txt = $( 'rd-selected-date-text' );
		if ( txt ) { txt.textContent = fechaLarga( key ); }
		var cont = $( 'rd-selected-date' );
		if ( cont ) { cont.hidden = false; }

		pintarCalendario();
		cargarHoras();
	}

	/* ----------------------------------------------------------------- Horas */

	function cargarHoras() {
		if ( selHora ) {
			selHora.innerHTML = '<option value="">' + CFG.i18n.seleccione + '</option>';
			selHora.disabled  = true;
		}
		var grid = $( 'rd-slots-grid' );
		if ( grid ) { grid.innerHTML = ''; }

		refrescarBoton();

		if ( ! estado.fecha || ! selServicio.value || ( 'bares' === modo && ! selRecurso.value ) ) {
			return;
		}

		var params = { servicio_id: selServicio.value, fecha: estado.fecha };
		if ( selRecurso && selRecurso.value ) {
			params.recurso_id = selRecurso.value;
		}

		api( '/slots', params ).then( function ( data ) {
			var slots = data.slots || [];

			if ( ! slots.length ) {
				if ( selHora ) {
					selHora.innerHTML = '<option value="">' + CFG.i18n.sinHoras + '</option>';
				}
				error( CFG.i18n.sinDisponib );
				refrescarBoton();
				return;
			}

			error( '' );

			if ( selHora ) {
				slots.forEach( function ( s ) {
					var opt = document.createElement( 'option' );
					opt.value = s.hora;
					opt.textContent = s.hora;
					selHora.appendChild( opt );
				} );
				selHora.disabled = false;
			}

			if ( grid ) {
				slots.forEach( function ( s ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'rd-slot';
					b.textContent = s.hora;
					b.addEventListener( 'click', function () {
						grid.querySelectorAll( '.rd-slot' ).forEach( function ( x ) {
							x.classList.remove( 'rd-sel' );
						} );
						b.classList.add( 'rd-sel' );
						if ( selHora ) { selHora.value = s.hora; }
						refrescarBoton();
					} );
					grid.appendChild( b );
				} );
			}

			refrescarBoton();
		} ).catch( function () {
			error( CFG.i18n.errorRed );
		} );
	}

	/* ------------------------------------------- Filtrado de zonas por recurso */

	/**
	 * Deja seleccionables sólo las zonas que admiten el recurso elegido.
	 * Sin esto el cliente puede elegir "3 comensales" + "Barra" y acabar en un
	 * callejón sin salida porque esa combinación nunca tiene huecos.
	 */
	function filtrarServicios() {
		if ( ! selRecurso || ! selServicio || 'bares' !== modo ) {
			return 0;
		}

		var rec = selRecurso.value;
		var disponibles = 0;
		var sigueValida = false;

		Array.prototype.forEach.call( selServicio.options, function ( opt ) {
			if ( ! opt.value ) { return; }
			var ids = ( opt.dataset.recursos || '' ).split( ',' ).filter( Boolean );
			var ok  = ! rec || ids.indexOf( rec ) !== -1;

			opt.hidden   = ! ok;
			opt.disabled = ! ok;

			if ( ok ) {
				disponibles++;
				if ( opt.value === selServicio.value ) { sigueValida = true; }
			}
		} );

		// La zona elegida ya no vale para estas personas: se limpia.
		if ( selServicio.value && ! sigueValida ) {
			selServicio.value = '';
			if ( selHora ) {
				selHora.innerHTML = '<option value="">' + CFG.i18n.seleccione + '</option>';
				selHora.disabled  = true;
			}
			estado.dias = {};
			pintarCalendario();
		}

		return disponibles;
	}

	/* ----------------------------------------------------------- Paso a paso */

	function irAPaso( n ) {
		estado.paso = n;

		root.querySelectorAll( '[data-panel]' ).forEach( function ( p ) {
			p.hidden = parseInt( p.dataset.panel, 10 ) !== n;
		} );
		root.querySelectorAll( '.rd-step' ).forEach( function ( s ) {
			var paso = parseInt( s.dataset.paso, 10 );
			s.classList.toggle( 'rd-step-on', paso === n );
			s.classList.toggle( 'rd-step-done', paso < n );
		} );

		if ( panelDatos ) {
			panelDatos.hidden = 4 !== n;
		}

		root.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	/** Paso 2: pinta los recursos que admite el servicio elegido. */
	function pintarRecursos() {
		var cont = $( 'rd-opciones-recurso' );
		if ( ! cont ) { return; }

		var opt = selServicio.querySelector( 'option[value="' + selServicio.value + '"]' );
		var ids = opt ? ( opt.dataset.recursos || '' ).split( ',' ).filter( Boolean ) : [];

		cont.innerHTML = '';

		var cualquiera = document.createElement( 'button' );
		cualquiera.type = 'button';
		cualquiera.className = 'rd-opcion';
		cualquiera.innerHTML = '<strong>' + CFG.i18n.cualquiera + '</strong>';
		cualquiera.addEventListener( 'click', function () {
			selRecurso.value = '';
			cargarMes().then( function () { irAPaso( 3 ); } );
		} );
		cont.appendChild( cualquiera );

		ids.forEach( function ( id ) {
			var r = ( CFG.recursos || [] ).filter( function ( x ) { return String( x.id ) === String( id ); } )[0];
			if ( ! r ) { return; }
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'rd-opcion';
			b.innerHTML = '<strong>' + r.nombre + '</strong>';
			b.addEventListener( 'click', function () {
				selRecurso.value = id;
				cargarMes().then( function () { irAPaso( 3 ); } );
			} );
			cont.appendChild( b );
		} );
	}

	/* --------------------------------------------------------------- Resumen */

	function refrescarBoton() {
		if ( ! btnSeguir ) { return; }
		var listo = !! ( selServicio.value && estado.fecha && selHora && selHora.value );
		if ( 'bares' === modo ) {
			listo = listo && !! selRecurso.value;
		}
		btnSeguir.disabled = ! listo;
	}

	function pintarResumen() {
		var cont = $( 'rd-resumen' );
		if ( ! cont ) { return; }

		var servicioTxt = selServicio.options[ selServicio.selectedIndex ]
			? selServicio.options[ selServicio.selectedIndex ].text : '';
		var recursoTxt = ( selRecurso && selRecurso.selectedIndex >= 0 && selRecurso.options[ selRecurso.selectedIndex ] )
			? selRecurso.options[ selRecurso.selectedIndex ].text : '';

		var partes = [ fechaLarga( estado.fecha ), selHora.value + ' h', servicioTxt ];
		if ( recursoTxt ) { partes.push( recursoTxt ); }

		cont.textContent = partes.filter( Boolean ).join( ' · ' );
	}

	/* ------------------------------------------------------------ Envío final */

	function enviar( ev ) {
		ev.preventDefault();

		var form = ev.target;
		var btn  = $( 'rd-confirmar' );
		var caja = $( 'rd-datos-error' );

		error( '', caja );
		btn.disabled = true;
		var textoOriginal = btn.textContent;
		btn.textContent = CFG.i18n.enviando;

		// Campos personalizados: se mandan por etiqueta, que es como se guardan.
		var extra = {};
		form.querySelectorAll( '[data-etiqueta]' ).forEach( function ( el ) {
			var etiqueta = el.dataset.etiqueta;
			if ( 'checkbox' === el.type ) {
				extra[ etiqueta ] = el.checked ? 'Sí' : 'No';
			} else if ( el.value ) {
				extra[ etiqueta ] = el.value;
			}
		} );

		var nombre = ( form.nombre.value || '' ).trim();
		if ( form.apellidos && form.apellidos.value.trim() ) {
			nombre += ' ' + form.apellidos.value.trim();
		}

		post( '/reservar', {
			servicio_id:    selServicio.value,
			recurso_id:     selRecurso ? selRecurso.value : '',
			fecha:          estado.fecha,
			hora:           selHora.value,
			nombre:         nombre,
			email:          form.email.value,
			telefono:       form.telefono ? form.telefono.value : '',
			notas:          form.notas ? form.notas.value : '',
			campos_extra:   extra,
			consentimiento: form.consentimiento.checked ? 1 : 0,
			rd_website:     form.rd_website ? form.rd_website.value : ''
		} ).then( function ( res ) {
			if ( ! res.ok || ! res.data.ok ) {
				error( res.data.error || CFG.i18n.errorRed, caja );
				btn.disabled = false;
				btn.textContent = textoOriginal;
				return;
			}
			window.location.href = res.data.redirect;
		} ).catch( function () {
			error( CFG.i18n.errorRed, caja );
			btn.disabled = false;
			btn.textContent = textoOriginal;
		} );
	}

	/* ---------------------------------------------------------------- Eventos */

	$( 'rd-cal-prev' ).addEventListener( 'click', function () {
		estado.month--;
		if ( estado.month < 1 ) { estado.month = 12; estado.year--; }
		cargarMes();
	} );

	$( 'rd-cal-next' ).addEventListener( 'click', function () {
		estado.month++;
		if ( estado.month > 12 ) { estado.month = 1; estado.year++; }
		cargarMes();
	} );

	if ( selRecurso ) {
		selRecurso.addEventListener( 'change', function () {
			error( '' );
			var zonaPrevia  = selServicio.value;
			var disponibles = filtrarServicios();

			if ( 'bares' === modo ) {
				selServicio.disabled = ! selRecurso.value;

				if ( selRecurso.value && 0 === disponibles ) {
					selServicio.disabled = true;
					error( CFG.i18n.sinZonas );
				} else if ( zonaPrevia && ! selServicio.value ) {
					error( CFG.i18n.zonaNoAdmite );
				}
			}

			if ( selServicio.value ) {
				cargarMes().then( cargarHoras );
			}
			refrescarBoton();
		} );
	}

	selServicio.addEventListener( 'change', function () {
		error( '' );
		cargarMes().then( cargarHoras );
		refrescarBoton();
	} );

	if ( selHora ) {
		selHora.addEventListener( 'change', refrescarBoton );
	}

	if ( btnSeguir ) {
		btnSeguir.addEventListener( 'click', function () {
			if ( btnSeguir.disabled ) { return; }
			pintarResumen();
			if ( 'pasos' === modo ) {
				irAPaso( 4 );
			} else {
				root.querySelector( '.rd-bares-grid' ).hidden = true;
				panelDatos.hidden = false;
				panelDatos.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		} );
	}

	var btnVolver = $( 'rd-back' );
	if ( btnVolver ) {
		btnVolver.addEventListener( 'click', function () {
			if ( 'pasos' === modo ) {
				irAPaso( 3 );
			} else {
				panelDatos.hidden = true;
				root.querySelector( '.rd-bares-grid' ).hidden = false;
			}
		} );
	}

	var formDatos = $( 'rd-form-datos' );
	if ( formDatos ) {
		formDatos.addEventListener( 'submit', enviar );
	}

	// Paso a paso: elegir servicio avanza al paso 2.
	root.querySelectorAll( '.rd-opcion[data-servicio]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			selServicio.innerHTML = '<option value="' + b.dataset.servicio + '"></option>';
			selServicio.value = b.dataset.servicio;
			pintarRecursos();
			irAPaso( 2 );
		} );
	} );

	/* ---------------------------------------------------------------- Arranque */

	pintarCabeceraDias();
	pintarCalendario();
	filtrarServicios();

	if ( 'pasos' === modo ) {
		irAPaso( 1 );
	}

	/* ------------------------------------------- Cancelación desde el enlace */

	function initCancelacion( cont ) {
		var btn = document.getElementById( 'rd-cancelar' );
		if ( ! btn ) { return; }

		btn.addEventListener( 'click', function () {
			if ( ! window.confirm( RD_CFG.i18n.confirmarCancel ) ) { return; }

			btn.disabled = true;
			fetch( RD_CFG.rest + '/cancelar', {
				method:  'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': RD_CFG.nonce },
				body:    JSON.stringify( { token: cont.dataset.token } )
			} ).then( function ( r ) {
				return r.json();
			} ).then( function ( data ) {
				if ( data.ok ) {
					window.location.reload();
					return;
				}
				var caja = document.getElementById( 'rd-cancel-error' );
				if ( caja ) {
					caja.textContent = data.error || RD_CFG.i18n.errorRed;
					caja.classList.add( 'rd-on' );
				}
				btn.disabled = false;
			} ).catch( function () {
				btn.disabled = false;
			} );
		} );
	}
} )();
