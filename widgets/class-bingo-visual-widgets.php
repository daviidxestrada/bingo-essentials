<?php
/**
 * Widgets visuales reutilizables de Bingo Essentials.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

abstract class BLV_Visual_Base_Widget extends Widget_Base {

	public function get_categories() {
		return array( 'blv-essentials' );
	}

	public function get_style_depends() {
		return array( 'blv-de-fonts', 'blv-be-visual-widgets-style' );
	}

	public function get_keywords() {
		return array( 'bingo', 'las vegas', 'cards', 'promociones', 'cta' );
	}

	public function get_script_depends() {
		return array( 'blv-be-visual-widgets-init' );
	}

	protected function media_url( $item, $key = 'image' ) {
		return ! empty( $item[ $key ]['url'] ) ? $item[ $key ]['url'] : '';
	}

	protected function lucide_arrow_right() {
		return blv_be_icon( 'arrow-right', 'blv26-lucide' );
	}

	/**
	 * Control "Usar fotos del panel de marketing" (Fotos Home).
	 */
	protected function add_home_media_control() {
		$this->add_control(
			'use_home_media',
			array(
				'label'        => esc_html__( 'Usar fotos del panel de marketing', 'bingo-essentials' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Sí', 'bingo-essentials' ),
				'label_off'    => esc_html__( 'No', 'bingo-essentials' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Si el panel "Fotos Home" tiene imágenes, se muestran esas en lugar de las de este widget.', 'bingo-essentials' ),
				'separator'    => 'before',
			)
		);
	}

	protected function uses_home_media( $settings ) {
		return function_exists( 'blv_be_home_media' ) && 'yes' === ( $settings['use_home_media'] ?? 'yes' );
	}

	protected function link_attrs( $url ) {
		$href   = ! empty( $url['url'] ) ? $url['url'] : '#';
		$target = ! empty( $url['is_external'] ) ? ' target="_blank"' : '';
		$rel    = ! empty( $url['is_external'] ) ? ' rel="noopener"' : '';
		return ' href="' . esc_url( $href ) . '"' . $target . $rel;
	}
}

class BLV_Experiencias_Cards_Widget extends BLV_Visual_Base_Widget {

	public function get_name() { return 'blv_experiencias_cards'; }
	public function get_title() { return esc_html__( 'Cards experiencias', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-gallery-grid'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => esc_html__( 'Experiencias', 'bingo-essentials' ) ) );

		$repeater = new Repeater();
		$repeater->add_control( 'title', array( 'label' => esc_html__( 'Titulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Sala del bingo', 'label_block' => true ) );
		$repeater->add_control( 'text', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4, 'default' => 'Donde vive la máxima emoción y se cantan los premios más altos de Madrid.' ) );
		$repeater->add_control( 'image', array( 'label' => esc_html__( 'Imagen', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/1-scaled.jpg' ) ) ) );
		$repeater->add_control( 'alt', array( 'label' => esc_html__( 'Texto alternativo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Experiencia Bingo Las Vegas', 'label_block' => true ) );

		$this->add_control(
			'cards',
			array(
				'label'       => esc_html__( 'Cards', 'bingo-essentials' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => $this->default_cards(),
			)
		);
		$this->end_controls_section();
	}

	private function default_cards() {
		return array(
			array( 'title' => 'Sala del bingo', 'text' => 'Donde vive la máxima emoción y se cantan los premios más altos de Madrid. Estate atento a nuestras partidas de 20.000€.', 'image' => array( 'url' => blv_be_upload_url( '2026/06/1-scaled.jpg' ) ), 'alt' => 'Sala del bingo de Bingo Las Vegas' ),
			array( 'title' => 'Slots & Roulette Lounge', 'text' => 'Sala exclusiva con tus máquinas favoritas, la ruleta más viva: el pulso de la diversión.', 'image' => array( 'url' => blv_be_upload_url( '2026/06/2-scaled.jpg' ) ), 'alt' => 'Slots y roulette lounge en Bingo Las Vegas' ),
			array( 'title' => 'Gastronomía', 'text' => 'Sorprendente fusión de alta gastronomía y platos tradicionales ejecutados con maestría.', 'image' => array( 'url' => blv_be_upload_url( '2026/06/8.jpg' ) ), 'alt' => 'Gastronomía en Bingo Las Vegas' ),
			array( 'title' => 'Terraza', 'text' => 'Contamos de forma exclusiva con una terraza con techo retráctil para que en verano puedas jugar al bingo disfrutando del cielo de Madrid.', 'image' => array( 'url' => blv_be_upload_url( '2026/06/4-scaled.jpg' ) ), 'alt' => 'Terraza de Bingo Las Vegas' ),
			array( 'title' => 'Servicios exclusivos jugadores', 'text' => 'Parking gratuito con servicio de aparca coches y más cosas que descubrirás visitándonos.', 'image' => array( 'url' => blv_be_upload_url( '2026/06/5-scaled.jpg' ) ), 'alt' => 'Servicios exclusivos para jugadores de Bingo Las Vegas' ),
		);
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$cards = ! empty( $s['cards'] ) && is_array( $s['cards'] ) ? $s['cards'] : $this->default_cards();

		echo '<section class="blv26-exp-widget" aria-label="' . esc_attr__( 'Experiencias de Bingo Las Vegas', 'bingo-essentials' ) . '"><div class="blv26-exp-grid">';
		foreach ( $cards as $card ) {
			echo '<article class="blv26-exp-card" tabindex="0">';
			if ( $this->media_url( $card ) ) {
				// La tarjeta recorta la foto (cover) para llenar su altura: el hueco real es más ancho que la columna.
				echo blv_be_img( $card['image'], 'large', array( 'class' => 'blv26-exp-image', 'alt' => $card['alt'] ?? '', 'sizes' => '(max-width: 767px) 165vw, (max-width: 1500px) 60vw, 42vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<div class="blv26-exp-content">';
			echo '<h3 class="blv26-exp-title">' . esc_html( $card['title'] ?? '' ) . '</h3>';
			echo '<p class="blv26-exp-text">' . esc_html( $card['text'] ?? '' ) . '</p>';
			echo '</div></article>';
		}
		echo '</div></section>';
	}
}

class BLV_Sorteos_Promos_Widget extends BLV_Visual_Base_Widget {

	public function get_name() { return 'blv_sorteos_promos'; }
	public function get_title() { return esc_html__( 'Carrusel cards sorteos/promos', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-carousel'; }

	public function get_script_depends() {
		return array( 'blv-be-visual-widgets-init', 'blv-be-promos-lightbox' );
	}

	// Las imágenes pueden venir del panel de marketing: sin caché de elemento.
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => esc_html__( 'Promociones', 'bingo-essentials' ) ) );

		$repeater = new Repeater();
		$repeater->add_control( 'image', array( 'label' => esc_html__( 'Imagen', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/L-DE-JUNIO-600X600.jpg' ) ) ) );
		$repeater->add_control( 'alt', array( 'label' => esc_html__( 'Texto alternativo / aria-label', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Promoción Bingo Las Vegas', 'label_block' => true ) );

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Cards', 'bingo-essentials' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ alt }}}',
				'default'     => $this->default_items(),
			)
		);
		$this->add_home_media_control();
		$this->end_controls_section();
	}

	private function default_items() {
		return array(
			array( 'image' => array( 'url' => blv_be_upload_url( '2026/06/L-DE-JUNIO-600X600.jpg' ) ), 'alt' => 'Promoción Bingo Las Vegas lunes de junio' ),
			array( 'image' => array( 'url' => blv_be_upload_url( '2026/06/2X1-JUNIO26-Pant_Web-600x600_.jpg' ) ), 'alt' => 'Promoción Bingo Las Vegas 2x1 junio' ),
			array( 'image' => array( 'url' => blv_be_upload_url( '2026/06/J-JUL-26__P_Web-600x600-1.jpg' ) ), 'alt' => 'Promoción Bingo Las Vegas jueves de julio' ),
			array( 'image' => array( 'url' => blv_be_upload_url( '2026/06/X-DE-JUNIO-600X600.jpg' ) ), 'alt' => 'Promoción Bingo Las Vegas miércoles de junio' ),
		);
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = ! empty( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : $this->default_items();

		if ( $this->uses_home_media( $s ) ) {
			$panel = array();
			foreach ( blv_be_home_media()['promos'] as $promo ) {
				$url = wp_get_attachment_image_url( $promo['id'], 'full' );
				if ( $url ) {
					$panel[] = array(
						'image' => array( 'url' => $url, 'id' => (int) $promo['id'] ),
						'alt'   => '' !== $promo['alt'] ? $promo['alt'] : get_post_meta( $promo['id'], '_wp_attachment_image_alt', true ),
					);
				}
			}
			if ( $panel ) {
				$items = $panel;
			}
		}

		echo '<section class="blv26-sp-widget" data-blv26-sp-widget aria-label="' . esc_attr__( 'Sorteos y promociones de Bingo Las Vegas', 'bingo-essentials' ) . '"><div class="blv26-sp-grid">';
		foreach ( $items as $item ) {
			$image = $this->media_url( $item );
			if ( ! $image ) {
				continue;
			}
			$alt = $item['alt'] ?? '';
			echo '<button class="blv26-sp-card" type="button" data-blv26-sp-src="' . esc_url( blv_be_img_full_url( $item['image'] ) ) . '" data-blv26-sp-alt="' . esc_attr( $alt ) . '" aria-label="' . esc_attr( sprintf( __( 'Ver %s', 'bingo-essentials' ), $alt ) ) . '">';
			echo blv_be_img( $item['image'], 'medium_large', array( 'class' => 'blv26-sp-image', 'alt' => $alt, 'sizes' => '(max-width: 767px) 50vw, (max-width: 1200px) 33vw, 25vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</button>';
		}
		echo '</div><div class="blv26-sp-lightbox" data-blv26-sp-lightbox role="dialog" aria-modal="true" aria-hidden="true"><div class="blv26-sp-lightbox-dialog"><button class="blv26-sp-lightbox-close" type="button" data-blv26-sp-close aria-label="' . esc_attr__( 'Cerrar imagen', 'bingo-essentials' ) . '">' . blv_be_icon( 'x' ) . '</button><img class="blv26-sp-lightbox-image" data-blv26-sp-image src="" alt=""></div></div></section>';
	}
}

class BLV_Arrow_Link_Widget extends BLV_Visual_Base_Widget {

	public function get_name() { return 'blv_arrow_link'; }
	public function get_title() { return esc_html__( 'Enlace con flecha underline', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-link'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => esc_html__( 'Enlace', 'bingo-essentials' ) ) );
		$this->add_control( 'text', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Descubre Bingo Las Vegas', 'label_block' => true ) );
		$this->add_control(
			'url',
			array(
				'label'       => esc_html__( 'URL', 'bingo-essentials' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://...',
				'default'     => array( 'url' => 'https://www.google.com/maps/dir/?api=1&destination=Bingo+Las+Vegas+C.+de+los+Hermanos+Garc%C3%ADa+Noblejas+17+28037+Madrid', 'is_external' => 'on' ),
			)
		);
		$this->add_control(
			'tone',
			array(
				'label'   => esc_html__( 'Color', 'bingo-essentials' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'green',
				'options' => array(
					'green'   => esc_html__( 'Verde', 'bingo-essentials' ),
					'gold'    => esc_html__( 'Oro', 'bingo-essentials' ),
					'fuchsia' => esc_html__( 'Fucsia', 'bingo-essentials' ),
					'white'   => esc_html__( 'Blanco', 'bingo-essentials' ),
				),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$tone = ! empty( $s['tone'] ) ? $s['tone'] : 'green';

		echo '<a class="blv26-arrow-link blv26-arrow-link--' . esc_attr( $tone ) . '"' . $this->link_attrs( $s['url'] ?? array() ) . '>';
		echo '<span>' . esc_html( $s['text'] ?? '' ) . '</span>' . $this->lucide_arrow_right();
		echo '</a>';
	}
}

class BLV_Partidas_Especiales_Widget extends BLV_Visual_Base_Widget {

	public function get_name() { return 'blv_partidas_especiales'; }
	public function get_title() { return esc_html__( 'Partidas especiales', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-image-rollover'; }

	public function get_script_depends() {
		return array( 'blv-be-visual-widgets-init', 'blv-be-premios-lightbox' );
	}

	// El cartel puede venir del panel de marketing: sin caché de elemento.
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => esc_html__( 'Contenido', 'bingo-essentials' ) ) );
		$this->add_control( 'eyebrow', array( 'label' => esc_html__( 'Etiqueta superior', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Bingo Las Vegas', 'label_block' => true ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Titulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Partidas especiales', 'label_block' => true ) );
		$this->add_control( 'poster', array( 'label' => esc_html__( 'Cartel', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/premios.jpg' ) ) ) );
		$this->add_control( 'poster_alt', array( 'label' => esc_html__( 'Texto alternativo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Cartel de partidas especiales de Bingo Las Vegas', 'label_block' => true ) );
		$this->add_control( 'lightbox_label', array( 'label' => esc_html__( 'Etiqueta del visor', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Cartel ampliado de partidas especiales', 'label_block' => true ) );
		$this->add_home_media_control();
		$this->end_controls_section();
	}

	protected function render() {
		$s              = $this->get_settings_for_display();
		$title_id       = 'blv26-premios-title-' . $this->get_id();
		$image          = ! empty( $s['poster']['url'] ) ? $s['poster'] : blv_be_upload_url( '2026/06/premios.jpg' );
		$alt            = ! empty( $s['poster_alt'] ) ? $s['poster_alt'] : __( 'Cartel de partidas especiales de Bingo Las Vegas', 'bingo-essentials' );
		$lightbox_label = ! empty( $s['lightbox_label'] ) ? $s['lightbox_label'] : __( 'Cartel ampliado de partidas especiales', 'bingo-essentials' );

		if ( $this->uses_home_media( $s ) ) {
			$panel     = blv_be_home_media();
			$panel_url = $panel['poster_id'] ? wp_get_attachment_image_url( $panel['poster_id'], 'full' ) : '';
			if ( $panel_url ) {
				$image = (int) $panel['poster_id'];
				if ( '' !== $panel['poster_alt'] ) {
					$alt = $panel['poster_alt'];
				}
			}
		}

		echo '<section class="blv26-premios-widget" data-blv26-premios-widget aria-labelledby="' . esc_attr( $title_id ) . '">';
		echo '<div class="blv26-premios-container">';
		echo '<div class="blv26-premios-content">';
		echo '<span class="blv26-premios-eyebrow">' . esc_html( $s['eyebrow'] ?? '' ) . '</span>';
		echo '<h2 id="' . esc_attr( $title_id ) . '" class="blv26-premios-title">' . esc_html( $s['title'] ?? '' ) . '</h2>';
		echo '<div class="blv26-premios-line" aria-hidden="true"></div>';
		echo '</div>';
		echo '<figure class="blv26-premios-poster-wrap"><div class="blv26-premios-poster-stage">';
		echo '<button class="blv26-premios-poster-button" type="button" data-blv26-premios-open aria-label="' . esc_attr__( 'Ampliar cartel de partidas especiales', 'bingo-essentials' ) . '">';
		echo blv_be_img( $image, 'large', array( 'class' => 'blv26-premios-poster', 'alt' => $alt, 'sizes' => '(max-width: 767px) 85vw, 460px', 'data-full' => blv_be_img_full_url( $image ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</button>';
		echo '</div></figure>';
		echo '</div>';
		echo '<div class="blv26-premios-lightbox" data-blv26-premios-lightbox role="dialog" aria-modal="true" aria-hidden="true" aria-label="' . esc_attr( $lightbox_label ) . '">';
		echo '<div class="blv26-premios-lightbox-dialog">';
		echo '<button class="blv26-premios-lightbox-close" type="button" data-blv26-premios-close aria-label="' . esc_attr__( 'Cerrar imagen', 'bingo-essentials' ) . '">' . blv_be_icon( 'x' ) . '</button>';
		echo '<img class="blv26-premios-lightbox-image" data-blv26-premios-image src="" alt="' . esc_attr( $alt ) . '">';
		echo '</div></div>';
		echo '</section>';
	}
}

class BLV_Carta_Widget extends BLV_Visual_Base_Widget {

	public function get_name() { return 'blv_carta'; }
	public function get_title() { return esc_html__( 'Carta', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-document-file'; }

	public function get_script_depends() {
		return array( 'blv-be-carta-pdf-viewer' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => esc_html__( 'Contenido', 'bingo-essentials' ) ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Titulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Descubre nuestra oferta gastronómica', 'label_block' => true ) );
		$this->add_control( 'intro', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'default' => 'Consulta nuestra carta, las bebidas y la información de alérgenos directamente desde la página.' ) );
		$this->add_control( 'note', array( 'label' => esc_html__( 'Nota inferior', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3, 'default' => 'Según Reglamento 1169/2011 sobre la información alimentaria facilitada al consumidor. En todos los platos, pueden existir trazas accidentales de alérgenos debido a haber sido elaborados en el mismo espacio físico.' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'pdfs', array( 'label' => esc_html__( 'PDFs', 'bingo-essentials' ) ) );
		$this->add_control( 'carta_label', array( 'label' => esc_html__( 'Pestaña carta', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta', 'label_block' => true ) );
		$this->add_control( 'carta_title', array( 'label' => esc_html__( 'Titulo carta', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta', 'label_block' => true ) );
		$this->add_control( 'carta_pdf', array( 'label' => esc_html__( 'PDF carta', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'application/pdf' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/Carta.BINGO_.2026.pdf' ) ) ) );
		$this->add_control( 'bebidas_label', array( 'label' => esc_html__( 'Pestaña bebidas', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Bebidas', 'label_block' => true, 'separator' => 'before' ) );
		$this->add_control( 'bebidas_title', array( 'label' => esc_html__( 'Titulo bebidas', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta de bebidas', 'label_block' => true ) );
		$this->add_control( 'bebidas_pdf', array( 'label' => esc_html__( 'PDF bebidas', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'application/pdf' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/Bebidas.BINGO_.2026.pdf' ) ) ) );
		$this->add_control( 'alergenos_label', array( 'label' => esc_html__( 'Pestaña alérgenos', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Alérgenos', 'label_block' => true, 'separator' => 'before' ) );
		$this->add_control( 'alergenos_title', array( 'label' => esc_html__( 'Titulo alérgenos', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta de alérgenos', 'label_block' => true ) );
		$this->add_control( 'alergenos_pdf', array( 'label' => esc_html__( 'PDF alérgenos', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'application/pdf' ), 'default' => array( 'url' => blv_be_upload_url( '2026/06/carta.alergenos.2026.pdf' ) ) ) );
		$this->add_control( 'skip_alergenos_first_page', array( 'label' => esc_html__( 'Ocultar primera página de alérgenos', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'label_on' => esc_html__( 'Sí', 'bingo-essentials' ), 'label_off' => esc_html__( 'No', 'bingo-essentials' ), 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_menu_text', array( 'label' => esc_html__( 'Carta en texto', 'bingo-essentials' ) ) );
		$this->add_control( 'menu_text_show', array( 'label' => esc_html__( 'Mostrar la carta en texto', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'label_on' => esc_html__( 'Sí', 'bingo-essentials' ), 'label_off' => esc_html__( 'No', 'bingo-essentials' ), 'return_value' => 'yes', 'default' => 'yes', 'description' => esc_html__( 'Versión en texto bajo el visor de PDF: la leen Google y los lectores de pantalla. Actualízala cuando cambie el PDF.', 'bingo-essentials' ) ) );
		$this->add_control( 'menu_text_title', array( 'label' => esc_html__( 'Título', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'La carta en texto', 'label_block' => true ) );
		$this->add_control( 'menu_food_label', array( 'label' => esc_html__( 'Desplegable carta', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta del restaurante: platos y precios', 'label_block' => true ) );
		$this->add_control( 'menu_food_text', array( 'label' => esc_html__( 'Carta', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 16, 'default' => blv_be_carta_default_text(), 'description' => esc_html__( '"# Sección" abre una sección. Cada plato: Nombre | descripción | precio. "> texto" añade una nota.', 'bingo-essentials' ) ) );
		$this->add_control( 'menu_drinks_label', array( 'label' => esc_html__( 'Desplegable bebidas', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Carta de bebidas y precios', 'label_block' => true, 'separator' => 'before' ) );
		$this->add_control( 'menu_drinks_text', array( 'label' => esc_html__( 'Bebidas', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 16, 'default' => blv_be_bebidas_default_text() ) );
		$this->add_control( 'menu_text_note', array( 'label' => esc_html__( 'Nota', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => 'Precios en euros. Todos nuestros platos pueden contener trazas de alérgenos: consulta la carta de alérgenos o pregunta a nuestro equipo.' ) );
		$this->end_controls_section();
	}

	private function pdf_url( $settings, $key ) {
		return ! empty( $settings[ $key ]['url'] ) ? $settings[ $key ]['url'] : '';
	}

	private function doc_icon() {
		return blv_be_icon( 'file-text', 'blv26pdf-tab-icon' );
	}

	private function drink_icon() {
		return blv_be_icon( 'wine', 'blv26pdf-tab-icon' );
	}

	private function warning_icon() {
		return blv_be_icon( 'warning', 'blv26pdf-tab-icon' );
	}

	private function close_icon() {
		return blv_be_icon( 'x' );
	}

	private function render_tab( $kind, $label, $icon, $active, $uid ) {
		echo '<button class="blv26pdf-tab' . ( $active ? ' is-active' : '' ) . '" type="button" id="blv26pdf-tab-' . esc_attr( $kind . '-' . $uid ) . '" aria-current="' . ( $active ? 'true' : 'false' ) . '" aria-controls="blv26pdf-panel-' . esc_attr( $kind . '-' . $uid ) . '" data-blv26pdf-tab data-pdf-kind="' . esc_attr( $kind ) . '">';
		echo $icon . esc_html( $label );
		echo '</button>';
	}

	private function render_panel( $kind, $title, $fallback, $active, $uid, $skip_first = false ) {
		echo '<article class="blv26pdf-panel is-loading' . ( $active ? ' is-active' : '' ) . '" id="blv26pdf-panel-' . esc_attr( $kind . '-' . $uid ) . '" aria-labelledby="blv26pdf-tab-' . esc_attr( $kind . '-' . $uid ) . '" data-pdf-panel="' . esc_attr( $kind ) . '"' . ( $active ? '' : ' hidden' ) . '>';
		echo '<div class="blv26pdf-toolbar"><div><h3>' . esc_html( $title ) . '</h3></div></div>';
		echo '<div class="blv26pdf-pages" data-pdf-pages="' . esc_attr( $kind ) . '"' . ( $skip_first ? ' data-skip-first-page="true"' : '' ) . ' aria-label="' . esc_attr( sprintf( __( 'Páginas de %s', 'bingo-essentials' ), $title ) ) . '">';
		echo '<p class="blv26pdf-fallback">' . esc_html( $fallback ) . '</p>';
		echo '</div></article>';
	}

	private function render_menu_block( $label, $text, $uid, $kind ) {
		$sections = blv_be_parse_menu_text( $text );
		if ( ! $sections || '' === trim( (string) $label ) ) {
			return;
		}
		echo '<details class="blv26menu-block" id="blv26menu-' . esc_attr( $kind . '-' . $uid ) . '">';
		echo '<summary class="blv26menu-summary"><span>' . esc_html( $label ) . '</span>' . blv_be_icon( 'caret-down', 'blv26menu-caret' ) . '</summary>';
		echo '<div class="blv26menu-grid">';
		foreach ( $sections as $sec ) {
			echo '<section class="blv26menu-sec">';
			if ( '' !== $sec['title'] ) {
				echo '<h3 class="blv26menu-sec-title">' . esc_html( $sec['title'] ) . '</h3>';
			}
			foreach ( $sec['notes'] as $n ) {
				echo '<p class="blv26menu-sec-note">' . esc_html( $n ) . '</p>';
			}
			if ( $sec['items'] ) {
				echo '<ul class="blv26menu-list">';
				foreach ( $sec['items'] as $it ) {
					echo '<li class="blv26menu-item"><div class="blv26menu-row"><span class="blv26menu-name">' . esc_html( $it['name'] ) . '</span>';
					if ( '' !== $it['price'] ) {
						echo '<span class="blv26menu-price">' . esc_html( $it['price'] ) . '</span>';
					}
					echo '</div>';
					if ( '' !== $it['desc'] ) {
						echo '<p class="blv26menu-desc">' . esc_html( $it['desc'] ) . '</p>';
					}
					echo '</li>';
				}
				echo '</ul>';
			}
			echo '</section>';
		}
		echo '</div></details>';
	}

	private function render_menu_text( $s, $uid ) {
		if ( 'yes' !== ( $s['menu_text_show'] ?? 'yes' ) ) {
			return;
		}
		$food   = $s['menu_food_text'] ?? blv_be_carta_default_text();
		$drinks = $s['menu_drinks_text'] ?? blv_be_bebidas_default_text();
		if ( '' === trim( (string) $food ) && '' === trim( (string) $drinks ) ) {
			return;
		}
		echo '<div class="blv26menu">';
		if ( '' !== trim( (string) ( $s['menu_text_title'] ?? '' ) ) ) {
			echo '<h2 class="blv26menu-title">' . esc_html( $s['menu_text_title'] ) . '</h2>';
		}
		$this->render_menu_block( $s['menu_food_label'] ?? 'Carta del restaurante: platos y precios', $food, $uid, 'carta' );
		$this->render_menu_block( $s['menu_drinks_label'] ?? 'Carta de bebidas y precios', $drinks, $uid, 'bebidas' );
		if ( '' !== trim( (string) ( $s['menu_text_note'] ?? '' ) ) ) {
			echo '<p class="blv26menu-note">' . esc_html( $s['menu_text_note'] ) . '</p>';
		}
		echo '</div>';
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$uid = $this->get_id();
		// Lo que el equipo guarda en el Portal del Bingo manda sobre lo puesto en Elementor.
		if ( function_exists( 'blv_be_carta_apply' ) ) {
			$s = blv_be_carta_apply( $s );
		}

		echo '<section class="blv26pdf-widget" data-blv26pdf-widget data-pdf-carta-url="' . esc_url( $this->pdf_url( $s, 'carta_pdf' ) ) . '" data-pdf-bebidas-url="' . esc_url( $this->pdf_url( $s, 'bebidas_pdf' ) ) . '" data-pdf-alergenos-url="' . esc_url( $this->pdf_url( $s, 'alergenos_pdf' ) ) . '">';
		echo '<div class="blv26pdf-shell">';
		echo '<div class="blv26pdf-head"><h2 class="blv26pdf-title">' . esc_html( $s['title'] ?? '' ) . '</h2><p class="blv26pdf-text">' . esc_html( $s['intro'] ?? '' ) . '</p></div>';
		echo '<div class="blv26pdf-tabs" role="navigation" aria-label="' . esc_attr__( 'Cartas disponibles', 'bingo-essentials' ) . '">';
		$this->render_tab( 'carta', $s['carta_label'] ?? 'Carta', $this->doc_icon(), true, $uid );
		$this->render_tab( 'bebidas', $s['bebidas_label'] ?? 'Bebidas', $this->drink_icon(), false, $uid );
		$this->render_tab( 'alergenos', $s['alergenos_label'] ?? 'Alérgenos', $this->warning_icon(), false, $uid );
		echo '</div><div class="blv26pdf-panels">';
		$this->render_panel( 'carta', $s['carta_title'] ?? 'Carta', __( 'No se ha podido cargar la carta.', 'bingo-essentials' ), true, $uid );
		$this->render_panel( 'bebidas', $s['bebidas_title'] ?? 'Carta de bebidas', __( 'No se ha podido cargar la carta de bebidas.', 'bingo-essentials' ), false, $uid );
		$this->render_panel( 'alergenos', $s['alergenos_title'] ?? 'Carta de alérgenos', __( 'No se ha podido cargar la carta de alérgenos.', 'bingo-essentials' ), false, $uid, ( 'yes' === ( $s['skip_alergenos_first_page'] ?? '' ) ) );
		echo '</div>';
		$this->render_menu_text( $s, $uid );
		if ( ! empty( $s['note'] ) ) {
			echo '<p class="blv26pdf-note">' . esc_html( $s['note'] ) . '</p>';
		}
		echo '</div>';
		echo '<div class="blv26pdf-zoom" data-pdf-zoom aria-hidden="true"><button class="blv26pdf-zoom-close" type="button" data-pdf-zoom-close aria-label="' . esc_attr__( 'Cerrar imagen ampliada', 'bingo-essentials' ) . '">' . $this->close_icon() . '</button><img src="" alt="" data-pdf-zoom-img></div>';
		echo '</section>';
	}
}
