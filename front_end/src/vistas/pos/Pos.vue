<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { esAdmin, salir, sesion } from '../../estado/sesion.js'
import { aCentavos, dinero, METODOS, soloHora } from '../../formato.js'
import AvisoDemo from '../../componentes/AvisoDemo.vue'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'
import Cobro from './Cobro.vue'
import Corte from './Corte.vue'
import Ticket from './Ticket.vue'
import VentaEscaner from './VentaEscaner.vue'

const route = useRoute()
const router = useRouter()

/** Folio de contenedor («C-001»): se rechaza en la venta, no es un producto. */
const ES_CONTENEDOR = /^C-?\d{1,4}$/i
/** Folio del modo prueba («TEST-00003»): esos productos no se venden. */
const ES_PRUEBA = /^TEST-\d+$/i

const productos = ref([])
const categorias = ref([])
const filtro = ref('')
const categoria = ref(null)
const campoBusqueda = ref(null)

/** Líneas del ticket en curso: { producto, cantidad }. */
const lineas = ref([])
const cliente = ref('')
const descuentoTexto = ref('')
const descuentoEnPorcentaje = ref(false)

const cobrando = ref(false)
const enviando = ref(false)
const errorCobro = ref('')
const ultimaVenta = ref(null)
const verCorte = ref(false)
const verVentas = ref(false)
const ventasDelDia = ref([])
// /pos?camara=1 (acceso directo de la app) abre la venta con cámara.
const verEscaner = ref(Boolean(route.query.camara))
/** La venta en curso se cobró desde la cámara: al terminar, se vuelve a ella. */
const ventaConCamara = ref(false)

async function cargarCatalogo() {
  const datos = await api('/pos/catalogo')
  productos.value = datos.productos
  categorias.value = datos.categorias
  // El ticket en curso toma las existencias nuevas.
  const porId = new Map(datos.productos.map((p) => [p.id, p]))
  lineas.value = lineas.value.filter((l) => porId.has(l.producto.id)).map((l) => ({ ...l, producto: porId.get(l.producto.id) }))
}

const visibles = computed(() => {
  const q = filtro.value.trim().toLowerCase()
  return productos.value.filter((p) => {
    if (categoria.value && p.categoria?.id !== categoria.value) return false
    if (!q) return true
    return p.nombre.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.codigoBarras === q
  })
})

const subtotal = computed(() => lineas.value.reduce((n, l) => n + l.producto.precio * l.cantidad, 0))
const piezas = computed(() => lineas.value.reduce((n, l) => n + l.cantidad, 0))
const descuento = computed(() => {
  const valor = descuentoEnPorcentaje.value ? Number(String(descuentoTexto.value).replace(',', '.')) : aCentavos(descuentoTexto.value)
  if (!Number.isFinite(valor) || valor <= 0) return 0
  const centavos = descuentoEnPorcentaje.value ? Math.round((subtotal.value * Math.min(valor, 100)) / 100) : valor
  return Math.min(centavos, subtotal.value)
})
const total = computed(() => subtotal.value - descuento.value)

function enTicket(producto) {
  return lineas.value.find((l) => l.producto.id === producto.id)?.cantidad || 0
}

/** Suma una pieza al ticket. Devuelve el motivo si no se pudo (y lo avisa, salvo `callado`). */
function agregar(producto, callado = false) {
  const linea = lineas.value.find((l) => l.producto.id === producto.id)
  const actual = linea?.cantidad || 0
  if (actual >= producto.stock) {
    const motivo = producto.stock === 0 ? `«${producto.nombre}» está agotado.` : `Sólo hay ${producto.stock} de «${producto.nombre}».`
    if (!callado) avisar(motivo, 'error')
    return motivo
  }
  if (linea) linea.cantidad++
  else lineas.value.push({ producto, cantidad: 1 })
  return null
}

/** El producto de un folio o código de barras: primero en lo ya cargado, luego en el servidor. */
async function porCodigo(texto) {
  const exacto = productos.value.find((p) => p.sku.toLowerCase() === texto.toLowerCase() || p.codigoBarras === texto)
  if (exacto) return exacto
  try {
    return await api(`/pos/codigo/${encodeURIComponent(texto)}`)
  } catch (e) {
    if (e.estado === 404) return null
    throw e
  }
}

