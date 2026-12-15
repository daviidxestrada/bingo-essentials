<?php
/**
 * Widgets de contenido de la portada de Bingo Las Vegas.
 *
 * - blv_home_intro: bienvenida justo después del vídeo (qué es, dónde está,
 *   qué ofrece) con accesos a Carta, Cómo llegar y Nuestra historia.
 * - blv_home_info: bloques informativos con un H2 cada uno (sala,
 *   restaurante, terraza, parking, opiniones, historia, cómo llegar y juego
 *   responsable).
 *
 * Textos informativos: sin importes de premios ni promociones, que dependen
 * de la revisión legal. Todos los textos se editan desde Elementor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * Bienvenida de la portada.
 */
class BLV_Home_Intro_Widget extends Widget_Base {

	public function get_name() { return 'blv_home_intro'; }
	public function get_title() { return esc_html__( 'Bienvenida portada', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-text'; }
	public function get_categories() { return array( 'blv-essentials' ); }
	public function get_keywords() { return array( 'portada', 'bienvenida', 'intro', 'texto', 'seo' ); }

	public function get_style_depends() {
		return array( 'blv-de-fonts', 'blv-be-home-content' );
	}

	private function default_links() {
		return array(
			array( 'text' => 'Ver la carta', 'link' => array( 'url' => home_url( '/carta/' ) ) ),
			array( 'text' => 'Cómo llegar', 'link' => array( 'url' => home_url( '/donde-estamos/' ) ) ),
			array( 'text' => 'Nuestra historia', 'link' => array( 'url' => home_url( '/nuestra-historia/' ) ) ),
			array( 'text' => 'Ver fotos', 'link' => array( 'url' => home_url( '/fotos/' ) ) ),
		);
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_text', array( 'label' => esc_html__( 'Textos', 'bingo-essentials' ) ) );
		$this->add_control( 'eyebrow', array( 'label' => esc_html__( 'Antetítulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Desde 1997 en Ciudad Lineal', 'label_block' => true ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Título (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Bingo, cocina casera y terraza en Madrid', 'label_block' => true ) );
		$this->add_control(
			'text',
			array(
				'label'       => esc_html__( 'Texto', 'bingo-essentials' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 8,
				'default'     => "Bingo Las Vegas es una sala de bingo de Madrid abierta desde 1997 en la calle Hermanos García Noblejas, 17, en Ciudad Lineal, junto a San Blas. Además de la sala de bingo tiene un Slots & Roulette Lounge, restaurante de cocina tradicional casera y una terraza con techo retráctil.\nSi vienes en coche, el parking con aparcacoches para 200 vehículos en la C/ Caunedo, 4 es gratuito. Abrimos a partir de las 13:00 y el acceso está reservado a mayores de 18 años.",
				'description' => esc_html__( 'Cada línea es un párrafo.', 'bingo-essentials' ),
			)
		);

		$links = new Repeater();
		$links->add_control( 'text', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$links->add_control( 'link', array( 'label' => esc_html__( 'Enlace', 'bingo-essentials' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ) ) );
		$this->add_control( 'links', array( 'label' => esc_html__( 'Accesos', 'bingo-essentials' ), 'type' => Controls_Manager::REPEATER, 'fields' => $links->get_controls(), 'title_field' => '{{{ text }}}', 'default' => $this->default_links() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$paras = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $s['text'] ?? '' ) ) ) );

		echo '<section class="blv-hc blv-hc--intro"><div class="blv-hc__inner blv-hc__inner--narrow">';
		if ( '' !== trim( (string) ( $s['eyebrow'] ?? '' ) ) ) {
			echo '<p class="blv-hc__eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		if ( '' !== trim( (string) ( $s['title'] ?? '' ) ) ) {
			echo '<h2 class="blv-hc__title">' . esc_html( $s['title'] ) . '</h2>';
		}
		echo '<span class="blv-hc__rule" aria-hidden="true"></span>';
		foreach ( $paras as $p ) {
			echo '<p class="blv-hc__lead">' . esc_html( $p ) . '</p>';
		}
		$links = array_filter( (array) ( $s['links'] ?? array() ), function ( $l ) { return '' !== trim( (string) ( $l['text'] ?? '' ) ) && ! empty( $l['link']['url'] ); } );
		if ( $links ) {
			echo '<ul class="blv-hc__links">';
			foreach ( $links as $l ) {
				echo '<li><a class="blv-hc__chip" href="' . esc_url( $l['link']['url'] ) . '"' . ( ! empty( $l['link']['is_external'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $l['text'] ) . blv_be_icon( 'arrow-right', 'blv-hc__arrow' ) . '</a></li>';
			}
			echo '</ul>';
		}
		echo '</div></section>';
	}
}

/**
 * Bloques informativos de la portada.
 */
class BLV_Home_Info_Widget extends Widget_Base {

	public function get_name() { return 'blv_home_info'; }
	public function get_title() { return esc_html__( 'Información portada', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-info-box'; }
	public function get_categories() { return array( 'blv-essentials' ); }
	public function get_keywords() { return array( 'portada', 'informacion', 'bloques', 'seo', 'preguntas' ); }

	public function get_style_depends() {
		return array( 'blv-de-fonts', 'blv-be-home-content' );
	}

	private function default_blocks() {
		$info = blv_be_business_info();

		return array(
			array(
				'title'     => 'Sala de bingo en Madrid',
				'text'      => 'La sala abre a las 13:00 y la primera partida empieza a las 13:30. A lo largo del día hay partidas especiales y sorteos, cada uno con sus condiciones, que se anuncian en esta web y en la propia sala. Junto a la sala de bingo, el Slots & Roulette Lounge reúne máquinas y ruleta en un espacio propio.',
				'link_text' => '',
				'link'      => array( 'url' => '' ),
			),
			array(
				'title'     => 'Restaurante y carta',
				'text'      => 'Nuestro restaurante ofrece cocina tradicional casera y raciones generosas, para tomar en la sala o en la terraza. La carta, la carta de bebidas y la información de alérgenos están publicadas en la web.',
				'link_text' => 'Ver la carta',
				'link'      => array( 'url' => home_url( '/carta/' ) ),
			),
			array(
				'title'     => 'Terraza con techo retráctil',
				'text'      => 'Contamos con una terraza con techo retráctil: en verano se abre para disfrutar del cielo de Madrid y se cierra cuando el tiempo no acompaña.',
				'link_text' => '',
				'link'      => array( 'url' => '' ),
			),
			array(
				'title'     => 'Parking gratis con aparcacoches',
				'text'      => 'Tenemos parking gratuito para 200 vehículos en la C/ Caunedo, 4, con servicio de aparcacoches: dejas el coche en la puerta y nuestro equipo se encarga de aparcarlo. El parking está vigilado durante tu estancia.',
				'link_text' => 'Ver el parking en el mapa',
				'link'      => array( 'url' => home_url( '/donde-estamos/' ) ),
			),
			array(
				'title'     => 'Opiniones en Google',
				'text'      => 'Bingo Las Vegas suma más de 4.000 opiniones en Google. Puedes leerlas todas en nuestra ficha de Google Maps.',
				'link_text' => 'Leer las opiniones',
				'link'      => array( 'url' => $info['maps_url'], 'is_external' => 'on' ),
			),
			array(
				'title'     => 'Desde 1997 en Ciudad Lineal',
				'text'      => 'Begoña Sierra y Ernesto Albor abrieron Bingo Las Vegas en julio de 1997. Desde entonces es un clásico del ocio de Ciudad Lineal y San Blas.',
				'link_text' => 'Conoce nuestra historia',
				'link'      => array( 'url' => home_url( '/nuestra-historia/' ) ),
			),
			array(
				'title'     => 'Cómo llegar',
				'text'      => 'Estamos en la calle Hermanos García Noblejas, 17 (28037 Madrid). En metro, la estación más cercana es Ciudad Lineal (línea 5); en autobús, las líneas 38, 48 y 70.',
				'link_text' => 'Horario, mapa y accesos',
				'link'      => array( 'url' => home_url( '/donde-estamos/' ) ),
			),
			array(
				'title'     => 'Juego responsable',
				'text'      => 'El acceso a la sala está reservado a mayores de 18 años con documento oficial de identidad físico, y no pueden entrar las personas inscritas en el Registro de Interdicciones de Acceso al Juego de la Comunidad de Madrid. Juega con responsabilidad: si necesitas información o ayuda, visita jugarbien.es.',
				'link_text' => 'Más sobre juego responsable',
				'link'      => array( 'url' => home_url( '/juego-responsable/' ) ),
			),
		);
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_text', array( 'label' => esc_html__( 'Bloques', 'bingo-essentials' ) ) );
		$this->add_control( 'eyebrow', array( 'label' => esc_html__( 'Antetítulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Todo sobre Bingo Las Vegas', 'label_block' => true ) );

		$blocks = new Repeater();
		$blocks->add_control( 'title', array( 'label' => esc_html__( 'Título (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$blocks->add_control( 'text', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 5, 'default' => '' ) );
		$blocks->add_control( 'link_text', array( 'label' => esc_html__( 'Enlace · Texto (opcional)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$blocks->add_control( 'link', array( 'label' => esc_html__( 'Enlace', 'bingo-essentials' ), 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ) ) );
		$this->add_control( 'blocks', array( 'label' => esc_html__( 'Bloques', 'bingo-essentials' ), 'type' => Controls_Manager::REPEATER, 'fields' => $blocks->get_controls(), 'title_field' => '{{{ title }}}', 'default' => $this->default_blocks() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$blocks = array_filter( (array) ( $s['blocks'] ?? array() ), function ( $b ) { return '' !== trim( (string) ( $b['title'] ?? '' ) ) || '' !== trim( (string) ( $b['text'] ?? '' ) ); } );
		if ( ! $blocks ) {
			return;
		}

		echo '<section class="blv-hc blv-hc--info"><div class="blv-hc__inner">';
		if ( '' !== trim( (string) ( $s['eyebrow'] ?? '' ) ) ) {
			echo '<p class="blv-hc__eyebrow blv-hc__eyebrow--center">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		echo '<div class="blv-hc__grid">';
		foreach ( $blocks as $b ) {
			echo '<article class="blv-hc__card">';
			if ( '' !== trim( (string) ( $b['title'] ?? '' ) ) ) {
				echo '<h2 class="blv-hc__card-title">' . esc_html( $b['title'] ) . '</h2>';
			}
			if ( '' !== trim( (string) ( $b['text'] ?? '' ) ) ) {
				echo '<p class="blv-hc__card-text">' . esc_html( $b['text'] ) . '</p>';
			}
			if ( '' !== trim( (string) ( $b['link_text'] ?? '' ) ) && ! empty( $b['link']['url'] ) ) {
				echo '<a class="blv-hc__card-link" href="' . esc_url( $b['link']['url'] ) . '"' . ( ! empty( $b['link']['is_external'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $b['link_text'] ) . blv_be_icon( 'arrow-right', 'blv-hc__arrow' ) . '</a>';
			}
			echo '</article>';
		}
		echo '</div></div></section>';
	}
}
