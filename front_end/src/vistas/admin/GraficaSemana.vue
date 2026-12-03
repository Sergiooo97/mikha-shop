<script setup>
import { computed, ref } from 'vue'
import { dinero, diaCorto } from '../../formato.js'

/**
 * Ventas por día de la última semana, apiladas por canal.
 *
 * Violeta (mostrador) y cielo (en línea) se separan por luminosidad, así que
 * aguantan el daltonismo, pero el cielo queda bajo 3:1 sobre la crema: por eso cada barra lleva su
 * total escrito y hay vista de tabla.
 */
const props = defineProps({ dias: { type: Array, required: true } })

const SERIES = [
  { clave: 'pos', nombre: 'Mostrador', color: 'var(--violeta)' },
  { clave: 'web', nombre: 'En línea', color: 'var(--cielo-300)' },
]

const verTabla = ref(false)
const activo = ref(null)

const maximo = computed(() => Math.max(1, ...props.dias.map((d) => d.pos + d.web)))
// Altura útil del área de barras (px del viewBox).
const ALTO = 180
const ANCHO_BARRA = 44
const PASO = 130

function alto(valor) {
  return (valor / maximo.value) * ALTO
}

// Tope redondeado arriba sólo en el segmento superior; 2px de separación entre segmentos.
function segmentos(d) {
  const piezas = []
  let base = ALTO
  const visibles = SERIES.filter((s) => d[s.clave] > 0)
  visibles.forEach((s, i) => {
    const h = alto(d[s.clave])
    const hueco = i > 0 ? 2 : 0
    piezas.push({ ...s, y: base - h + hueco, h: Math.max(0, h - hueco), arriba: i === visibles.length - 1 })
    base -= h
  })
  return piezas
}

function barra(x, y, w, h, redondo) {
  const r = Math.min(4, h, w / 2)
  if (!redondo || r <= 0) return `M${x},${y}h${w}v${h}h${-w}Z`
  return `M${x},${y + h}V${y + r}q0,${-r} ${r},${-r}h${w - 2 * r}q${r},0 ${r},${r}V${y + h}Z`
}

const ancho = computed(() => props.dias.length * PASO)
</script>

<template>
  <figure class="grafica">
    <figcaption class="fila entre envuelve">
      <div>
        <h3>Ventas de la semana</h3>
        <div class="leyenda">
          <span v-for="s in SERIES" :key="s.clave"><i :style="{ background: s.color }" />{{ s.nombre }}</span>
        </div>
      </div>
      <button class="boton fantasma chico" type="button" @click="verTabla = !verTabla">{{ verTabla ? 'Ver gráfica' : 'Ver tabla' }}</button>
    </figcaption>

    <table v-if="verTabla" class="tabla">
      <thead>
        <tr><th>Día</th><th class="der">Mostrador</th><th class="der">En línea</th><th class="der">Total</th></tr>
      </thead>
      <tbody>
        <tr v-for="d in dias" :key="d.fecha">
          <td>{{ diaCorto(d.fecha) }}</td>
          <td class="der num">{{ dinero(d.pos) }}</td>
          <td class="der num">{{ dinero(d.web) }}</td>
          <td class="der num"><strong>{{ dinero(d.pos + d.web) }}</strong></td>
        </tr>
      </tbody>
    </table>

    <div v-else class="lienzo">
      <svg :viewBox="`0 -24 ${ancho} ${ALTO + 52}`" role="img" aria-label="Ventas por día, mostrador y en línea" preserveAspectRatio="xMidYMid meet">
        <line x1="0" :x2="ancho" :y1="ALTO" :y2="ALTO" class="base" />
        <g
          v-for="(d, i) in dias"
          :key="d.fecha"
          class="dia"
          @mouseenter="activo = i"
          @mouseleave="activo = null"
          @focus="activo = i"
          @blur="activo = null"
          tabindex="0"
          :aria-label="`${diaCorto(d.fecha)}: ${dinero(d.pos + d.web)}`"
        >
          <!-- Zona de toque más grande que la barra. -->
          <rect :x="i * PASO" y="-24" :width="PASO" :height="ALTO + 52" fill="transparent" />
          <path
            v-for="s in segmentos(d)"
            :key="s.clave"
            :d="barra(i * PASO + (PASO - ANCHO_BARRA) / 2, s.y, ANCHO_BARRA, s.h, s.arriba)"
            :fill="s.color"
            :opacity="activo === null || activo === i ? 1 : 0.45"
          />
          <text v-if="d.pos + d.web > 0" :x="i * PASO + PASO / 2" :y="ALTO - alto(d.pos + d.web) - 8" class="valor">
            {{ dinero(d.pos + d.web).replace(/\.00$/, '') }}
          </text>
          <text :x="i * PASO + PASO / 2" :y="ALTO + 20" class="dia-texto">{{ diaCorto(d.fecha) }}</text>
        </g>
      </svg>
      <div v-if="activo !== null" class="globo" :style="{ left: `${((activo + 0.5) / dias.length) * 100}%` }">
        <strong>{{ diaCorto(dias[activo].fecha) }}</strong>
        <span v-for="s in SERIES" :key="s.clave"><i :style="{ background: s.color }" />{{ s.nombre }} <b class="num">{{ dinero(dias[activo][s.clave]) }}</b></span>
        <span class="num">{{ dias[activo].ventas }} ventas · <b>{{ dinero(dias[activo].pos + dias[activo].web) }}</b></span>
      </div>
    </div>
  </figure>
</template>

<style scoped>
.grafica {
  margin: 0;
}

h3 {
  margin: 0 0 6px;
}

.leyenda {
  display: flex;
  gap: 16px;
  font-size: 0.85rem;
  color: var(--texto-suave);
}

.leyenda span,
.globo span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.leyenda i,
.globo i {
  width: 10px;
  height: 10px;
  border-radius: 3px;
}

.lienzo {
  position: relative;
  margin-top: 12px;
}

svg {
  display: block;
  width: 100%;
  height: auto;
  max-height: 280px;
  overflow: visible;
}

.base {
  stroke: var(--tinta-20);
  stroke-width: 1;
}

.dia {
  cursor: default;
  outline: none;
}

.dia path {
  transition: opacity 0.15s;
}

.valor {
  font: 600 11px var(--fuente);
  fill: var(--texto-suave);
  text-anchor: middle;
}

.dia-texto {
  font: 500 11px var(--fuente);
  fill: var(--texto-tenue);
  text-anchor: middle;
}

.globo {
  position: absolute;
  top: 0;
  transform: translateX(-50%);
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 170px;
  padding: 10px 14px;
  border-radius: var(--radio);
  background: var(--tinta);
  color: var(--crema);
  font-size: 0.82rem;
  pointer-events: none;
  box-shadow: var(--sombra-alta);
}

.globo b {
  margin-left: auto;
  padding-left: 10px;
}
</style>
