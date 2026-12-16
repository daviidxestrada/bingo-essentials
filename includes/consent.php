<?php
/**
 * Gestor de cookies propio de Bingo Las Vegas.
 *
 * Sustituye a Complianz. Cumple la LSSI (art. 22.2), el RGPD y la Guía
 * sobre el uso de las cookies de la AEPD (julio de 2023):
 *  - Antes de elegir solo funcionan las cookies necesarias.
 *  - "Rechazar" está al mismo nivel y con el mismo formato que "Aceptar".
 *  - Seguir navegando no cuenta como consentimiento.
 *  - La elección se puede cambiar en cualquier momento desde el pie
 *    ("Configurar cookies") y desde la política de cookies.
 *
 * Todo lo decide el navegador (JavaScript), así que la página en caché
 * es la misma para todos los visitantes.
 *
 * Para añadir un servicio nuevo: añádelo a blv_be_consent_categories()
 * y sube BLV_BE_CONSENT_VERSION para que se vuelva a preguntar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Versión de la lista de servicios. Al subirla se vuelve a pedir el consentimiento. */
define( 'BLV_BE_CONSENT_VERSION', '1' );

/** Cookie propia donde se guarda la elección. */
define( 'BLV_BE_CONSENT_COOKIE', 'blv_consent' );

/** Días que se recuerda la elección (la AEPD admite hasta 24 meses). */
define( 'BLV_BE_CONSENT_DAYS', 365 );

/** Fecha de la última revisión de la política de cookies. */
define( 'BLV_BE_CONSENT_UPDATED', '16 de diciembre de 2026' );

/**
 * Categorías y servicios. Es la única fuente de verdad: el panel de
 * preferencias y la tabla de la política de cookies salen de aquí.
 */
function blv_be_consent_categories() {
	return array(
		'necesarias' => array(
			'label'       => 'Necesarias',
			'required'    => true,
			'description' => 'Hacen que la web funcione y sea segura. Están exentas de consentimiento y no se pueden desactivar.',
			'items'       => array(
				array(
					'name'     => 'blv_consent',
					'owner'    => 'Bingo Las Vegas',
					'purpose'  => 'Guarda tu elección sobre cookies para no volver a preguntarte.',
					'duration' => '12 meses',
				),
				array(
					'name'     => '_GRECAPTCHA',
					'owner'    => 'Google (reCAPTCHA)',
					'purpose'  => 'Protege los formularios de Contacto y Trabaja con nosotros frente a envíos automáticos. Solo se usa en esas dos páginas.',
					'duration' => '6 meses',
				),
				array(
					'name'     => '__cf_bm, cf_clearance',
					'owner'    => 'Vimeo (mediante Cloudflare)',
					'purpose'  => 'Seguridad del reproductor de los vídeos de la web. Los vídeos se cargan en modo «no rastrear»: Vimeo no guarda estadísticas de tu visita.',
					'duration' => '__cf_bm: 30 minutos. cf_clearance: hasta 1 año, solo si salta una comprobación de seguridad',
				),
				array(
					'name'     => 'wpEmojiSettingsSupports',
					'owner'    => 'Bingo Las Vegas (almacenamiento de sesión)',
					'purpose'  => 'Comprueba si tu navegador muestra emojis. No guarda datos personales.',
					'duration' => 'Hasta que cierras el navegador',
				),
				array(
					'name'     => 'wordpress_*, wp-settings-*',
					'owner'    => 'Bingo Las Vegas',
					'purpose'  => 'Solo para el personal que entra en el panel de gestión de la web.',
					'duration' => 'De la sesión a 1 año',
				),
			),
		),
		'mapas'      => array(
			'label'       => 'Mapas de Google',
			'required'    => false,
			'description' => 'Muestran el mapa interactivo en Dónde estamos y Contacto. Al cargarlo, Google conoce tu dirección IP y puede instalar sus propias cookies. Si no lo activas, verás un aviso con un enlace para abrir la ubicación en Google Maps.',
			'items'       => array(
				array(
					'name'     => 'NID, AEC y otras de google.com',
					'owner'    => 'Google Ireland Ltd.',
					'purpose'  => 'Funcionamiento del mapa, seguridad y preferencias. Según la política de Google, también pueden usarse para personalizar publicidad.',
					'duration' => 'Hasta 13 meses',
				),
			),
		),
	);
}

