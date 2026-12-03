<?php
/**
 * Plantillas "Moderno" y "Clásico": reserva guiada en pasos.
 *   1. Servicio  2. Recurso (si hay varios)  3. Día y hora  4. Datos
 *
 * Comparte el calendario y el paso de datos con la plantilla de bares; lo que
 * cambia es la presentación en pasos.
 *
 * @var array    $settings
 * @var object[] $servicios
 * @var array    $recursos_por_servicio
 * @var object[] $campos
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s              = $settings;
$label_recurso  = RD_Settings::label_recurso();
$label_servicio = RD_Settings::label_servicio();
?>
<div class="rd-booking rd-booking-pasos" id="rd-booking"
	data-modo="pasos"
	data-privacidad="<?php echo esc_url( rd_privacidad_url() ); ?>">

	<ol class="rd-stepper" id="rd-stepper">
		<li class="rd-step rd-step-on" data-paso="1"><span class="rd-step-num">1</span><?php echo esc_html( $label_servicio ); ?></li>
		<li class="rd-step" data-paso="2"><span class="rd-step-num">2</span><?php echo esc_html( $label_recurso ); ?></li>
		<li class="rd-step" data-paso="3"><span class="rd-step-num">3</span><?php esc_html_e( 'Día y hora', 'reservasdoscar' ); ?></li>
		<li class="rd-step" data-paso="4"><span class="rd-step-num">4</span><?php esc_html_e( 'Datos', 'reservasdoscar' ); ?></li>
	</ol>

	<!-- PASO 1: servicio -->
	<section class="rd-panel" data-panel="1">
		<h3><?php echo esc_html( $label_servicio ); ?></h3>
		<div class="rd-opciones">
			<?php foreach ( $servicios as $sv ) : ?>
				<button type="button" class="rd-opcion" data-servicio="<?php echo (int) $sv->id; ?>" style="--rd-svc:<?php echo esc_attr( $sv->color ); ?>">
					<strong><?php echo esc_html( $sv->nombre ); ?></strong>
					<?php if ( $sv->descripcion ) : ?>
						<span class="rd-opcion-desc"><?php echo esc_html( $sv->descripcion ); ?></span>
					<?php endif; ?>
					<span class="rd-opcion-meta">
						<?php
						/* translators: %d: minutos de duración. */
						printf( esc_html__( '%d min', 'reservasdoscar' ), (int) $sv->duracion_min );
						?>
						<?php if ( ! empty( $s['mostrar_precio'] ) && null !== $sv->precio ) : ?>
							· <?php echo esc_html( rd_money( $sv->precio ) ); ?>
						<?php endif; ?>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- PASO 2: recurso -->
	<section class="rd-panel" data-panel="2" hidden>
		<h3><?php echo esc_html( $label_recurso ); ?></h3>
		<div class="rd-opciones" id="rd-opciones-recurso"></div>
		<p class="rd-muted"><?php esc_html_e( 'Si te da igual, elige "Cualquiera" y asignamos el primero libre.', 'reservasdoscar' ); ?></p>
	</section>

	<!-- PASO 3: día y hora -->
	<section class="rd-panel" data-panel="3" hidden>
		<div class="rd-cal-wrap">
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

			<div class="rd-slots">
				<div class="rd-slots-head" id="rd-selected-date-text"><?php esc_html_e( 'Elige un día', 'reservasdoscar' ); ?></div>
				<div class="rd-slots-grid" id="rd-slots-grid"></div>
			</div>
		</div>

		<div class="rd-error" id="rd-error" role="alert"></div>

		<?php // El flujo por pasos reutiliza los mismos ids que la plantilla de bares. ?>
		<select id="rd-servicio" hidden></select>
		<select id="rd-recurso" hidden></select>
		<select id="rd-hora" hidden></select>

		<button type="button" class="rd-btn rd-btn-primary rd-btn-block" id="rd-continuar" disabled>
			<?php esc_html_e( 'Continuar', 'reservasdoscar' ); ?>
		</button>
	</section>

	<!-- PASO 4: datos -->
	<?php include RD_PATH . 'public/views/partials/datos-cliente.php'; ?>
</div>
