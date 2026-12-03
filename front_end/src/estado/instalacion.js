import { reactive } from 'vue'

/**
 * Instalación de la tienda como app (PWA).
 *
 * Chrome, Edge y Samsung Internet avisan con `beforeinstallprompt` que la app
 * se puede instalar; guardamos ese evento para lanzar el diálogo nativo con
 * nuestro propio botón. Safari en iPhone/iPad no tiene ese evento: ahí se
 * muestran los pasos (Compartir → Agregar a inicio).
 *
 * Este módulo se importa en main.js, antes de montar la app: el evento puede
 * llegar en cuanto carga la página y, si nadie lo escucha, se pierde.
 */
const CLAVE_DESCARTE = 'mikha.instalar.descartado'
const DIAS_SILENCIO = 3

const ua = navigator.userAgent
const esIos = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
// En iOS sólo Safari puede agregar a la pantalla de inicio.
const esSafariIos = esIos && /safari/i.test(ua) && !/crios|fxios|edgios/i.test(ua)

export const instalacion = reactive({
  /** Ya corre como app instalada. */
  instalada: matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
  /** Hay diálogo nativo listo (Chrome/Edge/Android). */
  disponible: false,
  /** iPhone/iPad en Safari: hay que explicar los pasos. */
  ios: esSafariIos,
  /** La hoja de invitación está abierta. */
  abierta: false,
})

let evento = null

window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault()
  evento = e
  instalacion.disponible = true
})

window.addEventListener('appinstalled', () => {
  evento = null
  instalacion.disponible = false
  instalacion.instalada = true
  instalacion.abierta = false
})

/** Se puede ofrecer instalar en este navegador. */
export const sePuedeInstalar = () => !instalacion.instalada && (instalacion.disponible || instalacion.ios)

function descartadaHace() {
  try {
    const t = Number(localStorage.getItem(CLAVE_DESCARTE) || 0)
    return t ? (Date.now() - t) / 86400000 : Infinity
  } catch {
    return Infinity
  }
}

/** Abre la invitación al entrar, salvo que la hayan cerrado hace poco. */
export function invitarSiCorresponde() {
  if (sePuedeInstalar() && descartadaHace() >= DIAS_SILENCIO) instalacion.abierta = true
}

export function abrirInvitacion() {
  if (sePuedeInstalar()) instalacion.abierta = true
}

export function descartar() {
  instalacion.abierta = false
  try {
    localStorage.setItem(CLAVE_DESCARTE, String(Date.now()))
  } catch {
    // Sin almacenamiento: la invitación volverá a salir en la próxima visita.
  }
}

/** Lanza el diálogo nativo. Devuelve true si la persona aceptó. */
export async function instalar() {
  if (!evento) return false
  evento.prompt()
  const { outcome } = await evento.userChoice
  evento = null
  instalacion.disponible = false
  if (outcome === 'accepted') {
    instalacion.abierta = false
    return true
  }
  descartar()
  return false
}

// Si el navegador avisa tarde (Chrome espera a que la página cargue), la
// invitación se abre en cuanto llega el aviso.
let pedirAlLlegar = false
export function invitarCuandoSePueda() {
  pedirAlLlegar = true
  invitarSiCorresponde()
}
window.addEventListener('beforeinstallprompt', () => pedirAlLlegar && invitarSiCorresponde())
