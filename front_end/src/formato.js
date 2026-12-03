// Los importes viajan en centavos (enteros); sólo se convierten al mostrarlos.
const moneda = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' })

export const dinero = (centavos) => moneda.format((centavos || 0) / 100)

const monedaEntera = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 })

/** Para letreros: 1000 → «$10». Si trae centavos se escribe completo. */
export const dineroCorto = (centavos) => (centavos % 100 ? dinero(centavos) : monedaEntera.format(centavos / 100))

/** «129.50» o «129,5» (lo que se teclea) a centavos. NaN si no es un número. */
export function aCentavos(texto) {
  if (texto === '' || texto === null || texto === undefined) return NaN
  const n = Number(String(texto).replace(',', '.').replace(/[$\s]/g, ''))
  return Number.isFinite(n) ? Math.round(n * 100) : NaN
}

/** Centavos a lo que se muestra en un campo editable: 12950 → «129.50». */
export const aPesos = (centavos) => (centavos === null || centavos === undefined ? '' : (centavos / 100).toFixed(2))

const fechaHora = new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
const hora = new Intl.DateTimeFormat('es-MX', { timeStyle: 'short' })
const dia = new Intl.DateTimeFormat('es-MX', { weekday: 'short', day: 'numeric' })

export const fecha = (iso) => fechaHora.format(new Date(iso))
export const soloHora = (iso) => hora.format(new Date(iso))
export const diaCorto = (ymd) => dia.format(new Date(`${ymd}T12:00:00`))

/** Fecha local de hoy en formato YYYY-MM-DD (la que espera el corte de caja). */
export function hoyISO() {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export const ESTADOS = {
  pendiente: 'Pendiente',
  confirmado: 'Confirmado',
  enviado: 'Enviado',
  entregado: 'Entregado',
  completado: 'Completado',
  cancelado: 'Cancelado',
}

export const METODOS = { efectivo: 'Efectivo', tarjeta: 'Tarjeta', transferencia: 'Transferencia' }

const unDecimal = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 1 })

/** 21730 → «21.7 mil vendidos». (El formato compacto de es-MX escribe «21.7 k».) */
export const vendidos = (n) => (n >= 1000 ? `${unDecimal.format(n / 1000)} mil vendidos` : `${n} vendidos`)

/** Quita productos con la misma foto (variantes) para que un carrusel no se vea repetido. */
export const sinRepetirFoto = (lista) => {
  const vistas = new Set()
  return lista.filter((p) => !p.imagen || (!vistas.has(p.imagen) && vistas.add(p.imagen)))
}

/** Porcentaje de descuento entero frente al precio anterior; 0 si no hay oferta. */
export const descuento = (p) => (p.precioAnterior ? Math.round((1 - p.precio / p.precioAnterior) * 100) : 0)
