<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { fecha } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'
import FoliosEnBlanco from './FoliosEnBlanco.vue'
import ImprimirFolios from './ImprimirFolios.vue'

/**
 * Panel → Folios. Todo folio emitido queda registrado y su número nunca se
 * repite, salga de una hoja en blanco o sea **manual** (asignado o escrito al
 * registrar un producto, o un contenedor escrito a mano).
 * - Productos (P-): uno libre (en blanco) se puede **anular** si la etiqueta
 *   se perdió o dañó, y reactivar. Nunca se borran.
 * - Contenedores (C-): igual; uno con productos dentro no se puede anular.
 * - Prueba (TEST-): se **borran** de verdad, solos o todo junto con sus
 *   productos y hojas, para no dejar basura.
 */
const route = useRoute()
const router = useRouter()

const VISTAS = {
  producto: { nombre: 'Productos (P-)', tipo: 'producto', prueba: false },
  contenedor: { nombre: 'Contenedores (C-)', tipo: 'contenedor', prueba: false },
  prueba: { nombre: 'Prueba (TEST-)', tipo: 'producto', prueba: true },
}
const vista = ref(VISTAS[route.query.vista] ? route.query.vista : 'producto')
const tipo = computed(() => VISTAS[vista.value].tipo)
const prueba = computed(() => VISTAS[vista.value].prueba)
const esContenedor = computed(() => tipo.value === 'contenedor')

const estado = ref('') // '' | libre | registrado | anulado
const origen = ref('') // '' | hoja | manual
const lote = ref('')
const busqueda = ref('')
const datos = ref({ resumen: {}, folios: [] })
const hojas = ref([])
const cargando = ref(true)
const verHoja = ref(false)
const aImprimir = ref(null) // códigos para ImprimirFolios

/** Las cifras de arriba; tocar una filtra la lista. */
const cifras = computed(() => [
  { estado: '', nombre: 'Emitidos', campo: 'total' },
  { estado: 'libre', nombre: esContenedor.value ? 'Vacíos' : 'En blanco', campo: 'libres' },
  { estado: 'registrado', nombre: esContenedor.value ? 'Con productos' : 'Registrados', campo: 'registrados' },
  { estado: 'anulado', nombre: 'Anulados', campo: 'anulados' },
])
const nombreEstado = (e) => ({ libre: esContenedor.value ? 'Vacío' : 'En blanco', registrado: esContenedor.value ? 'Con productos' : 'Registrado', anulado: 'Anulado' })[e]
const ORIGENES = [
  { valor: '', nombre: 'Todos', campo: 'total' },
  { valor: 'hoja', nombre: 'De hojas en blanco', campo: 'deHojas' },
  { valor: 'manual', nombre: 'Manuales', campo: 'manuales' },
]

async function cargar() {
  cargando.value = true
  try {
    const q = new URLSearchParams({ tipo: tipo.value, prueba: prueba.value ? '1' : '0' })
    if (lote.value) q.set('lote', lote.value)
    if (busqueda.value.trim()) q.set('q', busqueda.value.trim())
    ;[datos.value, hojas.value] = await Promise.all([
      api(`/admin/folios?${q}`),
      api(`/admin/folios/lotes?tipo=${tipo.value}&prueba=${prueba.value ? 1 : 0}`),
    ])
  } catch (e) {
    avisar(e.message, 'error')
  }
  cargando.value = false
}

onMounted(cargar)
watch(vista, (v) => {
  router.replace({ query: v === 'producto' ? {} : { vista: v } })
  lote.value = ''
  estado.value = ''
  origen.value = ''
  cargar()
})
watch(lote, cargar)
let espera = null
watch(busqueda, () => {
  clearTimeout(espera)
  espera = setTimeout(cargar, 300)
})

const visibles = computed(() =>
  datos.value.folios.filter((f) => (!estado.value || f.estado === estado.value) && (!origen.value || f.origen === origen.value)),
)
const imprimibles = computed(() => visibles.value.filter((f) => f.estado !== 'anulado').map((f) => f.codigo))
const hojaElegida = computed(() => hojas.value.find((h) => String(h.id) === String(lote.value)))

