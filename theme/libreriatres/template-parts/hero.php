<?php
/**
 * Hero de la home: hoja de cuaderno rayada con elementos de libreria en 3D animados.
 *
 * @package Libreria_Tres
 */

$libreriatres_hero_asset = function ( $file ) {
	$path = LIBRERIA_TRES_DIR . '/assets/img/hero/' . $file;
	$url  = LIBRERIA_TRES_URI . '/assets/img/hero/' . $file;
	if ( file_exists( $path ) ) {
		$url = add_query_arg( 'v', (string) filemtime( $path ), $url );
	}
	return $url;
};

$libreriatres_props = array(
	array(
		'key'   => 'cinta-rosa',
		'file'  => 'cinta-rosa.png',
		'depth' => '0.35',
	),
	array(
		'key'   => 'cinta-verde',
		'file'  => 'cinta-verde.png',
		'depth' => '0.4',
	),
	array(
		'key'   => 'regla',
		'file'  => 'regla.png',
		'depth' => '0.75',
	),
	array(
		'key'   => 'chinche',
		'file'  => 'chinche.png',
		'depth' => '1.1',
	),
	array(
		'key'   => 'lapicera',
		'file'  => 'lapicera.png',
		'depth' => '0.9',
	),
	array(
		'key'   => 'abrochadora',
		'file'  => 'abrochadora.png',
		'depth' => '0.85',
	),
	array(
		'key'   => 'clip-plateado',
		'file'  => 'clip-plateado.png',
		'depth' => '1.15',
	),
	array(
		'key'   => 'lapiz',
		'file'  => 'lapiz.png',
		'depth' => '0.95',
	),
	array(
		'key'   => 'corrector',
		'file'  => 'corrector.png',
		'depth' => '0.8',
	),
	array(
		'key'   => 'cartuchera',
		'file'  => 'cartuchera.png',
		'depth' => '0.7',
	),
);
?>
<section class="hero" data-hero-3d>
	<div class="hero__stage">
		<div class="hero__props" aria-hidden="true">
			<?php foreach ( $libreriatres_props as $libreriatres_prop ) : ?>
				<div class="hero__prop hero__prop--<?php echo esc_attr( $libreriatres_prop['key'] ); ?>" data-depth="<?php echo esc_attr( $libreriatres_prop['depth'] ); ?>">
					<img
						class="hero__prop-img"
						src="<?php echo esc_url( $libreriatres_hero_asset( $libreriatres_prop['file'] ) ); ?>"
						alt=""
						decoding="async"
					>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="hero__center">
			<div class="hero__heading-wrap">
				<svg class="hero__burst" viewBox="0 0 46 56" fill="none" aria-hidden="true" focusable="false">
					<path d="M10 10L34 20" stroke="#e45c92" stroke-width="4.5" stroke-linecap="round"/>
					<path d="M4 28L31 30" stroke="#e45c92" stroke-width="4.5" stroke-linecap="round"/>
					<path d="M12 46L35 39" stroke="#e45c92" stroke-width="4.5" stroke-linecap="round"/>
				</svg>

				<h1 class="hero__title">
					<span class="hero__title-line hero__title-line--sans"><span class="hero__highlight"><?php esc_html_e( 'Todo lo que', 'libreriatres' ); ?></span></span>
					<span class="hero__title-line hero__title-line--serif"><?php esc_html_e( 'necesitás,', 'libreriatres' ); ?></span>
					<span class="hero__title-line hero__title-line--serif"><?php esc_html_e( 'en un solo lugar', 'libreriatres' ); ?></span>
				</h1>

				<svg class="hero__underline" viewBox="0 0 280 20" fill="none" aria-hidden="true" focusable="false">
					<path d="M6 14C78 4 198 3 274 13" stroke="#eb6ea0" stroke-width="5.5" stroke-linecap="round"/>
				</svg>

				<div class="hero__butterfly-group" data-depth="1.25" aria-hidden="true">
					<img
						class="hero__butterfly"
						src="<?php echo esc_url( $libreriatres_hero_asset( 'mariposa.png' ) ); ?>"
						alt=""
						fetchpriority="high"
					>
					<img
						class="hero__trail"
						src="<?php echo esc_url( $libreriatres_hero_asset( 'rastro-mariposa.png' ) ); ?>"
						alt=""
						decoding="async"
					>
				</div>
			</div>

			<div class="hero__cta">
				<?php
				echo libreriatres_whatsapp_link( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					__( '¡Hola! Estoy mirando la web de Libreria Tres y quiero consultar por productos.', 'libreriatres' )
				);
				?>
			</div>

			<ul class="hero__chips">
				<li>
					<span class="hero__chip-icon" aria-hidden="true"><?php echo libreriatres_icon( 'truck', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span><?php esc_html_e( 'Envíos a todo el país', 'libreriatres' ); ?></span>
				</li>
				<li>
					<span class="hero__chip-icon" aria-hidden="true">
						<svg class="icon icon--store" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="M3 9.5 4.8 4h14.4L21 9.5"/>
							<path d="M3 9.5a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 4 0 2.5 2.5 0 0 0 4 0 2.5 2.5 0 0 0 5 0"/>
							<path d="M5 12v8h14v-8"/>
							<path d="M10 20v-5h4v5"/>
						</svg>
					</span>
					<span><?php esc_html_e( 'Pickup en el local', 'libreriatres' ); ?></span>
				</li>
				<li>
					<span class="hero__chip-icon" aria-hidden="true"><?php echo libreriatres_icon( 'printer', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span><?php esc_html_e( 'Impresiones a medida', 'libreriatres' ); ?></span>
				</li>
			</ul>
		</div>
	</div>
</section>
