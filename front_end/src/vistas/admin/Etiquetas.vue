<script setup>
import { computed, reactive, ref } from 'vue'
import HojaEtiquetas, { TAMANOS } from '../../componentes/HojaEtiquetas.vue'
import Icono from '../../componentes/Icono.vue'

/**
 * Etiquetas QR para pegar en cada pieza: el QR lleva el folio del producto
 * (su SKU, «P-00042»), que es lo que lee la cámara o un escáner en la caja.
 * Se elige cuántas de cada producto; «una por pieza» toma las existencias.
 */
const props = defineProps({ productos: { type: Array, required: true } })
const emit = defineEmits(['cerrar'])

const copias = reactive(Object.fromEntries(props.productos.map((p) => [p.id, 1])))
const tamano = ref('mediana')
const conPrecio = ref(true)
const conNombre = ref(true)

const etiquetas = computed(() =>
  props.productos.flatMap((p) =>
    Array.from({ length: Math.max(0, Math.min(500, Number(copias[p.id]) || 0)) }, (_, i) => ({
      clave: `${p.id}-${i}`,
      folio: p.sku,
      nombre: conNombre.value ? p.nombre : '',
      precio: conPrecio.value ? p.precio : null,
    })),
  ),
)

function todas(n) {
  for (const p of props.productos) copias[p.id] = typeof n === 'function' ? n(p) : n
}

const imprimir = () => window.print()
</script>

<template>
  <div class="velo" @click.self="emit('cerrar')" @keydown.esc="emit('cerrar')">
    <div class="dialogo ancho" role="dialog" aria-modal="true" aria-label="Etiquetas QR">
      <button class="boton fantasma icono cerrar" type="button" aria-label="Cerrar" @click="emit('cerrar')"><Icono nombre="cerrar" /></button>
      <span class="etiqueta">Inventario</span>
      <h2 class="raya">Etiquetas QR</h2>
      <p class="tenue intro">Cada etiqueta lleva el folio del producto. Pégala en la pieza y en la caja se cobra escaneándola con la cámara o con un lector.</p>

      <div class="fila envuelve opciones">
        <select v-model="tamano" class="entrada pildora" aria-label="Tamaño de etiqueta">
          <option v-for="(nombre, clave) in TAMANOS" :key="clave" :value="clave">{{ nombre }}</option>
        </select>
        <label class="casilla"><input v-model="conNombre" type="checkbox" /> Nombre</label>
        <label class="casilla"><input v-model="conPrecio" type="checkbox" /> Precio</label>
      </div>

      <div class="fila envuelve opciones">
        <span class="tenue">Cuántas:</span>
        <button class="boton suave chico" type="button" @click="todas(1)">1 de cada</button>
        <button class="boton suave chico" type="button" @click="todas((p) => p.stock)">Una por pieza</button>
        <button class="boton fantasma chico" type="button" @click="todas(0)">Ninguna</button>
      </div>

      <div class="lista">
        <label v-for="p in productos" :key="p.id" class="fila entre renglon">
          <span class="crece">
            <strong>{{ p.nombre }}</strong>
            <small class="tenue num"> · {{ p.sku }} · {{ p.stock }} en existencia</small>
          </span>
          <input v-model.number="copias[p.id]" class="entrada num cuantas" type="number" min="0" max="500" step="1" :aria-label="`Etiquetas de ${p.nombre}`" />
        </label>
      </div>

      <div class="fila entre envuelve barra-hoja">
        <strong>{{ etiquetas.length }} {{ etiquetas.length === 1 ? 'etiqueta' : 'etiquetas' }}</strong>
        <button class="boton" type="button" :disabled="!etiquetas.length" @click="imprimir"><Icono nombre="imprimir" :tam="18" /> Imprimir</button>
      </div>

      <HojaEtiquetas :etiquetas="etiquetas" :tamano="tamano" />
    </div>
  </div>
</template>

<style scoped>
.intro {
  margin: 0 0 14px;
}

.opciones {
  gap: 10px;
  margin-bottom: 10px;
}

.opciones select {
  width: auto;
  min-height: 40px;
}

.lista {
  max-height: 32dvh;
  overflow-y: auto;
  margin-bottom: 14px;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
}

.renglon {
  gap: 10px;
  padding: 8px 12px;
  border-bottom: 1px solid var(--lavanda-100);
  cursor: pointer;
}

.renglon:last-child {
  border-bottom: 0;
}

.cuantas {
  width: 84px;
  min-height: 38px;
  text-align: right;
}

.barra-hoja {
  gap: 10px;
  margin-bottom: 12px;
}

@media print {
  .dialogo {
    max-height: none;
    overflow: visible;
    box-shadow: none;
  }
}
</style>
