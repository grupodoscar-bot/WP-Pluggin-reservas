<?php
/**
 * Cierres puntuales: vacaciones, festivos o una tarde suelta.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$cierres  = RD_Data::cierres();
$recursos = RD_Data::recursos( false );
$manana   = rd_now()->modify( '+1 day' );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Cierres', 'reservasdoscar' ); ?></h1>
	<p class="rd-subtitle"><?php esc_html_e( 'Días u horas en los que no se puede reservar, por encima del horario semanal.', 'reservasdoscar' ); ?></p>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php esc_html_e( 'Añadir cierre', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_cierre">
				<?php wp_nonce_field( 'rd_guardar_cierre' ); ?>

				<p>
					<label><?php esc_html_e( 'Motivo', 'reservasdoscar' ); ?><br>
						<input type="text" name="motivo" class="regular-text" maxlength="200"
							placeholder="<?php esc_attr_e( 'Vacaciones, festivo, formación…', 'reservasdoscar' ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Desde', 'reservasdoscar' ); ?><br>
						<input type="datetime-local" name="fecha_inicio" required
							value="<?php echo esc_attr( $manana->format( 'Y-m-d' ) . 'T00:00' ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Hasta', 'reservasdoscar' ); ?><br>
						<input type="datetime-local" name="fecha_fin" required
							value="<?php echo esc_attr( $manana->format( 'Y-m-d' ) . 'T23:59' ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Afecta a', 'reservasdoscar' ); ?><br>
						<select name="recurso_id">
							<option value="0"><?php esc_html_e( 'Todo el negocio', 'reservasdoscar' ); ?></option>
							<?php foreach ( $recursos as $r ) : ?>
								<option value="<?php echo (int) $r->id; ?>"><?php echo esc_html( $r->nombre ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>

				<p class="description">
					<?php esc_html_e( 'Para cerrar un día entero, pon de 00:00 a 23:59 de ese mismo día.', 'reservasdoscar' ); ?>
				</p>

				<p class="submit">
					<button class="button button-primary"><?php esc_html_e( 'Añadir', 'reservasdoscar' ); ?></button>
				</p>
			</form>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Cierres programados', 'reservasdoscar' ); ?></h2>

			<?php if ( ! $cierres ) : ?>
				<p class="rd-muted"><?php esc_html_e( 'No hay ningún cierre programado.', 'reservasdoscar' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat striped rd-tabla">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Motivo', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Periodo', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Afecta a', 'reservasdoscar' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $cierres as $c ) : ?>
							<?php
							$quien = __( 'Todo el negocio', 'reservasdoscar' );
							if ( $c->recurso_id ) {
								$rec   = RD_Data::recurso( (int) $c->recurso_id );
								$quien = $rec ? $rec->nombre : __( 'recurso borrado', 'reservasdoscar' );
							}
							$pasado = strtotime( $c->fecha_fin ) < time();
							?>
							<tr class="<?php echo $pasado ? 'rd-pasado-row' : ''; ?>">
								<td><b><?php echo esc_html( $c->motivo ? $c->motivo : __( '(sin motivo)', 'reservasdoscar' ) ); ?></b></td>
								<td>
									<?php echo esc_html( mysql2date( 'd/m/Y H:i', $c->fecha_inicio ) ); ?>
									&rarr;
									<?php echo esc_html( mysql2date( 'd/m/Y H:i', $c->fecha_fin ) ); ?>
									<?php if ( $pasado ) : ?>
										<span class="rd-badge rd-badge-off"><?php esc_html_e( 'pasado', 'reservasdoscar' ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $quien ); ?></td>
								<td class="rd-acciones">
									<a class="button button-small rd-danger"
										href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_cierre', 'id' => (int) $c->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_cierre' ) ); ?>">
										<?php esc_html_e( 'Borrar', 'reservasdoscar' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
