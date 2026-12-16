<?php
/**
 * Plugin Name:       Bingo Essentials
 * Description:        Widgets esenciales de Elementor para Bingo Las Vegas: Dónde Estamos, Nuestra Historia, bloques visuales y páginas legales.
 * Version:           1.0.50
 * Author:            Bingo Las Vegas
 * Text Domain:       bingo-essentials
 * Requires Plugins:  elementor
 * Elementor tested up to: 4.1.4
 *
 * Compatible con Elementor v3 y v4.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No acceso directo.
}

define( 'BLV_BE_VERSION', '1.0.50' );
define( 'BLV_BE_PATH', plugin_dir_path( __FILE__ ) );
define( 'BLV_BE_URL', plugin_dir_url( __FILE__ ) );

/**
 * URL absoluta de un archivo de la biblioteca de medios.
 *
 * Los valores por defecto de los widgets apuntan a medios subidos al sitio.
 * Se resuelven en tiempo de ejecucion contra el dominio de la instalacion
 * para que el plugin no quede atado a ningun entorno concreto.
 *
 * @param string $relative_path Ruta relativa dentro de uploads. Ej: '2026/04/foto.jpg'.
 * @return string URL absoluta del archivo.
 */
function blv_be_upload_url( $relative_path ) {
	$uploads = wp_get_upload_dir();

	return trailingslashit( $uploads['baseurl'] ) . ltrim( $relative_path, '/' );
}

require_once BLV_BE_PATH . 'includes/icons.php';
require_once BLV_BE_PATH . 'includes/images.php';
require_once BLV_BE_PATH . 'includes/webp.php';
require_once BLV_BE_PATH . 'includes/performance.php';
require_once BLV_BE_PATH . 'includes/home-media.php';
require_once BLV_BE_PATH . 'includes/form-antispam.php';
require_once BLV_BE_PATH . 'includes/business-info.php';
require_once BLV_BE_PATH . 'includes/carta-text.php';
require_once BLV_BE_PATH . 'includes/redirects.php';
require_once BLV_BE_PATH . 'includes/schema.php';
require_once BLV_BE_PATH . 'includes/page-cache.php';
require_once BLV_BE_PATH . 'includes/consent.php';
require_once BLV_BE_PATH . 'includes/stats.php';
require_once BLV_BE_PATH . 'includes/portal.php';

/**
 * Actualizaciones desde GitHub.
 */
function blv_be_register_update_checker() {
	$update_checker_path = BLV_BE_PATH . 'vendor/plugin-update-checker/plugin-update-checker.php';

	if ( ! file_exists( $update_checker_path ) ) {
		return;
	}

	require_once $update_checker_path;

	if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
		return;
	}

	$update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/daviidxestrada/bingo-essentials/',
		__FILE__,
		'bingo-essentials'
	);
	$update_checker->setBranch( 'main' );
}
add_action( 'plugins_loaded', 'blv_be_register_update_checker' );

/**
 * Aviso si Elementor no está activo.
 */
function blv_be_check_elementor() {
	if ( did_action( 'elementor/loaded' ) ) {
		return true;
	}
	add_action( 'admin_notices', function () {
		$message = sprintf(
			/* translators: %s: Elementor */
			esc_html__( 'El plugin "Bingo Essentials" necesita %s para funcionar.', 'bingo-essentials' ),
			'<strong>Elementor</strong>'
		);
		printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', $message );
	} );
	return false;
}

/**
 * Categoria propia en Elementor.
 */
add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
	$elements_manager->add_category(
		'blv-essentials',
		array(
			'title' => esc_html__( 'Bingo Essentials', 'bingo-essentials' ),
			'icon'  => 'fa fa-plug',
		)
	);
} );

