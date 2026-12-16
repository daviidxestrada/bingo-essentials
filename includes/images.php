<?php
/**
 * Imágenes responsive para los widgets.
 *
 * Los widgets guardan imágenes como valor de un control MEDIA de Elementor
 * (array con "id" y "url") o, en los valores por defecto, solo como URL.
 * blv_be_img() busca el adjunto y pinta wp_get_attachment_image(): srcset,
 * sizes, width y height. Así cada pantalla descarga el tamaño que necesita
 * en lugar del original. Si no encuentra el adjunto, pinta la URL tal cual.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ID del adjunto a partir de un valor MEDIA, un ID o una URL.
 */
function blv_be_attachment_id( $media ) {
	static $cache = array();

	if ( is_numeric( $media ) ) {
		return (int) $media;
	}
	if ( is_array( $media ) && ! empty( $media['id'] ) ) {
		return (int) $media['id'];
	}
	$url = is_array( $media ) ? (string) ( $media['url'] ?? '' ) : (string) $media;
	if ( '' === $url ) {
		return 0;
	}
	if ( ! isset( $cache[ $url ] ) ) {
		$cache[ $url ] = (int) attachment_url_to_postid( $url );
	}
	return $cache[ $url ];
}

/**
 * Etiqueta <img> responsive.
 *
 * @param mixed  $media Valor MEDIA, ID de adjunto o URL.
 * @param string $size  Tamaño de WordPress para src (srcset añade el resto).
 * @param array  $attrs Atributos: class, alt, sizes, loading, decoding...
 */
function blv_be_img( $media, $size = 'large', $attrs = array() ) {
	$attrs = array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attrs );
	$id    = blv_be_attachment_id( $media );

	if ( $id ) {
		$html = wp_get_attachment_image( $id, $size, false, $attrs );
		if ( $html ) {
			return $html;
		}
	}

	$url = is_array( $media ) ? (string) ( $media['url'] ?? '' ) : ( is_numeric( $media ) ? '' : (string) $media );
	if ( '' === $url ) {
		return '';
	}
	$out = '<img src="' . esc_url( $url ) . '"';
	foreach ( $attrs as $k => $v ) {
		if ( 'sizes' === $k ) {
			continue;
		}
		$out .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $out . '>';
}

/**
 * URL de la imagen a tamaño completo (para los visores ampliados).
 */
function blv_be_img_full_url( $media ) {
	$id = blv_be_attachment_id( $media );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, 'full' );
		if ( $url ) {
			return $url;
		}
	}
	return is_array( $media ) ? (string) ( $media['url'] ?? '' ) : (string) $media;
}
