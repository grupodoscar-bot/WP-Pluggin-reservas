<?php
/**
 * Plantilla "Bares y restaurantes": todo en una pantalla.
 * Calendario a la izquierda; comensales, zona y hora a la derecha.
 *
 * @var array    $settings
 * @var object[] $servicios
 * @var object[] $recursos
 * @var array    $recursos_por_servicio
 * @var object[] $campos
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s              = $settings;
$label_recurso  = RD_Settings::label_recurso();
$label_servicio = RD_Settings::label_servicio();

// Recursos únicos (uno puede estar en varias zonas).
$recursos_unicos = array();
foreach ( $recursos_por_servicio as $lista ) {
	foreach ( $lista as $r ) {
		$recursos_unicos[ (int) $r->id ] = $r;
	}
}
ksort( $recursos_unicos );
?>
<div class="rd-booking rd-booking-bares" id="rd-booking"
	data-modo="bares"
	data-privacidad="<?php echo esc_url( rd_privacidad_url() ); ?>">

	<div class="rd-bares-grid">

		<!-- CALENDARIO -->
		<div class="rd-cal" id="rd-cal">
			<div class="rd-cal-head">
				<button type="button" id="rd-cal-prev" aria-label="<?php esc_attr_e( 'Mes anterior', 'reservasdoscar' ); ?>">
					<?php echo rd_icon( 'chevron-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</button>
				<span id="rd-cal-title">—</span>
				<button type="button" id="rd-cal-next" aria-label="<?php esc_attr_e( 'Mes siguiente', 'reservasdoscar' ); ?>">
					<?php echo rd_icon( 'chevron-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</button>
			</div>
			<div class="rd-cal-dows" id="rd-cal-dows"></div>
			<div class="rd-cal-grid" id="rd-cal-grid"></div>
		</div>

		<!-- SELECTORES -->
		<form class="rd-form" id="rd-form-slot" onsubmit="return false">
			<div class="rd-selected-date" id="rd-selected-date" hidden>
				<?php esc_html_e( 'Fecha seleccionada:', 'reservasdoscar' ); ?>
				<b id="rd-selected-date-text">—</b>
			</div>

			<div class="rd-row">
				<label>
					<span><?php echo esc_html( $label_recurso ); ?></span>
					<select id="rd-recurso" required>
						<option value=""><?php esc_html_e( 'Seleccione', 'reservasdoscar' ); ?></option>
						<?php foreach ( $recursos_unicos as $r ) : ?>
							<option value="<?php echo (int) $r->id; ?>" data-cap="<?php echo (int) $r->capacidad; ?>">
								<?php echo esc_html( $r->nombre ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<label>
					<span><?php echo esc_html( $label_servicio ); ?></span>
					<select id="rd-servicio" required disabled>
						<option value=""><?php esc_html_e( 'Seleccione', 'reservasdoscar' ); ?></option>
						<?php
						foreach ( $servicios as $sv ) :
							// Recursos admitidos: se usa para ocultar las zonas que no
							// aceptan el número de comensales elegido.
							$ids = array();
							foreach ( $recursos_por_servicio[ (int) $sv->id ] ?? array() as $r ) {
								$ids[] = (int) $r->id;
							}
							?>
							<option value="<?php echo (int) $sv->id; ?>"
								data-duracion="<?php echo (int) $sv->duracion_min; ?>"
								data-recursos="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
								<?php echo esc_html( $sv->nombre ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<label>
				<span><?php esc_html_e( 'Hora', 'reservasdoscar' ); ?></span>
				<select id="rd-hora" required disabled>
					<option value=""><?php esc_html_e( 'Seleccione', 'reservasdoscar' ); ?></option>
				</select>
			</label>

			<div class="rd-error" id="rd-error" role="alert"></div>

			<button type="button" class="rd-btn rd-btn-primary rd-btn-block" id="rd-continuar" disabled>
				<?php esc_html_e( 'Reservar', 'reservasdoscar' ); ?>
			</button>
		</form>
	</div>

	<?php
	// Segundo paso: datos del cliente. Oculto hasta pulsar Reservar.
	include RD_PATH . 'public/views/partials/datos-cliente.php';
	?>
</div>
