<?php
/**
 * Recursos: mesas, salas, sillones o profesionales. Listado y alta/edición
 * en la misma pantalla.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$editando = isset( $_GET['editar'] ) ? RD_Data::recurso( absint( $_GET['editar'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$recursos = RD_Data::recursos( false );
$etiqueta = 'bares' === RD_Settings::get( 'plantilla' )
	? __( 'Comensales', 'reservasdoscar' )
	: __( 'Recursos', 'reservasdoscar' );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php echo esc_html( $etiqueta ); ?></h1>
	<p class="rd-subtitle">
		<?php esc_html_e( 'Lo que se puede reservar: mesas, salas, sillones o profesionales. La capacidad indica cuántas reservas simultáneas admite.', 'reservasdoscar' ); ?>
	</p>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php echo $editando ? esc_html__( 'Editar', 'reservasdoscar' ) : esc_html__( 'Añadir nuevo', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_recurso">
				<?php wp_nonce_field( 'rd_guardar_recurso' ); ?>
				<input type="hidden" name="id" value="<?php echo $editando ? (int) $editando->id : 0; ?>">

				<p>
					<label><?php esc_html_e( 'Nombre', 'reservasdoscar' ); ?> *<br>
						<input type="text" name="nombre" class="regular-text" required maxlength="150"
							value="<?php echo $editando ? esc_attr( $editando->nombre ) : ''; ?>"
							placeholder="<?php esc_attr_e( 'Mesa 1, Sala A, Ana…', 'reservasdoscar' ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Capacidad', 'reservasdoscar' ); ?><br>
						<input type="number" name="capacidad" min="1" max="999" class="small-text"
							value="<?php echo $editando ? (int) $editando->capacidad : 1; ?>">
					</label>
					<span class="description"><?php esc_html_e( 'Reservas a la vez que admite. Normalmente 1.', 'reservasdoscar' ); ?></span>
				</p>

				<p>
					<label><?php esc_html_e( 'Orden', 'reservasdoscar' ); ?><br>
						<input type="number" name="orden" class="small-text" value="<?php echo $editando ? (int) $editando->orden : 0; ?>">
					</label>
					<span class="description"><?php esc_html_e( 'Menor número, antes en la lista.', 'reservasdoscar' ); ?></span>
				</p>

				<?php
				$foto_id = $editando ? (int) $editando->foto_id : 0;
				include RD_PATH . 'admin/views/partials/selector-imagen.php';
				?>

				<p>
					<label>
						<input type="checkbox" name="activo" value="1" <?php checked( $editando ? (int) $editando->activo : 1, 1 ); ?>>
						<?php esc_html_e( 'Activo (disponible para reservar)', 'reservasdoscar' ); ?>
					</label>
				</p>

				<p class="submit">
					<button class="button button-primary"><?php esc_html_e( 'Guardar', 'reservasdoscar' ); ?></button>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-recursos' ) ); ?>"><?php esc_html_e( 'Cancelar', 'reservasdoscar' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Listado', 'reservasdoscar' ); ?></h2>

			<?php if ( ! $recursos ) : ?>
				<p class="rd-muted"><?php esc_html_e( 'Todavía no hay ninguno. Crea el primero con el formulario de al lado.', 'reservasdoscar' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat striped rd-tabla">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Nombre', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Capacidad', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Estado', 'reservasdoscar' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $recursos as $r ) : ?>
							<tr>
								<td><b><?php echo esc_html( $r->nombre ); ?></b></td>
								<td><?php echo (int) $r->capacidad; ?></td>
								<td>
									<span class="rd-badge rd-badge-<?php echo $r->activo ? 'ok' : 'off'; ?>">
										<?php echo $r->activo ? esc_html__( 'activo', 'reservasdoscar' ) : esc_html__( 'inactivo', 'reservasdoscar' ); ?>
									</span>
								</td>
								<td class="rd-acciones">
									<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'rd-recursos', 'editar' => (int) $r->id ), admin_url( 'admin.php' ) ) ); ?>">
										<?php esc_html_e( 'Editar', 'reservasdoscar' ); ?>
									</a>
									<a class="button button-small rd-danger"
										href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_recurso', 'id' => (int) $r->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_recurso' ) ); ?>"
										onclick="return confirm('<?php echo esc_js( __( 'Se borrará junto con sus horarios, cierres y reservas. ¿Continuar?', 'reservasdoscar' ) ); ?>')">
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
