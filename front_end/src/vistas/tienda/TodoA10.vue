<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { cargarConfig, precioUnico, tienda } from '../../estado/tienda.js'
import { dineroCorto } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import Mancha from '../../componentes/Mancha.vue'
import SelloPrecio from '../../componentes/SelloPrecio.vue'
import TarjetaProducto from './TarjetaProducto.vue'

/** La sección «Todo a $X»: sólo los productos con el precio único de la tienda. */
const route = useRoute()
const router = useRouter()

// Ordenar por precio no tiene caso: todo cuesta lo mismo.
const ORDENES = {
  relevancia: 'Recomendados',
  vendidos: 'Más vendidos',
  descuento: 'Mayor rebaja',
  calificacion: 'Mejor calificados',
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

const precio = computed(precioUnico)
const corto = computed(() => (precio.value === null ? '' : dineroCorto(precio.value)))
const categoria = computed(() => route.query.categoria || '')
const orden = computed(() => (ORDENES[route.query.orden] ? route.query.orden : 'relevancia'))
const hayMas = computed(() => pagina.value < paginas.value)
// Las cuentas por categoría siempre cubren toda la sección, haya filtro o no.
const totalSeccion = computed(() => categorias.value.reduce((s, c) => s + c.total, 0))

// Cada cambio de filtro reinicia la lista; si llega una respuesta vieja, se descarta.
let consulta = 0

async function cargarPagina() {
  if (precio.value === null || cargando.value || !hayMas.value) return
  cargando.value = true
  error.value = ''
  const mia = consulta
  const params = new URLSearchParams({ precio: String(precio.value), orden: orden.value, pagina: String(pagina.value + 1) })
  if (categoria.value) params.set('categoria', categoria.value)
  try {
    const r = await api(`/tienda/productos?${params}`)
    if (mia !== consulta) return
    productos.value.push(...r.productos)
    total.value = r.total
    pagina.value = r.pagina
    paginas.value = r.paginas
    categorias.value = r.categorias || []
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

watch(() => [precio.value, route.query.categoria, route.query.orden], reiniciar)

const filtro = (slug) => ({
  name: 'todo-a-10',
  query: { ...(slug ? { categoria: slug } : {}), ...(route.query.orden ? { orden: route.query.orden } : {}) },
})

function ordenar(valor) {
  router.replace({ query: { ...route.query, orden: valor === 'relevancia' ? undefined : valor } })
}

// Al acercarse al final de la lista se pide la siguiente página.
let observador
onMounted(async () => {
  observador = new IntersectionObserver((entradas) => entradas[0].isIntersecting && cargarPagina(), { rootMargin: '600px' })
  if (centinela.value) observador.observe(centinela.value)
  // Si la configuración llega ahora, el watch de `precio` ya arrancó la carga.
  await cargarConfig()
  if (!productos.value.length && !cargando.value) reiniciar()
})
onBeforeUnmount(() => observador?.disconnect())
</script>

<template>
  <section class="contenedor todo-a">
    <header v-if="precio !== null" class="portada-diez">
      <Mancha color="rosa-claro" :forma="3" class="mancha-diez-a" />
      <Mancha color="violeta-claro" :forma="2" class="mancha-diez-b" />
      <SelloPrecio :precio="precio" :tam="150" class="sello-portada" />
      <div class="titulos">
        <span class="etiqueta"><Icono nombre="destello" :tam="14" /> Sección especial</span>
        <h1>Todo a <span class="precio-grande">{{ corto }}</span></h1>
        <p>
          Todo lo de aquí cuesta {{ corto }}. Lo que ves con otro precio tachado es lo que costaba antes:
          bajó a {{ corto }} sólo por estar en esta sección.
        </p>
        <p v-if="totalSeccion" class="cuenta-seccion">
          <strong class="num">{{ totalSeccion }}</strong> productos esperándote
        </p>
      </div>
    </header>

    <template v-if="precio !== null">
      <div class="chips-envoltura">
        <div class="fila chips">
          <RouterLink :to="filtro('')" class="chip" :class="{ activo: !categoria }">
            Todo <span v-if="totalSeccion" class="conteo num">{{ totalSeccion }}</span>
          </RouterLink>
          <RouterLink v-for="c in categorias" :key="c.slug" :to="filtro(c.slug)" class="chip" :class="{ activo: categoria === c.slug }">
            {{ c.nombre }} <span class="conteo num">{{ c.total }}</span>
          </RouterLink>
        </div>
      </div>

      <div class="fila entre controles">
        <p class="tenue cuenta">
          <template v-if="total">{{ total }} {{ total === 1 ? 'producto' : 'productos' }} a {{ corto }}</template>
        </p>
        <label class="fila orden">
          <span class="tenue">Ordenar</span>
          <select class="entrada pildora" :value="orden" @change="ordenar($event.target.value)">
            <option v-for="(nombre, clave) in ORDENES" :key="clave" :value="clave">{{ nombre }}</option>
          </select>
        </label>
      </div>

      <div v-if="!cargando && !productos.length && !error" class="vacio">
        <p>Por ahora no hay productos a {{ corto }}{{ categoria ? ' en esta categoría' : '' }}.</p>
        <RouterLink v-if="categoria" :to="filtro('')" class="boton suave">Ver todo a {{ corto }}</RouterLink>
        <RouterLink v-else :to="{ name: 'catalogo' }" class="boton suave">Ver el catálogo</RouterLink>
      </div>

      <div class="rejilla-productos">
        <TarjetaProducto v-for="p in productos" :key="p.id" :producto="p" />
      </div>
    </template>

    <div v-else-if="tienda.config" class="vacio">
      <p>Esta sección no está disponible por ahora.</p>
      <RouterLink :to="{ name: 'catalogo' }" class="boton suave">Ver el catálogo</RouterLink>
    </div>

    <div ref="centinela" class="fin">
      <span v-if="cargando" class="cargando" />
      <template v-else-if="error">
        <p class="tenue">{{ error }}</p>
        <button class="boton suave" type="button" @click="cargarPagina">Reintentar</button>
      </template>
      <button v-else-if="hayMas && productos.length" class="boton suave" type="button" @click="cargarPagina">Ver más productos</button>
      <p v-else-if="productos.length > 24" class="tenue">Ya viste los {{ total }} productos a {{ corto }}.</p>
    </div>
  </section>
</template>

<style scoped>
.todo-a {
  padding-top: 28px;
}

.portada-diez {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  gap: 32px;
  padding: 36px 40px;
  border-radius: var(--radio-xl);
  background: var(--gradiente-promo);
  color: #fff;
  box-shadow: 0 24px 48px -24px rgb(91 48 214 / 60%);
}

.mancha-diez-a {
  top: -80px;
  right: -40px;
  width: 280px;
  opacity: 0.35;
}

.mancha-diez-b {
  bottom: -100px;
  left: 30%;
  width: 240px;
  opacity: 0.25;
}

.sello-portada,
.titulos {
  position: relative;
}

.titulos .etiqueta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--aviso-200);
}

.titulos h1 {
  margin: 8px 0 10px;
  color: #fff;
  font-size: clamp(2.6rem, 6vw, 4.4rem);
  line-height: 1;
}

/* Amarillo del sello: 3.2:1 o más sobre el degradado, en letra grande. */
.precio-grande {
  color: var(--aviso-200);
}

.titulos p {
  max-width: 560px;
  margin: 0;
  font-size: 1.05rem;
}

.titulos .cuenta-seccion {
  margin-top: 14px;
  font-weight: 600;
}

.cuenta-seccion strong {
  font-family: var(--fuente-display);
  font-size: 1.5rem;
  color: var(--aviso-200);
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

.conteo {
  padding: 1px 8px;
  border-radius: var(--pildora);
  background: var(--violeta-100);
  color: var(--violeta-fuerte);
  font-size: 0.75rem;
  font-weight: 700;
}

.chip.activo {
  background: var(--violeta-fuerte);
  border-color: var(--violeta-fuerte);
  color: #fff;
}

.chip.activo .conteo {
  background: #fff;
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
  .todo-a {
    padding-top: 14px;
  }

  .portada-diez {
    gap: 14px;
    margin-inline: -4px;
    padding: 22px 18px;
    border-radius: var(--radio-lg);
  }

  .sello-portada {
    --tam: 96px !important;
    align-self: flex-start;
  }

  .titulos .etiqueta {
    font-size: 0.6rem;
  }

  .titulos h1 {
    font-size: 2.3rem;
  }

  .titulos p {
    font-size: 0.88rem;
    line-height: 1.4;
  }

  .cuenta-seccion strong {
    font-size: 1.2rem;
  }

  .chips-envoltura {
    margin: 16px -16px 0;
    padding: 0 16px;
  }

  .chip {
    min-height: 36px;
    padding: 0 12px;
    font-size: 0.85rem;
  }

  .controles {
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
