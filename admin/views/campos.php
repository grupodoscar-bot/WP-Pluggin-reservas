<?php
/**
 * Campos personalizados del formulario público.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$editando = isset( $_GET['editar'] ) ? RD_Data::campo( absint( $_GET['editar'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$campos   = RD_Data::campos( false );

$tipos = array(
	'text'     => __( 'Texto corto', 'reservasdoscar' ),
	'textarea' => __( 'Texto largo', 'reservasdoscar' ),
	'number'   => __( 'Número', 'reservasdoscar' ),
	'tel'      => __( 'Teléfono', 'reservasdoscar' ),
	'email'    => __( 'Email', 'reservasdoscar' ),
	'select'   => __( 'Desplegable', 'reservasdoscar' ),
	'checkbox' => __( 'Casilla (sí/no)', 'reservasdoscar' ),
);
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Campos del formulario', 'reservasdoscar' ); ?></h1>
	<p class="rd-subtitle">
		<?php esc_html_e( 'Preguntas extra que verá el cliente al reservar, además de nombre, email y teléfono. Por ejemplo "¿alergias?" o "¿trona para bebé?".', 'reservasdoscar' ); ?>
	</p>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php echo $editando ? esc_html__( 'Editar campo', 'reservasdoscar' ) : esc_html__( 'Añadir campo', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_campo">
				<?php wp_nonce_field( 'rd_guardar_campo' ); ?>
				<input type="hidden" name="id" value="<?php echo $editando ? (int) $editando->id : 0; ?>">

				<p>
					<label><?php esc_html_e( 'Etiqueta', 'reservasdoscar' ); ?> *<br>
						<input type="text" name="etiqueta" class="regular-text" required maxlength="150"
							value="<?php echo $editando ? esc_attr( $editando->etiqueta ) : ''; ?>"
							placeholder="<?php esc_attr_e( '¿Alergias o intolerancias?', 'reservasdoscar' ); ?>">
					</label>
					<span class="description"><?php esc_html_e( 'Es también la etiqueta con la que se guarda el dato, así que evita cambiarla una vez tengas reservas.', 'reservasdoscar' ); ?></span>
				</p>

				<p>
					<label><?php esc_html_e( 'Tipo', 'reservasdoscar' ); ?><br>
						<select name="tipo" id="rd-campo-tipo">
							<?php foreach ( $tipos as $valor => $texto ) : ?>
								<option value="<?php echo esc_attr( $valor ); ?>" <?php selected( $editando ? $editando->tipo : 'text', $valor ); ?>>
									<?php echo esc_html( $texto ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>

				<p id="rd-campo-opciones" <?php echo ( $editando && 'select' === $editando->tipo ) ? '' : 'hidden'; ?>>
					<label><?php esc_html_e( 'Opciones del desplegable', 'reservasdoscar' ); ?><br>
						<textarea name="opciones" class="large-text" rows="4"
							placeholder="<?php esc_attr_e( "Una por línea", 'reservasdoscar' ); ?>"><?php echo $editando ? esc_textarea( $editando->opciones ) : ''; ?></textarea>
					</label>
					<span class="description"><?php esc_html_e( 'Una opción por línea.', 'reservasdoscar' ); ?></span>
				</p>

				<p>
					<label><?php esc_html_e( 'Orden', 'reservasdoscar' ); ?><br>
						<input type="number" name="orden" class="small-text" value="<?php echo $editando ? (int) $editando->orden : 0; ?>">
					</label>
				</p>

				<p>
					<label>
						<input type="checkbox" name="requerido" value="1" <?php checked( $editando ? (int) $editando->requerido : 0, 1 ); ?>>
						<?php esc_html_e( 'Obligatorio', 'reservasdoscar' ); ?>
					</label>
				</p>

				<p>
					<label>
						<input type="checkbox" name="activo" value="1" <?php checked( $editando ? (int) $editando->activo : 1, 1 ); ?>>
						<?php esc_html_e( 'Activo', 'reservasdoscar' ); ?>
					</label>
				</p>

				<p class="submit">
					<button class="button button-primary"><?php esc_html_e( 'Guardar', 'reservasdoscar' ); ?></button>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-campos' ) ); ?>"><?php esc_html_e( 'Cancelar', 'reservasdoscar' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Campos actuales', 'reservasdoscar' ); ?></h2>

			<?php if ( ! $campos ) : ?>
				<p class="rd-muted"><?php esc_html_e( 'No hay campos personalizados. El formulario pedirá sólo los datos básicos.', 'reservasdoscar' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat striped rd-tabla">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Etiqueta', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Tipo', 'reservasdoscar' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $campos as $c ) : ?>
							<tr>
								<td>
									<b><?php echo esc_html( $c->etiqueta ); ?></b>
									<?php if ( $c->requerido ) : ?>
										<span class="rd-badge rd-badge-warn"><?php esc_html_e( 'obligatorio', 'reservasdoscar' ); ?></span>
									<?php endif; ?>
									<?php if ( ! $c->activo ) : ?>
										<span class="rd-badge rd-badge-off"><?php esc_html_e( 'inactivo', 'reservasdoscar' ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $tipos[ $c->tipo ] ?? $c->tipo ); ?></td>
								<td class="rd-acciones">
									<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'rd-campos', 'editar' => (int) $c->id ), admin_url( 'admin.php' ) ) ); ?>">
										<?php esc_html_e( 'Editar', 'reservasdoscar' ); ?>
									</a>
									<a class="button button-small rd-danger"
										href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_campo', 'id' => (int) $c->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_campo' ) ); ?>"
										onclick="return confirm('<?php echo esc_js( __( '¿Borrar este campo? Las respuestas ya guardadas en reservas anteriores se mantienen.', 'reservasdoscar' ) ); ?>')">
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
