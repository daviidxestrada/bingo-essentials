<?php
/**
 * Datos del negocio (NAP: nombre, dirección, horario) en un solo sitio.
 *
 * Los usan el pie de página, la franja de la portada y los datos
 * estructurados, para que la web diga siempre lo mismo que la ficha de
 * Google. Si cambia el horario, se cambia aquí.
 *
 * Pendiente de confirmar por el cliente: teléfono y horario de domingo.
 * Mientras no estén, no se muestran. Desde la 1.0.46 el equipo puede
 * cambiar teléfono, horario, aparcamiento y transporte en el Portal del
 * Bingo (includes/portal.php); estos valores quedan como punto de partida.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array
 */
function blv_be_business_info() {
	$info = array(
		'name'        => 'Bingo Las Vegas',
		'street'      => 'C/ Hermanos García Noblejas, 17',
		'postal_code' => '28037',
		'locality'    => 'Madrid',
		'region'      => 'Comunidad de Madrid',
		'country'     => 'ES',
		'phone'       => '', // Pendiente de confirmar.
		'maps_url'    => 'https://maps.google.com/?q=Bingo+Las+Vegas+Calle+Hermanos+Garcia+Noblejas+17+Madrid',
		'parking'     => 'Parking gratis con aparcacoches',
		'parking_at'  => 'C/ Caunedo, 4',
		'transport'   => 'Metro Ciudad Lineal (L5) · Autobuses 38, 48 y 70',
		// Cada tramo: texto largo, texto corto, días para schema.org, apertura, cierre.
		'hours'       => array(
			array(
				'label'  => 'Lunes a jueves',
				'short'  => 'L–J',
				'days'   => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ),
				'opens'  => '13:00',
				'closes' => '03:00',
			),
			array(
				'label'  => 'Viernes, sábados y festivos',
				'short'  => 'V, S y festivos',
				'days'   => array( 'Friday', 'Saturday' ),
				'opens'  => '13:00',
				'closes' => '03:30',
			),
		),
	);

	// Lo que el equipo guarda en «Datos de la sala» del Portal del Bingo.
	if ( function_exists( 'blv_be_sala_apply' ) ) {
		$info = blv_be_sala_apply( $info );
	}

	/**
	 * Permite ajustar los datos sin tocar el plugin.
	 *
	 * @param array $info Datos del negocio.
	 */
	return apply_filters( 'blv_be_business_info', $info );
}

/**
 * Líneas de horario listas para mostrar. El tramo de horas lleva espacios
 * no separables y un "word joiner" (U+2060) tras la raya, porque el
 * navegador permite cortar después de "–": así "13:00 – 03:30" nunca se
 * parte en dos líneas.
 *
 * @param bool $short Formato corto ("L–J 13:00–03:00").
 * @return string[]
 */
function blv_be_business_hours_lines( $short = false ) {
	$lines = array();
	foreach ( blv_be_business_info()['hours'] as $h ) {
		$lines[] = $short
			? $h['short'] . ' ' . $h['opens'] . "–\u{2060}" . $h['closes']
			: $h['label'] . ': ' . $h['opens'] . "\u{00A0}–\u{2060}\u{00A0}" . $h['closes'];
	}
	return $lines;
}

/**
 * Enlace "tel:" con el teléfono, o cadena vacía si no hay teléfono.
 *
 * @return string
 */
function blv_be_business_tel_href() {
	$phone = preg_replace( '/[^0-9+]/', '', (string) blv_be_business_info()['phone'] );
	return '' !== $phone ? 'tel:' . $phone : '';
}
