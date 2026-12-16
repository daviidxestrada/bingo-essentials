<?php
/**
 * Estadísticas propias sin cookies (Portal del Bingo › Estadísticas).
 *
 * Cada página pública avisa al servidor con un envío anónimo. No se guarda
 * nada en el navegador, ni la IP ni ningún identificador: solo totales por
 * día (páginas vistas, visitas que llegan de fuera, de dónde llegan, tipo de
 * dispositivo y clics en algunos botones). Los datos se borran a los dos años.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLV_BE_STATS_DB', '1' );
define( 'BLV_BE_STATS_DAYS', 731 );

function blv_be_stats_table() {
	global $wpdb;
	return $wpdb->prefix . 'blv_stats';
}

function blv_be_stats_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		'CREATE TABLE ' . blv_be_stats_table() . " (
		dia date NOT NULL,
		tipo varchar(12) NOT NULL,
		clave varchar(191) NOT NULL,
		n int unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (dia,tipo,clave)
	) " . $wpdb->get_charset_collate() . ';'
	);
	update_option( 'blv_be_stats_db', BLV_BE_STATS_DB, true );
}
add_action( 'plugins_loaded', function () {
	if ( get_option( 'blv_be_stats_db' ) !== BLV_BE_STATS_DB ) {
		blv_be_stats_install();
	}
} );

/** Suma uno a un contador del día. */
function blv_be_stats_bump( $type, $key ) {
	global $wpdb;
	$key = substr( (string) $key, 0, 191 );
	if ( '' === $key ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . blv_be_stats_table() . ' (dia,tipo,clave,n) VALUES (%s,%s,%s,1) ON DUPLICATE KEY UPDATE n=n+1', wp_date( 'Y-m-d' ), $type, $key ) );
}

/** Botones que se cuentan, con el nombre que ve el equipo. */
function blv_be_stats_actions() {
	return array(
		'como-llegar'         => 'Clics en «Cómo llegar» (abren Google Maps)',
		'llamar'              => 'Clics en el teléfono para llamar',
		'correo'              => 'Clics en una dirección de correo',
		'formulario-contacto' => 'Formularios de contacto enviados',
		'formulario-empleo'   => 'Candidaturas enviadas en «Trabaja con nosotros»',
		'instagram'           => 'Clics hacia Instagram',
		'facebook'            => 'Clics hacia Facebook',
		'youtube'             => 'Clics hacia YouTube',
	);
}

/** Traduce el sitio de procedencia a un nombre que el equipo reconozca. */
function blv_be_stats_source( $host, $utm ) {
	$utm   = strtolower( preg_replace( '/[^a-z0-9_.\-]/i', '', (string) $utm ) );
	$host  = strtolower( preg_replace( '/^www\./', '', (string) $host ) );
	$known = array(
		'~^(mail|webmail|correo|outlook)\.|outlook\.(live|office)\.com$~' => 'email',
		'~^(gemini|bard)\.google\.~'                                       => 'gemini',
		'~(^|\.)google\.~'                                                 => 'google',
		'~(^|\.)bing\.com$~'                                               => 'bing',
		'~(duckduckgo|yahoo|ecosia|qwant|yandex|brave)\.~'                 => 'buscadores',
		'~instagram\.com$~'                                                => 'instagram',
		'~(facebook\.com|fb\.me)$~'                                        => 'facebook',
		'~^(t\.co|x\.com|twitter\.com)$~'                                  => 'x',
		'~tiktok\.com$~'                                                   => 'tiktok',
		'~youtube\.com$|^youtu\.be$~'                                      => 'youtube',
		'~(chatgpt\.com|openai\.com)$~'                                    => 'chatgpt',
		'~perplexity\.ai$~'                                                => 'perplexity',
		'~copilot\.microsoft\.com$~'                                       => 'copilot',
		'~(whatsapp\.com|wa\.me)$~'                                        => 'whatsapp',
		'~tripadvisor\.~'                                                  => 'tripadvisor',
	);
	if ( '' !== $utm ) {
		if ( 'google-ads' === $utm ) {
			return 'google-ads';
		}
		// Unos ponen el dominio entero (utm_source=chatgpt.com) y otros solo el nombre (utm_source=instagram).
		foreach ( $known as $pattern => $name ) {
			if ( preg_match( $pattern, $utm ) || preg_match( $pattern, $utm . '.com' ) ) {
				return $name;
			}
		}
		return 'campana:' . substr( $utm, 0, 40 );
	}
	if ( '' === $host ) {
		return 'directo';
	}
	foreach ( $known as $pattern => $name ) {
		if ( preg_match( $pattern, $host ) ) {
			return $name;
		}
	}
	if ( ! preg_match( '/^[a-z0-9.\-]{3,70}$/', $host ) ) {
		return 'web:otras';
	}
	return 'web:' . $host;
}

