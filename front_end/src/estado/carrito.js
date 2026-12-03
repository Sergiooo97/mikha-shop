import { computed, reactive, watch } from 'vue'
import { api } from '../api.js'
import { destinoCarrito, rebotar, volar } from '../vueloAlCarrito.js'
import { avisar } from './avisos.js'

const CLAVE = 'mikha.carrito'

function leer() {
  try {
    const guardado = JSON.parse(localStorage.getItem(CLAVE) || '[]')
    return Array.isArray(guardado) ? guardado : []
  } catch {
    return []
  }
}

/**
 * Carrito de la tienda en línea, guardado en el navegador. Precios y
 * existencias son orientativos: el servidor los vuelve a calcular al pedir.
 */
export const carrito = reactive({ articulos: leer(), abierto: false })

watch(
  () => carrito.articulos,
  (articulos) => {
    try {
      localStorage.setItem(CLAVE, JSON.stringify(articulos))
    } catch {
      // Navegación privada o almacenamiento lleno: el carrito vive sólo en esta pestaña.
    }
  },
  { deep: true },
)

export const piezas = computed(() => carrito.articulos.reduce((n, a) => n + a.cantidad, 0))
export const subtotal = computed(() => carrito.articulos.reduce((n, a) => n + a.precio * a.cantidad, 0))

/** Lo que una pieza bajó por oferta (precio anterior − precio); 0 si no está rebajada. */
export const rebajaPorPieza = (a) => Math.max(0, (a.precioAnterior || 0) - a.precio)

/** Un solo producto con envío gratis lo hace gratis para todo el pedido (es un viaje). */
export const conEnvioGratis = computed(() => carrito.articulos.some((a) => a.envioGratis))

/** Cuánto se ahorra el pedido por las ofertas: es sólo informativo, el subtotal ya trae los precios rebajados. */
export const ahorro = computed(() => carrito.articulos.reduce((n, a) => n + rebajaPorPieza(a) * a.cantidad, 0))

/**
 * Suma el producto al carrito. Con `desde` (la foto que se tocó) una copia
 * vuela hasta el botón del carrito y la pieza se cuenta al llegar: el carrito
 * no se abre, el contador sube y el botón da un salto.
 */
export function agregar(producto, cantidad = 1, { desde = null } = {}) {
  const existente = carrito.articulos.find((a) => a.productoId === producto.id)
  if (existente && existente.cantidad >= producto.disponible) {
    avisar(`Ya tienes en el carrito las ${producto.disponible} piezas disponibles.`, 'error')
    return
  }
  const destino = destinoCarrito()
  volar(desde, destino).then(() => {
    sumar(producto, cantidad)
    rebotar(destino)
  })
}

function sumar(producto, cantidad) {
  const existente = carrito.articulos.find((a) => a.productoId === producto.id)
  const tope = producto.disponible
  if (existente) {
    existente.cantidad = Math.min(existente.cantidad + cantidad, tope)
    existente.disponible = tope
    existente.precio = producto.precio
    existente.precioAnterior = producto.precioAnterior ?? null
    existente.envioGratis = !!producto.envioGratis
  } else {
    carrito.articulos.push({
      productoId: producto.id,
      slug: producto.slug,
      nombre: producto.nombre,
      precio: producto.precio,
      precioAnterior: producto.precioAnterior ?? null,
      envioGratis: !!producto.envioGratis,
      imagen: producto.imagen,
      color: producto.categoria?.color || 'coral',
      disponible: tope,
      cantidad: Math.min(cantidad, tope),
    })
  }
}

export function cambiarCantidad(productoId, cantidad) {
  const articulo = carrito.articulos.find((a) => a.productoId === productoId)
  if (!articulo) return
  if (cantidad < 1) return quitar(productoId)
  articulo.cantidad = Math.min(cantidad, articulo.disponible)
}

export function quitar(productoId) {
  carrito.articulos = carrito.articulos.filter((a) => a.productoId !== productoId)
}

export function vaciar() {
  carrito.articulos = []
}

/** Pide al servidor precio y existencias de lo que hay en el carrito (no el catálogo entero). */
export function ponerAlDia() {
  const ids = carrito.articulos.map((a) => a.productoId).join(',')
  if (!ids) return Promise.resolve()
  return api(`/tienda/productos?ids=${ids}`)
    .then((r) => actualizarCon(r.productos))
    .catch(() => {})
}

/**
 * Pone al día precio y existencias con el catálogo actual; quita lo que ya no
 * se vende. El slug también debe coincidir: al pasar entre la base y el
 * catálogo de demostración, el mismo id puede ser otro producto.
 */
export function actualizarCon(catalogo) {
  const porId = new Map(catalogo.map((p) => [p.id, p]))
  carrito.articulos = carrito.articulos
    .filter((a) => porId.get(a.productoId)?.disponible > 0 && porId.get(a.productoId).slug === a.slug)
    .map((a) => {
      const p = porId.get(a.productoId)
      return {
        ...a,
        nombre: p.nombre,
        precio: p.precio,
        precioAnterior: p.precioAnterior ?? null,
        envioGratis: !!p.envioGratis,
        imagen: p.imagen,
        disponible: p.disponible,
        cantidad: Math.min(a.cantidad, p.disponible),
      }
    })
}
