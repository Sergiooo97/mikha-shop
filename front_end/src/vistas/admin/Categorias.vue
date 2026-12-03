<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { cargarConfig, esDemo } from '../../estado/tienda.js'
import Icono from '../../componentes/Icono.vue'

// La clave es la que guarda la base de datos (nombres de la paleta anterior);
// el nombre y la muestra, los de la paleta actual.
const COLORES = [
  { clave: 'coral', nombre: 'Cielo', muestra: 'var(--cielo)' },
  { clave: 'morado', nombre: 'Violeta', muestra: 'var(--violeta)' },
  { clave: 'crema', nombre: 'Rosa', muestra: 'var(--rosa-200)' },
  { clave: 'ciruela', nombre: 'Morado oscuro', muestra: 'var(--tinta)' },
]

const categorias = ref([])
const cargando = ref(true)
const nueva = reactive({ nombre: '', color: 'coral' })
const errorNueva = ref('')

onMounted(async () => {
  ;[categorias.value] = await Promise.all([api('/admin/categorias').catch((e) => (avisar(e.message, 'error'), [])), cargarConfig()])
  cargando.value = false
})

async function crear() {
  errorNueva.value = ''
  try {
    const c = await api('/admin/categorias', { metodo: 'POST', datos: { ...nueva, orden: categorias.value.length } })
    categorias.value.push(c)
    nueva.nombre = ''
    avisar('Categoría creada.')
  } catch (e) {
    errorNueva.value = e.campos?.nombre || e.message
  }
}

async function guardar(c) {
  try {
    Object.assign(c, await api(`/admin/categorias/${c.id}`, { metodo: 'PUT', datos: c }))
    avisar('Categoría guardada.')
  } catch (e) {
    avisar(e.campos?.nombre || e.message, 'error')
  }
}

async function mover(i, delta) {
  const lista = categorias.value
  const j = i + delta
  if (j < 0 || j >= lista.length) return
  ;[lista[i], lista[j]] = [lista[j], lista[i]]
  await Promise.all(lista.map((c, orden) => (c.orden !== orden ? api(`/admin/categorias/${c.id}`, { metodo: 'PUT', datos: { ...c, orden } }).then(() => (c.orden = orden)) : null)))
}

async function borrar(c) {
  const ok = await confirmar({ titulo: `¿Borrar «${c.nombre}»?`, texto: 'Sus productos no se borran: quedan sin categoría.', aceptar: 'Borrar', peligro: true })
  if (!ok) return
  await api(`/admin/categorias/${c.id}`, { metodo: 'DELETE' })
  categorias.value = categorias.value.filter((x) => x.id !== c.id)
  avisar('Categoría borrada.')
}
</script>

<template>
  <span class="etiqueta">Catálogo</span>
  <h1 class="raya">Categorías</h1>
  <p class="tenue intro">El orden es el del menú de la tienda y el de las pestañas de la caja. El color pinta su tarjeta en la portada.</p>

  <form v-if="!esDemo()" class="tarjeta relleno fila envuelve nueva" @submit.prevent="crear">
    <label class="campo crece" :class="{ error: errorNueva }">
      <span>Nueva categoría</span>
      <input v-model="nueva.nombre" class="entrada" maxlength="80" placeholder="Ej. Temporada navideña" required />
      <small v-if="errorNueva" class="mensaje-error">{{ errorNueva }}</small>
    </label>
    <div class="campo">
      <span>Color</span>
      <div class="colores" role="radiogroup" aria-label="Color">
        <button
          v-for="col in COLORES"
          :key="col.clave"
          type="button"
          role="radio"
          :aria-checked="nueva.color === col.clave"
          :aria-label="col.nombre"
          :title="col.nombre"
          class="color"
          :class="{ activo: nueva.color === col.clave }"
          :style="{ background: col.muestra }"
          @click="nueva.color = col.clave"
        />
      </div>
    </div>
    <button class="boton" type="submit" style="align-self: flex-end"><Icono nombre="mas" :tam="18" /> Agregar</button>
  </form>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <p v-else-if="!categorias.length" class="vacio">Aún no hay categorías.</p>
    <fieldset v-else-if="esDemo()" class="solo-lectura" disabled>
      <ul class="lista">
        <li v-for="c in categorias" :key="c.id">
          <span class="muestra" :style="{ background: COLORES.find((x) => x.clave === c.color)?.muestra }" />
          <strong class="crece">{{ c.nombre }}</strong>
        </li>
      </ul>
    </fieldset>
    <ul v-else class="lista">
      <li v-for="(c, i) in categorias" :key="c.id">
        <div class="orden">
          <button class="boton fantasma icono chico" type="button" :disabled="i === 0" aria-label="Subir" @click="mover(i, -1)">↑</button>
          <button class="boton fantasma icono chico" type="button" :disabled="i === categorias.length - 1" aria-label="Bajar" @click="mover(i, 1)">↓</button>
        </div>
        <input v-model="c.nombre" class="entrada crece" maxlength="80" :aria-label="`Nombre de ${c.nombre}`" @change="guardar(c)" />
        <div class="colores">
          <button
            v-for="col in COLORES"
            :key="col.clave"
            type="button"
            :aria-label="`${c.nombre}: ${col.nombre}`"
            :title="col.nombre"
            class="color"
            :class="{ activo: c.color === col.clave }"
            :style="{ background: col.muestra }"
            @click="c.color = col.clave; guardar(c)"
          />
        </div>
        <label class="casilla"><input v-model="c.activa" type="checkbox" @change="guardar(c)" /> Visible</label>
        <button class="boton fantasma icono chico" type="button" :aria-label="`Borrar ${c.nombre}`" @click="borrar(c)"><Icono nombre="basura" :tam="18" /></button>
      </li>
    </ul>
  </div>
</template>

<style scoped>
h1 {
  margin: 8px 0 8px;
}

.intro {
  margin-bottom: 20px;
  max-width: 640px;
}

.nueva {
  margin-bottom: 20px;
  align-items: flex-start;
}

.colores {
  display: flex;
  gap: 6px;
  align-items: center;
  min-height: 46px;
}

.color {
  width: 30px;
  height: 30px;
  border: 3px solid #fff;
  border-radius: 10px;
  box-shadow: 0 0 0 1px var(--borde);
  cursor: pointer;
}

.color.activo {
  box-shadow: 0 0 0 3px var(--tinta);
}

.lista {
  margin: 0;
  padding: 8px 16px;
  list-style: none;
}

.lista li {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  padding: 10px 0;
  border-bottom: 1px solid var(--lavanda-100);
}

.lista li:last-child {
  border-bottom: 0;
}

.lista .entrada {
  min-height: 40px;
  min-width: 180px;
}

.solo-lectura {
  margin: 0;
  padding: 0;
  border: 0;
}

.muestra {
  width: 22px;
  height: 22px;
  border-radius: 8px;
}

.orden {
  display: flex;
  gap: 2px;
}
</style>
