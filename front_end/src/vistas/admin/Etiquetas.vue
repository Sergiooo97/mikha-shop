<script setup>
import { computed, reactive, ref, watchEffect } from 'vue'
import QRCode from 'qrcode'
import { dinero } from '../../formato.js'
import Icono from '../../componentes/Icono.vue'

/**
 * Etiquetas QR para pegar en cada pieza: el QR lleva el folio del producto
 * (su SKU, «P-00042»), que es lo que lee la cámara o un escáner en la caja.
 * Se elige cuántas de cada producto; «una por pieza» toma las existencias.
 */
const props = defineProps({ productos: { type: Array, required: true } })
const emit = defineEmits(['cerrar'])

const TAMANOS = {
  chica: { nombre: 'Chica · 38 × 25 mm', clase: 'chica' },
  mediana: { nombre: 'Mediana · 50 × 30 mm', clase: 'mediana' },
}

const copias = reactive(Object.fromEntries(props.productos.map((p) => [p.id, 1])))
const tamano = ref('mediana')
const conPrecio = ref(true)
const conNombre = ref(true)
const svgs = reactive({})

// El QR de cada folio, una sola vez. Nivel M: aguanta una etiqueta un poco raspada.
watchEffect(() => {
  for (const p of props.productos) {
    if (svgs[p.sku]) continue
    QRCode.toString(p.sku, { type: 'svg', margin: 0, errorCorrectionLevel: 'M' })
      .then((svg) => (svgs[p.sku] = svg))
      .catch(() => {})
  }
})

const etiquetas = computed(() =>
  props.productos.flatMap((p) => Array.from({ length: Math.max(0, Math.min(500, Number(copias[p.id]) || 0)) }, (_, i) => ({ clave: `${p.id}-${i}`, p }))),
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
          <option v-for="(t, clave) in TAMANOS" :key="clave" :value="clave">{{ t.nombre }}</option>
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

      <article class="hoja imprimible" :class="TAMANOS[tamano].clase">
        <p v-if="!etiquetas.length" class="vacio">Elige cuántas etiquetas quieres de cada producto.</p>
        <div v-for="e in etiquetas" :key="e.clave" class="etiqueta-qr">
          <!-- eslint-disable-next-line vue/no-v-html -- SVG generado aquí mismo por la librería qrcode -->
          <div class="qr" v-html="svgs[e.p.sku] || ''" />
          <div class="datos">
            <span v-if="conNombre" class="nombre">{{ e.p.nombre }}</span>
            <strong v-if="conPrecio" class="precio">{{ dinero(e.p.precio) }}</strong>
            <span class="folio">{{ e.p.sku }}</span>
          </div>
        </div>
      </article>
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

/* ---------- La hoja: medidas reales, para imprimir en carta ---------- */
.hoja {
  display: flex;
  flex-wrap: wrap;
  align-content: flex-start;
  gap: 2mm;
  padding: 12px;
  border: 1px solid var(--borde);
  border-radius: var(--radio);
  background: #fff;
  color: #000;
}

.etiqueta-qr {
  display: flex;
  align-items: center;
  gap: 2mm;
  overflow: hidden;
  padding: 1.5mm;
  border: 0.2mm dashed #999;
  break-inside: avoid;
}

.qr {
  flex: none;
  line-height: 0;
}

.qr :deep(svg) {
  width: 100%;
  height: 100%;
}

.datos {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.15;
}

.nombre {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.precio {
  font-weight: 800;
}

.folio {
  font-family: ui-monospace, Consolas, monospace;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.mediana .etiqueta-qr {
  width: 50mm;
  height: 30mm;
}

.mediana .qr {
  width: 25mm;
  height: 25mm;
}

.mediana .nombre {
  font-size: 7.5pt;
}

.mediana .precio {
  font-size: 13pt;
}

.mediana .folio {
  font-size: 8pt;
}

.chica .etiqueta-qr {
  width: 38mm;
  height: 25mm;
}

.chica .qr {
  width: 20mm;
  height: 20mm;
}

.chica .nombre {
  font-size: 6pt;
}

.chica .precio {
  font-size: 10pt;
}

.chica .folio {
  font-size: 6.5pt;
}

@media print {
  .hoja {
    border: 0;
    padding: 0;
  }

  .dialogo {
    max-height: none;
    overflow: visible;
    box-shadow: none;
  }
}
</style>
