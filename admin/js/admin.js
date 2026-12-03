/**
 * Comportamientos del panel: selector de imágenes de la mediateca, diálogo de
 * reagendado, opciones del campo desplegable y gráficas de estadísticas.
 */
( function () {
	'use strict';

	/* ------------------------------------------- Selector de imagen (mediateca) */

	document.querySelectorAll( '.rd-media' ).forEach( function ( caja ) {
		var btnElegir = caja.querySelector( '.rd-media-elegir' );
		var btnQuitar = caja.querySelector( '.rd-media-quitar' );
		var campo     = caja.querySelector( '.rd-media-id' );
		var prev      = caja.querySelector( '.rd-media-prev' );
		var marco;

		if ( ! btnElegir || ! window.wp || ! window.wp.media ) {
			return;
		}

		btnElegir.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			if ( marco ) {
				marco.open();
				return;
			}

			marco = window.wp.media( {
				title:    RD_ADMIN.elegirImagen,
				button:   { text: RD_ADMIN.usarImagen },
				library:  { type: 'image' },
				multiple: false
			} );

			marco.on( 'select', function () {
				var img = marco.state().get( 'selection' ).first().toJSON();
				var url = ( img.sizes && img.sizes.thumbnail ) ? img.sizes.thumbnail.url : img.url;

				campo.value = img.id;
				prev.innerHTML = '<img src="' + url + '" alt="">';
				btnQuitar.hidden = false;
			} );

			marco.open();
		} );

		if ( btnQuitar ) {
			btnQuitar.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				campo.value = 0;
				prev.innerHTML = '';
				btnQuitar.hidden = true;
			} );
		}
	} );

	/* ----------------------------------------------------- Campo tipo desplegable */

	var selTipo = document.getElementById( 'rd-campo-tipo' );
	if ( selTipo ) {
		selTipo.addEventListener( 'change', function () {
			var fila = document.getElementById( 'rd-campo-opciones' );
			if ( fila ) {
				fila.hidden = 'select' !== selTipo.value;
			}
		} );
	}

	/* ------------------------------------------------------ Diálogo de reagendado */

	var modal = document.getElementById( 'rd-modal-reagendar' );
	if ( modal ) {
		document.querySelectorAll( '.rd-js-reagendar' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				document.getElementById( 'rd-reagendar-id' ).value      = btn.dataset.id;
				document.getElementById( 'rd-reagendar-fecha' ).value   = btn.dataset.fecha;
				document.getElementById( 'rd-reagendar-hora' ).value    = btn.dataset.hora;
				document.getElementById( 'rd-reagendar-recurso' ).value = btn.dataset.recurso;
				document.getElementById( 'rd-reagendar-cliente' ).textContent = btn.dataset.cliente;
				modal.hidden = false;
			} );
		} );

		modal.querySelectorAll( '[data-cerrar]' ).forEach( function ( el ) {
			el.addEventListener( 'click', function () {
				modal.hidden = true;
			} );
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				modal.hidden = true;
			}
		} );
	}

	/* --------------------------------------------------------------- Estadísticas */

	var datosEl = document.getElementById( 'rd-stats-data' );
	if ( datosEl && window.Chart ) {
		var d = JSON.parse( datosEl.textContent );

		// Ajustes comunes para que las cuatro gráficas se vean igual.
		var base = {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false } },
			scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
		};

		dibuja( 'rd-chart-dias', {
			type: 'line',
			data: {
				labels: d.dias.labels,
				datasets: [ {
					data: d.dias.data,
					borderColor: d.acento,
					backgroundColor: d.acento + '22',
					fill: true,
					tension: .3
				} ]
			},
			options: base
		} );

		dibuja( 'rd-chart-servicios', {
			type: 'doughnut',
			data: {
				labels: d.servicios.labels,
				datasets: [ { data: d.servicios.data, backgroundColor: d.servicios.colors } ]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { position: 'right' } }
			}
		} );

		dibuja( 'rd-chart-horas', {
			type: 'bar',
			data: {
				labels: d.horas.labels,
				datasets: [ { data: d.horas.data, backgroundColor: d.acento } ]
			},
			options: base
		} );

		dibuja( 'rd-chart-ingresos', {
			type: 'bar',
			data: {
				labels: d.ingresos.labels,
				datasets: [ { data: d.ingresos.data, backgroundColor: d.acento } ]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { display: false } },
				scales: { y: { beginAtZero: true } }
			}
		} );

		function dibuja( id, config ) {
			var el = document.getElementById( id );
			if ( el ) {
				new window.Chart( el, config );
			}
		}
	}
} )();
