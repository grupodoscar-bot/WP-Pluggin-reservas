<?php
/**
 * Motor de disponibilidad. Portado de la app original.
 *
 * Calcula los huecos libres cruzando: horarios semanales (generales o por
 * recurso), cierres, duración del servicio, capacidad del recurso, reservas ya
 * existentes y la ventana de reserva (antelación mínima y días vista).
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Availability {

	/**
	 * Huecos de un día.
	 *
	 * @return array<string,int[]> mapa "HH:MM" => [recurso_id, ...]
	 */
	public static function slots_for_day( $servicio_id, $recurso_id, $fecha_ymd ) {
		$s  = RD_Settings::all();
		$tz = rd_timezone();

		try {
			$day = new DateTimeImmutable( $fecha_ymd . ' 00:00:00', $tz );
		} catch ( Exception $e ) {
			return array();
		}

		$day_start = $day;
		$day_end   = $day->modify( '+1 day' );

		// Ventana de reserva.
		$now       = rd_now();
		$min_start = $now->modify( '+' . (int) $s['antelacion_min_min'] . ' minutes' );
		$max_day   = $now->setTime( 0, 0, 0 )->modify( '+' . (int) $s['ventana_dias'] . ' days' );
		if ( $day_start > $max_day ) {
			return array();
		}

		$servicio = RD_Data::servicio( $servicio_id );
		if ( ! $servicio || ! $servicio->activo ) {
			return array();
		}

		$duration  = (int) $servicio->duracion_min;
		$slot_step = max( 5, (int) $s['slot_min'] );

		$recursos = self::recursos_del_servicio( $servicio_id, $recurso_id );
		if ( ! $recursos ) {
			return array();
		}

		$dow = (int) $day->format( 'N' ); // 1..7

		// Horario específico del recurso; si no tiene, cae al general.
		$global_windows = RD_Data::windows( null, $dow );
		$windows_by_res = array();
		foreach ( $recursos as $r ) {
			$specific                           = RD_Data::windows( (int) $r->id, $dow );
			$windows_by_res[ (int) $r->id ]     = $specific ? $specific : $global_windows;
		}

		$cierres = RD_Data::cierres_entre(
			$day_start->format( 'Y-m-d H:i:s' ),
			$day_end->format( 'Y-m-d H:i:s' )
		);

		$reservas_by_res = self::reservas_por_recurso(
			wp_list_pluck( $recursos, 'id' ),
			$day_start->format( 'Y-m-d H:i:s' ),
			$day_end->format( 'Y-m-d H:i:s' ),
			$tz
		);

		$out = array();
		foreach ( $recursos as $r ) {
			$rid     = (int) $r->id;
			$cap     = max( 1, (int) $r->capacidad );
			$windows = $windows_by_res[ $rid ];
			if ( ! $windows ) {
				continue;
			}

			foreach ( $windows as $w ) {
				list( $sh, $sm ) = self::parse_time( $w->hora_inicio );
				list( $eh, $em ) = self::parse_time( $w->hora_fin );

				$t     = $day->setTime( $sh, $sm, 0 );
				$w_end = $day->setTime( $eh, $em, 0 );
				if ( $w_end <= $t ) {
					continue;
				}

				while ( true ) {
					$slot_end = $t->modify( '+' . $duration . ' minutes' );
					if ( $slot_end > $w_end ) {
						break;
					}
					if ( $t < $min_start ) {
						$t = $t->modify( '+' . $slot_step . ' minutes' );
						continue;
					}

					$libre = ! self::is_closed( $rid, $t, $slot_end, $cierres )
						&& self::concurrent( $reservas_by_res[ $rid ] ?? array(), $t, $slot_end ) < $cap;

					if ( $libre ) {
						$key = $t->format( 'H:i' );
						if ( ! isset( $out[ $key ] ) ) {
							$out[ $key ] = array();
						}
						if ( ! in_array( $rid, $out[ $key ], true ) ) {
							$out[ $key ][] = $rid;
						}
					}
					$t = $t->modify( '+' . $slot_step . ' minutes' );
				}
			}
		}

		ksort( $out );
		return $out;
	}

	/**
	 * Estado de cada día del mes: available | full | closed.
	 * Los días fuera de ventana (pasados o más allá de ventana_dias) no salen.
	 *
	 * @return array<string,string> mapa YYYY-MM-DD => estado
	 */
	public static function day_states_for_month( $servicio_id, $recurso_id, $year, $month ) {
		$s  = RD_Settings::all();
		$tz = rd_timezone();

		$now         = rd_now();
		$today       = $now->setTime( 0, 0, 0 );
		$ventana_max = $today->modify( '+' . (int) $s['ventana_dias'] . ' days' );

		try {
			$first = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ), $tz );
		} catch ( Exception $e ) {
			return array();
		}
		$last = $first->modify( 'last day of this month' );

		$servicio = RD_Data::servicio( $servicio_id );
		if ( ! $servicio || ! $servicio->activo ) {
			return array();
		}

		$recursos = self::recursos_del_servicio( $servicio_id, $recurso_id );
		if ( ! $recursos ) {
			return array();
		}

		$out = array();
		for ( $d = 1; $d <= (int) $last->format( 'd' ); $d++ ) {
			$day = $first->setDate( $year, $month, $d );
			$key = $day->format( 'Y-m-d' );

			if ( $day < $today || $day > $ventana_max ) {
				continue;
			}

			// ¿Algún recurso tiene horario ese día?
			$dow            = (int) $day->format( 'N' );
			$global_windows = RD_Data::windows( null, $dow );
			$has_hours      = false;
			foreach ( $recursos as $r ) {
				$specific = RD_Data::windows( (int) $r->id, $dow );
				if ( ! empty( $specific ? $specific : $global_windows ) ) {
					$has_hours = true;
					break;
				}
			}
			if ( ! $has_hours ) {
				$out[ $key ] = 'closed';
				continue;
			}

			// ¿Cierre general que cubre el día entero?
			if ( self::closed_all_day( $day ) ) {
				$out[ $key ] = 'closed';
				continue;
			}

			$slots       = self::slots_for_day( $servicio_id, $recurso_id, $key );
			$out[ $key ] = empty( $slots ) ? 'full' : 'available';
		}

		return $out;
	}

	/**
	 * Comprueba la disponibilidad por última vez y crea la reserva.
	 *
	 * @return array ['error' => msg] o los datos de la reserva creada.
	 */
	public static function create_reservation( array $payload ) {
		global $wpdb;

		if ( RD_Settings::license_blocks_booking() ) {
			return array( 'error' => __( 'Las reservas online están desactivadas temporalmente.', 'reservasdoscar' ) );
		}

		$s           = RD_Settings::all();
		$servicio_id = (int) ( $payload['servicio_id'] ?? 0 );
		$recurso_id  = ! empty( $payload['recurso_id'] ) ? (int) $payload['recurso_id'] : null;
		$fecha       = (string) ( $payload['fecha'] ?? '' );
		$hora        = (string) ( $payload['hora'] ?? '' );
		$nombre      = trim( (string) ( $payload['nombre'] ?? '' ) );
		$email       = trim( (string) ( $payload['email'] ?? '' ) );
		$telefono    = trim( (string) ( $payload['telefono'] ?? '' ) );
		$notas       = trim( (string) ( $payload['notas'] ?? '' ) );

		// Validación.
		if ( mb_strlen( $nombre ) < 2 ) {
			return array( 'error' => __( 'Introduce tu nombre.', 'reservasdoscar' ) );
		}
		if ( ! is_email( $email ) || strlen( $email ) > 190 ) {
			return array( 'error' => __( 'El email no es válido.', 'reservasdoscar' ) );
		}
		if ( '' !== $telefono && ! preg_match( '/^\+?[\d\s\-()]{9,20}$/', $telefono ) ) {
			return array( 'error' => __( 'El teléfono no tiene un formato válido.', 'reservasdoscar' ) );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) || ! preg_match( '/^\d{2}:\d{2}$/', $hora ) ) {
			return array( 'error' => __( 'Fecha u hora inválidas.', 'reservasdoscar' ) );
		}

		$tz = rd_timezone();
		try {
			$inicio = new DateTimeImmutable( $fecha . ' ' . $hora . ':00', $tz );
		} catch ( Exception $e ) {
			return array( 'error' => __( 'Fecha inválida.', 'reservasdoscar' ) );
		}

		// Campos personalizados obligatorios.
		$extra  = isset( $payload['campos_extra'] ) && is_array( $payload['campos_extra'] ) ? $payload['campos_extra'] : array();
		$campos = RD_Data::campos();
		foreach ( $campos as $campo ) {
			if ( $campo->requerido && '' === trim( (string) ( $extra[ $campo->etiqueta ] ?? '' ) ) ) {
				/* translators: %s: nombre del campo obligatorio. */
				return array( 'error' => sprintf( __( 'Falta rellenar "%s".', 'reservasdoscar' ), $campo->etiqueta ) );
			}
		}

		$slots = self::slots_for_day( $servicio_id, $recurso_id, $fecha );
		if ( ! isset( $slots[ $hora ] ) ) {
			return array( 'error' => __( 'Ese hueco ya no está disponible. Elige otro.', 'reservasdoscar' ) );
		}

		$chosen = $recurso_id ? $recurso_id : (int) $slots[ $hora ][0];
		if ( $recurso_id && ! in_array( $recurso_id, $slots[ $hora ], true ) ) {
			return array( 'error' => __( 'Esa opción ya no está disponible.', 'reservasdoscar' ) );
		}

		$servicio = RD_Data::servicio( $servicio_id );
		if ( ! $servicio ) {
			return array( 'error' => __( 'Servicio no encontrado.', 'reservasdoscar' ) );
		}

		$fin   = $inicio->modify( '+' . (int) $servicio->duracion_min . ' minutes' );
		$token = rd_token( 24 );
		$tabla = RD_DB::table( 'reservas' );

		$ok = $wpdb->insert(
			$tabla,
			array(
				'recurso_id'       => $chosen,
				'servicio_id'      => $servicio_id,
				'cliente_nombre'   => $nombre,
				'cliente_email'    => $email,
				'cliente_telefono' => $telefono,
				'cliente_notas'    => $notas,
				'inicio'           => $inicio->format( 'Y-m-d H:i:s' ),
				'fin'              => $fin->format( 'Y-m-d H:i:s' ),
				'estado'           => 'confirmada',
				'token_gestion'    => $token,
				'locale'           => substr( get_locale(), 0, 2 ),
				'precio'           => $servicio->precio,
				'campos_extra'     => $extra ? wp_json_encode( $extra ) : null,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s' )
		);

		if ( false === $ok ) {
			return array( 'error' => __( 'No se pudo crear la reserva.', 'reservasdoscar' ) );
		}

		$new_id = (int) $wpdb->insert_id;

		// Protección de carrera: contamos los solapes anteriores a esta fila.
		// Con id < new_id gana quien insertó antes.
		$conflictos = (int) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT COUNT(*) FROM $tabla
			 WHERE recurso_id = %d AND estado <> 'cancelada'
			   AND inicio < %s AND fin > %s AND id < %d",
			$chosen,
			$fin->format( 'Y-m-d H:i:s' ),
			$inicio->format( 'Y-m-d H:i:s' ),
			$new_id
		) );

		$recurso   = RD_Data::recurso( $chosen );
		$capacidad = $recurso ? max( 1, (int) $recurso->capacidad ) : 1;

		if ( $conflictos >= $capacidad ) {
			$wpdb->delete( $tabla, array( 'id' => $new_id ), array( '%d' ) );
			return array( 'error' => __( 'Ese hueco acaba de ocuparse. Elige otro.', 'reservasdoscar' ) );
		}

		return array(
			'id'         => $new_id,
			'token'      => $token,
			'recurso_id' => $chosen,
			'inicio'     => $inicio->format( 'Y-m-d H:i:s' ),
			'fin'        => $fin->format( 'Y-m-d H:i:s' ),
		);
	}

	/* ------------------------------------------------------------- Internos */

	/** Recursos activos que admite un servicio, opcionalmente uno concreto. */
	private static function recursos_del_servicio( $servicio_id, $recurso_id = null ) {
		global $wpdb;
		$r  = RD_DB::table( 'recursos' );
		$sr = RD_DB::table( 'servicio_recurso' );

		$sql    = "SELECT r.* FROM $r r
			JOIN $sr sr ON sr.recurso_id = r.id
			WHERE sr.servicio_id = %d AND r.activo = 1";
		$params = array( (int) $servicio_id );

		if ( $recurso_id ) {
			$sql     .= ' AND r.id = %d';
			$params[] = (int) $recurso_id;
		}

		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB
	}

	/** Reservas que solapan el rango, agrupadas por recurso. */
	private static function reservas_por_recurso( array $recurso_ids, $desde, $hasta, $tz ) {
		global $wpdb;
		if ( ! $recurso_ids ) {
			return array();
		}

		$tabla        = RD_DB::table( 'reservas' );
		$placeholders = implode( ',', array_fill( 0, count( $recurso_ids ), '%d' ) );
		$params       = array_merge( array_map( 'intval', $recurso_ids ), array( $hasta, $desde ) );

		$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT recurso_id, inicio, fin FROM $tabla
			 WHERE estado <> 'cancelada' AND recurso_id IN ($placeholders)
			   AND inicio < %s AND fin > %s",
			$params
		) );

		$out = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row->recurso_id ][] = array(
				'inicio' => new DateTimeImmutable( $row->inicio, $tz ),
				'fin'    => new DateTimeImmutable( $row->fin, $tz ),
			);
		}
		return $out;
	}

	/** ¿Hay un cierre general que cubre el día completo? */
	private static function closed_all_day( DateTimeImmutable $day ) {
		global $wpdb;
		$t = RD_DB::table( 'cierres' );
		return (bool) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT 1 FROM $t
			 WHERE recurso_id IS NULL AND fecha_inicio <= %s AND fecha_fin >= %s
			 LIMIT 1",
			$day->setTime( 0, 0, 0 )->format( 'Y-m-d H:i:s' ),
			$day->setTime( 23, 59, 59 )->format( 'Y-m-d H:i:s' )
		) );
	}

	private static function parse_time( $t ) {
		$parts = explode( ':', (string) $t );
		return array( (int) ( $parts[0] ?? 0 ), (int) ( $parts[1] ?? 0 ) );
	}

	private static function is_closed( $recurso_id, DateTimeImmutable $start, DateTimeImmutable $end, array $cierres ) {
		foreach ( $cierres as $c ) {
			if ( null !== $c->recurso_id && (int) $c->recurso_id !== (int) $recurso_id ) {
				continue;
			}
			$cs = new DateTimeImmutable( $c->fecha_inicio, $start->getTimezone() );
			$ce = new DateTimeImmutable( $c->fecha_fin, $start->getTimezone() );
			if ( $cs < $end && $ce > $start ) {
				return true;
			}
		}
		return false;
	}

	private static function concurrent( array $reservas, DateTimeImmutable $start, DateTimeImmutable $end ) {
		$n = 0;
		foreach ( $reservas as $r ) {
			if ( $r['inicio'] < $end && $r['fin'] > $start ) {
				$n++;
			}
		}
		return $n;
	}
}
