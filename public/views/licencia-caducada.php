<?php
/**
 * La licencia ha caducado: no se aceptan reservas nuevas, pero la ficha del
 * negocio y los datos siguen intactos.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s = RD_Settings::all();
?>
<div class="rd-aviso">
	<h3><?php esc_html_e( 'Reservas online no disponibles', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'En este momento no podemos aceptar reservas por la web.', 'reservasdoscar' ); ?></p>

	<?php if ( ! empty( $s['telefono'] ) ) : ?>
		<p>
			<?php esc_html_e( 'Llámanos y te atendemos:', 'reservasdoscar' ); ?>
			<a class="rd-btn rd-btn-primary" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $s['telefono'] ) ); ?>">
				<?php echo esc_html( $s['telefono'] ); ?>
			</a>
		</p>
	<?php endif; ?>

	<?php if ( current_user_can( RD_Roles::CAP_SETTINGS ) ) : ?>
		<div class="rd-aviso-admin">
			<p><b><?php esc_html_e( 'Sólo lo ves tú, como administrador:', 'reservasdoscar' ); ?></b></p>
			<p><?php esc_html_e( 'La licencia del plugin ha caducado y la página pública ha dejado de aceptar reservas. Tus datos están intactos y se reactiva todo al renovar.', 'reservasdoscar' ); ?></p>
			<p>
				<a class="rd-btn rd-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-licencia' ) ); ?>">
					<?php esc_html_e( 'Renovar licencia', 'reservasdoscar' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>
</div>
