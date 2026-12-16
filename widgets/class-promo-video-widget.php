<?php
/**
 * Widget "Vídeo Bingo Las Vegas" (blv_video).
 *
 * Muestra un vídeo de Vimeo si se pega su enlace; si el campo está vacío,
 * reproduce el MP4 de la biblioteca. Vimeo sirve el vídeo adaptado a cada
 * pantalla y conexión, así que es lo recomendable: el MP4 autoalojado se
 * descarga entero desde nuestro servidor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

class BLV_Promo_Video_Widget extends Widget_Base {

	public function get_name() { return 'blv_video'; }
	public function get_title() { return esc_html__( 'Vídeo Bingo Las Vegas', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-youtube'; }
	public function get_categories() { return array( 'blv-essentials' ); }
	public function get_keywords() { return array( 'video', 'vídeo', 'vimeo', 'mp4' ); }

	public function get_style_depends() {
		return array( 'blv-be-promo-video' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_video', array( 'label' => esc_html__( 'Vídeo', 'bingo-essentials' ) ) );
		$this->add_control(
			'vimeo_url',
			array(
				'label'       => esc_html__( 'Enlace de Vimeo', 'bingo-essentials' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'placeholder' => 'https://vimeo.com/123456789',
				'description' => esc_html__( 'Pega aquí el enlace del vídeo en Vimeo. Si es un vídeo oculto, copia el enlace completo, con la parte final (https://vimeo.com/123456789/abcdef1234). Mientras esté vacío se usa el MP4 de abajo.', 'bingo-essentials' ),
			)
		);
		$this->add_control(
			'video_file',
			array(
				'label'       => esc_html__( 'MP4 de la biblioteca (alternativa)', 'bingo-essentials' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'description' => esc_html__( 'Solo se usa si no hay enlace de Vimeo.', 'bingo-essentials' ),
			)
		);
		$this->add_control( 'poster', array( 'label' => esc_html__( 'Imagen de portada (opcional)', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image' ), 'description' => esc_html__( 'Se ve mientras carga el MP4.', 'bingo-essentials' ) ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Título accesible', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => 'Vídeo de Bingo Las Vegas', 'label_block' => true, 'description' => esc_html__( 'Lo leen los lectores de pantalla. No se ve.', 'bingo-essentials' ) ) );
		$this->add_control(
			'ratio',
			array(
				'label'   => esc_html__( 'Formato', 'bingo-essentials' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '16/9',
				'options' => array(
					'16/9' => '16:9 (horizontal)',
					'4/5'  => '4:5',
					'1/1'  => '1:1 (cuadrado)',
					'9/16' => '9:16 (vertical)',
				),
			)
		);
		$this->add_control( 'autoplay', array( 'label' => esc_html__( 'Reproducción automática (sin sonido)', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes', 'separator' => 'before', 'description' => esc_html__( 'Los navegadores solo permiten la reproducción automática sin sonido; el visitante puede activarlo con los controles.', 'bingo-essentials' ) ) );
		$this->add_control( 'loop', array( 'label' => esc_html__( 'En bucle', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'controls', array( 'label' => esc_html__( 'Mostrar controles', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	/**
	 * ID y clave privada (vídeos ocultos) de un enlace de Vimeo.
	 */
	private function parse_vimeo( $url ) {
		$url = trim( (string) $url );
		if ( ! preg_match( '~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)(?:/([0-9a-f]{6,}))?~i', $url, $m ) ) {
			return null;
		}
		$hash = $m[2] ?? '';
		if ( '' === $hash && preg_match( '~[?&]h=([0-9a-f]{6,})~i', $url, $h ) ) {
			$hash = $h[1];
		}
		return array( 'id' => $m[1], 'hash' => $hash );
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$ratio    = in_array( $s['ratio'] ?? '', array( '16/9', '4/5', '1/1', '9/16' ), true ) ? $s['ratio'] : '16/9';
		$autoplay = 'yes' === ( $s['autoplay'] ?? '' );
		$loop     = 'yes' === ( $s['loop'] ?? '' );
		$controls = 'yes' === ( $s['controls'] ?? '' );
		$title    = trim( (string) ( $s['title'] ?? '' ) );
		$vimeo    = $this->parse_vimeo( $s['vimeo_url'] ?? '' );

		echo '<div class="blv-pv" style="--blv-pv-ratio:' . esc_attr( $ratio ) . '">';

		if ( $vimeo ) {
			$params = array(
				'autoplay'    => $autoplay ? 1 : 0,
				'muted'       => $autoplay ? 1 : 0,
				'loop'        => $loop ? 1 : 0,
				'controls'    => $controls ? 1 : 0,
				'playsinline' => 1,
				'dnt'         => 1,
				'title'       => 0,
				'byline'      => 0,
				'portrait'    => 0,
			);
			if ( '' !== $vimeo['hash'] ) {
				$params = array( 'h' => $vimeo['hash'] ) + $params;
			}
			$src = 'https://player.vimeo.com/video/' . rawurlencode( $vimeo['id'] ) . '?' . http_build_query( $params );
			echo '<iframe class="blv-pv__media" src="' . esc_url( $src ) . '" title="' . esc_attr( $title ) . '" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
			echo '</div>';
			return;
		}

		$file = '';
		if ( ! empty( $s['video_file']['id'] ) ) {
			$file = (string) wp_get_attachment_url( (int) $s['video_file']['id'] );
		}
		if ( '' === $file && ! empty( $s['video_file']['url'] ) ) {
			$file = (string) $s['video_file']['url'];
		}
		if ( '' === $file ) {
			echo '</div>';
			return;
		}

		$poster = ! empty( $s['poster']['url'] ) ? ' poster="' . esc_url( $s['poster']['url'] ) . '"' : '';
		$attrs  = ( $autoplay ? ' autoplay muted' : '' ) . ( $loop ? ' loop' : '' ) . ( $controls ? ' controls' : '' );
		echo '<video class="blv-pv__media"' . $attrs . ' playsinline preload="' . ( $autoplay ? 'metadata' : 'none' ) . '" controlslist="nodownload"' . $poster . ( '' !== $title ? ' aria-label="' . esc_attr( $title ) . '"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- atributos fijos.
		echo '<source src="' . esc_url( $file ) . '" type="video/mp4">';
		echo '</video></div>';
	}
}
