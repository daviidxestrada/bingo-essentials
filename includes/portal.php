<?php
/**
 * Portal del Bingo: el panel del equipo en wp-admin.
 *
 * Sustituye a «Fotos Home» (1.0.46). Cuatro pestañas:
 * - Portada: cartel de Partidas especiales y promociones (includes/home-media.php).
 * - Carta: los tres PDFs y la carta en texto que lee Google.
 * - Datos de la sala: horario, teléfono, aparcamiento y transporte.
 *   Salen en el pie, la franja de la portada, Dónde estamos y los datos
 *   estructurados (includes/business-info.php).
 * - Estadísticas: visitas contadas sin cookies (includes/stats.php).
 *
 * Lo usan marketing y la gerencia con el perfil «Gestor del bingo».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLV_BE_CARTA_OPTION', 'blv_be_carta' );
define( 'BLV_BE_SALA_OPTION', 'blv_be_sala' );

/* -------------------------------------------------------------------------
 * Pestañas
 * ---------------------------------------------------------------------- */

function blv_be_portal_tabs() {
	return array(
		'portada'      => array( 'Portada', 'image' ),
		'carta'        => array( 'Carta', 'fork-knife' ),
		'sala'         => array( 'Datos de la sala', 'storefront' ),
		'estadisticas' => array( 'Estadísticas', 'chart-bar' ),
	);
}

