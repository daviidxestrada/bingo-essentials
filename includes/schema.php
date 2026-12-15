<?php
/**
 * Datos estructurados de negocio local (schema.org) para Bingo Las Vegas.
 *
 * Se apoya en el grafo de Yoast SEO: Yoast ya emite la organización
 * (#organization) con nombre, logo y redes; aquí se añade el negocio local
 * (#localbusiness) enlazado a ella, y en la Carta un nodo de restauración con
 * su menú. No se duplica la organización ni se marca la sala como casino.
 *
 * Solo datos que la propia web ya publica (dirección, horario, mapa, parking).
 * Teléfono, horario de domingo y precios se añadirán cuando estén confirmados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Datos comunes del negocio.
 *
 * @return array
 */
function blv_be_schema_business_data() {
	$home = trailingslashit( home_url() );

	return array(
		'home'    => $home,
		'org_id'  => $home . '#organization',
		'lb_id'   => $home . '#localbusiness',
		'address' => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'C/ Hermanos García Noblejas, 17',
			'postalCode'      => '28037',
			'addressLocality' => 'Madrid',
			'addressRegion'   => 'Comunidad de Madrid',
			'addressCountry'  => 'ES',
		),
	);
}

/**
 * Nodo EntertainmentBusiness.
 *
 * @return array
 */
function blv_be_schema_local_business() {
	$d = blv_be_schema_business_data();

	return array(
		'@type'                     => 'EntertainmentBusiness',
		'@id'                       => $d['lb_id'],
		'name'                      => 'Bingo Las Vegas',
		'description'               => 'Sala de bingo en Ciudad Lineal (Madrid) desde 1997, con restaurante, terraza con techo retráctil y aparcamiento gratuito con aparcacoches. Solo mayores de 18 años.',
		'url'                       => $d['home'],
		'image'                     => blv_be_upload_url( '2026/04/imgbingolasvegas.webp' ),
		'logo'                      => array( '@id' => $d['home'] . '#/schema/logo/image/' ),
		'parentOrganization'        => array( '@id' => $d['org_id'] ),
		'foundingDate'              => '1997',
		'address'                   => $d['address'],
		'geo'                       => array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => 40.43556,
			'longitude' => -3.63604,
		),
		'hasMap'                    => 'https://maps.google.com/?q=Bingo+Las+Vegas+Calle+Hermanos+Garcia+Noblejas+17+Madrid',
		'openingHoursSpecification' => array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ),
				'opens'     => '13:00',
				'closes'    => '03:00',
			),
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Friday', 'Saturday' ),
				'opens'     => '13:00',
				'closes'    => '03:30',
			),
		),
		'amenityFeature'            => array(
			array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'Aparcamiento gratuito con aparcacoches (C/ Caunedo, 4)',
				'value' => true,
			),
			array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'Terraza con techo retráctil',
				'value' => true,
			),
			array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'Restaurante',
				'value' => true,
			),
		),
		'publicAccess'              => true,
		'sameAs'                    => array(
			'https://www.facebook.com/BingoLasVegas/',
			'https://www.instagram.com/bingolasvegas/',
			'https://www.youtube.com/@bingolasvegas1248',
		),
	);
}

/**
 * Nodo Restaurant de la Carta.
 *
 * @return array
 */
function blv_be_schema_restaurant() {
	$d    = blv_be_schema_business_data();
	$menu = home_url( '/carta/' );

	return array(
		'@type'              => 'Restaurant',
		'@id'                => $d['home'] . '#restaurant',
		'name'               => 'Restaurante Bingo Las Vegas',
		'description'        => 'Cocina tradicional casera y raciones generosas en Bingo Las Vegas, Ciudad Lineal (Madrid).',
		'url'                => $menu,
		'hasMenu'            => $menu,
		'servesCuisine'      => 'Española',
		'address'            => $d['address'],
		'containedInPlace'   => array( '@id' => $d['lb_id'] ),
		'parentOrganization' => array( '@id' => $d['org_id'] ),
	);
}

/**
 * Añade los nodos al grafo de Yoast.
 *
 * El negocio local va en portada, Dónde Estamos, Contacto y Carta; el
 * restaurante solo en Carta. En el resto de páginas basta la organización.
 *
 * @param array $graph Grafo de Yoast.
 * @return array
 */
function blv_be_schema_graph( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}

	$d   = blv_be_schema_business_data();
	$ids = array();
	foreach ( $graph as $piece ) {
		if ( isset( $piece['@id'] ) ) {
			$ids[ $piece['@id'] ] = true;
		}
	}

	$is_carta = is_page( 'carta' );

	if ( ( is_front_page() || is_page( array( 'donde-estamos', 'contacto' ) ) || $is_carta ) && ! isset( $ids[ $d['lb_id'] ] ) ) {
		$graph[] = blv_be_schema_local_business();
	}

	if ( $is_carta && ! isset( $ids[ $d['home'] . '#restaurant' ] ) ) {
		$graph[] = blv_be_schema_restaurant();
	}

	return $graph;
}
add_filter( 'wpseo_schema_graph', 'blv_be_schema_graph', 11 );
