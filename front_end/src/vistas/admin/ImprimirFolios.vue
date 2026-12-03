<script setup>
import { computed, ref } from 'vue'
import HojaEtiquetas, { TAMANOS } from '../../componentes/HojaEtiquetas.vue'
import Icono from '../../componentes/Icono.vue'

/**
 * Reimprimir etiquetas de folios ya emitidos (sueltos o los de un filtro en
 * panel → Folios), por ejemplo los manuales, que no salieron de una hoja.
 */
const props = defineProps({
  codigos: { type: Array, required: true },
  contenedor: { type: Boolean, default: false },
})
const emit = defineEmits(['cerrar'])

const tamano = ref(props.contenedor ? 'grande' : 'mediana')
const espacioPrecio = ref(!props.contenedor)
const etiquetas = computed(() => props.codigos.map((folio) => ({ clave: folio, folio })))

const imprimir = () => window.print()
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo ancho" role="dialog" aria-modal="true" aria-label="Imprimir etiquetas">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">Folios</span>
      <h2 class="raya">{{ codigos.length === 1 ? `Etiqueta ${codigos[0]}` : `${codigos.length} etiquetas` }}</h2>

      <div class="fila entre envuelve barra-hoja">
        <select v-model="tamano" class="entrada pildora" aria-label="Tamaño de etiqueta">
          <option v-for="(nombre, clave) in TAMANOS" :key="clave" :value="clave">{{ nombre }}</option>
        </select>
        <div class="fila envuelve">
          <label v-if="!contenedor" class="casilla"><input v-model="espacioPrecio" type="checkbox" /> Espacio para el precio</label>
          <button class="boton" type="button" :disabled="!codigos.length" @click="imprimir"><Icono nombre="imprimir" :tam="18" /> Imprimir</button>
        </div>
      </div>
      <HojaEtiquetas :etiquetas="etiquetas" :tamano="tamano" :espacio-precio="espacioPrecio" />
    </div>
  </div>
</template>

<style scoped>
.barra-hoja {
  gap: 10px;
  margin: 8px 0 12px;
}

.barra-hoja select {
  width: auto;
  min-height: 40px;
}

@media print {
  .dialogo {
    max-height: none;
    overflow: visible;
    box-shadow: none;
  }
}
</style>