function blv_be_portal_tab() {
	$tab = sanitize_key( wp_unslash( $_GET['tab'] ?? 'portada' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return isset( blv_be_portal_tabs()[ $tab ] ) ? $tab : 'portada';
}

function blv_be_portal_url( $tab, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => BLV_BE_HOME_MEDIA_PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Tras guardar algo que sale en muchas páginas: vacía la caché de
 * elementos de Elementor y la caché de página.
 */
function blv_be_portal_flush_all() {
	delete_post_meta_by_key( '_elementor_element_cache' );
	if ( function_exists( 'blv_be_page_cache_flush' ) ) {
		blv_be_page_cache_flush();
	}
}

/* -------------------------------------------------------------------------
 * Carta
 * ---------------------------------------------------------------------- */

function blv_be_carta_pdf_keys() {
	return array(
		'carta_pdf'     => array( 'Carta', 'Elige el PDF de la carta' ),
		'bebidas_pdf'   => array( 'Bebidas', 'Elige el PDF de la carta de bebidas' ),
		'alergenos_pdf' => array( 'Alérgenos', 'Elige el PDF de alérgenos' ),
	);
}

/** Lo guardado en el portal, normalizado. */
function blv_be_carta() {
	$data = get_option( BLV_BE_CARTA_OPTION, array() );
	$data = is_array( $data ) ? $data : array();
	$out  = array();
	foreach ( array_keys( blv_be_carta_pdf_keys() ) as $key ) {
		$out[ $key ] = absint( $data[ $key ] ?? 0 );
	}
	$out['food_text']   = (string) ( $data['food_text'] ?? '' );
	$out['drinks_text'] = (string) ( $data['drinks_text'] ?? '' );
	$out['updated']     = absint( $data['updated'] ?? 0 );
	$out['updated_by']  = absint( $data['updated_by'] ?? 0 );
	return $out;
}

/** La página publicada que lleva el widget Carta y sus ajustes. */
function blv_be_carta_widget() {
	global $wpdb;
	$post_id = (int) $wpdb->get_var(
		"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
		WHERE m.meta_key = '_elementor_data' AND m.meta_value LIKE '%\"blv_carta\"%'
		AND p.post_status = 'publish' AND p.post_type = 'page' ORDER BY p.ID LIMIT 1"
	);
	$found = array( 'post_id' => $post_id, 'settings' => array() );
	if ( ! $post_id ) {
		return $found;
	}
	$walk = function ( $elements ) use ( &$walk, &$found ) {
		foreach ( (array) $elements as $el ) {
			if ( 'blv_carta' === ( $el['widgetType'] ?? '' ) ) {
				$found['settings'] = (array) ( $el['settings'] ?? array() );
				return true;
			}
			if ( ! empty( $el['elements'] ) && $walk( $el['elements'] ) ) {
				return true;
			}
		}
		return false;
	};
	$walk( json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true ) );
	return $found;
}

/** Lo que muestra la web ahora mismo: sirve para rellenar el portal la primera vez. */
function blv_be_carta_from_elementor() {
	$widget = blv_be_carta_widget();
	$s      = $widget['settings'];
	$out    = array();
	$defaults = array(
		'carta_pdf'     => '2026/06/Carta.BINGO_.2026.pdf',
		'bebidas_pdf'   => '2026/06/Bebidas.BINGO_.2026.pdf',
		'alergenos_pdf' => '2026/06/carta.alergenos.2026.pdf',
	);
	foreach ( $defaults as $key => $file ) {
		$id = absint( $s[ $key ]['id'] ?? 0 );
		if ( ! $id ) {
			$url = ! empty( $s[ $key ]['url'] ) ? $s[ $key ]['url'] : blv_be_upload_url( $file );
			$id  = attachment_url_to_postid( $url );
		}
		$out[ $key ] = $id;
	}
	$out['food_text']   = isset( $s['menu_food_text'] ) ? (string) $s['menu_food_text'] : blv_be_carta_default_text();
	$out['drinks_text'] = isset( $s['menu_drinks_text'] ) ? (string) $s['menu_drinks_text'] : blv_be_bebidas_default_text();
	return $out;
}

/** Aplica lo guardado en el portal a los ajustes del widget Carta. */
function blv_be_carta_apply( $s ) {
	$c = blv_be_carta();
	if ( ! $c['updated'] ) {
		return $s;
	}
	foreach ( array_keys( blv_be_carta_pdf_keys() ) as $key ) {
		$url = $c[ $key ] ? wp_get_attachment_url( $c[ $key ] ) : '';
		if ( $url ) {
			$s[ $key ] = array( 'id' => $c[ $key ], 'url' => $url );
		}
	}
	if ( '' !== trim( $c['food_text'] ) ) {
		$s['menu_food_text'] = $c['food_text'];
	}
	if ( '' !== trim( $c['drinks_text'] ) ) {
		$s['menu_drinks_text'] = $c['drinks_text'];
	}
	return $s;
}

add_action( 'admin_post_blv_save_carta', function () {
	if ( ! current_user_can( BLV_BE_HOME_MEDIA_CAP ) ) {
		wp_die( esc_html__( 'No tienes permiso para cambiar la carta.', 'bingo-essentials' ), 403 );
	}
	check_admin_referer( 'blv_save_carta' );

	$data = array();
	foreach ( array_keys( blv_be_carta_pdf_keys() ) as $key ) {
		$id           = absint( $_POST[ $key ] ?? 0 );
		$data[ $key ] = ( $id && 'application/pdf' === get_post_mime_type( $id ) ) ? $id : 0;
	}
	$data['food_text']   = sanitize_textarea_field( wp_unslash( $_POST['food_text'] ?? '' ) );
	$data['drinks_text'] = sanitize_textarea_field( wp_unslash( $_POST['drinks_text'] ?? '' ) );
	$data['updated']     = time();
	$data['updated_by']  = get_current_user_id();
	update_option( BLV_BE_CARTA_OPTION, $data, false );

	blv_be_portal_flush_all();
	wp_safe_redirect( blv_be_portal_url( 'carta', array( 'blv-saved' => '1' ) ) );
	exit;
} );

/* -------------------------------------------------------------------------
 * Datos de la sala
 * ---------------------------------------------------------------------- */

/** Días de la semana: clave schema.org => singular, plural, inicial. */
function blv_be_week_days() {
	return array(
		'Monday'    => array( 'lunes', 'lunes', 'L' ),
		'Tuesday'   => array( 'martes', 'martes', 'M' ),
		'Wednesday' => array( 'miércoles', 'miércoles', 'X' ),
		'Thursday'  => array( 'jueves', 'jueves', 'J' ),
		'Friday'    => array( 'viernes', 'viernes', 'V' ),
		'Saturday'  => array( 'sábado', 'sábados', 'S' ),
		'Sunday'    => array( 'domingo', 'domingos', 'D' ),
	);
}

/** Une palabras como en castellano: «a, b y c». */
function blv_be_join_es( $parts ) {
	$last = array_pop( $parts );
	return $parts ? implode( ', ', $parts ) . ' y ' . $last : (string) $last;
}

/**
 * Texto largo y corto de un tramo de horario a partir de los días.
 * Ej.: Lunes a jueves / L–J; Viernes, sábados y festivos / V, S y festivos.
 *
 * @return array{0:string,1:string}
 */
function blv_be_hours_label( $days, $holidays ) {
	$week  = blv_be_week_days();
	$keys  = array_keys( $week );
	$index = array();
	foreach ( (array) $days as $day ) {
		$i = array_search( $day, $keys, true );
		if ( false !== $i ) {
			$index[] = $i;
		}
	}
	$index = array_values( array_unique( $index ) );
	sort( $index );

	if ( ! $index ) {
		return array( 'Festivos', 'Festivos' );
	}

	$run = count( $index ) >= 3 && ( end( $index ) - $index[0] === count( $index ) - 1 );
	if ( $run ) {
		$first = $week[ $keys[ $index[0] ] ];
		$last  = $week[ $keys[ end( $index ) ] ];
		$long  = $first[0] . ' a ' . $last[0];
		$short = $first[2] . '–' . $last[2];
		if ( $holidays ) {
			$long  .= ' y festivos';
			$short .= ' y festivos';
		}
	} else {
		$long_parts  = array();
		$short_parts = array();
		foreach ( $index as $i ) {
			$long_parts[]  = $week[ $keys[ $i ] ][ count( $index ) > 1 || $holidays ? 1 : 0 ];
			$short_parts[] = $week[ $keys[ $i ] ][2];
		}
		if ( $holidays ) {
			$long_parts[]  = 'festivos';
			$short_parts[] = 'festivos';
		}
		$long  = blv_be_join_es( $long_parts );
		$short = blv_be_join_es( $short_parts );
	}

	return array( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $long, 0, 1 ) ) . mb_substr( $long, 1 ) : ucfirst( $long ), $short );
}

