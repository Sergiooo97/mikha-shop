<script setup>
import { computed } from 'vue'

// Calificación de 0 a 5 con medias estrellas; el número va escrito al lado.
const props = defineProps({
  valor: { type: Number, required: true },
  resenas: { type: Number, default: null },
  tam: { type: Number, default: 14 },
})

const formato = new Intl.NumberFormat('es-MX')
const porcentaje = computed(() => `${Math.max(0, Math.min(5, props.valor)) * 20}%`)
</script>

<template>
  <span class="estrellas" :aria-label="`${valor} de 5 estrellas${resenas ? `, ${resenas} reseñas` : ''}`">
    <span class="fondo" :style="{ fontSize: `${tam}px` }" aria-hidden="true">
      ★★★★★<span class="lleno" :style="{ width: porcentaje }">★★★★★</span>
    </span>
    <span class="numero">{{ valor.toFixed(1) }}</span>
    <span v-if="resenas" class="tenue">({{ formato.format(resenas) }})</span>
  </span>
</template>

<style scoped>
.estrellas {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 0.8rem;
  line-height: 1;
}

.fondo {
  position: relative;
  display: inline-block;
  color: var(--tinta-20);
  letter-spacing: 1px;
}

.lleno {
  position: absolute;
  inset: 0 auto 0 0;
  overflow: hidden;
  white-space: nowrap;
  /* 3:1 como gráfico; el número va escrito al lado. */
  color: var(--cielo-fuerte);
}

.numero {
  font-weight: 700;
}
</style>
