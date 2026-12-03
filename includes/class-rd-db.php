<?php
/**
 * Esquema de base de datos y ciclo de vida del plugin.
 *
 * A diferencia de la app original (multi-empresa), aquí cada instalación de
 * WordPress es un solo negocio: no existe la tabla `empresas` ni la columna
 * `empresa_id`. Los datos del negocio viven en una opción de WordPress
 * (ver RD_Settings) y los usuarios del panel son usuarios de WordPress.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_DB {

	/** Nombre completo de una tabla del plugin. */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'rd_' . $name;
	}

	/**
	 * Alta del plugin: tablas, roles, página pública y valores por defecto.
	 */
	public static function activate() {
		self::create_tables();
		RD_Settings::install_defaults();
		RD_Roles::install();
		self::create_booking_page();
		update_option( 'rd_db_version', RD_DB_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Re-aplica el esquema cuando cambia RD_DB_VERSION (altas de columnas, etc.).
	 * dbDelta es idempotente, así que es seguro llamarlo de más.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'rd_db_version' ) === RD_DB_VERSION ) {
			return;
		}
		self::create_tables();
		RD_Roles::install();
		update_option( 'rd_db_version', RD_DB_VERSION );
	}

	/**
	 * dbDelta es quisquilloso: dos espacios tras PRIMARY KEY, tipos en
	 * minúscula, una definición por línea y sin backticks en el nombre.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix . 'rd_';

		$sql = array();

		// Recursos: mesas, sillones, salas, profesionales.
		$sql[] = "CREATE TABLE {$p}recursos (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(150) NOT NULL,
			capacidad smallint(5) unsigned NOT NULL DEFAULT 1,
			orden int(11) NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			foto_id bigint(20) unsigned DEFAULT NULL,
			creado datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_activo (activo)
		) $charset;";

		// Servicios (en plantilla de bares se presentan como "zonas").
		$sql[] = "CREATE TABLE {$p}servicios (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(150) NOT NULL,
			descripcion text DEFAULT NULL,
			duracion_min smallint(5) unsigned NOT NULL DEFAULT 30,
			precio decimal(10,2) DEFAULT NULL,
			color varchar(9) NOT NULL DEFAULT '#2b5bd7',
			orden int(11) NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			foto_id bigint(20) unsigned DEFAULT NULL,
			creado datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_activo (activo)
		) $charset;";

		// Qué recursos admite cada servicio.
		$sql[] = "CREATE TABLE {$p}servicio_recurso (
			servicio_id bigint(20) unsigned NOT NULL,
			recurso_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (servicio_id,recurso_id),
			KEY idx_recurso (recurso_id)
		) $charset;";

		// Horarios semanales. recurso_id NULL = horario general del negocio.
		$sql[] = "CREATE TABLE {$p}horarios (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			recurso_id bigint(20) unsigned DEFAULT NULL,
			dia_semana tinyint(1) unsigned NOT NULL,
			hora_inicio time NOT NULL,
			hora_fin time NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_dia (dia_semana),
			KEY idx_recurso (recurso_id)
		) $charset;";

		// Cierres puntuales. recurso_id NULL = cierre de todo el negocio.
		$sql[] = "CREATE TABLE {$p}cierres (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			recurso_id bigint(20) unsigned DEFAULT NULL,
			motivo varchar(200) DEFAULT NULL,
			fecha_inicio datetime NOT NULL,
			fecha_fin datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_rango (fecha_inicio,fecha_fin)
		) $charset;";

		// Reservas.
		$sql[] = "CREATE TABLE {$p}reservas (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			recurso_id bigint(20) unsigned NOT NULL,
			servicio_id bigint(20) unsigned NOT NULL,
			cliente_nombre varchar(150) NOT NULL,
			cliente_email varchar(190) NOT NULL,
			cliente_telefono varchar(40) DEFAULT NULL,
			cliente_notas text DEFAULT NULL,
			inicio datetime NOT NULL,
			fin datetime NOT NULL,
			estado varchar(20) NOT NULL DEFAULT 'confirmada',
			token_gestion varchar(64) NOT NULL,
			locale varchar(5) NOT NULL DEFAULT 'es',
			precio decimal(10,2) DEFAULT NULL,
			campos_extra longtext DEFAULT NULL,
			creado datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_token (token_gestion),
			KEY idx_rango (inicio,fin),
			KEY idx_recurso (recurso_id),
			KEY idx_estado (estado),
			KEY idx_email (cliente_email)
		) $charset;";

		// Campos personalizados del formulario público.
		$sql[] = "CREATE TABLE {$p}campos (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			etiqueta varchar(150) NOT NULL,
			tipo varchar(20) NOT NULL DEFAULT 'text',
			opciones text DEFAULT NULL,
			requerido tinyint(1) NOT NULL DEFAULT 0,
			orden int(11) NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id)
		) $charset;";

		// Registro de consentimientos RGPD.
		$sql[] = "CREATE TABLE {$p}consentimientos (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reserva_id bigint(20) unsigned DEFAULT NULL,
			email varchar(190) DEFAULT NULL,
			ip varchar(45) DEFAULT NULL,
			user_agent varchar(255) DEFAULT NULL,
			texto text DEFAULT NULL,
			creado datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_reserva (reserva_id)
		) $charset;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}
	}

	/**
	 * Crea la página pública con el shortcode si no existe ya.
	 * Guardamos el ID para poder enlazarla desde el admin.
	 */
	private static function create_booking_page() {
		$existing = (int) get_option( 'rd_page_id' );
		if ( $existing && get_post_status( $existing ) === 'publish' ) {
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Reservar', 'reservasdoscar' ),
				'post_name'    => 'reservar',
				'post_content' => '<!-- wp:shortcode -->[reservasdoscar]<!-- /wp:shortcode -->',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'rd_page_id', (int) $page_id );
		}
	}

	/**
	 * Borrado total. Lo llama uninstall.php sólo si el usuario marcó la casilla
	 * "borrar datos al desinstalar" en Ajustes.
	 */
	public static function drop_all() {
		global $wpdb;
		$tables = array( 'consentimientos', 'campos', 'reservas', 'cierres', 'horarios', 'servicio_recurso', 'servicios', 'recursos' );
		foreach ( $tables as $t ) {
			$name = self::table( $t );
			$wpdb->query( "DROP TABLE IF EXISTS $name" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
}