async function quitar(f) {
  const ok = prueba.value
    ? await confirmar({
        titulo: `¿Borrar ${f.codigo}?`,
        texto: f.producto ? `También se borra su producto de prueba «${f.producto.nombre}» con sus fotos.` : 'El folio de prueba desaparece.',
        aceptar: 'Borrar',
        peligro: true,
      })
    : await confirmar({
        titulo: `¿Anular ${f.codigo}?`,
        texto: esContenedor.value
          ? 'Úsalo si la etiqueta de la caja se perdió o ya no usarás esa caja: no se podrá guardar nada en ella. Puedes reactivarlo después.'
          : 'Úsalo si la etiqueta se perdió o se dañó: ya no se podrá registrar. Puedes reactivarlo después.',
        aceptar: 'Anular',
        peligro: true,
      })
  if (!ok) return
  try {
    avisar((await api(`/admin/folios/${f.codigo}`, { metodo: 'DELETE' })).mensaje)
    cargar()
  } catch (e) {
    avisar(e.message, 'error')
  }
}

async function reactivar(f) {
  try {
    avisar((await api(`/admin/folios/${f.codigo}/reactivar`, { metodo: 'POST' })).mensaje)
    cargar()
  } catch (e) {
    avisar(e.message, 'error')
  }
}

async function anularLibresDeHoja() {
  const h = hojaElegida.value
  const ok = await confirmar({
    titulo: `¿Anular lo que queda de ${h.primero} – ${h.ultimo}?`,
    texto: esContenedor.value
      ? 'Los contenedores de esa hoja que no tienen productos quedan anulados (por ejemplo, si la hoja se perdió). Los que tienen productos no cambian.'
      : 'Los folios de esa hoja que aún no tienen producto quedan anulados (por ejemplo, si la hoja se perdió). Los ya registrados no cambian.',
    aceptar: 'Anular libres',
    peligro: true,
  })
  if (!ok) return
  try {
    avisar((await api(`/admin/folios/lotes/${h.id}/anular-libres`, { metodo: 'POST' })).mensaje)
    cargar()
  } catch (e) {
    avisar(e.message, 'error')
  }
}

async function borrarPruebas() {
  try {
    const n = await api('/admin/folios/pruebas')
    if (!n.productos && !n.folios && !n.hojas) {
      avisar('No hay nada de prueba que borrar.')
      return
    }
    const ok = await confirmar({
      titulo: '¿Borrar todo lo de prueba?',
      texto: `Se borran de verdad ${n.productos} productos de prueba (con sus fotos), ${n.folios} folios TEST- y ${n.hojas} hojas de prueba. No se puede deshacer.`,
      aceptar: 'Borrar todo',
      peligro: true,
    })
    if (!ok) return
    const r = await api('/admin/folios/pruebas', { metodo: 'DELETE' })
    avisar(`Listo: se borraron ${r.productos} productos, ${r.folios} folios y ${r.hojas} hojas de prueba.`)
    cargar()
  } catch (e) {
    avisar(e.message, 'error')
  }
}

function alCerrarHoja() {
  verHoja.value = false
  cargar()
}

const piezas = (n) => `${n} ${n === 1 ? 'pza' : 'pzas'}`
</script>

