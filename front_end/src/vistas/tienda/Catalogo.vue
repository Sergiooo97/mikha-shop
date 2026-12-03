<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import TarjetaProducto from './TarjetaProducto.vue'

const route = useRoute()
const router = useRouter()

const ORDENES = {
  relevancia: 'Recomendados',
  vendidos: 'Más vendidos',
  descuento: 'Mayor descuento',
  calificacion: 'Mejor calificados',
  menor: 'Precio: menor a mayor',
  mayor: 'Precio: mayor a menor',
  nuevos: 'Novedades',
}

const productos = ref([])
const categorias = ref([])
const total = ref(0)
const pagina = ref(0)
const paginas = ref(1)
const cargando = ref(false)
const error = ref('')
const centinela = ref(null)

const categoriaActual = computed(() => categorias.value.find((c) => c.slug === route.params.categoria))
const busqueda = computed(() => route.query.q || '')
const orden = computed(() => (ORDENES[route.query.orden] ? route.query.orden : 'relevancia'))
const hayMas = computed(() => pagina.value < paginas.value)

const titulo = computed(() => {
  if (busqueda.value) return `Resultados para «${busqueda.value}»`
  return categoriaActual.value?.nombre || 'Todo el catálogo'
})

const formato = new Intl.NumberFormat('es-MX')

// Cada cambio de filtro reinicia la lista; si llega una respuesta vieja, se descarta.
let consulta = 0

async function cargarPagina() {
  if (cargando.value || !hayMas.value) return
  cargando.value = true
  error.value = ''
  const mia = consulta
  const params = new URLSearchParams({ orden: orden.value, pagina: String(pagina.value + 1) })
  if (route.params.categoria) params.set('categoria', route.params.categoria)
  if (busqueda.value) params.set('q', busqueda.value)
  try {
    const r = await api(`/tienda/productos?${params}`)
    if (mia !== consulta) return
    productos.value.push(...r.productos)
    total.value = r.total
    pagina.value = r.pagina
    paginas.value = r.paginas
  } catch (e) {
    if (mia === consulta) error.value = e.message
  } finally {
    if (mia === consulta) cargando.value = false
  }
}

function reiniciar() {
  consulta++
  productos.value = []
  pagina.value = 0
  paginas.value = 1
  total.value = 0
  cargando.value = false
  cargarPagina()
}

watch(() => [route.params.categoria, route.query.q, route.query.orden], reiniciar, { immediate: true })

function ordenar(valor) {
  router.replace({ query: { ...route.query, orden: valor === 'relevancia' ? undefined : valor } })
}

// Al acercarse al final de la lista se pide la siguiente página.
let observador
onMounted(async () => {
  observador = new IntersectionObserver((entradas) => entradas[0].isIntersecting && cargarPagina(), { rootMargin: '600px' })
  if (centinela.value) observador.observe(centinela.value)
  categorias.value = await api('/tienda/categorias').catch(() => [])
})
onBeforeUnmount(() => observador?.disconnect())
</script>

<template>
  <section class="contenedor catalogo">
    <span class="etiqueta">Catálogo</span>
    <h1 class="raya">{{ titulo }}</h1>

    <div class="chips-envoltura">
      <div class="fila chips">
        <RouterLink :to="{ name: 'catalogo', query: route.query.orden ? { orden: route.query.orden } : {} }" class="chip" :class="{ activo: !route.params.categoria }">Todo</RouterLink>
        <RouterLink
          v-for="c in categorias"
          :key="c.id"
          :to="{ name: 'catalogo', params: { categoria: c.slug }, query: route.query.orden ? { orden: route.query.orden } : {} }"
          class="chip"
          :class="{ activo: route.params.categoria === c.slug }"
        >
          {{ c.nombre }}
        </RouterLink>
      </div>
    </div>

    <div class="fila entre envuelve controles">
      <p class="tenue cuenta">
        <template v-if="total">{{ formato.format(total) }} {{ total === 1 ? 'producto' : 'productos' }}</template>
      </p>
      <label class="fila orden">
        <span class="tenue">Ordenar</span>
        <select class="entrada pildora" :value="orden" @change="ordenar($event.target.value)">
          <option v-for="(nombre, clave) in ORDENES" :key="clave" :value="clave">{{ nombre }}</option>
        </select>
      </label>
    </div>

    <div v-if="!cargando && !productos.length && !error" class="vacio">
      <p>No encontramos productos{{ busqueda ? ' con esa búsqueda' : ' en esta categoría' }}.</p>
      <RouterLink :to="{ name: 'catalogo' }" class="boton suave">Ver todo el catálogo</RouterLink>
    </div>

    <div class="rejilla-productos">
      <TarjetaProducto v-for="p in productos" :key="p.id" :producto="p" />
    </div>

    <div ref="centinela" class="fin">
      <span v-if="cargando" class="cargando" />
      <template v-else-if="error">
        <p class="tenue">{{ error }}</p>
        <button class="boton suave" type="button" @click="cargarPagina">Reintentar</button>
      </template>
      <button v-else-if="hayMas" class="boton suave" type="button" @click="cargarPagina">Ver más productos</button>
      <p v-else-if="productos.length > 24" class="tenue">Ya viste los {{ formato.format(total) }} productos.</p>
    </div>
  </section>
</template>

<style scoped>
.catalogo {
  padding-top: 40px;
}

.catalogo h1 {
  margin-top: 8px;
}

.chips-envoltura {
  margin: 24px 0 4px;
  overflow-x: auto;
  scrollbar-width: none;
}

.chips {
  gap: 8px;
  padding-bottom: 4px;
}

.controles {
  margin: 12px 0 16px;
}

.orden select {
  width: auto;
  min-height: 40px;
}

.orden span {
  white-space: nowrap;
  font-size: 0.9rem;
}

.cuenta {
  margin: 0;
  font-size: 0.9rem;
}

.rejilla-productos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.fin {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  min-height: 80px;
  padding: 28px 0 0;
}

@media (max-width: 720px) {
  .catalogo {
    padding-top: 16px;
  }

  .catalogo > .etiqueta {
    display: none;
  }

  .catalogo h1 {
    margin: 0;
    font-size: 1.7rem;
  }

  .chips-envoltura {
    margin: 16px -16px 0;
    padding: 0 16px;
  }

  .chip {
    min-height: 36px;
    padding: 0 14px;
    font-size: 0.85rem;
  }

  .controles {
    flex-wrap: nowrap;
    margin: 10px 0 12px;
  }

  .orden span {
    display: none;
  }

  .orden select {
    min-height: 36px;
    font-size: 0.85rem;
  }
}

@media (max-width: 520px) {
  .rejilla-productos {
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
}
</style>