/** Lo que lee la cámara: responde al escáner qué mostrar. */
async function alLeerConCamara(codigo) {
  if (ES_CONTENEDOR.test(codigo)) return { ok: false, texto: `${codigo.toUpperCase()} es un contenedor, no un producto.` }
  if (ES_PRUEBA.test(codigo)) return { ok: false, texto: `${codigo.toUpperCase()} es un producto de prueba: no se vende.` }
  const producto = await porCodigo(codigo)
  if (!producto) return { ok: false, texto: `No hay ningún producto con «${codigo}».` }
  const motivo = agregar(producto, true)
  if (motivo) return { ok: false, texto: motivo }
  return { ok: true, texto: `+1 ${producto.nombre}`, detalle: dinero(producto.precio) }
}

function abrirEscaner() {
  verEscaner.value = true
}

function cerrarEscaner() {
  verEscaner.value = false
  if (route.query.camara) router.replace({ query: { ...route.query, camara: undefined } })
}

function cobrarDesdeEscaner() {
  cerrarEscaner()
  abrirCobro()
  ventaConCamara.value = true
}

function cambiar(linea, delta) {
  const nueva = linea.cantidad + delta
  if (nueva < 1) {
    lineas.value = lineas.value.filter((l) => l !== linea)
  } else if (nueva <= linea.producto.stock) {
    linea.cantidad = nueva
  }
}

/** Enter en el buscador: el escáner manda el código seguido de Enter. */
async function alEnter() {
  const texto = filtro.value.trim()
  if (!texto) return
  if (ES_CONTENEDOR.test(texto) || ES_PRUEBA.test(texto)) {
    avisar(`${texto.toUpperCase()} es ${ES_PRUEBA.test(texto) ? 'un producto de prueba: no se vende' : 'un contenedor, no un producto'}.`, 'error')
    filtro.value = ''
    return
  }
  const exacto = productos.value.find((p) => p.sku.toLowerCase() === texto.toLowerCase() || p.codigoBarras === texto)
  if (exacto) {
    agregar(exacto)
    filtro.value = ''
    return
  }
  if (visibles.value.length === 1) {
    agregar(visibles.value[0])
    filtro.value = ''
    return
  }
  try {
    const producto = await porCodigo(texto)
    if (producto) {
      agregar(producto)
      filtro.value = ''
    } else if (!visibles.value.length) {
      avisar(`No hay ningún producto con «${texto}».`, 'error')
    }
  } catch (e) {
    avisar(e.message, 'error')
  }
}

async function nuevaVenta(preguntar = true) {
  if (preguntar && lineas.value.length) {
    const ok = await confirmar({ titulo: '¿Vaciar el ticket?', texto: 'Se quitarán todos los artículos de la venta en curso.', aceptar: 'Vaciar', peligro: true })
    if (!ok) return
  }
  const volverACamara = ventaConCamara.value && ultimaVenta.value
  lineas.value = []
  cliente.value = ''
  descuentoTexto.value = ''
  ultimaVenta.value = null
  ventaConCamara.value = false
  if (volverACamara) {
    verEscaner.value = true
    return
  }
  await nextTick()
  campoBusqueda.value?.focus()
}

function abrirCobro() {
  if (!lineas.value.length || cobrando.value) return
  ventaConCamara.value = false
  errorCobro.value = ''
  cobrando.value = true
}

async function cobrar({ metodoPago, pagoRecibido }) {
  enviando.value = true
  errorCobro.value = ''
  try {
    ultimaVenta.value = await api('/pos/ventas', {
      metodo: 'POST',
      datos: {
        metodoPago,
        pagoRecibido,
        descuento: descuento.value,
        cliente: cliente.value,
        articulos: lineas.value.map((l) => ({ productoId: l.producto.id, cantidad: l.cantidad })),
      },
    })
    cobrando.value = false
    lineas.value = []
    cliente.value = ''
    descuentoTexto.value = ''
    cargarCatalogo().catch(() => {})
  } catch (e) {
    errorCobro.value = e.message
    cargarCatalogo().catch(() => {})
  } finally {
    enviando.value = false
  }
}

