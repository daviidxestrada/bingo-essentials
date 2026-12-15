<?php
/**
 * Redirecciones 301 de la web antigua de Bingo Las Vegas.
 *
 * La web anterior tenía unas 130 páginas (menús, prensa, famosos, sorteos,
 * Tarjeta Vegas Club...) que hoy dan 404 y siguen enlazadas desde fuera y
 * en el índice de Google. Este archivo las envía con un 301 a la página
 * actual más parecida.
 *
 * Seguridad: solo actúa cuando WordPress ya ha decidido que la petición es un
 * 404, así que nunca pisa una página, entrada o archivo que exista.
 *
 * Origen del mapa: seo-bingolasvegas/plan/redirecciones-301.csv (128 rutas).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mapa exacto: ruta antigua (sin barra final, en minúsculas) => ruta nueva.
 *
 * @return array<string,string>
 */
function blv_be_legacy_redirect_map() {
	return array(
		'/bingo-electronico' => '/',
		'/bingo-las-vegas-regalo-6-000-euros' => '/',
		'/bingo-tradicional' => '/',
		'/bingo/bingo-electronico' => '/',
		'/bingo/bingo-tradicional' => '/',
		'/bingo/maquinas-recreativas' => '/',
		'/bingo/slot-bingo' => '/',
		'/concursos' => '/',
		'/entrega-premiados-del-sorteo-del-coche' => '/',
		'/la-prima-de-mas-de-5000e' => '/',
		'/mapa-web' => '/',
		'/maquina-recreativa' => '/',
		'/maquinas-recreativas' => '/',
		'/partida-de-bingo-de-20-000-e-para-la-historia' => '/',
		'/premios-y-sorteos-bingo-las-vegas' => '/',
		'/promociones-bingo-las-vegas' => '/',
		'/slot-bingo' => '/',
		'/sorteo-citroen-c4-cactus-27-enero' => '/',
		'/sorteo-dacia-sandero-27-octubre' => '/',
		'/sorteo-volkswagen-polo-1-diciembre' => '/',
		'/sorteo-volkswagen-polo-3-marzo' => '/',
		'/tarjeta-fidelizacion' => '/',
		'/tarjeta-vegas-club' => '/',
		'/tarjeta-vegas-club/ventajas-vegas-club' => '/',
		'/videojuegos' => '/',
		'/aviso-legal' => '/aviso-legal-2/',
		'/fran-rincon-queremos-publico-se-sorprenda-al-encontrar-alta-cocina-bingo' => '/carta/',
		'/menu-diario' => '/carta/',
		'/menu-gourmet' => '/carta/',
		'/nuevas-innovaciones-en-el-menu' => '/carta/',
		'/que-hacer-hoy-en-madrid' => '/carta/',
		'/que-hacer-hoy-en-madrid/cocteleria' => '/carta/',
		'/que-hacer-hoy-en-madrid/menu-diario' => '/carta/',
		'/que-hacer-hoy-en-madrid/menu-gourmet' => '/carta/',
		'/contacto' => '/contacto/',
		'/contacto/solicitud-formulario-enviada' => '/contacto/',
		'/inscripcion' => '/contacto/',
		'/reservas-online' => '/contacto/',
		'/reservas-online/reserva-mediodia' => '/contacto/',
		'/reservas-online/reserva-noche' => '/contacto/',
		'/22-anos-construyendo-el-futuro' => '/nuestra-historia/',
		'/alaska-y-mario-celebran-sus-20-anos-de-amor-en-bingo-las-vegas' => '/nuestra-historia/',
		'/alberto-isla-ficha-por-el-bingo-las-vegas' => '/nuestra-historia/',
		'/aless-gibaja' => '/nuestra-historia/',
		'/aniversario-bingo-las-vegas-2015' => '/nuestra-historia/',
		'/antonio-renedo-el-cajero-de-las-vegas' => '/nuestra-historia/',
		'/begona-paternidad-kiko-hernandez' => '/nuestra-historia/',
		'/bingo-las-vegas-en-san-isidro-2014' => '/nuestra-historia/',
		'/cadillac-of-fame-2' => '/nuestra-historia/',
		'/cadillac-of-fame' => '/nuestra-historia/',
		'/carmen-se-ha-llevado-una-tableta' => '/nuestra-historia/',
		'/cena-de-navidad-equipo-bingo-las-vegas' => '/nuestra-historia/',
		'/chelo-una-vida-repartiendo-premios' => '/nuestra-historia/',
		'/concursantes-gran-hermano-17' => '/nuestra-historia/',
		'/despedida-rosa-valenty' => '/nuestra-historia/',
		'/dia-de-la-madre-2016' => '/nuestra-historia/',
		'/dia-de-la-madre-2020' => '/nuestra-historia/',
		'/dia-de-la-madre' => '/nuestra-historia/',
		'/dia-del-padre-2016' => '/nuestra-historia/',
		'/dia-del-padre' => '/nuestra-historia/',
		'/elena-se-lleva-un-reloj' => '/nuestra-historia/',
		'/espectacular-dia-de-la-madre-en-bingo-las-vegas' => '/nuestra-historia/',
		'/fallece-nuestra-fundadora-begona-sierra' => '/nuestra-historia/',
		'/halloween-2013' => '/nuestra-historia/',
		'/halloween-2017-las-vegas' => '/nuestra-historia/',
		'/halloween-2018-las-vegas' => '/nuestra-historia/',
		'/halloween-2021-las-vegas' => '/nuestra-historia/',
		'/historias-del-bingo-2' => '/nuestra-historia/',
		'/historias-del-bingo' => '/nuestra-historia/',
		'/historias' => '/nuestra-historia/',
		'/homenaje-a-las-meninas' => '/nuestra-historia/',
		'/isa-pantoja-celebra-su-cumpleanos-en-bingo-las-vegas' => '/nuestra-historia/',
		'/kiko-hernandez-montserrat-un-cochazo-y-otra-noche-historica' => '/nuestra-historia/',
		'/kiko-matamoros-cristina-posan-en-las-vegas' => '/nuestra-historia/',
		'/kiko-vuelve-a-salvame' => '/nuestra-historia/',
		'/la-gran-noche-de-josh-hutcherson-en-bingo-las-vegas' => '/nuestra-historia/',
		'/la-noche-de-alberto-isla' => '/nuestra-historia/',
		'/la-que-se-avecina-en-el-bingo' => '/nuestra-historia/',
		'/las-vegas-elegida-como-plato-en-diferentes-series-anuncios' => '/nuestra-historia/',
		'/las-vegas-en-ifema' => '/nuestra-historia/',
		'/lorena-triunfa-concurso-cadillac-rosa' => '/nuestra-historia/',
		'/luciano-cadenzo-en-la-sala-las-vegas' => '/nuestra-historia/',
		'/mannequin-bingo-las-vegas' => '/nuestra-historia/',
		'/nos-vestimos-de-chulapos' => '/nuestra-historia/',
		'/nuestro-cadillacrosa-es-protagonista-del-late-night-de-antena-3-junto-a-risto-mejide-y-carlos-sainz' => '/nuestra-historia/',
		'/origenes-del-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa' => '/nuestra-historia/',
		'/prensa/alberto-isla-atiende-salvame-de-luxe-desde-el-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa/alberto-isla-camarero-estrella-en-el-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa/alberto-isla-comienza-trabajar-2' => '/nuestra-historia/',
		'/prensa/alberto-isla-comienza-trabajar' => '/nuestra-historia/',
		'/prensa/alberto-isla-empieza-una-nueva-vida' => '/nuestra-historia/',
		'/prensa/alberto-isla-interviene-en-salvame-de-luxe' => '/nuestra-historia/',
		'/prensa/alberto-sobre-chabelita-es-la-madre-de-mi-hijo-y-poco-mas' => '/nuestra-historia/',
		'/prensa/asi-es-bingo-las-vegas-donde-trabaja-alberto-isla' => '/nuestra-historia/',
		'/prensa/begona-sierra-con-parte-del-equipo-de-salvame' => '/nuestra-historia/',
		'/prensa/cena-benefica-la-fundacion-padre-angel-mensajeros-la-paz' => '/nuestra-historia/',
		'/prensa/cena-de-navidad-de-salvame' => '/nuestra-historia/',
		'/prensa/cuentame-en-el-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa/el-diario-de-jorge-javier-vazquez' => '/nuestra-historia/',
		'/prensa/el-programa-ana-rosa-entrevista-al-director-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa/kiko-hernandez-entrevista-angel-vilches-en-el-bingo-las-vegas' => '/nuestra-historia/',
		'/prensa/kiko-hernandez-va-al-bingo-las-vegas-desde-salvame-de-luxe' => '/nuestra-historia/',
		'/prensa/los-bingos-cantan-linea' => '/nuestra-historia/',
		'/prensa/premios-sol-de-oro' => '/nuestra-historia/',
		'/prensa/salvame-deluxe-domina-con-alberto' => '/nuestra-historia/',
		'/prensa/tira-comica-en-que-dices-qmd' => '/nuestra-historia/',
		'/prensa/viva-el-rey-aunque-pierda' => '/nuestra-historia/',
		'/rosa-valenty-puro-teatro-en-las-vegas' => '/nuestra-historia/',
		'/san-isidro-2015-en-las-vegas' => '/nuestra-historia/',
		'/san-isidro-2016' => '/nuestra-historia/',
		'/san-isidro-en-bingo-las-vegas' => '/nuestra-historia/',
		'/san-valentin-2016-en-bingo-las-vegas' => '/nuestra-historia/',
		'/san-valentin-2018-las-vegas' => '/nuestra-historia/',
		'/san-valentin-2019-las-vegas' => '/nuestra-historia/',
		'/san-valentin-en-bingo-las-vegas' => '/nuestra-historia/',
		'/seguimos-abiertos-siempre-contigo' => '/nuestra-historia/',
		'/sofia-suescun-en-bingo-las-vegas' => '/nuestra-historia/',
		'/somos-familia' => '/nuestra-historia/',
		'/supervivientes-2017-las-vegas' => '/nuestra-historia/',
		'/truco-trato-y-bingo-las-vegas' => '/nuestra-historia/',
		'/una-superviviente-relojes-de-lujo-y-mucha-fiesta-en-las-vegas' => '/nuestra-historia/',
		'/video-presentacion-bingo-las-vegas' => '/nuestra-historia/',
		'/politica-de-cookies' => '/politica-de-cookies-2/',
		'/baja-comunicaciones' => '/politica-de-privacidad-2/',
		'/baja-comunicaciones/baja-solicitud-recibida' => '/politica-de-privacidad-2/',
		'/trabaja-con-nosotros' => '/trabaja-con-nosotros/',
		'/trabaja-con-nosotros/solicitud-empleo-enviada' => '/trabaja-con-nosotros/',
	);
}

