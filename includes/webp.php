<?php
/**
 * Imágenes en WebP.
 *
 * Las promociones y el cartel que se suben desde el Portal del Bingo suelen
 * llegar en JPG o PNG. Al guardar la Portada se crea una copia en WebP (otra
 * imagen de la biblioteca, con el mismo texto alternativo) y la web usa esa.
 * El original se queda en la biblioteca.
 *
 * Al cambiar de formato (JPG o PNG a WebP), WordPress vuelve a su calidad por
 * defecto e ignora set_quality(): la calidad se fija con el filtro
 * wp_editor_set_quality. Se usa GD para que el resultado no dependa de la
 * versión de Imagick del servidor.
 *
 * @package BingoEssentials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BLV_BE_WEBP_QUALITY = 75;

/** ¿Puede GD escribir WebP en este servidor? */
function blv_be_webp_available() {
	return function_exists( 'imagewebp' ) && function_exists( 'imagetypes' ) && ( imagetypes() & IMG_WEBP );
}

/**
 * Ejecuta $fn con GD como editor de imágenes de WordPress y la calidad
 * indicada para todo lo que se guarde, incluidos los tamaños intermedios.
 *
 * @param callable $fn      Trabajo con imágenes.
 * @param int      $quality Calidad (1-100).
 * @return mixed Lo que devuelva $fn.
 */
function blv_be_with_gd( $fn, $quality = BLV_BE_WEBP_QUALITY ) {
	$editors = function ( $list ) {
		return array_values( array_unique( array_merge( array( 'WP_Image_Editor_GD' ), (array) $list ) ) );
	};
	$q = function () use ( $quality ) {
		return (int) $quality;
	};
	add_filter( 'wp_image_editors', $editors, 99 );
	add_filter( 'wp_editor_set_quality', $q, 99 );
	try {
		return $fn();
	} finally {
		remove_filter( 'wp_image_editors', $editors, 99 );
		remove_filter( 'wp_editor_set_quality', $q, 99 );
	}
}

/**
 * Id de la versión WebP de una imagen JPG o PNG; la crea si no existe.
 * Devuelve el mismo id si la imagen ya es WebP, si no se puede convertir o
 * si la copia no sale más ligera que el original.
 *
 * @param int $id Adjunto.
 * @return int
 */
function blv_be_webp_version( $id ) {
	$id   = (int) $id;
	$mime = (string) get_post_mime_type( $id );
	if ( ! $id || ! in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) || ! blv_be_webp_available() ) {
		return $id;
	}

	// ¿Ya convertida? (también vale una copia hecha antes a mano).
	$done = get_post_meta( $id, '_blv_be_webp_id', true );
	if ( 'no' === $done ) {
		return $id;
	}
	$copy = (int) $done;
	if ( ! $copy ) {
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'fields'      => 'ids',
				'numberposts' => 1,
				'meta_key'    => '_blv_be_webp_of', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$copy = $found ? (int) $found[0] : 0;
	}
	if ( $copy && 'image/webp' === get_post_mime_type( $copy ) && file_exists( (string) get_attached_file( $copy ) ) ) {
		update_post_meta( $id, '_blv_be_webp_id', $copy );
		return $copy;
	}

	$src = (string) get_attached_file( $id );
	if ( ! $src || ! file_exists( $src ) ) {
		return $id;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );

	$new = blv_be_with_gd(
		function () use ( $id, $src ) {
			$editor = wp_get_image_editor( $src );
			if ( is_wp_error( $editor ) ) {
				return 0;
			}
			$dir   = dirname( $src );
			$name  = wp_unique_filename( $dir, pathinfo( $src, PATHINFO_FILENAME ) . '.webp' );
			$saved = $editor->save( $dir . '/' . $name, 'image/webp' );
			if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
				return 0;
			}
			clearstatcache();
			if ( filesize( $saved['path'] ) >= filesize( $src ) ) {
				wp_delete_file( $saved['path'] );
				return -1; // No compensa.
			}
			$copy = wp_insert_attachment(
				array(
					'post_mime_type' => 'image/webp',
					'post_title'     => get_the_title( $id ),
					'post_content'   => '',
					'post_excerpt'   => (string) get_post_field( 'post_excerpt', $id ),
					'post_status'    => 'inherit',
				),
				$saved['path'],
				(int) wp_get_post_parent_id( $id )
			);
			if ( is_wp_error( $copy ) || ! $copy ) {
				wp_delete_file( $saved['path'] );
				return 0;
			}
			wp_update_attachment_metadata( $copy, wp_generate_attachment_metadata( $copy, $saved['path'] ) );
			return (int) $copy;
		}
	);

	if ( -1 === $new ) {
		update_post_meta( $id, '_blv_be_webp_id', 'no' );
		return $id;
	}
	if ( $new <= 0 ) {
		return $id;
	}

	update_post_meta( $new, '_wp_attachment_image_alt', get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	update_post_meta( $new, '_blv_be_webp_of', $id );
	update_post_meta( $id, '_blv_be_webp_id', $new );
	return $new;
}
