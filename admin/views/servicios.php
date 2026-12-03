<?php
/**
 * Servicios (o "zonas" en hostelería): qué se reserva, cuánto dura y qué
 * recursos lo admiten.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$editando  = isset( $_GET['editar'] ) ? RD_Data::servicio( absint( $_GET['editar'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$servicios = RD_Data::servicios( false );
$recursos  = RD_Data::recursos( false );
$asignados = $editando ? RD_Data::servicio_recursos( (int) $editando->id ) : array();

$es_bares       = 'bares' === RD_Settings::get( 'plantilla' );
$etiqueta       = $es_bares ? __( 'Zonas', 'reservasdoscar' ) : __( 'Servicios', 'reservasdoscar' );
$label_recursos = $es_bares ? __( 'Comensales', 'reservasdoscar' ) : __( 'Recursos', 'reservasdoscar' );
$mostrar_precio = (bool) RD_Settings::get( 'mostrar_precio' );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php echo esc_html( $etiqueta ); ?></h1>
	<p class="rd-subtitle">
		<?php
		printf(
			/* translators: %s: etiqueta de los recursos (Comensales o Recursos). */
			esc_html__( 'Marca qué %s admite cada uno. Si no marcas ninguno, no se podrá reservar.', 'reservasdoscar' ),
			esc_html( mb_strtolower( $label_recursos ) )
		);
		?>
	</p>

	<?php if ( ! $recursos ) : ?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %s: etiqueta de los recursos. */
					esc_html__( 'Antes de nada necesitas crear al menos un elemento en "%s".', 'reservasdoscar' ),
					esc_html( $label_recursos )
				);
				?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=rd-recursos' ) ); ?>"><?php esc_html_e( 'Crear ahora', 'reservasdoscar' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php echo $editando ? esc_html__( 'Editar', 'reservasdoscar' ) : esc_html__( 'Añadir nuevo', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_servicio">
				<?php wp_nonce_field( 'rd_guardar_servicio' ); ?>
				<input type="hidden" name="id" value="<?php echo $editando ? (int) $editando->id : 0; ?>">

				<p>
					<label><?php esc_html_e( 'Nombre', 'reservasdoscar' ); ?> *<br>
						<input type="text" name="nombre" class="regular-text" required maxlength="150"
							value="<?php echo $editando ? esc_attr( $editando->nombre ) : ''; ?>"
							placeholder="<?php echo $es_bares ? esc_attr__( 'Salón, Terraza, Barra…', 'reservasdoscar' ) : esc_attr__( 'Corte de pelo, Consulta…', 'reservasdoscar' ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Descripción', 'reservasdoscar' ); ?><br>
						<textarea name="descripcion" class="large-text" rows="2" maxlength="500"><?php echo $editando ? esc_textarea( $editando->descripcion ) : ''; ?></textarea>
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Duración (minutos)', 'reservasdoscar' ); ?> *<br>
						<input type="number" name="duracion_min" min="5" max="1440" step="5" class="small-text" required
							value="<?php echo $editando ? (int) $editando->duracion_min : 30; ?>">
					</label>
					<span class="description"><?php esc_html_e( 'Cuánto ocupa el recurso cada reserva.', 'reservasdoscar' ); ?></span>
				</p>

				<p>
					<label><?php esc_html_e( 'Precio', 'reservasdoscar' ); ?><br>
						<input type="number" name="precio" step="0.01" min="0" class="small-text"
							value="<?php echo ( $editando && null !== $editando->precio ) ? esc_attr( $editando->precio ) : ''; ?>">
					</label>
					<span class="description">
						<?php
						echo $mostrar_precio
							? esc_html__( 'Déjalo vacío si no quieres mostrar precio para este.', 'reservasdoscar' )
							: esc_html__( 'Los precios están ocultos en la página pública (puedes cambiarlo en Ajustes).', 'reservasdoscar' );
						?>
					</span>
				</p>

				<p>
					<label><?php esc_html_e( 'Color', 'reservasdoscar' ); ?><br>
						<input type="color" name="color" value="<?php echo $editando ? esc_attr( $editando->color ) : '#2b5bd7'; ?>">
					</label>
					<span class="description"><?php esc_html_e( 'Se usa para distinguirlo en la agenda.', 'reservasdoscar' ); ?></span>
				</p>

				<p>
					<label><?php esc_html_e( 'Orden', 'reservasdoscar' ); ?><br>
						<input type="number" name="orden" class="small-text" value="<?php echo $editando ? (int) $editando->orden : 0; ?>">
					</label>
				</p>

				<fieldset class="rd-fieldset">
					<legend><?php echo esc_html( $label_recursos ); ?> *</legend>
					<?php if ( ! $recursos ) : ?>
						<p class="rd-muted"><?php esc_html_e( 'No hay ninguno todavía.', 'reservasdoscar' ); ?></p>
					<?php else : ?>
						<div class="rd-checks">
							<?php foreach ( $recursos as $r ) : ?>
								<label>
									<input type="checkbox" name="recursos[]" value="<?php echo (int) $r->id; ?>"
										<?php checked( in_array( (int) $r->id, $asignados, true ) ); ?>>
									<?php echo esc_html( $r->nombre ); ?>
									<?php if ( ! $r->activo ) : ?>
										<span class="rd-muted rd-small">(<?php esc_html_e( 'inactivo', 'reservasdoscar' ); ?>)</span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</fieldset>

				<?php
				$foto_id = $editando ? (int) $editando->foto_id : 0;
				include RD_PATH . 'admin/views/partials/selector-imagen.php';
				?>

				<p>
					<label>
						<input type="checkbox" name="activo" value="1" <?php checked( $editando ? (int) $editando->activo : 1, 1 ); ?>>
						<?php esc_html_e( 'Activo', 'reservasdoscar' ); ?>
					</label>
				</p>

				<p class="submit">
					<button class="button button-primary"><?php esc_html_e( 'Guardar', 'reservasdoscar' ); ?></button>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-servicios' ) ); ?>"><?php esc_html_e( 'Cancelar', 'reservasdoscar' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Listado', 'reservasdoscar' ); ?></h2>

			<?php if ( ! $servicios ) : ?>
				<p class="rd-muted"><?php esc_html_e( 'Todavía no hay ninguno.', 'reservasdoscar' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat striped rd-tabla">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Nombre', 'reservasdoscar' ); ?></th>
							<th><?php esc_html_e( 'Duración', 'reservasdoscar' ); ?></th>
							<th><?php echo esc_html( $label_recursos ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $servicios as $sv ) : ?>
							<?php
							$ids     = RD_Data::servicio_recursos( (int) $sv->id );
							$nombres = array();
							foreach ( $recursos as $r ) {
								if ( in_array( (int) $r->id, $ids, true ) ) {
									$nombres[] = $r->nombre;
								}
							}
							?>
							<tr>
								<td>
									<span class="rd-swatch" style="background:<?php echo esc_attr( $sv->color ); ?>"></span>
									<b><?php echo esc_html( $sv->nombre ); ?></b>
									<?php if ( ! $sv->activo ) : ?>
										<span class="rd-badge rd-badge-off"><?php esc_html_e( 'inactivo', 'reservasdoscar' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php
									/* translators: %d: minutos. */
									printf( esc_html__( '%d min', 'reservasdoscar' ), (int) $sv->duracion_min );
									?>
								</td>
								<td>
									<?php if ( $nombres ) : ?>
										<span class="rd-small"><?php echo esc_html( implode( ', ', $nombres ) ); ?></span>
									<?php else : ?>
										<span class="rd-badge rd-badge-warn"><?php esc_html_e( 'sin asignar', 'reservasdoscar' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="rd-acciones">
									<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'rd-servicios', 'editar' => (int) $sv->id ), admin_url( 'admin.php' ) ) ); ?>">
										<?php esc_html_e( 'Editar', 'reservasdoscar' ); ?>
									</a>
									<a class="button button-small rd-danger"
										href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rd_borrar_servicio', 'id' => (int) $sv->id ), admin_url( 'admin-post.php' ) ), 'rd_borrar_servicio' ) ); ?>"
										onclick="return confirm('<?php echo esc_js( __( 'Se borrará junto con sus reservas. ¿Continuar?', 'reservasdoscar' ) ); ?>')">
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
