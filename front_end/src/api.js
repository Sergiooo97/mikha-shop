/**
 * Llamadas a la API de Symfony. La sesión viaja en una cookie httponly del
 * mismo dominio (en desarrollo, Vite reenvía /api al backend).
 */
export class ErrorApi extends Error {
  constructor(mensaje, estado, campos = {}) {
    super(mensaje)
    this.estado = estado
    this.campos = campos
  }
}

let alPerderSesion = () => {}

/** El estado de sesión se entera cuando el servidor responde 401. */
export function cuandoSeCierreSesion(fn) {
  alPerderSesion = fn
}

export async function api(ruta, { metodo = 'GET', datos, archivo } = {}) {
  const opciones = { method: metodo, headers: { Accept: 'application/json' }, credentials: 'same-origin' }

  if (archivo) {
    opciones.body = archivo
  } else if (datos !== undefined) {
    opciones.headers['Content-Type'] = 'application/json'
    opciones.body = JSON.stringify(datos)
  }

  let respuesta
  try {
    respuesta = await fetch(`/api${ruta}`, opciones)
  } catch {
    throw new ErrorApi('Sin conexión. Revisa tu internet e intenta de nuevo.', 0)
  }

  if (respuesta.status === 204) return null

  const cuerpo = await respuesta.json().catch(() => null)
  if (!respuesta.ok) {
    if (respuesta.status === 401 && !ruta.startsWith('/sesion')) alPerderSesion()
    throw new ErrorApi(cuerpo?.error || 'Algo salió mal. Intenta de nuevo.', respuesta.status, cuerpo?.campos || {})
  }
  return cuerpo
}