function blv_be_stats_source_label( $key ) {
	$names = array(
		'directo'     => 'Directo (escriben la dirección, favoritos o apps)',
		'google'      => 'Google',
		'google-ads'  => 'Anuncios de Google',
		'bing'        => 'Bing',
		'buscadores'  => 'Otros buscadores',
		'instagram'   => 'Instagram',
		'facebook'    => 'Facebook',
		'x'           => 'X (Twitter)',
		'tiktok'      => 'TikTok',
		'youtube'     => 'YouTube',
		'chatgpt'     => 'ChatGPT',
		'perplexity'  => 'Perplexity',
		'copilot'     => 'Copilot',
		'gemini'      => 'Gemini',
		'whatsapp'    => 'WhatsApp',
		'tripadvisor' => 'Tripadvisor',
		'email'       => 'Correo electrónico',
		'web:otras'   => 'Otras webs',
	);
	if ( isset( $names[ $key ] ) ) {
		return $names[ $key ];
	}
	if ( 0 === strpos( $key, 'campana:' ) ) {
		return 'Campaña «' . substr( $key, 8 ) . '»';
	}
	if ( 0 === strpos( $key, 'web:' ) ) {
		return rawurldecode( substr( $key, 4 ) );
	}
	return $key;
}

function blv_be_stats_is_bot() {
	$agent = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
	return '' === $agent || preg_match( '/bot|crawl|spider|slurp|headless|lighthouse|pagespeed|preview|facebookexternalhit|curl|wget|python|monitor|scan/i', $agent );
}

function blv_be_stats_device() {
	$agent = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
	if ( preg_match( '/iPad|Tablet|Android(?!.*Mobile)/i', $agent ) ) {
		return 'tablet';
	}
	return preg_match( '/Mobi|iPhone|Android/i', $agent ) ? 'movil' : 'ordenador';
}

/** Solo cuenta lo que llega desde las propias páginas de la web. */
function blv_be_stats_from_site( WP_REST_Request $request ) {
	$from = $request->get_header( 'origin' ) ? $request->get_header( 'origin' ) : $request->get_header( 'referer' );
	$host = function ( $url ) {
		return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) );
	};
	return $from && $host( $from ) === $host( home_url() );
}

function blv_be_stats_page( $path, $missing ) {
	if ( $missing ) {
		return '404';
	}
	$path = strtolower( (string) $path );
	if ( ! preg_match( '~^/[a-z0-9\-/]{0,120}$~', $path ) ) {
		return '';
	}
	$path = '/' . trim( $path, '/' );
	if ( '/' === $path ) {
		return '/';
	}
	$page = get_page_by_path( trim( $path, '/' ) );
	return $page && 'publish' === $page->post_status ? $path . '/' : '';
}

function blv_be_stats_hit( WP_REST_Request $request ) {
	$reply = new WP_REST_Response( null, 204 );
	$reply->header( 'Cache-Control', 'no-store' );
	if ( ! blv_be_stats_from_site( $request ) || blv_be_stats_is_bot() ) {
		return $reply;
	}
	$data = json_decode( (string) $request->get_body(), true );
	if ( ! is_array( $data ) ) {
		return $reply;
	}
	if ( 'a' === ( $data['t'] ?? '' ) ) {
		$action = (string) ( $data['a'] ?? '' );
		if ( in_array( $action, array( 'como-llegar', 'llamar', 'correo', 'instagram', 'facebook', 'youtube' ), true ) ) {
			blv_be_stats_bump( 'accion', $action );
		}
		return $reply;
	}
	$page = blv_be_stats_page( $data['p'] ?? '', ! empty( $data['n'] ) );
	if ( '' === $page ) {
		return $reply;
	}
	blv_be_stats_bump( 'pagina', $page );
	if ( ! empty( $data['e'] ) ) {
		global $wpdb;
		$source = blv_be_stats_source( $data['o'] ?? '', $data['u'] ?? '' );
		if ( 0 === strpos( $source, 'web:' ) || 0 === strpos( $source, 'campana:' ) ) {
			// Un tope de nombres distintos al día impide llenar el panel de basura.
			$distinct = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . blv_be_stats_table() . " WHERE dia=%s AND tipo='origen'", wp_date( 'Y-m-d' ) ) );
			if ( $distinct > 60 ) {
				$source = 'web:otras';
			}
		}
		// Si el navegador dice desde qué página de otra web llega, se guarda esa dirección (sin parámetros).
		$path = (string) ( $data['r'] ?? '' );
		if ( 'web:otras' !== $source && 0 === strpos( $source, 'web:' ) && preg_match( '#^/[A-Za-z0-9\-._~/%]{1,160}$#', $path ) ) {
			$source = substr( $source . rtrim( $path, '/' ), 0, 191 );
		}
		blv_be_stats_bump( 'origen', $source );
		blv_be_stats_bump( 'dispositivo', blv_be_stats_device() );
		blv_be_stats_bump( 'entrada', $page );
	}
	if ( ! get_transient( 'blv_be_stats_purga' ) ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . blv_be_stats_table() . ' WHERE dia < %s', wp_date( 'Y-m-d', time() - BLV_BE_STATS_DAYS * DAY_IN_SECONDS ) ) );
		set_transient( 'blv_be_stats_purga', 1, DAY_IN_SECONDS );
	}
	return $reply;
}

