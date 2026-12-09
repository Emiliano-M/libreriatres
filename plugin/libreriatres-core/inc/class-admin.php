<?php
/**
 * Panel de administracion y shortcodes.
 *
 * @package Libreria_Tres_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin del plugin.
 */
class Libreria_Tres_Core_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_libreriatres_reseed', array( __CLASS__, 'handle_reseed' ) );
		add_action( 'admin_post_libreriatres_instagram_test', array( __CLASS__, 'handle_instagram_test' ) );
		add_shortcode( 'libreriatres_contacto', array( __CLASS__, 'contacto_shortcode' ) );
	}

	/**
	 * Agrega el menu del plugin.
	 */
	public static function menu() {
		add_menu_page(
			'Librería Tres',
			'Librería Tres',
			'manage_options',
			'libreriatres',
			array( __CLASS__, 'render_page' ),
			'dashicons-heart',
			58
		);
	}

	/**
	 * Registra los ajustes.
	 */
	public static function register_settings() {
		$fields = array(
			'libreriatres_whatsapp',
			'libreriatres_phone',
			'libreriatres_address',
			'libreriatres_maps_url',
			'libreriatres_hours',
			'libreriatres_instagram',
		);

		foreach ( $fields as $field ) {
			register_setting(
				'libreriatres_core',
				$field,
				array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'default'           => '',
				)
			);
		}

		// Interruptor de pagos online.
		register_setting(
			'libreriatres_core',
			'libreriatres_pagos_online',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => 'no',
			)
		);

		// Token de la Graph API de Instagram.
		register_setting(
			'libreriatres_core',
			'libreriatres_instagram_token',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_instagram_token' ),
				'default'           => '',
			)
		);

		register_setting(
			'libreriatres_core',
			'libreriatres_instagram_rss',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_feed_url' ),
				'default'           => '',
			)
		);

		register_setting(
			'libreriatres_core',
			'libreriatres_instagram_version',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => 'v22.0',
			)
		);
	}

	/**
	 * Sanitiza un checkbox: "yes" o "no".
	 */
	public static function sanitize_checkbox( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * Sanitiza el token de Instagram y registra la fecha de carga para su renovacion automatica.
	 *
	 * @param mixed $value Valor enviado.
	 */
	public static function sanitize_instagram_token( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		$value = preg_replace( '/[\x{200B}-\x{200D}\x{FEFF}\s]+/u', '', $value );

		if ( $value && $value !== get_option( 'libreriatres_instagram_token', '' ) ) {
			update_option( 'libreriatres_instagram_token_refreshed', time(), false );
		}

		return $value;
	}

	/**
	 * URL de un feed. Limpia espacios y caracteres invisibles que se cuelan al pegar.
	 *
	 * @param mixed $value Valor enviado.
	 */
	public static function sanitize_feed_url( $value ) {
		$value = trim( (string) $value );
		$value = preg_replace( '/[\x{200B}-\x{200D}\x{FEFF}\s]+/u', '', $value );

		return esc_url_raw( $value );
	}

	/**
	 * Renderiza la pagina de ajustes.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$log    = get_option( 'libreriatres_core_log' );
		$error  = get_option( 'libreriatres_core_error' );
		$counts = array(
			'productos'  => wp_count_posts( 'product' )->publish,
			'categorias' => wp_count_terms( array( 'taxonomy' => 'product_cat' ) ),
			'paginas'    => wp_count_posts( 'page' )->publish,
		);
		?>
		<div class="wrap">
			<h1>Librería Tres</h1>

			<?php if ( $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ig_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( sprintf( 'Instagram: se actualizaron %d publicaciones.', (int) $_GET['ig_ok'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ig_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible">
					<p><?php echo esc_html( 'Instagram: no se pudo actualizar el feed.', 'libreriatres-core' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $log ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html__( 'Configuración aplicada. Última ejecución:', 'libreriatres-core' ); ?> <?php echo esc_html( $log ); ?></p>
				</div>
			<?php endif; ?>

			<div class="card" style="max-width:720px;padding:20px;margin-bottom:24px;">
				<h2><?php esc_html_e( 'Datos del negocio', 'libreriatres-core' ); ?></h2>
				<form method="post" action="options.php">
					<?php settings_fields( 'libreriatres_core' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="libreriatres_whatsapp"><?php esc_html_e( 'WhatsApp (con prefijo, solo dígitos)', 'libreriatres-core' ); ?></label></th>
							<td><input name="libreriatres_whatsapp" id="libreriatres_whatsapp" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_whatsapp' ) ); ?>"><p class="description"><?php esc_html_e( 'Ej: 5491178195270', 'libreriatres-core' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_phone"><?php esc_html_e( 'Teléfono visible', 'libreriatres-core' ); ?></label></th>
							<td><input name="libreriatres_phone" id="libreriatres_phone" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_phone' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_address"><?php esc_html_e( 'Dirección', 'libreriatres-core' ); ?></label></th>
							<td><input name="libreriatres_address" id="libreriatres_address" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_address' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_maps_url"><?php esc_html_e( 'Ubicación para Google Maps', 'libreriatres-core' ); ?></label></th>
							<td>
								<input name="libreriatres_maps_url" id="libreriatres_maps_url" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_maps_url' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej: Calle 1234, 9 de Abril o URL de embed de Google Maps', 'libreriatres-core' ); ?>">
								<p class="description"><?php esc_html_e( 'Opcional. Si queda vacío, el mapa usa la Dirección.', 'libreriatres-core' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_hours"><?php esc_html_e( 'Horarios', 'libreriatres-core' ); ?></label></th>
							<td><input name="libreriatres_hours" id="libreriatres_hours" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_hours' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_instagram"><?php esc_html_e( 'Instagram (usuario)', 'libreriatres-core' ); ?></label></th>
							<td><input name="libreriatres_instagram" id="libreriatres_instagram" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'libreriatres_instagram' ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Pagos online', 'libreriatres-core' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="libreriatres_pagos_online" id="libreriatres_pagos_online" value="yes" <?php checked( 'yes', get_option( 'libreriatres_pagos_online' ) ); ?>>
									<?php esc_html_e( 'Habilitar checkout con pasarela de pago (MercadoPago). Si está apagado, el pedido se cierra por WhatsApp.', 'libreriatres-core' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_instagram_rss"><?php esc_html_e( 'Feed RSS de Instagram', 'libreriatres-core' ); ?></label></th>
							<td>
								<input name="libreriatres_instagram_rss" id="libreriatres_instagram_rss" type="text" inputmode="url" class="regular-text" placeholder="https://rss.app/feeds/....xml" value="<?php echo esc_attr( get_option( 'libreriatres_instagram_rss' ) ); ?>">
								<p class="description">
									<?php esc_html_e( 'URL del feed con las publicaciones de Instagram. Una forma simple de obtenerla es crear una cuenta gratis en RSS.app, agregar la fuente de Instagram y copiar la URL del feed. Con esto la home muestra siempre las últimas publicaciones.', 'libreriatres-core' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="libreriatres_instagram_token"><?php esc_html_e( 'Token de Instagram (Recomendado)', 'libreriatres-core' ); ?></label></th>
							<td>
								<input name="libreriatres_instagram_token" id="libreriatres_instagram_token" type="text" class="regular-text" placeholder="IGAA..." autocomplete="off" value="<?php echo esc_attr( get_option( 'libreriatres_instagram_token' ) ); ?>">
								<p class="description">
									<?php esc_html_e( 'Access Token oficial de la Graph API de Instagram (Meta for Developers). Se renueva automáticamente cada 15 días para no vencer nunca y soporta fotos, carruseles y Reels.', 'libreriatres-core' ); ?>
									<?php
									$libreriatres_error = Libreria_Tres_Core_Instagram::last_error();
									if ( $libreriatres_error && ( Libreria_Tres_Core_Instagram::get_token() || Libreria_Tres_Core_Instagram::get_rss_url() ) ) {
										echo '<br><span style="color:#b32d2e">' . esc_html( $libreriatres_error ) . '</span>';
									}
									?>
								</p>
								<p>
									<?php
									$libreriatres_feed = Libreria_Tres_Core_Instagram::get_feed();
									printf(
										/* translators: %d: cantidad de publicaciones. */
										esc_html__( 'Publicaciones en el caché: %d', 'libreriatres-core' ),
										count( $libreriatres_feed )
									);
									?>
								</p>
							</td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;">
					<input type="hidden" name="action" value="libreriatres_instagram_test">
					<?php wp_nonce_field( 'libreriatres_instagram_test' ); ?>
					<?php submit_button( __( 'Probar conexión y refrescar feed', 'libreriatres-core' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="card" style="max-width:720px;padding:20px;">
				<h2><?php esc_html_e( 'Estado de la tienda', 'libreriatres-core' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: productos, 2: categorias, 3: paginas. */
						esc_html__( '%1$d productos · %2$d categorías · %3$d páginas', 'libreriatres-core' ),
						(int) $counts['productos'],
						(int) $counts['categorias'],
						(int) $counts['paginas']
					);
					?>
				</p>
				<p class="description"><?php esc_html_e( 'Reejecutar borra el contenido actual (productos, páginas, menú e imágenes) y lo vuelve a crear con los datos de ejemplo.', 'libreriatres-core' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="libreriatres_reseed">
					<?php wp_nonce_field( 'libreriatres_reseed' ); ?>
					<?php submit_button( __( 'Reejecutar configuración', 'libreriatres-core' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Procesa el reejecutar configuracion.
	 */
	public static function handle_reseed() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tenés permisos.', 'libreriatres-core' ) );
		}
		check_admin_referer( 'libreriatres_reseed' );

		delete_option( 'libreriatres_core_version' );
		Libreria_Tres_Core::bootstrap( true );

		wp_safe_redirect( admin_url( 'admin.php?page=libreriatres&reseed=1' ) );
		exit;
	}

	/**
	 * Prueba el token de Instagram y refresca el feed.
	 */
	public static function handle_instagram_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tenés permisos.', 'libreriatres-core' ) );
		}
		check_admin_referer( 'libreriatres_instagram_test' );

		$result = Libreria_Tres_Core_Instagram::test();

		if ( is_wp_error( $result ) ) {
			update_option( 'libreriatres_instagram_error', $result->get_error_message() );
			wp_safe_redirect( admin_url( 'admin.php?page=libreriatres&ig_error=1' ) );
			exit;
		}

		delete_option( 'libreriatres_instagram_error' );

		$feed = Libreria_Tres_Core_Instagram::refresh();

		if ( is_wp_error( $feed ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=libreriatres&ig_error=1' ) );
			exit;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=libreriatres&ig_ok=' . count( $feed ) ) );
		exit;
	}

	/**
	 * Shortcode de contacto: datos + formulario que deriva a WhatsApp.
	 */
	public static function contacto_shortcode() {
		$whatsapp        = preg_replace( '/\D+/', '', (string) get_option( 'libreriatres_whatsapp', '5491178195270' ) );
		$phone           = (string) get_option( 'libreriatres_phone', '11 7819 5270' );
		$address         = trim( (string) get_option( 'libreriatres_address', 'Rafael de Sanzio 5637, B1839GMG 9 de Abril, Provincia de Buenos Aires' ) );
		$maps_opt        = trim( (string) get_option( 'libreriatres_maps_url', '' ) );
		$hours           = (string) get_option( 'libreriatres_hours', 'Lunes a Sábados 14 a 22 hs' );
		$insta           = (string) get_option( 'libreriatres_instagram', 'libreria.tres' );
		$display_address = ( '' !== $maps_opt && 0 !== strpos( $maps_opt, 'http' ) ) ? $maps_opt : $address;
		$fallback_q      = '' !== $display_address ? $display_address : 'Rafael de Sanzio 5637, B1839GMG 9 de Abril, Provincia de Buenos Aires';
		$display_address = '' !== $display_address ? rtrim( $display_address, '. ' ) . '.' : '';

		if ( '' !== $maps_opt && 0 === strpos( $maps_opt, 'http' ) && ( false !== strpos( $maps_opt, 'embed' ) || false !== strpos( $maps_opt, 'output=embed' ) ) ) {
			$map_embed_url = $maps_opt;
			$map_link_url  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $fallback_q );
		} else {
			$map_query     = '' !== $maps_opt ? $maps_opt : $fallback_q;
			$map_embed_url = 'https://maps.google.com/maps?q=' . rawurlencode( $map_query ) . '&z=15&ie=UTF8&iwloc=&output=embed';
			$map_link_url  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $map_query );
		}

		ob_start();
		?>
		<div class="contact-grid">
			<div class="contact-grid__info">
				<h3><?php esc_html_e( 'Escribinos', 'libreriatres-core' ); ?></h3>
				<ul class="contact-list">
					<li><strong><?php esc_html_e( 'WhatsApp', 'libreriatres-core' ); ?></strong>: <a href="https://wa.me/<?php echo esc_attr( $whatsapp ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $phone ); ?></a></li>
					<li><strong><?php esc_html_e( 'Dirección', 'libreriatres-core' ); ?></strong>: <?php echo esc_html( $display_address ); ?></li>
					<li><strong><?php esc_html_e( 'Horarios', 'libreriatres-core' ); ?></strong>: <?php echo esc_html( $hours ); ?></li>
					<li><strong>Instagram</strong>: <a href="https://www.instagram.com/<?php echo esc_attr( ltrim( $insta, '@' ) ); ?>/" target="_blank" rel="noopener">@<?php echo esc_html( $insta ); ?></a></li>
				</ul>
			</div>

			<form class="contact-form" data-wa-form data-whatsapp="<?php echo esc_attr( $whatsapp ); ?>">
				<label>
					<span><?php esc_html_e( 'Tu nombre', 'libreriatres-core' ); ?></span>
					<input type="text" name="nombre" required>
				</label>
				<label>
					<span><?php esc_html_e( 'Tu mensaje', 'libreriatres-core' ); ?></span>
					<textarea name="mensaje" rows="5" required></textarea>
				</label>
				<button type="submit" class="btn btn--whatsapp">
					<?php esc_html_e( 'Enviar por WhatsApp', 'libreriatres-core' ); ?>
				</button>
			</form>
		</div>

		<section class="contact-map-card" aria-label="<?php esc_attr_e( 'Ubicación del local', 'libreriatres-core' ); ?>">
			<div class="contact-map-card__head">
				<div>
					<h3 class="contact-map-card__title">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
						<span><?php esc_html_e( 'Dónde encontrarnos', 'libreriatres-core' ); ?></span>
					</h3>
					<p class="contact-map-card__address"><?php echo esc_html( $display_address ); ?></p>
				</div>
				<a class="contact-map-card__link" href="<?php echo esc_url( $map_link_url ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Abrir en Google Maps', 'libreriatres-core' ); ?> &rarr;
				</a>
			</div>
			<div class="contact-map-card__frame">
				<iframe
					title="<?php esc_attr_e( 'Mapa de ubicación de Librería Tres', 'libreriatres-core' ); ?>"
					src="<?php echo esc_url( $map_embed_url ); ?>"
					loading="lazy"
					referrerpolicy="no-referrer-when-downgrade"
					allowfullscreen></iframe>
			</div>
		</section>
		<script>
		document.addEventListener('submit', function (e) {
			var form = e.target;
			if (!form.matches('[data-wa-form]')) return;
			e.preventDefault();
			var data = new FormData(form);
			var msg = '¡Hola! Soy ' + (data.get('nombre') || '') + '.\n\n' + (data.get('mensaje') || '');
			window.open('https://wa.me/' + form.getAttribute('data-whatsapp') + '?text=' + encodeURIComponent(msg), '_blank');
		});
		</script>
		<?php
		return ob_get_clean();
	}
}
