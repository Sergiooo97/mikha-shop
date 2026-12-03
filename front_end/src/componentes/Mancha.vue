<script setup>
// Las formas orgánicas que asoman por las esquinas de la paleta de la marca.
defineProps({
  color: { type: String, default: 'cielo' },
  forma: { type: Number, default: 1 },
})

const FORMAS = {
  1: 'M38 -12C78 -8 120 6 140 40c22 38 4 70 -26 92c-34 24 -60 6 -92 18C-12 162 -40 120 -40 80c0 -48 30 -96 78 -92Z',
  2: 'M60 -20c40 0 86 20 96 62c10 40 -20 62 -24 96c-4 30 -40 46 -74 34C20 160 -10 130 -20 92c-12 -46 30 -112 80 -112Z',
  3: 'M70 0c36 4 64 30 70 64c6 36 -16 70 -50 80c-36 10 -76 -2 -92 -36C-16 76 4 30 30 12C42 4 56 -2 70 0Z',
}

const COLORES = {
  cielo: 'var(--cielo)',
  violeta: 'var(--violeta)',
  lavanda: 'var(--lavanda)',
  rosa: 'var(--rosa-200)',
  'rosa-purpura': 'var(--rosa-purpura)',
  tinta: 'var(--tinta)',
  'cielo-claro': 'var(--cielo-200)',
  'violeta-claro': 'var(--violeta-300)',
  'rosa-claro': 'var(--rosa)',
}
</script>

<template>
  <svg class="mancha" viewBox="-40 -20 200 180" aria-hidden="true" focusable="false">
    <path :d="FORMAS[forma]" :fill="COLORES[color] || color" />
  </svg>
</template>
