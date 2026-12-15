<?php
/**
 * Carta y bebidas en texto (HTML legible por buscadores y lectores de pantalla).
 *
 * Formato de cada texto, una línea por elemento:
 *   # SECCIÓN
 *   Nombre | descripción (opcional) | precio
 * El precio puede ser "14,00" (se muestra "14,00 €") o un texto libre como
 * "Media 19,50 € · Ración 28,00 €". Las líneas que empiezan por "> " son notas
 * de la sección.
 *
 * Fuente: Carta.BINGO_.2026.pdf y Bebidas.BINGO_.2026.pdf (junio 2026).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function blv_be_carta_default_text() {
	return <<<'TXT'
# Panes
Pinsa Vegas de jamón ibérico | Con stracciatella, lascas de trufa, rúcula y tomate semiseco | 14,00
Focaccia rellena de mortadela trufada | Con rúcula baby | 12,50
Sandwich Vegas | Pechuga de pollo braseada, bacon crujiente, tomate corazón de buey, lechuga romana y mayo mostaza | 11,00
Pan bao de panceta glaseada | Con cebolla roja, pepino fresco, hierbabuena, mayo sriracha y lima | 12,00
Sandwich de pastrami | Con ensaladilla de col y queso cheddar fundido | 12,00
Bocadillo de calamares en pan de cristal | En tempura de cerveza con alioli de lima | 10,50

# Para compartir
Tabla de mortadela trufada | Mortadela trufada y rúcula baby, salami de hinojo, queso pecorino, alcachofitas al balsámico, canónigos y tomates semisecos | 16,00
Jamón ibérico de bellota | Media ración (50 g) o ración (90 g) | Media 19,50 € · Ración 28,00 €
Queso manchego | Media ración o ración | Media 9,50 € · Ración 15,50 €
Mixta de jamón y queso | Plato de jamón ibérico de bellota y queso manchego | 19,00
Tabla de quesos | Quesos afinados | 15,50

# Nuestros platos
Croquetas (6 unidades) | Cecina de wagyu, chipirón, chuleta y queso Irati | 9,50
Cóctel de langostinos | Con tartar de mango, salsa rosa y pepino encurtido | 9,00
Fish & chips de rodaballo | Con alioli de ajo asado y ralladura de lima | 14,90
Puntaletes cremosos de marisco | Con gambón y limón | 15,00
Canelón de rabo de toro | Con salsa de foie y crujiente de avellana | 14,00
Alcachofas confitadas | Con crema de trufa y polvo de oliva | 14,90
Chuleta de rodaballo | Con pil pil suave y jugo de carne | 19,00
Huevos rotos con jamón ibérico | | 13,50
Patatas bravas | | 8,50

# De la huerta
Ensalada clásica | | 8,50
Ensalada Vegas | Mézclum de lechugas, queso de cabra, nueces, pasas, melón y piña con vinagreta y miel | 12,50
Ensalada César «Especial» | Con galleta de parmesano, crujiente de jamón ibérico, pollo a la parrilla, costrones de focaccia y salsa César | 12,00
Ensalada de magret de pato | Magret de pato, queso de cabra y gel de frambuesa | 15,00
Solomillo de tomate a la brasa | Con sandía marinada, melón, gazpacho sólido y albahaca | 12,00
Burrata de búfala | Higos osmotizados en Pedro Ximénez y crujiente de arroz salvaje | 13,00

# Carnes
Hamburguesa Vegas | Carne de ternera, queso Mahón, compota de panceta ibérica curada, hojas de lechuga viva, salsa brava y chipotle | 17,00
Hamburguesa clásica (220 g) | | 9,50
Entrecot de ternera fileteado (450 g) | | 24,50
Secreto ibérico | Sobre parmentier trufada | 16,50

# Sandwiches clásicos
Sandwich mixto | | 5,00
Sandwich mixto con huevo | | 5,50
Sandwich vegetal | | 6,00
Sandwich club | | 10,50

# Bocadillos clásicos
Bacon con queso | | 8,00
César | | 9,00
Jamón ibérico | | 10,50
Lomo a la plancha con queso fundido | | 8,50
Lomo y pimientos | | 9,00
Pollo a la parrilla con lechuga y mahonesa | | 9,50
Queso curado | | 8,50
Serranito | | 9,50
TXT;
}

function blv_be_bebidas_default_text() {
	return <<<'TXT'
# Cafés e infusiones
Café o descafeinado | | 1,70
Vaso de leche | | 1,50
Cola-Cao | | 1,70
Café carajillo | | 3,50
Café irlandés | | 4,70
Café bombón | | 2,00
Gran Café Godoy | | 2,50
Café vienés | | 2,50
Café con Baileys | | 4,00
Poleo menta, manzanilla, tila o té rojo / verde | | 1,50

# Refrescos y cervezas
Cerveza 1/3 (Estrella Damm, Carlsberg, tostada o sin alcohol) | | 3,50
Refrescos (Pepsi, Pepsi Max, Schweppes) | | 3,00
Zumos (piña, melocotón, naranja o tomate) | | 3,00
Batido (vainilla o chocolate) | | 3,00
Red Bull | | 4,00
Agua mineral | | 2,20
Agua con gas | | 2,50

# Vinos por copa
Copa de verdejo | | 2,90
Copa de Rioja crianza | | 2,90
Copa de Ribera del Duero crianza | | 3,20
Copa de rosado | | 2,90
Copa de albariño | | 4,20

# Vinos por botella (D.O.)
Ederra Verdejo | D.O. Rueda | 14,50
Martín Códax | D.O. Rías Baixas | 21,00
Ederra Crianza | D.O. Rioja | 15,00
Briego Crianza | D.O. Ribera del Duero | 16,00
Aliaga Rosado | D.O. Navarra | 13,00

# Cavas, sidra y champagne
Benjamín Codorníu | | 7,00
Cava Roger de Flor | | 13,00
Sidra Gaitero | | 16,00
Moët & Chandon | | 80,00

# Destilados
> Combinados con Red Bull: +1 €.
Ginebra (Beefeater, Bombay, Larios, Seagram's, Tanqueray) | | 9,50
Ginebra premium | Larios Rosé 11,50 € · Bombay Sapphire 12,50 € · Brockmans o G'Vine 14,50 € | Desde 11,50 €
Ron (Pampero, Bacardí, Barceló, Brugal, Cacique) | | 9,50
Ron premium (Habana 7, Legendario Elixir) | | 11,50
Vodka (Absolut, Stolichnaya) | | 9,50
Vodka Grey Goose | | 16,00
Whisky (J&B, Johnnie Walker Red, Ballantine's, White Label) | | 9,50
Whisky DYC / DYC 8 años / Jameson | | 9,00 · 10,00 · 10,50 €
Whisky premium (Cardhu, Johnnie Walker Black, Chivas 12) | | 15,00
Bourbon | Jim Beam 11,50 € · Four Roses o Jack Daniel's 12,50 € | Desde 11,50 €
Brandy (Veterano, 103, Carlos III, Magno, Torres 5) | | 7,00

# Licores y cremas
Licor de hierbas, crema de orujo, anís Castellana o Jägermeister (chupito) | | 5,50
Licor con o sin alcohol | | 5,00
Frangelico | | 6,00
Disaronno, Tía María, Ponche Caballero o Baines | | 6,50
Baileys | | 7,50
Licor 43 o Malibú | | 8,00
Jägermeister combinado | | 11,00
TXT;
}

/**
 * Convierte el texto de la carta en secciones.
 *
 * @return array<int, array{title:string, notes:string[], items:array<int, array{name:string, desc:string, price:string}>}>
 */
