<?php
/**
 * Clientes derivados de las reservas, con agrupación automática de duplicados.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$busqueda = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$clientes = RD_Data::clientes( $busqueda );
$mostrar_precio = (bool) RD_Settings::get( 'mostrar_precio' );
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Clientes', 'reservasdoscar' ); ?></h1>
	<p class="rd-subtitle"><?php esc_html_e( 'Se construye solo con cada reserva. La misma persona se agrupa aunque cambie el nombre o el teléfono.', 'reservasdoscar' ); ?></p>

	<form method="get" class="rd-filtros-form">
		<input type="hidden" name="page" value="rd-clientes">
		<label class="rd-grow">
			<?php esc_html_e( 'Buscar', 'reservasdoscar' ); ?>
			<input type="search" name="s" value="<?php echo esc_attr( $busqueda ); ?>" placeholder="<?php esc_attr_e( 'Nombre, email o teléfono…', 'reservasdoscar' ); ?>">
		</label>
		<button class="button"><?php esc_html_e( 'Buscar', 'reservasdoscar' ); ?></button>
		<?php if ( '' !== $busqueda ) : ?>
			<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=rd-clientes' ) ); ?>"><?php esc_html_e( 'Limpiar', 'reservasdoscar' ); ?></a>
		<?php endif; ?>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', 'rd_exportar_clientes', admin_url( 'admin-post.php' ) ), 'rd_exportar_clientes' ) ); ?>">
			<?php esc_html_e( 'Exportar a CSV', 'reservasdoscar' ); ?>
		</a>
		<span class="rd-contador">
			<?php
			/* translators: %d: número de clientes. */
			printf( esc_html( _n( '%d cliente', '%d clientes', count( $clientes ), 'reservasdoscar' ) ), (int) count( $clientes ) );
			?>
		</span>
	</form>

	<?php if ( ! $clientes ) : ?>
		<div class="notice notice-info"><p><?php esc_html_e( 'Todavía no hay clientes. Aparecerán aquí en cuanto entre la primera reserva.', 'reservasdoscar' ); ?></p></div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped rd-tabla">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Cliente', 'reservasdoscar' ); ?></th>
					<th><?php esc_html_e( 'Contacto', 'reservasdoscar' ); ?></th>
					<th><?php esc_html_e( 'Reservas', 'reservasdoscar' ); ?></th>
					<?php if ( $mostrar_precio ) : ?>
						<th><?php esc_html_e( 'Gasto', 'reservasdoscar' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Última visita', 'reservasdoscar' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $clientes as $c ) : ?>
					<?php $alias = count( $c['alt_emails'] ) + count( $c['alt_phones'] ) + count( $c['alt_names'] ); ?>
					<tr>
						<td>
							<b><?php echo esc_html( $c['cliente_nombre'] ? $c['cliente_nombre'] : __( '(sin nombre)', 'reservasdoscar' ) ); ?></b>
							<?php if ( $c['reservas_ok'] >= 3 ) : ?>
								<span class="rd-badge rd-badge-info"><?php esc_html_e( 'recurrente', 'reservasdoscar' ); ?></span>
							<?php endif; ?>
							<?php if ( $alias > 0 ) : ?>
								<br><span class="rd-muted rd-small" title="<?php echo esc_attr( implode( ' · ', array_merge( $c['alt_names'], $c['alt_emails'], $c['alt_phones'] ) ) ); ?>">
									<?php
									/* translators: %d: número de variantes del mismo cliente. */
									printf( esc_html( _n( '%d alias', '%d alias', $alias, 'reservasdoscar' ) ), (int) $alias );
									?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $c['cliente_email'] ) : ?>
								<a href="mailto:<?php echo esc_attr( $c['cliente_email'] ); ?>"><?php echo esc_html( $c['cliente_email'] ); ?></a><br>
							<?php endif; ?>
							<span class="rd-muted"><?php echo esc_html( $c['cliente_telefono'] ); ?></span>
						</td>
						<td>
							<b><?php echo (int) $c['reservas_ok']; ?></b>
							<?php if ( $c['reservas'] > $c['reservas_ok'] ) : ?>
								<span class="rd-muted rd-small">
									<?php
									/* translators: %d: reservas canceladas. */
									printf( esc_html__( '(%d canceladas)', 'reservasdoscar' ), (int) ( $c['reservas'] - $c['reservas_ok'] ) );
									?>
								</span>
							<?php endif; ?>
						</td>
						<?php if ( $mostrar_precio ) : ?>
							<td><?php echo esc_html( rd_money( $c['gasto'] ) ); ?></td>
						<?php endif; ?>
						<td><?php echo esc_html( mysql2date( 'd/m/Y', $c['ultima_visita'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
