import { reactive } from 'vue'

/** Mensajes breves en la esquina: «Producto guardado», «Sin conexión»... */
export const avisos = reactive({ lista: [] })

let siguiente = 1

export function avisar(texto, tipo = 'ok') {
  const id = siguiente++
  avisos.lista.push({ id, texto, tipo })
  setTimeout(() => {
    avisos.lista = avisos.lista.filter((a) => a.id !== id)
  }, tipo === 'error' ? 6000 : 3500)
}

/**
 * Pregunta de sí o no con el diálogo de la marca (no el `confirm()` del
 * navegador, que bloquea la página y no se puede estilizar).
 */
export const pregunta = reactive({ visible: false, titulo: '', texto: '', aceptar: '', peligro: false, responder: null })

export function confirmar({ titulo, texto = '', aceptar = 'Sí, continuar', peligro = false }) {
  return new Promise((resolve) => {
    Object.assign(pregunta, { visible: true, titulo, texto, aceptar, peligro, responder: resolve })
  })
}