/** Lo guardado en el portal, normalizado. */
function blv_be_sala() {
	$data  = get_option( BLV_BE_SALA_OPTION, array() );
	$data  = is_array( $data ) ? $data : array();
	$hours = array();
	foreach ( (array) ( $data['hours'] ?? array() ) as $row ) {
		$hours[] = array(
			'days'     => array_values( array_intersect( array_keys( blv_be_week_days() ), (array) ( $row['days'] ?? array() ) ) ),
			'holidays' => ! empty( $row['holidays'] ),
			'opens'    => (string) ( $row['opens'] ?? '' ),
			'closes'   => (string) ( $row['closes'] ?? '' ),
		);
	}
	return array(
		'phone'      => (string) ( $data['phone'] ?? '' ),
		'hours'      => $hours,
		'parking'    => (string) ( $data['parking'] ?? '' ),
		'parking_at' => (string) ( $data['parking_at'] ?? '' ),
		'transport'  => (string) ( $data['transport'] ?? '' ),
		'updated'    => absint( $data['updated'] ?? 0 ),
		'updated_by' => absint( $data['updated_by'] ?? 0 ),
	);
}

/** Aplica lo guardado en el portal a los datos del negocio. */
function blv_be_sala_apply( $info ) {
	$sala = blv_be_sala();
	if ( ! $sala['updated'] ) {
		return $info;
	}
	$info['phone']      = $sala['phone'];
	$info['parking']    = $sala['parking'];
	$info['parking_at'] = $sala['parking_at'];
	$info['transport']  = $sala['transport'];
	if ( $sala['hours'] ) {
		$info['hours'] = array();
		foreach ( $sala['hours'] as $row ) {
			list( $label, $short ) = blv_be_hours_label( $row['days'], $row['holidays'] );
			$info['hours'][]       = array(
				'label'  => $label,
				'short'  => $short,
				'days'   => $row['days'],
				'opens'  => $row['opens'],
				'closes' => $row['closes'],
			);
		}
	}
	return $info;
}

/** Datos para el formulario: lo guardado o, la primera vez, lo que muestra la web. */
function blv_be_sala_form_data() {
	$sala = blv_be_sala();
	if ( $sala['updated'] ) {
		return $sala;
	}
	$info  = blv_be_business_info();
	$hours = array();
	foreach ( (array) $info['hours'] as $h ) {
		$hours[] = array(
			'days'     => (array) $h['days'],
			'holidays' => false !== stripos( (string) $h['label'], 'festivo' ),
			'opens'    => (string) $h['opens'],
			'closes'   => (string) $h['closes'],
		);
	}
	return array_merge(
		$sala,
		array(
			'phone'      => (string) $info['phone'],
			'hours'      => $hours,
			'parking'    => (string) $info['parking'],
			'parking_at' => (string) $info['parking_at'],
			'transport'  => (string) $info['transport'],
		)
	);
}