async function abrirVentas() {
  verVentas.value = true
  ventasDelDia.value = await api('/pos/ventas').catch(() => [])
}

async function cerrarSesion() {
  if (lineas.value.length) {
    const ok = await confirmar({ titulo: '¿Salir con una venta abierta?', texto: 'El ticket en curso se perderá.', aceptar: 'Salir', peligro: true })
    if (!ok) return
  }
  await salir()
  router.replace({ name: 'acceso' })
}

const imprimir = () => window.print()

function atajos(e) {
  if (verEscaner.value) return
  if (e.key === 'F2' || (e.key === 'Enter' && (e.ctrlKey || e.metaKey))) {
    e.preventDefault()
    abrirCobro()
  } else if (e.key === 'F4') {
    e.preventDefault()
    campoBusqueda.value?.focus()
  }
}

onMounted(async () => {
  document.title = 'Punto de venta · Mikha Store'
  window.addEventListener('keydown', atajos)
  try {
    await cargarCatalogo()
  } catch (e) {
    avisar(e.message, 'error')
  }
  // En el celular el teclado taparía la pantalla; ahí se usa la cámara.
  if (!verEscaner.value && window.matchMedia('(pointer: fine)').matches) campoBusqueda.value?.focus()
})

onBeforeUnmount(() => window.removeEventListener('keydown', atajos))
</script>

