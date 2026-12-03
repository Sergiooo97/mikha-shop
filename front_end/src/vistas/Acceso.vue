<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { cargarSesion, entrar, esAdmin, sesion } from '../estado/sesion.js'
import Mancha from '../componentes/Mancha.vue'

const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const error = ref('')
const enviando = ref(false)

// Sólo rutas internas: un enlace con ?volver=https://otra-web no debe sacar de la tienda.
function destino() {
  const volver = String(route.query.volver || '')
  if (volver.startsWith('/') && !volver.startsWith('//')) return volver
  return esAdmin() ? '/admin' : '/pos'
}

onMounted(async () => {
  await cargarSesion()
  if (sesion.usuario) router.replace(destino())
})

async function enviar() {
  error.value = ''
  enviando.value = true
  try {
    await entrar(email.value, password.value)
    router.replace(destino())
  } catch (e) {
    error.value = e.message
    password.value = ''
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <main class="acceso">
    <Mancha color="cielo" :forma="1" class="mancha-a" />
    <Mancha color="violeta" :forma="2" class="mancha-b" />

    <form class="tarjeta hoja" @submit.prevent="enviar">
      <img src="/brand/logo.png" alt="Mikha Store" class="logo" width="640" height="349" />
      <span class="etiqueta centro">Acceso del personal</span>
      <p class="tenue centro">Punto de venta y panel de la tienda</p>

      <label class="campo">
        <span>Correo</span>
        <input v-model="email" class="entrada" type="email" autocomplete="username" required autofocus />
      </label>
      <label class="campo">
        <span>Contraseña</span>
        <input v-model="password" class="entrada" type="password" autocomplete="current-password" required />
      </label>

      <p v-if="error" class="alerta" role="alert">{{ error }}</p>

      <button class="boton grande ancho" type="submit" :disabled="enviando">{{ enviando ? 'Entrando…' : 'Entrar' }}</button>
      <RouterLink to="/" class="volver">← Volver a la tienda</RouterLink>
    </form>
  </main>
</template>

<style scoped>
.acceso {
  position: relative;
  display: grid;
  place-items: center;
  min-height: 100dvh;
  padding: 24px 16px;
  overflow: hidden;
}

.mancha-a {
  top: -80px;
  left: -100px;
  width: 340px;
}

.mancha-b {
  right: -120px;
  top: -60px;
  width: 360px;
  transform: rotate(150deg);
}

.hoja {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  gap: 16px;
  width: min(420px, 100%);
  padding: 40px 32px 28px;
  border-radius: var(--radio-xl);
}

.logo {
  width: 190px;
  height: auto;
  margin: 0 auto 4px;
}

.etiqueta,
.hoja > p.tenue {
  align-self: center;
  margin: 0;
}

.alerta {
  margin: 0;
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--peligro-50);
  color: var(--peligro);
  font-weight: 600;
}

.volver {
  align-self: center;
  font-size: 0.9rem;
  color: var(--texto-tenue);
}
</style>
