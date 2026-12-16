<?php
/**
 * Velocidad de carga de la web pública.
 *
 * Solo actúa con visitantes sin sesión (lo que guarda la caché de página):
 * - jQuery pasa al pie: nadie lo usa antes y bloqueaba el primer pintado.
 * - Los estilos de Instagram Feed solo se cargan en páginas con un feed.
 * - Los CSS del plugin van dentro del HTML, en el mismo orden: el servidor
 *   usa HTTP/1.1 y cada archivo aparte retrasaba el primer pintado.
 * - La foto del hero tiene una versión vertical ligera para móvil.
 *
 * @package BingoEssentials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** ¿Página pública vista por un visitante sin sesión? */
function blv_be_perf_front() {
	if ( is_admin() || is_user_logged_in() || wp_doing_ajax() || is_customize_preview() ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return ! isset( $_GET['elementor-preview'] ) && ! isset( $_GET['preview'] );
}

/* ---- jQuery al pie y estilos de Instagram Feed solo donde hay feed ---- */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! blv_be_perf_front() ) {
			return;
		}

		$scripts = wp_scripts();
		foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $handle ) {
			if ( isset( $scripts->registered[ $handle ] ) ) {
				$scripts->add_data( $handle, 'group', 1 );
			}
		}

		if ( ! blv_be_page_has_instagram_feed() ) {
			foreach ( array( 'sbi_styles', 'sbi-tokens-local', 'sb-elementor-shared-style' ) as $handle ) {
				wp_dequeue_style( $handle );
			}
		}
	},
	999
);

/** ¿La página actual muestra un feed de Instagram Feed (Smash Balloon)? */
function blv_be_page_has_instagram_feed() {
	$id = get_queried_object_id();
	if ( ! $id ) {
		return false;
	}
	$raw = (string) get_post_field( 'post_content', $id ) . (string) get_post_meta( $id, '_elementor_data', true );
	return (bool) preg_match( '/instagram-feed|sbi[-_]|sb_instagram|smashballoon/i', $raw );
}

/* ---- CSS del plugin dentro del HTML ---- */

add_filter(
	'style_loader_tag',
	function ( $tag, $handle, $href, $media ) {
		if ( ! blv_be_perf_front() || 0 !== strpos( (string) $href, BLV_BE_URL ) ) {
			return $tag;
		}
		$css = blv_be_perf_inline_css( $href );
		if ( '' === $css ) {
			return $tag;
		}
		$media_attr = ( $media && 'all' !== $media ) ? ' media="' . esc_attr( $media ) . '"' : '';
		return '<style id="' . esc_attr( $handle ) . '-css"' . $media_attr . '>' . $css . "</style>\n";
	},
	10,
	4
);

/**
 * Contenido de un CSS del plugin listo para ir dentro del HTML, con las
 * rutas relativas (fuentes, imágenes) pasadas a absolutas. Vacío si no
 * conviene: el archivo no existe o es demasiado grande.
 */
function blv_be_perf_inline_css( $href ) {
	static $cache = array();

	$path = (string) strtok( (string) $href, '?' );
	$rel  = substr( $path, strlen( BLV_BE_URL ) );
	if ( ! preg_match( '#^assets/(css|fonts)/[a-z0-9-]+\.css$#', $rel ) ) {
		return '';
	}
	if ( isset( $cache[ $rel ] ) ) {
		return $cache[ $rel ];
	}

	$file = BLV_BE_PATH . $rel;
	$css  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( '' === $css || strlen( $css ) > 45000 ) {
		$cache[ $rel ] = '';
		return '';
	}

	$base = BLV_BE_URL . dirname( $rel ) . '/';
	$css  = preg_replace_callback(
		'/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i',
		function ( $m ) use ( $base ) {
			$u = trim( $m[2] );
			if ( preg_match( '#^(data:|https?:|//|/|\#)#i', $u ) ) {
				return $m[0];
			}
			$dir = $base;
			while ( 0 === strpos( $u, '../' ) ) {
				$u   = substr( $u, 3 );
				$dir = trailingslashit( dirname( untrailingslashit( $dir ) ) );
			}
			if ( 0 === strpos( $u, './' ) ) {
				$u = substr( $u, 2 );
			}
			return 'url(' . $m[1] . $dir . $u . $m[1] . ')';
		},
		$css
	);
	// Quita el comentario de cabecera y nunca deja cerrar la etiqueta <style>.
	$css = preg_replace( '#^\s*/\*.*?\*/\s*#s', '', $css );
	$css = str_ireplace( '</style', '<\/style', $css );

	$cache[ $rel ] = trim( $css );
	return $cache[ $rel ];
}

