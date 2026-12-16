<?php
/**
 * Compatibilidad con la caché de página (WP Super Cache).
 *
 * - La precarga solo recorre páginas y entradas: las páginas de adjuntos
 *   redirigen al archivo y precargarlas serían cientos de peticiones inútiles
 *   del servidor contra sí mismo.
 * - Función para vaciar la caché cuando cambia algo que no es una entrada
 *   (por ejemplo, el panel de fotos de la Home).
 *
 * @package BingoEssentials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'wpsc_preload_post_types',
	function ( $post_types ) {
		return array_values( array_intersect( (array) $post_types, array( 'page', 'post' ) ) );
	}
);

/**
 * Vacía toda la caché de página, si hay un plugin de caché activo.
 */
function blv_be_page_cache_flush() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	do_action( 'blv_be_page_cache_flushed' );
}
