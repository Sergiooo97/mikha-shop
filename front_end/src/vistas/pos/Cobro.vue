<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { aCentavos, dinero } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

const props = defineProps({ total: { type: Number, required: true }, enviando: Boolean, error: { type: String, default: '' } })
const emit = defineEmits(['cobrar', 'cerrar'])

const metodo = ref('efectivo')
const recibidoTexto = ref('')
const campoRecibido = ref(null)

const recibido = computed(() => aCentavos(recibidoTexto.value))
const cambio = computed(() => (Number.isFinite(recibido.value) ? recibido.value - props.total : NaN))
const listo = computed(() => metodo.value !== 'efectivo' || cambio.value >= 0)

// Billetes que más se reciben, sólo los que alcanzan a cubrir el total.
const rapidos = computed(() => {
  const billetes = [5000, 10000, 20000, 50000, 100000]
  const redondeo = Math.ceil(props.total / 1000) * 1000
  return [...new Set([props.total, redondeo, ...billetes.filter((b) => b > props.total)])].slice(0, 5)
})

function elegir(m) {
  metodo.value = m
  if (m === 'efectivo') nextTick(() => campoRecibido.value?.focus())
}

function rapido(centavos) {
  recibidoTexto.value = (centavos / 100).toFixed(2)
}

function confirmar() {
  if (!listo.value || props.enviando) return
  emit('cobrar', { metodoPago: metodo.value, pagoRecibido: metodo.value === 'efectivo' ? recibido.value : null })
}

onMounted(() => campoRecibido.value?.focus())

const METODOS = [
  { clave: 'efectivo', nombre: 'Efectivo', icono: 'dinero' },
  { clave: 'tarjeta', nombre: 'Tarjeta', icono: 'tarjeta' },
  { clave: 'transferencia', nombre: 'Transferencia', icono: 'banco' },
]
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <form class="dialogo" role="dialog" aria-modal="true" aria-label="Cobrar" @submit.prevent="confirmar">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">Cobrar</span>
      <p class="a-cobrar num">{{ dinero(total) }}</p>

      <div class="metodos" role="radiogroup" aria-label="Forma de pago">
        <button
          v-for="m in METODOS"
          :key="m.clave"
          type="button"
          role="radio"
          class="metodo"
          :class="{ activo: metodo === m.clave }"
          :aria-checked="metodo === m.clave"
          @click="elegir(m.clave)"
        >
          <Icono :nombre="m.icono" :tam="26" />
          {{ m.nombre }}
        </button>
      </div>

      <template v-if="metodo === 'efectivo'">
        <label class="campo">
          <span>Recibido</span>
          <input ref="campoRecibido" v-model="recibidoTexto" class="entrada recibido num" inputmode="decimal" placeholder="0.00" />
        </label>
        <div class="fila envuelve rapidos">
          <button v-for="r in rapidos" :key="r" type="button" class="chip num" @click="rapido(r)">{{ r === total ? 'Exacto' : dinero(r) }}</button>
        </div>
        <div class="cambio" :class="{ falta: cambio < 0 }">
          <span>{{ cambio < 0 ? 'Falta' : 'Cambio' }}</span>
          <strong class="num">{{ Number.isFinite(cambio) ? dinero(Math.abs(cambio)) : '—' }}</strong>
        </div>
      </template>
      <p v-else class="suave nota">
        {{ metodo === 'tarjeta' ? 'Cobra en la terminal y confirma cuando salga aprobado.' : 'Confirma cuando veas la transferencia en la cuenta.' }}
      </p>

      <p v-if="error" class="alerta" role="alert">{{ error }}</p>

      <button class="boton grande ancho" type="submit" :disabled="!listo || enviando">
        <Icono nombre="check" /> {{ enviando ? 'Registrando…' : 'Confirmar cobro' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.a-cobrar {
  margin: 4px 0 20px;
  font-family: var(--fuente-display);
  font-weight: 700;
  font-size: 3rem;
  line-height: 1;
  color: var(--cielo-texto);
}

.metodos {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 20px;
}

.metodo {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 14px 8px;
  border: 2px solid var(--borde);
  border-radius: var(--radio-lg);
  background: #fff;
  font-weight: 700;
  cursor: pointer;
}

.metodo.activo {
  border-color: var(--cielo-300);
  background: var(--cielo-50);
  color: var(--cielo-texto);
}

.recibido {
  min-height: 60px;
  font-size: 1.6rem;
  font-weight: 700;
}

.rapidos {
  margin: 12px 0 16px;
  gap: 8px;
}

.cambio {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-radius: var(--radio-lg);
  background: var(--exito-50);
  color: var(--exito);
  font-weight: 700;
  margin-bottom: 18px;
}

.cambio strong {
  font-family: var(--fuente-display);
  font-size: 1.8rem;
}

.cambio.falta {
  background: var(--peligro-50);
  color: var(--peligro);
}

.nota {
  margin: 0 0 18px;
}

.alerta {
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--peligro-50);
  color: var(--peligro);
  font-weight: 600;
}
</style>
