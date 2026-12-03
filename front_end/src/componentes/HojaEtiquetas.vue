<script setup>
import { reactive, watchEffect } from 'vue'
import QRCode from 'qrcode'
import { dinero } from '../formato.js'

/**
 * Hoja de etiquetas QR para imprimir en carta, con medidas reales y líneas de
 * corte. Cada etiqueta: `{ clave, folio, nombre?, precio? }`. Sin precio y con
 * `espacioPrecio`, deja «$ ____» para escribirlo a mano.
 */
const props = defineProps({
  etiquetas: { type: Array, required: true },
  tamano: { type: String, default: 'mediana' }, // chica | mediana | grande
  espacioPrecio: { type: Boolean, default: false },
})

const svgs = reactive({})

// El QR de cada folio, una sola vez. Nivel M: aguanta una etiqueta un poco raspada.
watchEffect(() => {
  for (const { folio } of props.etiquetas) {
    if (svgs[folio] !== undefined) continue
    svgs[folio] = ''
    QRCode.toString(folio, { type: 'svg', margin: 0, errorCorrectionLevel: 'M' })
      .then((svg) => (svgs[folio] = svg))
      .catch(() => {})
  }
})
</script>

<script>
/** Tamaños de etiqueta, para el selector de quien usa la hoja. */
export const TAMANOS = {
  chica: 'Chica · 38 × 25 mm',
  mediana: 'Mediana · 50 × 30 mm',
  grande: 'Grande · 95 × 55 mm (contenedores)',
}
</script>

<template>
  <article class="hoja imprimible" :class="tamano">
    <p v-if="!etiquetas.length" class="vacio">Sin etiquetas que imprimir.</p>
    <div v-for="e in etiquetas" :key="e.clave" class="etiqueta-qr">
      <!-- SVG generado aquí mismo por la librería qrcode. -->
      <div class="qr" v-html="svgs[e.folio] || ''" />
      <div class="datos">
        <span v-if="e.nombre" class="nombre">{{ e.nombre }}</span>
        <strong v-if="e.precio != null" class="precio">{{ dinero(e.precio) }}</strong>
        <span v-else-if="espacioPrecio" class="precio en-blanco">$ ______</span>
        <span class="folio">{{ e.folio }}</span>
      </div>
    </div>
  </article>
</template>

<style scoped>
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
  gap: 0.6mm;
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

.en-blanco {
  font-weight: 600;
  white-space: nowrap;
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

.grande .etiqueta-qr {
  width: 95mm;
  height: 55mm;
  gap: 4mm;
  padding: 3mm;
}

.grande .qr {
  width: 48mm;
  height: 48mm;
}

.grande .nombre {
  font-size: 11pt;
}

.grande .precio {
  font-size: 18pt;
}

.grande .folio {
  font-size: 24pt;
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
}
</style>
