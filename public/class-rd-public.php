<?php
/**
 * Parte pública: shortcode, bloque, assets y enrutado de las vistas.
 *
 * Shortcodes:
 *   [reservasdoscar]                  → ficha del negocio + reserva (según plantilla)
 *   [reservasdoscar vista="reservar"] → sólo el formulario de reserva
 *   [reservasdoscar vista="ficha"]    → sólo la ficha (contacto, horarios, mapa)
 *   [reservasdoscar_privacidad]       → política de privacidad generada
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Public {

	public static function init() {
		add_shortcode( 'reservasdoscar', array( __CLASS__, 'render' ) );
		add_shortcode( 'reservasdoscar_privacidad', array( __CLASS__, 'render_privacidad' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/** Registramos sin encolar: sólo se carga en páginas con el shortcode. */
	public static function register_assets() {
		wp_register_style( 'reservasdoscar', RD_URL . 'public/css/reservasdoscar.css', array(), RD_VERSION );
		wp_register_script( 'reservasdoscar', RD_URL . 'public/js/reservasdoscar.js', array(), RD_VERSION, true );
	}

	/** Bloque de Gutenberg que envuelve el shortcode. */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			'reservasdoscar/reservas',
			array(
				'api_version'     => 2,
				'title'           => __( 'Reservas Doscar', 'reservasdoscar' ),
				'category'        => 'widgets',
				'icon'            => 'calendar-alt',
				'description'     => __( 'Formulario de reserva online con tu marca.', 'reservasdoscar' ),
				'attributes'      => array(
					'vista' => array(
						'type'    => 'string',
						'default' => 'completa',
					),
				),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	public static function render_block( $attrs ) {
		return self::render( array( 'vista' => $attrs['vista'] ?? 'completa' ) );
	}

	/**
	 * Punto de entrada del shortcode.
	 */
	public static function render( $atts = array() ) {
		$atts = shortcode_atts( array( 'vista' => 'completa' ), $atts, 'reservasdoscar' );

		wp_enqueue_style( 'reservasdoscar' );
		wp_enqueue_script( 'reservasdoscar' );

		$s = RD_Settings::all();

		// Color de marca como variable CSS, sin tocar la hoja de estilos.
		wp_add_inline_style(
			'reservasdoscar',
			'.rd-app{--rd-accent:' . esc_attr( $s['color_principal'] ) . ';}'
		);

		wp_localize_script(
			'reservasdoscar',
			'RD_CFG',
			array(
				'rest'      => esc_url_raw( rest_url( RD_Rest::NS ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'meses'     => self::meses(),
				'dias'      => array_values( rd_dias_semana( true ) ),
				'diasLargo' => array_values( rd_dias_semana() ),
				// Para el paso 2 del asistente hace falta la lista de recursos.
				'recursos'  => array_map(
					function ( $r ) {
						return array(
							'id'     => (int) $r->id,
							'nombre' => $r->nombre,
						);
					},
					RD_Data::recursos()
				),
				'i18n'      => array(
					'sinHoras'        => __( 'Sin horas disponibles', 'reservasdoscar' ),
					'seleccione'      => __( 'Seleccione', 'reservasdoscar' ),
					'sinDisponib'     => __( 'Sin disponibilidad para ese día. Prueba otro día u otra opción.', 'reservasdoscar' ),
					'eligeDia'        => __( 'Elige primero un día en el calendario.', 'reservasdoscar' ),
					'errorRed'        => __( 'Error de conexión. Inténtalo de nuevo.', 'reservasdoscar' ),
					'enviando'        => __( 'Enviando…', 'reservasdoscar' ),
					'reservar'        => __( 'Reservar', 'reservasdoscar' ),
					'cualquiera'      => __( 'Cualquiera', 'reservasdoscar' ),
					'sinZonas'        => sprintf(
						/* translators: %s: etiqueta del servicio (p. ej. "zona"). */
						__( 'No hay ninguna %s disponible para esa opción. Prueba con otra.', 'reservasdoscar' ),
						mb_strtolower( RD_Settings::label_servicio() )
					),
					'zonaNoAdmite'    => sprintf(
						/* translators: %s: etiqueta del servicio (p. ej. "zona"). */
						__( 'Esa %s no admite esa opción. Elige otra.', 'reservasdoscar' ),
						mb_strtolower( RD_Settings::label_servicio() )
					),
					'confirmarCancel' => __( '¿Seguro que quieres cancelar tu reserva? No se puede deshacer.', 'reservasdoscar' ),
				),
			)
		);

		// Pantalla de gestión de una reserva concreta (enlace del email).
		if ( isset( $_GET['rd_reserva'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$token = sanitize_text_field( wp_unslash( $_GET['rd_reserva'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return self::view( 'reserva-ver', array( 'token' => $token ) );
		}

		$servicios = RD_Data::servicios();
		$recursos  = RD_Data::recursos();

		if ( ! $servicios || ! $recursos ) {
			return self::view( 'sin-configurar' );
		}

		$datos = array(
			'settings'             => $s,
			'servicios'            => $servicios,
			'recursos'             => $recursos,
			'recursos_por_servicio'=> RD_Data::recursos_por_servicio(),
			'campos'               => RD_Data::campos(),
			'vista'                => $atts['vista'],
		);

		ob_start();
		echo '<div class="rd-app rd-plantilla-' . esc_attr( $s['plantilla'] ) . '">';

		if ( RD_Settings::license_blocks_booking() ) {
			echo self::view( 'licencia-caducada' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
			return ob_get_clean();
		}

		if ( 'reservar' !== $atts['vista'] ) {
			echo self::view( 'ficha', $datos ); // phpcs:ignore WordPress.Security.EscapeOutput
		}

		if ( 'ficha' !== $atts['vista'] ) {
			$plantilla = 'bares' === $s['plantilla'] ? 'reservar-bares' : 'reservar-pasos';
			echo self::view( $plantilla, $datos ); // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>';
		return ob_get_clean();
	}

	/** Política de privacidad generada con los datos legales del negocio. */
	public static function render_privacidad() {
		wp_enqueue_style( 'reservasdoscar' );
		return '<div class="rd-app">' . self::view( 'privacidad', array( 'settings' => RD_Settings::all() ) ) . '</div>';
	}

	/**
	 * Carga una vista de public/views/ y devuelve su salida.
	 */
	public static function view( $nombre, array $datos = array() ) {
		$archivo = RD_PATH . 'public/views/' . $nombre . '.php';
		if ( ! file_exists( $archivo ) ) {
			return '';
		}
		// Las vistas usan estas variables directamente.
		extract( $datos, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		ob_start();
		include $archivo;
		return ob_get_clean();
	}

	/** Nombres de mes traducidos, para el calendario en JS. */
	private static function meses() {
		global $wp_locale;
		$out = array();
		for ( $m = 1; $m <= 12; $m++ ) {
			$out[] = $wp_locale ? $wp_locale->get_month( $m ) : gmdate( 'F', mktime( 0, 0, 0, $m, 1 ) );
		}
		return $out;
	}
}