add_action( 'admin_post_blv_save_sala', function () {
	if ( ! current_user_can( BLV_BE_HOME_MEDIA_CAP ) ) {
		wp_die( esc_html__( 'No tienes permiso para cambiar los datos de la sala.', 'bingo-essentials' ), 403 );
	}
	check_admin_referer( 'blv_save_sala' );

	$time  = function ( $value ) {
		$value = sanitize_text_field( wp_unslash( (string) $value ) );
		// Acepta «3:00», «3.00», «0300» o «03:00» y lo guarda como «03:00».
		if ( ! preg_match( '/^(\d{1,2})[:.h]?(\d{2})$/', $value, $m ) || (int) $m[1] > 23 || (int) $m[2] > 59 ) {
			return '';
		}
		return sprintf( '%02d:%02d', $m[1], $m[2] );
	};
	$hours = array();
	foreach ( (array) ( $_POST['hours'] ?? array() ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$row      = (array) $row;
		$days     = array_values( array_intersect( array_keys( blv_be_week_days() ), array_map( 'sanitize_text_field', (array) ( $row['days'] ?? array() ) ) ) );
		$holidays = ! empty( $row['holidays'] );
		$opens    = $time( $row['opens'] ?? '' );
		$closes   = $time( $row['closes'] ?? '' );
		if ( ( $days || $holidays ) && $opens && $closes ) {
			$hours[] = array( 'days' => $days, 'holidays' => $holidays, 'opens' => $opens, 'closes' => $closes );
		}
	}
	if ( ! $hours ) {
		wp_safe_redirect( blv_be_portal_url( 'sala', array( 'blv-error' => 'horario' ) ) );
		exit;
	}

	$text  = function ( $key, $max ) {
		return mb_substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ), 0, $max ); // phpcs:ignore WordPress.Security.NonceVerification
	};
	$phone = trim( preg_replace( '/[^0-9+ ]/', '', $text( 'phone', 20 ) ) );

	update_option(
		BLV_BE_SALA_OPTION,
		array(
			'phone'      => $phone,
			'hours'      => $hours,
			'parking'    => $text( 'parking', 80 ),
			'parking_at' => $text( 'parking_at', 80 ),
			'transport'  => $text( 'transport', 120 ),
			'updated'    => time(),
			'updated_by' => get_current_user_id(),
		),
		false
	);

	blv_be_portal_flush_all();
	wp_safe_redirect( blv_be_portal_url( 'sala', array( 'blv-saved' => '1' ) ) );
	exit;
} );

/* -------------------------------------------------------------------------
 * Menú y recursos
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	$hook = add_menu_page(
		__( 'Portal del Bingo', 'bingo-essentials' ),
		__( 'Portal del Bingo', 'bingo-essentials' ),
		BLV_BE_HOME_MEDIA_CAP,
		BLV_BE_HOME_MEDIA_PAGE,
		'blv_be_portal_render',
		'dashicons-store',
		3
	);

	add_action( 'admin_enqueue_scripts', function ( $current ) use ( $hook ) {
		if ( $current !== $hook ) {
			return;
		}
		$tab = blv_be_portal_tab();
		wp_enqueue_style( 'blv-be-portal-fonts', BLV_BE_URL . 'assets/fonts/fonts.css', array(), BLV_BE_VERSION );
		wp_enqueue_style( 'blv-be-home-media', BLV_BE_URL . 'assets/css/admin-home-media.css', array( 'blv-be-portal-fonts' ), BLV_BE_VERSION );
		wp_enqueue_style( 'blv-be-portal', BLV_BE_URL . 'assets/css/portal.css', array( 'blv-be-home-media' ), BLV_BE_VERSION );
		if ( in_array( $tab, array( 'portada', 'carta' ), true ) ) {
			wp_enqueue_media();
		}
		if ( 'portada' === $tab ) {
			wp_enqueue_script( 'blv-be-home-media', BLV_BE_URL . 'assets/js/admin-home-media.js', array( 'jquery', 'jquery-ui-sortable' ), BLV_BE_VERSION, true );
		}
		wp_enqueue_script( 'blv-be-portal', BLV_BE_URL . 'assets/js/portal.js', array(), BLV_BE_VERSION, true );
		wp_add_inline_script(
			'blv-be-portal',
			'window.BLVPortal=' . wp_json_encode(
				array(
					'tab'   => $tab,
					'stats' => rest_url( 'blv/v1/estadisticas' ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'icons' => 'carta' === $tab ? array(
						'plus'  => blv_be_icon( 'plus' ),
						'trash' => blv_be_icon( 'trash' ),
						'caret' => blv_be_icon( 'caret-down' ),
					) : array(),
				)
			) . ';',
			'before'
		);
	} );

	// El equipo solo necesita el portal y la biblioteca de medios.
	if ( blv_be_is_marketing_user() ) {
		remove_menu_page( 'index.php' );
		remove_menu_page( 'edit-comments.php' );
		remove_menu_page( 'tools.php' );
	}
}, 20 );

// La dirección antigua del panel («Fotos Home») lleva al portal.
add_action( 'admin_init', function () {
	if ( 'blv-fotos-home' === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( blv_be_portal_url( 'portada' ) );
		exit;
	}
} );

/* -------------------------------------------------------------------------
 * Pantallas
 * ---------------------------------------------------------------------- */

