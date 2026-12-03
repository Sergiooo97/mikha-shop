import { reactive } from 'vue'
import { api, cuandoSeCierreSesion } from '../api.js'

/** Personal con sesión abierta (cajero o admin). Los clientes no inician sesión. */
export const sesion = reactive({ usuario: null, cargada: false })

export const esAdmin = () => !!sesion.usuario?.roles.includes('ROLE_ADMIN')
export const esPersonal = () => esAdmin() || !!sesion.usuario?.roles.includes('ROLE_CAJERO')

export async function cargarSesion() {
  try {
    sesion.usuario = (await api('/sesion')).usuario
  } catch {
    sesion.usuario = null
  }
  sesion.cargada = true
}

export async function entrar(email, password) {
  sesion.usuario = (await api('/sesion/entrar', { metodo: 'POST', datos: { email, password } })).usuario
  sesion.cargada = true
}

export async function salir() {
  await api('/sesion/salir', { metodo: 'POST' }).catch(() => {})
  sesion.usuario = null
}

// La sesión caducó en el servidor (12 h sin uso, o un admin desactivó al usuario).
cuandoSeCierreSesion(() => {
  sesion.usuario = null
  if (location.pathname.startsWith('/pos') || location.pathname.startsWith('/admin')) {
    location.assign(`/acceso?volver=${encodeURIComponent(location.pathname)}`)
  }
})