<template>
  <div class="fila entre envuelve">
    <div>
      <span class="etiqueta">Inventario</span>
      <h1 class="raya">Folios</h1>
    </div>
    <div class="fila envuelve acciones">
      <RouterLink :to="{ name: 'registro' }" class="boton suave"><Icono nombre="qr" :tam="18" /> Registrar con cámara</RouterLink>
      <button class="boton" type="button" @click="verHoja = true">
        <Icono nombre="imprimir" :tam="18" /> {{ esContenedor ? 'Contenedores en blanco' : 'Imprimir folios en blanco' }}
      </button>
    </div>
  </div>

  <div class="fila envuelve modos" role="tablist" aria-label="Tipo de folios">
    <button
      v-for="(v, clave) in VISTAS"
      :key="clave"
      type="button"
      role="tab"
      class="chip"
      :class="{ activo: vista === clave }"
      :aria-selected="vista === clave"
      @click="vista = clave"
    >
      {{ v.nombre }}
    </button>
    <button v-if="prueba" class="boton fantasma chico borrar-pruebas" type="button" @click="borrarPruebas">
      <Icono nombre="basura" :tam="16" /> Borrar todo lo de prueba
    </button>
  </div>

  <p class="tenue explicacion">
    <template v-if="esContenedor">
      Las etiquetas de tus cajas. Al registrar, escanear una la deja como contenedor activo; en un producto se escribe en
      «Ubicación». Uno escrito a mano (C-012) queda aquí como <strong>manual</strong>. Si una caja ya no se usa, <strong>anúlala</strong>
      (sólo si está vacía).
    </template>
    <template v-else-if="!prueba">
      Cada folio emitido queda registrado y su número nunca se le da a otro producto. Los <strong>manuales</strong> se asignaron o escribieron al
      registrar sin etiqueta impresa. Si una etiqueta en blanco se pierde o se daña, <strong>anúlala</strong>. Si borras un producto (sólo se
      puede sin ventas), su folio vuelve a quedar en blanco para registrarlo de nuevo.
    </template>
    <template v-else>
      Para probar el registro sin gastar folios reales: en «Registrar con cámara» activa <strong>Modo prueba</strong>. Los productos de
      prueba no se venden en ningún canal y aquí se borran de verdad, con sus fotos.
    </template>
  </p>

  <div class="resumen">
    <button v-for="c in cifras" :key="c.campo" type="button" class="cifra" :class="{ activo: estado === c.estado }" @click="estado = c.estado">
      <strong class="num">{{ datos.resumen[c.campo] ?? '—' }}</strong>
      <span>{{ c.nombre }}</span>
    </button>
  </div>

  <div class="fila envuelve filtros">
    <div class="fila envuelve origenes" role="group" aria-label="Origen">
      <button v-for="o in ORIGENES" :key="o.valor" type="button" class="chip" :class="{ activo: origen === o.valor }" @click="origen = o.valor">
        {{ o.nombre }} <span class="num tenue">{{ datos.resumen[o.campo] ?? '' }}</span>
      </button>
    </div>
    <input v-model="busqueda" type="search" class="entrada pildora buscar" :placeholder="esContenedor ? 'Buscar contenedor' : 'Buscar folio'" aria-label="Buscar" />
    <select v-model="lote" class="entrada pildora" aria-label="Hoja">
      <option value="">Todas las hojas</option>
      <option v-for="h in hojas" :key="h.id" :value="String(h.id)">{{ h.primero }} – {{ h.ultimo }} · {{ fecha(h.creadoEn) }}</option>
    </select>
    <button v-if="hojaElegida && !prueba" class="boton fantasma chico" type="button" @click="anularLibresDeHoja">Anular los libres de esta hoja</button>
    <button v-if="imprimibles.length" class="boton fantasma chico" type="button" @click="aImprimir = imprimibles">
      <Icono nombre="imprimir" :tam="16" /> Imprimir {{ imprimibles.length }} {{ imprimibles.length === 1 ? 'etiqueta' : 'etiquetas' }}
    </button>
  </div>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <p v-else-if="!visibles.length" class="vacio">
      {{ datos.folios.length ? 'Ningún folio con ese filtro.' : prueba ? 'No hay folios de prueba.' : esContenedor ? 'Aún no hay contenedores.' : 'Aún no hay folios emitidos.' }}
    </p>
    <div v-else class="tabla-envoltura">
      <table class="tabla">
        <thead>
          <tr>
            <th>{{ esContenedor ? 'Contenedor' : 'Folio' }}</th>
            <th>Estado</th>
            <th>{{ esContenedor ? 'Contenido' : 'Producto' }}</th>
            <th class="col-origen">Origen</th>
            <th class="col-fecha">Emitido</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="f in visibles" :key="f.codigo">
            <td><strong class="num">{{ f.codigo }}</strong></td>
            <td>
              <span class="insignia" :class="{ exito: f.estado === 'registrado', peligro: f.estado === 'anulado', cielo: f.estado === 'libre' }">{{ nombreEstado(f.estado) }}</span>
            </td>
            <td class="col-producto">
              <RouterLink v-if="f.producto" :to="{ name: 'admin-productos', query: { q: f.codigo } }">{{ f.producto.nombre }}</RouterLink>
              <RouterLink v-else-if="f.contenido" :to="{ name: 'admin-productos', query: { ubicacion: f.codigo } }">
                {{ f.contenido.productos }} {{ f.contenido.productos === 1 ? 'producto' : 'productos' }} · {{ piezas(f.contenido.piezas) }}
              </RouterLink>
              <span v-else class="tenue">—</span>
            </td>
            <td class="col-origen">
              <span v-if="f.origen === 'manual'" class="insignia tinta">Manual</span>
              <small v-else class="tenue num">Hoja {{ f.hoja }}</small>
            </td>
            <td class="tenue col-fecha">{{ fecha(f.creadoEn) }}</td>
            <td class="der acciones-fila">
              <button
                v-if="f.estado !== 'anulado'"
                class="boton fantasma icono chico"
                type="button"
                :aria-label="`Imprimir etiqueta ${f.codigo}`"
                :title="`Imprimir etiqueta ${f.codigo}`"
                @click="aImprimir = [f.codigo]"
              >
                <Icono nombre="imprimir" :tam="16" />
              </button>
              <button v-if="prueba" class="boton fantasma chico peligro-texto" type="button" @click="quitar(f)"><Icono nombre="basura" :tam="16" /> Borrar</button>
              <button v-else-if="f.estado === 'libre'" class="boton fantasma chico peligro-texto" type="button" @click="quitar(f)">Anular</button>
              <button v-else-if="f.estado === 'anulado'" class="boton fantasma chico" type="button" @click="reactivar(f)">Reactivar</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <FoliosEnBlanco v-if="verHoja" :prueba="prueba" :tipo="tipo" @cerrar="alCerrarHoja" />
  <ImprimirFolios v-if="aImprimir" :codigos="aImprimir" :contenedor="esContenedor" @cerrar="aImprimir = null" />