<template>
  <div class="pos">
    <div class="cabeza-pos">
    <AvisoDemo texto="Catálogo de demostración: las ventas se simulan, no se guardan ni descuentan stock." />
    <header class="barra-pos">
      <img src="/brand/logo-blanco.png" alt="Mikha Store" class="logo" width="480" height="294" />
      <span class="etiqueta titulo">Punto de venta</span>
      <div class="fila acciones">
        <button class="boton fantasma claro" type="button" @click="abrirVentas"><Icono nombre="reloj" :tam="18" /> Ventas de hoy</button>
        <button class="boton fantasma claro" type="button" @click="verCorte = true"><Icono nombre="dinero" :tam="18" /> Corte</button>
        <RouterLink v-if="esAdmin()" to="/admin" class="boton fantasma claro"><Icono nombre="panel" :tam="18" /> Panel</RouterLink>
        <span class="cajero"><Icono nombre="usuarios" :tam="16" /> {{ sesion.usuario?.nombre }}</span>
        <button class="boton fantasma claro icono" type="button" aria-label="Cerrar sesión" title="Cerrar sesión" @click="cerrarSesion"><Icono nombre="salir" /></button>
      </div>
    </header>
    </div>

    <section class="catalogo-pos">
      <form class="buscador-pos" @submit.prevent="alEnter">
        <Icono nombre="escaner" />
        <input
          ref="campoBusqueda"
          v-model="filtro"
          type="search"
          placeholder="Escanea o busca por nombre o SKU (F4)"
          aria-label="Buscar o escanear producto"
          autocomplete="off"
        />
        <button class="boton camara" type="button" title="Vender escaneando con la cámara" @click="abrirEscaner">
          <Icono nombre="qr" :tam="20" /> <span>Cámara</span>
        </button>
      </form>

      <div class="fila categorias-pos">
        <button type="button" class="chip" :class="{ activo: categoria === null }" @click="categoria = null">Todo</button>
        <button v-for="c in categorias" :key="c.id" type="button" class="chip" :class="{ activo: categoria === c.id }" @click="categoria = c.id">{{ c.nombre }}</button>
      </div>

      <div v-if="!visibles.length" class="vacio">Sin productos{{ filtro ? ` para «${filtro}»` : '' }}.</div>
      <div v-else class="rejilla-pos">
        <button
          v-for="p in visibles"
          :key="p.id"
          type="button"
          class="producto-pos"
          :class="{ agotado: p.stock === 0, elegido: enTicket(p) }"
          :disabled="p.stock === 0"
          @click="agregar(p)"
        >
          <FotoProducto class="foto-pos" :imagen="p.imagen" :nombre="p.nombre" :color="p.categoria?.color" :agotado="p.stock === 0" />
          <span class="nombre-pos">{{ p.nombre }}</span>
          <span class="fila entre pie-pos">
            <strong class="num">{{ dinero(p.precio) }}</strong>
            <small class="num" :class="{ bajo: p.stock <= p.stockMinimo }">{{ p.stock }} disp.</small>
          </span>
          <span v-if="enTicket(p)" class="contador num">{{ enTicket(p) }}</span>
        </button>
      </div>
    </section>

    <aside class="ticket-pos">
      <div class="fila entre">
        <h2 class="raya">Venta</h2>
        <button class="boton fantasma chico" type="button" :disabled="!lineas.length" @click="nuevaVenta()">Vaciar</button>
      </div>

      <div v-if="!lineas.length" class="vacio ticket-vacio">
        <Icono nombre="carrito" :tam="40" />
        <p>Toca un producto o escanea su código para empezar.</p>
        <button class="boton suave chico" type="button" @click="abrirEscaner"><Icono nombre="qr" :tam="16" /> Escanear con la cámara</button>
      </div>
      <ul v-else class="lineas">
        <li v-for="l in lineas" :key="l.producto.id">
          <div class="crece">
            <strong>{{ l.producto.nombre }}</strong>
            <div class="tenue num">{{ dinero(l.producto.precio) }} · {{ l.producto.sku }}</div>
          </div>
          <div class="paso-cantidad">
            <button type="button" :aria-label="`Quitar uno de ${l.producto.nombre}`" @click="cambiar(l, -1)">−</button>
            <span>{{ l.cantidad }}</span>
            <button type="button" :aria-label="`Agregar uno de ${l.producto.nombre}`" :disabled="l.cantidad >= l.producto.stock" @click="cambiar(l, 1)">+</button>
          </div>
          <strong class="importe num">{{ dinero(l.producto.precio * l.cantidad) }}</strong>
        </li>
      </ul>

      <div class="extras">
        <input v-model="cliente" class="entrada" placeholder="Cliente (opcional)" maxlength="120" aria-label="Nombre del cliente" />
        <div class="descuento">
          <input v-model="descuentoTexto" class="entrada" inputmode="decimal" placeholder="Descuento" aria-label="Descuento" />
          <div class="alternar" role="group" aria-label="Tipo de descuento">
            <button type="button" :class="{ activo: !descuentoEnPorcentaje }" @click="descuentoEnPorcentaje = false">$</button>
            <button type="button" :class="{ activo: descuentoEnPorcentaje }" @click="descuentoEnPorcentaje = true">%</button>
          </div>
        </div>
      </div>

      <div class="totales">
        <div class="fila entre"><span>Subtotal · {{ piezas }} pzas</span><span class="num">{{ dinero(subtotal) }}</span></div>
        <div v-if="descuento" class="fila entre rosa"><span>Descuento</span><span class="num">−{{ dinero(descuento) }}</span></div>
        <div class="fila entre total-pos"><span>Total</span><strong class="num">{{ dinero(total) }}</strong></div>
      </div>

      <button class="boton grande ancho cobrar" type="button" :disabled="!lineas.length" @click="abrirCobro">
        Cobrar {{ dinero(total) }} <kbd>F2</kbd>
      </button>
    </aside>

    <VentaEscaner
      v-if="verEscaner"
      :lineas="lineas"
      :total="total"
      :piezas="piezas"
      :al-leer="alLeerConCamara"
      @cambiar="cambiar"
      @cobrar="cobrarDesdeEscaner"
      @cerrar="cerrarEscaner"
    />

    <Cobro v-if="cobrando" :total="total" :enviando="enviando" :error="errorCobro" @cobrar="cobrar" @cerrar="cobrando = false" />

    <div v-if="ultimaVenta" class="velo" @keydown.esc="nuevaVenta(false)">
      <div class="dialogo exito" role="dialog" aria-modal="true" aria-label="Venta registrada">
        <div class="fila entre">
          <div>
            <span class="etiqueta">Venta registrada</span>
            <h2 class="num" style="margin: 6px 0 0">{{ ultimaVenta.folio }}</h2>
          </div>
          <div v-if="ultimaVenta.cambio !== null" class="cambio-grande">
            <span class="etiqueta">Cambio</span>
            <strong class="num">{{ dinero(ultimaVenta.cambio) }}</strong>
          </div>
        </div>
        <Ticket :venta="ultimaVenta" class="vista-ticket" />
        <div class="fila" style="justify-content: flex-end">
          <button class="boton suave" type="button" @click="imprimir"><Icono nombre="imprimir" /> Imprimir ticket</button>
          <button class="boton" type="button" autofocus @click="nuevaVenta(false)">Nueva venta</button>
        </div>
      </div>
    </div>

    <Corte v-if="verCorte" @cerrar="verCorte = false" />

    <div v-if="verVentas" class="velo" @click.self="verVentas = false" @keydown.esc="verVentas = false">
      <div class="dialogo ancho" role="dialog" aria-modal="true" aria-label="Ventas de hoy">
        <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="verVentas = false"><Icono nombre="cerrar" /></button>
        <span class="etiqueta">Mostrador</span>
        <h2 class="raya">Ventas de hoy</h2>
        <p v-if="!ventasDelDia.length" class="vacio">Todavía no hay ventas hoy.</p>
        <div v-else class="tabla-envoltura">
          <table class="tabla">
            <thead>
              <tr><th>Folio</th><th>Hora</th><th>Artículos</th><th>Pago</th><th class="der">Total</th></tr>
            </thead>
            <tbody>
              <tr v-for="v in ventasDelDia" :key="v.id" class="clic" @click="ultimaVenta = v; verVentas = false">
                <td><strong>{{ v.folio }}</strong></td>
                <td class="num">{{ soloHora(v.creadoEn) }}</td>
                <td>{{ v.articulos.reduce((n, a) => n + a.cantidad, 0) }} pzas</td>
                <td>{{ METODOS[v.metodoPago] }}</td>
                <td class="der num"><strong>{{ dinero(v.total) }}</strong></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.pos {
  display: grid;
  grid-template-columns: 1fr 400px;
  grid-template-rows: auto 1fr;
  height: 100dvh;
  overflow: hidden;
}

