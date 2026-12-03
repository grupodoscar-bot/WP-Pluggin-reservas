<?php
/**
 * Ficha pública del negocio: portada, contacto, servicios, horarios y mapa.
 *
 * @var array  $settings
 * @var object[] $servicios
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$s        = $settings;
$logo     = RD_Settings::image_url( 'logo_id', 'medium' );
$cover    = RD_Settings::image_url( 'cover_id', 'full' );
$has_dir  = ! empty( $s['mostrar_direccion'] ) && ! empty( $s['direccion'] );
$has_wa   = ! empty( $s['whatsapp'] );
$has_ig   = ! empty( $s['instagram'] );
$ig_url   = $has_ig ? 'https://instagram.com/' . ltrim( $s['instagram'], '@' ) : '';
$wa_url   = $has_wa ? 'https://wa.me/' . preg_replace( '/[^\d]/', '', $s['whatsapp'] ) : '';
$maps_url = $has_dir ? RD_Geocode::maps_url( $s['direccion'] ) : '';

// Mapa: geocodificamos una vez y queda en caché. Si no se puede situar la
// dirección no se pinta mapa, que es mejor que enseñar el mundo entero.
$coords    = $has_dir ? RD_Geocode::address( $s['direccion'] ) : null;
$map_embed = $coords ? RD_Geocode::embed_url( $coords ) : '';

$horarios = array();
if ( ! empty( $s['mostrar_horarios'] ) ) {
	foreach ( RD_Data::horarios() as $h ) {
		if ( null === $h->recurso_id ) {
			$horarios[ (int) $h->dia_semana ][] = substr( $h->hora_inicio, 0, 5 ) . ' - ' . substr( $h->hora_fin, 0, 5 );
		}
	}
}
$dias_nombre = rd_dias_semana();
$hoy_dow     = (int) rd_now()->format( 'N' );
?>

<?php if ( $cover ) : ?>
	<section class="rd-hero rd-hero-cover" style="background-image:linear-gradient(180deg,rgba(11,18,32,.15) 0%,rgba(11,18,32,.85) 100%),url('<?php echo esc_url( $cover ); ?>')">
		<div class="rd-hero-inner">
			<?php if ( $logo ) : ?>
				<div class="rd-hero-logo"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $s['nombre'] ); ?>"></div>
			<?php endif; ?>
			<h2><?php echo esc_html( $s['nombre'] ); ?></h2>
			<?php if ( ! empty( $s['descripcion'] ) ) : ?>
				<p class="rd-lead"><?php echo esc_html( $s['descripcion'] ); ?></p>
			<?php endif; ?>
		</div>
	</section>
<?php else : ?>
	<section class="rd-hero rd-hero-plain">
		<?php if ( $logo ) : ?>
			<div class="rd-hero-logo"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $s['nombre'] ); ?>"></div>
		<?php else : ?>
			<div class="rd-hero-logo rd-hero-letter"><?php echo esc_html( mb_strtoupper( mb_substr( $s['nombre'], 0, 1 ) ) ); ?></div>
		<?php endif; ?>
		<h2><?php echo esc_html( $s['nombre'] ); ?></h2>
		<?php if ( ! empty( $s['descripcion'] ) ) : ?>
			<p class="rd-lead"><?php echo esc_html( $s['descripcion'] ); ?></p>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ( $s['telefono'] || $s['email_contacto'] || $has_dir || $has_ig || $has_wa ) : ?>
<div class="rd-chips">
	<?php if ( $s['telefono'] ) : ?>
		<a class="rd-chip" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $s['telefono'] ) ); ?>">
			<?php echo rd_icon( 'phone', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $s['telefono'] ); ?>
		</a>
	<?php endif; ?>

	<?php if ( $has_wa ) : ?>
		<a class="rd-chip rd-chip-wa" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">
			<?php echo rd_brand( 'whatsapp', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			WhatsApp
		</a>
	<?php endif; ?>

	<?php if ( $s['email_contacto'] ) : ?>
		<a class="rd-chip" href="mailto:<?php echo esc_attr( $s['email_contacto'] ); ?>">
			<?php echo rd_icon( 'mail', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $s['email_contacto'] ); ?>
		</a>
	<?php endif; ?>

	<?php if ( $has_ig ) : ?>
		<a class="rd-chip rd-chip-ig" href="<?php echo esc_url( $ig_url ); ?>" target="_blank" rel="noopener">
			<?php echo rd_brand( 'instagram', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $s['instagram'] ); ?>
		</a>
	<?php endif; ?>

	<?php if ( $has_dir ) : ?>
		<a class="rd-chip" href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener">
			<?php echo rd_icon( 'map-pin', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $s['direccion'] ); ?>
		</a>
	<?php endif; ?>
</div>
<?php endif; ?>

<?php if ( 'bares' !== $s['plantilla'] && $servicios ) : ?>
<div class="rd-section-title"><?php esc_html_e( 'Servicios disponibles', 'reservasdoscar' ); ?></div>
<div class="rd-servicios">
	<?php foreach ( $servicios as $sv ) : ?>
		<div class="rd-servicio-card" style="--rd-svc:<?php echo esc_attr( $sv->color ); ?>">
			<h3><?php echo esc_html( $sv->nombre ); ?></h3>
			<?php if ( $sv->descripcion ) : ?>
				<p><?php echo esc_html( $sv->descripcion ); ?></p>
			<?php endif; ?>
			<div class="rd-servicio-meta">
				<span><?php echo rd_icon( 'clock', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php
					/* translators: %d: minutos de duración. */
					printf( esc_html__( '%d min', 'reservasdoscar' ), (int) $sv->duracion_min );
					?>
				</span>
				<?php if ( ! empty( $s['mostrar_precio'] ) && null !== $sv->precio ) : ?>
					<span class="rd-precio"><?php echo esc_html( rd_money( $sv->precio ) ); ?></span>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ( $horarios || $has_dir ) : ?>
