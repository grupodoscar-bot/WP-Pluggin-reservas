<?php
/**
 * API REST que consume el formulario público.
 *
 * Equivale a los endpoints /api/dias, /api/slots y /api/reservar de la app
 * original. Son públicos (el cliente final no está registrado), así que la
 * protección es: nonce de WordPress en las escrituras, validación estricta y
 * un límite de intentos por IP al crear reservas.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Rest {

	const NS = 'reservasdoscar/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			self::NS,
			'/dias',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'dias' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'servicio_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'recurso_id'  => array( 'required' => false, 'sanitize_callback' => 'absint' ),
					'year'        => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'month'       => array( 'required' => true, 'sanitize_callback' => 'absint' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/slots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'slots' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'servicio_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'recurso_id'  => array( 'required' => false, 'sanitize_callback' => 'absint' ),
					'fecha'       => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/reservar',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'reservar' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/cancelar',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'cancelar' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/stripe-webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( 'RD_Stripe', 'handle_webhook' ),
				'permission_callback' => '__return_true', // Se valida por firma HMAC.
			)
		);
	}

	/** Estado de cada día del mes. */
	public static function dias( WP_REST_Request $req ) {
		$year  = (int) $req->get_param( 'year' );
		$month = (int) $req->get_param( 'month' );

		if ( $year < 2000 || $year > 2100 || $month < 1 || $month > 12 ) {
			return new WP_REST_Response( array( 'estados' => array() ), 200 );
		}

		$estados = RD_Availability::day_states_for_month(
			(int) $req->get_param( 'servicio_id' ),
			(int) $req->get_param( 'recurso_id' ) ?: null,
			$year,
			$month
		);

		return new WP_REST_Response( array( 'estados' => $estados ), 200 );
	}

	/** Huecos de un día concreto. */
	public static function slots( WP_REST_Request $req ) {
		$fecha = (string) $req->get_param( 'fecha' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) ) {
			return new WP_REST_Response( array( 'slots' => array() ), 200 );
		}

		$mapa = RD_Availability::slots_for_day(
			(int) $req->get_param( 'servicio_id' ),
			(int) $req->get_param( 'recurso_id' ) ?: null,
			$fecha
		);

		$slots = array();
		foreach ( $mapa as $hora => $recursos ) {
			$slots[] = array(
				'hora'     => $hora,
				'recursos' => array_map( 'intval', $recursos ),
			);
		}

		return new WP_REST_Response( array( 'slots' => $slots ), 200 );
	}

	/** Crea la reserva. */
	public static function reservar( WP_REST_Request $req ) {
		if ( ! self::check_nonce( $req ) ) {
			return new WP_REST_Response( array( 'error' => __( 'Tu sesión ha caducado. Recarga la página e inténtalo de nuevo.', 'reservasdoscar' ) ), 403 );
		}
		if ( self::rate_limited() ) {
			return new WP_REST_Response( array( 'error' => __( 'Demasiados intentos. Espera un minuto y vuelve a probar.', 'reservasdoscar' ) ), 429 );
		}

		$p = $req->get_json_params();
		if ( ! is_array( $p ) ) {
			$p = $req->get_body_params();
		}

		// Trampa para bots: campo oculto que una persona nunca rellena.
		if ( ! empty( $p['rd_website'] ) ) {
			return new WP_REST_Response( array( 'error' => __( 'No se pudo crear la reserva.', 'reservasdoscar' ) ), 400 );
		}

		if ( empty( $p['consentimiento'] ) ) {
			return new WP_REST_Response( array( 'error' => __( 'Debes aceptar la política de privacidad.', 'reservasdoscar' ) ), 400 );
		}

		$extra = array();
		if ( ! empty( $p['campos_extra'] ) && is_array( $p['campos_extra'] ) ) {
			foreach ( $p['campos_extra'] as $k => $v ) {
				$extra[ sanitize_text_field( $k ) ] = is_array( $v )
					? array_map( 'sanitize_text_field', $v )
					: sanitize_text_field( $v );
			}
		}

		$res = RD_Availability::create_reservation(
			array(
				'servicio_id'  => absint( $p['servicio_id'] ?? 0 ),
				'recurso_id'   => absint( $p['recurso_id'] ?? 0 ),
				'fecha'        => sanitize_text_field( $p['fecha'] ?? '' ),
				'hora'         => sanitize_text_field( $p['hora'] ?? '' ),
				'nombre'       => sanitize_text_field( $p['nombre'] ?? '' ),
				'email'        => sanitize_email( $p['email'] ?? '' ),
				'telefono'     => sanitize_text_field( $p['telefono'] ?? '' ),
				'notas'        => sanitize_textarea_field( $p['notas'] ?? '' ),
				'campos_extra' => $extra,
			)
		);

		if ( isset( $res['error'] ) ) {
			return new WP_REST_Response( array( 'error' => $res['error'] ), 409 );
		}

		RD_Data::log_consentimiento(
			$res['id'],
			sanitize_email( $p['email'] ?? '' ),
			__( 'Acepta la política de privacidad al reservar.', 'reservasdoscar' )
		);

		RD_Mailer::send_new_booking( $res['id'] );

		/**
		 * Se dispara tras crear una reserva desde la página pública.
		 * Útil para integrar avisos propios.
		 */
		do_action( 'rd_reserva_creada', $res['id'] );

		return new WP_REST_Response(
			array(
				'ok'       => true,
				'redirect' => add_query_arg( 'rd_reserva', rawurlencode( $res['token'] ), rd_booking_url() ),
				'token'    => $res['token'],
			),
			201
		);
	}

	/** Cancelación por parte del cliente, con su token. */
	public static function cancelar( WP_REST_Request $req ) {
		if ( ! self::check_nonce( $req ) ) {
			return new WP_REST_Response( array( 'error' => __( 'Tu sesión ha caducado. Recarga la página.', 'reservasdoscar' ) ), 403 );
		}

		if ( ! RD_Settings::get( 'permitir_cancelacion' ) ) {
			return new WP_REST_Response( array( 'error' => __( 'La cancelación online no está permitida. Llámanos.', 'reservasdoscar' ) ), 403 );
		}

		$p       = $req->get_json_params();
		$token   = sanitize_text_field( $p['token'] ?? '' );
		$reserva = $token ? RD_Data::reserva_por_token( $token ) : null;

		if ( ! $reserva ) {
			return new WP_REST_Response( array( 'error' => __( 'Reserva no encontrada.', 'reservasdoscar' ) ), 404 );
		}
		if ( 'cancelada' === $reserva->estado ) {
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		}

		$inicio = new DateTimeImmutable( $reserva->inicio, rd_timezone() );
		if ( $inicio <= rd_now() ) {
			return new WP_REST_Response( array( 'error' => __( 'Esta reserva ya ha pasado y no se puede cancelar.', 'reservasdoscar' ) ), 409 );
		}

		RD_Data::cancelar_reserva( $reserva->id );
		RD_Mailer::send_cancelled( $reserva->id );

		do_action( 'rd_reserva_cancelada', (int) $reserva->id );

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/* ------------------------------------------------------------- Internos */

	private static function check_nonce( WP_REST_Request $req ) {
		$nonce = $req->get_header( 'x-wp-nonce' );
		if ( ! $nonce ) {
			$nonce = $req->get_param( '_wpnonce' );
		}
		return (bool) wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/** Máximo 8 intentos de reserva por IP y minuto. */
	private static function rate_limited() {
		$ip = rd_client_ip();
		if ( '' === $ip ) {
			return false;
		}

		$key   = 'rd_rl_' . md5( $ip );
		$hits  = (int) get_transient( $key );
		if ( $hits >= 8 ) {
			return true;
		}
		set_transient( $key, $hits + 1, MINUTE_IN_SECONDS );
		return false;
	}
}
