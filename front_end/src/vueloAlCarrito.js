/**
 * La foto de un producto «vuela» en arco hasta el botón del carrito que esté a
 * la vista (encabezado en escritorio, barra inferior en el celular). Los
 * destinos se marcan con `data-destino-carrito`.
 */

const DURACION = 700

const reducirMovimiento = () => matchMedia('(prefers-reduced-motion: reduce)').matches

/** El botón del carrito visible ahora mismo, o null. */
export function destinoCarrito() {
  return [...document.querySelectorAll('[data-destino-carrito]')].find((el) => el.getClientRects().length > 0) ?? null
}

/** Pequeño salto del botón al recibir el producto. */
export function rebotar(destino) {
  if (!destino || reducirMovimiento()) return
  destino.animate(
    [{ transform: 'scale(1)' }, { transform: 'scale(1.28)' }, { transform: 'scale(0.94)' }, { transform: 'scale(1)' }],
    { duration: 420, easing: 'ease-out' },
  )
}

/**
 * Anima una copia de `desde` hasta `destino`. Se resuelve al llegar (o de
 * inmediato si no hay animación posible).
 */
export function volar(desde, destino) {
  if (!desde || !destino || reducirMovimiento()) return Promise.resolve()

  const a = desde.getBoundingClientRect()
  const b = destino.getBoundingClientRect()
  const tam = Math.max(48, Math.min(a.width, a.height, 110))
  const x0 = a.left + a.width / 2 - tam / 2
  const y0 = a.top + a.height / 2 - tam / 2
  const dx = b.left + b.width / 2 - (x0 + tam / 2)
  const dy = b.top + b.height / 2 - (y0 + tam / 2)

  // Dos capas: la de afuera avanza en horizontal a ritmo parejo y la de
  // adentro sube y luego cae; juntas dibujan el arco.
  const horizontal = document.createElement('div')
  Object.assign(horizontal.style, {
    position: 'fixed',
    left: `${x0}px`,
    top: `${y0}px`,
    width: `${tam}px`,
    height: `${tam}px`,
    zIndex: '200',
    pointerEvents: 'none',
  })

  const ficha = document.createElement('div')
  const foto = desde.querySelector('img')
  Object.assign(ficha.style, {
    width: '100%',
    height: '100%',
    borderRadius: '50%',
    overflow: 'hidden',
    background: 'var(--lavanda-100)',
    border: '3px solid #fff',
    boxShadow: '0 10px 24px -8px rgb(62 43 109 / 45%)',
  })
  // Las fotos cargan diferido: si aún no termina, sirve su dirección.
  const src = foto?.currentSrc || foto?.src
  if (src) {
    const img = document.createElement('img')
    img.src = src
    img.alt = ''
    Object.assign(img.style, { width: '100%', height: '100%', objectFit: 'cover' })
    ficha.append(img)
  } else {
    // Sin foto: una burbuja con el color de la sección.
    ficha.style.background = 'var(--gradiente-promo)'
  }

  horizontal.append(ficha)
  document.body.append(horizontal)

  const arco = Math.min(140, Math.max(60, Math.abs(dy) * 0.35))
  horizontal.animate([{ transform: 'translateX(0)' }, { transform: `translateX(${dx}px)` }], { duration: DURACION, easing: 'linear' })
  const caida = ficha.animate(
    [
      // Sube frenando y cae acelerando.
      { transform: 'translateY(0) scale(1)', opacity: 1, easing: 'ease-out' },
      { transform: `translateY(${-arco}px) scale(0.75)`, opacity: 1, offset: 0.35, easing: 'ease-in' },
      { transform: `translateY(${dy}px) scale(0.2)`, opacity: 0.7 },
    ],
    { duration: DURACION },
  )

  // Con la pestaña en segundo plano el navegador detiene las animaciones: la
  // pieza se cuenta igual poco después de lo que dura el vuelo.
  const respaldo = new Promise((listo) => setTimeout(listo, DURACION + 400))
  return Promise.race([caida.finished.catch(() => {}), respaldo]).finally(() => horizontal.remove())
}