<div class="rd-info-grid">
	<?php if ( $horarios ) : ?>
		<div class="rd-info-card">
			<h3><?php echo rd_icon( 'clock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Horario de apertura', 'reservasdoscar' ); ?></h3>
			<table class="rd-horas">
				<?php for ( $d = 1; $d <= 7; $d++ ) : ?>
					<tr class="<?php echo $hoy_dow === $d ? 'rd-hoy' : ''; ?>">
						<td><?php echo esc_html( $dias_nombre[ $d ] ); ?></td>
						<td>
							<?php
							echo isset( $horarios[ $d ] )
								? esc_html( implode( ' / ', $horarios[ $d ] ) )
								: '<span class="rd-muted">' . esc_html__( 'Cerrado', 'reservasdoscar' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
							?>
						</td>
					</tr>
				<?php endfor; ?>
			</table>
		</div>
	<?php endif; ?>

	<?php if ( $has_dir ) : ?>
		<div class="rd-info-card">
			<h3><?php echo rd_icon( 'map-pin', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ubicación', 'reservasdoscar' ); ?></h3>
			<p><?php echo esc_html( $s['direccion'] ); ?></p>
			<?php if ( $map_embed ) : ?>
				<iframe class="rd-map"
					src="<?php echo esc_url( $map_embed ); ?>"
					title="<?php echo esc_attr( sprintf( /* translators: %s: nombre del negocio. */ __( 'Mapa de %s', 'reservasdoscar' ), $s['nombre'] ) ); ?>"
					loading="lazy"
					referrerpolicy="no-referrer"></iframe>
			<?php endif; ?>
			<a class="rd-btn rd-btn-ghost" href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener">
				<?php echo rd_icon( 'external', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'Abrir en Maps', 'reservasdoscar' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>
<?php endif; ?>
