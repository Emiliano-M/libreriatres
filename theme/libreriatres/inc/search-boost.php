<?php
/**
 * Mejoras del buscador de productos de Libreria Tres.
 *
 * Basado en LeMaison Search Boost:
 * - Busca en titulo, descripcion, descripcion corta, SKU, categorias, etiquetas y atributos.
 * - Normaliza acentos/signos y filtra stopwords en espanol.
 * - Expande singular/plural en espanol y sinonimos de libreria, papeleria, utiles, oficina e impresiones.
 * - Fallback difuso (tolerante a errores de tipeo con Levenshtein) sobre un indice liviano en cache.
 * - Ranking por relevancia (coincidencia literal en titulo > variantes en titulo > taxonomias/SKU > difuso).
 *
 * @package Libreria_Tres
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normaliza texto a minusculas, sin acentos ni signos/apostrofes tipograficos.
 *
 * @param string $text Texto a normalizar.
 * @return string
 */
function libreriatres_normalize_text( $text ) {
	$text = (string) $text;
	if ( '' === $text ) {
		return '';
	}
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = remove_accents( $text );
	$text = mb_strtolower( $text, 'UTF-8' );
	$text = str_replace( array( '´', '’', '‘', "'", '`', '”', '“', '"' ), '', $text );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( $text );
}

/**
 * Tokeniza texto normalizado en palabras unicas utiles.
 *
 * @param string $text Texto a tokenizar.
 * @return array<int, string>
 */
function libreriatres_tokenize_text( $text ) {
	$norm = libreriatres_normalize_text( $text );
	if ( '' === $norm ) {
		return array();
	}
	$parts = preg_split( '/[^\p{L}\p{N}]+/u', $norm, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $parts ) ) {
		return array();
	}
	$tokens = array();
	foreach ( $parts as $p ) {
		if ( mb_strlen( $p, 'UTF-8' ) >= 2 ) {
			$tokens[ $p ] = true;
		}
	}
	return array_keys( $tokens );
}

/**
 * Filtra palabras conectoras muy cortas (stopwords) solo si quedan otros terminos.
 *
 * @param array<int, string> $terms Lista de terminos.
 * @return array<int, string>
 */
function libreriatres_filter_search_terms( array $terms ) {
	$stopwords  = array(
		'a', 'al', 'con', 'de', 'del', 'el', 'en', 'la', 'las',
		'lo', 'los', 'o', 'para', 'por', 'sin', 'un', 'una', 'unas', 'unos', 'y',
	);
	$meaningful = array();
	foreach ( $terms as $term ) {
		$norm = libreriatres_normalize_text( $term );
		if ( '' !== $norm && ! in_array( $norm, $stopwords, true ) ) {
			$meaningful[] = $term;
		}
	}
	return ! empty( $meaningful ) ? $meaningful : $terms;
}

/**
 * Expande un termino de busqueda con variantes singular/plural en espanol
 * y sinonimos seguros orientados al catalogo de Libreria Tres.
 *
 * @param string $term Termino de busqueda.
 * @return array<int, string>
 */
