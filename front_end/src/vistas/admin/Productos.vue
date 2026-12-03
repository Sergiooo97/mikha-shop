<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { avisar } from '../../estado/avisos.js'
import { cargarConfig, esDemo } from '../../estado/tienda.js'
import { dinero } from '../../formato.js'
import { ubicacionesUsadas } from '../../ubicaciones.js'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'
import FormProducto from './FormProducto.vue'
import Etiquetas from './Etiquetas.vue'
import MapaCajas from './MapaCajas.vue'

const route = useRoute()
const router = useRouter()
const productos = ref([])
const categorias = ref([])
const cargando = ref(true)
// ?q=P-00042 (desde panel → Folios) llega ya buscado.
const busqueda = ref(typeof route.query.q === 'string' ? route.query.q : '')
const filtroCategoria = ref('')
// '' = todas, 'sin' = sin ubicación, o una caja («C-001»).
// ?ubicacion=C-001 (desde panel → Folios → Contenedores) llega ya filtrado.
const filtroUbicacion = ref(typeof route.query.ubicacion === 'string' ? route.query.ubicacion : '')
const soloResurtir = ref(false)
const verMapa = ref(false)
/** Productos de las etiquetas a imprimir; null = cerrado. */
const paraEtiquetas = ref(null)
/** null = cerrado, {} = nuevo, producto = edición. */
const editando = ref(null)
// Con cientos de productos (catálogo de demostración) la tabla se pinta por partes.
const limite = ref(100)

onMounted(async () => {
  try {
    ;[productos.value, categorias.value] = await Promise.all([api('/admin/productos'), api('/admin/categorias'), cargarConfig()])
  } catch (e) {
    avisar(e.message, 'error')
  }
  cargando.value = false
})

const visibles = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return productos.value.filter((p) => {
    if (filtroCategoria.value === 'sin' ? p.categoria : filtroCategoria.value && p.categoria?.id !== Number(filtroCategoria.value)) return false
    if (filtroUbicacion.value === 'sin' ? p.ubicacion : filtroUbicacion.value && p.ubicacion !== filtroUbicacion.value) return false
    if (soloResurtir.value && p.stock > p.stockMinimo) return false
    if (!q) return true
    return (
      p.nombre.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.codigoBarras === q || (p.ubicacion || '').toLowerCase() === q
    )
  })
})

const ubicaciones = computed(() => ubicacionesUsadas(productos.value))

const enPantalla = computed(() => visibles.value.slice(0, limite.value))

function abrir(p) {
  if (!esDemo()) editando.value = p
}

function nuevoProducto() {
  if (esDemo()) {
    avisar('El catálogo de demostración es de sólo lectura: con TIENDA_FUENTE=bd ya puedes agregar productos.', 'error')
    return
  }
  editando.value = {}
}

// «Agregar» de la barra del celular llega como ?nuevo=1: abre el formulario y limpia la dirección.
watch(
  () => route.query.nuevo,
  async (nuevo) => {
    if (!nuevo) return
    router.replace({ query: { ...route.query, nuevo: undefined } })
    await cargarConfig()
    nuevoProducto()
  },
  { immediate: true },
)

const valorInventario = computed(() => productos.value.reduce((n, p) => n + (p.activo ? p.precio * p.stock : 0), 0))

function alGuardar(p) {
  const i = productos.value.findIndex((x) => x.id === p.id)
  if (i === -1) productos.value = [...productos.value, p].sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'))
  else productos.value[i] = p
}

function alBorrar(id) {
  productos.value = productos.value.filter((p) => p.id !== id)
  editando.value = null
}
</script>

