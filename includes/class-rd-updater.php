<?php
/**
 * Actualizaciones desde GitHub.
 *
 * Usa el mecanismo nativo de WordPress (cabecera "Update URI" + filtro
 * update_plugins_{hostname}, disponible desde WP 5.8), así que no hace falta
 * ninguna librería externa ni que el cliente instale nada más.
 *
 * Flujo: publicas una release en GitHub con etiqueta v1.0.1 → WordPress
 * consulta la API, ve que hay una versión mayor que la instalada y muestra
 * "Hay una nueva versión disponible" en Plugins, con su botón de actualizar.
 *
 * Para repositorios privados, define en wp-config.php:
 *   define( 'RD_GITHUB_TOKEN', 'ghp_...' );
 *
 * @package ReservasDoscar
 */

defined( 'ABSPATH' ) || exit;

class RD_Updater {

	/**
	 * Repositorio en formato "usuario/repositorio".
	 * CAMBIA ESTO por el tuyo, y que coincida con la cabecera Update URI
	 * del archivo principal del plugin.
	 */
	const REPO = 'grupodoscar-bot/WP-Pluggin-reservas';

	/** Cuánto se cachea la respuesta de GitHub (su API limita a 60 peticiones/hora). */
	const CACHE = 6 * HOUR_IN_SECONDS;

	const TRANSIENT = 'rd_github_release';

	public static function init() {
		// El nombre del filtro lo marca el host de la cabecera Update URI.
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );

