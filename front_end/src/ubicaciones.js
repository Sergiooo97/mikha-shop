/** Ubicaciones físicas de los productos (cajas «C-01», «C-02»...). Sólo para el panel. */

const comparar = new Intl.Collator('es', { numeric: true }).compare

/** Orden de recorrido: C-01, C-02 ... C-10; lo que no tiene ubicación, al final. */
export function porUbicacion(a, b) {
  if (!a.ubicacion !== !b.ubicacion) return a.ubicacion ? -1 : 1
  return comparar(a.ubicacion || '', b.ubicacion || '') || comparar(a.nombre, b.nombre)
}

/** [{ ubicacion, elementos }] en orden de recorrido. `ubicacion` null = sin ubicación. */
export function agruparPorUbicacion(lista) {
  const grupos = []
  for (const e of [...lista].sort(porUbicacion)) {
    const ubicacion = e.ubicacion || null
    if (!grupos.length || grupos.at(-1).ubicacion !== ubicacion) grupos.push({ ubicacion, elementos: [] })
    grupos.at(-1).elementos.push(e)
  }
  return grupos
}

/** Las ubicaciones distintas que ya se usan, ordenadas. */
export const ubicacionesUsadas = (productos) => [...new Set(productos.map((p) => p.ubicacion).filter(Boolean))].sort(comparar)
