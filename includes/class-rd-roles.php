<?php
/**
 * Roles y capacidades.
 *
 * La app original tenía su propia tabla `admins` con tres roles. Aquí se
 * traducen a roles de WordPress, de modo que el cliente gestiona el equipo
 * desde Usuarios como en cualquier otro sitio WordPress.
 *
 *   admin         -> administrator (o rd_gestor)
 *   recepcionista -> rd_recepcionista
 *   profesional   -> rd_profesional  (+ meta rd_recurso_id)
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Roles {

	const CAP_SETTINGS     = 'rd_manage_settings';   // Ajustes, licencia, equipo.
	const CAP_CATALOG      = 'rd_manage_catalog';    // Recursos, servicios, horarios, cierres, campos.
	const CAP_RESERVATIONS = 'rd_manage_bookings';   // Agenda y reservas.
	const CAP_CLIENTS      = 'rd_view_clients';      // Clientes.
	const CAP_STATS        = 'rd_view_stats';        // Estadísticas.
	const CAP_OWN_ONLY     = 'rd_own_agenda_only';   // Marca de "sólo lo mío".

	/** Capacidades por rol. */
	public static function matrix() {
		return array(
			'rd_gestor'        => array(
				'name' => __( 'Reservas · Gestor', 'reservasdoscar' ),
				'caps' => array( self::CAP_SETTINGS, self::CAP_CATALOG, self::CAP_RESERVATIONS, self::CAP_CLIENTS, self::CAP_STATS ),
			),
			'rd_recepcionista' => array(
				'name' => __( 'Reservas · Recepcionista', 'reservasdoscar' ),
				'caps' => array( self::CAP_RESERVATIONS, self::CAP_CLIENTS, self::CAP_STATS ),
			),
			'rd_profesional'   => array(
				'name' => __( 'Reservas · Profesional', 'reservasdoscar' ),
				'caps' => array( self::CAP_RESERVATIONS, self::CAP_OWN_ONLY ),
			),
		);
	}

	/** Crea los roles y da todas las capacidades al administrador del sitio. */
	public static function install() {
		foreach ( self::matrix() as $slug => $def ) {
			$caps = array( 'read' => true );
			foreach ( $def['caps'] as $cap ) {
				$caps[ $cap ] = true;
			}
			// add_role no actualiza uno existente, así que lo refrescamos a mano.
			remove_role( $slug );
			add_role( $slug, $def['name'], $caps );
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::all_caps() as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	public static function all_caps() {
		return array( self::CAP_SETTINGS, self::CAP_CATALOG, self::CAP_RESERVATIONS, self::CAP_CLIENTS, self::CAP_STATS, self::CAP_OWN_ONLY );
	}

	/**
	 * Recurso asignado al usuario actual, si es un "profesional".
	 * Devuelve 0 cuando el usuario ve toda la agenda.
	 */
	public static function current_recurso_id() {
		if ( ! current_user_can( self::CAP_OWN_ONLY ) ) {
			return 0;
		}
		return (int) get_user_meta( get_current_user_id(), 'rd_recurso_id', true );
	}

	/** ¿El usuario actual está limitado a su propio recurso? */
	public static function is_limited() {
		return current_user_can( self::CAP_OWN_ONLY ) && ! current_user_can( self::CAP_SETTINGS );
	}

	/**
	 * Campo "recurso asignado" en el perfil de usuario, para los profesionales.
	 */
	public static function render_user_field( $user ) {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}
		$recursos = RD_Data::recursos( false );
		$actual   = (int) get_user_meta( $user->ID, 'rd_recurso_id', true );
		?>
		<h2><?php esc_html_e( 'Reservas Doscar', 'reservasdoscar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="rd_recurso_id"><?php esc_html_e( 'Recurso asignado', 'reservasdoscar' ); ?></label></th>
				<td>
					<select name="rd_recurso_id" id="rd_recurso_id">
						<option value="0"><?php esc_html_e( '— Ninguno (ve toda la agenda) —', 'reservasdoscar' ); ?></option>
						<?php foreach ( $recursos as $r ) : ?>
							<option value="<?php echo (int) $r->id; ?>" <?php selected( $actual, (int) $r->id ); ?>>
								<?php echo esc_html( $r->nombre ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php esc_html_e( 'Sólo se aplica al rol "Reservas · Profesional": ese usuario verá únicamente la agenda y las reservas de este recurso.', 'reservasdoscar' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function save_user_field( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		if ( ! isset( $_POST['rd_recurso_id'] ) ) {
			return;
		}
		check_admin_referer( 'update-user_' . $user_id );
		update_user_meta( $user_id, 'rd_recurso_id', absint( $_POST['rd_recurso_id'] ) );
	}
}

add_action( 'show_user_profile', array( 'RD_Roles', 'render_user_field' ) );
add_action( 'edit_user_profile', array( 'RD_Roles', 'render_user_field' ) );
add_action( 'personal_options_update', array( 'RD_Roles', 'save_user_field' ) );
add_action( 'edit_user_profile_update', array( 'RD_Roles', 'save_user_field' ) );
