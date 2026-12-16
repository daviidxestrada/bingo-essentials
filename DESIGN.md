---
name: Bingo Las Vegas
description: La sala de bingo de Ciudad Lineal, de noche, en verde de tapete, oro y fucsia.
colors:
  green: "#052000"
  green-deep: "#031400"
  green-ink: "#020d00"
  gold: "#fdb314"
  fuchsia: "#ce0046"
  fuchsia-hover: "#a80039"
  white: "#ffffff"
  muted: "rgba(255, 255, 255, 0.72)"
  line: "rgba(255, 255, 255, 0.12)"
typography:
  display:
    fontFamily: "Libre Bodoni, Georgia, serif"
    fontSize: "clamp(2.125rem, 1.3rem + 2.6vw, 3.75rem)"
    fontWeight: 700
    lineHeight: 1.12
    letterSpacing: "-0.01em"
  body:
    fontFamily: "Open Sans, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.6
  script:
    fontFamily: "Yellowtail, Libre Bodoni, cursive"
    fontWeight: 400
rounded:
  card: "4px"
  pill: "999px"
spacing:
  gutter: "clamp(20px, 4vw, 56px)"
  container: "1240px"
components:
  button-primary:
    backgroundColor: "{colors.fuchsia}"
    textColor: "{colors.white}"
    rounded: "{rounded.pill}"
    padding: "14px 28px"
  button-primary-hover:
    backgroundColor: "{colors.fuchsia-hover}"
  button-outline:
    textColor: "{colors.gold}"
    rounded: "{rounded.pill}"
    padding: "12px 24px"
  card:
    backgroundColor: "{colors.green-deep}"
    rounded: "{rounded.card}"
---

# Design System: Bingo Las Vegas

## Overview

La web es la sala vista de noche: fondo verde muy oscuro, como el tapete con las luces bajas, titulares en Bodoni de cartel antiguo y destellos de oro. El fucsia es el neón de la entrada y se reserva para la acción principal. Las fotos y los carteles de la sala llevan el color; la interfaz los enmarca.

El panel del equipo (Portal del Bingo) usa el mismo mundo, pero en modo de trabajo: menos decoración, más densidad y los componentes nativos de WordPress donde el equipo ya los conoce (la biblioteca de medios).

## Colors

### Primary

- **Verde sala** (`#052000`): el fondo de toda la web.
- **Verde profundo** (`#031400`): segundo plano, para tarjetas, bandas, el pie y los paneles.
- **Verde tinta** (`#020d00`): texto sobre oro y las sombras más hondas.

### Secondary

- **Oro** (`#fdb314`): marcos, enlaces, iconos, foco y botones de contorno. Es el color del detalle.

### Tertiary

- **Fucsia** (`#ce0046`, al pasar `#a80039`): solo para la acción principal de cada vista. Nunca como fondo de grandes superficies.

### Neutral

- El blanco es el texto principal. Para el secundario se usa blanco al 72 %, y las líneas son blanco al 12 %.

### Named Rules

- **Un neón por vista:** como mucho, un botón fucsia visible a la vez.
- **El oro enmarca, no rellena:** el oro va en bordes, esquinas, iconos y texto. Solo rellena botones pequeños.

## Typography

- **Libre Bodoni** (variable, de 400 a 700): titulares y cifras grandes.
- **Open Sans** (variable, de 300 a 800): todo lo demás.
- **Yellowtail:** solo en el rótulo de marca.
- Las tres fuentes están alojadas en el propio servidor, en `assets/fonts`. No se cargan de Google Fonts.

### Hierarchy

- Titulares de sección en Bodoni 700, con tamaño fluido (`clamp`) y una pequeña barra fucsia debajo en las cabeceras del panel.
- El cuerpo va en Open Sans de 15 a 17 px, con interlineado de 1,55 a 1,6.
- Las etiquetas van en Open Sans 600 y en minúscula de frase. Nunca en versalitas.

## Layout

- Contenedor de 1240 px y margen lateral fluido de 20 a 56 px.
- Contenido alineado a la izquierda.
- En móvil se pasa a una columna. Los elementos fijos (el aviso de cookies, la franja de información) se convierten en hojas inferiores.

## Elevation & Depth

Casi plano. La profundidad sale de cambiar entre el verde sala y el verde profundo, y de sombras largas y suaves de color tinta en las capas flotantes (los diálogos y el aviso de cookies).

## Shapes

- Botones en píldora (999 px).
- Tarjetas, marcos e imágenes con esquinas de 4 px.
- **Firma: la esquina de oro.** Un ángulo de 2 px de oro desplazado 10 px fuera del marco, arriba a la derecha (`::before`). Va en los mapas, el aviso de cookies y el cartel destacado. Se usa uno por vista.

## Components

### Buttons

- **Primario:** fucsia con texto blanco, en píldora, en Open Sans 700.
- **Contorno:** borde de oro y texto de oro. Al pasar el ratón se rellena de oro y el texto pasa a verde tinta.
- **Foco:** anillo de oro de 2 px con separación de 3 px.

### Cards / Containers

Verde profundo con una línea del 12 %, esquinas de 4 px y sin sombra. Nunca una tarjeta dentro de otra.

### Inputs / Fields

Fondo verde tinta, línea del 12 %, que pasa a oro al recibir el foco. La etiqueta va encima, en Open Sans 600. La ayuda va debajo, en blanco al 72 %.

### Navigation

- En la web: cabecera con menú y una versión compacta para móvil.
- En el portal: pestañas horizontales subrayadas en oro, con `aria-current` en la pestaña activa.

### Icons

Phosphor, de trazo regular, cargados con `blv_be_icon()` desde `includes/phosphor-icons.php`.

## Do's and Don'ts

### Do:

- Enmarcar con oro y dejar que los carteles y las fotos lleven el color.
- Escribir con tú, en frases cortas y con datos concretos (horas, calles, líneas de metro).
- Respetar `prefers-reduced-motion`: la única animación de entrada se desactiva.

### Don't:

- No usar mensajes que inciten a jugar, prometan premios o urjan a ir.
- No usar etiquetas en mayúsculas sobre los titulares, ni texto en degradado, ni bordes laterales de color en las tarjetas.
- No cargar fuentes ni mapas de terceros sin consentimiento.