</template>

<style scoped>
h1 {
  margin: 8px 0;
}

.acciones {
  gap: 8px;
}

.modos {
  gap: 8px;
  margin: 12px 0 8px;
}

.borrar-pruebas {
  margin-left: auto;
  color: var(--peligro);
}

.explicacion {
  max-width: 80ch;
  margin: 0 0 16px;
  font-size: 0.9rem;
}

.resumen {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
  margin-bottom: 16px;
}

.cifra {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px 14px;
  border: 2px solid transparent;
  border-radius: var(--radio-lg);
  background: var(--papel);
  box-shadow: var(--sombra);
  text-align: left;
  cursor: pointer;
}

.cifra.activo {
  border-color: var(--cielo-300);
}

.cifra strong {
  font-family: var(--fuente-display);
  font-size: 1.6rem;
  line-height: 1.1;
}

.cifra span {
  color: var(--texto-tenue);
  font-size: 0.82rem;
}

.filtros {
  gap: 10px;
  margin-bottom: 16px;
}

.origenes {
  gap: 6px;
}

.filtros .entrada {
  width: auto;
  min-height: 40px;
}

.buscar {
  width: 200px;
}

.acciones-fila {
  white-space: nowrap;
}

.peligro-texto {
  color: var(--peligro);
}

@media (max-width: 720px) {
  .resumen {
    grid-template-columns: repeat(2, 1fr);
  }

  .acciones,
  .acciones .boton,
  .filtros .entrada {
    width: 100%;
  }

  .col-fecha,
  .col-origen {
    display: none;
  }
}
</style>
