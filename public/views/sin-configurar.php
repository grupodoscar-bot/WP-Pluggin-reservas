<?php
/**
 * Se muestra cuando aún no hay servicios o recursos dados de alta: sin ellos
 * no hay nada que reservar.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="rd-aviso">
	<h3><?php esc_html_e( 'Reservas todavía no disponibles', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'Estamos terminando de configurar el sistema de reservas. Vuelve en un rato.', 'reservasdoscar' ); ?></p>

	<?php if ( current_user_can( RD_Roles::CAP_CATALOG ) ) : ?>
		<div class="rd-aviso-admin">
			<p><b><?php esc_html_e( 'Sólo lo ves tú, como administrador:', 'reservasdoscar' ); ?></b></p>
			<p><?php esc_html_e( 'Faltan datos para que la página funcione. Necesitas al menos un recurso, un servicio que lo admita y un horario semanal.', 'reservasdoscar' ); ?></p>
			<p>
				<a class="rd-btn rd-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-recursos' ) ); ?>">
					<?php esc_html_e( 'Configurar ahora', 'reservasdoscar' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>
</div>