/**
 * Registra el widget en Elementor.
 */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	if ( ! blv_be_check_elementor() ) {
		return;
	}
	require_once BLV_BE_PATH . 'widgets/class-donde-estamos-widget.php';
	require_once BLV_BE_PATH . 'widgets/class-nuestra-historia-widgets.php';
	require_once BLV_BE_PATH . 'widgets/class-bingo-visual-widgets.php';
	require_once BLV_BE_PATH . 'widgets/class-legal-widgets.php';
	require_once BLV_BE_PATH . 'widgets/class-site-header-widget.php';
	require_once BLV_BE_PATH . 'widgets/class-site-footer-widget.php';
	require_once BLV_BE_PATH . 'widgets/class-video-hero-widget.php';
	require_once BLV_BE_PATH . 'widgets/class-map-card-widget.php';
	require_once BLV_BE_PATH . 'widgets/class-home-content-widgets.php';
	require_once BLV_BE_PATH . 'widgets/class-info-pages-widgets.php';
	require_once BLV_BE_PATH . 'widgets/class-promo-video-widget.php';

	$widgets_manager->register( new \BLV_BE_Donde_Estamos_Widget() );
	$widgets_manager->register( new \BLV_Historia_Hero_Widget() );
	$widgets_manager->register( new \BLV_Historia_Nacimiento_Widget() );
	$widgets_manager->register( new \BLV_Historia_Famosos_Widget() );
	$widgets_manager->register( new \BLV_Historia_Producciones_Widget() );
	$widgets_manager->register( new \BLV_Historia_Revolucion_Widget() );
	$widgets_manager->register( new \BLV_Historia_Cta_Widget() );
	$widgets_manager->register( new \BLV_Experiencias_Cards_Widget() );
	$widgets_manager->register( new \BLV_Sorteos_Promos_Widget() );
	$widgets_manager->register( new \BLV_Arrow_Link_Widget() );
	$widgets_manager->register( new \BLV_Partidas_Especiales_Widget() );
	$widgets_manager->register( new \BLV_Carta_Widget() );
	$widgets_manager->register( new \BLV_Canal_Etico_Widget() );
	$widgets_manager->register( new \BLV_Politica_Privacidad_Widget() );
	$widgets_manager->register( new \BLV_Politica_Cookies_Widget() );
	$widgets_manager->register( new \BLV_Aviso_Legal_Widget() );
	$widgets_manager->register( new \BLV_Site_Header_Widget() );
	$widgets_manager->register( new \BLV_Site_Footer_Widget() );
	$widgets_manager->register( new \BLV_Video_Hero_Widget() );
	$widgets_manager->register( new \BLV_Page_Hero_Widget() );
	$widgets_manager->register( new \BLV_Map_Card_Widget() );
	$widgets_manager->register( new \BLV_Home_Intro_Widget() );
	$widgets_manager->register( new \BLV_Home_Info_Widget() );
	$widgets_manager->register( new \BLV_Gallery_Widget() );
	$widgets_manager->register( new \BLV_Faq_Widget() );
	$widgets_manager->register( new \BLV_Text_Sections_Widget() );
	$widgets_manager->register( new \BLV_Promo_Video_Widget() );
} );

/**
 * Registra (no encola) los assets. El widget declara sus dependencias
 * con get_style_depends() / get_script_depends(), así solo se cargan
 * en las páginas donde realmente se usa el widget.
 *
 * TODO se sirve en local (fuentes, GSAP e iconos): el plugin es
 * autocontenido y no depende de ningún CDN externo.
 */
