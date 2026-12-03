import { hoyISO } from './formato.js'

/**
 * Campañas de temporada: cada una se muestra sólo entre sus fechas (inclusive,
 * con la fecha del dispositivo) y después desaparece sola, sin subir nada.
 *
 * Para ver una fuera de sus fechas: `?campana=<clave>` en la dirección.
 */
const CAMPANAS = {
  navidad: { desde: '2026-11-01', hasta: '2027-01-06' },
}

export function campanaActiva(clave) {
  if (new URLSearchParams(location.search).get('campana') === clave) return true
  const c = CAMPANAS[clave]
  const hoy = hoyISO()
  return !!c && c.desde <= hoy && hoy <= c.hasta
}
