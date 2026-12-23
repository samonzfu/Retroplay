# Diseño de RetroPlay: «Sopla el cartucho»

**Idea:** soplar un cartucho e insertarlo es la forma de encender la tienda y de elegir juego.

- **Momento principal:** cartucho 3D sobre la consola; el scroll o «Insertar cartucho» lo mete en la ranura, se enciende el LED y la tele del catálogo se abre.
- **Verbo de movimiento:** encajar (bajar, hacer clic, encenderse).
- **Composición:** portada partida en dos (texto a la izquierda, escenario fijo a la derecha), ticket de alquiler, catálogo a todo el ancho.

## Color (de la Game Boy)
| Rol | Oscuro | Claro |
|---|---|---|
| Fondo | `#121113` | `#dddbd5` |
| Texto | `#ece9e1` | `#17161a` |
| Acción (botón A) | `#b01f62` | igual |
| Pantalla LCD | `#93a31c` | igual |
| Plástico | `#c7c4bc` | igual |

## Tipografía y forma
- Archivo (400 en títulos, 600 en botones). La fuente pixel `04B_30` solo en el logotipo y la consola (no tiene tildes).
- Esquinas cuadradas. Sin degradados, sombras ni filetes.

## Movimiento
- GSAP + ScrollTrigger (inserción y encendido), Lenis solo con ratón, three.js solo en la portada.
- El contenido es visible sin JavaScript. Con «reducir movimiento» o sin WebGL queda el cartucho en CSS.

## Código
- `front/assets/js/inicio.js` escribe el estado `RP.stage`; `cartucho.js` solo lo lee.
- `front/assets/vendor/`: three 0.188.0, GSAP 3.15.1, Lenis 1.3.32. `three.core.js` es `three.core.min.js` renombrado, porque así lo importa el módulo.
