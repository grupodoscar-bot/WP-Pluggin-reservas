<?php
/**
 * Horarios semanales. Un tramo sin recurso vale para todo el negocio; con
 * recurso, sólo para ese y sustituye al general ese día.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$horarios = RD_Data::horarios();
$recursos = RD_Data::recursos( false );
$dias     = rd_dias_semana();

$por_dia = array();
foreach ( $horarios as $h ) {
	$por_dia[ (int) $h->dia_semana ][] = $h;
}
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Horarios', 'reservasdoscar' ); ?></h1>
	<p class="rd-subtitle">
		<?php esc_html_e( 'Sin al menos un tramo, el calendario público sale entero cerrado. Los tramos de un recurso concreto sustituyen al horario general para ese recurso.', 'reservasdoscar' ); ?>
	</p>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php esc_html_e( 'Añadir tramo', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_horario">
				<?php wp_nonce_field( 'rd_guardar_horario' ); ?>

				<fieldset class="rd-fieldset">
					<legend><?php esc_html_e( 'Días', 'reservasdoscar' ); ?> *</legend>
					<div class="rd-checks">
						<?php foreach ( $dias as $num => $nombre ) : ?>
							<label>
								<input type="checkbox" name="dias[]" value="<?php echo (int) $num; ?>" <?php checked( $num <= 5 ); ?>>
								<?php echo esc_html( $nombre ); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Puedes aplicar el mismo tramo a varios días de una vez.', 'reservasdoscar' ); ?></p>
				</fieldset>

				<p>
					<label><?php esc_html_e( 'Desde', 'reservasdoscar' ); ?><br>
						<input type="time" name="hora_inicio" value="09:00" step="300" required>
					</label>
					<label><?php esc_html_e( 'Hasta', 'reservasdoscar' ); ?><br>
						<input type="time" name="hora_fin" value="14:00" step="300" required>
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Se aplica a', 'reservasdoscar' ); ?><br>
						<select name="recurso_id">
							<option value="0"><?php esc_html_e( 'Todo el negocio (horario general)', 'reservasdoscar' ); ?></option>
							<?php foreach ( $recursos as $r ) : ?>
								<option value="<?php echo (int) $r->id; ?>"><?php echo esc_html( $r->nombre ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>

				<p class="description">
					<?php esc_html_e( 'Para partir el día en mañana y tarde, añade dos tramos distintos.', 'reservasdoscar' ); ?>
				</p>

				<p class="submit">
					<button class="button button-primary"><?php esc_html_e( 'Añadir', 'reservasdoscar' ); ?></button>
				</p>
			</form>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Horario actual', 'reservasdoscar' ); ?></h2>

			<?php if ( ! $horarios ) : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'No hay ningún horario. La página pública no permitirá reservar hasta que añadas uno.', 'reservasdoscar' ); ?></p>
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat striped rd-tabla">
					<tbody>
						<?php foreach ( $dias as $num => $nombre ) : ?>
							<tr>
								<td style="width:120px"><b><?php echo esc_html( $nombre ); ?></b></td>
								<td>
									<?php if ( empty( $por_dia[ $num ] ) ) : ?>
										<span class="rd-muted"><?php esc_html_e( 'Cerrado', 'reservasdoscar' ); ?></span>
									<?php else : ?>
										<?php foreach ( $por_dia[ $num ] as $h ) : ?>
											<?php
											$quien = __( 'general', 'reservasdoscar' );
											if ( $h->recurso_id ) {
												$rec   = RD_Data::recurso( (int) $h->recurso_id );
												$quien = $rec ? $rec->nombre : __( 'recurso borrado', 'reservasdoscar' );
											}
											?>
											<span class="rd-tramo">
												<?php echo esc_html( substr( $h->hora_inicio, 0, 5 ) . ' - ' . substr( $h->hora_fin, 0, 5 ) ); ?>
												<small>(<?php echo esc_html( $quien ); ?>)</small>
												<a class="rd-tramo-x"
													href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_horario', 'id' => (int) $h->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_horario' ) ); ?>"
													title="<?php esc_attr_e( 'Eliminar tramo', 'reservasdoscar' ); ?>">&times;</a>
											</span>
										<?php endforeach; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
