<?php
/**
 * Plugin Name:       Reservas Doscar
 * Plugin URI:        https://reservas.doscar.com
 * Update URI:        https://github.com/grupodoscar-bot/WP-Pluggin-reservas
 * Description:       Sistema de reservas online para restaurantes, peluquerías, clínicas y estudios. Página pública de reserva con tu marca, agenda, clientes, estadísticas y control de disponibilidad.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Grupo Doscar
 * Author URI:        https://reservas.doscar.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reservasdoscar
 * Domain Path:       /languages
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

define( 'RD_VERSION', '1.0.0' );
define( 'RD_FILE', __FILE__ );
define( 'RD_PATH', plugin_dir_path( __FILE__ ) );
define( 'RD_URL', plugin_dir_url( __FILE__ ) );
define( 'RD_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Versión del esquema. Al subirla, RD_DB::maybe_upgrade() vuelve a pasar dbDelta
 * en la siguiente carga del admin.
 */
define( 'RD_DB_VERSION', '1.0.0' );

require_once RD_PATH . 'includes/functions.php';
require_once RD_PATH . 'includes/class-rd-db.php';
require_once RD_PATH . 'includes/class-rd-settings.php';
require_once RD_PATH . 'includes/class-rd-data.php';
require_once RD_PATH . 'includes/class-rd-roles.php';
require_once RD_PATH . 'includes/class-rd-availability.php';
require_once RD_PATH . 'includes/class-rd-geocode.php';
require_once RD_PATH . 'includes/class-rd-mailer.php';
require_once RD_PATH . 'includes/class-rd-stripe.php';
require_once RD_PATH . 'includes/class-rd-rest.php';
require_once RD_PATH . 'includes/class-rd-updater.php';
require_once RD_PATH . 'public/class-rd-public.php';

if ( is_admin() ) {
	require_once RD_PATH . 'admin/class-rd-admin.php';
}

register_activation_hook( __FILE__, array( 'RD_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'RD_DB', 'deactivate' ) );

/**
 * Arranque. Todo cuelga de aquí para que el orden de carga sea explícito.
 */
function rd_bootstrap() {
	load_plugin_textdomain( 'reservasdoscar', false, dirname( RD_BASENAME ) . '/languages' );

	RD_DB::maybe_upgrade();
	RD_Rest::init();
	RD_Updater::init();
	RD_Public::init();

	if ( is_admin() ) {
		RD_Admin::init();
	}
}
add_action( 'plugins_loaded', 'rd_bootstrap' );

/**
 * Enlace directo a los ajustes desde la lista de plugins.
 */
function rd_plugin_action_links( $links ) {
	$url = admin_url( 'admin.php?page=rd-ajustes' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ajustes', 'reservasdoscar' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . RD_BASENAME, 'rd_plugin_action_links' );
