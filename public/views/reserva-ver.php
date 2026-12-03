<?php
/**
 * Pantalla que ve el cliente al abrir el enlace de su email: detalle de la
 * reserva y, si está permitido, botón de cancelar.
 *
 * @var string $token
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s       = RD_Settings::all();
$reserva = RD_Data::reserva_por_token( $token );

if ( ! $reserva ) :
	?>
	<div class="rd-aviso rd-aviso-error">
		<h3><?php esc_html_e( 'Reserva no encontrada', 'reservasdoscar' ); ?></h3>
		<p><?php esc_html_e( 'El enlace no es válido o la reserva ya no existe. Revisa el email de confirmación.', 'reservasdoscar' ); ?></p>
		<a class="rd-btn rd-btn-primary" href="<?php echo esc_url( rd_booking_url() ); ?>">
			<?php esc_html_e( 'Hacer una reserva nueva', 'reservasdoscar' ); ?>
		</a>
	</div>
	<?php
	return;
endif;

$inicio    = new DateTimeImmutable( $reserva->inicio, rd_timezone() );
$fin       = new DateTimeImmutable( $reserva->fin, rd_timezone() );
$pasada    = $inicio <= rd_now();
$cancelada = 'cancelada' === $reserva->estado;
$cancelable = ! $pasada && ! $cancelada && ! empty( $s['permitir_cancelacion'] );
$extra     = $reserva->campos_extra ? json_decode( $reserva->campos_extra, true ) : array();
?>
<div class="rd-reserva-ver" id="rd-reserva-ver" data-token="<?php echo esc_attr( $reserva->token_gestion ); ?>">

	<div class="rd-estado rd-estado-<?php echo $cancelada ? 'cancelada' : ( $pasada ? 'pasada' : 'ok' ); ?>">
		<?php if ( $cancelada ) : ?>
			<?php echo rd_icon( 'x', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php esc_html_e( 'Reserva cancelada', 'reservasdoscar' ); ?>
		<?php elseif ( $pasada ) : ?>
			<?php echo rd_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php esc_html_e( 'Reserva ya realizada', 'reservasdoscar' ); ?>
		<?php else : ?>
			<?php echo rd_icon( 'check', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php esc_html_e( 'Reserva confirmada', 'reservasdoscar' ); ?>
		<?php endif; ?>
	</div>

	<h2><?php echo esc_html( $s['nombre'] ); ?></h2>

	<table class="rd-detalle">
		<tr>
			<td><?php esc_html_e( 'Fecha', 'reservasdoscar' ); ?></td>
			<td><b><?php echo esc_html( wp_date( get_option( 'date_format' ), $inicio->getTimestamp() ) ); ?></b></td>
		</tr>
		<tr>
			<td><?php esc_html_e( 'Hora', 'reservasdoscar' ); ?></td>
			<td><b><?php echo esc_html( $inicio->format( 'H:i' ) . ' - ' . $fin->format( 'H:i' ) ); ?></b></td>
		</tr>
		<tr>
			<td><?php echo esc_html( RD_Settings::label_servicio() ); ?></td>
			<td><?php echo esc_html( $reserva->servicio_nombre ); ?></td>
		</tr>
		<tr>
			<td><?php echo esc_html( RD_Settings::label_recurso() ); ?></td>
			<td><?php echo esc_html( $reserva->recurso_nombre ); ?></td>
		</tr>
		<tr>
			<td><?php esc_html_e( 'A nombre de', 'reservasdoscar' ); ?></td>
			<td><?php echo esc_html( $reserva->cliente_nombre ); ?></td>
		</tr>
		<?php if ( ! empty( $s['mostrar_precio'] ) && null !== $reserva->precio ) : ?>
			<tr>
				<td><?php esc_html_e( 'Precio', 'reservasdoscar' ); ?></td>
				<td><b><?php echo esc_html( rd_money( $reserva->precio ) ); ?></b></td>
			</tr>
		<?php endif; ?>
		<?php if ( is_array( $extra ) ) : ?>
			<?php foreach ( $extra as $k => $v ) : ?>
				<tr>
					<td><?php echo esc_html( $k ); ?></td>
					<td><?php echo esc_html( is_array( $v ) ? implode( ', ', $v ) : $v ); ?></td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
	</table>

	<?php if ( $cancelable ) : ?>
		<button type="button" class="rd-btn rd-btn-danger rd-btn-block" id="rd-cancelar">
			<?php esc_html_e( 'Cancelar mi reserva', 'reservasdoscar' ); ?>
		</button>
		<p class="rd-muted rd-small"><?php esc_html_e( 'Si cancelas, el hueco quedará libre para otra persona.', 'reservasdoscar' ); ?></p>
	<?php elseif ( ! $cancelada && ! $pasada ) : ?>
		<p class="rd-muted">
			<?php esc_html_e( 'Para cambiar o cancelar esta reserva, ponte en contacto con nosotros.', 'reservasdoscar' ); ?>
			<?php if ( $s['telefono'] ) : ?>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $s['telefono'] ) ); ?>"><?php echo esc_html( $s['telefono'] ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>

	<div class="rd-error" id="rd-cancel-error" role="alert"></div>

	<p><a href="<?php echo esc_url( rd_booking_url() ); ?>"><?php esc_html_e( '← Volver a reservar', 'reservasdoscar' ); ?></a></p>
</div>