function libreriatres_expand_search_term( $term ) {
	$raw   = mb_strtolower( trim( (string) $term ), 'UTF-8' );
	$ascii = libreriatres_normalize_text( $term );

	$variants = array();
	if ( '' !== $raw ) {
		$variants[ $raw ] = true;
	}
	if ( '' !== $ascii ) {
		$variants[ $ascii ] = true;
	}

	$len = mb_strlen( $ascii, 'UTF-8' );
	if ( $len >= 3 ) {
		$last2 = mb_substr( $ascii, -2, 2, 'UTF-8' );
		$last3 = $len >= 5 ? mb_substr( $ascii, -3, 3, 'UTF-8' ) : '';
		$last1 = mb_substr( $ascii, -1, 1, 'UTF-8' );

		// Plurales terminados en -ces <-> -z (ej. lapices <-> lapiz, luces <-> luz).
		if ( 'ces' === $last3 ) {
			$variants[ mb_substr( $ascii, 0, -3, 'UTF-8' ) . 'z' ] = true;
		} elseif ( 'z' === $last1 && $len >= 3 ) {
			$variants[ mb_substr( $ascii, 0, -1, 'UTF-8' ) . 'ces' ] = true;
		}

		// Plurales terminados en -es (ej. marcadores -> marcador, resaltadores -> resaltador, colores -> color).
		if ( $len >= 5 && 'es' === $last2 ) {
			$variants[ mb_substr( $ascii, 0, -2, 'UTF-8' ) ] = true;
			$variants[ mb_substr( $ascii, 0, -1, 'UTF-8' ) ] = true;
		} elseif ( $len >= 4 && 's' === $last1 && 'ss' !== $last2 ) {
			// Plurales terminados en -s (sin cortar palabras en -ss como "strass" o "express").
			$variants[ mb_substr( $ascii, 0, -1, 'UTF-8' ) ] = true;
		}
	}

	// Sinonimos de dominio para libreria, papeleria, utiles escolares, oficina, manualidades e impresiones.
	$synonyms_map = array(
		'lapicera'    => array( 'boligrafo', 'birome', 'pluma' ),
		'boligrafo'   => array( 'lapicera', 'birome' ),
		'birome'      => array( 'lapicera', 'boligrafo' ),
		'fibron'      => array( 'marcador', 'fibra', 'rotulador' ),
		'marcador'    => array( 'fibron', 'fibra', 'resaltador', 'rotulador' ),
		'fibra'       => array( 'marcador', 'fibron' ),
		'resaltador'  => array( 'marcador', 'destacador', 'fluor' ),
		'destacador'  => array( 'resaltador', 'marcador' ),
		'lapiz'       => array( 'portamina', 'portaminas', 'grafito' ),
		'portamina'   => array( 'lapiz', 'portaminas', 'mina' ),
		'portaminas'  => array( 'lapiz', 'portamina', 'mina' ),
		'goma'        => array( 'borrador' ),
		'borrador'    => array( 'goma' ),
		'sacapunta'   => array( 'sacapuntas', 'afilalapiz' ),
		'sacapuntas'  => array( 'sacapunta', 'afilalapiz' ),
		'corrector'   => array( 'liquid', 'liquid paper', 'tippex' ),
		'liquid'      => array( 'corrector' ),
		'plasticola'  => array( 'pegamento', 'adhesivo', 'cola', 'voligoma', 'boligoma' ),
		'voligoma'    => array( 'pegamento', 'adhesivo', 'plasticola', 'cola' ),
		'boligoma'    => array( 'pegamento', 'adhesivo', 'plasticola', 'voligoma' ),
		'pegamento'   => array( 'adhesivo', 'plasticola', 'voligoma', 'cola' ),
		'adhesivo'    => array( 'pegamento', 'plasticola', 'cinta' ),
		'cinta'       => array( 'scotch', 'adhesiva', 'enmascarar' ),
		'scotch'      => array( 'cinta', 'adhesiva' ),
		'abrochadora' => array( 'engrapadora', 'broche', 'grampa' ),
		'engrapadora' => array( 'abrochadora', 'grampa' ),
		'broche'      => array( 'grampa', 'clip', 'abrochadora' ),
		'grampa'      => array( 'broche', 'abrochadora' ),
		'cuaderno'    => array( 'libreta', 'anotador', 'block', 'bloc' ),
		'libreta'     => array( 'cuaderno', 'anotador', 'agenda' ),
		'anotador'    => array( 'cuaderno', 'libreta', 'block', 'bloc' ),
		'block'       => array( 'bloc', 'cuaderno', 'anotador', 'hoja' ),
		'bloc'        => array( 'block', 'cuaderno', 'anotador', 'hoja' ),
		'hoja'        => array( 'repuesto', 'resma', 'papel', 'folio' ),
		'resma'       => array( 'papel', 'hoja' ),
		'repuesto'    => array( 'hoja', 'carpeta' ),
		'carpeta'     => array( 'bibliorato', 'folio', 'archivador', 'separador' ),
		'bibliorato'  => array( 'carpeta', 'archivador' ),
		'cartuchera'  => array( 'estuche', 'neceser' ),
		'estuche'     => array( 'cartuchera' ),
		'mochila'     => array( 'bolso', 'morral' ),
		'tijera'      => array( 'cuter', 'cutter', 'trincheta' ),
		'cuter'       => array( 'cutter', 'trincheta', 'tijera' ),
		'cutter'      => array( 'cuter', 'trincheta', 'tijera' ),
		'trincheta'   => array( 'cuter', 'cutter' ),
		'regla'       => array( 'escuadra', 'transportador', 'geometria' ),
		'escuadra'    => array( 'regla', 'geometria' ),
		'compas'      => array( 'geometria', 'regla' ),
		'postit'      => array( 'post it', 'nota adhesiva', 'banderita', 'senalador' ),
		'banderita'   => array( 'senalador', 'nota adhesiva', 'post it' ),
		'impresion'   => array( 'fotocopia', 'copia', 'anillado', 'plastificado' ),
		'fotocopia'   => array( 'impresion', 'copia' ),
		'anillado'    => array( 'encuadernado', 'espiralado', 'impresion' ),
		'tempera'     => array( 'acrilico', 'acuarela', 'pintura' ),
		'acrilico'    => array( 'tempera', 'pintura', 'acuarela' ),
		'acuarela'    => array( 'tempera', 'pintura', 'acrilico' ),
		'plastilina'  => array( 'masa', 'porcelana' ),
		'crayola'     => array( 'crayon', 'cera' ),
		'crayon'      => array( 'crayola', 'cera' ),
		'folio'       => array( 'funda', 'carpeta' ),
		'etiqueta'    => array( 'rotulo', 'sticker', 'autoadhesivo' ),
		'sticker'     => array( 'etiqueta', 'calcomania', 'autoadhesivo' ),
		'globo'       => array( 'cotillon', 'fiesta', 'cumpleanos' ),
		'vela'        => array( 'cotillon', 'bengala', 'cumpleanos' ),
	);

	// Buscar sinonimos tanto sobre la forma base como sobre la version singularizada.
	$base_keys = array_keys( $variants );
	foreach ( $base_keys as $key ) {
		if ( isset( $synonyms_map[ $key ] ) ) {
			foreach ( $synonyms_map[ $key ] as $syn ) {
				$variants[ $syn ] = true;
			}
		}
	}

	return array_slice( array_keys( $variants ), 0, 10 );
}

