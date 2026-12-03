<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../../api.js'
import { ahorro, carrito, conEnvioGratis, piezas, ponerAlDia, rebajaPorPieza, subtotal, vaciar } from '../../estado/carrito.js'
import { cargarConfig, refrescarConfig } from '../../estado/tienda.js'
import { dinero } from '../../formato.js'
import FotoProducto from '../../componentes/FotoProducto.vue'
import Icono from '../../componentes/Icono.vue'

const router = useRouter()
// null hasta que llega: antes de eso no se sabe si el envío es gratis.
const config = ref(null)
const enviando = ref(false)
const error = ref('')
const errores = ref({})

const CLAVE_DATOS = 'mikha.cliente'
let guardados = {}
try {
  guardados = JSON.parse(localStorage.getItem(CLAVE_DATOS) || '{}')
} catch {
  guardados = {}
}

const form = reactive({
  nombre: guardados.nombre || '',
  telefono: guardados.telefono || '',
  email: guardados.email || '',
  entrega: 'envio',
  direccion: guardados.direccion || '',
  // Id de la localidad, 'otra' (se cotiza aparte) o '' sin elegir.
  zonaId: guardados.zonaId ?? '',
  localidad: guardados.localidad || '',
  notas: '',
  metodoPago: 'transferencia',
})

// Lo mismo que calcula el servidor; el total final siempre lo pone él.
const zonas = computed(() => config.value?.zonas || [])
const zona = computed(() => zonas.value.find((z) => z.id === Number(form.zonaId)) || null)
const otraLocalidad = computed(() => form.zonaId === 'otra')
const porMonto = computed(() => !!config.value?.envioGratisDesde && subtotal.value >= config.value.envioGratisDesde)
const envioGratis = computed(() => conEnvioGratis.value || porMonto.value)
const desdeCosto = computed(() => (zonas.value.length ? Math.min(...zonas.value.map((z) => z.costo)) : null))

/** null: falta elegir; 'acordar': otra localidad; número: costo. */
const envio = computed(() => {
  if (form.entrega !== 'envio') return 0
  if (otraLocalidad.value) return 'acordar'
  if (!zona.value) return null
  return envioGratis.value ? 0 : zona.value.costo
})
const faltaParaGratis = computed(() =>
  config.value?.envioGratisDesde && !conEnvioGratis.value ? Math.max(0, config.value.envioGratisDesde - subtotal.value) : 0,
)
const total = computed(() => subtotal.value + (typeof envio.value === 'number' ? envio.value : 0))
const textoEnvio = computed(() => {
  if (envio.value === null) return 'Elige tu localidad'
  if (envio.value === 'acordar') return 'Por acordar'
  return envio.value ? dinero(envio.value) : 'Gratis'
})

onMounted(async () => {
  const [cfg] = await Promise.all([cargarConfig(), ponerAlDia()])
  if (cfg) config.value = cfg
  // La lista guardada puede tener unas horas: al pagar, precios de envío al día.
  const fresca = await refrescarConfig()
  if (fresca) config.value = fresca
})

