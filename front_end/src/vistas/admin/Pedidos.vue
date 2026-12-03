<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../../api.js'
import { avisar, confirmar } from '../../estado/avisos.js'
import { aCentavos, aPesos, dinero, ESTADOS, fecha, METODOS } from '../../formato.js'
import { porUbicacion } from '../../ubicaciones.js'
import Icono from '../../componentes/Icono.vue'
import HojaSurtido from './HojaSurtido.vue'

const route = useRoute()
const router = useRouter()
const pedidos = ref([])
const cargando = ref(true)
const elegido = ref(null)
const busqueda = ref(route.query.q || '')
const cambiando = ref(false)
const surtiendo = ref(false)
// Los artículos en el orden en que se abren las cajas.
const articulosEnOrden = computed(() => [...(elegido.value?.articulos || [])].sort(porUbicacion))
// Costo del envío en pesos mientras se edita en el detalle.
const envioEditado = ref('')
const editandoEnvio = ref(false)

watch(elegido, (p) => {
  editandoEnvio.value = !!p?.envioPorConfirmar
  envioEditado.value = p && !p.envioPorConfirmar ? aPesos(p.envio) : ''
})

const puedeFijarEnvio = (p) => p.canal === 'web' && p.entrega === 'envio' && !['cancelado', 'entregado'].includes(p.estado)

async function fijarEnvio() {
  const envio = aCentavos(envioEditado.value)
  if (!Number.isFinite(envio) || envio < 0) {
    avisar('Escribe el costo del envío (0 = gratis).', 'error')
    return
  }
  try {
    const p = await api(`/admin/pedidos/${elegido.value.id}/envio`, { metodo: 'PATCH', datos: { envio } })
    const i = pedidos.value.findIndex((x) => x.id === p.id)
    if (i !== -1) pedidos.value[i] = p
    elegido.value = p
    avisar(`Envío fijado: nuevo total ${dinero(p.total)}.`)
  } catch (e) {
    avisar(e.campos?.envio || e.message, 'error')
  }
}

const canal = computed(() => route.query.canal || '')
const estado = computed(() => route.query.estado || '')

// Siguiente paso natural de un pedido web.
const SIGUIENTE = {
  pendiente: { estado: 'confirmado', texto: 'Confirmar pedido' },
  confirmado: { estado: 'enviado', texto: 'Marcar enviado / listo' },
  enviado: { estado: 'entregado', texto: 'Marcar entregado' },
}

function filtrar(cambios) {
  router.replace({ query: { ...route.query, ...cambios } })
}

let temporizador
watch(busqueda, (q) => {
  clearTimeout(temporizador)
  temporizador = setTimeout(() => filtrar({ q: q || undefined }), 300)
})

async function cargar() {
  cargando.value = true
  const params = new URLSearchParams()
  if (canal.value) params.set('canal', canal.value)
  if (estado.value) params.set('estado', estado.value)
  if (route.query.q) params.set('q', route.query.q)
  try {
    pedidos.value = await api(`/admin/pedidos?${params}`)
  } catch (e) {
    avisar(e.message, 'error')
  }
  cargando.value = false
}

watch(() => route.query, cargar, { immediate: true })

async function cambiarEstado(nuevo) {
  if (nuevo === 'cancelado') {
    const ok = await confirmar({
      titulo: `¿Cancelar ${elegido.value.folio}?`,
      texto: 'Las piezas vuelven al inventario. Esto no se puede deshacer.',
      aceptar: 'Cancelar pedido',
      peligro: true,
    })
    if (!ok) return
  }
  cambiando.value = true
  try {
    const actualizado = await api(`/admin/pedidos/${elegido.value.id}/estado`, { metodo: 'PATCH', datos: { estado: nuevo } })
    elegido.value = actualizado
    pedidos.value = pedidos.value.map((p) => (p.id === actualizado.id ? actualizado : p))
    avisar(`${actualizado.folio}: ${ESTADOS[actualizado.estado].toLowerCase()}.`)
  } catch (e) {
    avisar(e.message, 'error')
  } finally {
    cambiando.value = false
  }
}

function whatsapp(p) {
  const numero = p.cliente.telefono.replace(/\D/g, '')
  const completo = numero.length === 10 ? `52${numero}` : numero
  const texto = `¡Hola, ${p.cliente.nombre.split(' ')[0]}! Te escribimos de Mikha Store por tu pedido ${p.folio}.`
  return `https://wa.me/${completo}?text=${encodeURIComponent(texto)}`
}

const piezas = (p) => p.articulos.reduce((n, a) => n + a.cantidad, 0)
</script>

