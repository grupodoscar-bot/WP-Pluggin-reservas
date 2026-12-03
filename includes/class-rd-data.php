<?php
/**
 * Acceso a datos. Todas las consultas del plugin pasan por aquí para que las
 * vistas no toquen $wpdb directamente.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Data {

	/* ---------------------------------------------------------------- Recursos */

	public static function recursos( $solo_activos = true ) {
		global $wpdb;
		$t     = RD_DB::table( 'recursos' );
		$where = $solo_activos ? 'WHERE activo = 1' : '';
		return $wpdb->get_results( "SELECT * FROM $t $where ORDER BY orden ASC, id ASC" ); // phpcs:ignore WordPress.DB
	}

	public static function recurso( $id ) {
		global $wpdb;
		$t = RD_DB::table( 'recursos' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function save_recurso( array $d, $id = 0 ) {
		global $wpdb;
		$t    = RD_DB::table( 'recursos' );
		$data = array(
			'nombre'    => $d['nombre'],
			'capacidad' => max( 1, (int) $d['capacidad'] ),
			'orden'     => (int) $d['orden'],
			'activo'    => empty( $d['activo'] ) ? 0 : 1,
			'foto_id'   => empty( $d['foto_id'] ) ? null : (int) $d['foto_id'],
		);
		$fmt  = array( '%s', '%d', '%d', '%d', '%d' );

		if ( $id ) {
			$wpdb->update( $t, $data, array( 'id' => (int) $id ), $fmt, array( '%d' ) );
			return (int) $id;
		}
		$wpdb->insert( $t, $data, $fmt );
		return (int) $wpdb->insert_id;
	}

	public static function delete_recurso( $id ) {
		global $wpdb;
		$id = (int) $id;
		$wpdb->delete( RD_DB::table( 'servicio_recurso' ), array( 'recurso_id' => $id ), array( '%d' ) );
		$wpdb->delete( RD_DB::table( 'horarios' ), array( 'recurso_id' => $id ), array( '%d' ) );
		$wpdb->delete( RD_DB::table( 'cierres' ), array( 'recurso_id' => $id ), array( '%d' ) );
		$wpdb->delete( RD_DB::table( 'reservas' ), array( 'recurso_id' => $id ), array( '%d' ) );
		return $wpdb->delete( RD_DB::table( 'recursos' ), array( 'id' => $id ), array( '%d' ) );
	}

	/* -------------------------------------------------------------- Servicios */

	public static function servicios( $solo_activos = true ) {
		global $wpdb;
		$t     = RD_DB::table( 'servicios' );
		$where = $solo_activos ? 'WHERE activo = 1' : '';
		return $wpdb->get_results( "SELECT * FROM $t $where ORDER BY orden ASC, id ASC" ); // phpcs:ignore WordPress.DB
	}

	public static function servicio( $id ) {
		global $wpdb;
		$t = RD_DB::table( 'servicios' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function save_servicio( array $d, $id = 0 ) {
		global $wpdb;
		$t    = RD_DB::table( 'servicios' );
		$data = array(
			'nombre'       => $d['nombre'],
			'descripcion'  => $d['descripcion'],
			'duracion_min' => max( 5, (int) $d['duracion_min'] ),
			'precio'       => ( '' === $d['precio'] || null === $d['precio'] ) ? null : (float) $d['precio'],
			'color'        => $d['color'],
			'orden'        => (int) $d['orden'],
			'activo'       => empty( $d['activo'] ) ? 0 : 1,
			'foto_id'      => empty( $d['foto_id'] ) ? null : (int) $d['foto_id'],
		);
		$fmt  = array( '%s', '%s', '%d', '%f', '%s', '%d', '%d', '%d' );

		if ( $id ) {
			$wpdb->update( $t, $data, array( 'id' => (int) $id ), $fmt, array( '%d' ) );
		} else {
			$wpdb->insert( $t, $data, $fmt );
			$id = (int) $wpdb->insert_id;
		}

		if ( isset( $d['recursos'] ) && is_array( $d['recursos'] ) ) {
			self::set_servicio_recursos( $id, $d['recursos'] );
		}
		return (int) $id;
	}

	public static function delete_servicio( $id ) {
		global $wpdb;
		$id = (int) $id;
		$wpdb->delete( RD_DB::table( 'servicio_recurso' ), array( 'servicio_id' => $id ), array( '%d' ) );
		$wpdb->delete( RD_DB::table( 'reservas' ), array( 'servicio_id' => $id ), array( '%d' ) );
		return $wpdb->delete( RD_DB::table( 'servicios' ), array( 'id' => $id ), array( '%d' ) );
	}

	/** IDs de recurso admitidos por un servicio. */
	public static function servicio_recursos( $servicio_id ) {
		global $wpdb;
		$t = RD_DB::table( 'servicio_recurso' );
		return array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( "SELECT recurso_id FROM $t WHERE servicio_id = %d", $servicio_id ) ) // phpcs:ignore WordPress.DB
		);
	}

	public static function set_servicio_recursos( $servicio_id, array $recurso_ids ) {
		global $wpdb;
		$t = RD_DB::table( 'servicio_recurso' );
		$wpdb->delete( $t, array( 'servicio_id' => (int) $servicio_id ), array( '%d' ) );
		foreach ( array_unique( array_map( 'intval', $recurso_ids ) ) as $rid ) {
			if ( $rid > 0 ) {
				$wpdb->insert( $t, array( 'servicio_id' => (int) $servicio_id, 'recurso_id' => $rid ), array( '%d', '%d' ) );
			}
		}
	}

	/**
	 * Recursos agrupados por servicio, para el selector público.
	 * @return array<int, object[]>
	 */
	public static function recursos_por_servicio() {
		global $wpdb;
		$sr = RD_DB::table( 'servicio_recurso' );
		$r  = RD_DB::table( 'recursos' );
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			"SELECT sr.servicio_id, r.*
			 FROM $sr sr
			 JOIN $r r ON r.id = sr.recurso_id AND r.activo = 1
			 ORDER BY r.orden ASC, r.id ASC"
		);
		$out = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row->servicio_id ][] = $row;
		}
		return $out;
	}

	/* --------------------------------------------------------------- Horarios */

	public static function horarios() {
		global $wpdb;
		$t = RD_DB::table( 'horarios' );
		return $wpdb->get_results( "SELECT * FROM $t ORDER BY dia_semana ASC, hora_inicio ASC" ); // phpcs:ignore WordPress.DB
	}

	/** Tramos de un día concreto. recurso_id null = horario general. */
	public static function windows( $recurso_id, $dow ) {
		global $wpdb;
		$t = RD_DB::table( 'horarios' );
		if ( null === $recurso_id ) {
			return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
				"SELECT hora_inicio, hora_fin FROM $t WHERE recurso_id IS NULL AND dia_semana = %d ORDER BY hora_inicio",
				$dow
			) );
		}
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT hora_inicio, hora_fin FROM $t WHERE recurso_id = %d AND dia_semana = %d ORDER BY hora_inicio",
			$recurso_id,
			$dow
		) );
	}

	public static function add_horario( $recurso_id, $dow, $ini, $fin ) {
		global $wpdb;
		return $wpdb->insert(
			RD_DB::table( 'horarios' ),
			array(
				'recurso_id'  => $recurso_id ? (int) $recurso_id : null,
				'dia_semana'  => (int) $dow,
				'hora_inicio' => $ini,
				'hora_fin'    => $fin,
			),
			array( '%d', '%d', '%s', '%s' )
		);
	}

	public static function delete_horario( $id ) {
		global $wpdb;
		return $wpdb->delete( RD_DB::table( 'horarios' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/* ---------------------------------------------------------------- Cierres */

	public static function cierres() {
		global $wpdb;
		$t = RD_DB::table( 'cierres' );
		return $wpdb->get_results( "SELECT * FROM $t ORDER BY fecha_inicio DESC" ); // phpcs:ignore WordPress.DB
	}

	/** Cierres que solapan un rango. */
	public static function cierres_entre( $desde, $hasta ) {
		global $wpdb;
		$t = RD_DB::table( 'cierres' );
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT recurso_id, fecha_inicio, fecha_fin FROM $t WHERE fecha_inicio < %s AND fecha_fin > %s",
			$hasta,
			$desde
		) );
	}

	public static function add_cierre( $recurso_id, $motivo, $ini, $fin ) {
		global $wpdb;
		return $wpdb->insert(
			RD_DB::table( 'cierres' ),
			array(
				'recurso_id'   => $recurso_id ? (int) $recurso_id : null,
				'motivo'       => $motivo,
				'fecha_inicio' => $ini,
				'fecha_fin'    => $fin,
			),
			array( '%d', '%s', '%s', '%s' )
		);
	}

	public static function delete_cierre( $id ) {
		global $wpdb;
		return $wpdb->delete( RD_DB::table( 'cierres' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/* ----------------------------------------------------------------- Campos */

	public static function campos( $solo_activos = true ) {
		global $wpdb;
		$t     = RD_DB::table( 'campos' );
		$where = $solo_activos ? 'WHERE activo = 1' : '';
		return $wpdb->get_results( "SELECT * FROM $t $where ORDER BY orden ASC, id ASC" ); // phpcs:ignore WordPress.DB
	}

	public static function campo( $id ) {
		global $wpdb;
		$t = RD_DB::table( 'campos' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function save_campo( array $d, $id = 0 ) {
		global $wpdb;
		$t    = RD_DB::table( 'campos' );
		$data = array(
			'etiqueta'  => $d['etiqueta'],
			'tipo'      => $d['tipo'],
			'opciones'  => $d['opciones'],
			'requerido' => empty( $d['requerido'] ) ? 0 : 1,
			'orden'     => (int) $d['orden'],
			'activo'    => empty( $d['activo'] ) ? 0 : 1,
		);
		$fmt  = array( '%s', '%s', '%s', '%d', '%d', '%d' );

		if ( $id ) {
			$wpdb->update( $t, $data, array( 'id' => (int) $id ), $fmt, array( '%d' ) );
			return (int) $id;
		}
		$wpdb->insert( $t, $data, $fmt );
		return (int) $wpdb->insert_id;
	}

	public static function delete_campo( $id ) {
		global $wpdb;
		return $wpdb->delete( RD_DB::table( 'campos' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/* --------------------------------------------------------------- Reservas */

	/**
	 * Listado con filtros. $args: estado, desde, hasta, recurso_id, limit.
	 */
	public static function reservas( array $args = array() ) {
		global $wpdb;
		$res = RD_DB::table( 'reservas' );
		$rec = RD_DB::table( 'recursos' );
		$ser = RD_DB::table( 'servicios' );

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['estado'] ) ) {
			$where[]  = 'r.estado = %s';
			$params[] = $args['estado'];
		}
		if ( ! empty( $args['desde'] ) ) {
			$where[]  = 'r.inicio >= %s';
			$params[] = $args['desde'] . ' 00:00:00';
		}
		if ( ! empty( $args['hasta'] ) ) {
			$where[]  = 'r.inicio <= %s';
			$params[] = $args['hasta'] . ' 23:59:59';
		}
		if ( ! empty( $args['recurso_id'] ) ) {
			$where[]  = 'r.recurso_id = %d';
			$params[] = (int) $args['recurso_id'];
		}
		if ( ! empty( $args['email'] ) ) {
			$where[]  = 'r.cliente_email = %s';
			$params[] = $args['email'];
		}

		$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 500;
		$sql   = "SELECT r.*, rc.nombre AS recurso_nombre, s.nombre AS servicio_nombre, s.color AS servicio_color
			FROM $res r
			JOIN $rec rc ON rc.id = r.recurso_id
			JOIN $ser s  ON s.id  = r.servicio_id
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY r.inicio DESC
			LIMIT %d';

		$params[] = $limit;
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB
	}

	/** Reservas de un rango concreto, en orden ascendente (para la agenda). */
	public static function reservas_entre( $desde, $hasta, $recurso_id = 0 ) {
		global $wpdb;
		$res = RD_DB::table( 'reservas' );
		$rec = RD_DB::table( 'recursos' );
		$ser = RD_DB::table( 'servicios' );

		$sql    = "SELECT r.*, rc.nombre AS recurso_nombre, s.nombre AS servicio_nombre, s.color AS servicio_color
			FROM $res r
			JOIN $rec rc ON rc.id = r.recurso_id
			JOIN $ser s  ON s.id  = r.servicio_id
			WHERE r.inicio < %s AND r.fin > %s";
		$params = array( $hasta, $desde );

		if ( $recurso_id ) {
			$sql     .= ' AND r.recurso_id = %d';
			$params[] = (int) $recurso_id;
		}
		$sql .= ' ORDER BY r.inicio ASC';

		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB
	}

	public static function reserva( $id ) {
		global $wpdb;
		$res = RD_DB::table( 'reservas' );
		$rec = RD_DB::table( 'recursos' );
		$ser = RD_DB::table( 'servicios' );
		return $wpdb->get_row( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT r.*, rc.nombre AS recurso_nombre, s.nombre AS servicio_nombre, s.color AS servicio_color, s.duracion_min
			 FROM $res r
			 JOIN $rec rc ON rc.id = r.recurso_id
			 JOIN $ser s  ON s.id  = r.servicio_id
			 WHERE r.id = %d",
			$id
		) );
	}

	public static function reserva_por_token( $token ) {
		global $wpdb;
		$res = RD_DB::table( 'reservas' );
		$rec = RD_DB::table( 'recursos' );
		$ser = RD_DB::table( 'servicios' );
		return $wpdb->get_row( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT r.*, rc.nombre AS recurso_nombre, s.nombre AS servicio_nombre, s.color AS servicio_color
			 FROM $res r
			 JOIN $rec rc ON rc.id = r.recurso_id
			 JOIN $ser s  ON s.id  = r.servicio_id
			 WHERE r.token_gestion = %s",
			$token
		) );
	}

	public static function cancelar_reserva( $id ) {
		global $wpdb;
		return $wpdb->update(
			RD_DB::table( 'reservas' ),
			array( 'estado' => 'cancelada' ),
			array( 'id' => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function delete_reserva( $id ) {
		global $wpdb;
		return $wpdb->delete( RD_DB::table( 'reservas' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/* ---------------------------------------------------------- Consentimiento */

	public static function log_consentimiento( $reserva_id, $email, $texto ) {
		global $wpdb;
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] )
			? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 )
			: '';
		return $wpdb->insert(
			RD_DB::table( 'consentimientos' ),
			array(
				'reserva_id' => $reserva_id ? (int) $reserva_id : null,
				'email'      => $email,
				'ip'         => rd_client_ip(),
				'user_agent' => $ua,
				'texto'      => $texto,
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);
	}

	/* --------------------------------------------------------------- Clientes */

	/**
	 * Clientes derivados de las reservas, agrupando a la misma persona aunque
	 * varíe el nombre o el teléfono. Se unen por email, por teléfono y por
	 * nombre normalizado usando conjuntos disjuntos (union-find).
	 */
	public static function clientes( $busqueda = '' ) {
		global $wpdb;
		$res  = RD_DB::table( 'reservas' );
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			"SELECT id, cliente_nombre, cliente_email, cliente_telefono, inicio, estado, precio
			 FROM $res ORDER BY inicio DESC"
		);

		$parent = array();
		$find   = function ( $x ) use ( &$parent, &$find ) {
			while ( isset( $parent[ $x ] ) && $parent[ $x ] !== $x ) {
				$parent[ $x ] = $parent[ $parent[ $x ] ] ?? $parent[ $x ];
				$x            = $parent[ $x ];
			}
			return $x;
		};
		$union  = function ( $a, $b ) use ( &$parent, $find ) {
			$ra = $find( $a );
			$rb = $find( $b );
			if ( $ra !== $rb ) {
				$parent[ $rb ] = $ra;
			}
		};
		$key_of = function ( $tipo, $valor ) {
			return $tipo . ':' . $valor;
		};

		$reserva_keys = array();
		foreach ( $rows as $row ) {
			$keys  = array();
			$email = strtolower( trim( (string) $row->cliente_email ) );
			$tel   = preg_replace( '/[^\d]/', '', (string) $row->cliente_telefono );
			$nom   = self::normaliza_nombre( (string) $row->cliente_nombre );

			if ( '' !== $email ) {
				$keys[] = $key_of( 'e', $email );
			}
			if ( strlen( $tel ) >= 9 ) {
				$keys[] = $key_of( 't', substr( $tel, -9 ) );
			}
			if ( '' !== $nom ) {
				$keys[] = $key_of( 'n', $nom );
			}
			if ( ! $keys ) {
				$keys[] = $key_of( 'r', (string) $row->id );
			}

			foreach ( $keys as $k ) {
				if ( ! isset( $parent[ $k ] ) ) {
					$parent[ $k ] = $k;
				}
			}
			for ( $i = 1, $n = count( $keys ); $i < $n; $i++ ) {
				$union( $keys[0], $keys[ $i ] );
			}
			$reserva_keys[ (int) $row->id ] = $keys[0];
		}

		$grupos = array();
		foreach ( $rows as $row ) {
			$raiz = $find( $reserva_keys[ (int) $row->id ] );
			if ( ! isset( $grupos[ $raiz ] ) ) {
				$grupos[ $raiz ] = array(
					'cliente_nombre'   => $row->cliente_nombre,
					'cliente_email'    => $row->cliente_email,
					'cliente_telefono' => $row->cliente_telefono,
					'reservas'         => 0,
					'reservas_ok'      => 0,
					'gasto'            => 0.0,
					'ultima_visita'    => $row->inicio,
					'alt_emails'       => array(),
					'alt_phones'       => array(),
					'alt_names'        => array(),
				);
			}
			$g = &$grupos[ $raiz ];
			$g['reservas']++;
			if ( 'cancelada' !== $row->estado ) {
				$g['reservas_ok']++;
				$g['gasto'] += (float) $row->precio;
			}
			if ( $row->inicio > $g['ultima_visita'] ) {
				$g['ultima_visita'] = $row->inicio;
			}
			if ( $row->cliente_email && $row->cliente_email !== $g['cliente_email'] ) {
				$g['alt_emails'][ $row->cliente_email ] = true;
			}
			if ( $row->cliente_telefono && $row->cliente_telefono !== $g['cliente_telefono'] ) {
				$g['alt_phones'][ $row->cliente_telefono ] = true;
			}
			if ( $row->cliente_nombre && $row->cliente_nombre !== $g['cliente_nombre'] ) {
				$g['alt_names'][ $row->cliente_nombre ] = true;
			}
			unset( $g );
		}

		$out = array();
		foreach ( $grupos as $g ) {
			$g['alt_emails'] = array_keys( $g['alt_emails'] );
			$g['alt_phones'] = array_keys( $g['alt_phones'] );
			$g['alt_names']  = array_keys( $g['alt_names'] );

			if ( '' !== $busqueda ) {
				$heno = strtolower( $g['cliente_nombre'] . ' ' . $g['cliente_email'] . ' ' . $g['cliente_telefono'] . ' ' . implode( ' ', $g['alt_emails'] ) . ' ' . implode( ' ', $g['alt_names'] ) );
				if ( false === strpos( $heno, strtolower( $busqueda ) ) ) {
					continue;
				}
			}
			$out[] = $g;
		}

		usort( $out, function ( $a, $b ) {
			return strcmp( $b['ultima_visita'], $a['ultima_visita'] );
		} );

		return $out;
	}

	/** Minúsculas, sin acentos y sin dobles espacios, para comparar nombres. */
	private static function normaliza_nombre( $s ) {
		$s = trim( mb_strtolower( $s, 'UTF-8' ) );
		if ( '' === $s ) {
			return '';
		}
		$s = strtr(
			$s,
			array( 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c' )
		);
		$s = preg_replace( '/[^a-z0-9 ]/', '', $s );
		return preg_replace( '/\s+/', ' ', $s );
	}

	/* ----------------------------------------------------------- Estadísticas */

	/** Reservas por día de los últimos N días. */
	public static function stats_por_dia( $dias = 30 ) {
		global $wpdb;
		$t = RD_DB::table( 'reservas' );
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT DATE(inicio) AS fecha, COUNT(*) AS total
			 FROM $t
			 WHERE estado <> 'cancelada' AND inicio >= DATE_SUB(NOW(), INTERVAL %d DAY)
			 GROUP BY DATE(inicio) ORDER BY fecha ASC",
			$dias
		) );
	}

	public static function stats_top_servicios( $dias = 90, $limite = 8 ) {
		global $wpdb;
		$r = RD_DB::table( 'reservas' );
		$s = RD_DB::table( 'servicios' );
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT s.nombre, s.color, COUNT(*) AS total
			 FROM $r r JOIN $s s ON s.id = r.servicio_id
			 WHERE r.estado <> 'cancelada' AND r.inicio >= DATE_SUB(NOW(), INTERVAL %d DAY)
			 GROUP BY s.id ORDER BY total DESC LIMIT %d",
			$dias,
			$limite
		) );
	}

	public static function stats_por_hora( $dias = 90 ) {
		global $wpdb;
		$t = RD_DB::table( 'reservas' );
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT HOUR(inicio) AS hora, COUNT(*) AS total
			 FROM $t
			 WHERE estado <> 'cancelada' AND inicio >= DATE_SUB(NOW(), INTERVAL %d DAY)
			 GROUP BY HOUR(inicio) ORDER BY hora ASC",
			$dias
		) );
	}

	public static function stats_ingresos_semana( $semanas = 12 ) {
		global $wpdb;
		$t = RD_DB::table( 'reservas' );
		return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT DATE(DATE_SUB(inicio, INTERVAL WEEKDAY(inicio) DAY)) AS inicio_semana,
			        SUM(COALESCE(precio,0)) AS ingresos
			 FROM $t
			 WHERE estado <> 'cancelada' AND inicio >= DATE_SUB(NOW(), INTERVAL %d WEEK)
			 GROUP BY inicio_semana ORDER BY inicio_semana ASC",
			$semanas
		) );
	}

	/** Resumen de los últimos N días: total, cancelaciones, clientes e ingresos. */
	public static function stats_resumen( $dias = 30 ) {
		global $wpdb;
		$t   = RD_DB::table( 'reservas' );
		$row = $wpdb->get_row( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT
				SUM(estado <> 'cancelada') AS ok,
				SUM(estado =  'cancelada') AS can,
				COUNT(DISTINCT cliente_email) AS clientes,
				SUM(CASE WHEN estado <> 'cancelada' THEN COALESCE(precio,0) ELSE 0 END) AS ingresos
			 FROM $t WHERE inicio >= DATE_SUB(NOW(), INTERVAL %d DAY)",
			$dias
		) );
		return array(
			'ok'       => (int) ( $row->ok ?? 0 ),
			'can'      => (int) ( $row->can ?? 0 ),
			'clientes' => (int) ( $row->clientes ?? 0 ),
			'ingresos' => (float) ( $row->ingresos ?? 0 ),
		);
	}
}
