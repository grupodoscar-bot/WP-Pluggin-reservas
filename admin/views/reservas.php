<?php
/**
 * Listado de reservas con filtros, reagendado, cancelación y exportación.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$estado = isset( $_GET['estado'] ) ? sanitize_text_field( wp_unslash( $_GET['estado'] ) ) : '';
$desde  = isset( $_GET['desde'] ) ? sanitize_text_field( wp_unslash( $_GET['desde'] ) ) : '';
$hasta  = isset( $_GET['hasta'] ) ? sanitize_text_field( wp_unslash( $_GET['hasta'] ) ) : '';
// phpcs:enable

$forzado = RD_Roles::current_recurso_id();

$reservas = RD_Data::reservas(
	array(
		'estado'     => $estado,
		'desde'      => $desde,
		'hasta'      => $hasta,
		'recurso_id' => $forzado,
	)
);

$recursos = RD_Data::recursos();
$mostrar_precio = (bool) RD_Settings::get( 'mostrar_precio' );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Reservas', 'reservasdoscar' ); ?></h1>

	<form method="get" class="rd-filtros-form">
		<input type="hidden" name="page" value="rd-reservas">

		<label>
			<?php esc_html_e( 'Estado', 'reservasdoscar' ); ?>
			<select name="estado" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'Todas', 'reservasdoscar' ); ?></option>
				<?php foreach ( array( 'confirmada' => __( 'Confirmadas', 'reservasdoscar' ), 'cancelada' => __( 'Canceladas', 'reservasdoscar' ) ) as $val => $txt ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $estado, $val ); ?>><?php echo esc_html( $txt ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<label><?php esc_html_e( 'Desde', 'reservasdoscar' ); ?> <input type="date" name="desde" value="<?php echo esc_attr( $desde ); ?>"></label>
		<label><?php esc_html_e( 'Hasta', 'reservasdoscar' ); ?> <input type="date" name="hasta" value="<?php echo esc_attr( $hasta ); ?>"></label>

		<button class="button"><?php esc_html_e( 'Filtrar', 'reservasdoscar' ); ?></button>

		<?php if ( $estado || $desde || $hasta ) : ?>
			<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-reservas' ) ); ?>">
				<?php esc_html_e( 'Limpiar', 'reservasdoscar' ); ?>
			</a>
		<?php endif; ?>

		<a class="button"
			href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_exportar_reservas', 'estado' => $estado, 'desde' => $desde, 'hasta' => $hasta ), admin_url( 'admin-post.php' ) ), 'rd_exportar_reservas' ) ); ?>">
			<?php esc_html_e( 'Exportar a CSV', 'reservasdoscar' ); ?>
		</a>

		<span class="rd-contador">
			<?php
			/* translators: %d: número de reservas. */
			printf( esc_html( _n( '%d reserva', '%d reservas', count( $reservas ), 'reservasdoscar' ) ), (int) count( $reservas ) );
			?>
		</span>
	</form>

	<?php if ( ! $reservas ) : ?>
		<div class="notice notice-info"><p><?php esc_html_e( 'No hay reservas que coincidan con estos filtros.', 'reservasdoscar' ); ?></p></div>
	<?php else : ?>

		<table class="wp-list-table widefat fixed striped rd-tabla">
			<thead>
				<tr>
					<th style="width:8px"></th>
					<th><?php esc_html_e( 'Cuándo', 'reservasdoscar' ); ?></th>
					<th><?php esc_html_e( 'Cliente', 'reservasdoscar' ); ?></th>
					<th><?php echo esc_html( RD_Settings::label_servicio() ); ?></th>
					<th><?php echo esc_html( RD_Settings::label_recurso() ); ?></th>
					<?php if ( $mostrar_precio ) : ?>
						<th><?php esc_html_e( 'Precio', 'reservasdoscar' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Estado', 'reservasdoscar' ); ?></th>
					<th><?php esc_html_e( 'Acciones', 'reservasdoscar' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $reservas as $r ) : ?>
					<tr>
						<td><span class="rd-swatch" style="background:<?php echo esc_attr( $r->servicio_color ); ?>"></span></td>
						<td>
							<b><?php echo esc_html( mysql2date( 'd/m/Y', $r->inicio ) ); ?></b><br>
							<span class="rd-muted"><?php echo esc_html( mysql2date( 'H:i', $r->inicio ) . ' - ' . mysql2date( 'H:i', $r->fin ) ); ?></span>
						</td>
						<td>
							<b><?php echo esc_html( $r->cliente_nombre ); ?></b><br>
							<span class="rd-muted">
								<?php echo esc_html( $r->cliente_email ); ?>
								<?php if ( $r->cliente_telefono ) : ?>
									· <?php echo esc_html( $r->cliente_telefono ); ?>
								<?php endif; ?>
							</span>
							<?php if ( $r->cliente_notas ) : ?>
								<br><span class="rd-muted rd-small">📝 <?php echo esc_html( $r->cliente_notas ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $r->servicio_nombre ); ?></td>
						<td><?php echo esc_html( $r->recurso_nombre ); ?></td>
						<?php if ( $mostrar_precio ) : ?>
							<td><?php echo null === $r->precio ? '—' : esc_html( rd_money( $r->precio ) ); ?></td>
						<?php endif; ?>
						<td>
							<span class="rd-badge rd-badge-<?php echo 'cancelada' === $r->estado ? 'off' : 'ok'; ?>">
								<?php echo esc_html( $r->estado ); ?>
							</span>
						</td>
						<td class="rd-acciones">
							<?php if ( 'cancelada' !== $r->estado ) : ?>
								<button type="button" class="button button-small rd-js-reagendar"
									data-id="<?php echo (int) $r->id; ?>"
									data-fecha="<?php echo esc_attr( mysql2date( 'Y-m-d', $r->inicio ) ); ?>"
									data-hora="<?php echo esc_attr( mysql2date( 'H:i', $r->inicio ) ); ?>"
									data-recurso="<?php echo (int) $r->recurso_id; ?>"
									data-cliente="<?php echo esc_attr( $r->cliente_nombre ); ?>">
									<?php esc_html_e( 'Mover', 'reservasdoscar' ); ?>
								</button>

								<a class="button button-small"
									href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_cancelar_reserva', 'id' => (int) $r->id ), admin_url( 'admin-post.php' ) ), 'rd_cancelar_reserva' ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( '¿Cancelar esta reserva? Se avisará al cliente por email.', 'reservasdoscar' ) ); ?>')">
									<?php esc_html_e( 'Cancelar', 'reservasdoscar' ); ?>
								</a>
							<?php endif; ?>

							<?php if ( current_user_can( RD_Roles::CAP_SETTINGS ) ) : ?>
								<a class="button button-small rd-danger"
									href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_reserva', 'id' => (int) $r->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_reserva' ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( '¿Borrar la reserva permanentemente? No se puede deshacer.', 'reservasdoscar' ) ); ?>')">
									<?php esc_html_e( 'Borrar', 'reservasdoscar' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<!-- Diálogo de reagendado -->
	<div class="rd-modal" id="rd-modal-reagendar" hidden>
		<div class="rd-modal-fondo" data-cerrar></div>
		<div class="rd-modal-caja">
			<h2><?php esc_html_e( 'Mover reserva', 'reservasdoscar' ); ?></h2>
			<p class="rd-muted" id="rd-reagendar-cliente"></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_reagendar_reserva">
				<?php wp_nonce_field( 'rd_reagendar_reserva' ); ?>
				<input type="hidden" name="id" id="rd-reagendar-id">

				<p>
					<label><?php esc_html_e( 'Nueva fecha', 'reservasdoscar' ); ?><br>
						<input type="date" name="fecha" id="rd-reagendar-fecha" required>
					</label>
				</p>
				<p>
					<label><?php esc_html_e( 'Nueva hora', 'reservasdoscar' ); ?><br>
						<input type="time" name="hora" id="rd-reagendar-hora" step="300" required>
					</label>
				</p>
				<p>
					<label><?php echo esc_html( RD_Settings::label_recurso() ); ?><br>
						<select name="recurso_id" id="rd-reagendar-recurso">
							<?php foreach ( $recursos as $rec ) : ?>
								<option value="<?php echo (int) $rec->id; ?>"><?php echo esc_html( $rec->nombre ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>

				<p class="rd-muted rd-small">
					<?php esc_html_e( 'Se comprobará que el hueco esté libre y se avisará al cliente por email.', 'reservasdoscar' ); ?>
				</p>

				<p class="rd-modal-pie">
					<button type="button" class="button" data-cerrar><?php esc_html_e( 'Cancelar', 'reservasdoscar' ); ?></button>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Mover reserva', 'reservasdoscar' ); ?></button>
				</p>
			</form>
		</div>
	</div>
</div>
