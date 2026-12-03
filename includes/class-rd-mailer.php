<?php
/**
 * Emails transaccionales.
 *
 * La app original traía su propio cliente SMTP. Aquí usamos wp_mail(), que es
 * lo correcto en WordPress: respeta el plugin SMTP que tenga instalado el
 * cliente y no duplica configuración.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Mailer {

	/** Confirmación al cliente + aviso al negocio. */
	public static function send_new_booking( $reserva_id ) {
		$reserva = RD_Data::reserva( $reserva_id );
		if ( ! $reserva ) {
			return false;
		}

		$enviado = self::to_client( $reserva );
		self::to_business( $reserva );
		return $enviado;
	}

	/** Aviso de cancelación al cliente y al negocio. */
	public static function send_cancelled( $reserva_id ) {
		$reserva = RD_Data::reserva( $reserva_id );
		if ( ! $reserva ) {
			return false;
		}

		$s       = RD_Settings::all();
		$asunto  = sprintf(
			/* translators: %s: nombre del negocio. */
			__( 'Reserva cancelada · %s', 'reservasdoscar' ),
			$s['nombre']
		);
		$cuerpo  = '<p>' . sprintf(
			/* translators: %s: nombre del cliente. */
			esc_html__( 'Hola %s, tu reserva ha sido cancelada.', 'reservasdoscar' ),
			esc_html( $reserva->cliente_nombre )
		) . '</p>';
		$cuerpo .= self::booking_table( $reserva );
		$cuerpo .= '<p>' . esc_html__( 'Si ha sido un error, puedes volver a reservar cuando quieras.', 'reservasdoscar' ) . '</p>';

		$ok = self::send( $reserva->cliente_email, $asunto, self::wrap( $asunto, $cuerpo ) );

		if ( ! empty( $s['email_contacto'] ) ) {
			self::send(
				$s['email_contacto'],
				sprintf(
					/* translators: %s: nombre del cliente. */
					__( 'Cancelación: %s', 'reservasdoscar' ),
					$reserva->cliente_nombre
				),
				self::wrap( __( 'Reserva cancelada', 'reservasdoscar' ), self::booking_table( $reserva ) )
			);
		}

		return $ok;
	}

	/** Aviso de cambio de fecha/hora tras reagendar. */
	public static function send_rescheduled( $reserva_id, $antes ) {
		$reserva = RD_Data::reserva( $reserva_id );
		if ( ! $reserva ) {
			return false;
		}

		$s      = RD_Settings::all();
		$asunto = sprintf(
			/* translators: %s: nombre del negocio. */
			__( 'Tu reserva ha cambiado de hora · %s', 'reservasdoscar' ),
			$s['nombre']
		);

		$cuerpo  = '<p>' . sprintf(
			/* translators: %s: nombre del cliente. */
			esc_html__( 'Hola %s, hemos movido tu reserva.', 'reservasdoscar' ),
			esc_html( $reserva->cliente_nombre )
		) . '</p>';
		$cuerpo .= '<p style="color:#6b7787"><s>' . esc_html( $antes ) . '</s></p>';
		$cuerpo .= self::booking_table( $reserva );

		return self::send( $reserva->cliente_email, $asunto, self::wrap( $asunto, $cuerpo ) );
	}

	/* ------------------------------------------------------------- Internos */

	private static function to_client( $reserva ) {
		$s      = RD_Settings::all();
		$asunto = sprintf(
			/* translators: %s: nombre del negocio. */
			__( 'Reserva confirmada · %s', 'reservasdoscar' ),
			$s['nombre']
		);

		$cuerpo  = '<p>' . sprintf(
			/* translators: %s: nombre del cliente. */
			esc_html__( '¡Hola %s! Tu reserva está confirmada.', 'reservasdoscar' ),
			esc_html( $reserva->cliente_nombre )
		) . '</p>';
		$cuerpo .= self::booking_table( $reserva );

		if ( ! empty( $s['permitir_cancelacion'] ) ) {
			$url     = rd_manage_url( $reserva->token_gestion );
			$cuerpo .= '<p style="margin:24px 0"><a href="' . esc_url( $url ) . '" style="background:' . esc_attr( $s['color_principal'] ) . ';color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;display:inline-block">'
				. esc_html__( 'Ver o cancelar mi reserva', 'reservasdoscar' ) . '</a></p>';
			$cuerpo .= '<p style="font-size:12px;color:#6b7787">' . esc_html__( 'Guarda este email: el enlace es tu acceso a la reserva.', 'reservasdoscar' ) . '</p>';
		}

		return self::send( $reserva->cliente_email, $asunto, self::wrap( $asunto, $cuerpo ) );
	}

	private static function to_business( $reserva ) {
		$s = RD_Settings::all();
		if ( empty( $s['email_contacto'] ) ) {
			return false;
		}

		$asunto = sprintf(
			/* translators: 1: nombre del cliente, 2: fecha y hora. */
			__( 'Nueva reserva: %1$s · %2$s', 'reservasdoscar' ),
			$reserva->cliente_nombre,
			self::fecha_humana( $reserva->inicio )
		);

		$cuerpo  = self::booking_table( $reserva, true );
		$cuerpo .= '<p><a href="' . esc_url( admin_url( 'admin.php?page=rd-agenda' ) ) . '">' . esc_html__( 'Abrir la agenda', 'reservasdoscar' ) . '</a></p>';

		return self::send( $s['email_contacto'], $asunto, self::wrap( __( 'Nueva reserva', 'reservasdoscar' ), $cuerpo ) );
	}

	/** Tabla con los datos de la reserva. */
	private static function booking_table( $reserva, $incluir_cliente = false ) {
		$s    = RD_Settings::all();
		$filas = array(
			__( 'Fecha', 'reservasdoscar' )   => self::fecha_humana( $reserva->inicio ),
			__( 'Hora', 'reservasdoscar' )    => mysql2date( 'H:i', $reserva->inicio ) . ' - ' . mysql2date( 'H:i', $reserva->fin ),
			RD_Settings::label_servicio()     => $reserva->servicio_nombre,
			RD_Settings::label_recurso()      => $reserva->recurso_nombre,
		);

		if ( ! empty( $s['mostrar_precio'] ) && null !== $reserva->precio ) {
			$filas[ __( 'Precio', 'reservasdoscar' ) ] = rd_money( $reserva->precio );
		}

		if ( $incluir_cliente ) {
			$filas[ __( 'Cliente', 'reservasdoscar' ) ]  = $reserva->cliente_nombre;
			$filas[ __( 'Email', 'reservasdoscar' ) ]    = $reserva->cliente_email;
			$filas[ __( 'Teléfono', 'reservasdoscar' ) ] = $reserva->cliente_telefono ? $reserva->cliente_telefono : '—';
			if ( $reserva->cliente_notas ) {
				$filas[ __( 'Notas', 'reservasdoscar' ) ] = $reserva->cliente_notas;
			}
			$extra = $reserva->campos_extra ? json_decode( $reserva->campos_extra, true ) : array();
			if ( is_array( $extra ) ) {
				foreach ( $extra as $k => $v ) {
					$filas[ $k ] = is_array( $v ) ? implode( ', ', $v ) : $v;
				}
			}
		}

		$html = '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:16px 0">';
		foreach ( $filas as $label => $valor ) {
			$html .= '<tr>'
				. '<td style="padding:10px 0;border-bottom:1px solid #e5e8ef;color:#6b7787;font-size:14px">' . esc_html( $label ) . '</td>'
				. '<td style="padding:10px 0;border-bottom:1px solid #e5e8ef;text-align:right;font-weight:600;font-size:14px">' . esc_html( $valor ) . '</td>'
				. '</tr>';
		}
		return $html . '</table>';
	}

	/** "martes, 30 de septiembre de 2026" con el idioma del sitio. */
	private static function fecha_humana( $mysql_datetime ) {
		return mysql2date( get_option( 'date_format' ), $mysql_datetime );
	}

	/** Plantilla HTML común. */
	private static function wrap( $titulo, $contenido ) {
		$s    = RD_Settings::all();
		$logo = RD_Settings::image_url( 'logo_id', 'thumbnail' );

		$html  = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>';
		$html .= '<body style="margin:0;padding:24px;background:#f5f6fa;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#0b1220">';
		$html .= '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:32px;box-shadow:0 1px 3px rgba(11,18,32,.08)">';

		if ( $logo ) {
			$html .= '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $s['nombre'] ) . '" style="max-height:56px;margin-bottom:16px">';
		}

		$html .= '<h1 style="margin:0 0 4px;font-size:20px">' . esc_html( $titulo ) . '</h1>';
		$html .= '<p style="margin:0 0 20px;color:#6b7787;font-size:14px">' . esc_html( $s['nombre'] ) . '</p>';
		$html .= $contenido;

		$html .= '<hr style="border:none;border-top:1px solid #e5e8ef;margin:24px 0">';
		$html .= '<p style="font-size:12px;color:#93a0b3;margin:0">' . esc_html( $s['nombre'] );
		if ( ! empty( $s['telefono'] ) ) {
			$html .= ' · ' . esc_html( $s['telefono'] );
		}
		if ( ! empty( $s['direccion'] ) ) {
			$html .= '<br>' . esc_html( $s['direccion'] );
		}
		$html .= '</p></div></body></html>';

		return $html;
	}

	private static function send( $to, $asunto, $html ) {
		if ( ! is_email( $to ) ) {
			return false;
		}

		$s       = RD_Settings::all();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		if ( is_email( $s['email_contacto'] ) ) {
			$headers[] = sprintf( 'Reply-To: %s <%s>', $s['nombre'], $s['email_contacto'] );
		}

		return wp_mail( $to, $asunto, $html, $headers );
	}
}
