<?php
/**
 * Licencia anual con Stripe Checkout.
 *
 * El negocio paga su licencia desde el propio panel. Al confirmarse el pago,
 * el webhook extiende `licencia_fin` 365 días de forma idempotente (no se
 * aplica dos veces la misma sesión de pago).
 *
 * Mientras la licencia esté caducada, la página pública deja de aceptar
 * reservas nuevas, pero los datos y el panel siguen accesibles.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Stripe {

	const API = 'https://api.stripe.com/v1/';

	/** ¿Están puestas las claves? */
	public static function configured() {
		$s = RD_Settings::all();
		return '' !== trim( (string) $s['stripe_sk'] );
	}

	/**
	 * Crea una sesión de Checkout y devuelve su URL, o un WP_Error.
	 */
	public static function create_checkout( $success_url, $cancel_url ) {
		$s = RD_Settings::all();

		if ( ! self::configured() ) {
			return new WP_Error( 'rd_stripe', __( 'Falta configurar la clave secreta de Stripe.', 'reservasdoscar' ) );
		}

		$importe = max( 100, (int) round( (float) $s['precio_licencia'] * 100 ) );

		$body = array(
			'mode'                                 => 'payment',
			'success_url'                          => $success_url,
			'cancel_url'                           => $cancel_url,
			'client_reference_id'                  => 'rd-' . get_current_blog_id(),
			'metadata[site]'                       => home_url( '/' ),
			'line_items[0][quantity]'              => 1,
			'line_items[0][price_data][currency]'  => strtolower( $s['moneda'] ),
			'line_items[0][price_data][unit_amount]' => $importe,
			'line_items[0][price_data][product_data][name]' => sprintf(
				/* translators: %s: nombre del negocio. */
				__( 'Licencia anual Reservas Doscar · %s', 'reservasdoscar' ),
				$s['nombre']
			),
		);

		if ( is_email( $s['email_contacto'] ) ) {
			$body['customer_email'] = $s['email_contacto'];
		}

		$res = wp_remote_post(
			self::API . 'checkout/sessions',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $s['stripe_sk'],
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			$msg = $data['error']['message'] ?? __( 'Stripe rechazó la petición.', 'reservasdoscar' );
			return new WP_Error( 'rd_stripe', $msg );
		}

		if ( empty( $data['url'] ) ) {
			return new WP_Error( 'rd_stripe', __( 'Stripe no devolvió una URL de pago.', 'reservasdoscar' ) );
		}

		return $data['url'];
	}

	/**
	 * Procesa el webhook `checkout.session.completed`.
	 * Ruta: /wp-json/reservasdoscar/v1/stripe-webhook
	 */
	public static function handle_webhook( WP_REST_Request $request ) {
		$s      = RD_Settings::all();
		$secret = trim( (string) $s['stripe_webhook_secret'] );

		if ( '' === $secret ) {
			return new WP_REST_Response( 'webhook secret not configured', 500 );
		}

		$payload = $request->get_body();
		$sig     = $request->get_header( 'stripe-signature' );

		if ( ! self::verify_signature( $payload, (string) $sig, $secret ) ) {
			return new WP_REST_Response( 'invalid signature', 400 );
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) ) {
			return new WP_REST_Response( 'bad payload', 400 );
		}

		if ( 'checkout.session.completed' !== ( $event['type'] ?? '' ) ) {
			return new WP_REST_Response( 'ignored', 200 );
		}

		$session    = $event['data']['object'] ?? array();
		$session_id = (string) ( $session['id'] ?? '' );
		$pagado     = 'paid' === ( $session['payment_status'] ?? '' );

		if ( ! $pagado || '' === $session_id ) {
			return new WP_REST_Response( 'not paid', 200 );
		}

		// Idempotencia: la misma sesión no extiende la licencia dos veces.
		$marca = 'rd_stripe_' . md5( $session_id );
		if ( get_transient( $marca ) ) {
			return new WP_REST_Response( 'already processed', 200 );
		}
		set_transient( $marca, 1, YEAR_IN_SECONDS );

		self::extend_license( 365 );

		return new WP_REST_Response( 'ok', 200 );
	}

	/**
	 * Suma días a la licencia. Si ya había una vigente, se encadena desde su
	 * fecha de fin; si estaba caducada, desde hoy.
	 */
	public static function extend_license( $dias = 365 ) {
		$info  = RD_Settings::license_info();
		$desde = ( 'expired' !== $info['status'] && $info['end'] ) ? $info['end'] : rd_now();
		$nueva = $desde->modify( '+' . (int) $dias . ' days' );

		RD_Settings::update( array( 'licencia_fin' => $nueva->format( 'Y-m-d H:i:s' ) ) );
		return $nueva;
	}

	/**
	 * Verifica la cabecera Stripe-Signature (esquema v1, HMAC-SHA256).
	 * Se rechazan los eventos con más de 5 minutos para evitar reenvíos.
	 */
	private static function verify_signature( $payload, $header, $secret ) {
		$timestamp = '';
		$firmas    = array();

		foreach ( explode( ',', $header ) as $parte ) {
			$kv = explode( '=', trim( $parte ), 2 );
			if ( 2 !== count( $kv ) ) {
				continue;
			}
			if ( 't' === $kv[0] ) {
				$timestamp = $kv[1];
			} elseif ( 'v1' === $kv[0] ) {
				$firmas[] = $kv[1];
			}
		}

		if ( '' === $timestamp || ! $firmas ) {
			return false;
		}
		if ( abs( time() - (int) $timestamp ) > 5 * MINUTE_IN_SECONDS ) {
			return false;
		}

		$esperada = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
		foreach ( $firmas as $firma ) {
			if ( hash_equals( $esperada, $firma ) ) {
				return true;
			}
		}
		return false;
	}
}
