<?php
/**
 * Licencia anual con Stripe Checkout.
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s        = RD_Settings::all();
$info     = RD_Settings::license_info();
$webhook  = rest_url( RD_Rest::NS . '/stripe-webhook' );
$estados  = array(
	'unlimited' => array( 'rd-badge-info', __( 'Sin límite', 'reservasdoscar' ) ),
	'active'    => array( 'rd-badge-ok', __( 'Activa', 'reservasdoscar' ) ),
	'expiring'  => array( 'rd-badge-warn', __( 'Caduca pronto', 'reservasdoscar' ) ),
	'expired'   => array( 'rd-badge-off', __( 'Caducada', 'reservasdoscar' ) ),
);
?>
<div class="wrap rd-wrap">

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Licencia', 'reservasdoscar' ); ?></h1>

	<div class="rd-grid-form">

		<div class="rd-card">
			<h2><?php esc_html_e( 'Estado', 'reservasdoscar' ); ?></h2>

			<p>
				<span class="rd-badge <?php echo esc_attr( $estados[ $info['status'] ][0] ); ?>">
					<?php echo esc_html( $estados[ $info['status'] ][1] ); ?>
				</span>
			</p>

			<?php if ( $info['end'] ) : ?>
				<p>
					<?php
					printf(
						/* translators: %s: fecha de caducidad. */
						esc_html__( 'Válida hasta el %s.', 'reservasdoscar' ),
						'<b>' . esc_html( wp_date( get_option( 'date_format' ), $info['end']->getTimestamp() ) ) . '</b>'
					);
					?>
					<?php if ( null !== $info['days_left'] && 'expired' !== $info['status'] ) : ?>
						<br>
						<span class="rd-muted">
							<?php
							/* translators: %d: días restantes. */
							printf( esc_html( _n( 'Quedan %d día.', 'Quedan %d días.', (int) $info['days_left'], 'reservasdoscar' ) ), (int) $info['days_left'] );
							?>
						</span>
					<?php endif; ?>
				</p>
			<?php else : ?>
				<p class="rd-muted"><?php esc_html_e( 'No hay ninguna licencia activada. Las reservas funcionan con normalidad.', 'reservasdoscar' ); ?></p>
			<?php endif; ?>

			<?php if ( 'expired' === $info['status'] ) : ?>
				<div class="notice notice-error inline">
					<p><?php esc_html_e( 'La página pública ha dejado de aceptar reservas nuevas. Tus datos están intactos y se reactiva todo al renovar.', 'reservasdoscar' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( RD_Stripe::configured() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rd_licencia_checkout">
					<?php wp_nonce_field( 'rd_licencia_checkout' ); ?>
					<p class="submit">
						<button class="button button-primary button-hero">
							<?php
							printf(
								/* translators: %s: importe de la licencia. */
								esc_html__( 'Renovar un año · %s', 'reservasdoscar' ),
								esc_html( rd_money( $s['precio_licencia'] ) )
							);
							?>
						</button>
					</p>
					<p class="description"><?php esc_html_e( 'Pago seguro con tarjeta a través de Stripe. Al confirmarse, la licencia se amplía 365 días.', 'reservasdoscar' ); ?></p>
				</form>
			<?php else : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'Configura abajo las claves de Stripe para poder pagar la renovación desde aquí.', 'reservasdoscar' ); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<div class="rd-card">
			<h2><?php esc_html_e( 'Configuración de Stripe', 'reservasdoscar' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rd_guardar_ajustes">
				<?php wp_nonce_field( 'rd_guardar_ajustes' ); ?>

				<p>
					<label><?php esc_html_e( 'Precio de la licencia anual', 'reservasdoscar' ); ?><br>
						<input type="number" name="precio_licencia" class="small-text" min="1" value="<?php echo (int) $s['precio_licencia']; ?>">
						<?php echo esc_html( $s['moneda'] ); ?>
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Clave secreta (sk_…)', 'reservasdoscar' ); ?><br>
						<input type="password" name="stripe_sk" class="large-text" autocomplete="off" value="<?php echo esc_attr( $s['stripe_sk'] ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Clave pública (pk_…)', 'reservasdoscar' ); ?><br>
						<input type="text" name="stripe_pk" class="large-text" value="<?php echo esc_attr( $s['stripe_pk'] ); ?>">
					</label>
				</p>

				<p>
					<label><?php esc_html_e( 'Secreto del webhook (whsec_…)', 'reservasdoscar' ); ?><br>
						<input type="password" name="stripe_webhook_secret" class="large-text" autocomplete="off" value="<?php echo esc_attr( $s['stripe_webhook_secret'] ); ?>">
					</label>
				</p>

				<div class="notice notice-info inline">
					<p><b><?php esc_html_e( 'URL del webhook', 'reservasdoscar' ); ?></b></p>
					<p><code><?php echo esc_html( $webhook ); ?></code></p>
					<p class="description">
						<?php esc_html_e( 'Dala de alta en Stripe (Desarrolladores → Webhooks) suscrita al evento checkout.session.completed, y pega aquí su secreto de firma.', 'reservasdoscar' ); ?>
					</p>
				</div>

				<?php submit_button( __( 'Guardar claves', 'reservasdoscar' ) ); ?>
			</form>
		</div>
	</div>

	<div class="rd-card">
		<h2><?php esc_html_e( 'Cómo funciona', 'reservasdoscar' ); ?></h2>
		<ul class="rd-lista">
			<li><?php esc_html_e( 'Sin fecha de caducidad, el plugin funciona sin restricciones.', 'reservasdoscar' ); ?></li>
			<li><?php esc_html_e( 'Al pagar, Stripe avisa al webhook y la licencia se amplía 365 días. Si ya quedaba tiempo, se encadena desde la fecha de fin.', 'reservasdoscar' ); ?></li>
			<li><?php esc_html_e( 'Cinco días antes de caducar aparece un aviso en el panel.', 'reservasdoscar' ); ?></li>
			<li><?php esc_html_e( 'Caducada, la página pública deja de aceptar reservas nuevas, pero el panel y los datos siguen accesibles.', 'reservasdoscar' ); ?></li>
			<li><?php esc_html_e( 'El mismo pago nunca se aplica dos veces, aunque Stripe reenvíe el aviso.', 'reservasdoscar' ); ?></li>
		</ul>
	</div>
</div>
