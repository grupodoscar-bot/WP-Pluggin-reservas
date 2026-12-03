<?php
/**
 * Panel de administración dentro de wp-admin.
 *
 * Un menú propio con las mismas secciones que el panel de la app original.
 * Los formularios se envían a admin-post.php y vuelven con un aviso, que es el
 * patrón habitual en WordPress y evita reenvíos al recargar.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Admin {

	const SLUG = 'rd-agenda';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );

		// Formularios.
		$acciones = array(
			'rd_guardar_ajustes', 'rd_guardar_recurso', 'rd_borrar_recurso',
			'rd_guardar_servicio', 'rd_borrar_servicio',
			'rd_guardar_horario', 'rd_borrar_horario',
			'rd_guardar_cierre', 'rd_borrar_cierre',
			'rd_guardar_campo', 'rd_borrar_campo',
			'rd_cancelar_reserva', 'rd_borrar_reserva', 'rd_reagendar_reserva',
			'rd_exportar_reservas', 'rd_exportar_clientes',
			'rd_licencia_checkout',
		);
		foreach ( $acciones as $accion ) {
			add_action( 'admin_post_' . $accion, array( __CLASS__, str_replace( 'rd_', 'handle_', $accion ) ) );
		}
	}

	/* ------------------------------------------------------------------ Menú */

	public static function menu() {
		$cap_ver = RD_Roles::CAP_RESERVATIONS;

		add_menu_page(
			__( 'Reservas', 'reservasdoscar' ),
			__( 'Reservas', 'reservasdoscar' ),
			$cap_ver,
			self::SLUG,
			array( __CLASS__, 'page_agenda' ),
			'dashicons-calendar-alt',
			26
		);

		$paginas = array(
			array( 'rd-agenda', __( 'Agenda', 'reservasdoscar' ), $cap_ver, 'page_agenda' ),
			array( 'rd-reservas', __( 'Reservas', 'reservasdoscar' ), $cap_ver, 'page_reservas' ),
			array( 'rd-clientes', __( 'Clientes', 'reservasdoscar' ), RD_Roles::CAP_CLIENTS, 'page_clientes' ),
			array( 'rd-estadisticas', __( 'Estadísticas', 'reservasdoscar' ), RD_Roles::CAP_STATS, 'page_estadisticas' ),
			array( 'rd-recursos', self::label_recursos(), RD_Roles::CAP_CATALOG, 'page_recursos' ),
			array( 'rd-servicios', self::label_servicios(), RD_Roles::CAP_CATALOG, 'page_servicios' ),
			array( 'rd-horarios', __( 'Horarios', 'reservasdoscar' ), RD_Roles::CAP_CATALOG, 'page_horarios' ),
			array( 'rd-cierres', __( 'Cierres', 'reservasdoscar' ), RD_Roles::CAP_CATALOG, 'page_cierres' ),
			array( 'rd-campos', __( 'Campos del formulario', 'reservasdoscar' ), RD_Roles::CAP_CATALOG, 'page_campos' ),
			array( 'rd-ajustes', __( 'Ajustes', 'reservasdoscar' ), RD_Roles::CAP_SETTINGS, 'page_ajustes' ),
			array( 'rd-licencia', __( 'Licencia', 'reservasdoscar' ), RD_Roles::CAP_SETTINGS, 'page_licencia' ),
		);

		foreach ( $paginas as $p ) {
			add_submenu_page( self::SLUG, $p[1], $p[1], $p[2], $p[0], array( __CLASS__, $p[3] ) );
		}
	}

	/** En plantilla de bares las etiquetas del menú cambian. */
	private static function label_recursos() {
		return 'bares' === RD_Settings::get( 'plantilla' )
			? __( 'Comensales', 'reservasdoscar' )
			: __( 'Recursos', 'reservasdoscar' );
	}

	private static function label_servicios() {
		return 'bares' === RD_Settings::get( 'plantilla' )
			? __( 'Zonas', 'reservasdoscar' )
			: __( 'Servicios', 'reservasdoscar' );
	}

	/* ---------------------------------------------------------------- Assets */

	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'rd-' ) && 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'rd-admin', RD_URL . 'admin/css/admin.css', array(), RD_VERSION );
		wp_enqueue_script( 'rd-admin', RD_URL . 'admin/js/admin.js', array( 'jquery' ), RD_VERSION, true );

		// El selector de imágenes usa la mediateca de WordPress.
		wp_enqueue_media();

		if ( isset( $_GET['page'] ) && 'rd-estadisticas' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			// Chart.js desde CDN: evita arrastrar 200 KB en el plugin. Si el
			// cliente no quiere depender de un CDN, basta con descargarlo a
			// admin/js/chart.min.js y cambiar esta URL.
			wp_enqueue_script(
				'rd-chartjs',
				'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
				array(),
				'4.4.1',
				true
			);
		}

		wp_localize_script(
			'rd-admin',
			'RD_ADMIN',
			array(
				'confirmarBorrado' => __( '¿Seguro? Esta acción no se puede deshacer.', 'reservasdoscar' ),
				'elegirImagen'     => __( 'Elegir imagen', 'reservasdoscar' ),
				'usarImagen'       => __( 'Usar esta imagen', 'reservasdoscar' ),
			)
		);
	}

	/* --------------------------------------------------------------- Avisos */

	public static function notices() {
		if ( empty( $_GET['rd_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$codigo = sanitize_key( wp_unslash( $_GET['rd_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$mensajes = array(
			'guardado'  => array( 'success', __( 'Cambios guardados.', 'reservasdoscar' ) ),
			'borrado'   => array( 'success', __( 'Elemento eliminado.', 'reservasdoscar' ) ),
			'cancelada' => array( 'success', __( 'Reserva cancelada y cliente avisado.', 'reservasdoscar' ) ),
			'movida'    => array( 'success', __( 'Reserva movida y cliente avisado.', 'reservasdoscar' ) ),
			'ocupado'   => array( 'error', __( 'Ese hueco no está libre. Elige otro.', 'reservasdoscar' ) ),
			'error'     => array( 'error', __( 'No se pudo completar la acción.', 'reservasdoscar' ) ),
			'geo'       => array( 'warning', __( 'Ajustes guardados, pero no se pudo situar la dirección en el mapa. Prueba a escribirla como "Calle Mayor 5, 06001 Badajoz", sin planta ni puerta.', 'reservasdoscar' ) ),
		);

		if ( ! isset( $mensajes[ $codigo ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $mensajes[ $codigo ][0] ),
			esc_html( $mensajes[ $codigo ][1] )
		);
	}

	/* --------------------------------------------------------------- Páginas */

	public static function page_agenda()       { self::view( 'agenda' ); }
	public static function page_reservas()     { self::view( 'reservas' ); }
	public static function page_clientes()     { self::view( 'clientes' ); }
	public static function page_estadisticas() { self::view( 'estadisticas' ); }
	public static function page_recursos()     { self::view( 'recursos' ); }
	public static function page_servicios()    { self::view( 'servicios' ); }
	public static function page_horarios()     { self::view( 'horarios' ); }
	public static function page_cierres()      { self::view( 'cierres' ); }
	public static function page_campos()       { self::view( 'campos' ); }
	public static function page_ajustes()      { self::view( 'ajustes' ); }
	public static function page_licencia()     { self::view( 'licencia' ); }

	private static function view( $nombre ) {
		$archivo = RD_PATH . 'admin/views/' . $nombre . '.php';
		if ( file_exists( $archivo ) ) {
			include $archivo;
		}
	}

	/* ------------------------------------------------------------ Seguridad */

	/** Comprueba nonce y capacidad, o corta la ejecución. */
	private static function guard( $accion, $cap ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'No tienes permisos para hacer esto.', 'reservasdoscar' ), 403 );
		}
		check_admin_referer( $accion );
	}

	/** Vuelve a una página del plugin con un mensaje. */
	private static function back( $page, $msg = 'guardado', $extra = array() ) {
		$args = array_merge( array( 'page' => $page, 'rd_msg' => $msg ), $extra );
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------ Handlers */

	public static function handle_guardar_ajustes() {
		self::guard( 'rd_guardar_ajustes', RD_Roles::CAP_SETTINGS );

		$anterior = RD_Settings::get( 'direccion' );
		$valores  = RD_Settings::sanitize( $_POST );
		RD_Settings::update( $valores );

		// Si cambió la dirección, recalculamos el mapa ahora (el admin puede
		// esperar un segundo; así el primer visitante no paga la espera).
		$msg = 'guardado';
		if ( ! empty( $valores['mostrar_direccion'] ) && ! empty( $valores['direccion'] ) ) {
			if ( $valores['direccion'] !== $anterior ) {
				RD_Geocode::forget( $valores['direccion'] );
			}
			if ( ! RD_Geocode::address( $valores['direccion'], 4 ) ) {
				$msg = 'geo';
			}
		}

		self::back( 'rd-ajustes', $msg );
	}

	public static function handle_guardar_recurso() {
		self::guard( 'rd_guardar_recurso', RD_Roles::CAP_CATALOG );

		RD_Data::save_recurso(
			array(
				'nombre'    => sanitize_text_field( wp_unslash( $_POST['nombre'] ?? '' ) ),
				'capacidad' => absint( $_POST['capacidad'] ?? 1 ),
				'orden'     => absint( $_POST['orden'] ?? 0 ),
				'activo'    => isset( $_POST['activo'] ) ? 1 : 0,
				'foto_id'   => absint( $_POST['foto_id'] ?? 0 ),
			),
			absint( $_POST['id'] ?? 0 )
		);

		self::back( 'rd-recursos' );
	}

	public static function handle_borrar_recurso() {
		self::guard( 'rd_borrar_recurso', RD_Roles::CAP_CATALOG );
		RD_Data::delete_recurso( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-recursos', 'borrado' );
	}

	public static function handle_guardar_servicio() {
		self::guard( 'rd_guardar_servicio', RD_Roles::CAP_CATALOG );

		RD_Data::save_servicio(
			array(
				'nombre'       => sanitize_text_field( wp_unslash( $_POST['nombre'] ?? '' ) ),
				'descripcion'  => sanitize_textarea_field( wp_unslash( $_POST['descripcion'] ?? '' ) ),
				'duracion_min' => absint( $_POST['duracion_min'] ?? 30 ),
				'precio'       => '' === ( $_POST['precio'] ?? '' ) ? null : (float) $_POST['precio'],
				'color'        => sanitize_hex_color( wp_unslash( $_POST['color'] ?? '#2b5bd7' ) ) ?: '#2b5bd7',
				'orden'        => absint( $_POST['orden'] ?? 0 ),
				'activo'       => isset( $_POST['activo'] ) ? 1 : 0,
				'foto_id'      => absint( $_POST['foto_id'] ?? 0 ),
				'recursos'     => array_map( 'absint', (array) ( $_POST['recursos'] ?? array() ) ),
			),
			absint( $_POST['id'] ?? 0 )
		);

		self::back( 'rd-servicios' );
	}

	public static function handle_borrar_servicio() {
		self::guard( 'rd_borrar_servicio', RD_Roles::CAP_CATALOG );
		RD_Data::delete_servicio( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-servicios', 'borrado' );
	}

	public static function handle_guardar_horario() {
		self::guard( 'rd_guardar_horario', RD_Roles::CAP_CATALOG );

		$ini = sanitize_text_field( wp_unslash( $_POST['hora_inicio'] ?? '' ) );
		$fin = sanitize_text_field( wp_unslash( $_POST['hora_fin'] ?? '' ) );

		if ( $ini >= $fin ) {
			self::back( 'rd-horarios', 'error' );
		}

		// Se puede aplicar el mismo tramo a varios días de una vez.
		foreach ( array_map( 'absint', (array) ( $_POST['dias'] ?? array() ) ) as $dow ) {
			if ( $dow >= 1 && $dow <= 7 ) {
				RD_Data::add_horario( absint( $_POST['recurso_id'] ?? 0 ), $dow, $ini . ':00', $fin . ':00' );
			}
		}

		self::back( 'rd-horarios' );
	}

	public static function handle_borrar_horario() {
		self::guard( 'rd_borrar_horario', RD_Roles::CAP_CATALOG );
		RD_Data::delete_horario( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-horarios', 'borrado' );
	}

	public static function handle_guardar_cierre() {
		self::guard( 'rd_guardar_cierre', RD_Roles::CAP_CATALOG );

		$ini = sanitize_text_field( wp_unslash( $_POST['fecha_inicio'] ?? '' ) );
		$fin = sanitize_text_field( wp_unslash( $_POST['fecha_fin'] ?? '' ) );

		if ( ! $ini || ! $fin || $ini >= $fin ) {
			self::back( 'rd-cierres', 'error' );
		}

		RD_Data::add_cierre(
			absint( $_POST['recurso_id'] ?? 0 ),
			sanitize_text_field( wp_unslash( $_POST['motivo'] ?? '' ) ),
			str_replace( 'T', ' ', $ini ) . ':00',
			str_replace( 'T', ' ', $fin ) . ':00'
		);

		self::back( 'rd-cierres' );
	}

	public static function handle_borrar_cierre() {
		self::guard( 'rd_borrar_cierre', RD_Roles::CAP_CATALOG );
		RD_Data::delete_cierre( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-cierres', 'borrado' );
	}

	public static function handle_guardar_campo() {
		self::guard( 'rd_guardar_campo', RD_Roles::CAP_CATALOG );

		$tipo    = sanitize_key( $_POST['tipo'] ?? 'text' );
		$validos = array( 'text', 'textarea', 'number', 'tel', 'email', 'select', 'checkbox' );

		RD_Data::save_campo(
			array(
				'etiqueta'  => sanitize_text_field( wp_unslash( $_POST['etiqueta'] ?? '' ) ),
				'tipo'      => in_array( $tipo, $validos, true ) ? $tipo : 'text',
				'opciones'  => sanitize_textarea_field( wp_unslash( $_POST['opciones'] ?? '' ) ),
				'requerido' => isset( $_POST['requerido'] ) ? 1 : 0,
				'orden'     => absint( $_POST['orden'] ?? 0 ),
				'activo'    => isset( $_POST['activo'] ) ? 1 : 0,
			),
			absint( $_POST['id'] ?? 0 )
		);

		self::back( 'rd-campos' );
	}

	public static function handle_borrar_campo() {
		self::guard( 'rd_borrar_campo', RD_Roles::CAP_CATALOG );
		RD_Data::delete_campo( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-campos', 'borrado' );
	}

	public static function handle_cancelar_reserva() {
		self::guard( 'rd_cancelar_reserva', RD_Roles::CAP_RESERVATIONS );

		$id = absint( $_GET['id'] ?? 0 );
		RD_Data::cancelar_reserva( $id );
		RD_Mailer::send_cancelled( $id );

		self::back( 'rd-reservas', 'cancelada' );
	}

	public static function handle_borrar_reserva() {
		self::guard( 'rd_borrar_reserva', RD_Roles::CAP_SETTINGS );
		RD_Data::delete_reserva( absint( $_GET['id'] ?? 0 ) );
		self::back( 'rd-reservas', 'borrado' );
	}

	/**
	 * Mueve una reserva a otro día, hora o recurso, comprobando antes que el
	 * hueco nuevo esté realmente libre.
	 */
	public static function handle_reagendar_reserva() {
		global $wpdb;
		self::guard( 'rd_reagendar_reserva', RD_Roles::CAP_RESERVATIONS );

		$id      = absint( $_POST['id'] ?? 0 );
		$reserva = RD_Data::reserva( $id );
		if ( ! $reserva ) {
			self::back( 'rd-reservas', 'error' );
		}

		$fecha   = sanitize_text_field( wp_unslash( $_POST['fecha'] ?? '' ) );
		$hora    = sanitize_text_field( wp_unslash( $_POST['hora'] ?? '' ) );
		$recurso = absint( $_POST['recurso_id'] ?? 0 ) ?: (int) $reserva->recurso_id;

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) || ! preg_match( '/^\d{2}:\d{2}$/', $hora ) ) {
			self::back( 'rd-reservas', 'error' );
		}

		$tz     = rd_timezone();
		$inicio = new DateTimeImmutable( $fecha . ' ' . $hora . ':00', $tz );
		$fin    = $inicio->modify( '+' . (int) $reserva->duracion_min . ' minutes' );

		// ¿Hay sitio? Contamos solapes excluyendo la propia reserva.
		$tabla      = RD_DB::table( 'reservas' );
		$conflictos = (int) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT COUNT(*) FROM $tabla
			 WHERE recurso_id = %d AND estado <> 'cancelada' AND id <> %d
			   AND inicio < %s AND fin > %s",
			$recurso,
			$id,
			$fin->format( 'Y-m-d H:i:s' ),
			$inicio->format( 'Y-m-d H:i:s' )
		) );

		$obj_recurso = RD_Data::recurso( $recurso );
		$capacidad   = $obj_recurso ? max( 1, (int) $obj_recurso->capacidad ) : 1;

		if ( $conflictos >= $capacidad ) {
			self::back( 'rd-reservas', 'ocupado' );
		}

		$antes = mysql2date( get_option( 'date_format' ) . ' H:i', $reserva->inicio );

		$wpdb->update(
			$tabla,
			array(
				'recurso_id' => $recurso,
				'inicio'     => $inicio->format( 'Y-m-d H:i:s' ),
				'fin'        => $fin->format( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);

		RD_Mailer::send_rescheduled( $id, $antes );
		self::back( 'rd-reservas', 'movida' );
	}

	/** Exporta las reservas filtradas a CSV. */
	public static function handle_exportar_reservas() {
		self::guard( 'rd_exportar_reservas', RD_Roles::CAP_RESERVATIONS );

		$reservas = RD_Data::reservas(
			array(
				'estado' => sanitize_text_field( wp_unslash( $_GET['estado'] ?? '' ) ),
				'desde'  => sanitize_text_field( wp_unslash( $_GET['desde'] ?? '' ) ),
				'hasta'  => sanitize_text_field( wp_unslash( $_GET['hasta'] ?? '' ) ),
				'limit'  => 10000,
			)
		);

		$filas = array();
		foreach ( $reservas as $r ) {
			$filas[] = array(
				$r->id,
				$r->inicio,
				$r->fin,
				$r->estado,
				$r->cliente_nombre,
				$r->cliente_email,
				$r->cliente_telefono,
				$r->servicio_nombre,
				$r->recurso_nombre,
				$r->precio,
				$r->cliente_notas,
			);
		}

		self::csv(
			'reservas-' . gmdate( 'Y-m-d' ) . '.csv',
			array( 'ID', 'Inicio', 'Fin', 'Estado', 'Cliente', 'Email', 'Teléfono', 'Servicio', 'Recurso', 'Precio', 'Notas' ),
			$filas
		);
	}

	public static function handle_exportar_clientes() {
		self::guard( 'rd_exportar_clientes', RD_Roles::CAP_CLIENTS );

		$filas = array();
		foreach ( RD_Data::clientes() as $c ) {
			$filas[] = array(
				$c['cliente_nombre'],
				$c['cliente_email'],
				$c['cliente_telefono'],
				$c['reservas_ok'],
				$c['gasto'],
				$c['ultima_visita'],
			);
		}

		self::csv(
			'clientes-' . gmdate( 'Y-m-d' ) . '.csv',
			array( 'Nombre', 'Email', 'Teléfono', 'Reservas', 'Gasto', 'Última visita' ),
			$filas
		);
	}

	/**
	 * Descarga un CSV. Lleva BOM para que Excel respete los acentos, que si no
	 * los destroza al abrirlo con doble clic.
	 */
	private static function csv( $nombre, array $cabeceras, array $filas ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $nombre . '"' );

		$salida = fopen( 'php://output', 'w' );
		fwrite( $salida, "\xEF\xBB\xBF" );
		fputcsv( $salida, $cabeceras, ';' );
		foreach ( $filas as $fila ) {
			fputcsv( $salida, $fila, ';' );
		}
		fclose( $salida );
		exit;
	}

	/** Lanza el pago de la licencia en Stripe. */
	public static function handle_licencia_checkout() {
		self::guard( 'rd_licencia_checkout', RD_Roles::CAP_SETTINGS );

		$url = RD_Stripe::create_checkout(
			add_query_arg( array( 'page' => 'rd-licencia', 'rd_msg' => 'guardado' ), admin_url( 'admin.php' ) ),
			add_query_arg( array( 'page' => 'rd-licencia' ), admin_url( 'admin.php' ) )
		);

		if ( is_wp_error( $url ) ) {
			wp_die( esc_html( $url->get_error_message() ) );
		}

		// Destino externo: wp_safe_redirect no vale aquí.
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
}
