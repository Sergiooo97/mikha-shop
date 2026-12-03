import { reactive } from 'vue'
import { api } from '../api.js'

/**
 * Configuración pública de la tienda (localidades de envío, WhatsApp, modo).
 * La comparten la tienda, la caja y el panel.
 *
 * Se guarda en el navegador unas horas: al volver, la página abre con la
 * guardada sin pedirla de nuevo. Al pagar se pide fresca (refrescarConfig),
 * para que el precio del envío sea el vigente.
 *
 * `modo: 'demo'` = catálogo de demostración en JSON: las ventas se simulan.
 */
export const tienda = reactive({ config: null, actualizada: 0 })

const CLAVE = 'mikha.config'
const VIGENCIA = 6 * 60 * 60 * 1000

let pendiente = null

function leerGuardada() {
  try {
    const g = JSON.parse(localStorage.getItem(CLAVE) || 'null')
    return g?.datos && Date.now() - g.guardada < VIGENCIA ? g : null
  } catch {
    return null
  }
}

function pedir() {
  return api('/tienda/config').then((c) => {
    tienda.config = c
    tienda.actualizada = Date.now()
    try {
      localStorage.setItem(CLAVE, JSON.stringify({ guardada: tienda.actualizada, datos: c }))
    } catch {
      // Navegación privada o almacenamiento lleno: se pedirá en cada visita.
    }
    return c
  })
}

export function cargarConfig() {
  if (!pendiente) {
    const guardada = leerGuardada()
    if (guardada) {
      tienda.config = guardada.datos
      tienda.actualizada = guardada.guardada
      pendiente = Promise.resolve(guardada.datos)
    } else {
      pendiente = pedir().catch(() => {
        pendiente = null
        return null
      })
    }
  }
  return pendiente
}

/**
 * La pide al servidor si la que hay tiene más de `antiguedad` ms. Si falla,
 * se queda la que había.
 */
export function refrescarConfig(antiguedad = 60 * 1000) {
  if (tienda.config && Date.now() - tienda.actualizada < antiguedad) return Promise.resolve(tienda.config)
  pendiente = pedir().catch(() => {
    if (!tienda.config) pendiente = null
    return tienda.config
  })
  return pendiente
}

/** Tras cambiar localidades en el panel: la próxima visita la pide de nuevo. */
export function olvidarConfig() {
  try {
    localStorage.removeItem(CLAVE)
  } catch {
    // Sin almacenamiento no hay nada que olvidar.
  }
  pendiente = null
}

export const esDemo = () => tienda.config?.modo === 'demo'

/** Precio de la sección «Todo a $X» en centavos; null si está apagada o aún no carga. */
export const precioUnico = () => tienda.config?.precioUnico ?? null

export const esPrecioUnico = (producto) => precioUnico() !== null && producto.precio === precioUnico()