		// Ficha de "Ver detalles" con el changelog de la release.
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 20, 3 );

		// El zip de GitHub trae un nombre de carpeta distinto; hay que corregirlo.
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );

		// Botón para forzar la comprobación sin esperar a la caché.
		add_action( 'admin_post_rd_buscar_update', array( __CLASS__, 'force_check' ) );
	}

	/**
	 * Devuelve a WordPress los datos de la versión disponible, o false si ya
	 * está actualizado.
	 *
	 * @param array|false $update      Respuesta previa de otro filtro.
	 * @param array       $plugin_data Cabeceras del plugin.
	 * @param string      $plugin_file Ruta relativa del plugin.
	 * @return array|false
	 */
	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( RD_BASENAME !== $plugin_file ) {
			return $update;
		}

		$release = self::get_release();
		if ( ! $release ) {
			return $update;
		}

		// Sin versión nueva no devolvemos nada: WordPress no avisará.
		if ( ! version_compare( $release['version'], RD_VERSION, '>' ) ) {
			return $update;
		}

		return array(
			'slug'         => dirname( RD_BASENAME ),
			'version'      => $release['version'],
			'url'          => $plugin_data['PluginURI'] ?? '',
			'package'      => $release['zip'],
			'requires'     => $plugin_data['RequiresWP'] ?? '',
			'requires_php' => $plugin_data['RequiresPHP'] ?? '',
		);
	}

	/**
	 * Ficha de detalles del plugin (la ventana de "Ver detalles").
	 */
	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}
		if ( empty( $args->slug ) || dirname( RD_BASENAME ) !== $args->slug ) {
			return $result;
		}

		$release = self::get_release();
		if ( ! $release ) {
			return $result;
		}

		$datos = get_plugin_data( RD_FILE, false, false );

		return (object) array(
			'name'          => $datos['Name'],
			'slug'          => dirname( RD_BASENAME ),
			'version'       => $release['version'],
			'author'        => $datos['Author'],
			'homepage'      => $datos['PluginURI'],
			'download_link' => $release['zip'],
			'last_updated'  => $release['fecha'],
			'sections'      => array(
				'description' => wpautop( esc_html( $datos['Description'] ) ),
				'changelog'   => self::markdown_basico( $release['notas'] ),
			),
		);
	}

	/**
	 * El zip de GitHub se descomprime en una carpeta tipo "repo-a1b2c3d" o
	 * "reservasdoscar-1.0.1". WordPress instalaría el plugin ahí y lo
	 * duplicaría, así que la renombramos a la carpeta real del plugin.
	 */
	public static function fix_folder( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;

		if ( empty( $extra['plugin'] ) || RD_BASENAME !== $extra['plugin'] ) {
			return $source;
		}

		$deseado = trailingslashit( $remote_source ) . dirname( RD_BASENAME );

		if ( trailingslashit( $source ) === trailingslashit( $deseado ) ) {
			return $source;
		}

		if ( $wp_filesystem->move( $source, $deseado, true ) ) {
			return trailingslashit( $deseado );
		}

		return new WP_Error( 'rd_rename', __( 'No se pudo preparar la carpeta del plugin para actualizarlo.', 'reservasdoscar' ) );
	}

	/** Borra la caché y vuelve a la pantalla de plugins. */
	public static function force_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'No tienes permisos para hacer esto.', 'reservasdoscar' ), 403 );
		}
		check_admin_referer( 'rd_buscar_update' );

		delete_transient( self::TRANSIENT );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	/* ------------------------------------------------------------- Internos */

	/**
	 * Última release publicada en GitHub.
	 *
	 * @return array|null ['version','zip','notas','fecha']
	 */
	private static function get_release() {
		$cache = get_transient( self::TRANSIENT );
		if ( is_array( $cache ) ) {
			return $cache['version'] ? $cache : null;
		}

		$res = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => self::headers(),
			)
		);

		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			// Cacheamos el fallo poco rato para no castigar a GitHub ni al sitio.
			set_transient( self::TRANSIENT, array( 'version' => '' ), 30 * MINUTE_IN_SECONDS );
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			set_transient( self::TRANSIENT, array( 'version' => '' ), 30 * MINUTE_IN_SECONDS );
			return null;
		}

		// Las borradores y las prereleases no se ofrecen a los clientes.
		if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			set_transient( self::TRANSIENT, array( 'version' => '' ), self::CACHE );
			return null;
		}

		$release = array(
			'version' => ltrim( (string) $data['tag_name'], 'vV' ),
			'zip'     => self::zip_url( $data ),
			'notas'   => (string) ( $data['body'] ?? '' ),
			'fecha'   => (string) ( $data['published_at'] ?? '' ),
		);

		set_transient( self::TRANSIENT, $release, self::CACHE );
		return $release;
	}

	/**
	 * Preferimos un zip subido como adjunto de la release (lo genera la acción
	 * de GitHub y ya trae la carpeta bien nombrada). Si no hay, caemos al
	 * zipball automático del repositorio.
	 */
	private static function zip_url( array $data ) {
		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			if ( ! empty( $asset['browser_download_url'] ) && '.zip' === substr( $asset['name'], -4 ) ) {
				return $asset['browser_download_url'];
			}
		}
		return (string) ( $data['zipball_url'] ?? '' );
	}

	private static function headers() {
		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'ReservasDoscar/' . RD_VERSION,
		);

		// Repositorio privado: el token va en wp-config.php, nunca en la base de datos.
		if ( defined( 'RD_GITHUB_TOKEN' ) && RD_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . RD_GITHUB_TOKEN;
		}

		return $headers;
	}

	/** Convierte lo justo del Markdown de las notas de la release a HTML. */
	private static function markdown_basico( $texto ) {
		$texto = esc_html( $texto );
		$texto = preg_replace( '/^### (.+)$/m', '<h4>$1</h4>', $texto );
		$texto = preg_replace( '/^## (.+)$/m', '<h3>$1</h3>', $texto );
		$texto = preg_replace( '/^[\*\-] (.+)$/m', '<li>$1</li>', $texto );
		$texto = preg_replace( '/(<li>.*<\/li>)/s', '<ul>$1</ul>', $texto );
		$texto = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $texto );
		return wpautop( $texto );
	}
}