/**
 * Determina si una WP_Query corresponde al buscador de productos de la tienda.
 *
 * @param WP_Query $wp_query Consulta actual.
 * @return bool
 */
function libreriatres_is_boosted_product_search( $wp_query ) {
	if ( ! ( $wp_query instanceof WP_Query ) ) {
		return false;
	}

	$q         = $wp_query->query_vars;
	$post_type = isset( $q['post_type'] ) ? $q['post_type'] : '';

	if ( ! empty( $q['libreriatres_product_search'] ) ) {
		return true;
	}

	if ( ! is_admin() && $wp_query->is_main_query() && $wp_query->is_search() && 'product' === $post_type ) {
		return true;
	}

	return false;
}

/**
 * Reemplaza el WHERE de busqueda para productos para buscar en titulo, descripcion,
 * descripcion corta, SKU y taxonomias (categorias, etiquetas y atributos),
 * con expansion singular/plural y sinonimos.
 *
 * @param string   $search   Clausula SQL de busqueda original.
 * @param WP_Query $wp_query Consulta actual.
 * @return string
 */
function libreriatres_expand_product_search_sql( $search, $wp_query ) {
	global $wpdb;

	if ( empty( $search ) || ! libreriatres_is_boosted_product_search( $wp_query ) ) {
		return $search;
	}

	$q = $wp_query->query_vars;
	if ( empty( $q['search_terms'] ) ) {
		return $search;
	}

	$terms = libreriatres_filter_search_terms( (array) $q['search_terms'] );
	$n     = ! empty( $q['exact'] ) ? '' : '%';

	$and_clauses = array();

	foreach ( $terms as $term ) {
		$variants = libreriatres_expand_search_term( $term );
		if ( empty( $variants ) ) {
			continue;
		}

		$title_or   = array();
		$content_or = array();
		$excerpt_or = array();
		$sku_or     = array();
		$tax_or     = array();

		foreach ( $variants as $variant ) {
			$like         = $n . $wpdb->esc_like( $variant ) . $n;
			$title_or[]   = $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s)", $like );
			$content_or[] = $wpdb->prepare( "({$wpdb->posts}.post_content LIKE %s)", $like );
			$excerpt_or[] = $wpdb->prepare( "({$wpdb->posts}.post_excerpt LIKE %s)", $like );
			$sku_or[]     = $wpdb->prepare( '(lt_pm.meta_value LIKE %s)', $like );
			$tax_or[]     = $wpdb->prepare( '(lt_t.name LIKE %s)', $like );
		}

		$term_or = array_merge( $title_or, $content_or, $excerpt_or );

		$term_or[] = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} AS lt_pm
			WHERE lt_pm.post_id = {$wpdb->posts}.ID
			AND lt_pm.meta_key = '_sku'
			AND (" . implode( ' OR ', $sku_or ) . ')
		)';

		$term_or[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} AS lt_tr
			INNER JOIN {$wpdb->term_taxonomy} AS lt_tt ON lt_tr.term_taxonomy_id = lt_tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} AS lt_t ON lt_tt.term_id = lt_t.term_id
			WHERE lt_tr.object_id = {$wpdb->posts}.ID
			AND (lt_tt.taxonomy IN ('product_cat', 'product_tag') OR lt_tt.taxonomy LIKE 'pa\\_%')
			AND (" . implode( ' OR ', $tax_or ) . ')
		)';

		$and_clauses[] = '(' . implode( ' OR ', $term_or ) . ')';
	}

	if ( empty( $and_clauses ) ) {
		return $search;
	}

	$new_search = ' AND (' . implode( ' AND ', $and_clauses ) . ') ';
	if ( ! is_user_logged_in() ) {
		$new_search .= " AND ({$wpdb->posts}.post_password = '') ";
	}

	return $new_search;
}
add_filter( 'posts_search', 'libreriatres_expand_product_search_sql', 502, 2 );