/* ---- Foto del hero: versión vertical para móvil ---- */

const BLV_BE_POSTER_MOBILE_RATIO = 0.6; // ancho / alto del recorte (3:5).

/**
 * Recorte vertical, centrado y ligero de una foto apaisada, para usarlo de
 * fondo en móvil. Se genera la primera vez y se guarda como tamaño extra del
 * adjunto (así se borra con él). Devuelve el srcset o '' si no aplica.
 */
function blv_be_mobile_poster_srcset( $media ) {
	$id = blv_be_attachment_id( $media );
	if ( ! $id ) {
		return '';
	}
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return '';
	}
	if ( $meta['width'] / $meta['height'] < 1.1 ) {
		return ''; // La foto ya es vertical o cuadrada.
	}

	$sizes = blv_be_mobile_poster_sizes( $id, $meta );
	if ( ! $sizes ) {
		return '';
	}
	$base = trailingslashit( dirname( (string) wp_get_attachment_url( $id ) ) );
	$out  = array();
	foreach ( $sizes as $size ) {
		$out[] = $base . rawurlencode( $size['file'] ) . ' ' . (int) $size['width'] . 'w';
	}
	return implode( ', ', $out );
}

/** Tamaños móviles del adjunto; los crea si faltan. */
function blv_be_mobile_poster_sizes( $id, $meta ) {
	$file = get_attached_file( $id );
	if ( ! $file || ! file_exists( $file ) ) {
		return array();
	}
	$dir   = dirname( $file );
	$found = array();
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $name => $size ) {
		if ( 0 === strpos( (string) $name, 'blv-movil-' ) && ! empty( $size['file'] ) && file_exists( $dir . '/' . $size['file'] ) ) {
			$found[] = $size;
		}
	}
	if ( $found ) {
		usort( $found, function ( $a, $b ) { return $a['width'] - $b['width']; } );
		return $found;
	}

	// Una sola generación a la vez y, si falla, no se reintenta en un día.
	$lock = 'blv_be_movil_' . $id;
	if ( get_transient( $lock ) ) {
		return array();
	}
	set_transient( $lock, 1, DAY_IN_SECONDS );

	$h      = (int) $meta['height'];
	$crop_w = (int) round( $h * BLV_BE_POSTER_MOBILE_RATIO );
	$x      = (int) round( ( (int) $meta['width'] - $crop_w ) / 2 );
	$name   = pathinfo( $file, PATHINFO_FILENAME );
	$new    = array();
	// Con GD: Imagick no respeta la calidad al guardar WebP en este servidor (webp.php).
	$editor_for = function () use ( $file ) {
		return function_exists( 'blv_be_with_gd' ) ? blv_be_with_gd( function () use ( $file ) { return wp_get_image_editor( $file ); }, 62 ) : wp_get_image_editor( $file );
	};
	foreach ( array_unique( array( 540, min( 900, $crop_w ) ) ) as $w ) {
		$editor = $editor_for();
		if ( is_wp_error( $editor ) ) {
			return array();
		}
		$th = (int) round( $w / BLV_BE_POSTER_MOBILE_RATIO );
		$editor->crop( $x, 0, $crop_w, $h, $w, $th );
		$editor->set_quality( 62 );
		$saved = $editor->save( $dir . '/' . $name . '-movil-' . $w . 'x' . $th . '.webp', 'image/webp' );
		if ( is_wp_error( $saved ) || empty( $saved['file'] ) ) {
			return array();
		}
		$new[ 'blv-movil-' . $w ] = array(
			'file'      => $saved['file'],
			'width'     => (int) $saved['width'],
			'height'    => (int) $saved['height'],
			'mime-type' => 'image/webp',
			'filesize'  => (int) @filesize( $saved['path'] ), // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		);
	}

	$meta['sizes'] = array_merge( (array) ( $meta['sizes'] ?? array() ), $new );
	wp_update_attachment_metadata( $id, $meta );
	delete_transient( $lock );

	$found = array_values( $new );
	usort( $found, function ( $a, $b ) { return $a['width'] - $b['width']; } );
	return $found;
}