add_action( 'rest_api_init', function () {
	register_rest_route(
		'blv/v1',
		'/visita',
		array(
			'methods'             => 'POST',
			'callback'            => 'blv_be_stats_hit',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'blv/v1',
		'/estadisticas',
		array(
			'methods'             => 'GET',
			'callback'            => 'blv_be_stats_report',
			'permission_callback' => function () {
				return current_user_can( BLV_BE_HOME_MEDIA_CAP );
			},
			'args'                => array(
				'dias' => array(
					'type'    => 'integer',
					'enum'    => array( 7, 30, 90, 365 ),
					'default' => 30,
				),
			),
		)
	);
} );

/* Formularios de Elementor enviados: se cuentan en el servidor, al guardarse. */
add_action( 'elementor_pro/forms/new_record', function () {
	if ( blv_be_stats_is_bot() ) {
		return;
	}
	$post_id = absint( $_POST['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$slug    = $post_id ? (string) get_post_field( 'post_name', $post_id ) : '';
	blv_be_stats_bump( 'accion', false !== strpos( $slug, 'trabaja' ) ? 'formulario-empleo' : 'formulario-contacto' );
} );

/*
 * El aviso se imprime en el pie de cada página pública. No se cuenta a quien
 * tiene la sesión iniciada, a los navegadores automáticos ni a quien pide
 * «no rastrear» (Do Not Track o Global Privacy Control).
 */
add_action( 'wp_footer', function () {
	if ( is_user_logged_in() || is_preview() || is_customize_preview() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$api = wp_json_encode( rest_url( 'blv/v1/visita' ) );
	$js  = "(()=>{try{const n=navigator;if(n.webdriver||n.globalPrivacyControl||n.doNotTrack==='1'||window.doNotTrack==='1')return;"
		. "const api=$api,send=d=>{const b=JSON.stringify(d);if(!(n.sendBeacon&&n.sendBeacon(api,b)))fetch(api,{method:'POST',body:b,keepalive:true,credentials:'omit'}).catch(()=>{})};"
		. "const bare=h=>h.replace(/^www\\./,''),q=new URLSearchParams(location.search);let from='',path='';try{if(document.referrer){const r=new URL(document.referrer);from=bare(r.hostname);path=r.pathname}}catch(e){}"
		. "const how=(performance.getEntriesByType?.('navigation')[0]||{}).type,hit={t:'v',p:location.pathname,n:document.body.classList.contains('error404')?1:0};"
		. "if(from!==bare(location.hostname)&&how!=='reload'&&how!=='back_forward'){hit.e=1;hit.o=from;hit.u=(q.get('utm_source')||(q.has('gclid')?'google-ads':'')).slice(0,40);if(path.length>1)hit.r=path.slice(0,160)}send(hit);"
		. "const kinds=[[/^tel:/,'llamar'],[/^mailto:/,'correo'],[/google\\.[a-z.]+\\/maps|maps\\.google\\.|maps\\.app\\.goo\\.gl/,'como-llegar'],[/instagram\\.com/,'instagram'],[/facebook\\.com/,'facebook'],[/youtube\\.com|youtu\\.be/,'youtube']];"
		. "const click=e=>{const a=e.target.closest&&e.target.closest('a[href]');if(!a)return;for(const[r,k]of kinds)if(r.test(a.href)){send({t:'a',a:k});break}};"
		. "addEventListener('click',click,true);addEventListener('auxclick',e=>{if(e.button===1)click(e)},true)}catch(e){}})();";
	wp_print_inline_script_tag( $js, array( 'id' => 'blv-estadisticas' ) );
}, 100 );

function blv_be_stats_page_label( $path ) {
	if ( '/' === $path ) {
		return 'Inicio';
	}
	if ( '404' === $path ) {
		return 'Página no encontrada';
	}
	$page = get_page_by_path( trim( $path, '/' ) );
	return $page ? get_the_title( $page ) : $path;
}

/** Totales para el portal: el periodo elegido y el anterior de la misma duración. */
function blv_be_stats_report( WP_REST_Request $request ) {
	global $wpdb;
	$days   = (int) $request['dias'];
	$today  = wp_date( 'Y-m-d' );
	$from   = wp_date( 'Y-m-d', strtotime( $today . ' -' . ( $days - 1 ) . ' days' ) );
	$before = wp_date( 'Y-m-d', strtotime( $from . ' -' . $days . ' days' ) );
	$table  = blv_be_stats_table();
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT dia,tipo,clave,n FROM $table WHERE dia >= %s ORDER BY dia", $before ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$first  = $wpdb->get_var( "SELECT MIN(dia) FROM $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$totals  = array(
		'now'  => array( 'visitas' => 0, 'paginas' => 0, 'acciones' => array() ),
		'prev' => array( 'visitas' => 0, 'paginas' => 0, 'acciones' => array() ),
	);
	$daily   = array();
	$sources = array();
	$pages   = array();
	$devices = array( 'movil' => 0, 'ordenador' => 0, 'tablet' => 0 );

	foreach ( (array) $rows as $row ) {
		$n      = (int) $row['n'];
		$bucket = $row['dia'] >= $from ? 'now' : 'prev';
		if ( 'entrada' === $row['tipo'] ) {
			$totals[ $bucket ]['visitas'] += $n;
		} elseif ( 'pagina' === $row['tipo'] ) {
			$totals[ $bucket ]['paginas'] += $n;
		} elseif ( 'accion' === $row['tipo'] ) {
			$totals[ $bucket ]['acciones'][ $row['clave'] ] = ( $totals[ $bucket ]['acciones'][ $row['clave'] ] ?? 0 ) + $n;
		}
		if ( 'now' !== $bucket ) {
			continue;
		}
		$day = $row['dia'];
		if ( 'entrada' === $row['tipo'] ) {
			$daily[ $day ]['visitas'] = ( $daily[ $day ]['visitas'] ?? 0 ) + $n;
		}
		if ( 'pagina' === $row['tipo'] ) {
			$daily[ $day ]['paginas']   = ( $daily[ $day ]['paginas'] ?? 0 ) + $n;
			$pages[ $row['clave'] ] = ( $pages[ $row['clave'] ] ?? 0 ) + $n;
		}
		if ( 'origen' === $row['tipo'] ) {
			$sources[ $row['clave'] ] = ( $sources[ $row['clave'] ] ?? 0 ) + $n;
		}
		if ( 'dispositivo' === $row['tipo'] && isset( $devices[ $row['clave'] ] ) ) {
			$devices[ $row['clave'] ] += $n;
		}
	}

	$series = array();
	for ( $day = $from; $day <= $today; $day = wp_date( 'Y-m-d', strtotime( $day . ' +1 day' ) ) ) {
		$series[] = array(
			'dia'     => $day,
			'visitas' => $daily[ $day ]['visitas'] ?? 0,
			'paginas' => $daily[ $day ]['paginas'] ?? 0,
		);
	}
	arsort( $sources );
	arsort( $pages );

	$list = function ( $items, $label ) {
		$out = array();
		foreach ( $items as $key => $n ) {
			$row = array( 'clave' => (string) $key, 'nombre' => call_user_func( $label, (string) $key ), 'n' => $n );
			if ( 0 === strpos( (string) $key, 'web:' ) && 'web:otras' !== $key ) {
				$row['enlace'] = 'https://' . substr( (string) $key, 4 );
			}
			$out[] = $row;
		}
		return $out;
	};

	$actions = array();
	foreach ( blv_be_stats_actions() as $key => $label ) {
		$actions[] = array(
			'clave'  => $key,
			'nombre' => $label,
			'n'      => $totals['now']['acciones'][ $key ] ?? 0,
			'antes'  => $totals['prev']['acciones'][ $key ] ?? 0,
		);
	}

	$reply = new WP_REST_Response(
		array(
			'dias'         => $days,
			'desde'        => $from,
			'hasta'        => $today,
			'inicio'       => $first,
			'totales'      => array( 'visitas' => $totals['now']['visitas'], 'paginas' => $totals['now']['paginas'] ),
			'antes'        => array( 'visitas' => $totals['prev']['visitas'], 'paginas' => $totals['prev']['paginas'], 'hay' => $first && $first < $from ),
			'serie'        => $series,
			'acciones'     => $actions,
			'dispositivos' => $devices,
			'origenes'     => array_slice( $list( $sources, 'blv_be_stats_source_label' ), 0, 12 ),
			'paginas'      => array_slice( $list( $pages, 'blv_be_stats_page_label' ), 0, 10 ),
		)
	);
	$reply->header( 'Cache-Control', 'no-store' );
	return $reply;
}
