<?php
/**
 * Ajustes del negocio: identidad, marca, página pública, datos legales y
 * reglas de reserva.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s        = RD_Settings::all();
$page_id  = (int) get_option( 'rd_page_id' );
$page_url = $page_id ? get_permalink( $page_id ) : '';
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Ajustes', 'reservasdoscar' ); ?></h1>

	<?php if ( $page_url ) : ?>
		<p class="rd-subtitle">
			<?php esc_html_e( 'Tu página de reservas:', 'reservasdoscar' ); ?>
			<a href="<?php echo esc_url( $page_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page_url ); ?></a>
		</p>
	<?php else : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php
				printf(
					/* translators: %s: shortcode. */
					esc_html__( 'No encuentro la página de reservas. Crea una página y pega dentro el shortcode %s.', 'reservasdoscar' ),
					'<code>[reservasdoscar]</code>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rd_guardar_ajustes">
		<?php wp_nonce_field( 'rd_guardar_ajustes' ); ?>

		<h2 class="title"><?php esc_html_e( 'Información', 'reservasdoscar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="rd-nombre"><?php esc_html_e( 'Nombre público', 'reservasdoscar' ); ?> *</label></th>
				<td><input type="text" id="rd-nombre" name="nombre" class="regular-text" required value="<?php echo esc_attr( $s['nombre'] ); ?>"></td>
			</tr>
			<tr>
				<th><label for="rd-email"><?php esc_html_e( 'Email de contacto', 'reservasdoscar' ); ?> *</label></th>
				<td>
					<input type="email" id="rd-email" name="email_contacto" class="regular-text" required value="<?php echo esc_attr( $s['email_contacto'] ); ?>">
					<p class="description"><?php esc_html_e( 'Aquí llegan los avisos de reserva nueva.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-telefono"><?php esc_html_e( 'Teléfono', 'reservasdoscar' ); ?></label></th>
				<td><input type="tel" id="rd-telefono" name="telefono" class="regular-text" value="<?php echo esc_attr( $s['telefono'] ); ?>"></td>
			</tr>
			<tr>
				<th><label for="rd-moneda"><?php esc_html_e( 'Moneda', 'reservasdoscar' ); ?></label></th>
				<td><input type="text" id="rd-moneda" name="moneda" class="small-text" maxlength="5" value="<?php echo esc_attr( $s['moneda'] ); ?>"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Zona horaria', 'reservasdoscar' ); ?></th>
				<td>
					<code><?php echo esc_html( wp_timezone_string() ); ?></code>
					<p class="description">
						<?php
						printf(
							/* translators: %s: enlace a los ajustes generales. */
							esc_html__( 'Se usa la de WordPress. Puedes cambiarla en %s.', 'reservasdoscar' ),
							'<a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Ajustes generales', 'reservasdoscar' ) . '</a>'
						);
						?>
					</p>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Página pública', 'reservasdoscar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><?php esc_html_e( 'Plantilla', 'reservasdoscar' ); ?></th>
				<td>
					<fieldset class="rd-plantillas">
						<?php
						$plantillas = array(
							'bares'   => array( __( 'Bares y restaurantes', 'reservasdoscar' ), __( 'Todo en una pantalla: calendario, comensales, zona y hora.', 'reservasdoscar' ) ),
							'moderno' => array( __( 'Moderno', 'reservasdoscar' ), __( 'Portada grande con foto y reserva guiada en 4 pasos.', 'reservasdoscar' ) ),
							'clasico' => array( __( 'Clásico', 'reservasdoscar' ), __( 'Diseño limpio y centrado, sin florituras.', 'reservasdoscar' ) ),
						);
						foreach ( $plantillas as $valor => $info ) :
							?>
							<label class="rd-plantilla-op">
								<input type="radio" name="plantilla" value="<?php echo esc_attr( $valor ); ?>" <?php checked( $s['plantilla'], $valor ); ?>>
								<b><?php echo esc_html( $info[0] ); ?></b>
								<span class="description"><?php echo esc_html( $info[1] ); ?></span>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description"><?php esc_html_e( 'Puedes cambiar de plantilla cuando quieras sin perder datos.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-color"><?php esc_html_e( 'Color principal', 'reservasdoscar' ); ?></label></th>
				<td><input type="color" id="rd-color" name="color_principal" value="<?php echo esc_attr( $s['color_principal'] ); ?>"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Logo', 'reservasdoscar' ); ?></th>
				<td><?php
					$foto_id = (int) $s['logo_id'];
					$campo   = 'logo_id';
					$titulo  = '';
					include RD_PATH . 'admin/views/partials/selector-imagen.php';
				?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Foto de portada', 'reservasdoscar' ); ?></th>
				<td><?php
					$foto_id = (int) $s['cover_id'];
					$campo   = 'cover_id';
					$titulo  = '';
					include RD_PATH . 'admin/views/partials/selector-imagen.php';
				?>
					<p class="description"><?php esc_html_e( 'Recomendado 1600×600 px o mayor.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-desc"><?php esc_html_e( 'Descripción o eslogan', 'reservasdoscar' ); ?></label></th>
				<td>
					<textarea id="rd-desc" name="descripcion" class="large-text" rows="2" maxlength="500"><?php echo esc_textarea( $s['descripcion'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Máximo 500 caracteres.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-dir"><?php esc_html_e( 'Dirección', 'reservasdoscar' ); ?></label></th>
				<td>
					<input type="text" id="rd-dir" name="direccion" class="large-text" value="<?php echo esc_attr( $s['direccion'] ); ?>"
						placeholder="<?php esc_attr_e( 'Calle Mayor 5, 06001 Badajoz', 'reservasdoscar' ); ?>">
					<p class="description"><?php esc_html_e( 'Para que el mapa acierte, escríbela sin planta ni puerta.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-ig"><?php echo rd_brand( 'instagram', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Instagram</label></th>
				<td><input type="text" id="rd-ig" name="instagram" class="regular-text" value="<?php echo esc_attr( $s['instagram'] ); ?>" placeholder="@tuempresa"></td>
			</tr>
			<tr>
				<th><label for="rd-wa"><?php echo rd_brand( 'whatsapp', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> WhatsApp</label></th>
				<td><input type="tel" id="rd-wa" name="whatsapp" class="regular-text" value="<?php echo esc_attr( $s['whatsapp'] ); ?>" placeholder="+34 600 000 000"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Mostrar', 'reservasdoscar' ); ?></th>
				<td>
					<fieldset>
						<label><input type="checkbox" name="mostrar_precio" value="1" <?php checked( $s['mostrar_precio'], 1 ); ?>> <?php esc_html_e( 'Precios al cliente', 'reservasdoscar' ); ?></label><br>
						<label><input type="checkbox" name="mostrar_horarios" value="1" <?php checked( $s['mostrar_horarios'], 1 ); ?>> <?php esc_html_e( 'Horario de apertura', 'reservasdoscar' ); ?></label><br>
						<label><input type="checkbox" name="mostrar_direccion" value="1" <?php checked( $s['mostrar_direccion'], 1 ); ?>> <?php esc_html_e( 'Dirección con mapa', 'reservasdoscar' ); ?></label><br>
						<label><input type="checkbox" name="permitir_cancelacion" value="1" <?php checked( $s['permitir_cancelacion'], 1 ); ?>> <?php esc_html_e( 'Permitir que el cliente cancele online', 'reservasdoscar' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th><label for="rd-preg-rec"><?php esc_html_e( 'Etiquetas del selector', 'reservasdoscar' ); ?></label></th>
				<td>
					<input type="text" id="rd-preg-rec" name="pregunta_recurso" class="regular-text" value="<?php echo esc_attr( $s['pregunta_recurso'] ); ?>"
						placeholder="<?php echo esc_attr( RD_Settings::label_recurso() ); ?>">
					<p class="description"><?php esc_html_e( 'Cómo llamas a lo que se reserva (mesas, profesionales, salas…).', 'reservasdoscar' ); ?></p>

					<input type="text" name="pregunta_servicio" class="regular-text" value="<?php echo esc_attr( $s['pregunta_servicio'] ); ?>"
						placeholder="<?php echo esc_attr( RD_Settings::label_servicio() ); ?>">
					<p class="description"><?php esc_html_e( 'Cómo llamas al tipo de reserva (zona, servicio, sala…).', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Datos legales (RGPD)', 'reservasdoscar' ); ?></h2>
		<p class="description">
			<?php
			printf(
				/* translators: %s: shortcode de la política de privacidad. */
				esc_html__( 'Se usan en la política de privacidad que genera el shortcode %s.', 'reservasdoscar' ),
				'<code>[reservasdoscar_privacidad]</code>'
			);
			?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="rd-razon"><?php esc_html_e( 'Razón social', 'reservasdoscar' ); ?></label></th>
				<td><input type="text" id="rd-razon" name="razon_social" class="regular-text" value="<?php echo esc_attr( $s['razon_social'] ); ?>"></td>
			</tr>
			<tr>
				<th><label for="rd-cif"><?php esc_html_e( 'CIF / NIF', 'reservasdoscar' ); ?></label></th>
				<td><input type="text" id="rd-cif" name="cif" class="regular-text" value="<?php echo esc_attr( $s['cif'] ); ?>"></td>
			</tr>
			<tr>
				<th><label for="rd-web"><?php esc_html_e( 'Página web', 'reservasdoscar' ); ?></label></th>
				<td><input type="url" id="rd-web" name="web" class="regular-text" value="<?php echo esc_attr( $s['web'] ); ?>"></td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Reglas de reserva', 'reservasdoscar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="rd-ventana"><?php esc_html_e( 'Ventana de reserva (días)', 'reservasdoscar' ); ?></label></th>
				<td>
					<input type="number" id="rd-ventana" name="ventana_dias" class="small-text" min="1" max="365" value="<?php echo (int) $s['ventana_dias']; ?>">
					<p class="description"><?php esc_html_e( 'Con cuánta antelación como máximo se puede reservar.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-antelacion"><?php esc_html_e( 'Antelación mínima (minutos)', 'reservasdoscar' ); ?></label></th>
				<td>
					<input type="number" id="rd-antelacion" name="antelacion_min_min" class="small-text" min="0" max="10080" value="<?php echo (int) $s['antelacion_min_min']; ?>">
					<p class="description"><?php esc_html_e( 'Cuánto tiempo antes hay que reservar. 60 = una hora. 0 = se puede reservar para ya mismo.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="rd-slot"><?php esc_html_e( 'Intervalo entre huecos (minutos)', 'reservasdoscar' ); ?></label></th>
				<td>
					<input type="number" id="rd-slot" name="slot_min" class="small-text" min="5" max="240" step="5" value="<?php echo (int) $s['slot_min']; ?>">
					<p class="description"><?php esc_html_e( 'Cada cuántos minutos se ofrece un hueco: 15 da las y cuarto, y media…', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Mantenimiento', 'reservasdoscar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><?php esc_html_e( 'Al desinstalar', 'reservasdoscar' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="borrar_al_desinstalar" value="1" <?php checked( $s['borrar_al_desinstalar'], 1 ); ?>>
						<?php esc_html_e( 'Borrar todos los datos (reservas, clientes, catálogo) al desinstalar el plugin', 'reservasdoscar' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Desmarcado, al desinstalar se conservan los datos por si vuelves a instalarlo.', 'reservasdoscar' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
</div>