/** Categorías opcionales (las que necesitan permiso). */
function blv_be_consent_optional() {
	return array_keys( array_filter( blv_be_consent_categories(), function ( $c ) {
		return empty( $c['required'] );
	} ) );
}

/** Enlace a la política de cookies. */
function blv_be_consent_policy_url() {
	$page = get_page_by_path( 'politica-de-cookies-2' );
	return $page ? get_permalink( $page ) : home_url( '/politica-de-cookies-2/' );
}

/** ¿Estamos en el editor o la vista previa de Elementor? */
function blv_be_consent_is_editor() {
	if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}
	return class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
}

/* -----------------------------------------------------------------
 * Recursos
 * ----------------------------------------------------------------- */

function blv_be_consent_assets() {
	if ( is_admin() || blv_be_consent_is_editor() ) {
		return;
	}
	wp_enqueue_style( 'blv-be-consent', BLV_BE_URL . 'assets/css/consent.css', array( 'blv-de-fonts' ), BLV_BE_VERSION );
	wp_enqueue_script( 'blv-be-consent', BLV_BE_URL . 'assets/js/consent.js', array(), BLV_BE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'blv_be_consent_assets', 20 );

/**
 * Las fuentes ya se sirven desde la propia web (assets/fonts): Elementor
 * no tiene que pedirlas a Google, que recibiría la IP de cada visitante.
 */
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

/* -----------------------------------------------------------------
 * Aviso y panel de preferencias
 * ----------------------------------------------------------------- */

/** HTML del aviso y del panel. Igual para todos: lo muestra el navegador. */
function blv_be_consent_markup() {
	$cats   = blv_be_consent_categories();
	$policy = blv_be_consent_policy_url();

	$html  = '<div id="blv-consent" class="blv-cc" data-cookie="' . esc_attr( BLV_BE_CONSENT_COOKIE ) . '" data-version="' . esc_attr( BLV_BE_CONSENT_VERSION ) . '" data-days="' . esc_attr( BLV_BE_CONSENT_DAYS ) . '" data-optional="' . esc_attr( implode( ',', blv_be_consent_optional() ) ) . '">';

	// Primera capa.
	$html .= '<section class="blv-cc__banner" role="region" aria-label="Aviso de cookies" hidden>';
	$html .= '<p class="blv-cc__title">' . blv_be_icon( 'cookie', 'blv-cc__icon' ) . '<span>Cookies, solo las justas</span></p>';
	$html .= '<p class="blv-cc__text">Usamos las imprescindibles para que la web funcione. El mapa de Google solo se carga si lo aceptas, porque Google instala sus propias cookies. Todo el detalle, en la <a href="' . esc_url( $policy ) . '">política de cookies</a>.</p>';
	$html .= '<div class="blv-cc__actions">';
	$html .= '<button type="button" class="blv-cc__btn" data-blv-cc="reject">Rechazar</button>';
	$html .= '<button type="button" class="blv-cc__btn" data-blv-cc="accept">Aceptar</button>';
	$html .= '</div>';
	$html .= '<button type="button" class="blv-cc__more" data-blv-consent-open>' . blv_be_icon( 'sliders-horizontal' ) . '<span>Configurar</span></button>';
	$html .= '</section>';

	// Segunda capa.
	$html .= '<dialog id="blv-cc-panel" class="blv-cc__panel" aria-labelledby="blv-cc-panel-title">';
	$html .= '<div class="blv-cc__panel-head">';
	$html .= '<h2 id="blv-cc-panel-title" class="blv-cc__panel-title">Preferencias de cookies</h2>';
	$html .= '<button type="button" class="blv-cc__close" data-blv-cc="close" aria-label="Cerrar sin guardar">' . blv_be_icon( 'x' ) . '</button>';
	$html .= '</div>';
	$html .= '<div class="blv-cc__panel-body">';
	$html .= '<p class="blv-cc__lead">Elige qué permites. Puedes cambiarlo cuando quieras desde «Configurar cookies», al pie de cada página.</p>';
	$html .= '<ul class="blv-cc__cats">';
	foreach ( $cats as $key => $cat ) {
		$id    = 'blv-cc-cat-' . $key;
		$html .= '<li class="blv-cc__cat">';
		$html .= '<div class="blv-cc__cat-head">';
		$html .= '<h3 class="blv-cc__cat-name" id="' . esc_attr( $id ) . '-label">' . esc_html( $cat['label'] ) . '</h3>';
		if ( ! empty( $cat['required'] ) ) {
			$html .= '<span class="blv-cc__always">' . blv_be_icon( 'shield-check' ) . 'Siempre activas</span>';
		} else {
			$html .= '<label class="blv-cc__switch"><input type="checkbox" role="switch" id="' . esc_attr( $id ) . '" data-blv-cc-cat="' . esc_attr( $key ) . '" aria-labelledby="' . esc_attr( $id ) . '-label" aria-describedby="' . esc_attr( $id ) . '-desc"><span class="blv-cc__track" aria-hidden="true"></span></label>';
		}
		$html .= '</div>';
		$html .= '<p class="blv-cc__cat-desc" id="' . esc_attr( $id ) . '-desc">' . esc_html( $cat['description'] ) . '</p>';
		$html .= '<details class="blv-cc__details"><summary>' . blv_be_icon( 'caret-down' ) . 'Ver las cookies (' . count( $cat['items'] ) . ')</summary><dl class="blv-cc__list">';
		foreach ( $cat['items'] as $item ) {
			$html .= '<div class="blv-cc__item"><dt>' . esc_html( $item['name'] ) . '<span>' . esc_html( $item['owner'] ) . '</span></dt><dd>' . esc_html( $item['purpose'] ) . '<span class="blv-cc__dur">Duración: ' . esc_html( $item['duration'] ) . '</span></dd></div>';
		}
		$html .= '</dl></details>';
		$html .= '</li>';
	}
	$html .= '</ul>';
	$html .= '<p class="blv-cc__note"><strong>Visitas sin cookies.</strong> Contamos las visitas en nuestro propio servidor, sin cookies y sin guardar tu dirección IP ni nada que te identifique. Si tu navegador pide «no rastrear», no contamos tu visita.</p>';
	$html .= '</div>';
	$html .= '<div class="blv-cc__panel-foot">';
	$html .= '<div class="blv-cc__actions">';
	$html .= '<button type="button" class="blv-cc__btn" data-blv-cc="reject">Rechazar todo</button>';
	$html .= '<button type="button" class="blv-cc__btn" data-blv-cc="accept">Aceptar todo</button>';
	$html .= '</div>';
	$html .= '<button type="button" class="blv-cc__btn blv-cc__btn--save" data-blv-cc="save">Guardar mi selección</button>';
	$html .= '<a class="blv-cc__policy" href="' . esc_url( $policy ) . '">Política de cookies</a>';
	$html .= '</div>';
	$html .= '</dialog>';

	$html .= '</div>';
	return $html;
}

function blv_be_consent_print_markup() {
	if ( is_admin() || blv_be_consent_is_editor() ) {
		return;
	}
	echo blv_be_consent_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado al construirlo.
}
add_action( 'wp_footer', 'blv_be_consent_print_markup', 5 );

/* -----------------------------------------------------------------
 * Bloqueo previo de los mapas de Google
 * ----------------------------------------------------------------- */

/**
 * Cambia cada iframe de Google Maps por un aviso. El iframe se queda sin
 * src (no se descarga nada de Google) hasta que el visitante lo permite.
 */
function blv_be_consent_gate_embeds( $html ) {
	if ( false === stripos( (string) $html, '<iframe' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<iframe\b([^>]*?)\ssrc=(["\'])(https?://(?:www\.|maps\.)?google\.[a-z.]+/maps[^"\']*)\2([^>]*)>\s*</iframe>#i',
		'blv_be_consent_gate_iframe',
		(string) $html
	);
}

function blv_be_consent_gate_iframe( $m ) {
	$attrs = $m[1] . $m[4];
	if ( ! preg_match( '/\stitle=/i', $attrs ) ) {
		$attrs .= ' title="Mapa de Google"';
	}

	// Enlace a la ubicación: el nombre del sitio va dentro del parámetro pb (!2s…).
	$open = '';
	$src  = html_entity_decode( $m[3], ENT_QUOTES );
	if ( preg_match( '/!2s([^!]+)/', $src, $place ) ) {
		$open = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( rawurldecode( $place[1] ) );
	}

	$out  = '<div class="blv-gate" data-blv-gate="mapas">';
	$out .= '<iframe' . $attrs . ' data-blv-src="' . $m[3] . '"></iframe>';
	$out .= '<div class="blv-gate__cover">';
	$out .= blv_be_icon( 'map-trifold', 'blv-gate__icon' );
	$out .= '<p class="blv-gate__title">Mapa de Google</p>';
	$out .= '<p class="blv-gate__text">Para mostrarlo, Google necesita instalar sus cookies.</p>';
	$out .= '<div class="blv-gate__actions"><button type="button" class="blv-gate__btn" data-blv-gate-accept="mapas">Cargar el mapa</button>';
	if ( $open ) {
		$out .= '<a class="blv-gate__link" href="' . esc_url( $open ) . '" target="_blank" rel="noopener">Abrir en Google Maps' . blv_be_icon( 'arrow-square-out' ) . '<span class="screen-reader-text"> (se abre en otra pestaña)</span></a>';
	}
	$out .= '</div>';
	$out .= '<p class="blv-gate__small">Recordaremos tu elección. Puedes cambiarla en <button type="button" data-blv-consent-open>Configurar cookies</button>.</p>';
	$out .= '</div></div>';
	return $out;
}

add_filter( 'elementor/widget/render_content', function ( $content ) {
	return blv_be_consent_is_editor() ? $content : blv_be_consent_gate_embeds( $content );
}, 20 );

add_filter( 'the_content', function ( $content ) {
	return blv_be_consent_is_editor() ? $content : blv_be_consent_gate_embeds( $content );
}, 99 );

/* -----------------------------------------------------------------
 * Política de cookies (la usa el widget "Política de Cookies")
 * ----------------------------------------------------------------- */

function blv_be_consent_policy_html( $title = 'Política de Cookies' ) {
	$cats = blv_be_consent_categories();
	$p    = function ( $text ) {
		return '<p class="blv-cookies-body">' . $text . '</p>';
	};
	$link = function ( $url, $label ) {
		return '<a class="blv-cookies-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	};

	$h  = '<div class="blv-cookies">';
	$h .= '<h1 class="blv-cookies-h1">' . esc_html( $title ) . '</h1>';

	$h .= '<div class="blv-cookies-intro">';
	$h .= '<p class="blv-cookies-label">Última actualización: ' . esc_html( BLV_BE_CONSENT_UPDATED ) . '</p>';
	$h .= $p( 'Esta web usa muy pocas cookies. Solo funcionan sin tu permiso las necesarias para que la página funcione y sea segura. El único servicio opcional es el mapa de Google, que no se carga hasta que tú lo aceptas.' );
	$h .= '<div class="blv-cookies-status"><p class="blv-cookies-body" data-blv-consent-status>Tu elección actual aparecerá aquí.</p><button type="button" class="blv-cookies-cta" data-blv-consent-open>' . blv_be_icon( 'sliders-horizontal' ) . 'Configurar cookies</button></div>';
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Qué son las cookies</h2>';
	$h .= $p( 'Son pequeños archivos que una web guarda en tu navegador para recordar información entre una página y otra. Esta política también cubre tecnologías parecidas, como el almacenamiento local del navegador.' );
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Quién es el responsable</h2>';
	$h .= $p( '<strong>Las Vegas Juegos de España, S.A.</strong> (CIF A81527137), Avda. de la Institución Libre de Enseñanza 17, 28037 Madrid. Para cualquier duda: <a class="blv-cookies-link" href="mailto:contacto@bingolasvegas.es">contacto@bingolasvegas.es</a>.' );
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Cookies que usa esta web</h2>';
	foreach ( $cats as $cat ) {
		$h .= '<h3 class="blv-cookies-sub">' . esc_html( $cat['label'] ) . '<span>' . ( empty( $cat['required'] ) ? 'Solo con tu permiso' : 'Siempre activas' ) . '</span></h3>';
		$h .= $p( esc_html( $cat['description'] ) );
		$h .= '<div class="blv-cookies-table-wrap"><table class="blv-cookies-table"><thead><tr><th scope="col">Cookie</th><th scope="col">Titular</th><th scope="col">Finalidad</th><th scope="col">Duración</th></tr></thead><tbody>';
		foreach ( $cat['items'] as $item ) {
			$h .= '<tr><td><strong>' . esc_html( $item['name'] ) . '</strong></td><td>' . esc_html( $item['owner'] ) . '</td><td>' . esc_html( $item['purpose'] ) . '</td><td>' . esc_html( $item['duration'] ) . '</td></tr>';
		}
		$h .= '</tbody></table></div>';
	}
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Medición de visitas sin cookies</h2>';
	$h .= $p( 'Para saber cuánta gente visita la web y qué le resulta útil, contamos las visitas en nuestro propio servidor, sin cookies y sin enviar nada a terceros. Cada página que abres suma uno a unos totales por día: la página, la web o la app desde la que llegas (por ejemplo, Google o Instagram), si usas móvil, ordenador o tableta, y los clics en algunos botones, como «Cómo llegar» o el teléfono. No guardamos tu dirección IP ni ningún identificador, así que esos totales no se pueden relacionar contigo. Se borran a los dos años.' );
	$h .= $p( 'No contamos tu visita si tu navegador envía la señal «no rastrear» (Do Not Track o Global Privacy Control).' );
	$h .= $p( 'Además, WP Statistics, instalado también en nuestro servidor, cuenta las visitas sin cookies: la dirección IP se cifra (hash) y se anonimiza, y nunca se guarda completa.' );
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Servicios de terceros</h2>';
	$h .= '<ul class="blv-cookies-list">';
	$h .= '<li><strong>Google</strong> (mapas y reCAPTCHA). Google puede tratar datos fuera de la Unión Europea, con las garantías que describe en su ' . $link( 'https://policies.google.com/privacy?hl=es', 'política de privacidad' ) . '. Más información sobre sus cookies: ' . $link( 'https://policies.google.com/technologies/cookies?hl=es', 'cómo usa Google las cookies' ) . '.</li>';
	$h .= '<li><strong>Vimeo</strong> (vídeos de la web, en modo «no rastrear»). Consulta su ' . $link( 'https://vimeo.com/cookie_policy', 'política de cookies' ) . ' y la de ' . $link( 'https://www.cloudflare.com/es-es/cookie-policy/', 'Cloudflare' ) . ', que protege su reproductor.</li>';
	$h .= '</ul>';
	$h .= $p( 'Las fuentes tipográficas, los iconos y el resto de recursos se sirven desde nuestro propio servidor: tu visita no se comunica a terceros por ese motivo.' );
	$h .= '</div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Cómo cambiar o retirar tu consentimiento</h2>';
	$h .= $p( 'Puedes aceptar, rechazar o cambiar tu elección cuando quieras con el botón «Configurar cookies» de esta página o del pie de cualquier página. Retirarlo es tan fácil como darlo. Las cookies que Google ya hubiera instalado se borran desde la configuración de tu navegador:' );
	$browsers = array(
		'Chrome'  => 'https://support.google.com/chrome/answer/95647?hl=es',
		'Firefox' => 'https://support.mozilla.org/es/kb/Borrar%20cookies',
		'Safari'  => 'https://support.apple.com/es-es/guide/safari/sfri11471/mac',
		'Edge'    => 'https://support.microsoft.com/es-es/microsoft-edge/eliminar-las-cookies-en-microsoft-edge-63947406-40ac-c3b8-57b9-2a946a29ae09',
	);
	$h .= '<ul class="blv-cookies-browsers">';
	foreach ( $browsers as $label => $url ) {
		$h .= '<li>' . $link( $url, $label ) . '</li>';
	}
	$h .= '</ul></div>';

	$h .= '<div class="blv-cookies-section"><h2 class="blv-cookies-title">Cambios en esta política</h2>';
	$h .= $p( 'Si añadimos un servicio que use cookies, actualizaremos esta página y te volveremos a pedir permiso antes de activarlo. Para saber cómo tratamos tus datos personales, consulta la <a class="blv-cookies-link" href="' . esc_url( home_url( '/politica-de-privacidad-2/' ) ) . '">política de privacidad</a>.' );
	$h .= '</div>';

	$h .= '</div>';
	return $h;
}
