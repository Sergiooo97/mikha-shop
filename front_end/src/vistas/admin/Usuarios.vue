<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../../api.js'
import { avisar } from '../../estado/avisos.js'
import { sesion } from '../../estado/sesion.js'
import { fecha } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

const usuarios = ref([])
const cargando = ref(true)
const editando = ref(null)
const form = reactive({ nombre: '', email: '', rol: 'ROLE_CAJERO', activo: true, password: '' })
const errores = ref({})
const error = ref('')
const guardando = ref(false)

onMounted(async () => {
  usuarios.value = await api('/admin/usuarios').catch((e) => (avisar(e.message, 'error'), []))
  cargando.value = false
})

function abrir(u = null) {
  editando.value = u || {}
  errores.value = {}
  error.value = ''
  Object.assign(form, {
    nombre: u?.nombre || '',
    email: u?.email || '',
    rol: u?.roles.includes('ROLE_ADMIN') ? 'ROLE_ADMIN' : 'ROLE_CAJERO',
    activo: u?.activo ?? true,
    password: '',
  })
}

async function guardar() {
  errores.value = {}
  error.value = ''
  guardando.value = true
  const datos = { nombre: form.nombre, email: form.email, roles: [form.rol], activo: form.activo, password: form.password }
  try {
    if (editando.value.id) {
      const u = await api(`/admin/usuarios/${editando.value.id}`, { metodo: 'PUT', datos })
      usuarios.value = usuarios.value.map((x) => (x.id === u.id ? u : x))
    } else {
      usuarios.value.push(await api('/admin/usuarios', { metodo: 'POST', datos }))
    }
    avisar('Usuario guardado.')
    editando.value = null
  } catch (e) {
    errores.value = e.campos || {}
    error.value = Object.keys(errores.value).length ? '' : e.message
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <div class="fila entre envuelve">
    <div>
      <span class="etiqueta">Equipo</span>
      <h1 class="raya">Usuarios</h1>
    </div>
    <button class="boton" type="button" @click="abrir()"><Icono nombre="mas" :tam="18" /> Nuevo usuario</button>
  </div>
  <p class="tenue intro">Los cajeros sólo entran al punto de venta y ven su propio corte. Los administradores ven todo.</p>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <div v-else class="tabla-envoltura">
      <table class="tabla">
        <thead>
          <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Último acceso</th><th>Estado</th></tr>
        </thead>
        <tbody>
          <tr v-for="u in usuarios" :key="u.id" class="clic" @click="abrir(u)">
            <td><strong>{{ u.nombre }}</strong><span v-if="u.id === sesion.usuario?.id" class="tenue"> (tú)</span></td>
            <td>{{ u.email }}</td>
            <td><span class="insignia" :class="u.roles.includes('ROLE_ADMIN') ? 'tinta' : 'violeta'">{{ u.roles.includes('ROLE_ADMIN') ? 'Administrador' : 'Cajero' }}</span></td>
            <td class="tenue num">{{ u.ultimoAcceso ? fecha(u.ultimoAcceso) : 'Nunca' }}</td>
            <td><span class="insignia" :class="u.activo ? 'exito' : ''">{{ u.activo ? 'Activo' : 'Desactivado' }}</span></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div v-if="editando" class="velo" @click.self="editando = null" @keydown.esc="editando = null">
    <form class="dialogo" role="dialog" aria-modal="true" aria-label="Usuario" novalidate @submit.prevent="guardar">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="editando = null"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">{{ editando.id ? 'Editar' : 'Nuevo' }}</span>
      <h2 class="raya">{{ editando.id ? editando.nombre : 'Nuevo usuario' }}</h2>

      <div class="columna" style="gap: 16px; margin-top: 16px">
        <label class="campo" :class="{ error: errores.nombre }">
          <span>Nombre</span>
          <input v-model="form.nombre" class="entrada" maxlength="120" />
          <small v-if="errores.nombre" class="mensaje-error">{{ errores.nombre }}</small>
        </label>
        <label class="campo" :class="{ error: errores.email }">
          <span>Correo</span>
          <input v-model="form.email" class="entrada" type="email" :disabled="!!editando.id" autocomplete="off" />
          <small v-if="errores.email" class="mensaje-error">{{ errores.email }}</small>
        </label>
        <div class="campo">
          <span>Rol</span>
          <div class="opciones">
            <label class="opcion"><input v-model="form.rol" type="radio" value="ROLE_CAJERO" /><strong>Cajero</strong><small>Sólo punto de venta</small></label>
            <label class="opcion"><input v-model="form.rol" type="radio" value="ROLE_ADMIN" /><strong>Administrador</strong><small>Caja y panel completo</small></label>
          </div>
        </div>
        <label class="campo" :class="{ error: errores.password }">
          <span>{{ editando.id ? 'Nueva contraseña (déjala vacía para no cambiarla)' : 'Contraseña' }}</span>
          <input v-model="form.password" class="entrada" type="password" autocomplete="new-password" />
          <small v-if="errores.password" class="mensaje-error">{{ errores.password }}</small>
          <small v-else class="ayuda">Mínimo 10 caracteres, con letras y números.</small>
        </label>
        <label class="casilla"><input v-model="form.activo" type="checkbox" /> Puede entrar</label>
      </div>

      <p v-if="error" class="alerta" role="alert">{{ error }}</p>

      <div class="fila" style="justify-content: flex-end; margin-top: 24px">
        <button class="boton suave" type="button" @click="editando = null">Cancelar</button>
        <button class="boton" type="submit" :disabled="guardando">{{ guardando ? 'Guardando…' : 'Guardar' }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
h1 {
  margin: 8px 0 8px;
}

h2 {
  margin: 6px 0 0;
  padding-right: 40px;
}

.intro {
  margin-bottom: 20px;
}

.alerta {
  margin: 16px 0 0;
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--peligro-50);
  color: var(--peligro);
  font-weight: 600;
}
</style>