<template>
  <span class="etiqueta">Pedidos y ventas</span>
  <h1 class="raya">Pedidos</h1>

  <div class="fila envuelve entre filtros">
    <div class="fila envuelve">
      <button class="chip" :class="{ activo: !canal }" type="button" @click="filtrar({ canal: undefined })">Todos</button>
      <button class="chip" :class="{ activo: canal === 'web' }" type="button" @click="filtrar({ canal: 'web' })">En línea</button>
      <button class="chip" :class="{ activo: canal === 'pos' }" type="button" @click="filtrar({ canal: 'pos' })">Mostrador</button>
      <select class="entrada pildora estado-select" :value="estado" aria-label="Estado" @change="filtrar({ estado: $event.target.value || undefined })">
        <option value="">Cualquier estado</option>
        <option v-for="(nombre, clave) in ESTADOS" :key="clave" :value="clave">{{ nombre }}</option>
      </select>
    </div>
    <input v-model="busqueda" type="search" class="entrada pildora buscar" placeholder="Folio, cliente o teléfono" aria-label="Buscar pedidos" />
  </div>

  <div class="tarjeta">
    <div v-if="cargando" class="vacio"><span class="cargando" /></div>
    <p v-else-if="!pedidos.length" class="vacio">No hay pedidos con estos filtros.</p>
    <div v-else class="tabla-envoltura">
      <table class="tabla">
        <thead>
          <tr><th>Folio</th><th>Fecha</th><th>Canal</th><th>Cliente</th><th>Pago</th><th class="der">Total</th><th>Estado</th></tr>
        </thead>
        <tbody>
          <tr v-for="p in pedidos" :key="p.id" class="clic" @click="elegido = p">
            <td><strong>{{ p.folio }}</strong></td>
            <td class="num tenue">{{ fecha(p.creadoEn) }}</td>
            <td><span class="insignia" :class="p.canal === 'web' ? 'cielo' : 'violeta'">{{ p.canal === 'web' ? 'En línea' : 'Mostrador' }}</span></td>
            <td>{{ p.cliente.nombre || '—' }}<div v-if="p.cliente.telefono" class="tenue chico">{{ p.cliente.telefono }}</div></td>
            <td>{{ METODOS[p.metodoPago] }}</td>
            <td class="der num"><strong>{{ dinero(p.total) }}</strong></td>
            <td>
              <span class="insignia" :class="`estado-${p.estado}`">{{ ESTADOS[p.estado] }}</span>
              <span v-if="p.envioPorConfirmar" class="insignia aviso por-acordar-fila">Envío por acordar</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div v-if="elegido" class="velo" @click.self="elegido = null" @keydown.esc="elegido = null">
    <aside class="panel-lateral detalle" role="dialog" aria-modal="true" :aria-label="`Pedido ${elegido.folio}`">
      <header class="fila entre">
        <div>
          <span class="etiqueta">{{ elegido.canal === 'web' ? 'Pedido en línea' : 'Venta de mostrador' }}</span>
          <h2>{{ elegido.folio }}</h2>
        </div>
        <button class="boton fantasma icono" type="button" aria-label="Cerrar" @click="elegido = null"><Icono nombre="cerrar" /></button>
      </header>

      <div class="cuerpo">
        <div class="fila envuelve">
          <span class="insignia" :class="`estado-${elegido.estado}`">{{ ESTADOS[elegido.estado] }}</span>
          <span class="tenue">{{ fecha(elegido.creadoEn) }}</span>
        </div>

        <section v-if="elegido.cliente.nombre || elegido.cajero">
          <h4>{{ elegido.canal === 'web' ? 'Cliente' : 'Venta' }}</h4>
          <p v-if="elegido.cliente.nombre"><strong>{{ elegido.cliente.nombre }}</strong></p>
          <p v-if="elegido.cliente.telefono">{{ elegido.cliente.telefono }}</p>
          <p v-if="elegido.cliente.email">{{ elegido.cliente.email }}</p>
          <p v-if="elegido.cajero" class="tenue">Cobró: {{ elegido.cajero }}</p>
          <a v-if="elegido.cliente.telefono" :href="whatsapp(elegido)" target="_blank" rel="noopener" class="boton violeta chico" style="margin-top: 8px">
            <Icono nombre="whatsapp" :tam="16" /> WhatsApp
          </a>
        </section>

        <section v-if="elegido.canal === 'web'">
          <h4>Entrega</h4>
          <p v-if="elegido.entrega === 'envio'">
            <Icono nombre="envio" :tam="16" /> Envío a domicilio<template v-if="elegido.localidad"> · <strong>{{ elegido.localidad }}</strong></template>
          </p>
          <p v-if="elegido.envioPorConfirmar" class="insignia aviso">Localidad fuera de la lista: acuerda el costo y fíjalo abajo</p>
          <p v-else><Icono nombre="tienda" :tam="16" /> Recoge en tienda</p>
          <p v-if="elegido.direccion" class="direccion">{{ elegido.direccion }}</p>
        </section>

        <section v-if="elegido.notas">
          <h4>Notas</h4>
          <p class="direccion">{{ elegido.notas }}</p>
        </section>

        <section>
          <h4>Artículos · {{ piezas(elegido) }} pzas</h4>
          <ul class="articulos">
            <li v-for="(a, i) in articulosEnOrden" :key="i">
              <span v-if="a.ubicacion" class="insignia tinta num caja-articulo">{{ a.ubicacion }}</span>
              <span class="crece">{{ a.nombre }} <span class="tenue">× {{ a.cantidad }}</span><small class="tenue sku">{{ a.sku }}</small></span>
              <span class="num">{{ dinero(a.importe) }}</span>
            </li>
          </ul>
          <div class="fila entre"><span class="suave">Subtotal</span><span class="num">{{ dinero(elegido.subtotal) }}</span></div>
          <div v-if="elegido.descuento" class="fila entre"><span class="suave">Descuento</span><span class="num">−{{ dinero(elegido.descuento) }}</span></div>
          <div v-if="elegido.canal === 'web'" class="fila entre">
            <span class="suave">Envío</span>
            <span class="fila envio-valor">
              <span class="num" :class="{ 'por-acordar': elegido.envioPorConfirmar }">
                {{ elegido.envioPorConfirmar ? 'Por acordar' : elegido.envio ? dinero(elegido.envio) : 'Gratis' }}
              </span>
              <button v-if="puedeFijarEnvio(elegido) && !editandoEnvio" class="boton fantasma chico" type="button" @click="editandoEnvio = true">
                <Icono nombre="editar" :tam="14" /> Cambiar
              </button>
            </span>
          </div>
          <form v-if="puedeFijarEnvio(elegido) && editandoEnvio" class="fijar-envio" @submit.prevent="fijarEnvio">
            <label class="campo crece">
              <span>Costo del envío ($)</span>
              <input v-model="envioEditado" class="entrada num" inputmode="decimal" placeholder="0.00" />
            </label>
            <button class="boton chico" type="submit">Guardar</button>
            <button v-if="!elegido.envioPorConfirmar" class="boton fantasma chico" type="button" @click="editandoEnvio = false">Cancelar</button>
          </form>
          <div class="fila entre total"><span>Total · {{ METODOS[elegido.metodoPago] }}</span><strong class="num">{{ dinero(elegido.total) }}</strong></div>
          <div v-if="elegido.cambio !== null" class="fila entre tenue"><span>Recibido {{ dinero(elegido.pagoRecibido) }}</span><span>Cambio {{ dinero(elegido.cambio) }}</span></div>
        </section>
      </div>

      <footer v-if="elegido.estado !== 'cancelado' && elegido.estado !== 'entregado'" class="acciones">
        <button class="boton suave ancho" type="button" @click="surtiendo = true">
          <Icono nombre="imprimir" :tam="18" /> Lista para surtir
        </button>
        <button
          v-if="SIGUIENTE[elegido.estado]"
          class="boton ancho"
          type="button"
          :disabled="cambiando"
          @click="cambiarEstado(SIGUIENTE[elegido.estado].estado)"
        >
          <Icono nombre="check" :tam="18" /> {{ SIGUIENTE[elegido.estado].texto }}
        </button>
        <button class="boton contorno ancho" type="button" :disabled="cambiando" @click="cambiarEstado('cancelado')">
          {{ elegido.canal === 'web' ? 'Cancelar pedido' : 'Cancelar venta (devolución)' }}
        </button>
      </footer>
    </aside>
  </div>

  <HojaSurtido v-if="surtiendo && elegido" :pedido="elegido" @cerrar="surtiendo = false" />
