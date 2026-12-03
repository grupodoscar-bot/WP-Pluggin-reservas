<?php
/**
 * Selector de imagen reutilizable, apoyado en la mediateca de WordPress.
 *
 * Espera:
 *   $foto_id  ID del adjunto actual (0 si no hay)
 *   $campo    nombre del input (por defecto "foto_id")
 *   $titulo   etiqueta a mostrar
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

$campo  = isset( $campo ) ? $campo : 'foto_id';
$titulo = isset( $titulo ) ? $titulo : __( 'Imagen (opcional)', 'reservasdoscar' );
$url    = $foto_id ? wp_get_attachment_image_url( $foto_id, 'thumbnail' ) : '';
?>
<div class="rd-media" data-campo="<?php echo esc_attr( $campo ); ?>">
	<label><?php echo esc_html( $titulo ); ?></label>

	<div class="rd-media-prev">
		<?php if ( $url ) : ?>
			<img src="<?php echo esc_url( $url ); ?>" alt="">
		<?php endif; ?>
	</div>

	<input type="hidden" name="<?php echo esc_attr( $campo ); ?>" value="<?php echo (int) $foto_id; ?>" class="rd-media-id">

	<button type="button" class="button rd-media-elegir"><?php esc_html_e( 'Elegir imagen', 'reservasdoscar' ); ?></button>
	<button type="button" class="button-link rd-media-quitar" <?php echo $foto_id ? '' : 'hidden'; ?>>
		<?php esc_html_e( 'Quitar', 'reservasdoscar' ); ?>
	</button>
</div>