/**
 * Destino de una ruta antigua, o cadena vacía si no hay redirección.
 *
 * @param string $path Ruta de la petición, sin dominio ni query string.
 * @return string Ruta de destino (con barras) o ''.
 */
function blv_be_legacy_redirect_target( $path ) {
	$path = strtolower( rawurldecode( (string) $path ) );
	$path = '/' . trim( $path, '/' );

	if ( '/' === $path ) {
		return '';
	}

	$map = blv_be_legacy_redirect_map();
	if ( isset( $map[ $path ] ) ) {
		return $map[ $path ];
	}

	// Etiquetas del blog antiguo: /tag/lo-que-sea/.
	if ( preg_match( '#^/tag/[^/]+(/page/[0-9]+)?$#', $path ) ) {
		return '/nuestra-historia/';
	}

	// Paginación de secciones antiguas: /seccion/page/2/. Si la sección existe
	// en el mapa se respeta su destino; si no, va a Nuestra Historia.
	if ( preg_match( '#^(/.+)/page/[0-9]+$#', $path, $m ) ) {
		return isset( $map[ $m[1] ] ) ? $map[ $m[1] ] : '/nuestra-historia/';
	}

	return '';
}

/**
 * Redirige con 301 las peticiones 404 que tienen destino en el mapa.
 *
 * Prioridad 1: antes de que redirect_canonical (prioridad 10) intente adivinar
 * una URL parecida.
 */
function blv_be_legacy_redirects() {
	if ( ! is_404() || is_admin() ) {
		return;
	}

	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path    = wp_parse_url( $request, PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		return;
	}

	$target = blv_be_legacy_redirect_target( $path );
	if ( '' === $target ) {
		return;
	}

	wp_safe_redirect( home_url( $target ), 301, 'Bingo Essentials' );
	exit;
}
add_action( 'template_redirect', 'blv_be_legacy_redirects', 1 );