function blv_be_register_assets() {

	// ---- Fuentes auto-hospedadas (Open Sans + Libre Bodoni) ----
	wp_register_style(
		'blv-de-fonts',
		BLV_BE_URL . 'assets/fonts/fonts.css',
		array(),
		BLV_BE_VERSION
	);

	// ---- CSS del widget ----
	wp_register_style(
		'blv-de-style',
		BLV_BE_URL . 'assets/css/donde-estamos.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);

	wp_register_style(
		'blv-be-history-style',
		BLV_BE_URL . 'assets/css/nuestra-historia.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);

	wp_register_style(
		'blv-be-visual-widgets-style',
		BLV_BE_URL . 'assets/css/visual-widgets.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);

	wp_register_style(
		'blv-be-legal-style',
		BLV_BE_URL . 'assets/css/legal-widgets.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);

	// ---- Estilos globales del sitio (titulares sobre vídeo, empleo, tokens) ----
	wp_register_style(
		'blv-be-site',
		BLV_BE_URL . 'assets/css/site.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	if ( ! is_admin() ) {
		wp_enqueue_style( 'blv-be-site' );
	}

	wp_register_style(
		'blv-be-site-header',
		BLV_BE_URL . 'assets/css/site-header.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_style(
		'blv-be-video-hero',
		BLV_BE_URL . 'assets/css/video-hero.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_script(
		'blv-be-video-hero',
		BLV_BE_URL . 'assets/js/video-hero.js',
		array(),
		BLV_BE_VERSION,
		true
	);
	wp_register_style(
		'blv-be-map-card',
		BLV_BE_URL . 'assets/css/map-card.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_style(
		'blv-be-promo-video',
		BLV_BE_URL . 'assets/css/promo-video.css',
		array(),
		BLV_BE_VERSION
	);
	wp_register_style(
		'blv-be-info-pages',
		BLV_BE_URL . 'assets/css/info-pages.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_script(
		'blv-be-gallery',
		BLV_BE_URL . 'assets/js/gallery.js',
		array(),
		BLV_BE_VERSION,
		true
	);
	wp_register_style(
		'blv-be-home-content',
		BLV_BE_URL . 'assets/css/home-content.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_style(
		'blv-be-site-footer',
		BLV_BE_URL . 'assets/css/site-footer.css',
		array( 'blv-de-fonts' ),
		BLV_BE_VERSION
	);
	wp_register_script(
		'blv-be-site-header',
		BLV_BE_URL . 'assets/js/site-header.js',
		array(),
		BLV_BE_VERSION,
		true
	);

	// ---- GSAP + ScrollTrigger (locales) ----
	wp_register_script(
		'blv-de-gsap',
		BLV_BE_URL . 'assets/js/gsap.min.js',
		array(),
		'3.13.0',
		true
	);
	wp_register_script(
		'blv-de-scrolltrigger',
		BLV_BE_URL . 'assets/js/ScrollTrigger.min.js',
		array( 'blv-de-gsap' ),
		'3.13.0',
		true
	);

	// ---- Init de animaciones ----
	wp_register_script(
		'blv-de-init',
		BLV_BE_URL . 'assets/js/donde-estamos.js',
		array( 'blv-de-gsap', 'blv-de-scrolltrigger' ),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-history-init',
		BLV_BE_URL . 'assets/js/nuestra-historia.js',
		array( 'blv-de-gsap', 'blv-de-scrolltrigger' ),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-promos-lightbox',
		BLV_BE_URL . 'assets/js/promos-lightbox.js',
		array(),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-premios-lightbox',
		BLV_BE_URL . 'assets/js/premios-lightbox.js',
		array(),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-visual-widgets-init',
		BLV_BE_URL . 'assets/js/visual-widgets.js',
		array(),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-legal-init',
		BLV_BE_URL . 'assets/js/legal-widgets.js',
		array(),
		BLV_BE_VERSION,
		true
	);

	wp_register_script(
		'blv-be-pdfjs',
		BLV_BE_URL . 'assets/js/pdf.min.js',
		array(),
		'3.11.174',
		true
	);

	wp_register_script(
		'blv-be-carta-pdf-viewer',
		BLV_BE_URL . 'assets/js/carta-pdf-viewer.js',
		array( 'blv-be-pdfjs' ),
		BLV_BE_VERSION,
		true
	);
	wp_localize_script(
		'blv-be-carta-pdf-viewer',
		'BLV_BE_PDF',
		array(
			'workerUrl' => BLV_BE_URL . 'assets/js/pdf.worker.min.js',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'blv_be_register_assets' );
// También en el editor de Elementor para ver estilos/animaciones en la vista previa.
add_action( 'elementor/editor/after_enqueue_scripts', 'blv_be_register_assets' );
add_action( 'elementor/preview/enqueue_styles', 'blv_be_register_assets' );