.cabeza-pos {
  grid-column: 1 / -1;
}

.barra-pos {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 10px 20px;
  background: var(--tinta);
  color: var(--crema);
}

.barra-pos .logo {
  width: auto;
  height: 40px;
}

.titulo {
  color: var(--cielo-300);
}

.acciones {
  margin-left: auto;
  gap: 4px;
}

.claro {
  --b-texto: var(--crema);
  --b-hover: rgb(255 253 247 / 10%);
}

.cajero {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-left: 8px;
  padding: 6px 14px;
  border-radius: var(--pildora);
  background: rgb(255 253 247 / 10%);
  font-size: 0.88rem;
  font-weight: 600;
}

.catalogo-pos {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-height: 0;
  padding: 20px;
  overflow: hidden;
}

.buscador-pos {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 56px;
  padding: 0 20px;
  border: 2px solid var(--borde);
  border-radius: var(--pildora);
  background: #fff;
  color: var(--texto-tenue);
}

.buscador-pos:focus-within {
  border-color: var(--cielo-300);
  box-shadow: 0 0 0 4px var(--cielo-100);
}

.buscador-pos input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: 0;
  font-size: 1.1rem;
  color: var(--tinta);
  background: transparent;
}

.buscador-pos .camara {
  flex: none;
  min-height: 42px;
  margin-right: -12px;
  padding: 0 16px;
}

.categorias-pos {
  gap: 8px;
  overflow-x: auto;
  padding-bottom: 2px;
  flex: none;
}

.rejilla-pos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 12px;
  overflow-y: auto;
  padding: 2px 2px 20px;
  align-content: start;
}

.producto-pos {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 8px 8px 10px;
  border: 2px solid transparent;
  border-radius: var(--radio-lg);
  background: var(--papel);
  box-shadow: var(--sombra);
  text-align: left;
  cursor: pointer;
  transition: transform 0.1s, border-color 0.15s;
}

.producto-pos:hover:not(:disabled) {
  border-color: var(--cielo-200);
}

.producto-pos:active:not(:disabled) {
  transform: scale(0.97);
}

