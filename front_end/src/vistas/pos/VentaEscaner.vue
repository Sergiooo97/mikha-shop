<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { dinero } from '../../formato.js'
import Escaner from '../../componentes/Escaner.vue'
import Icono from '../../componentes/Icono.vue'

/**
 * Venta con la cámara: pantalla completa en el celular, con la cámara arriba y
 * el ticket abajo. Cada etiqueta leída suma una pieza al mismo ticket de la
 * caja; «Cobrar» cierra la cámara y abre el cobro de siempre.
 */
const props = defineProps({
  lineas: { type: Array, required: true },
  total: { type: Number, required: true },
  piezas: { type: Number, required: true },
  alLeer: { type: Function, required: true },
})
const emit = defineEmits(['cambiar', 'cobrar', 'cerrar'])

// Lo último escaneado, arriba: es lo que se quiere revisar.
const recientes = computed(() => [...props.lineas].reverse())

function alTeclear(e) {
  if (e.key === 'Escape') emit('cerrar')
}

onMounted(() => {
  window.addEventListener('keydown', alTeclear)
  document.body.style.overflow = 'hidden'
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', alTeclear)
  document.body.style.overflow = ''
})
</script>

<template>
  <div class="venta-escaner" role="dialog" aria-modal="true" aria-label="Venta con cámara">
    <div class="columna">
      <header class="fila entre">
        <div>
          <span class="etiqueta">Punto de venta</span>
          <h2>Venta con cámara</h2>
        </div>
        <button class="boton fantasma claro icono" type="button" aria-label="Cerrar la cámara" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      </header>

      <Escaner :al-leer="alLeer" ayuda="Apunta a la etiqueta QR o al código de barras" />

      <section class="ticket">
        <p v-if="!lineas.length" class="vacio">
          Escanea el primer producto.<br />
          <small>Para otra pieza igual, retírala de la cámara y vuelve a acercarla, o usa +.</small>
        </p>
        <ul v-else class="lineas">
          <li v-for="l in recientes" :key="l.producto.id">
            <div class="crece">
              <strong>{{ l.producto.nombre }}</strong>
              <div class="tenue num">{{ dinero(l.producto.precio) }} · {{ l.producto.sku }}</div>
            </div>
            <div class="paso-cantidad">
              <button type="button" :aria-label="`Quitar uno de ${l.producto.nombre}`" @click="emit('cambiar', l, -1)">−</button>
              <span>{{ l.cantidad }}</span>
              <button type="button" :aria-label="`Agregar uno de ${l.producto.nombre}`" :disabled="l.cantidad >= l.producto.stock" @click="emit('cambiar', l, 1)">+</button>
            </div>
            <strong class="importe num">{{ dinero(l.producto.precio * l.cantidad) }}</strong>
          </li>
        </ul>
      </section>

      <footer>
        <div class="fila entre suma">
          <span>{{ piezas }} {{ piezas === 1 ? 'pieza' : 'piezas' }}</span>
          <strong class="num">{{ dinero(total) }}</strong>
        </div>
        <button class="boton grande ancho" type="button" :disabled="!lineas.length" @click="emit('cobrar')">Cobrar {{ dinero(total) }}</button>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.venta-escaner {
  position: fixed;
  inset: 0;
  z-index: 50;
  overflow-y: auto;
  background: var(--tinta);
  color: var(--crema);
  animation: aparecer 0.15s ease-out;
}

.columna {
  display: flex;
  flex-direction: column;
  gap: 14px;
  width: min(560px, 100%);
  min-height: 100dvh;
  margin: 0 auto;
  padding: max(14px, env(safe-area-inset-top)) 16px max(14px, env(safe-area-inset-bottom));
}

h2 {
  margin: 2px 0 0;
  font-size: 1.4rem;
}

.etiqueta {
  color: var(--cielo-300);
}

.claro {
  --b-texto: var(--crema);
  --b-hover: rgb(255 253 247 / 10%);
}

.ticket {
  flex: 1;
  min-height: 120px;
  padding: 4px 14px;
  border-radius: var(--radio-lg);
  background: var(--papel);
  color: var(--tinta);
}

.vacio {
  margin: 0;
  padding: 24px 8px;
  text-align: center;
  color: var(--texto-tenue);
}

.lineas {
  margin: 0;
  padding: 0;
  list-style: none;
}

.lineas li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-bottom: 1px solid var(--lavanda-100);
  font-size: 0.92rem;
}

.lineas li:last-child {
  border-bottom: 0;
}

.lineas li:first-child {
  animation: aparecer 0.25s ease-out;
}

.lineas .tenue {
  font-size: 0.78rem;
}

.paso-cantidad button {
  width: 34px;
  height: 34px;
}

.importe {
  min-width: 70px;
  text-align: right;
}

footer {
  position: sticky;
  bottom: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 10px 0 4px;
  background: var(--tinta);
}

.suma strong {
  font-family: var(--fuente-display);
  font-size: 2rem;
  line-height: 1;
}

footer .boton {
  min-height: 58px;
  font-size: 1.15rem;
}
</style>
