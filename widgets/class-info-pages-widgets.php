<?php
/**
 * Widgets de las páginas informativas: Fotos, Preguntas frecuentes y
 * Juego responsable.
 *
 * - blv_gallery: galería de fotos agrupada por zonas (H2 por grupo), con
 *   visor a pantalla completa.
 * - blv_faq: preguntas frecuentes agrupadas (H2 por grupo, H3 por pregunta)
 *   en desplegables nativos <details>.
 * - blv_text_sections: secciones de texto con H2 (Juego responsable).
 *
 * Los textos por defecto solo recogen datos confirmados del negocio. Las
 * respuestas admiten enlaces (<a>), negrita y listas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * HTML permitido en respuestas y secciones.
 */
function blv_be_info_kses( $html ) {
	return wp_kses(
		$html,
		array(
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
		)
	);
}

/**
 * Convierte un texto con líneas en párrafos y listas ("- " al principio de
 * línea). Admite el HTML de blv_be_info_kses().
 */
function blv_be_info_paragraphs( $text, $class = '' ) {
	$out  = '';
	$list = array();
	$flush = function () use ( &$list, &$out ) {
		if ( $list ) {
			$out .= '<ul>' . implode( '', array_map( function ( $li ) { return '<li>' . $li . '</li>'; }, $list ) ) . '</ul>';
			$list = array();
		}
	};
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			$flush();
			continue;
		}
		if ( 0 === strpos( $line, '- ' ) ) {
			$list[] = blv_be_info_kses( substr( $line, 2 ) );
			continue;
		}
		$flush();
		$out .= '<p' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . blv_be_info_kses( $line ) . '</p>';
	}
	$flush();
	return $out;
}

/**
 * Base común: cabecera de sección (antetítulo, H2 y entradilla).
 */
abstract class BLV_Info_Base_Widget extends Widget_Base {

	public function get_categories() { return array( 'blv-essentials' ); }

	public function get_style_depends() {
		return array( 'blv-de-fonts', 'blv-be-info-pages' );
	}

