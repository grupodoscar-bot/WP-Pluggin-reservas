<?php
/**
 * Paso final común a todas las plantillas: datos del cliente y confirmación.
 * Lo muestra el JS cuando ya hay fecha, hora y opciones elegidas.
 *
 * @var array    $settings
 * @var object[] $campos
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s = $settings;
?>
<div class="rd-datos" id="rd-datos" hidden>

	<div class="rd-datos-topbar">
		<button type="button" class="rd-back" id="rd-back">
			<?php echo rd_icon( 'chevron-left', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php esc_html_e( 'Volver', 'reservasdoscar' ); ?>
		</button>
		<div class="rd-resumen" id="rd-resumen"></div>
	</div>

	<form class="rd-datos-form" id="rd-form-datos">

		<div class="rd-cols">
			<label>
				<span><?php esc_html_e( 'Nombre', 'reservasdoscar' ); ?> *</span>
				<input type="text" name="nombre" required minlength="2" maxlength="60" autocomplete="given-name">
			</label>
			<label>
				<span><?php esc_html_e( 'Apellidos', 'reservasdoscar' ); ?></span>
				<input type="text" name="apellidos" maxlength="80" autocomplete="family-name">
			</label>
			<label>
				<span><?php esc_html_e( 'Email', 'reservasdoscar' ); ?> *</span>
				<input type="email" name="email" required autocomplete="email" placeholder="tu@email.com">
			</label>
			<label>
				<span><?php esc_html_e( 'Teléfono', 'reservasdoscar' ); ?></span>
				<input type="tel" name="telefono" pattern="^\+?[\d\s\-()]{9,20}$" autocomplete="tel" placeholder="+34 600 000 000">
			</label>
		</div>

		<label class="rd-full">
			<span><?php esc_html_e( 'Notas (opcional)', 'reservasdoscar' ); ?></span>
			<textarea name="notas" rows="3" maxlength="500" placeholder="<?php esc_attr_e( 'Alergias, preferencias, cualquier cosa que debamos saber…', 'reservasdoscar' ); ?>"></textarea>
		</label>

		<?php if ( ! empty( $campos ) ) : ?>
			<div class="rd-campos-extra">
				<?php foreach ( $campos as $campo ) : ?>
					<?php $nombre_campo = 'rd_campo_' . (int) $campo->id; ?>

					<?php if ( 'checkbox' === $campo->tipo ) : ?>
						<label class="rd-check">
							<input type="checkbox"
								name="<?php echo esc_attr( $nombre_campo ); ?>"
								data-etiqueta="<?php echo esc_attr( $campo->etiqueta ); ?>"
								value="1" <?php echo $campo->requerido ? 'required' : ''; ?>>
							<span><?php echo esc_html( $campo->etiqueta ); ?><?php echo $campo->requerido ? ' *' : ''; ?></span>
						</label>

					<?php elseif ( 'select' === $campo->tipo ) : ?>
						<label class="rd-full">
							<span><?php echo esc_html( $campo->etiqueta ); ?><?php echo $campo->requerido ? ' *' : ''; ?></span>
							<select name="<?php echo esc_attr( $nombre_campo ); ?>"
								data-etiqueta="<?php echo esc_attr( $campo->etiqueta ); ?>"
								<?php echo $campo->requerido ? 'required' : ''; ?>>
								<option value=""><?php esc_html_e( 'Seleccione', 'reservasdoscar' ); ?></option>
								<?php foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $campo->opciones ) ) ) as $opcion ) : ?>
									<option value="<?php echo esc_attr( $opcion ); ?>"><?php echo esc_html( $opcion ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>

					<?php elseif ( 'textarea' === $campo->tipo ) : ?>
						<label class="rd-full">
							<span><?php echo esc_html( $campo->etiqueta ); ?><?php echo $campo->requerido ? ' *' : ''; ?></span>
							<textarea name="<?php echo esc_attr( $nombre_campo ); ?>"
								data-etiqueta="<?php echo esc_attr( $campo->etiqueta ); ?>"
								rows="2" maxlength="500" <?php echo $campo->requerido ? 'required' : ''; ?>></textarea>
						</label>

					<?php else : ?>
						<label class="rd-full">
							<span><?php echo esc_html( $campo->etiqueta ); ?><?php echo $campo->requerido ? ' *' : ''; ?></span>
							<input type="<?php echo esc_attr( in_array( $campo->tipo, array( 'text', 'number', 'tel', 'email' ), true ) ? $campo->tipo : 'text' ); ?>"
								name="<?php echo esc_attr( $nombre_campo ); ?>"
								data-etiqueta="<?php echo esc_attr( $campo->etiqueta ); ?>"
								maxlength="190" <?php echo $campo->requerido ? 'required' : ''; ?>>
						</label>
					<?php endif; ?>

				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php // Trampa para bots: invisible, una persona nunca la rellena. ?>
		<div class="rd-hp" aria-hidden="true">
			<label>No rellenar
				<input type="text" name="rd_website" tabindex="-1" autocomplete="off">
			</label>
		</div>

		<label class="rd-check rd-legal">
			<input type="checkbox" name="consentimiento" value="1" required>
			<span>
				<?php
				printf(
					/* translators: %s: enlace a la política de privacidad. */
					esc_html__( 'He leído y acepto la %s.', 'reservasdoscar' ),
					'<a href="' . esc_url( rd_privacidad_url() ) . '" target="_blank" rel="noopener">'
						. esc_html__( 'política de privacidad', 'reservasdoscar' ) . '</a>'
				);
				?>
			</span>
		</label>

		<div class="rd-error" id="rd-datos-error" role="alert"></div>

		<button type="submit" class="rd-btn rd-btn-primary rd-btn-block" id="rd-confirmar">
			<?php esc_html_e( 'Confirmar reserva', 'reservasdoscar' ); ?>
		</button>
	</form>
</div>
