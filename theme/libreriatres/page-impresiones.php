<?php
/**
 * Plantilla de la landing de Servicio de Impresiones (/impresiones/).
 *
 * @package Libreria_Tres
 */

get_header();
?>

<div class="container page-wrap">
	<article <?php post_class( 'single print-landing' ); ?>>
		<header class="single__head print-landing__head">
			<h1 class="page-title"><?php esc_html_e( 'Servicio de Impresiones', 'libreriatres' ); ?></h1>
			<p class="print-landing__lead">
				<?php esc_html_e( '¿Necesitás imprimir tus archivos? ¡Nosotros te ayudamos!', 'libreriatres' ); ?>
			</p>
		</header>

		<div class="single__content single__content--wide print-landing__body">
			<div class="print-landing__grid">
				<section class="print-card print-card--steps" aria-labelledby="impresiones-pasos">
					<h2 id="impresiones-pasos" class="print-card__title">
						<?php esc_html_e( '¿Cómo solicitar una impresión?', 'libreriatres' ); ?>
					</h2>

					<ol class="print-steps">
						<li>
							<span class="print-steps__num" aria-hidden="true">1</span>
							<p><?php esc_html_e( 'Enviá tu archivo y te cotizamos el trabajo según la cantidad de páginas del archivo.', 'libreriatres' ); ?></p>
						</li>
						<li>
							<span class="print-steps__num" aria-hidden="true">2</span>
							<p><?php esc_html_e( 'Una vez aprobado el presupuesto, solicitamos una seña del 50% para confirmar el pedido o el pago completo.', 'libreriatres' ); ?></p>
						</li>
						<li>
							<span class="print-steps__num" aria-hidden="true">3</span>
							<p><?php esc_html_e( 'Retirá tu pedido y aboná el saldo restante al momento de la entrega.', 'libreriatres' ); ?></p>
						</li>
					</ol>

					<div class="print-card__cta">
						<?php
						$libreriatres_print_wa  = add_query_arg(
							'text',
							rawurlencode( __( '¡Hola! Quiero solicitar una impresión y enviar mi archivo para cotizar.', 'libreriatres' ) ),
							'https://wa.me/' . libreriatres_whatsapp_number()
						);
						$libreriatres_print_cat = get_term_link( 'impresiones', 'product_cat' );
						if ( is_wp_error( $libreriatres_print_cat ) || ! is_string( $libreriatres_print_cat ) ) {
							$libreriatres_print_cat = home_url( '/categoria-producto/impresiones/' );
						}
						?>
						<a class="btn btn--whatsapp" href="<?php echo esc_url( $libreriatres_print_wa ); ?>" target="_blank" rel="noopener" data-wa="1">
							<span class="btn__icon" aria-hidden="true"><?php echo libreriatres_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="btn__label"><?php esc_html_e( 'Enviar archivo por WhatsApp', 'libreriatres' ); ?></span>
						</a>
						<a class="btn btn--outline" href="<?php echo esc_url( $libreriatres_print_cat ); ?>">
							<span class="btn__icon" aria-hidden="true"><?php echo libreriatres_icon( 'printer', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="btn__label"><?php esc_html_e( 'Ver precios de impresiones', 'libreriatres' ); ?></span>
						</a>
					</div>
				</section>

				<section class="print-card print-card--info" aria-labelledby="impresiones-info">
					<h2 id="impresiones-info" class="print-card__title">
						<?php esc_html_e( 'Información importante', 'libreriatres' ); ?>
					</h2>

					<ul class="print-info-list">
						<li><?php esc_html_e( 'Recomendamos enviar los archivos en formato PDF y listos para imprimir.', 'libreriatres' ); ?></li>
						<li><?php esc_html_e( 'El tamaño que ves en pantalla no siempre coincide con el tamaño impreso. Si necesitás una medida específica, aclarala al realizar tu pedido.', 'libreriatres' ); ?></li>
						<li><?php esc_html_e( 'La calidad de impresión depende del archivo recibido.', 'libreriatres' ); ?></li>
						<li><?php esc_html_e( 'Las ediciones y modificaciones de archivos tienen un costo adicional.', 'libreriatres' ); ?></li>
						<li><?php esc_html_e( 'Las fotos de DNI o cédulas pueden imprimirse en un tamaño diferente al original. Recomendamos enviar un escaneo.', 'libreriatres' ); ?></li>
					</ul>
				</section>
			</div>

			<p class="print-landing__closing">
				<?php esc_html_e( '¡Gracias por elegir Librería Tres!', 'libreriatres' ); ?>
			</p>
		</div>
	</article>
</div>

<?php
get_footer();