/**
 * Construye/recupera un indice ligero en cache (1 hora) de productos visibles
 * para el fallback difuso cuando la busqueda SQL devuelve pocos o ningun resultado.
 *
 * @return array<int, array{id: int, title: array<int, string>, extra: array<int, string>}>
 */
function libreriatres_get_fuzzy_catalog_index() {
	$cache_key = 'libreriatres_search_fuzzy_index_v1';
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	global $wpdb;

	$exclude_ids = array();
	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$vis_terms = wc_get_product_visibility_term_ids();
		if ( ! empty( $vis_terms['exclude-from-search'] ) ) {
			$exclude_ids[] = (int) $vis_terms['exclude-from-search'];
		}
	}

	$exclude_sql = '';
	if ( ! empty( $exclude_ids ) ) {
		$placeholders = implode( ',', array_fill( 0, count( $exclude_ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$exclude_sql = $wpdb->prepare(
			" AND p.ID NOT IN (
				SELECT tr_ex.object_id FROM {$wpdb->term_relationships} AS tr_ex
				WHERE tr_ex.term_taxonomy_id IN ($placeholders)
			)",
			$exclude_ids
		);
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results(
		"SELECT p.ID, p.post_title, p.post_excerpt, p.post_content
		FROM {$wpdb->posts} AS p
		WHERE p.post_type = 'product'
		AND p.post_status = 'publish'
		AND p.post_password = ''
		{$exclude_sql}"
	);

	if ( empty( $rows ) ) {
		set_transient( $cache_key, array(), HOUR_IN_SECONDS );
		return array();
	}

	$tax_rows = $wpdb->get_results(
		"SELECT tr.object_id, t.name
		FROM {$wpdb->term_relationships} AS tr
		INNER JOIN {$wpdb->term_taxonomy} AS tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		INNER JOIN {$wpdb->terms} AS t ON tt.term_id = t.term_id
		INNER JOIN {$wpdb->posts} AS p ON tr.object_id = p.ID
		WHERE p.post_type = 'product'
		AND p.post_status = 'publish'
		AND (tt.taxonomy IN ('product_cat', 'product_tag') OR tt.taxonomy LIKE 'pa\\_%')"
	);

	$tax_by_post = array();
	foreach ( $tax_rows as $tr ) {
		$pid = (int) $tr->object_id;
		if ( ! isset( $tax_by_post[ $pid ] ) ) {
			$tax_by_post[ $pid ] = array();
		}
		$tax_by_post[ $pid ][] = $tr->name;
	}

	$sku_rows = $wpdb->get_results(
		"SELECT pm.post_id, pm.meta_value
		FROM {$wpdb->postmeta} AS pm
		INNER JOIN {$wpdb->posts} AS p ON pm.post_id = p.ID
		WHERE p.post_type = 'product'
		AND p.post_status = 'publish'
		AND pm.meta_key = '_sku'
		AND pm.meta_value <> ''"
	);

	$sku_by_post = array();
	foreach ( $sku_rows as $sr ) {
		$sku_by_post[ (int) $sr->post_id ] = $sr->meta_value;
	}

	$index = array();
	foreach ( $rows as $row ) {
		$pid          = (int) $row->ID;
		$title_tokens = libreriatres_tokenize_text( $row->post_title );
		$tax_text     = isset( $tax_by_post[ $pid ] ) ? implode( ' ', $tax_by_post[ $pid ] ) : '';
		$sku_text     = isset( $sku_by_post[ $pid ] ) ? $sku_by_post[ $pid ] : '';
		$desc_text    = wp_strip_all_tags( $row->post_excerpt . ' ' . $row->post_content );

		$extra_tokens = libreriatres_tokenize_text( $tax_text . ' ' . $sku_text . ' ' . $desc_text );
		$extra_tokens = array_values( array_diff( $extra_tokens, $title_tokens ) );
		if ( count( $extra_tokens ) > 45 ) {
			$extra_tokens = array_slice( $extra_tokens, 0, 45 );
		}

		$index[] = array(
			'id'    => $pid,
			'title' => $title_tokens,
			'extra' => $extra_tokens,
		);
	}

	set_transient( $cache_key, $index, HOUR_IN_SECONDS );
	return $index;
}

/**
 * Invalida la cache del indice difuso cuando cambian productos o categorias.
 */
function libreriatres_invalidate_fuzzy_index() {
	delete_transient( 'libreriatres_search_fuzzy_index_v1' );
}
add_action( 'save_post_product', 'libreriatres_invalidate_fuzzy_index' );
add_action( 'deleted_post', 'libreriatres_invalidate_fuzzy_index' );
add_action( 'edited_product_cat', 'libreriatres_invalidate_fuzzy_index' );
add_action( 'edited_product_tag', 'libreriatres_invalidate_fuzzy_index' );

/**
 * Evalua similitud entre un termino normalizado y una lista de tokens.
 * Devuelve un puntaje > 0 si hay coincidencia aproximada aceptable.
 *
 * @param string             $needle Termino normalizado.
 * @param array<int, string> $tokens Lista de tokens del producto.
 * @return float
 */
function libreriatres_best_token_fuzzy_score( $needle, array $tokens ) {
	$nlen = mb_strlen( $needle, 'UTF-8' );
	if ( $nlen < 3 || empty( $tokens ) ) {
		return 0.0;
	}

	$max_dist = $nlen <= 4 ? 1 : 2;
	$best     = 0.0;

	foreach ( $tokens as $tok ) {
		if ( $tok === $needle ) {
			return 100.0;
		}
		if ( false !== strpos( $tok, $needle ) ) {
			$best = max( $best, 85.0 );
			continue;
		}
		if ( $nlen >= 4 && false !== strpos( $needle, $tok ) && mb_strlen( $tok, 'UTF-8' ) >= 3 ) {
			$best = max( $best, 72.0 );
			continue;
		}

		$tlen = mb_strlen( $tok, 'UTF-8' );
		if ( abs( $nlen - $tlen ) > $max_dist ) {
			continue;
		}

		// levenshtein en PHP es por bytes; en texto ya sin acentos (ASCII) coincide con caracteres.
		if ( strlen( $needle ) <= 255 && strlen( $tok ) <= 255 ) {
			$dist = levenshtein( $needle, $tok );
			if ( $dist <= $max_dist ) {
				$score = max( 35.0, 80.0 - ( $dist * 20.0 ) );
				if ( $score > $best ) {
					$best = $score;
				}
			}
		}
	}

	return $best;
}

/**
 * Busca productos candidatos por coincidencia difusa (tolerante a errores de tipeo).
 * Devuelve un mapa [ post_id => score ] ordenado de mayor a menor.
 *
 * @param string          $phrase       Frase buscada.
 * @param array<int,bool> $existing_ids IDs ya encontrados por SQL.
 * @param int             $limit        Cantidad maxima de candidatos difusos.
 * @return array<int, float>
 */
function libreriatres_fuzzy_find_product_ids( $phrase, array $existing_ids = array(), $limit = 20 ) {
	$tokens = libreriatres_tokenize_text( $phrase );
	$tokens = libreriatres_filter_search_terms( $tokens );
	if ( empty( $tokens ) ) {
		return array();
	}

	// Evitar activar fuzzy en consultas muy cortas (< 3 chars en todos los terminos).
	$has_valid_len = false;
	foreach ( $tokens as $t ) {
		if ( mb_strlen( $t, 'UTF-8' ) >= 3 ) {
			$has_valid_len = true;
			break;
		}
	}
	if ( ! $has_valid_len ) {
		return array();
	}

	$index      = libreriatres_get_fuzzy_catalog_index();
	$candidates = array();

	foreach ( $index as $entry ) {
		$pid = (int) $entry['id'];
		if ( isset( $existing_ids[ $pid ] ) ) {
			continue;
		}

		$matched_all = true;
		$total_score = 0.0;

		foreach ( $tokens as $t ) {
			$variants = libreriatres_expand_search_term( $t );
			$best_t   = 0.0;

			foreach ( $variants as $v ) {
				$v_norm = libreriatres_normalize_text( $v );
				if ( '' === $v_norm ) {
					continue;
				}
				$s_title = libreriatres_best_token_fuzzy_score( $v_norm, $entry['title'] );
				$s_extra = libreriatres_best_token_fuzzy_score( $v_norm, $entry['extra'] ) * 0.65;
				$best_t  = max( $best_t, $s_title, $s_extra );
			}

			if ( $best_t <= 0.0 ) {
				$matched_all = false;
				break;
			}
			$total_score += $best_t;
		}

		if ( $matched_all ) {
			$candidates[ $pid ] = $total_score / count( $tokens );
		}
	}

	if ( empty( $candidates ) ) {
		return array();
	}

	arsort( $candidates, SORT_NUMERIC );
	return array_slice( $candidates, 0, $limit, true );
}

/**
 * Calcula un puntaje de relevancia para ordenar resultados de productos:
 * coincidencias literales en titulo > variantes en titulo > taxonomias/SKU > fallback difuso.
 *
 * @param WP_Post $post        Post del producto.
 * @param string  $keyword     Frase buscada.
 * @param float   $fuzzy_score Puntaje difuso si vino del fallback (> 0).
 * @return float
 */
function libreriatres_score_product_match( $post, $keyword, $fuzzy_score = 0.0 ) {
	if ( $fuzzy_score > 0.0 ) {
		return $fuzzy_score * 0.4;
	}

	$base_score  = 50.0;
	$title_norm  = libreriatres_normalize_text( $post->post_title );
	$phrase_norm = libreriatres_normalize_text( $keyword );

	if ( '' !== $phrase_norm && false !== strpos( $title_norm, $phrase_norm ) ) {
		return $base_score + 200.0;
	}

	$tokens       = libreriatres_filter_search_terms( libreriatres_tokenize_text( $keyword ) );
	$exact_hits   = 0;
	$variant_hits = 0;

	foreach ( $tokens as $t ) {
		if ( false !== strpos( $title_norm, $t ) ) {
			$exact_hits++;
			continue;
		}
		foreach ( libreriatres_expand_search_term( $t ) as $v ) {
			$v_norm = libreriatres_normalize_text( $v );
			if ( '' !== $v_norm && false !== strpos( $title_norm, $v_norm ) ) {
				$variant_hits++;
				break;
			}
		}
	}

	$total_tokens = max( 1, count( $tokens ) );
	if ( $exact_hits === $total_tokens ) {
		return $base_score + 120.0;
	}
	if ( ( $exact_hits + $variant_hits ) === $total_tokens ) {
		return $base_score + 75.0;
	}

	return $base_score + ( $exact_hits * 25.0 ) + ( $variant_hits * 15.0 );
}

/**
 * Ordena una lista de WP_Post de productos segun relevancia (y stock como desempate suave).
 *
 * @param array<int, WP_Post> $posts        Lista de productos.
 * @param string              $keyword      Frase buscada.
 * @param array<int, float>   $fuzzy_scores Mapa [ post_id => fuzzy_score ].
 * @return array<int, WP_Post>
 */
function libreriatres_sort_search_posts( array $posts, $keyword, array $fuzzy_scores = array() ) {
	if ( count( $posts ) <= 1 ) {
		return $posts;
	}

	$scored = array();
	foreach ( $posts as $idx => $post ) {
		$pid   = (int) $post->ID;
		$fuz   = isset( $fuzzy_scores[ $pid ] ) ? (float) $fuzzy_scores[ $pid ] : 0.0;
		$score = libreriatres_score_product_match( $post, $keyword, $fuz );

		// Desempate suave a favor de productos en stock.
		$stock_status = get_post_meta( $pid, '_stock_status', true );
		if ( 'outofstock' !== $stock_status ) {
			$score += 5.0;
		}

		$scored[] = array(
			'post'  => $post,
			'score' => $score,
			'idx'   => $idx,
		);
	}

	usort(
		$scored,
		function ( $a, $b ) {
			if ( $a['score'] === $b['score'] ) {
				return $a['idx'] <=> $b['idx'];
			}
			return ( $a['score'] < $b['score'] ) ? 1 : -1;
		}
	);

	return array_column( $scored, 'post' );
}

/**
 * Aplica fallback difuso y ranking por relevancia en la pagina de resultados
 * de busqueda de WooCommerce (/?s=...&post_type=product).
 *
 * @param array<int, WP_Post> $posts    Posts devueltos por la query principal.
 * @param WP_Query            $wp_query Consulta principal.
 * @return array<int, WP_Post>
 */
function libreriatres_boost_main_search_results( $posts, $wp_query ) {
	if ( ! libreriatres_is_boosted_product_search( $wp_query ) || ! empty( $wp_query->query_vars['libreriatres_product_search'] ) ) {
		return $posts;
	}

	$phrase = isset( $wp_query->query_vars['s'] ) ? (string) $wp_query->query_vars['s'] : '';
	if ( '' === trim( $phrase ) ) {
		return $posts;
	}

	$paged        = max( 1, (int) $wp_query->get( 'paged' ) );
	$fuzzy_scores = array();

	if ( 1 === $paged && count( $posts ) < 3 ) {
		$existing_ids = array();
		foreach ( $posts as $p ) {
			$existing_ids[ (int) $p->ID ] = true;
		}

		$fuzzy_scores = libreriatres_fuzzy_find_product_ids( $phrase, $existing_ids, 20 );
		if ( ! empty( $fuzzy_scores ) ) {
			$top_ids     = array_keys( $fuzzy_scores );
			$fuzzy_posts = get_posts(
				array(
					'post_type'        => 'product',
					'post_status'      => 'publish',
					'post__in'         => $top_ids,
					'orderby'          => 'post__in',
					'posts_per_page'   => count( $top_ids ),
					'suppress_filters' => true,
				)
			);

			if ( ! empty( $fuzzy_posts ) ) {
				$posts                  = array_merge( $posts, $fuzzy_posts );
				$wp_query->post_count   = count( $posts );
				$wp_query->found_posts  = max( (int) $wp_query->found_posts, count( $posts ) );
				$per_page               = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
				$wp_query->max_num_pages = (int) ceil( $wp_query->found_posts / $per_page );
			}
		}
	}

	// Respetar ordenamiento explicito elegido por el usuario (precio, popularidad, fecha, etc.).
	$orderby_param = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
	if ( '' === $orderby_param || 'relevance' === $orderby_param || 'menu_order' === $orderby_param ) {
		$posts = libreriatres_sort_search_posts( $posts, $phrase, $fuzzy_scores );
	}

	return $posts;
}
add_filter( 'the_posts', 'libreriatres_boost_main_search_results', 20, 2 );
