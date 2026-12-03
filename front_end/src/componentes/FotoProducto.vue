<script setup>
import { computed, ref, watch } from 'vue'

/**
 * Foto del producto, o un cuadro de color de su categoría con la inicial
 * mientras no tenga foto: el catálogo se ve completo desde el primer día.
 */
const props = defineProps({
  imagen: { type: String, default: null },
  nombre: { type: String, required: true },
  color: { type: String, default: 'coral' },
  agotado: { type: Boolean, default: false },
})

// Las claves son las que guarda la categoría (nombres de la paleta anterior):
// coral → cielo, morado → violeta, crema → rosa, ciruela → morado oscuro.
const FONDOS = {
  coral: ['var(--cielo-100)', 'var(--cielo-300)'],
  morado: ['var(--violeta-100)', 'var(--violeta)'],
  crema: ['var(--rosa)', 'var(--rosa-fuerte)'],
  ciruela: ['var(--tinta-10)', 'var(--tinta)'],
}

const [fondo, tinta] = FONDOS[props.color] || FONDOS.coral
const inicial = computed(() => props.nombre.trim().charAt(0).toUpperCase())

// Si la foto no carga (sin internet, CDN caída), se muestra el marcador de la marca.
const fallo = ref(false)
watch(() => props.imagen, () => (fallo.value = false))
</script>

<template>
  <div class="foto" :class="{ agotado }" :style="{ '--fondo-foto': fondo, '--tinta-foto': tinta }">
    <img v-if="imagen && !fallo" :src="imagen" :alt="nombre" loading="lazy" decoding="async" @error="fallo = true" />
    <template v-else>
      <svg class="burbuja" viewBox="0 0 100 100" aria-hidden="true">
        <path d="M70 8c16 6 26 22 24 40-2 20-14 38-34 44-22 6-44-4-52-24C0 48 8 26 26 14 38 6 56 2 70 8Z" />
      </svg>
      <span class="inicial" aria-hidden="true">{{ inicial }}</span>
    </template>
    <span v-if="agotado" class="insignia tinta marca-agotado">Agotado</span>
  </div>
</template>

<style scoped>
.foto {
  position: relative;
  display: grid;
  place-items: center;
  aspect-ratio: 1;
  overflow: hidden;
  border-radius: inherit;
  background: var(--fondo-foto);
}

.foto img {
  width: 100%;
  height: 100%;
  /* Fotos de catálogo (fondo blanco o transparente): completas, sin recortar. */
  object-fit: contain;
  padding: 8%;
  mix-blend-mode: multiply;
}

.burbuja {
  position: absolute;
  width: 78%;
  fill: var(--tinta-foto);
  opacity: 0.16;
  transform: rotate(-8deg);
}

.inicial {
  position: relative;
  font-family: var(--fuente-display);
  font-weight: 700;
  font-size: clamp(2rem, 30cqi, 5rem);
  color: var(--tinta-foto);
  line-height: 1;
}

.foto {
  container-type: inline-size;
}

.agotado img,
.agotado .inicial {
  opacity: 0.45;
  filter: grayscale(0.6);
}

.marca-agotado {
  position: absolute;
  top: 10px;
  left: 10px;
}
</style>
