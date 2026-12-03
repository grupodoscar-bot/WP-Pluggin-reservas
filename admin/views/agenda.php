<?php
/**
 * Agenda: vista de día (una columna por recurso) y vista de semana.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$tz    = rd_timezone();
$ahora = rd_now();
$hoy   = $ahora->format( 'Y-m-d' );

$vista = isset( $_GET['vista'] ) && 'semana' === $_GET['vista'] ? 'semana' : 'dia'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$fecha = isset( $_GET['fecha'] ) ? sanitize_text_field( wp_unslash( $_GET['fecha'] ) ) : $hoy; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) ) {
	$fecha = $hoy;
}

$dia = new DateTimeImmutable( $fecha . ' 00:00:00', $tz );

// Un "profesional" sólo ve su recurso; el filtro manual se ignora para él.
$forzado  = RD_Roles::current_recurso_id();
$filtro   = $forzado ? $forzado : absint( $_GET['recurso_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$recursos = RD_Data::recursos();

$recursos_mostrar = $filtro
	? array_values( array_filter( $recursos, function ( $r ) use ( $filtro ) { return (int) $r->id === $filtro; } ) )
	: $recursos;

// Rango según la vista.
if ( 'semana' === $vista ) {
	$inicio_rango = $dia->modify( 'monday this week' );
	$fin_rango    = $inicio_rango->modify( '+7 days' );
	$paso         = 7;
} else {
	$inicio_rango = $dia;
	$fin_rango    = $dia->modify( '+1 day' );
	$paso         = 1;
}

$reservas = RD_Data::reservas_entre(
	$inicio_rango->format( 'Y-m-d H:i:s' ),
	$fin_rango->format( 'Y-m-d H:i:s' ),
	$filtro
);

$cierres = RD_Data::cierres_entre(
	$inicio_rango->format( 'Y-m-d H:i:s' ),
	$fin_rango->format( 'Y-m-d H:i:s' )
);

// Estadísticas rápidas del rango.
$minutos  = 0;
$clientes = array();
foreach ( $reservas as $r ) {
	if ( 'cancelada' === $r->estado ) {
		continue;
	}
	$minutos                            += ( strtotime( $r->fin ) - strtotime( $r->inicio ) ) / 60;
	$clientes[ $r->cliente_email ?: $r->id ] = true;
}

$url_base = admin_url( 'admin.php?page=rd-agenda' );
$qs       = function ( $extra = array() ) use ( $url_base, $vista, $fecha, $filtro ) {
	$args = array( 'vista' => $vista, 'fecha' => $fecha );
	if ( $filtro ) {
		$args['recurso_id'] = $filtro;
	}
	return add_query_arg( array_merge( $args, $extra ), $url_base );
};

$dias_nombre = rd_dias_semana();
$dias_corto  = rd_dias_semana( true );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Agenda', 'reservasdoscar' ); ?></h1>

	<div class="rd-toolbar">
		<div class="rd-view-toggle">
			<a href="<?php echo esc_url( $qs( array( 'vista' => 'dia' ) ) ); ?>" class="<?php echo 'dia' === $vista ? 'rd-on' : ''; ?>">
				<?php esc_html_e( 'Día', 'reservasdoscar' ); ?>
			</a>
			<a href="<?php echo esc_url( $qs( array( 'vista' => 'semana' ) ) ); ?>" class="<?php echo 'semana' === $vista ? 'rd-on' : ''; ?>">
				<?php esc_html_e( 'Semana', 'reservasdoscar' ); ?>
			</a>
		</div>

		<a class="button" href="<?php echo esc_url( $qs( array( 'fecha' => $dia->modify( '-' . $paso . ' days' )->format( 'Y-m-d' ) ) ) ); ?>">‹</a>

		<form method="get" class="rd-inline">
			<input type="hidden" name="page" value="rd-agenda">
			<input type="hidden" name="vista" value="<?php echo esc_attr( $vista ); ?>">
			<?php if ( $filtro && ! $forzado ) : ?>
				<input type="hidden" name="recurso_id" value="<?php echo (int) $filtro; ?>">
			<?php endif; ?>
			<input type="date" name="fecha" value="<?php echo esc_attr( $fecha ); ?>" onchange="this.form.submit()">
		</form>

		<a class="button" href="<?php echo esc_url( $qs( array( 'fecha' => $dia->modify( '+' . $paso . ' days' )->format( 'Y-m-d' ) ) ) ); ?>">›</a>
		<a class="button" href="<?php echo esc_url( $qs( array( 'fecha' => $hoy ) ) ); ?>"><?php esc_html_e( 'Hoy', 'reservasdoscar' ); ?></a>
	</div>

	<p class="rd-subtitle">
		<?php if ( 'semana' === $vista ) : ?>
			<?php
			printf(
				/* translators: 1: fecha de inicio, 2: fecha de fin. */
				esc_html__( 'Semana del %1$s al %2$s', 'reservasdoscar' ),
				esc_html( $inicio_rango->format( 'd/m' ) ),
				esc_html( $inicio_rango->modify( '+6 days' )->format( 'd/m/Y' ) )
			);
			?>
		<?php else : ?>
			<?php echo esc_html( $dias_nombre[ (int) $dia->format( 'N' ) ] . ' ' . $dia->format( 'd/m/Y' ) ); ?>
			<?php if ( $fecha === $hoy ) : ?>
				<span class="rd-badge rd-badge-info"><?php esc_html_e( 'Hoy', 'reservasdoscar' ); ?></span>
			<?php endif; ?>
		<?php endif; ?>
	</p>

	<?php if ( ! $recursos ) : ?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'Todavía no hay nada que mostrar: crea al menos un recurso.', 'reservasdoscar' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=rd-recursos' ) ); ?>"><?php esc_html_e( 'Crear ahora', 'reservasdoscar' ); ?></a>
			</p>
		</div>
		</div>
		<?php
		return;
	endif;
	?>

	<div class="rd-stats">
		<div class="rd-stat">
			<span class="rd-stat-val"><?php echo (int) count( $reservas ); ?></span>
			<span class="rd-stat-lbl"><?php esc_html_e( 'Reservas', 'reservasdoscar' ); ?></span>
		</div>
		<div class="rd-stat">
			<span class="rd-stat-val"><?php echo esc_html( sprintf( '%dh %02dm', intdiv( (int) $minutos, 60 ), (int) $minutos % 60 ) ); ?></span>
			<span class="rd-stat-lbl"><?php esc_html_e( 'Tiempo ocupado', 'reservasdoscar' ); ?></span>
		</div>
		<div class="rd-stat">
			<span class="rd-stat-val"><?php echo (int) count( $clientes ); ?></span>
			<span class="rd-stat-lbl"><?php esc_html_e( 'Clientes', 'reservasdoscar' ); ?></span>
		</div>
	</div>

	<?php if ( ! $forzado && count( $recursos ) > 1 ) : ?>
		<div class="rd-filtros">
			<a href="<?php echo esc_url( $qs( array( 'recurso_id' => false ) ) ); ?>" class="rd-pill <?php echo ! $filtro ? 'rd-on' : ''; ?>">
				<?php esc_html_e( 'Todos', 'reservasdoscar' ); ?>
			</a>
			<?php foreach ( $recursos as $r ) : ?>
				<a href="<?php echo esc_url( $qs( array( 'recurso_id' => (int) $r->id ) ) ); ?>"
					class="rd-pill <?php echo $filtro === (int) $r->id ? 'rd-on' : ''; ?>">
					<?php echo esc_html( $r->nombre ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( 'semana' === $vista ) : ?>

		<?php
		$por_dia = array();
		foreach ( $reservas as $r ) {
			$por_dia[ substr( $r->inicio, 0, 10 ) ][] = $r;
		}
		?>
		<div class="rd-semana">
			<?php for ( $i = 0; $i < 7; $i++ ) : ?>
				<?php
				$d     = $inicio_rango->modify( '+' . $i . ' days' );
				$clave = $d->format( 'Y-m-d' );
				$items = $por_dia[ $clave ] ?? array();
				?>
				<div class="rd-dia-col <?php echo $clave === $hoy ? 'rd-es-hoy' : ''; ?>">
					<a class="rd-dia-head" href="<?php echo esc_url( $qs( array( 'vista' => 'dia', 'fecha' => $clave ) ) ); ?>">
						<span class="rd-dow"><?php echo esc_html( $dias_corto[ (int) $d->format( 'N' ) ] ); ?></span>
						<span class="rd-num"><?php echo (int) $d->format( 'd' ); ?></span>
						<?php if ( $items ) : ?>
							<span class="rd-count"><?php echo (int) count( $items ); ?></span>
						<?php endif; ?>
					</a>
					<div class="rd-dia-body">
						<?php if ( ! $items ) : ?>
							<p class="rd-vacio-txt">—</p>
						<?php else : ?>
							<?php foreach ( $items as $rv ) : ?>
								<div class="rd-item rd-<?php echo esc_attr( $rv->estado ); ?>" style="--rd-svc:<?php echo esc_attr( $rv->servicio_color ); ?>">
									<b><?php echo esc_html( mysql2date( 'H:i', $rv->inicio ) ); ?></b>
									<span><?php echo esc_html( $rv->cliente_nombre ); ?></span>
									<small><?php echo esc_html( $rv->servicio_nombre . ' · ' . $rv->recurso_nombre ); ?></small>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endfor; ?>
		</div>

	<?php else : ?>

		<?php
		// Rango horario: de 8 a 22 por defecto, ampliado si hay reservas fuera.
		$hora_ini = 8;
		$hora_fin = 22;
		foreach ( $reservas as $r ) {
			$h_ini = (int) mysql2date( 'G', $r->inicio );
			$h_fin = (int) mysql2date( 'G', $r->fin ) + ( (int) mysql2date( 'i', $r->fin ) > 0 ? 1 : 0 );
			$hora_ini = min( $hora_ini, $h_ini );
			$hora_fin = max( $hora_fin, $h_fin );
		}
		$hora_ini = max( 0, $hora_ini );
		$hora_fin = min( 24, $hora_fin );

		$slot        = max( 15, (int) RD_Settings::get( 'slot_min' ) );
		$filas       = (int) ( ( $hora_fin - $hora_ini ) * 60 / $slot );
		$alto_fila   = 42;

		// Reservas agrupadas por recurso y por hueco de inicio.
		$por_recurso = array();
		foreach ( $reservas as $r ) {
			$por_recurso[ (int) $r->recurso_id ][] = $r;
		}
		?>

		<div class="rd-agenda-wrap">
			<div class="rd-agenda" style="grid-template-columns: 68px repeat(<?php echo (int) count( $recursos_mostrar ); ?>, minmax(150px, 1fr))">

				<div class="rd-celda rd-head rd-corner"></div>
				<?php foreach ( $recursos_mostrar as $r ) : ?>
					<div class="rd-celda rd-head">
						<?php echo esc_html( $r->nombre ); ?>
						<?php if ( (int) $r->capacidad > 1 ) : ?>
							<small>·<?php echo (int) $r->capacidad; ?></small>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php for ( $f = 0; $f < $filas; $f++ ) : ?>
					<?php
					$mins      = $f * $slot;
					$hh        = $hora_ini + intdiv( $mins, 60 );
					$mm        = $mins % 60;
					$en_hora   = 0 === $mm;
					$slot_ini  = $dia->setTime( $hh, $mm, 0 );
					$slot_fin  = $slot_ini->modify( '+' . $slot . ' minutes' );
					?>

					<div class="rd-celda rd-hora <?php echo $en_hora ? 'rd-marca' : ''; ?>">
						<?php echo $en_hora ? esc_html( sprintf( '%02d:%02d', $hh, $mm ) ) : ''; ?>
					</div>

					<?php foreach ( $recursos_mostrar as $rec ) : ?>
						<?php
						$rid     = (int) $rec->id;
						$cerrado = false;
						foreach ( $cierres as $c ) {
							if ( null !== $c->recurso_id && (int) $c->recurso_id !== $rid ) {
								continue;
							}
							$cs = new DateTimeImmutable( $c->fecha_inicio, $tz );
							$ce = new DateTimeImmutable( $c->fecha_fin, $tz );
							if ( $cs < $slot_fin && $ce > $slot_ini ) {
								$cerrado = true;
								break;
							}
						}

						$aqui = array();
						foreach ( $por_recurso[ $rid ] ?? array() as $rv ) {
							$ri = new DateTimeImmutable( $rv->inicio, $tz );
							if ( $ri >= $slot_ini && $ri < $slot_fin ) {
								$aqui[] = $rv;
							}
						}
						?>
						<div class="rd-celda <?php echo $en_hora ? 'rd-marca' : ''; ?> <?php echo $cerrado ? 'rd-cerrado' : ''; ?>">
							<?php foreach ( $aqui as $rv ) : ?>
								<?php
								$ri    = new DateTimeImmutable( $rv->inicio, $tz );
								$rf    = new DateTimeImmutable( $rv->fin, $tz );
								$dur   = ( $rf->getTimestamp() - $ri->getTimestamp() ) / 60;
								$alto  = max( 36, ( $dur / $slot ) * $alto_fila - 4 );
								$clase = $rf <= $ahora ? 'rd-pasada' : ( $ri <= $ahora ? 'rd-curso' : 'rd-futura' );
								?>
								<div class="rd-item rd-<?php echo esc_attr( $rv->estado ); ?> <?php echo esc_attr( $clase ); ?>"
									style="--rd-svc:<?php echo esc_attr( $rv->servicio_color ); ?>;height:<?php echo (int) $alto; ?>px"
									title="<?php echo esc_attr( $rv->cliente_nombre . ' · ' . $rv->cliente_email . ' · ' . $rv->cliente_telefono ); ?>">
									<b><?php echo esc_html( $ri->format( 'H:i' ) ); ?></b>
									<span><?php echo esc_html( $rv->cliente_nombre ); ?></span>
									<small><?php echo esc_html( $rv->servicio_nombre ); ?></small>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>

				<?php endfor; ?>
			</div>
		</div>

	<?php endif; ?>
</div>
