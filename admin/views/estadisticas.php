<?php
/**
 * Estadísticas con Chart.js: reservas por día, servicios más pedidos,
 * franjas horarias e ingresos por semana.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$resumen   = RD_Data::stats_resumen( 30 );
$por_dia   = RD_Data::stats_por_dia( 30 );
$top_svc   = RD_Data::stats_top_servicios( 90 );
$por_hora  = RD_Data::stats_por_hora( 90 );
$ingresos  = RD_Data::stats_ingresos_semana( 12 );
$acento    = RD_Settings::get( 'color_principal' );
$mostrar_precio = (bool) RD_Settings::get( 'mostrar_precio' );

$datos = array(
	'acento'   => $acento,
	'dias'     => array(
		'labels' => array_map( function ( $d ) { return mysql2date( 'd/m', $d->fecha ); }, $por_dia ),
		'data'   => array_map( function ( $d ) { return (int) $d->total; }, $por_dia ),
	),
	'servicios' => array(
		'labels' => wp_list_pluck( $top_svc, 'nombre' ),
		'data'   => array_map( 'intval', wp_list_pluck( $top_svc, 'total' ) ),
		'colors' => wp_list_pluck( $top_svc, 'color' ),
	),
	'horas'    => array(
		'labels' => array_map( function ( $h ) { return sprintf( '%02d h', (int) $h->hora ); }, $por_hora ),
		'data'   => array_map( function ( $h ) { return (int) $h->total; }, $por_hora ),
	),
	'ingresos' => array(
		'labels' => array_map( function ( $w ) { return mysql2date( 'd/m', $w->inicio_semana ); }, $ingresos ),
		'data'   => array_map( function ( $w ) { return (float) $w->ingresos; }, $ingresos ),
	),
);
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Estadísticas', 'reservasdoscar' ); ?></h1>
	<p class="rd-subtitle"><?php esc_html_e( 'Datos de los últimos 30 y 90 días.', 'reservasdoscar' ); ?></p>

	<div class="rd-stats">
		<div class="rd-stat">
			<span class="rd-stat-val"><?php echo (int) $resumen['ok']; ?></span>
			<span class="rd-stat-lbl"><?php esc_html_e( 'Reservas (30 días)', 'reservasdoscar' ); ?></span>
		</div>
		<div class="rd-stat">
			<span class="rd-stat-val"><?php echo (int) $resumen['clientes']; ?></span>
			<span class="rd-stat-lbl"><?php esc_html_e( 'Clientes únicos', 'reservasdoscar' ); ?></span>
		</div>
		<?php if ( $mostrar_precio && $resumen['ingresos'] > 0 ) : ?>
			<div class="rd-stat">
				<span class="rd-stat-val"><?php echo esc_html( rd_money( $resumen['ingresos'] ) ); ?></span>
				<span class="rd-stat-lbl"><?php esc_html_e( 'Ingresos (30 días)', 'reservasdoscar' ); ?></span>
			</div>
		<?php endif; ?>
		<?php if ( $resumen['can'] > 0 ) : ?>
			<div class="rd-stat">
				<span class="rd-stat-val"><?php echo (int) $resumen['can']; ?></span>
				<span class="rd-stat-lbl"><?php esc_html_e( 'Canceladas (30 días)', 'reservasdoscar' ); ?></span>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $por_dia && ! $top_svc ) : ?>
		<div class="notice notice-info"><p><?php esc_html_e( 'Todavía no hay datos suficientes. Vuelve cuando tengas algunas reservas.', 'reservasdoscar' ); ?></p></div>
		</div>
		<?php
		return;
	endif;
	?>

	<div class="rd-grid-2">
		<div class="rd-card">
			<h2><?php esc_html_e( 'Reservas por día · últimos 30 días', 'reservasdoscar' ); ?></h2>
			<div class="rd-chart"><canvas id="rd-chart-dias"></canvas></div>
		</div>

		<div class="rd-card">
			<h2>
				<?php
				printf(
					/* translators: %s: etiqueta del servicio. */
					esc_html__( '%s más pedidos · 90 días', 'reservasdoscar' ),
					esc_html( RD_Settings::label_servicio() )
				);
				?>
			</h2>
			<div class="rd-chart"><canvas id="rd-chart-servicios"></canvas></div>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Franjas horarias · 90 días', 'reservasdoscar' ); ?></h2>
			<div class="rd-chart"><canvas id="rd-chart-horas"></canvas></div>
		</div>

		<?php if ( $mostrar_precio ) : ?>
			<div class="rd-card">
				<h2><?php esc_html_e( 'Ingresos por semana · 12 semanas', 'reservasdoscar' ); ?></h2>
				<div class="rd-chart"><canvas id="rd-chart-ingresos"></canvas></div>
			</div>
		<?php endif; ?>
	</div>

	<script type="application/json" id="rd-stats-data"><?php echo wp_json_encode( $datos ); ?></script>
</div>
