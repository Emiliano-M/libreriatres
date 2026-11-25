<?php
/**
 * Hero de la home.
 *
 * @package Libreria_Tres
 */

$hero_banner_file = LIBRERIA_TRES_DIR . '/assets/img/hero-banner.jpg';
$hero_banner_url  = LIBRERIA_TRES_URI . '/assets/img/hero-banner.jpg';
if ( file_exists( $hero_banner_file ) ) {
	$hero_banner_url = add_query_arg( 'v', (string) filemtime( $hero_banner_file ), $hero_banner_url );
}
?>
<section class="hero">
	<div class="hero__banner">
		<h1 class="screen-reader-text">
			<?php esc_html_e( 'Todo lo que necesitás, en un solo lugar. Tu aliado para estudiar, trabajar y crear.', 'libreriatres' ); ?>
		</h1>

		<img
			class="hero__banner-img"
			src="<?php echo esc_url( $hero_banner_url ); ?>"
			alt="<?php esc_attr_e( 'Todo lo que necesitás, en un solo lugar. Tu aliado para estudiar, trabajar y crear.', 'libreriatres' ); ?>"
			width="1024"
			height="516"
			fetchpriority="high"
		>

		<div class="hero__overlay">
			<div class="hero__cta">
				<?php
				echo libreriatres_whatsapp_link( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					__( '¡Hola! Estoy mirando la web de Libreria Tres y quiero consultar por productos.', 'libreriatres' )
				);
				?>
			</div>
			<ul class="hero__chips">
				<li><?php esc_html_e( 'Envíos a todo el país', 'libreriatres' ); ?></li>
				<li><?php esc_html_e( 'Pickup en el local', 'libreriatres' ); ?></li>
				<li><?php esc_html_e( 'Impresiones a medida', 'libreriatres' ); ?></li>
			</ul>
		</div>
	</div>
</section>