	protected function register_head_controls( $eyebrow, $title, $intro ) {
		$this->start_controls_section( 'section_head', array( 'label' => esc_html__( 'Cabecera', 'bingo-essentials' ) ) );
		$this->add_control( 'eyebrow', array( 'label' => esc_html__( 'Antetítulo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => $eyebrow, 'label_block' => true ) );
		$this->add_control( 'title', array( 'label' => esc_html__( 'Título (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => $title, 'label_block' => true ) );
		$this->add_control( 'intro', array( 'label' => esc_html__( 'Entradilla', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4, 'default' => $intro, 'description' => esc_html__( 'Cada línea es un párrafo. Admite enlaces.', 'bingo-essentials' ) ) );
		$this->end_controls_section();
	}

	protected function render_head( $s ) {
		$has = '' !== trim( (string) ( $s['eyebrow'] ?? '' ) ) || '' !== trim( (string) ( $s['title'] ?? '' ) ) || '' !== trim( (string) ( $s['intro'] ?? '' ) );
		if ( ! $has ) {
			return;
		}
		echo '<header class="blv-ip__head">';
		if ( '' !== trim( (string) ( $s['eyebrow'] ?? '' ) ) ) {
			echo '<p class="blv-ip__eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		if ( '' !== trim( (string) ( $s['title'] ?? '' ) ) ) {
			echo '<h2 class="blv-ip__title">' . esc_html( $s['title'] ) . '</h2>';
		}
		echo '<span class="blv-ip__rule" aria-hidden="true"></span>';
		echo blv_be_info_paragraphs( $s['intro'] ?? '', 'blv-ip__lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- filtrado por wp_kses.
		echo '</header>';
	}

	/**
	 * Agrupa los elementos de un repeater por su campo "group" en el orden en
	 * que aparecen.
	 */
	protected function group_items( $items ) {
		$groups = array();
		foreach ( (array) $items as $it ) {
			$g = trim( (string) ( $it['group'] ?? '' ) );
			if ( ! isset( $groups[ $g ] ) ) {
				$groups[ $g ] = array();
			}
			$groups[ $g ][] = $it;
		}
		return $groups;
	}
}

/* =============================================================
   GALERÍA
   ============================================================= */

class BLV_Gallery_Widget extends BLV_Info_Base_Widget {

	public function get_name() { return 'blv_gallery'; }
	public function get_title() { return esc_html__( 'Galería de fotos', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-gallery-grid'; }
	public function get_keywords() { return array( 'fotos', 'galeria', 'imagenes', 'sala' ); }

	public function get_script_depends() {
		return array( 'blv-be-gallery' );
	}

	private function default_items() {
		$rows = array(
			array( 'La sala de bingo', 456, 'Sala de bingo de Bingo Las Vegas con mesas y alfombra de colores', 'La sala de bingo' ),
			array( 'La sala de bingo', 492, 'Mesas de la sala de bingo con lámparas y decoración Las Vegas', 'Mesas de la sala' ),
			array( 'La sala de bingo', 481, 'Barra central de la sala bajo una cúpula de vidrieras de colores', 'La barra central' ),
			array( 'La sala de bingo', 768, 'Bombo de bolas de bingo iluminado en una vitrina', 'El bombo' ),
			array( 'La sala de bingo', 430, 'Recepción de Bingo Las Vegas con mostrador de burbujas y techo dorado', 'Recepción' ),
			array( 'La sala de bingo', 426, 'Sofá con forma de coche clásico frente al cartel de Las Vegas', 'El sofá-coche' ),
			array( 'La sala de bingo', 1020, 'Rincón con un carrusel de feria decorativo y paredes naranjas', 'El carrusel' ),
			array( 'Slots & Roulette Lounge', 648, 'Ruleta electrónica rodeada de máquinas en el Slots & Roulette Lounge', 'Ruleta electrónica' ),
			array( 'Slots & Roulette Lounge', 454, 'Fila de máquinas con butacas rojas en el Slots & Roulette Lounge', 'Zona de máquinas' ),
			array( 'Slots & Roulette Lounge', 954, 'Máquinas del Slots & Roulette Lounge junto al cartel de Las Vegas', 'Slots & Roulette Lounge' ),
			array( 'Restaurante y cocina', 1012, 'Cocinero emplatando un plato en la cocina de Bingo Las Vegas', 'En la cocina' ),
			array( 'Restaurante y cocina', 729, 'Hamburguesa con patatas fritas caseras', 'Hamburguesa con patatas' ),
			array( 'Restaurante y cocina', 483, 'Carne a la brasa con copa de vino sobre una mesa con cartones de bingo', 'Carne a la brasa' ),
			array( 'Restaurante y cocina', 482, 'Cóctel en copa de martini sobre cartones de bingo', 'Un cóctel en la mesa' ),
			array( 'Restaurante y cocina', 713, 'Dos personas brindando con cócteles', 'Cócteles' ),
			array( 'Restaurante y cocina', 1010, 'Grupo de amigos adultos riendo en una mesa con comida y cartones', 'Una tarde en la sala' ),
			array( 'Terraza', 647, 'Terraza de Bingo Las Vegas con techo retráctil de cristal y jardín vertical', 'La terraza con techo retráctil' ),
			array( 'Fachada y entrada', 1032, 'Fachada de Bingo Las Vegas de noche con el letrero de neón encendido', 'La fachada de noche' ),
			array( 'Fachada y entrada', 458, 'Entrada de Bingo Las Vegas en la calle Hermanos García Noblejas, 17', 'La entrada, de día' ),
		);
		return array_map(
			function ( $r ) {
				return array( 'group' => $r[0], 'image' => array( 'id' => $r[1], 'url' => '' ), 'alt' => $r[2], 'caption' => $r[3] );
			},
			$rows
		);
	}

	protected function register_controls() {
		$this->register_head_controls(
			'Fotos de Bingo Las Vegas',
			'Así es Bingo Las Vegas por dentro',
			"Un recorrido en fotos por la sala de bingo, el Slots & Roulette Lounge, el restaurante y la terraza con techo retráctil de Bingo Las Vegas, en la calle Hermanos García Noblejas, 17 (Madrid).\nPara ver cómo llegar y el horario, visita <a href=\"/donde-estamos/\">Dónde estamos</a>; para saber qué se come, la <a href=\"/carta/\">carta</a>."
		);

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Fotos', 'bingo-essentials' ) ) );
		$r = new Repeater();
		$r->add_control( 'group', array( 'label' => esc_html__( 'Grupo (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'description' => esc_html__( 'Las fotos con el mismo grupo van juntas bajo ese título.', 'bingo-essentials' ) ) );
		$r->add_control( 'image', array( 'label' => esc_html__( 'Imagen', 'bingo-essentials' ), 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'image' ) ) );
		$r->add_control( 'alt', array( 'label' => esc_html__( 'Texto alternativo', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'description' => esc_html__( 'Describe la foto. Si se deja vacío se usa el de la biblioteca.', 'bingo-essentials' ) ) );
		$r->add_control( 'caption', array( 'label' => esc_html__( 'Pie de foto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$this->add_control( 'items', array( 'label' => esc_html__( 'Fotos', 'bingo-essentials' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ group }}} · {{{ caption }}}', 'default' => $this->default_items() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$groups = $this->group_items( $s['items'] ?? array() );

		echo '<section class="blv-ip blv-ip--gallery" data-blv-gallery><div class="blv-ip__inner">';
		$this->render_head( $s );
		$n = 0;
		foreach ( $groups as $title => $items ) {
			$figures = '';
			foreach ( $items as $it ) {
				$id = (int) ( $it['image']['id'] ?? 0 );
				if ( ! $id ) {
					continue;
				}
				$full = wp_get_attachment_image_src( $id, 'large' );
				if ( ! $full ) {
					continue;
				}
				$alt     = trim( (string) ( $it['alt'] ?? '' ) );
				$alt     = '' !== $alt ? $alt : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				$caption = trim( (string) ( $it['caption'] ?? '' ) );
				$img     = wp_get_attachment_image(
					$id,
					'medium_large',
					false,
					array(
						'alt'      => $alt,
						'loading'  => $n < 3 ? 'eager' : 'lazy',
						'decoding' => 'async',
						'sizes'    => '(max-width: 767px) 50vw, (max-width: 1100px) 33vw, 400px',
						'class'    => 'blv-ip__photo',
					)
				);
				$figures .= '<figure class="blv-ip__figure"><a class="blv-ip__zoom" href="' . esc_url( $full[0] ) . '" data-blv-gallery-item data-caption="' . esc_attr( $caption ) . '" aria-label="' . esc_attr( sprintf( __( 'Ampliar foto: %s', 'bingo-essentials' ), '' !== $caption ? $caption : $alt ) ) . '">' . $img . '</a>';
				if ( '' !== $caption ) {
					$figures .= '<figcaption class="blv-ip__caption">' . esc_html( $caption ) . '</figcaption>';
				}
				$figures .= '</figure>';
				$n++;
			}
			if ( '' === $figures ) {
				continue;
			}
			echo '<div class="blv-ip__group">';
			if ( '' !== $title ) {
				echo '<h2 class="blv-ip__group-title">' . esc_html( $title ) . '</h2>';
			}
			echo '<div class="blv-ip__grid">' . $figures . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- construido con funciones de escape.
		}
		echo '</div>';
		echo '<dialog class="blv-ip__lightbox" data-blv-gallery-dialog aria-label="' . esc_attr__( 'Foto ampliada', 'bingo-essentials' ) . '">';
		echo '<button class="blv-ip__lb-btn blv-ip__lb-close" type="button" data-blv-gallery-close aria-label="' . esc_attr__( 'Cerrar', 'bingo-essentials' ) . '">' . blv_be_icon( 'x' ) . '</button>';
		echo '<button class="blv-ip__lb-btn blv-ip__lb-prev" type="button" data-blv-gallery-prev aria-label="' . esc_attr__( 'Foto anterior', 'bingo-essentials' ) . '">' . blv_be_icon( 'caret-left' ) . '</button>';
		echo '<figure class="blv-ip__lb-figure"><img src="" alt="" data-blv-gallery-img><figcaption data-blv-gallery-caption></figcaption></figure>';
		echo '<button class="blv-ip__lb-btn blv-ip__lb-next" type="button" data-blv-gallery-next aria-label="' . esc_attr__( 'Foto siguiente', 'bingo-essentials' ) . '">' . blv_be_icon( 'caret-right' ) . '</button>';
		echo '</dialog>';
		echo '</section>';
	}
}

/* =============================================================
   PREGUNTAS FRECUENTES
   ============================================================= */

class BLV_Faq_Widget extends BLV_Info_Base_Widget {

	public function get_name() { return 'blv_faq'; }
	public function get_title() { return esc_html__( 'Preguntas frecuentes', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-accordion'; }
	public function get_keywords() { return array( 'faq', 'preguntas', 'dudas', 'ayuda' ); }

	private function default_items() {
		$info  = blv_be_business_info();
		$hours = $info['hours'];
		$h1    = $hours[0] ?? null;
		$h2    = $hours[1] ?? null;
		$hours_text = ( $h1 && $h2 )
			? sprintf( 'De %s, de %s a %s. %s, de %s a %s.', 'lunes a jueves', $h1['opens'], $h1['closes'], 'Viernes, sábados y festivos', $h2['opens'], $h2['closes'] )
			: 'Consulta el horario en la página <a href="/donde-estamos/">Dónde estamos</a>.';

		return array(
			array( 'group' => 'Visitar la sala', 'q' => '¿Dónde está Bingo Las Vegas?', 'a' => 'En la calle Hermanos García Noblejas, 17 (28037 Madrid), en el barrio de Ciudad Lineal, junto a San Blas. En <a href="/donde-estamos/">Dónde estamos</a> tienes el mapa y todas las formas de llegar.' ),
			array( 'group' => 'Visitar la sala', 'q' => '¿Qué horario tiene Bingo Las Vegas?', 'a' => $hours_text . ' La primera partida empieza a las 13:30.' ),
			array( 'group' => 'Visitar la sala', 'q' => '¿Qué necesito para entrar?', 'a' => 'Ser mayor de 18 años y presentar un documento oficial de identidad vigente y físico (DNI, NIE o pasaporte); no vale una foto ni una copia. Tampoco pueden entrar las personas inscritas en el Registro de Interdicciones de Acceso al Juego de la Comunidad de Madrid. Más información en <a href="/juego-responsable/">Juego responsable</a>.' ),
			array( 'group' => 'Visitar la sala', 'q' => '¿Hay parking?', 'a' => 'Sí. Tenemos parking gratuito para 200 vehículos en la C/ Caunedo, 4, con servicio de aparcacoches: dejas el coche en la puerta y nuestro equipo se encarga de aparcarlo.' ),
			array( 'group' => 'Visitar la sala', 'q' => '¿Cómo llego en transporte público?', 'a' => 'En metro, la estación más cercana es Ciudad Lineal (línea 5). En autobús, paran cerca las líneas 38, 48 y 70. Desde el centro de Madrid (Callao, Gran Vía u Ópera) llegas sin transbordos en la línea 5.' ),
			array( 'group' => 'Comer y beber', 'q' => '¿Tiene restaurante Bingo Las Vegas?', 'a' => 'Sí. Tenemos restaurante de cocina tradicional casera, con panes, platos para compartir, ensaladas, carnes, sándwiches y bocadillos. Puedes consultar la <a href="/carta/">carta completa con precios</a>.' ),
			array( 'group' => 'Comer y beber', 'q' => '¿Cuánto cuesta cenar en Bingo Las Vegas?', 'a' => 'Depende de lo que pidas: en la carta hay sándwiches desde 5 €, bocadillos de 8 a 10,50 €, platos de 8,50 a 19 € y carnes de 9,50 a 24,50 €. Todos los precios están en la <a href="/carta/">carta</a>.' ),
			array( 'group' => 'Comer y beber', 'q' => '¿Tenéis terraza?', 'a' => 'Sí, una terraza con techo retráctil: se abre cuando hace buen tiempo y se cierra cuando el tiempo no acompaña.' ),
			array( 'group' => 'El bingo', 'q' => '¿Cómo se juega al bingo?', 'a' => 'Cada cartón tiene 15 números repartidos en tres filas. Se van cantando bolas del 1 al 90 y vas marcando los números que salen en tu cartón. Se canta «línea» al completar una fila y «bingo» al completar el cartón entero. Si es tu primera vez, pregunta a nuestro equipo.' ),
			array( 'group' => 'El bingo', 'q' => '¿Qué es el Slots & Roulette Lounge?', 'a' => 'Es un espacio propio dentro de Bingo Las Vegas, junto a la sala de bingo, con máquinas y ruleta electrónica. Tiene las mismas condiciones de acceso que la sala: solo mayores de 18 años con documento de identidad.' ),
			array( 'group' => 'El bingo', 'q' => '¿Desde cuándo existe Bingo Las Vegas?', 'a' => 'Desde julio de 1997, cuando lo abrieron Begoña Sierra y Ernesto Albor. Lo contamos en <a href="/nuestra-historia/">Nuestra historia</a>.' ),
		);
	}

	protected function register_controls() {
		$this->register_head_controls(
			'Preguntas frecuentes',
			'Lo que más nos preguntáis',
			'Horario, acceso, parking, restaurante y cómo se juega: aquí tienes las respuestas rápidas. Si te queda alguna duda, escríbenos desde <a href="/contacto/">Contacto</a>.'
		);

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Preguntas', 'bingo-essentials' ) ) );
		$r = new Repeater();
		$r->add_control( 'group', array( 'label' => esc_html__( 'Grupo (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$r->add_control( 'q', array( 'label' => esc_html__( 'Pregunta (H3)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$r->add_control( 'a', array( 'label' => esc_html__( 'Respuesta', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 5, 'default' => '', 'description' => esc_html__( 'Admite enlaces <a href="...">. Cada línea es un párrafo; "- " al principio crea una lista.', 'bingo-essentials' ) ) );
		$this->add_control( 'items', array( 'label' => esc_html__( 'Preguntas', 'bingo-essentials' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ q }}}', 'default' => $this->default_items() ) );
		$this->add_control( 'open_first', array( 'label' => esc_html__( 'Abrir la primera pregunta', 'bingo-essentials' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$groups = $this->group_items( array_filter( (array) ( $s['items'] ?? array() ), function ( $i ) { return '' !== trim( (string) ( $i['q'] ?? '' ) ); } ) );
		$first  = 'yes' === ( $s['open_first'] ?? '' );

		echo '<section class="blv-ip blv-ip--faq"><div class="blv-ip__inner blv-ip__inner--narrow">';
		$this->render_head( $s );
		foreach ( $groups as $title => $items ) {
			echo '<div class="blv-ip__group">';
			if ( '' !== $title ) {
				echo '<h2 class="blv-ip__group-title">' . esc_html( $title ) . '</h2>';
			}
			foreach ( $items as $it ) {
				echo '<details class="blv-ip__qa"' . ( $first ? ' open' : '' ) . '><summary class="blv-ip__q"><h3>' . esc_html( $it['q'] ) . '</h3>' . blv_be_icon( 'caret-down', 'blv-ip__caret' ) . '</summary>';
				echo '<div class="blv-ip__a">' . blv_be_info_paragraphs( $it['a'] ?? '' ) . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- filtrado por wp_kses.
				$first = false;
			}
			echo '</div>';
		}
		echo '</div></section>';
	}
}

/* =============================================================
   SECCIONES DE TEXTO (Juego responsable)
   ============================================================= */

class BLV_Text_Sections_Widget extends BLV_Info_Base_Widget {

	public function get_name() { return 'blv_text_sections'; }
	public function get_title() { return esc_html__( 'Secciones de texto', 'bingo-essentials' ); }
	public function get_icon() { return 'eicon-post-content'; }
	public function get_keywords() { return array( 'texto', 'secciones', 'juego responsable', 'rgiaj' ); }

	private function default_sections() {
		return array(
			array(
				'title' => 'Nuestro compromiso',
				'text'  => "En Bingo Las Vegas el juego es una forma de ocio para adultos y queremos que siga siéndolo. Por eso:\n- Solo pueden entrar mayores de 18 años.\n- En la admisión pedimos a todas las personas un documento oficial de identidad vigente y físico (DNI, NIE o pasaporte).\n- Antes de dejar pasar a nadie, consultamos en línea el Registro de Interdicciones de Acceso al Juego de la Comunidad de Madrid: quien está inscrito no puede entrar.\n- Nuestro equipo está para ayudarte: si crees que estás jugando más de la cuenta, puedes decírnoslo.",
			),
			array(
				'title' => 'El Registro de Interdicciones de Acceso al Juego de la Comunidad de Madrid',
				'text'  => "Es el registro en el que una persona puede inscribirse voluntariamente para que se le prohíba la entrada a bingos, casinos y locales de apuestas de la Comunidad de Madrid, y el uso de determinadas máquinas de juego.\n- La inscripción se pide a la Comunidad de Madrid, por internet (con certificado o firma electrónica) o de forma presencial.\n- Empieza a aplicarse en las 24 horas siguientes a la solicitud.\n- Solo tiene efecto dentro de la Comunidad de Madrid.\nToda la información y los formularios están en la <a href=\"https://sede.comunidad.madrid/inscripciones-registro/registro-interdicciones-acceso-juego\" target=\"_blank\" rel=\"noopener\">sede electrónica de la Comunidad de Madrid</a> y en su página de <a href=\"https://www.comunidad.madrid/salud/control-acceso-juego\" target=\"_blank\" rel=\"noopener\">control de acceso al juego</a>.",
			),
			array(
				'title' => '¿Y el RGIAJ?',
				'text'  => "El RGIAJ (Registro General de Interdicciones de Acceso al Juego) es el registro estatal que gestiona la Dirección General de Ordenación del Juego, del Ministerio de Consumo. Sirve, sobre todo, para el juego online de ámbito estatal.\nSi quieres dejar de jugar también en salas presenciales de Madrid, infórmate en el registro de la Comunidad de Madrid. Sobre el RGIAJ tienes toda la información en <a href=\"https://www.ordenacionjuego.es\" target=\"_blank\" rel=\"noopener\">ordenacionjuego.es</a>.",
			),
			array(
				'title' => 'Consejos para jugar con responsabilidad',
				'text'  => "- Juega para divertirte, no para ganar dinero ni para recuperar lo que has perdido.\n- Decide antes de entrar cuánto dinero y cuánto tiempo vas a dedicar, y respétalo.\n- No juegues con dinero que necesites para otras cosas ni pidas prestado para jugar.\n- Haz pausas y combina el juego con otros planes: comer, charlar, la terraza.\n- No juegues si estás preocupado, triste o has bebido.\n- Si el juego deja de ser divertido o te causa problemas, para y pide ayuda.",
			),
			array(
				'title' => 'Dónde pedir ayuda',
				'text'  => "- <a href=\"https://www.jugarbien.es\" target=\"_blank\" rel=\"noopener\">jugarbien.es</a>: el portal de juego responsable del Ministerio de Consumo, con un test de autoevaluación y recursos de ayuda.\n- <a href=\"https://www.comunidad.madrid/salud/control-acceso-juego\" target=\"_blank\" rel=\"noopener\">Comunidad de Madrid</a>: información sobre el control de acceso al juego y el registro de interdicciones.\n- <a href=\"https://fejar.org\" target=\"_blank\" rel=\"noopener\">FEJAR</a> (Federación Española de Jugadores de Azar Rehabilitados): teléfono gratuito y confidencial 900 200 225.",
			),
		);
	}

	protected function register_controls() {
		$this->register_head_controls(
			'Juego responsable',
			'Jugar debe ser siempre un plan de ocio',
			'Bingo Las Vegas es una sala de juego autorizada por la Comunidad de Madrid. Aquí te contamos cómo controlamos el acceso, qué es el registro de interdicciones y dónde pedir ayuda si la necesitas.'
		);

		$this->start_controls_section( 'section_items', array( 'label' => esc_html__( 'Secciones', 'bingo-essentials' ) ) );
		$r = new Repeater();
		$r->add_control( 'title', array( 'label' => esc_html__( 'Título (H2)', 'bingo-essentials' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true ) );
		$r->add_control( 'text', array( 'label' => esc_html__( 'Texto', 'bingo-essentials' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 8, 'default' => '', 'description' => esc_html__( 'Cada línea es un párrafo; "- " al principio crea una lista. Admite enlaces.', 'bingo-essentials' ) ) );
		$this->add_control( 'sections', array( 'label' => esc_html__( 'Secciones', 'bingo-essentials' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => $this->default_sections() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<section class="blv-ip blv-ip--text"><div class="blv-ip__inner blv-ip__inner--narrow">';
		$this->render_head( $s );
		foreach ( (array) ( $s['sections'] ?? array() ) as $sec ) {
			if ( '' === trim( (string) ( $sec['title'] ?? '' ) ) && '' === trim( (string) ( $sec['text'] ?? '' ) ) ) {
				continue;
			}
			echo '<div class="blv-ip__section">';
			if ( '' !== trim( (string) ( $sec['title'] ?? '' ) ) ) {
				echo '<h2 class="blv-ip__group-title">' . esc_html( $sec['title'] ) . '</h2>';
			}
			echo '<div class="blv-ip__body">' . blv_be_info_paragraphs( $sec['text'] ?? '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- filtrado por wp_kses.
		}
		echo '</div></section>';
	}
}