function blv_be_portal_render() {
	if ( ! current_user_can( BLV_BE_HOME_MEDIA_CAP ) ) {
		return;
	}
	$tab   = blv_be_portal_tab();
	$saved = isset( $_GET['blv-saved'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$error = sanitize_key( wp_unslash( $_GET['blv-error'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$done  = array(
		'portada' => __( 'Guardado. La portada ya muestra las nuevas fotos.', 'bingo-essentials' ),
		'carta'   => __( 'Guardado. La carta ya está al día en la web.', 'bingo-essentials' ),
		'sala'    => __( 'Guardado. El horario y los datos ya salen en toda la web.', 'bingo-essentials' ),
	);
	?>
	<div class="blv-hm blv-portal" data-blv-portal>
		<header class="blv-hm-head blv-portal-head">
			<div class="blv-hm-head__inner">
				<div>
					<h1 class="blv-hm-title"><?php esc_html_e( 'Portal del Bingo', 'bingo-essentials' ); ?></h1>
					<p class="blv-hm-sub"><?php esc_html_e( 'Cambia la portada, la carta y los datos de la sala, y mira cuánta gente visita la web. Lo que guardes sale en la web al momento.', 'bingo-essentials' ); ?></p>
				</div>
				<a class="blv-hm-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Ver la web', 'bingo-essentials' ); ?>
					<?php echo blv_be_icon( 'arrow-square-out' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
			</div>
			<nav class="blv-portal-tabs" aria-label="<?php esc_attr_e( 'Secciones del portal', 'bingo-essentials' ); ?>">
				<ul class="blv-portal-tabs__list">
					<?php foreach ( blv_be_portal_tabs() as $key => $item ) : ?>
						<li>
							<a class="blv-portal-tab" href="<?php echo esc_url( blv_be_portal_url( $key ) ); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>>
								<?php echo blv_be_icon( $item[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span><?php echo esc_html( $item[0] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</header>

		<?php if ( $saved && isset( $done[ $tab ] ) ) : ?>
			<div class="blv-hm-toast" role="status" data-blv-portal-toast>
				<?php echo blv_be_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span><?php echo esc_html( $done[ $tab ] ); ?></span>
			</div>
		<?php elseif ( 'horario' === $error && 'sala' === $tab ) : ?>
			<div class="blv-hm-toast blv-hm-toast--error" role="alert" data-blv-portal-toast>
				<?php echo blv_be_icon( 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span><?php esc_html_e( 'No se ha guardado: hace falta al menos un tramo de horario con días, hora de apertura y hora de cierre.', 'bingo-essentials' ); ?></span>
			</div>
		<?php endif; ?>

		<?php
		if ( 'portada' === $tab ) {
			blv_be_home_media_render_page();
		} elseif ( 'carta' === $tab ) {
			blv_be_portal_render_carta();
		} elseif ( 'sala' === $tab ) {
			blv_be_portal_render_sala();
		} else {
			echo '<div class="blv-hm-form blv-stats-wrap" data-blv-stats><p class="blv-stats-wait">' . esc_html__( 'Cargando estadísticas…', 'bingo-essentials' ) . '</p></div>';
		}
		?>
	</div>
	<?php
}

/** Barra de guardado común. */
function blv_be_portal_bar( $updated, $updated_by, $first_time ) {
	$user = $updated_by ? get_userdata( $updated_by ) : null;
	?>
	<div class="blv-hm-bar" data-blv-portal-bar>
		<p class="blv-hm-bar__status" data-blv-portal-status aria-live="polite">
			<?php
			if ( $updated ) {
				printf(
					/* translators: 1: fecha, 2: usuario */
					esc_html__( 'Última actualización: %1$s%2$s', 'bingo-essentials' ),
					esc_html( wp_date( 'j M Y, H:i', $updated ) ),
					$user ? esc_html( ' · ' . $user->display_name ) : ''
				);
			} else {
				echo esc_html( $first_time );
			}
			?>
		</p>
		<button type="submit" class="blv-hm-btn blv-hm-btn--primary" data-blv-portal-submit>
			<?php esc_html_e( 'Guardar y publicar', 'bingo-essentials' ); ?>
		</button>
	</div>
	<?php
}

function blv_be_portal_render_carta() {
	$data = blv_be_carta();
	$view = $data['updated'] ? $data : array_merge( $data, blv_be_carta_from_elementor() );
	$page = blv_be_carta_widget()['post_id'];
	?>
	<form class="blv-hm-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-blv-portal-form>
		<input type="hidden" name="action" value="blv_save_carta">
		<?php wp_nonce_field( 'blv_save_carta' ); ?>

		<section class="blv-hm-section" aria-labelledby="blv-carta-pdf-title">
			<div class="blv-hm-section__head blv-hm-section__head--row">
				<div>
					<h2 id="blv-carta-pdf-title" class="blv-hm-h2"><?php esc_html_e( 'Cartas en PDF', 'bingo-essentials' ); ?></h2>
					<p class="blv-hm-help"><?php esc_html_e( 'Son las que se ven página a página en la web. Cuando cambien los platos o los precios, sube el PDF nuevo y cámbialo aquí.', 'bingo-essentials' ); ?></p>
				</div>
				<?php if ( $page ) : ?>
					<a class="blv-hm-link" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Ver la carta en la web', 'bingo-essentials' ); ?>
						<?php echo blv_be_icon( 'arrow-square-out' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				<?php endif; ?>
			</div>

			<ul class="blv-pdfs">
				<?php foreach ( blv_be_carta_pdf_keys() as $key => $labels ) : ?>
					<?php
					$id   = $view[ $key ];
					$url  = $id ? wp_get_attachment_url( $id ) : '';
					$file = $url ? wp_basename( $url ) : '';
					$date = $id ? get_the_date( 'j M Y', $id ) : '';
					?>
					<li class="blv-pdf" data-blv-pdf>
						<span class="blv-pdf__icon"><?php echo blv_be_icon( 'file-pdf' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div class="blv-pdf__body">
							<h3 class="blv-pdf__title"><?php echo esc_html( $labels[0] ); ?></h3>
							<p class="blv-pdf__file" data-blv-pdf-name>
								<?php
								if ( $file ) {
									/* translators: 1: nombre del archivo, 2: fecha */
									printf( esc_html__( '%1$s, subido el %2$s', 'bingo-essentials' ), esc_html( $file ), esc_html( $date ) );
								} else {
									esc_html_e( 'Sin PDF. La pestaña no se verá en la web.', 'bingo-essentials' );
								}
								?>
							</p>
						</div>
						<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $id ); ?>" data-blv-pdf-id>
						<div class="blv-pdf__actions">
							<a class="blv-hm-icon-btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" data-blv-pdf-open<?php echo $url ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( sprintf( __( 'Abrir el PDF de %s', 'bingo-essentials' ), $labels[0] ) ); ?>">
								<?php echo blv_be_icon( 'arrow-square-out' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
							<button type="button" class="blv-hm-btn blv-hm-btn--outline" data-blv-pdf-pick data-title="<?php echo esc_attr( $labels[1] ); ?>">
								<?php esc_html_e( 'Cambiar PDF', 'bingo-essentials' ); ?>
							</button>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<section class="blv-hm-section" aria-labelledby="blv-carta-text-title">
			<div class="blv-hm-section__head">
				<h2 id="blv-carta-text-title" class="blv-hm-h2"><?php esc_html_e( 'Platos y precios', 'bingo-essentials' ); ?></h2>
				<p class="blv-hm-help"><?php esc_html_e( 'Aparecen en la web debajo del visor de PDF y los leen Google y los lectores de pantalla. Cuando cambies un precio en el PDF, cámbialo también aquí.', 'bingo-essentials' ); ?></p>
			</div>

			<div class="blv-menu-editor" data-blv-menu-editor hidden></div>

			<div data-blv-menu-raw>
				<dl class="blv-menu-format">
					<div><dt><code># Panes</code></dt><dd><?php esc_html_e( 'Empieza una sección.', 'bingo-essentials' ); ?></dd></div>
					<div><dt><code>Nombre | descripción | precio</code></dt><dd><?php esc_html_e( 'Un plato por línea. La descripción se puede dejar vacía.', 'bingo-essentials' ); ?></dd></div>
					<div><dt><code>&gt; Texto</code></dt><dd><?php esc_html_e( 'Una nota debajo de la sección.', 'bingo-essentials' ); ?></dd></div>
				</dl>

				<div class="blv-menu-grid">
					<label class="blv-hm-field">
						<span class="blv-hm-label"><?php esc_html_e( 'Comida', 'bingo-essentials' ); ?></span>
						<textarea name="food_text" rows="20" spellcheck="true" data-blv-menu-text="comida"><?php echo esc_textarea( $view['food_text'] ); ?></textarea>
					</label>
					<label class="blv-hm-field">
						<span class="blv-hm-label"><?php esc_html_e( 'Bebidas', 'bingo-essentials' ); ?></span>
						<textarea name="drinks_text" rows="20" spellcheck="true" data-blv-menu-text="bebidas"><?php echo esc_textarea( $view['drinks_text'] ); ?></textarea>
					</label>
				</div>
			</div>
		</section>

		<?php blv_be_portal_bar( $data['updated'], $data['updated_by'], __( 'Esta es la carta que se ve ahora en la web.', 'bingo-essentials' ) ); ?>
	</form>
	<?php
}

/** Una fila del horario. $i es el índice del campo o «__i__» en la plantilla. */
function blv_be_portal_hour_row( $i, $row ) {
	$name = 'hours[' . $i . ']';
	list( $label ) = blv_be_hours_label( $row['days'], $row['holidays'] );
	?>
	<li class="blv-hour" data-blv-hour>
		<fieldset class="blv-hour__days">
			<legend class="blv-hm-label"><?php esc_html_e( 'Días', 'bingo-essentials' ); ?></legend>
			<div class="blv-days">
				<?php foreach ( blv_be_week_days() as $key => $day ) : ?>
					<label class="blv-day" title="<?php echo esc_attr( ucfirst( $day[0] ) ); ?>">
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[days][]" value="<?php echo esc_attr( $key ); ?>"<?php checked( in_array( $key, $row['days'], true ) ); ?>>
						<span aria-hidden="true"><?php echo esc_html( $day[2] ); ?></span>
						<span class="screen-reader-text"><?php echo esc_html( $day[0] ); ?></span>
					</label>
				<?php endforeach; ?>
				<label class="blv-day blv-day--wide">
					<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[holidays]" value="1"<?php checked( $row['holidays'] ); ?>>
					<span><?php esc_html_e( 'Festivos', 'bingo-essentials' ); ?></span>
				</label>
			</div>
		</fieldset>
		<label class="blv-hm-field blv-hour__time">
			<span class="blv-hm-label"><?php esc_html_e( 'Abre', 'bingo-essentials' ); ?></span>
			<input type="text" name="<?php echo esc_attr( $name ); ?>[opens]" value="<?php echo esc_attr( $row['opens'] ); ?>" inputmode="numeric" maxlength="5" placeholder="13:00" autocomplete="off" required>
		</label>
		<label class="blv-hm-field blv-hour__time">
			<span class="blv-hm-label"><?php esc_html_e( 'Cierra', 'bingo-essentials' ); ?></span>
			<input type="text" name="<?php echo esc_attr( $name ); ?>[closes]" value="<?php echo esc_attr( $row['closes'] ); ?>" inputmode="numeric" maxlength="5" placeholder="03:00" autocomplete="off" required>
		</label>
		<button type="button" class="blv-hm-icon-btn blv-hm-icon-btn--danger blv-hour__remove" data-blv-hour-remove aria-label="<?php esc_attr_e( 'Quitar este tramo', 'bingo-essentials' ); ?>">
			<?php echo blv_be_icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
		<p class="blv-hour__preview" data-blv-hour-preview>
			<?php echo esc_html( $row['opens'] && $row['closes'] ? $label . ': ' . $row['opens'] . ' – ' . $row['closes'] : $label ); ?>
		</p>
	</li>
	<?php
}

function blv_be_portal_render_sala() {
	$data = blv_be_sala_form_data();
	$info = blv_be_business_info();
	?>
	<form class="blv-hm-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-blv-portal-form>
		<input type="hidden" name="action" value="blv_save_sala">
		<?php wp_nonce_field( 'blv_save_sala' ); ?>

		<section class="blv-hm-section" aria-labelledby="blv-sala-hours-title">
			<div class="blv-hm-section__head blv-hm-section__head--row">
				<div>
					<h2 id="blv-sala-hours-title" class="blv-hm-h2"><?php esc_html_e( 'Horario', 'bingo-essentials' ); ?></h2>
					<p class="blv-hm-help"><?php esc_html_e( 'Cada tramo agrupa los días que abren a la misma hora. Si cierra después de medianoche, pon la hora de la madrugada (por ejemplo, 03:00).', 'bingo-essentials' ); ?></p>
				</div>
				<button type="button" class="blv-hm-btn blv-hm-btn--outline" data-blv-hour-add>
					<?php echo blv_be_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php esc_html_e( 'Añadir tramo', 'bingo-essentials' ); ?>
				</button>
			</div>

			<ol class="blv-hours" data-blv-hours>
				<?php
				foreach ( $data['hours'] as $i => $row ) {
					blv_be_portal_hour_row( $i, $row );
				}
				?>
			</ol>
			<template data-blv-hour-template>
				<?php blv_be_portal_hour_row( '__i__', array( 'days' => array(), 'holidays' => false, 'opens' => '', 'closes' => '' ) ); ?>
			</template>
		</section>

		<section class="blv-hm-section" aria-labelledby="blv-sala-contact-title">
			<div class="blv-hm-section__head">
				<h2 id="blv-sala-contact-title" class="blv-hm-h2"><?php esc_html_e( 'Teléfono y cómo llegar', 'bingo-essentials' ); ?></h2>
				<p class="blv-hm-help"><?php esc_html_e( 'Salen en el pie de todas las páginas, en la franja de la portada, en Dónde estamos y en la ficha que lee Google.', 'bingo-essentials' ); ?></p>
			</div>

			<div class="blv-sala-grid">
				<label class="blv-hm-field">
					<span class="blv-hm-label"><?php esc_html_e( 'Teléfono', 'bingo-essentials' ); ?></span>
					<input type="tel" name="phone" value="<?php echo esc_attr( $data['phone'] ); ?>" inputmode="tel" autocomplete="off" placeholder="<?php esc_attr_e( 'Ej.: 913 00 00 00', 'bingo-essentials' ); ?>">
					<span class="blv-hm-hint"><?php esc_html_e( 'Si lo dejas vacío, no aparece en la web.', 'bingo-essentials' ); ?></span>
				</label>
				<label class="blv-hm-field">
					<span class="blv-hm-label"><?php esc_html_e( 'Transporte público', 'bingo-essentials' ); ?></span>
					<input type="text" name="transport" value="<?php echo esc_attr( $data['transport'] ); ?>" maxlength="120">
				</label>
				<label class="blv-hm-field">
					<span class="blv-hm-label"><?php esc_html_e( 'Aparcamiento', 'bingo-essentials' ); ?></span>
					<input type="text" name="parking" value="<?php echo esc_attr( $data['parking'] ); ?>" maxlength="80">
				</label>
				<label class="blv-hm-field">
					<span class="blv-hm-label"><?php esc_html_e( 'Dirección del aparcamiento', 'bingo-essentials' ); ?></span>
					<input type="text" name="parking_at" value="<?php echo esc_attr( $data['parking_at'] ); ?>" maxlength="80">
				</label>
			</div>

			<p class="blv-sala-address">
				<?php echo blv_be_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span>
					<?php
					/* translators: %s: dirección */
					printf( esc_html__( 'La dirección (%s) no se cambia aquí: tiene que ser igual que en la ficha de Google.', 'bingo-essentials' ), esc_html( $info['street'] . ', ' . $info['postal_code'] . ' ' . $info['locality'] ) );
					?>
				</span>
			</p>
		</section>

		<?php blv_be_portal_bar( $data['updated'], $data['updated_by'], __( 'Estos son los datos que se ven ahora en la web.', 'bingo-essentials' ) ); ?>
	</form>
	<?php
}
