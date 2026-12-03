<script setup>
import { ref, watch } from 'vue'
import { api } from '../../api.js'
import { dinero, hoyISO, METODOS } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

const emit = defineEmits(['cerrar'])
const dia = ref(hoyISO())
const corte = ref(null)
const error = ref('')
const imprimir = () => window.print()

watch(
  dia,
  async (valor) => {
    error.value = ''
    try {
      corte.value = await api(`/pos/corte?fecha=${valor}`)
    } catch (e) {
      error.value = e.message
    }
  },
  { immediate: true },
)
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo hoja-corte imprimible" role="dialog" aria-modal="true" aria-label="Corte de caja">
      <button class="boton fantasma icono cerrar no-imprimir" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">Corte de caja</span>
      <h2 class="raya">{{ corte?.alcance === 'tienda' ? 'Toda la tienda' : 'Mi caja' }}</h2>

      <label class="campo no-imprimir" style="max-width: 220px; margin-bottom: 18px">
        <span>Día</span>
        <input v-model="dia" type="date" class="entrada" :max="hoyISO()" />
      </label>

      <p v-if="error" class="alerta">{{ error }}</p>
      <template v-else-if="corte">
        <div class="cifras">
          <div>
            <span class="etiqueta">Vendido</span>
            <strong class="num">{{ dinero(corte.total) }}</strong>
          </div>
          <div>
            <span class="etiqueta">Ventas</span>
            <strong class="num">{{ corte.ventas }}</strong>
          </div>
          <div>
            <span class="etiqueta">Piezas</span>
            <strong class="num">{{ corte.piezas }}</strong>
          </div>
        </div>

        <table class="tabla">
          <thead>
            <tr><th>Forma de pago</th><th class="der">Ventas</th><th class="der">Total</th></tr>
          </thead>
          <tbody>
            <tr v-for="(m, clave) in corte.porMetodo" :key="clave">
              <td>{{ METODOS[clave] }}</td>
              <td class="der num">{{ m.ventas }}</td>
              <td class="der num"><strong>{{ dinero(m.total) }}</strong></td>
            </tr>
          </tbody>
        </table>
        <p class="ayuda" style="margin-top: 12px">
          Efectivo esperado en caja: <strong class="num">{{ dinero(corte.porMetodo.efectivo.total) }}</strong> (más el fondo inicial).
          <template v-if="corte.descuentos"> Descuentos otorgados: {{ dinero(corte.descuentos) }}.</template>
        </p>

        <template v-if="corte.alcance === 'tienda' && corte.porCajero.length">
          <h3 style="margin-top: 24px">Por cajero</h3>
          <table class="tabla">
            <tbody>
              <tr v-for="c in corte.porCajero" :key="c.nombre">
                <td>{{ c.nombre }}</td>
                <td class="der num">{{ c.ventas }} ventas</td>
                <td class="der num"><strong>{{ dinero(c.total) }}</strong></td>
              </tr>
            </tbody>
          </table>
        </template>

        <div class="fila no-imprimir" style="justify-content: flex-end; margin-top: 24px">
          <button class="boton suave" type="button" @click="imprimir"><Icono nombre="imprimir" /> Imprimir</button>
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.cifras {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}

.cifras div {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 16px;
  border-radius: var(--radio-lg);
  background: var(--lavanda-50);
}

.cifras .etiqueta {
  font-size: 0.62rem;
  color: var(--texto-tenue);
}

.cifras strong {
  font-family: var(--fuente-display);
  font-size: 1.5rem;
}

.cifras div:first-child {
  background: var(--cielo);
  color: var(--tinta);
}

.cifras div:first-child .etiqueta {
  color: var(--tinta);
}

.alerta {
  padding: 12px 16px;
  border-radius: var(--radio);
  background: var(--peligro-50);
  color: var(--peligro);
}

@media print {
  .no-imprimir {
    display: none !important;
  }
}
</style>
