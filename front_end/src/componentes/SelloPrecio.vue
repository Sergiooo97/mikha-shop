<script setup>
import { dineroCorto } from '../formato.js'

/**
 * Estampa amarilla con picos (el amarillo del centro de la flor del logo):
 * marca la sección «Todo a $X» en la portada, su página y la barra del celular.
 */
defineProps({
  precio: { type: Number, required: true },
  texto: { type: String, default: 'Todo a' },
  tam: { type: Number, default: 120 },
})

// Estrella de 18 picos; el trazo redondeado de su orilla suaviza las puntas.
const PICOS = 18
const PUNTOS = Array.from({ length: PICOS * 2 }, (_, i) => {
  const r = i % 2 ? 41 : 47
  const a = (Math.PI * i) / PICOS
  return `${(50 + r * Math.sin(a)).toFixed(2)},${(50 - r * Math.cos(a)).toFixed(2)}`
}).join(' ')
</script>

<template>
  <span class="sello" :style="{ '--tam': `${tam}px` }">
    <svg class="estrella" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
      <polygon :points="PUNTOS" />
    </svg>
    <span class="letrero">
      <small v-if="texto">{{ texto }}</small>
      <strong class="num">{{ dineroCorto(precio) }}</strong>
    </span>
  </span>
</template>

<style scoped>
.sello {
  position: relative;
  display: inline-grid;
  place-items: center;
  flex: none;
  width: var(--tam);
  height: var(--tam);
  color: var(--tinta);
  transform: rotate(-8deg);
}

.estrella {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  filter: drop-shadow(0 4px 10px rgb(62 43 109 / 25%));
}

.estrella polygon {
  fill: var(--aviso-200);
  stroke: var(--aviso-200);
  stroke-width: 4;
  stroke-linejoin: round;
}

@media (prefers-reduced-motion: no-preference) {
  .estrella {
    animation: girar-sello 24s linear infinite;
  }
}

@keyframes girar-sello {
  to {
    transform: rotate(360deg);
  }
}

.letrero {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  font-family: var(--fuente-display);
  line-height: 0.9;
}

.letrero small {
  font-size: calc(var(--tam) * 0.13);
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.letrero strong {
  font-size: calc(var(--tam) * 0.36);
  font-weight: 700;
  letter-spacing: -0.02em;
}
</style>
