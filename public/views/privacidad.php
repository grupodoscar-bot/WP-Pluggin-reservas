<?php
/**
 * Política de privacidad generada con los datos legales del negocio.
 *
 * Se publica con el shortcode [reservasdoscar_privacidad]. Cubre lo que el
 * plugin trata por su cuenta: los datos que el cliente deja al reservar.
 *
 * @var array $settings
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s           = $settings;
$responsable = $s['razon_social'] ? $s['razon_social'] : $s['nombre'];
?>
<div class="rd-legal-doc">

	<h2><?php esc_html_e( 'Política de privacidad', 'reservasdoscar' ); ?></h2>

	<h3><?php esc_html_e( '1. Responsable del tratamiento', 'reservasdoscar' ); ?></h3>
	<ul>
		<li><b><?php esc_html_e( 'Responsable:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $responsable ); ?></li>
		<?php if ( $s['cif'] ) : ?>
			<li><b><?php esc_html_e( 'CIF/NIF:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $s['cif'] ); ?></li>
		<?php endif; ?>
		<?php if ( $s['direccion'] ) : ?>
			<li><b><?php esc_html_e( 'Dirección:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $s['direccion'] ); ?></li>
		<?php endif; ?>
		<?php if ( $s['email_contacto'] ) : ?>
			<li><b><?php esc_html_e( 'Email de contacto:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $s['email_contacto'] ); ?></li>
		<?php endif; ?>
		<?php if ( $s['telefono'] ) : ?>
			<li><b><?php esc_html_e( 'Teléfono:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $s['telefono'] ); ?></li>
		<?php endif; ?>
		<?php if ( $s['web'] ) : ?>
			<li><b><?php esc_html_e( 'Web:', 'reservasdoscar' ); ?></b> <?php echo esc_html( $s['web'] ); ?></li>
		<?php endif; ?>
	</ul>

	<h3><?php esc_html_e( '2. Qué datos recogemos y para qué', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'Al hacer una reserva te pedimos nombre, email y, opcionalmente, teléfono y notas. Los usamos únicamente para:', 'reservasdoscar' ); ?></p>
	<ul>
		<li><?php esc_html_e( 'Gestionar y confirmar tu reserva.', 'reservasdoscar' ); ?></li>
		<li><?php esc_html_e( 'Enviarte el email de confirmación y, si procede, el de cancelación o cambio de hora.', 'reservasdoscar' ); ?></li>
		<li><?php esc_html_e( 'Poder localizarte si surge una incidencia con tu reserva.', 'reservasdoscar' ); ?></li>
	</ul>
	<p><?php esc_html_e( 'También guardamos la fecha, la hora, tu dirección IP y el navegador desde el que aceptaste esta política, como prueba del consentimiento.', 'reservasdoscar' ); ?></p>

	<h3><?php esc_html_e( '3. Base legal', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'El tratamiento se basa en la ejecución de la reserva que solicitas y en el consentimiento que das al marcar la casilla del formulario.', 'reservasdoscar' ); ?></p>

	<h3><?php esc_html_e( '4. Cuánto tiempo los guardamos', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'Conservamos los datos de la reserva mientras sean necesarios para la relación contigo y para cumplir nuestras obligaciones legales. Después se eliminan o se anonimizan.', 'reservasdoscar' ); ?></p>

	<h3><?php esc_html_e( '5. Con quién los compartimos', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'No vendemos ni cedemos tus datos a terceros. Sólo acceden a ellos los proveedores que nos prestan servicio (alojamiento web y envío de correo), sujetos a sus propios contratos de tratamiento.', 'reservasdoscar' ); ?></p>
	<?php if ( ! empty( $s['mostrar_direccion'] ) && $s['direccion'] ) : ?>
		<p><?php esc_html_e( 'La página muestra un mapa de OpenStreetMap para indicar dónde estamos. Al cargarlo, tu navegador se conecta a ese servicio.', 'reservasdoscar' ); ?></p>
	<?php endif; ?>

	<h3><?php esc_html_e( '6. Tus derechos', 'reservasdoscar' ); ?></h3>
	<p><?php esc_html_e( 'Puedes pedirnos acceder a tus datos, rectificarlos, suprimirlos, limitar u oponerte a su tratamiento y solicitar su portabilidad. Para ejercerlos, escríbenos a la dirección de contacto indicada arriba.', 'reservasdoscar' ); ?></p>
	<p><?php esc_html_e( 'Si consideras que no hemos atendido correctamente tu solicitud, puedes reclamar ante la Agencia Española de Protección de Datos (www.aepd.es).', 'reservasdoscar' ); ?></p>

	<p class="rd-muted rd-small">
		<?php
		printf(
			/* translators: %s: fecha de la última actualización. */
			esc_html__( 'Última actualización: %s', 'reservasdoscar' ),
			esc_html( wp_date( get_option( 'date_format' ) ) )
		);
		?>
	</p>
</div>
