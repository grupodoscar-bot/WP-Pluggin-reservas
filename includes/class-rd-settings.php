<?php
/**
 * Ajustes del negocio.
 *
 * En la app original esto eran columnas de la tabla `empresas`. Aquí, al haber
 * un solo negocio por instalación, vive todo en una única opción de WordPress.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Settings {

	const OPTION = 'rd_settings';

	/** Valores por defecto y, a la vez, esquema de los ajustes. */
	public static function defaults() {
		return array(
			// Identidad.
			'nombre'               => get_bloginfo( 'name' ),
			'email_contacto'       => get_bloginfo( 'admin_email' ),
			'telefono'             => '',
			'moneda'               => 'EUR',
			'descripcion'          => '',
			'direccion'            => '',
			'instagram'            => '',
			'whatsapp'             => '',

			// Marca.
			'plantilla'            => 'bares', // bares | moderno | clasico
			'color_principal'      => '#2b5bd7',
			'logo_id'              => 0,
			'cover_id'             => 0,

			// Qué se muestra en la página pública.
			'mostrar_precio'       => 0,
			'mostrar_horarios'     => 1,
			'mostrar_direccion'    => 1,
			'permitir_cancelacion' => 1,

			// Etiquetas personalizables del selector.
			'pregunta_recurso'     => '',
			'pregunta_servicio'    => '',

			// Reglas de reserva.
			'ventana_dias'         => 30,
			'antelacion_min_min'   => 60,
			'slot_min'             => 15,

			// Datos legales / RGPD.
			'razon_social'         => '',
			'cif'                  => '',
			'web'                  => '',

			// Licencia (Stripe).
			'stripe_sk'            => '',
			'stripe_pk'            => '',
			'stripe_webhook_secret'=> '',
			'precio_licencia'      => 120,
			'licencia_fin'         => '',

			// Mantenimiento.
			'borrar_al_desinstalar' => 0,
		);
	}

	/** Todos los ajustes, con los valores por defecto rellenados. */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/** Un ajuste suelto. */
	public static function get( $key, $fallback = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/** Guarda un subconjunto de ajustes, conservando el resto. */
	public static function update( array $values ) {
		$all = array_merge( self::all(), $values );
		// No guardamos claves que no estén en el esquema.
		$all = array_intersect_key( $all, self::defaults() );
		update_option( self::OPTION, $all );
		return $all;
	}

	public static function install_defaults() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Saneado de todo el formulario de ajustes. Devuelve sólo claves conocidas.
	 */
	public static function sanitize( array $input ) {
		$d   = self::defaults();
		$out = array();

		$texto = array( 'nombre', 'telefono', 'direccion', 'instagram', 'razon_social', 'cif', 'pregunta_recurso', 'pregunta_servicio' );
		foreach ( $texto as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$out[ $k ] = sanitize_text_field( wp_unslash( $input[ $k ] ) );
			}
		}

		if ( isset( $input['descripcion'] ) ) {
			$out['descripcion'] = sanitize_textarea_field( wp_unslash( $input['descripcion'] ) );
			$out['descripcion'] = mb_substr( $out['descripcion'], 0, 500 );
		}
		if ( isset( $input['email_contacto'] ) ) {
			$out['email_contacto'] = sanitize_email( wp_unslash( $input['email_contacto'] ) );
		}
		if ( isset( $input['web'] ) ) {
			$out['web'] = esc_url_raw( wp_unslash( $input['web'] ) );
		}
		if ( isset( $input['whatsapp'] ) ) {
			// Sólo dígitos y el "+" inicial: es lo que admite wa.me.
			$out['whatsapp'] = preg_replace( '/[^\d+]/', '', sanitize_text_field( wp_unslash( $input['whatsapp'] ) ) );
		}
		if ( isset( $input['moneda'] ) ) {
			$out['moneda'] = strtoupper( substr( sanitize_text_field( wp_unslash( $input['moneda'] ) ), 0, 5 ) );
		}
		if ( isset( $input['plantilla'] ) ) {
			$plantilla         = sanitize_key( $input['plantilla'] );
			$out['plantilla']  = in_array( $plantilla, array( 'bares', 'moderno', 'clasico' ), true ) ? $plantilla : $d['plantilla'];
		}
		if ( isset( $input['color_principal'] ) ) {
			$color                  = sanitize_hex_color( wp_unslash( $input['color_principal'] ) );
			$out['color_principal'] = $color ? $color : $d['color_principal'];
		}

		foreach ( array( 'logo_id', 'cover_id' ) as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$out[ $k ] = absint( $input[ $k ] );
			}
		}

		// Casillas: si el formulario se envía, ausencia = desmarcada.
		foreach ( array( 'mostrar_precio', 'mostrar_horarios', 'mostrar_direccion', 'permitir_cancelacion', 'borrar_al_desinstalar' ) as $k ) {
			$out[ $k ] = empty( $input[ $k ] ) ? 0 : 1;
		}

		// Reglas numéricas, con topes sensatos.
		$out['ventana_dias']       = min( 365, max( 1, absint( $input['ventana_dias'] ?? $d['ventana_dias'] ) ) );
		$out['antelacion_min_min'] = min( 10080, max( 0, absint( $input['antelacion_min_min'] ?? $d['antelacion_min_min'] ) ) );
		$out['slot_min']           = min( 240, max( 5, absint( $input['slot_min'] ?? $d['slot_min'] ) ) );
		$out['precio_licencia']    = max( 1, absint( $input['precio_licencia'] ?? $d['precio_licencia'] ) );

		foreach ( array( 'stripe_sk', 'stripe_pk', 'stripe_webhook_secret' ) as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$out[ $k ] = trim( sanitize_text_field( wp_unslash( $input[ $k ] ) ) );
			}
		}

		return $out;
	}

	/** Etiqueta a mostrar para "recurso", según plantilla y personalización. */
	public static function label_recurso() {
		$s = self::all();
		if ( '' !== trim( (string) $s['pregunta_recurso'] ) ) {
			return $s['pregunta_recurso'];
		}
		return 'bares' === $s['plantilla']
			? __( 'Personas/Comensales', 'reservasdoscar' )
			: __( 'Recurso', 'reservasdoscar' );
	}

	/** Etiqueta a mostrar para "servicio". */
	public static function label_servicio() {
		$s = self::all();
		if ( '' !== trim( (string) $s['pregunta_servicio'] ) ) {
			return $s['pregunta_servicio'];
		}
		return 'bares' === $s['plantilla']
			? __( 'Zona', 'reservasdoscar' )
			: __( 'Servicio', 'reservasdoscar' );
	}

	/** URL de una imagen de la mediateca, o '' si no hay. */
	public static function image_url( $key, $size = 'full' ) {
		$id = (int) self::get( $key );
		if ( ! $id ) {
			return '';
		}
		$src = wp_get_attachment_image_src( $id, $size );
		return $src ? $src[0] : '';
	}

	/**
	 * Estado de la licencia: unlimited | active | expiring | expired.
	 * Sin fecha de fin se considera ilimitada (instalación sin licencia activada).
	 */
	public static function license_info() {
		$fin = trim( (string) self::get( 'licencia_fin' ) );
		$out = array(
			'status'    => 'unlimited',
			'days_left' => null,
			'end'       => null,
		);
		if ( '' === $fin ) {
			return $out;
		}

		try {
			$end = new DateTimeImmutable( $fin, rd_timezone() );
		} catch ( Exception $e ) {
			return $out;
		}

		$now        = rd_now();
		$out['end'] = $end;

		if ( $end <= $now ) {
			$out['status']    = 'expired';
			$out['days_left'] = -( (int) $now->diff( $end )->days );
			return $out;
		}

		$days             = (int) $now->diff( $end )->days;
		$out['days_left'] = $days;
		$out['status']    = $days <= 5 ? 'expiring' : 'active';
		return $out;
	}

	/** ¿Se pueden aceptar reservas nuevas? */
	public static function license_blocks_booking() {
		return 'expired' === self::license_info()['status'];
	}
}