<template>
  <div class="fila entre envuelve">
    <div>
      <span class="etiqueta">Inventario</span>
      <h1 class="raya">Productos</h1>
    </div>
    <div class="fila envuelve altas">
      <RouterLink :to="{ name: 'registro' }" class="boton suave"><Icono nombre="qr" :tam="18" /> Registrar con cámara</RouterLink>
      <button class="boton nuevo" type="button" @click="nuevoProducto"><Icono nombre="mas" :tam="18" /> Nuevo producto</button>
    </div>
  </div>

  <p class="tenue resumen">{{ productos.length }} productos · inventario activo a precio de venta: <strong class="num">{{ dinero(valorInventario) }}</strong></p>

  <div class="fila envuelve filtros">
    <input v-model="busqueda" type="search" class="entrada pildora buscar" placeholder="Nombre, SKU o código" aria-label="Buscar productos" />
    <select v-model="filtroCategoria" class="entrada pildora seleccion" aria-label="Categoría">
      <option value="">Todas las categorías</option>
      <option v-for="c in categorias" :key="c.id" :value="c.id">{{ c.nombre }}</option>
      <option value="sin">Sin categoría</option>
    </select>
    <select v-model="filtroUbicacion" class="entrada pildora seleccion" aria-label="Ubicación">
      <option value="">Todas las cajas</option>
      <option v-for="u in ubicaciones" :key="u" :value="u">{{ u }}</option>
      <option value="sin">Sin ubicación</option>
    </select>
    <label class="casilla"><input v-model="soloResurtir" type="checkbox" /> Sólo por resurtir</label>
    <button class="boton suave chico mapa" type="button" :disabled="!visibles.length" @click="verMapa = true">
      <Icono nombre="imprimir" :tam="16" /> Mapa de cajas
    </button>
    <button class="boton suave chico" type="button" :disabled="!visibles.length" @click="paraEtiquetas = visibles">
      <Icono nombre="qr" :tam="16" /> Etiquetas QR
    </button>
    <RouterLink :to="{ name: 'admin-folios' }" class="boton suave chico">
      <Icono nombre="imprimir" :tam="16" /> Folios
    </RouterLink>
  </div>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <p v-else-if="!visibles.length" class="vacio">{{ productos.length ? 'Ningún producto coincide.' : 'Aún no hay productos. Crea el primero.' }}</p>
    <div v-else class="tabla-envoltura">
      <table class="tabla">
        <thead>
          <tr><th></th><th>Producto</th><th>Ubicación</th><th>SKU</th><th>Categoría</th><th class="der">Precio</th><th class="der">Stock</th><th>Canales</th></tr>
        </thead>
        <tbody>
          <tr v-for="p in enPantalla" :key="p.id" :class="{ clic: !esDemo(), inactivo: !p.activo }" @click="abrir(p)">
            <td style="width: 60px"><FotoProducto class="mini" :imagen="p.imagen" :nombre="p.nombre" :color="p.categoria?.color" /></td>
            <td class="celda-nombre">
              <strong>{{ p.nombre }}</strong>
              <span v-if="p.destacado" class="insignia violeta" style="margin-left: 6px">Destacado</span>
              <span v-if="p.envioGratis" class="insignia exito" style="margin-left: 6px">Envío gratis</span>
              <span v-if="p.prueba" class="insignia aviso" style="margin-left: 6px">Prueba</span>
              <small class="tenue solo-movil">
                <strong v-if="p.ubicacion" class="ubicacion-movil">{{ p.ubicacion }}</strong>
                {{ p.categoria?.nombre || 'Sin categoría' }} · {{ p.sku }}
              </small>
            </td>
            <td class="col-ubicacion">
              <span v-if="p.ubicacion" class="insignia tinta num">{{ p.ubicacion }}</span>
              <span v-else class="tenue">—</span>
            </td>
            <td class="tenue col-sku">{{ p.sku }}</td>
            <td class="col-categoria">{{ p.categoria?.nombre || '—' }}</td>
            <td class="der num">
              <strong>{{ dinero(p.precio) }}</strong>
              <s v-if="p.precioAnterior" class="tenue chico"><br />{{ dinero(p.precioAnterior) }}</s>
            </td>
            <td class="der col-stock">
              <span class="insignia num" :class="p.stock === 0 ? 'peligro' : p.stock <= p.stockMinimo ? 'aviso' : ''">{{ p.stock }}</span>
            </td>
            <td class="col-canales">
              <span v-if="!p.activo" class="insignia">Inactivo</span>
              <template v-else>
                <span class="insignia violeta">Mostrador</span>
                <span v-if="p.enLinea" class="insignia rosa" style="margin-left: 4px">En línea</span>
              </template>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-if="visibles.length > limite" class="mas">
        <button class="boton suave" type="button" @click="limite += 100">Mostrar más ({{ visibles.length - limite }} restantes)</button>
      </div>
    </div>
  </div>

  <MapaCajas v-if="verMapa" :productos="visibles" @cerrar="verMapa = false" />

  <FormProducto
    v-if="editando"
    :key="editando.id || 'nuevo'"
    :producto="editando.id ? editando : null"
    :categorias="categorias"
    :ubicaciones="ubicaciones"
    @guardado="alGuardar"
    @borrado="alBorrar"
    @cerrar="editando = null"
    @etiquetas="(p) => (paraEtiquetas = [p])"
  />

  <Etiquetas v-if="paraEtiquetas" :productos="paraEtiquetas" @cerrar="paraEtiquetas = null" />