async function pedir() {
  error.value = ''
  errores.value = {}
  enviando.value = true
  try {
    const pedido = await api('/tienda/pedidos', {
      metodo: 'POST',
      datos: {
        cliente: { nombre: form.nombre, telefono: form.telefono, email: form.email },
        entrega: form.entrega,
        zonaId: form.zonaId === 'otra' ? 'otra' : Number(form.zonaId) || null,
        localidad: form.localidad,
        direccion: form.direccion,
        notas: form.notas,
        metodoPago: form.metodoPago,
        articulos: carrito.articulos.map((a) => ({ productoId: a.productoId, cantidad: a.cantidad })),
      },
    })
    try {
      localStorage.setItem(
        CLAVE_DATOS,
        JSON.stringify({ nombre: form.nombre, telefono: form.telefono, email: form.email, direccion: form.direccion, zonaId: form.zonaId, localidad: form.localidad }),
      )
      // El servidor no guarda el precio anterior: el ahorro viaja con la confirmación.
      sessionStorage.setItem(`mikha.pedido.${pedido.folio}`, JSON.stringify({ ...pedido, ahorroOfertas: ahorro.value }))
    } catch {
      // Sin almacenamiento: la confirmación mostrará sólo el folio.
    }
    vaciar()
    router.replace({ name: 'confirmacion', params: { folio: pedido.folio } })
  } catch (e) {
    error.value = e.message
    errores.value = e.campos || {}
    // Si algo se agotó o cambió una localidad mientras tanto, se pone al día.
    ponerAlDia()
    if (errores.value.zonaId) refrescarConfig(0).then((c) => c && (config.value = c))
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <section class="contenedor pagar">
    <span class="etiqueta">Finalizar compra</span>
    <h1 class="raya">Ya casi es tuyo</h1>

    <div v-if="!carrito.articulos.length" class="vacio">
      <p>Tu carrito está vacío.</p>
      <RouterLink :to="{ name: 'catalogo' }" class="boton">Ir al catálogo</RouterLink>
    </div>

    <form v-else class="rejilla" novalidate @submit.prevent="pedir">
      <div class="columna pasos">
        <fieldset class="tarjeta relleno">
          <legend class="paso"><span>1</span> Tus datos</legend>
          <div class="rejilla-form">
            <label class="campo completo" :class="{ error: errores.nombre }">
              <span>Nombre completo</span>
              <input v-model="form.nombre" class="entrada" autocomplete="name" required maxlength="120" />
              <small v-if="errores.nombre" class="mensaje-error">{{ errores.nombre }}</small>
            </label>
            <label class="campo" :class="{ error: errores.telefono }">
              <span>Teléfono (WhatsApp)</span>
              <input v-model="form.telefono" class="entrada" type="tel" autocomplete="tel" inputmode="tel" required maxlength="30" />
              <small v-if="errores.telefono" class="mensaje-error">{{ errores.telefono }}</small>
            </label>
            <label class="campo" :class="{ error: errores.email }">
              <span>Correo <span class="tenue">(opcional)</span></span>
              <input v-model="form.email" class="entrada" type="email" autocomplete="email" maxlength="180" />
              <small v-if="errores.email" class="mensaje-error">{{ errores.email }}</small>
            </label>
          </div>
        </fieldset>

        <fieldset class="tarjeta relleno">
          <legend class="paso"><span>2</span> Entrega</legend>
          <div class="opciones">
            <label class="opcion">
              <input v-model="form.entrega" type="radio" value="envio" />
              <strong><Icono nombre="envio" :tam="18" /> Envío a domicilio</strong>
              <small>{{ !config ? 'Calculando…' : envioGratis ? 'Gratis en este pedido' : desdeCosto !== null ? `Desde ${dinero(desdeCosto)}` : 'Lo acordamos contigo' }}</small>
            </label>
            <label class="opcion">
              <input v-model="form.entrega" type="radio" value="recoger" />
              <strong><Icono nombre="tienda" :tam="18" /> Recoger en tienda</strong>
              <small>Sin costo</small>
            </label>
          </div>
          <template v-if="form.entrega === 'envio'">
            <label class="campo" :class="{ error: errores.zonaId }" style="margin-top: 16px">
              <span>¿A qué localidad lo enviamos?</span>
              <select v-model="form.zonaId" class="entrada">
                <option value="" disabled>Elige tu localidad</option>
                <option v-for="z in zonas" :key="z.id" :value="z.id">
                  {{ z.nombre }} — {{ envioGratis || !z.costo ? 'gratis' : dinero(z.costo) }}
                </option>
                <option value="otra">Otra localidad cercana (te cotizamos)</option>
              </select>
              <small v-if="errores.zonaId" class="mensaje-error">{{ errores.zonaId }}</small>
            </label>
            <label v-if="otraLocalidad" class="campo" :class="{ error: errores.localidad }" style="margin-top: 12px">
              <span>¿Cuál localidad?</span>
              <input v-model="form.localidad" class="entrada" maxlength="80" placeholder="Por ejemplo: Muxupip" />
              <small v-if="errores.localidad" class="mensaje-error">{{ errores.localidad }}</small>
            </label>
            <p v-if="otraLocalidad" class="aviso-envio">
              <Icono nombre="whatsapp" :tam="16" /> Te escribimos por WhatsApp con el costo del envío antes de mandarlo. Mientras, tu pedido
              queda apartado.
            </p>
            <p v-if="conEnvioGratis" class="aviso-envio gratis"><Icono nombre="envio" :tam="16" /> Tu pedido lleva un producto con envío gratis.</p>
          </template>
          <label v-if="form.entrega === 'envio'" class="campo" :class="{ error: errores.direccion }" style="margin-top: 16px">
            <span>Dirección completa</span>
            <textarea v-model="form.direccion" class="entrada" autocomplete="street-address" placeholder="Calle y número, colonia, código postal, ciudad y referencias" maxlength="500" />
            <small v-if="errores.direccion" class="mensaje-error">{{ errores.direccion }}</small>
          </label>
          <p v-if="form.entrega === 'envio' && !otraLocalidad && faltaParaGratis > 0" class="ayuda" style="margin-top: 10px">
            Agrega {{ dinero(faltaParaGratis) }} más y tu envío es gratis.
          </p>
        </fieldset>

        <fieldset class="tarjeta relleno">
          <legend class="paso"><span>3</span> Pago</legend>
          <div class="opciones">
            <label class="opcion">
              <input v-model="form.metodoPago" type="radio" value="transferencia" />
              <strong><Icono nombre="banco" :tam="18" /> Transferencia</strong>
              <small>Te enviamos los datos al confirmar</small>
            </label>
            <label class="opcion">
              <input v-model="form.metodoPago" type="radio" value="efectivo" />
              <strong><Icono nombre="dinero" :tam="18" /> Efectivo</strong>
              <small>{{ form.entrega === 'envio' ? 'Al recibir tu pedido' : 'Al recoger en tienda' }}</small>
            </label>
          </div>
          <label class="campo" style="margin-top: 16px">
            <span>Notas <span class="tenue">(opcional)</span></span>
            <textarea v-model="form.notas" class="entrada" placeholder="¿Es para regalo? ¿Algún detalle que debamos saber?" maxlength="500" />
          </label>
        </fieldset>
      </div>

      <aside class="tarjeta relleno resumen">
        <h3>Tu pedido</h3>
        <ul class="lista">
          <li v-for="a in carrito.articulos" :key="a.productoId">
            <FotoProducto class="mini" :imagen="a.imagen" :nombre="a.nombre" :color="a.color" />
            <span class="crece">{{ a.nombre }} <span class="tenue">× {{ a.cantidad }}</span></span>
            <span class="importe num">
              {{ dinero(a.precio * a.cantidad) }}
              <s v-if="rebajaPorPieza(a)" class="tenue">{{ dinero(a.precioAnterior * a.cantidad) }}</s>
            </span>
          </li>
        </ul>
        <hr class="separador" />
        <template v-if="ahorro">
          <div class="fila entre"><span class="suave">Precio regular ({{ piezas }})</span><span class="num suave">{{ dinero(subtotal + ahorro) }}</span></div>
          <div class="fila entre descuento"><span>Descuento por ofertas</span><strong class="num">−{{ dinero(ahorro) }}</strong></div>
          <div class="fila entre"><span class="suave">Subtotal</span><span class="num">{{ dinero(subtotal) }}</span></div>
        </template>
        <div v-else class="fila entre"><span class="suave">Subtotal ({{ piezas }})</span><span class="num">{{ dinero(subtotal) }}</span></div>
        <div class="fila entre">
          <span class="suave">Envío<template v-if="form.entrega === 'envio' && (zona || (otraLocalidad && form.localidad))"> · {{ zona?.nombre || form.localidad }}</template></span>
          <span class="num" :class="{ tenue: envio === null }">{{ textoEnvio }}</span>
        </div>
        <hr class="separador" />
        <div class="fila entre total"><span>Total</span><strong class="num">{{ dinero(total) }}</strong></div>
        <p v-if="envio === 'acordar'" class="ayuda">Más el envío, que acordamos contigo por WhatsApp.</p>
        <p v-if="ahorro" class="ahorras"><Icono nombre="oferta" :tam="16" /> ¡Te ahorras {{ dinero(ahorro) }} con las ofertas!</p>

        <p v-if="error" class="alerta" role="alert">{{ error }}</p>

        <button class="boton grande ancho" type="submit" :disabled="enviando || !config">
          <span v-if="enviando" class="cargando" style="border-color: rgb(62 43 109 / 25%); border-top-color: var(--tinta)" />
          {{ enviando ? 'Enviando pedido…' : 'Confirmar pedido' }}
        </button>
        <p class="ayuda centro" style="margin-top: 10px">Apartamos tus productos al confirmar. Te contactaremos por WhatsApp.</p>
      </aside>
    </form>
  </section>
</template>

<style scoped>
.pagar {
  padding-top: 40px;
}

.rejilla {
  display: grid;
  grid-template-columns: 1.5fr 1fr;
  gap: 28px;
  align-items: start;
  margin-top: 28px;
}

.pasos {
  gap: 20px;
}

fieldset {
  margin: 0;
  min-width: 0;
}

.paso {
  /* Un legend flotante deja de montarse sobre el borde de la tarjeta. */
  float: left;
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0;
  margin-bottom: 18px;
  font-family: var(--fuente-display);
  font-weight: 600;
  font-size: 1.25rem;
}

.paso + * {
  clear: both;
}

.paso span {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 11px;
  background: var(--cielo);
  color: var(--tinta);
  font-size: 1rem;
}

.opcion strong {
  display: flex;
  align-items: center;
  gap: 8px;
}

.resumen {
  position: sticky;
  top: 100px;
}

.lista {
  margin: 0;
  padding: 0;
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 300px;
  overflow-y: auto;
}

.lista li {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 0.92rem;
}

.mini {
  width: 44px;
  flex: none;
  border-radius: 12px;
}

.resumen .fila {
  margin: 6px 0;
}

.importe {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  line-height: 1.25;
}

.importe s {
  font-size: 0.78rem;
}

.descuento {
  color: var(--rosa-texto);
}

.aviso-envio {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin: 12px 0 0;
  padding: 10px 14px;
  border-radius: var(--radio-sm);
  background: var(--cielo-50);
  color: var(--cielo-texto);
  font-size: 0.88rem;
  font-weight: 600;
}

.aviso-envio svg {
  flex: none;
  margin-top: 2px;
}

.aviso-envio.gratis {
  background: var(--exito-50);
  color: var(--exito);
}

.ahorras {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 12px 0 0;
  padding: 8px 12px;
  border-radius: var(--radio-sm);
  background: var(--rosa);
  color: var(--rosa-texto);
  font-size: 0.9rem;
  font-weight: 700;
}

.total {
  font-size: 1.1rem;
  font-weight: 700;
}

.total strong {
  font-family: var(--fuente-display);
  font-size: 1.7rem;
}

.alerta {
  margin: 16px 0 0;
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--peligro-50);
  color: var(--peligro);
  font-weight: 600;
}

.resumen .boton {
  margin-top: 18px;
}

@media (max-width: 900px) {
  .rejilla {
    grid-template-columns: 1fr;
  }

  .resumen {
    position: static;
  }
}
</style>