.producto-pos.elegido {
  border-color: var(--cielo-300);
}

.producto-pos:disabled {
  cursor: not-allowed;
}

.foto-pos {
  border-radius: calc(var(--radio-lg) - 8px);
}

.nombre-pos {
  font-weight: 700;
  font-size: 0.88rem;
  line-height: 1.25;
  padding: 0 4px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.pie-pos {
  margin-top: auto;
  padding: 0 4px;
}

.pie-pos strong {
  font-family: var(--fuente-display);
  font-size: 1.05rem;
}

.pie-pos small {
  color: var(--texto-tenue);
  font-size: 0.75rem;
}

.pie-pos small.bajo {
  color: var(--aviso);
  font-weight: 700;
}

.contador {
  position: absolute;
  top: 2px;
  right: 2px;
  display: grid;
  place-items: center;
  min-width: 30px;
  height: 30px;
  padding: 0 6px;
  border-radius: var(--pildora);
  background: var(--cielo);
  color: var(--tinta);
  font-weight: 700;
  box-shadow: 0 2px 6px rgb(62 43 109 / 25%);
}

.ticket-pos {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-height: 0;
  padding: 20px;
  background: var(--papel);
  border-left: 1px solid var(--borde);
}

.ticket-pos h2 {
  margin: 0;
  font-size: 1.5rem;
}

.ticket-vacio {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: var(--tinta-40);
}

.lineas {
  flex: 1;
  margin: 0;
  padding: 0;
  list-style: none;
  overflow-y: auto;
}

.lineas li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-bottom: 1px solid var(--lavanda-100);
  font-size: 0.92rem;
}

.lineas .tenue {
  font-size: 0.78rem;
}

.lineas .paso-cantidad button {
  width: 30px;
  height: 30px;
}

.importe {
  min-width: 76px;
  text-align: right;
}

.extras {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.extras .entrada {
  min-height: 42px;
}

.descuento {
  display: flex;
  gap: 8px;
}

.alternar {
  display: flex;
  padding: 3px;
  border-radius: var(--radio);
  background: var(--lavanda-100);
}

.alternar button {
  width: 40px;
  border: 0;
  border-radius: 12px;
  background: transparent;
  font-weight: 700;
  cursor: pointer;
}

.alternar button.activo {
  background: var(--tinta);
  color: var(--crema);
}

.totales {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-top: 12px;
  border-top: 2px dashed var(--borde);
  color: var(--texto-suave);
}

.total-pos {
  margin-top: 4px;
  color: var(--tinta);
  font-weight: 700;
}

.total-pos strong {
  font-family: var(--fuente-display);
  font-size: 2.2rem;
  line-height: 1;
}

.cobrar {
  min-height: 64px;
  font-size: 1.2rem;
}

kbd {
  padding: 2px 6px;
  border-radius: 6px;
  background: rgb(62 43 109 / 14%);
  font: 600 0.75rem var(--fuente);
}

.exito {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.cambio-grande {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  padding: 10px 18px;
  border-radius: var(--radio-lg);
  background: var(--exito-50);
  color: var(--exito);
}

.cambio-grande strong {
  font-family: var(--fuente-display);
  font-size: 2rem;
  line-height: 1.1;
}

.cambio-grande .etiqueta {
  color: var(--exito);
  font-size: 0.62rem;
}

.vista-ticket {
  max-height: 46dvh;
  overflow-y: auto;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
}

@media (max-width: 960px) {
  .pos {
    grid-template-columns: 1fr;
    grid-template-rows: auto 1fr auto;
    height: auto;
    min-height: 100dvh;
    overflow: visible;
  }

  .barra-pos {
    flex-wrap: wrap;
  }

  .acciones {
    flex-wrap: wrap;
  }

  .catalogo-pos {
    overflow: visible;
  }

  .rejilla-pos {
    overflow: visible;
  }

  .ticket-pos {
    position: sticky;
    bottom: 0;
    border-left: 0;
    border-top: 1px solid var(--borde);
    box-shadow: 0 -12px 32px -16px rgb(62 43 109 / 30%);
  }

  .lineas {
    max-height: 30dvh;
  }
}
</style>
