<?php
/**
 * Desinstalación.
 *
 * Por defecto NO se borra nada: si el cliente desinstala y reinstala, sus
 * reservas siguen ahí. El borrado total sólo ocurre si lo pidió expresamente
 * marcando la casilla en Ajustes.
 *
 * @package ReservasDoscar
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$rd_settings = get_option( 'rd_settings', array() );

if ( empty( $rd_settings['borrar_al_desinstalar'] ) ) {
	return;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-rd-db.php';

RD_DB::drop_all();

delete_option( 'rd_settings' );
delete_option( 'rd_db_version' );
delete_option( 'rd_page_id' );

// Roles propios del plugin.
foreach ( array( 'rd_gestor', 'rd_recepcionista', 'rd_profesional' ) as $rd_rol ) {
	remove_role( $rd_rol );
}

// Capacidades añadidas al administrador.
$rd_admin = get_role( 'administrator' );
if ( $rd_admin ) {
	foreach ( array( 'rd_manage_settings', 'rd_manage_catalog', 'rd_manage_bookings', 'rd_view_clients', 'rd_view_stats', 'rd_own_agenda_only' ) as $rd_cap ) {
		$rd_admin->remove_cap( $rd_cap );
	}
}

// Caché de geocodificación y límites de ritmo.
global $wpdb;
$wpdb->query( // phpcs:ignore WordPress.DB
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '_transient_rd_geo_%'
	    OR option_name LIKE '_transient_timeout_rd_geo_%'
	    OR option_name LIKE '_transient_rd_stripe_%'
	    OR option_name LIKE '_transient_timeout_rd_stripe_%'"
);
