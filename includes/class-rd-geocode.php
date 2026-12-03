<?php
/**
 * Geocodificación de la dirección con Nominatim (OpenStreetMap), para el mapa
 * de la página pública. No necesita clave de API.
 *
 * Aprendido de la app original: Nominatim acierta mucho más con búsqueda
 * estructurada (calle + código postal) que con texto libre, y el número de
 * portal desvía el resultado, así que la calle se envía sin él.
 *
 * El resultado se cachea en un transient permanente; los fallos se reintentan
 * a la semana. Así sólo se consulta cuando cambia la dirección.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Geocode {

	const TIMEOUT     = 4;
	const MAX_TRIES   = 2;
	const RETRY_AFTER = WEEK_IN_SECONDS;

	/**
	 * @return array|null ['lat' => float, 'lon' => float]
	 */
	public static function address( $direccion, $max_tries = self::MAX_TRIES ) {
		$direccion = trim( (string) $direccion );
		if ( '' === $direccion ) {
			return null;
		}

		$key    = 'rd_geo_' . md5( mb_strtolower( $direccion, 'UTF-8' ) );
		$cached = get_transient( $key );

		if ( is_array( $cached ) ) {
			if ( ! empty( $cached['ok'] ) ) {
				return array(
					'lat' => (float) $cached['lat'],
					'lon' => (float) $cached['lon'],
				);
			}
			return null; // Fallo todavía en periodo de espera.
		}

		$coords  = null;
		$intento = 0;
		foreach ( self::candidates( $direccion ) as $params ) {
			if ( $intento++ >= $max_tries ) {
				break;
			}
			$coords = self::query( $params );
			if ( $coords ) {
				break;
			}
		}

		if ( $coords ) {
			set_transient( $key, array( 'ok' => true, 'lat' => $coords['lat'], 'lon' => $coords['lon'] ), 0 );
		} else {
			set_transient( $key, array( 'ok' => false ), self::RETRY_AFTER );
		}

		return $coords;
	}

	/** Borra la caché de una dirección, para forzar un nuevo intento. */
	public static function forget( $direccion ) {
		delete_transient( 'rd_geo_' . md5( mb_strtolower( trim( (string) $direccion ), 'UTF-8' ) ) );
	}

	/**
	 * URL del mapa incrustado de OpenStreetMap. El bbox fija el zoom:
	 * ±0.004º ≈ 450 m a la redonda.
	 */
	public static function embed_url( array $coords, $delta = 0.004 ) {
		$lat = $coords['lat'];
		$lon = $coords['lon'];
		return add_query_arg(
			array(
				'bbox'   => rawurlencode( ( $lon - $delta ) . ',' . ( $lat - $delta ) . ',' . ( $lon + $delta ) . ',' . ( $lat + $delta ) ),
				'layer'  => 'mapnik',
				'marker' => rawurlencode( $lat . ',' . $lon ),
			),
			'https://www.openstreetmap.org/export/embed.html'
		);
	}

	/** Enlace a Google Maps para abrir la ruta. */
	public static function maps_url( $direccion ) {
		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $direccion );
	}

	/* ------------------------------------------------------------- Internos */

	/** Variantes de consulta, de la más fiable a la más general. */
	private static function candidates( $d ) {
		$d      = self::normalize( $d );
		$partes = array_values( array_filter( array_map( 'trim', explode( ',', $d ) ), 'strlen' ) );

		$calle  = self::strip_numero( $partes[0] ?? $d );
		$cp     = preg_match( '/\b(\d{5})\b/', $d, $m ) ? $m[1] : '';
		$ciudad = self::ciudad( $partes );
		$pais   = self::country_name();

		$out = array();
		if ( '' !== $calle && '' !== $cp ) {
			$out[] = array( 'street' => $calle, 'postalcode' => $cp, 'country' => $pais );
		}
		if ( '' !== $calle && '' !== $ciudad ) {
			$out[] = array( 'street' => $calle, 'city' => $ciudad, 'country' => $pais );
		}
		$out[] = array( 'q' => $d . ', ' . $pais );
		if ( '' !== $ciudad ) {
			$out[] = array( 'q' => $ciudad . ', ' . $pais );
		}

		// Sin duplicados, conservando el orden.
		$vistos = array();
		$unicos = array();
		foreach ( $out as $c ) {
			$k = wp_json_encode( $c );
			if ( ! isset( $vistos[ $k ] ) ) {
				$vistos[ $k ] = true;
				$unicos[]     = $c;
			}
		}
		return $unicos;
	}

	/**
	 * País para acotar la búsqueda. Se puede cambiar con el filtro
	 * `rd_geocode_country` si el negocio no está en España.
	 */
	private static function country_name() {
		return apply_filters( 'rd_geocode_country', 'España' );
	}

	/** "Calle San Juan 3" -> "Calle San Juan". El portal desvía la búsqueda. */
	private static function strip_numero( $calle ) {
		return trim( preg_replace( '/[\s,]+\d+[a-zA-Z]?\s*$/u', '', trim( $calle ) ) );
	}

	/** Última parte que no sea un número ni un código postal. */
	private static function ciudad( array $partes ) {
		for ( $i = count( $partes ) - 1; $i >= 1; $i-- ) {
			$p = trim( preg_replace( '/\b\d{4,5}\b/', '', $partes[ $i ] ) );
			if ( '' !== $p && ! preg_match( '/^\d+$/', $p ) ) {
				return $p;
			}
		}
		return '';
	}

	/** Expande abreviaturas de vía: Nominatim no entiende "C/" ni "AV/". */
	private static function normalize( $d ) {
		$d = preg_replace( '/\s+/u', ' ', trim( $d, " \t\n\r\0\x0B." ) );

		$abrev = array(
			'/^c\s*\/\s*/iu'                => 'Calle ',
			'/^(avda?|av)\s*[.\/]\s*/iu'    => 'Avenida ',
			'/^(pza|plza|pl)\s*[.\/]\s*/iu' => 'Plaza ',
			'/^(ctra|crta)\s*[.\/]\s*/iu'   => 'Carretera ',
			'/^(pso|psj)\s*[.\/]\s*/iu'     => 'Paseo ',
			'/^urb\s*[.\/]\s*/iu'           => 'Urbanización ',
		);
		foreach ( $abrev as $re => $rep ) {
			$nueva = preg_replace( $re, $rep, $d );
			if ( $nueva !== $d ) {
				return $nueva;
			}
		}
		return $d;
	}

	/** Una consulta a Nominatim usando la API HTTP de WordPress. */
	private static function query( array $params ) {
		$url = add_query_arg(
			array_map( 'rawurlencode', array_merge( $params, array( 'format' => 'jsonv2', 'limit' => '1' ) ) ),
			'https://nominatim.openstreetmap.org/search'
		);

		$res = wp_remote_get(
			$url,
			array(
				'timeout'    => self::TIMEOUT,
				// Nominatim exige un User-Agent identificable.
				'user-agent' => 'ReservasDoscar/' . RD_VERSION . ' (+' . home_url( '/' ) . ')',
				'headers'    => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $data ) || ! isset( $data[0]['lat'], $data[0]['lon'] ) ) {
			return null;
		}

		return array(
			'lat' => (float) $data[0]['lat'],
			'lon' => (float) $data[0]['lon'],
		);
	}
}
