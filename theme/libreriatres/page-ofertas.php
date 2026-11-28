<?php
/**
 * Categoría dinámica de Ofertas (/ofertas/): muestra todos los productos con descuento activo.
 *
 * @package Libreria_Tres
 */

get_header();

$libreriatres_paged   = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$libreriatres_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'date'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$libreriatres_sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? array_filter( array_map( 'absint', wc_get_product_ids_on_sale() ) ) : array();

$libreriatres_query = null;

if ( ! empty( $libreriatres_sale_ids ) ) {
	$libreriatres_args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'post__in'            => $libreriatres_sale_ids,
		'posts_per_page'      => 16,
		'paged'               => $libreriatres_paged,
		'ignore_sticky_posts' => true,
		'tax_query'           => array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => 'exclude-from-catalog',
				'operator' => 'NOT IN',
			),
		),
	);

	switch ( $libreriatres_orderby ) {
		case 'price':
			$libreriatres_args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$libreriatres_args['orderby']  = 'meta_value_num';
			$libreriatres_args['order']    = 'ASC';
			break;
		case 'price-desc':
			$libreriatres_args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$libreriatres_args['orderby']  = 'meta_value_num';
			$libreriatres_args['order']    = 'DESC';
			break;
		case 'title':
			$libreriatres_args['orderby'] = 'title';
			$libreriatres_args['order']   = 'ASC';
			break;
		default:
			$libreriatres_orderby         = 'date';
			$libreriatres_args['orderby'] = 'date';
			$libreriatres_args['order']   = 'DESC';
			break;
	}

	$libreriatres_query = new WP_Query( $libreriatres_args );
}

$libreriatres_total    = $libreriatres_query ? (int) $libreriatres_query->found_posts : 0;
$libreriatres_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/productos/' );
?>

<div class="container page-wrap page-wrap--woo">
	<?php
	if ( function_exists( 'woocommerce_output_all_notices' ) ) {
		woocommerce_output_all_notices();
	}
	?>

	<header class="woocommerce-products-header">
		<h1 class="woocommerce-products-header__title page-title"><?php esc_html_e( 'Ofertas', 'libreriatres' ); ?></h1>
		<div class="shop-hero">
			<p><?php esc_html_e( 'Todos los productos con descuento disponible en Librería Tres. Se actualiza automáticamente con nuestras promos vigentes.', 'libreriatres' ); ?></p>
		</div>
	</header>

	<?php if ( $libreriatres_query && $libreriatres_query->have_posts() ) : ?>
		<div class="offers-toolbar">
			<p class="woocommerce-result-count">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: cantidad de productos con descuento. */
						_n( 'Mostrando %d producto con descuento', 'Mostrando %d productos con descuento', $libreriatres_total, 'libreriatres' ),
						$libreriatres_total
					)
				);
				?>
			</p>

			<form class="woocommerce-ordering" method="get">
				<select name="orderby" class="orderby" aria-label="<?php esc_attr_e( 'Ordenar ofertas', 'libreriatres' ); ?>" onchange="this.form.submit()">
					<option value="date" <?php selected( $libreriatres_orderby, 'date' ); ?>><?php esc_html_e( 'Más recientes', 'libreriatres' ); ?></option>
					<option value="price" <?php selected( $libreriatres_orderby, 'price' ); ?>><?php esc_html_e( 'Precio: menor a mayor', 'libreriatres' ); ?></option>
					<option value="price-desc" <?php selected( $libreriatres_orderby, 'price-desc' ); ?>><?php esc_html_e( 'Precio: mayor a menor', 'libreriatres' ); ?></option>
					<option value="title" <?php selected( $libreriatres_orderby, 'title' ); ?>><?php esc_html_e( 'Nombre A–Z', 'libreriatres' ); ?></option>
				</select>
			</form>
		</div>

		<div class="products-grid">
			<?php
			while ( $libreriatres_query->have_posts() ) :
				$libreriatres_query->the_post();
				wc_get_template_part( 'content', 'product' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>

		<?php
		if ( $libreriatres_query->max_num_pages > 1 ) :
			$libreriatres_links = paginate_links(
				array(
					'total'     => $libreriatres_query->max_num_pages,
					'current'   => $libreriatres_paged,
					'type'      => 'array',
					'prev_text' => '‹',
					'next_text' => '›',
				)
			);
			if ( $libreriatres_links ) :
				?>
				<nav class="pagination" aria-label="<?php esc_attr_e( 'Paginación de ofertas', 'libreriatres' ); ?>">
					<ul>
						<?php foreach ( $libreriatres_links as $libreriatres_link ) : ?>
							<li><?php echo wp_kses_post( $libreriatres_link ); ?></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<?php
			endif;
		endif;
		?>
	<?php else : ?>
		<div class="offers-empty">
			<p><?php esc_html_e( 'Por ahora no hay productos con descuento activos. ¡Explorá todo el catálogo o escribinos por WhatsApp para consultar por combos!', 'libreriatres' ); ?></p>
			<div class="offers-empty__actions">
				<a class="btn btn--outline" href="<?php echo esc_url( $libreriatres_shop_url ); ?>">
					<?php esc_html_e( 'Ver todos los productos', 'libreriatres' ); ?>
				</a>
				<?php
				echo libreriatres_whatsapp_link( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					__( '¡Hola! Quiero consultar por ofertas y combos disponibles en Librería Tres.', 'libreriatres' )
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