</template>

<style scoped>
h1 {
  margin: 8px 0 8px;
}

.resumen {
  margin: 0 0 20px;
}

.filtros {
  margin-bottom: 16px;
  gap: 10px;
}

.buscar {
  width: 280px;
  min-height: 40px;
}

.seleccion {
  width: auto;
  min-height: 40px;
}

.mini {
  width: 44px;
  border-radius: 12px;
}

.chico {
  font-size: 0.8rem;
}

.mas {
  display: flex;
  justify-content: center;
  padding: 16px;
}

.inactivo td {
  opacity: 0.55;
}

.mapa {
  margin-left: auto;
}

.altas {
  gap: 8px;
}

.ubicacion-movil {
  margin-right: 4px;
  color: var(--tinta);
}

.solo-movil {
  display: none;
}

/* ---------- Celular: cada producto es una tarjeta ---------- */
@media (max-width: 720px) {
  h1 {
    font-size: 1.8rem;
  }

  /* La barra inferior ya trae «Agregar»; aquí se quedan a lo ancho, bien visibles. */
  .altas,
  .altas .boton {
    width: 100%;
  }

  .resumen {
    font-size: 0.85rem;
  }

  .buscar,
  .seleccion {
    width: 100%;
  }

  .tabla thead {
    display: none;
  }

  .tabla tr {
    display: grid;
    grid-template-columns: 52px 1fr auto;
    grid-template-areas:
      'foto nombre precio'
      'foto nombre stock';
    align-items: center;
    gap: 2px 12px;
    padding: 12px 14px;
    border-bottom: 1px solid var(--lavanda-100);
  }

  .tabla td {
    padding: 0;
    border: 0;
  }

  .tabla td:first-child {
    grid-area: foto;
    width: auto !important;
  }

  .celda-nombre {
    grid-area: nombre;
    min-width: 0;
  }

  .celda-nombre strong {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.25;
  }

  .solo-movil {
    display: block;
    margin-top: 2px;
    font-size: 0.78rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .tabla td.der.num {
    grid-area: precio;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    line-height: 1.2;
  }

  .nuevo {
    margin-top: 4px;
  }

  .resumen {
    margin-top: 12px;
  }

  .col-stock {
    grid-area: stock;
  }

  .col-sku,
  .col-categoria,
  .col-canales,
  .col-ubicacion {
    display: none;
  }

  .filtros .boton {
    flex: 1;
  }

  .mapa {
    margin-left: 0;
  }

  .tabla .chico br {
    display: none;
  }
}
</style>