function blv_be_parse_menu_text( $text ) {
	$sections = array();
	$current  = null;

	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( 0 === strpos( $line, '#' ) ) {
			if ( null !== $current ) {
				$sections[] = $current;
			}
			$current = array( 'title' => trim( ltrim( $line, '#' ) ), 'notes' => array(), 'items' => array() );
			continue;
		}
		if ( null === $current ) {
			$current = array( 'title' => '', 'notes' => array(), 'items' => array() );
		}
		if ( 0 === strpos( $line, '>' ) ) {
			$current['notes'][] = trim( ltrim( $line, '>' ) );
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		$name  = $parts[0];
		$desc  = $parts[1] ?? '';
		$price = $parts[2] ?? '';
		if ( 2 === count( $parts ) ) {
			// "Nombre | precio".
			$desc  = '';
			$price = $parts[1];
		}
		if ( preg_match( '/^\d+(,\d{1,2})?$/', $price ) ) {
			$price .= "\u{00A0}€";
		}
		$current['items'][] = array( 'name' => $name, 'desc' => $desc, 'price' => str_replace( ' €', "\u{00A0}€", $price ) );
	}
	if ( null !== $current ) {
		$sections[] = $current;
	}

	return array_values( array_filter( $sections, function ( $s ) { return $s['items'] || $s['notes']; } ) );
}