</template>

<style scoped>
h1 {
  margin: 8px 0 24px;
}

.filtros {
  margin-bottom: 16px;
}

.estado-select {
  width: auto;
  min-height: 38px;
}

.buscar {
  width: 280px;
  min-height: 40px;
}

.chico {
  font-size: 0.8rem;
}

.detalle {
  width: min(480px, 100%);
}

.detalle > header {
  padding: 24px 24px 0;
}

.detalle h2 {
  margin: 4px 0 0;
}

.cuerpo {
  flex: 1;
  overflow-y: auto;
  padding: 16px 24px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.cuerpo h4 {
  margin: 0 0 6px;
  font-size: 0.72rem;
  font-family: var(--fuente);
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--texto-tenue);
}

.cuerpo p {
  margin: 0 0 2px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.envio-valor {
  gap: 4px;
}

.por-acordar {
  color: var(--aviso);
  font-weight: 700;
}

.por-acordar-fila {
  margin-left: 4px;
}

.caja-articulo {
  flex: none;
  margin-right: 8px;
}

.fijar-envio {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  margin: 6px 0 10px;
  padding: 12px;
  border-radius: var(--radio);
  background: var(--aviso-50);
}

.fijar-envio .entrada {
  min-height: 40px;
}

.direccion {
  white-space: pre-line;
  color: var(--texto-suave);
}

.articulos {
  margin: 0 0 10px;
  padding: 0;
  list-style: none;
}

.articulos li {
  display: flex;
  gap: 10px;
  padding: 8px 0;
  border-bottom: 1px solid var(--lavanda-100);
}

.sku {
  display: block;
  font-size: 0.75rem;
}

.cuerpo .fila {
  margin: 3px 0;
}

.total {
  font-weight: 700;
  margin-top: 6px !important;
}

.total strong {
  font-family: var(--fuente-display);
  font-size: 1.4rem;
}

.acciones {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px 24px 24px;
  border-top: 1px solid var(--borde);
  background: var(--lavanda-50);
}

@media (max-width: 640px) {
  .buscar {
    width: 100%;
  }
}
</style>
